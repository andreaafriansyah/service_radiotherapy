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
			
		  $tpl = $base->_get_tpl('report_rujukan_rl_excel.html');
		  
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
        $nonge                = $base->dbGetOne("select count(kode_benbrg) from mst_barang where kode_benbrg <> '1001' and is_logistik ='f'");
        $total                = $generika + $nongefor + $nonge;
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
            'GENERIKA'      => number_format($generika),
            'NONGEFOR'      => number_format($nongefor),
            'NONGE'         => number_format($nonge),
            'TOTAL'         => number_format($total),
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
     if($this->get_var('xls')) {
          $tpl=$base->_get_tpl('xls_report__kesehatan_jiwa.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_jiwa'.'.xls');
        } else $tpl=$base->_get_tpl('report__kesehatan_jiwa.html');	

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
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
        
        $SQL_TINDAKAN ="SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,

                        /*Start Jumlah*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_kesehatan_jiwa = a.lrl_id AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Jumlah*/
                        
                        FROM master_layanan_rl a 
                        WHERE a.rl_id = 15
                        
                        UNION ALL
                        
                        SELECT '999' AS lrl_id, 'Total' nama_layanan,
                        /*Start Total*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_kesehatan_jiwa IN(SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 15) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Total*/
                        ) AS rl_kesehatan_jiwa
                        
                        ORDER BY lrl_id";
        
              $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
            $no2 = '';
			while(!$RS->EOF){
                 
            if($RS->fields['lrl_id']=='999'){
                $no2 = '';
                $style2 = "background-color:#B7B7B7;";
            }else{
               $no2 = $no++;
               $style2 = "";
            }
            
			    $tpl->assignDynamic('row',array(
					'VNO' 		                                 => $no2,
                    'VJENISTINDAKAN' 	                      	 => $RS->fields['nama_layanan'],
                    'VJUMLAH' 	                           	     => $RS->fields['jumlah'],
                    'VSTYLE' 		=> $style2,
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            } 
        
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
		'thn' => $this->get_var('ryear'),
		));
		
		$tpl->assign($this->_general_info($base));
		
		$this->tpl = $tpl;
	}


	function sub_kesehatan_jiwa_171115($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_report__kesehatan_jiwa.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_jiwa'.'.xls');
        } else $tpl=$base->_get_tpl('report__kesehatan_jiwa.html');	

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
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
        
        $SQL_TINDAKAN ="SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,

                        /*Start Jumlah*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_kesehatan_jiwa = a.lrl_id AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Jumlah*/
                        
                        FROM master_layanan_rl a 
                        WHERE a.rl_id = 15
                        
                        UNION ALL
                        
                        SELECT '999' AS lrl_id, 'Total' nama_layanan,
                        /*Start Total*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_kesehatan_jiwa IN(SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 15) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Total*/
                        ) AS rl_kesehatan_jiwa
                        
                        ORDER BY lrl_id";
        
              $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
            $no2 = '';
			while(!$RS->EOF){
                 
            if($RS->fields['lrl_id']=='999'){
                $no2 = '';
                $style2 = "background-color:#B7B7B7;";
            }else{
               $no2 = $no++;
               $style2 = "";
            }
            
			    $tpl->assignDynamic('row',array(
					'VNO' 		                                 => $no2,
                    'VJENISTINDAKAN' 	                      	 => $RS->fields['nama_layanan'],
                    'VJUMLAH' 	                           	     => $RS->fields['jumlah'],
                    'VSTYLE' 		=> $style2,
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            } 
        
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
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
        
        $SQL_TINDAKAN = "SELECT a.lrl_id, a.nama_layanan,

                        /*Start Jumlah*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_pelayanan_khusus = a.lrl_id AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Jumlah*/
                        FROM master_layanan_rl a 
                        WHERE a.rl_id = 14
                        
                        UNION ALL 
                        
                        SELECT '999' AS lrl_id, 'Total' nama_layanan,
                        /*Start Total*/
                        (SELECT count(xx.regpid)
                         FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                         WHERE yy.jenis_kegiatan_pelayanan_khusus IN(SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 14) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah
                        /*End Total*/
                        ";
        $RS = $base->dbQuery($SQL_TINDAKAN);
        $style2= '';
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
            $no2 = '';
			while(!$RS->EOF){
                 
            if($RS->fields['lrl_id']=='999'){
                $no2 = '';
                $style2 = "background-color:#B7B7B7;";
            }else{
               $no2 = $no++;
               $style2 = "";
            }
            
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no2,
                    'VJENISTINDAKAN' 		=> $RS->fields['nama_layanan'],
                    'VJUMLAH' 		=> $RS->fields['jumlah'],
                    'VSTYLE' 		=> $style2,
                   
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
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

    // start hendri 07-07-2018
    function sub_rehab_medik_new_old3($base) {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		// $tpl = $base->_get_tpl('laboratory_pemeriksaan.html');

		return $this->sub_rehab_medik_detail($base);

		$tpl = $base->_get_tpl('rehab_medik_lap_rl.html');
		$exc = $this->get_var('exc');
		
		//ke yg baru
	    

		if ($exc == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratorium_biaya_pemeriksaan.'.xls);

			// CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
		}



		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$d = $this->get_var('d');
		if ($d) $m = $this->get_var('m');
	    if (!$d) $d = date("d");
	    if ($m) $y = $this->get_var('y');
	    if (!$m) $m = date("m");
	    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
	    if (!$y) $y = date("Y");
	    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

		$d2 = $this->get_var('d2');
		if($d2) $m2 = $this->get_var('m2');
		if(!$d2) $d2 = date("d");
		if($m2) $y2 = $this->get_var('y2');
		if(!$m2) $m2 = date("m");
		if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
		if(!$y2) $y2 = date("Y");
		if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

		$hariini = date("Y-m-d H:i:s");
	    $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
	    $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
		$tgl_key = date('Y-m-d', $tstamp);
		$tgl_key2 = date('Y-m-d', $tstamp2);

		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
	    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	    $tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
	    $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
	    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

		if ($exc == 't') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
		}

	    $ifirm_id = $this->get_var('ifirm_id');
		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
				SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

	    $lpid = $this->get_var('lpid');
		$sqlp = "SELECT a.lpname, a.lpid, b.lpgrname
				FROM laboratory_param a,lab_paramgroup b
				WHERE a.lpgid = b.lpgid AND a.is_active = 't' AND a.is_test = 't'
				ORDER BY b.lpgrname, a.lpname";
		$rsp = $base->dbQuery($sqlp);

		//erik
	    $tpl->Assign(array(
			'mod'	 => $this->get_var('mod'),
			'AWAL'	 => $tgls,
			'AKHIR'	 => $tgls2,
			'TAMPIL' => $tampil,
			'depan'	=> ($exc == 't') ? '' : '<!--',
			'belakang'	=> ($exc == 't') ? '' : '-->',
			'EXCEL'	 => $excel,
			'CBFIRM' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
			'CBPARAM'	=> $rsp->getMenu3('lpid', $lpid, true, false, 0, 'class="textbox" id="lpid"'),
			'tglkey'=> date('d M Y',strtotime($tgl_key)),
			'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
		));

		
		if ($this->get_var('cmd') == "act") {
			/*$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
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
	              GROUP BY A.lpid,C.lpname";*/

			$addSQL = "";
	        if ($ifirm_id >= 1)
	        	#$addSQL .= " AND f.ifirm_id = ".$ifirm_id;
				$addSQL .= " AND e.ifirm_id = ".$ifirm_id;
	        elseif ($ifirm_id == -1)
	        	#$addSQL .= " AND COALESCE(f.ifirm_id, 0) = 0";
				$addSQL .= " AND COALESCE(e.ifirm_id, 0) = 0";

		if ($lpid)
	        	$addSQL .= " AND a.lpid = ".$lpid;

			$sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						AND a.is_result IS TRUE
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

			$sqls = "SELECT SUM(aa.jml) AS jml, SUM(aa.rajal) AS rajal, SUM(aa.ranap) AS ranap, SUM(aa.amount) AS amount
					FROM ($sql) aa";
			$rss = $base->dbQuery($sqls);

			$totall_rj += $rss->fields['rajal'];
			$totall_ri += $rss->fields['ranap'];
			$totall += $rss->fields['jml'];
			$totall_all_uang += $rss->fields['amount'];

			if (!$exc) {
				foreach ($this->P as $k => $v)
		      		$add_link .= "&".$k."=".$v;

		      	$link = "&mod=rekap_rain&cmd=act".$add_link;
		      	global $QUERY_STRING;
		      	$QUERY_STRING = $link;

		      	$p = new TeraNavbar($base);
			  	$rs = $p->Execute($sql, '50', '50');
		      	$l = "";
		      	$links = $p->getlinks("all", "on");

		      	for ($y = 0; $y < count($links); $y++)
		        	$l .= $links[$y] . "&nbsp;&nbsp;";

		      	$tpl->assign('PREVNEXT', $l);
			} else {
				$rs = $base->dbQuery($sql);
				$tpl->assign('PREVNEXT', '');
			}

	      	$i = @intval($this->get_var('row') * 50);

			if ($rs->EOF) {
				$tpl->assign(array(
					'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>',
					'PREVNEXT'  => $base->getlang(''),
				));
			}

			$lpgid = "";
			$subTotal = 0;
			while (!$rs->EOF) {
				$ifirm_id_s = $ifirm_id ? $ifirm_id : '';

				if ($lpgid != $rs->fields['lpgid']) {
					$tpl->assignDynamic('row', array(
						'class'			=> '',
						'vjenis'		=> '<b>'.$rs->fields['lpgrname'].'</b>',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'VRAJAL'		=> '',
						'VRANAP'		=> '',
						'vtotal'		=> '',
						'vtotal_uang'	=> '',
					));

					$tpl->parseConcatDynamic('row');
					$lpgid = $rs->fields['lpgid'];
				}

				$jenis = $rs->fields['lpname'];
				$jml = $rs->fields['jml'];
				$jml_rj = $rs->fields['rajal'];
				$jml_ri = $rs->fields['ranap'];
				$jml_uang = $rs->fields['amount'];

				$tpl->assignDynamic('row', array(
					'class'			=> '',
					'vjenis'		=> '&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
					'vsederhana'	=> '',
					'vsedang'		=> '',
					'vcanggih'		=> '',
					'VRAJAL'		=> $jml_rj,
					'VRANAP'		=> $jml_ri,
					'vtotal'		=> $jml,
					'vtotal_uang'	=> $exc == 't' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
					'vlpgid'		=> '',
					'vlpid'			=> $rs->fields['lpid'],
					'vtgl1'			=> $tgl_key,
					'vtgl2'			=> $tgl_key2,
					'Vifirm_id'		=> $ifirm_id_s,
				));

				$total_rj += $jml_rj;
				$total_ri += $jml_ri;
				$total += $jml;
				$total_all_uang += $jml_uang;

				$subTotal_rj += $jml_rj;
				$subTotal_ri += $jml_ri;
				$subTotal += $jml;
	            $sub_jml_uang += $jml_uang;

				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();

				if ($lpgid != $rs->fields['lpgid']) {
					$tpl->assignDynamic('row', array(
						'class'			=> ' class="subtotal"',
						'vjenis'		=> '<b>Sub Total</b>',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'vlpgid'		=> $lpgid,
						'Vifirm_id'		=> $ifirm_id_s,
						'VRAJAL'		=> '<b>'.$subTotal_rj.'</b>',
						'VRANAP'		=> '<b>'.$subTotal_ri.'</b>',
						'vtotal'		=> '<b>'.$subTotal.'</b>',
						'vtotal_uang'	=> '<b>'.($exc == 't' ? trim($sub_jml_uang) : $this->format_money($base, $sub_jml_uang)).'</b>',
					));

					$subTotal_rj = 0;
					$subTotal_ri = 0;
					$subTotal = 0;
	                $sub_jml_uang = 0; //add icep
					$tpl->parseConcatDynamic('row');
				}
			}
		} else {
			$tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>');
			$tpl->assign('PREVNEXT', '');
		}

		$tpl->assign(array(
			'TITLE_LAPORAN'	                    => $base->getlang('RL. 3.9 PELAYANAN REHABILITASI MEDIK'),
			'Jenis_Pemeriksaan'					=> $base->getlang('Jenis Pemeriksaan'),
			'Periode'							=> $base->getlang('Periode'),
			'FIRM'								=> $base->getlang('Penjamin'),
			'Tampil'							=> $base->getlang('Tampil'),
			'Sederhana'							=> $base->getlang('Sederhana'),
			'Sedang'							=> $base->getlang('Sedang'),
			'RAJAL'								=> $base->getlang('Rawat Jalan'),
			'RANAP'								=> $base->getlang('Rawat Inap'),
			'Total'								=> $base->getlang('Total'),
			'Total_uang'						=> $base->getlang('Total Uang'),
			'Tutup'								=> $base->getlang('Tutup'),
			's/d'								=> $base->getlang('s/d'),
			'Canggih'							=> $base->getlang('Canggih'),
			'total_sederhana'					=> $base->getlang(''),
			'total_sedang'						=> $base->getlang(''),
			'total_canggih'						=> $base->getlang(''),
			'Jumlah'							=> $base->getlang('Jumlah'),
			'Jumlah_all'						=> $base->getlang('Total Semua'),
			'Tes'								=> $base->getlang('Tes'),
			'total_rj'							=> $total_rj,
			'total_ri'							=> $total_ri,
			'total_all'							=> $total,
			'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			'totall_rj'							=> $totall_rj,
			'totall_ri'							=> $totall_ri,
			'totall_all'						=> $totall,
			'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
		));

		$this->tpl = $tpl;
    }

    function sub_rehab_medik_detail($base)
    {
        // $base->db->debug = true;

        $tpl = $base->_get_tpl('rehab_medik_lap_rl_detail.html');
      $exc = $this->get_var('exc');
      
      //ke yg baru
      
      if ($exc == 't') {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laboratory_pemeriksaan_new.'.xls);

          // CSS. dadan 2006-08-31
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd         = fopen ($filename, "r");
          $css        = fread ($fd, filesize ($filename));
          fclose ($fd);
          $tpl->assign('STYLE.CSS', $css);

          $tpl->defineDynamicBlock('XLSHIDE');
          $tpl->assign('XLSHIDE', '');
      }



      $tpl->defineDynamicBlock('row');
      $dp = new dateparse;

      // echo $this->get_var('d2')." - ".$this->get_var('m2')." - ".$this->get_var('y2')."deui";
      $d2 = date('t',strtotime('01-'.$this->get_var('m2',date('m'))."-".$this->get_var('y2',date('Y'))));//$this->get_var('d2');
      if($d2) $m2 = $this->get_var('m2',date('m'));
      // if(!$d2) $d2 = date("d");
      if($m2) $y2 = $this->get_var('y2',date('Y'));
      // if(!$m2) $m2 = date("m");
      if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
      // if(!$y2) $y2 = date("Y");
      // if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

      $d = 1;//$this->get_var('d');
      $m = $m2;
      $y = $y2;
      $tgl_reg = $y.'-'.$m.'-'.$d;
      // if ($d) $m = $this->get_var('m');
   //    if (!$d) $d = date("d");
   //    if ($m) $y = $this->get_var('y');
   //    if (!$m) $m = date("m");
   //    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
   //    if (!$y) $y = date("Y");
   //    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

      $hariini = date("Y-m-d H:i:s");
      $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
      $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
      $tgl_key = date('Y-m-d', $tstamp);
      $tgl_key2 = date('Y-m-d', $tstamp2);
      $type_report = $this->get_var('type_report','daily');
      if($type_report == 'monthly'){
          $tgl_key = '01-01-'.$y2;
          $tgl_key2 = '31-12-'.$y2;
      }

      // echo $tgl_reg2."test - ".$tgl_key."";

      $rs_type_report = $base->dbQuery("SELECT 'Daily' as ket, 'daily' as id UNION ALL
                                          SELECT 'Weekly' as ket, 'weekly' as id UNION ALL
                                          SELECT 'Monthly' as ket, 'monthly' as id");
      $cb_type_report = $rs_type_report->getMenu2('type_report', $type_report, true, false, 0, 'class="textbox" id="type_report"');

      $tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
      $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
      $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

      $tgls2 .= "<select style='display:none;' name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
      $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
      $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

      if ($exc == 't') {
          $tgls = $dp->dbtstamp2string($tgl_key);
          $tgls2 = $dp->dbtstamp2string($tgl_key2);
          $tampil = '';
          $excel = '';
      } else {
          $tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
          $excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
      }

      $ifirm_id = $this->get_var('ifirm_id');
      $sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
              SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
      $rsf = $base->dbQuery($sqlf);

      $lpid = $this->get_var('lpid');
      $sqlp = "SELECT a.lpname, a.lpid, b.lpgrname
              FROM laboratory_param a,lab_paramgroup b
              WHERE a.lpgid = b.lpgid AND a.is_active = 't' AND a.is_test = 't'
              ORDER BY b.lpgrname, a.lpname";
      $rsp = $base->dbQuery($sqlp);

      //erik
      $tpl->Assign(array(
          'mod'	 => $this->get_var('mod'),
          'AWAL'	 => $tgls,
          'AKHIR'	 => $tgls2,
          'TAMPIL' => $tampil,
          'depan'	=> ($exc == 't') ? '' : '<!--',
          'belakang'	=> ($exc == 't') ? '' : '-->',
          'EXCEL'	 => $excel,
          'CBFIRM' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
          'CBPARAM'	=> $rsp->getMenu3('lpid', $lpid, true, false, 0, 'class="textbox" id="lpid"'),
          'tglkey'=> date('d M Y',strtotime($tgl_key)),
          'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
          'CB_TYPE_REPORT'	=> $cb_type_report,
      ));

      if ($this->get_var('cmd') == "act") {
          /*$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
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
                GROUP BY A.lpid,C.lpname";*/

          $addSQL = "";
          if ($ifirm_id >= 1)
              #$addSQL .= " AND f.ifirm_id = ".$ifirm_id;
              $addSQL .= " AND e.ifirm_id = ".$ifirm_id;
          elseif ($ifirm_id == -1)
              #$addSQL .= " AND COALESCE(f.ifirm_id, 0) = 0";
              $addSQL .= " AND COALESCE(e.ifirm_id, 0) = 0";

      if ($lpid)
              $addSQL .= " AND a.lpid = ".$lpid;

      $th = '';
      
      if($type_report == 'daily'){
          $sql_temp = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , DATE_PART('day',b.order_date) as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname, DATE_PART('day',b.order_date)
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

          for($x=1;$x<=$d2;$x++){
              $th .= '<th>'.$x.'</th>';
          }
      }elseif($type_report == 'weekly'){
          if($d2 > 28) {
              $addUnion = "	UNION ALL
                  (SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , 5 as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '29-{$m2}-{$y2}%' AND DATE(b.order_date) <= '{$d2}-{$m2}-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))";
          }
          $sql_temp = "SELECT aa.* FROM (
                  (SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , 1 as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '01-{$m2}-{$y2}%' AND DATE(b.order_date) <= '07-{$m2}-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
                      UNION ALL
                  (SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , 2 as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '08-{$m2}-{$y2}%' AND DATE(b.order_date) <= '14-{$m2}-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
                      UNION ALL
                  (SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , 3 as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '15-{$m2}-{$y2}%' AND DATE(b.order_date) <= '21-{$m2}-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
                      UNION ALL
                  (SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , 4 as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '22-{$m2}-{$y2}%' AND DATE(b.order_date) <= '28-{$m2}-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
                  {$addUnion}
                  ) aa";
          for($x=1;$x<=5;$x++){
              if($d2 < 29 && $x == 5) continue;
              $th .= '<th>Week - '.$x.'</th>';
          }
      }elseif($type_report == 'monthly'){
          $sql_temp = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                      , DATE_PART('month',b.order_date) as wkt
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '01-01-{$y2}%' AND DATE(b.order_date) <= '31-12-{$y2}%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname,DATE_PART('month',b.order_date)
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";
          for($x=1;$x<=12;$x++){
              $th .= '<th>'.date('M',strtotime('01-'.$x.'-'.$y2)).' - '.$y2.'</th>';
          }
      }

      $tpl->assign('TH',$th);

      $rs_temp = $base->dbQuery($sql_temp);
      while (!$rs_temp->EOF) {
          $data_temp[$rs_temp->fields['lpid']][$rs_temp->fields['wkt']] = $rs_temp->fields['rajal'] + $rs_temp->fields['ranap'];
          $rs_temp->moveNext();
      }

          $sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
                      COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
                  FROM laboratory_order_chem_detail a
                  LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
                  WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
                      AND f.regpid = b.regpid
                      AND a.is_result IS TRUE
                      $addSQL
                      --AND a.is_billed='t' AND a.lpid_parent IS NULL
                  GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
                  ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

          $sqls = "SELECT SUM(aa.jml) AS jml, SUM(aa.rajal) AS rajal, SUM(aa.ranap) AS ranap, SUM(aa.amount) AS amount
                  FROM ($sql) aa";
          $rss = $base->dbQuery($sqls);

          $totall_rj += $rss->fields['rajal'];
          $totall_ri += $rss->fields['ranap'];
          $totall += $rss->fields['jml'];
          $totall_all_uang += $rss->fields['amount'];

          if (!$exc) {
              foreach ($this->P as $k => $v)
                    $add_link .= "&".$k."=".$v;

                $link = "&mod=rekap_rain&cmd=act".$add_link;
                global $QUERY_STRING;
                $QUERY_STRING = $link;

                $p = new TeraNavbar($base);
                $rs = $p->Execute($sql, '50', '50');
                $l = "";
                $links = $p->getlinks("all", "on");

                for ($y = 0; $y < count($links); $y++)
                  $l .= $links[$y] . "&nbsp;&nbsp;";

                $tpl->assign('PREVNEXT', $l);
          } else {
              $rs = $base->dbQuery($sql);
              $tpl->assign('PREVNEXT', '');
          }

            $i = @intval($this->get_var('row') * 50);

          if ($rs->EOF) {
              $tpl->assign(array(
                  'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>',
                  'PREVNEXT'  => $base->getlang(''),
              ));
          }

          $lpgid = "";
          $subTotal = 0;
          while (!$rs->EOF) {
              $td = '';
              $td_group = '';
              //Buat yg Param Biasa
              if($type_report == 'daily'){
                  for($x=1;$x<=$d2;$x++){
                      $td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
                      $sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                  }
              }elseif($type_report == 'weekly'){
                  for($x=1;$x<=5;$x++){
                      if($d2 < 29 && $x == 5) continue;
                      $td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
                      $sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                  }
              }elseif($type_report == 'monthly'){
                  for($x=1;$x<=12;$x++){
                      $td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
                      $sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                      $total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
                  }
              }

              //Buat yg Group
              if($type_report == 'daily'){
                  for($x=1;$x<=$d2;$x++){
                      $td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
                  }
              }elseif($type_report == 'weekly'){
                  for($x=1;$x<=5;$x++){
                      if($d2 < 29 && $x == 5) continue;
                      $td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
                  }
              }elseif($type_report == 'monthly'){
                  for($x=1;$x<=12;$x++){
                      $td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
                  }
              }

              $ifirm_id_s = $ifirm_id ? $ifirm_id : '';

              if ($lpgid != $rs->fields['lpgid']) {
                  $tpl->assignDynamic('row', array(
                      'class'			=> '',
                      'vjenis'		=> '<b>'.$rs->fields['lpgrname'].'</b>',
                      'vsederhana'	=> '',
                      'vsedang'		=> '',
                      'vcanggih'		=> '',
                      'VRAJAL'		=> '',
                      'VRANAP'		=> '',
                      'vtotal'		=> '',
                      'vtotal_uang'	=> '',
                      'TD'			=> '',
                  ));

                  $tpl->parseConcatDynamic('row');
                  $lpgid = $rs->fields['lpgid'];
              }

              $jenis = $rs->fields['lpname'];
              $jml = $rs->fields['jml'];
              $jml_rj = $rs->fields['rajal'];
              $jml_ri = $rs->fields['ranap'];
              $jml_uang = $rs->fields['amount'];

              $tpl->assignDynamic('row', array(
                  'class'			=> '',
                  'vjenis'		=> '&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
                  'vsederhana'	=> '',
                  'vsedang'		=> '',
                  'vcanggih'		=> '',
                  'VRAJAL'		=> $jml_rj,
                  'VRANAP'		=> $jml_ri,
                  'vtotal'		=> $jml,
                  'vtotal_uang'	=> $exc == 't' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
                  'vlpgid'		=> '',
                  'vlpid'			=> $rs->fields['lpid'],
                  'vtgl1'			=> $tgl_key,
                  'vtgl2'			=> $tgl_key2,
                  'Vifirm_id'		=> $ifirm_id_s,
                  'TD'			=> $td,
              ));

              $total_rj += $jml_rj;
              $total_ri += $jml_ri;
              $total += $jml;
              $total_all_uang += $jml_uang;

              $subTotal_rj += $jml_rj;
              $subTotal_ri += $jml_ri;
              $subTotal += $jml;
              $sub_jml_uang += $jml_uang;

              $tpl->parseConcatDynamic('row');
              $rs->MoveNext();

              if ($lpgid != $rs->fields['lpgid']) {
                  $tpl->assignDynamic('row', array(
                      'class'			=> ' class="subtotal"',
                      'vjenis'		=> '<b>Sub Total</b>',
                      'vsederhana'	=> '',
                      'vsedang'		=> '',
                      'vcanggih'		=> '',
                      'vlpgid'		=> $lpgid,
                      'Vifirm_id'		=> $ifirm_id_s,
                      'VRAJAL'		=> '<b>'.$subTotal_rj.'</b>',
                      'VRANAP'		=> '<b>'.$subTotal_ri.'</b>',
                      'vtotal'		=> '<b>'.$subTotal.'</b>',
                      'vtotal_uang'	=> '<b>'.($exc == 't' ? trim($sub_jml_uang) : $this->format_money($base, $sub_jml_uang)).'</b>',
                      'TD'			=> $td_group,
                  ));

                  $subTotal_rj = 0;
                  $subTotal_ri = 0;
                  $subTotal = 0;
                  $sub_jml_uang = 0; //add icep
                  $tpl->parseConcatDynamic('row');
              }
          }
      } else {
          $tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>');
          $tpl->assign('PREVNEXT', '');
      }

      //Buat yg Paling Bawah
      $td_total = $td_total_all = '';
      if($type_report == 'daily'){
          for($x=1;$x<=$d2;$x++){
              $td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
              $td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
          }
      }elseif($type_report == 'weekly'){
          for($x=1;$x<=5;$x++){
              if($d2 < 29 && $x == 5) continue;
              $td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
              $td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
          }
      }elseif($type_report == 'monthly'){
          for($x=1;$x<=12;$x++){
              $td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
              $td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
          }
      }

      $tpl->assign(array(
          'LAPORAN_PEMERIKSAAN_LABORATORIUM'	=> $base->getlang('RL. 3.9 PELAYANAN REHABILITASI MEDIK'),
          'Jenis_Pemeriksaan'					=> $base->getlang('Jenis Pemeriksaan'),
          'Periode'							=> $base->getlang('Periode'),
          'FIRM'								=> $base->getlang('Penjamin'),
          'Tampil'							=> $base->getlang('Tampil'),
          'Sederhana'							=> $base->getlang('Sederhana'),
          'Sedang'							=> $base->getlang('Sedang'),
          'RAJAL'								=> $base->getlang('Rawat Jalan'),
          'RANAP'								=> $base->getlang('Rawat Inap'),
          'Total'								=> $base->getlang('Total'),
          'Total_uang'						=> $base->getlang('Total Uang'),
          'Tutup'								=> $base->getlang('Tutup'),
          's/d'								=> $base->getlang('s/d'),
          'Canggih'							=> $base->getlang('Canggih'),
          'total_sederhana'					=> $base->getlang(''),
          'total_sedang'						=> $base->getlang(''),
          'total_canggih'						=> $base->getlang(''),
          'Jumlah'							=> $base->getlang('Jumlah'),
          'Jumlah_all'						=> $base->getlang('Total Semua'),
          'Tes'								=> $base->getlang('Tes'),
          'total_rj'							=> $total_rj,
          'total_ri'							=> $total_ri,
          'total_all'							=> $total,
          'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
          'totall_rj'							=> $totall_rj,
          'totall_ri'							=> $totall_ri,
          'totall_all'						=> $totall,
          'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
          'TD_TOTAL'							=> $td_total,
          'TD_TOTAL_ALL'							=> $td_total_all,
      ));

      $this->tpl = $tpl;
    }

    function sub_rehab_medik_new($base) {
        $dp     = new dateparse;
        $tpl    = $base->_get_tpl('rehab_medik_lap_new.html');
        
        $month = $this->get_var('month');    
        if ($month) $year = $this->get_var('year');
        if (!$month) $month = date("m");    
        if (!$year) $year = date("Y");   
        
		$tpl->assign(array(
            'TITLE_REPORT'	    => $base->getLang('RL. 3.9 PELAYANAN REHABILITASI MEDIK'),
            'TIPE_REPORT'	    => $base->getLang('Tipe Report'),
            'PERIODE'     	    => $base->getLang('Periode'),
            'DAILY'     	    => $base->getLang('Daily/Weekly'),
            'MONTHLY'     	    => $base->getLang('Monthly'),
            'XLS'       	    => $base->getLang('XLS'),
            'FIND'      	    => $base->getLang('Tampil'),
            'CBM'               => $dp->get_combo_option_month_long($month),
            'CBY'               => $dp->get_combo_option_year($year,date('Y')-3,date('Y')),
            'SID'		        => MYSID,
		));
		
		$this->tpl = $tpl;
    }

    function sub_rehab_medik_show($base) {
        // if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $dp             = new dateparse;
        $tipe_laporan   = $this->get_var('tipe_laporan');
        $tipe_show      = $this->get_var('tipe_show');
        $year           = $this->get_var('year');
        $month          = $this->get_var('month');
        $month          = str_pad($month, 2, "0", STR_PAD_LEFT);
        
		if($tipe_show == 'xls') {
            header('content-type: application/vnd.ms-excel');
			
			if($tipe_laporan == 'd') {
                header('Content-Disposition: attachment; filename=rehab_medik_lap_daily.xls');
                $tpl = $base->_get_tpl('rehab_medik_lap_show_xls_daily.html');
            } else {
                header('Content-Disposition: attachment; filename=rehab_medik_lap_monthly.xls');
                $tpl = $base->_get_tpl('rehab_medik_lap_show_xls_monthly.html');
            }
        } else {
            $tpl = $base->_get_tpl('rehab_medik_lap_show.html');
        }

        $tpl->defineDynamicBlock(array('head_d','head_w','foot_d','foot_w'));
        $tpl1 =& $tpl->defineDynamicBlock('row');
        $tpl2 =& $tpl1->defineDynamicBlock('row_d');
        $tpl4 =& $tpl1->defineDynamicBlock('row_de');
        $tplw1 =& $tpl1->defineDynamicBlock('row_w');
        $tplw3 =& $tpl1->defineDynamicBlock('row_we');
        $tpl5 =& $tpl1->defineDynamicBlock('row_2');
        // $tpl3 =& $tpl2->defineDynamicBlock('row_dd');
        // $tplw2 =& $tpl2->defineDynamicBlock('row_wd');
        
        $sql_header = "SELECT mrmid, name_header
                        FROM master_rl_rehab_medik_header";

        $rs_sql_header = $base->dbQuery($sql_header);

        $r = array(); $ritem = array(); $ytd = array(); $s = 0;

        if($tipe_laporan == 'd') {
            $tipe_report = 'Daily/Weekly Report';
            $number_of_days = date('d', mktime(0,0,0,$m+1,0,$y));
            $display_daily = '';
        } else {
            $tipe_report = 'Monthly Report';
            $number_of_days = 12;
            $display_daily = 'none';
        }

        $sql_header = "SELECT mrmid AS id, name_header AS name
                        FROM master_rl_rehab_medik_header";

        $rs_sql_header = $base->dbQuery($sql_header);

        $r = array(); $ritem = array(); $ytd = array(); $s = 0;
        while(!$rs_sql_header->EOF) {
            $ritem[$s]['id'] = $rs_sql_header->fields['id'];
            $ritem[$s]['name'] = $rs_sql_header->fields['name'];
            $ritem[$s]['name_header'] = $rs_sql_header->fields['name_header'];
            $r[$rs_sql_header->fields['id']][$rs_sql_header->fields['day']] = $rs_sql_header->fields['jumlah'];
            $ytd[$rs_sql_header->fields['id']] += $rs_sql_header->fields['ytd'];
            $s++;
            $rs_sql_header->moveNext();
        }

		if(is_array($ritem) && count($ritem) > 0) {
			$no = 1; $total = 0; $dtotal = array();
			foreach($ritem as $k => $v) {				
                $subtotal = 0; $wnumber = 1; $wcount = 0; $rw = array();
                
                if($tipe_laporan == 'd') {
                    $mrmid_search = $v['id'];

                    $sql_detail =  "SELECT a.mrmid AS id, a.mrmdid ,a.name_detail AS name, b.name_header AS name_header,
                                (SELECT sum(jumlah_order) 
                                    FROM (SELECT rd.regpid ,count(rd.ptid) AS jumlah_order
                                            FROM rehab_medik_tindakan_list rd 
                                                INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                                                INNER JOIN poly_tdk_list_sub ptls ON ptls.ptiid = pt.ptiid 
                                                INNER JOIN poly_tdk_sub b ON ( b.ptsid=ptls.ptsid AND b.did=23)
                                                INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                                                INNER JOIN person p ON rg.pid = p.pid 
                                            WHERE rd.is_confirmed='t' 
                                                AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$year."'
                                                AND TO_CHAR(rd.tgl_tindakan,'MM') = '".$month."'
                                                AND ((rd.paket_parent_ptid IS NULL) OR 
                                                (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                                                AND pt.mrmdid = a.mrmdid   
                                            GROUP BY b.subname, pt.ptiid, pt.tdkname,pt.mrmdid, rd.regpid 
                                            ORDER BY pt.tdkname) 
                                    AS jumlah) 
                                AS jumlah,
                                (SELECT TO_CHAR(rd.tgl_tindakan, 'MM') AS day
                                    FROM rehab_medik_tindakan_list rd 
                                        INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                                        INNER JOIN poly_tdk_list_sub ptls ON ptls.ptiid = pt.ptiid 
                                        INNER JOIN poly_tdk_sub b ON ( b.ptsid=ptls.ptsid AND b.did=23)
                                        INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                                        INNER JOIN person p ON rg.pid = p.pid 
                                    WHERE rd.is_confirmed='t' 
                                        AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$year."'
                                        AND TO_CHAR(rd.tgl_tindakan,'MM') = '".$month."'
                                        AND ((rd.paket_parent_ptid IS NULL) OR 
                                        (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                                        AND pt.mrmdid = a.mrmdid   
                                    GROUP BY rd.tgl_tindakan
                                    ORDER BY rd.tgl_tindakan
                                )
                                AS day
                        FROM master_rl_rehab_medik_detail a
                        JOIN master_rl_rehab_medik_header b ON a.mrmid=b.mrmid
                        WHERE a.mrmid = '".$mrmid_search."'";
                    $rs_detail = $base->dbquery($sql_detail);

                    while(!$rs_detail->EOF) {
                        $tpl1->assignDynamic('row_2', array(
                            'vdescriptiond' => $rs_detail->fields['name'],					
                        ));
                        $rs_detail->moveNext();
                        $tpl1->parseConcatDynamic('row_2');

                        // for($day=1;$day<=$number_of_days;$day++) {
                        //     $tpl2->assignDynamic('row_dd', array(
                        //         'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0,
                        //         'vdd' => ''
                        //     ));
        
                        //     $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $tpl2->parseConcatDynamic('row_dd');

                        //     $tpl2->assignDynamic('row_wd', array(
                        //         // 'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
                        //         'vwd' => ''
                        //     ));
        
                        //     $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $tpl2->parseConcatDynamic('row_wd');

                        //     $tpl3->emptyParsedPage();
                        //     $tplw2->emptyParsedPage();
                        // }
                    }
                } else {
                    $mrmid_search = $v['id'];

                    $sql_detail =  "SELECT a.mrmid AS id, a.mrmdid ,a.name_detail AS name, b.name_header AS name_header,
                                (SELECT sum(jumlah_order) 
                                    FROM (SELECT rd.regpid ,count(rd.ptid) AS jumlah_order
                                            FROM rehab_medik_tindakan_list rd 
                                                INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                                                INNER JOIN poly_tdk_list_sub ptls ON ptls.ptiid = pt.ptiid 
                                                INNER JOIN poly_tdk_sub b ON ( b.ptsid=ptls.ptsid AND b.did=23)
                                                INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                                                INNER JOIN person p ON rg.pid = p.pid 
                                            WHERE rd.is_confirmed='t' 
                                                AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$year."'
                                                AND ((rd.paket_parent_ptid IS NULL) OR 
                                                (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                                                AND pt.mrmdid = a.mrmdid   
                                            GROUP BY b.subname, pt.ptiid, pt.tdkname,pt.mrmdid, rd.regpid 
                                            ORDER BY pt.tdkname) 
                                    AS jumlah) 
                                AS jumlah,
                                (SELECT TO_CHAR(rd.tgl_tindakan, 'MM') AS day
                                    FROM rehab_medik_tindakan_list rd 
                                        INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                                        INNER JOIN poly_tdk_list_sub ptls ON ptls.ptiid = pt.ptiid 
                                        INNER JOIN poly_tdk_sub b ON ( b.ptsid=ptls.ptsid AND b.did=23)
                                        INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                                        INNER JOIN person p ON rg.pid = p.pid 
                                    WHERE rd.is_confirmed='t' 
                                        AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$year."'
                                        AND ((rd.paket_parent_ptid IS NULL) OR 
                                        (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                                        AND pt.mrmdid = a.mrmdid   
                                    GROUP BY rd.tgl_tindakan
                                    ORDER BY rd.tgl_tindakan
                                )
                                AS day
                        FROM master_rl_rehab_medik_detail a
                        JOIN master_rl_rehab_medik_header b ON a.mrmid=b.mrmid
                        WHERE a.mrmid = '".$mrmid_search."'";
                    $rs_detail = $base->dbquery($sql_detail);

                    while(!$rs_detail->EOF) {
                        $tpl1->assignDynamic('row_2', array(
                            'vdescriptiond' => $rs_detail->fields['name'],					
                        ));
                        $rs_detail->moveNext();
                        $tpl1->parseConcatDynamic('row_2');

                        // for($day=1;$day<=$number_of_days;$day++) {
                        //     $tpl2->assignDynamic('row_dd', array(
                        //         'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0,
                        //         'vdd' => ''
                        //     ));
        
                        //     $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $tpl2->parseConcatDynamic('row_dd');

                        //     $tpl2->assignDynamic('row_wd', array(
                        //         // 'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
                        //         'vwd' => ''
                        //     ));
        
                        //     $dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                        //     $tpl2->parseConcatDynamic('row_wd');

                        //     $tpl3->emptyParsedPage();
                        //     $tplw2->emptyParsedPage();
                        // }
                    }
                }
				for($day=1;$day<=$number_of_days;$day++) {
					$vday = str_pad($day, 2, "0", STR_PAD_LEFT);
					$tpl1->assignDynamic('row_d', array(
                        // 'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
                        'vd' => ''
					));

					$dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
                    $tpl1->parseConcatDynamic('row_d');
                    
                    $tpl1->assignDynamic('row_de', array(
                        // 'vd' => $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0
                        'vd_subtotald' => '0'
					));

					$dtotal[$vday] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$subtotal += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$total += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					$tpl1->parseConcatDynamic('row_de');

					$rw['wcount'][$wcount] += $r[$v['id']][$vday] ? $r[$v['id']][$vday] : 0;
					if($wnumber == 1) $rw['weekly'][$wcount] .= $day . '~';

					if($wnumber <= 7) {
						$wnumber++;
					}

					if($wnumber > 7) {
						$rw['weekly'][$wcount] .= $day;
						$wcount++;
						$wnumber=1;
					}
				}

				$rw['weekly'][$wcount] .= $day - 1;

				$wtotal = array();
				foreach($rw['weekly'] as $wk => $wv) {
					$tpl1->assignDynamic('row_w', array(
                        // 'vw' => $rw['wcount'][$wk]
                        'vw' => ''
					));
					$wtotal[$wk] += $rw['wcount'][$wk];
                    $tpl1->parseConcatDynamic('row_w');
                    
                    $tpl1->assignDynamic('row_we', array(
                        // 'vw' => $rw['wcount'][$wk]
                        'vd_subtotalw' => '0'
					));
					$wtotal[$wk] += $rw['wcount'][$wk];
					$tpl1->parseConcatDynamic('row_we');
				}

				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vdescription' => $v['name'],					
					'vd_subtotal' => $tipe_laporan=='Daily' ? $subtotal : $ytd[$v['id']]
				));

				$tpl->parseConcatDynamic('row');
                $tpl2->emptyParsedPage();
                $tpl4->emptyParsedPage();
                $tpl5->emptyParsedPage();
                $tplw1->emptyParsedPage();
                $tplw3->emptyParsedPage();
			}
		} else {
			$tpl1->assignDynamic('row_d', array(
				'vd' => ''
			));

			$tpl1->assignDynamic('row_w', array(
				'vw' => ''
			));

			$tpl->assignDynamic('row', array(
				'vno' => '',
				'vpelayanan' => '',
				'vd_subtotal' => ''
			));

			$tpl->parseConcatDynamic('row');
		}

        for($day = 1; $day <= $number_of_days; $day++) {
            $vday = str_pad($day, 2, "0", STR_PAD_LEFT);
			$tpl->assignDynamic('head_d', array(
				'd' => $vday
			));

			$tpl->parseConcatDynamic('head_d');
			
			$tpl->assignDynamic('foot_d', array(
				'fd' => $dtotal[$vday]
			));

			$tpl->parseConcatDynamic('foot_d');
        }
        
		if(is_array($rw) && count($rw) > 0) {
			foreach($rw['weekly'] as $wk => $wv) {
				$tpl->assignDynamic('head_w', array(
					'w' => $wv
				));

				$tpl->parseConcatDynamic('head_w');

				$tpl->assignDynamic('foot_w', array(
					'fw' => $wtotal[$wk]
				));

				$tpl->parseConcatDynamic('foot_w');
			}
		} else {
			$tpl->assignDynamic('head_w', array(
				'w' => '-'
			));

			$tpl->assignDynamic('foot_w', array(
				'fw' => '-'
			));
		}

        $tpl->assign(array(
            'TITLE_REPORT'	    => $base->getLang('RL. 3.9 PELAYANAN REHABILITASI MEDIK ('.$tipe_report.')'),
            'PERIODE'     	    => $base->getLang('Periode'),
            'PRINT'      	    => $base->getLang('Print'),
            'colspan'           => $number_of_days,
			'colspan_weekly'    => count($rw['weekly']),
			'display_daily'     => $display_daily,
			'fd_total'	        => $total,
			'Total'             => ($tipe_laporan == 'd') ? $base->getLang('Total') : $base->getLang('YTD') . ' ' . $year,
			'Daily Report'      => ($tipe_laporan == 'd') ? $base->getLang('Daily/Weekly Report') : $base->getLang('Monthly Report'),
            'vperiode'          => ($tipe_laporan == 'd') ? ($dp->monthnamelong[ltrim($month,'0')] . ' ' . $year) : $year,
            'TIPE_SHOW'         => ($tipe_laporan == 'd') ? 'Tanggal' : 'Bulan',
            'SID'		        => MYSID,
		));

        $this->tpl = $tpl;
    }
    // end hendri 07-07-2018

	function sub_rehab_medik_new_old($base)
	{
		$is_excel = $this->get_var('is_excel',0);
		$xls = ($is_excel==1) ? true : false;
		$inp = $this->get_var('inp');
		// $base->db->debug = true;
		//if($_SESSION['userdata']->pid==2) $base->db->debug = false; # debug
		if ($xls) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			// $tpl = $base->_get_tpl('rehab_medik_lap_excel.html');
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

		$info = $this->_general_info($base);
		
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
		
		$sql_header1 = "SELECT a.mrmid, a.name_header
                        FROM master_rl_rehab_medik_header a";
        
        $rs_sql_header1         = $base->dbQuery($sql_header1);
        
        if($rs_sql_header1->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        while(!$rs_sql_header1->EOF){
            
           $mrmid_search = $rs_sql_header1->fields['mrmid'];
           
           $sql_isi =  "SELECT a.mrmid, a.mrmdid ,a.name_detail,
                        (SELECT sum(jumlah_order) FROM(SELECT rd.regpid ,count(rd.ptid) AS jumlah_order
                         FROM rehab_medik_tindakan_list rd 
                         INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                         INNER JOIN poly_tdk_list_sub ptls ON ptls.ptiid = pt.ptiid 
                         INNER JOIN poly_tdk_sub b ON ( b.ptsid=ptls.ptsid AND b.did=23)
                         INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                         INNER JOIN person p ON rg.pid = p.pid 
                         WHERE rd.is_confirmed='t' 
                         AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$ynow."'
                         AND ((rd.paket_parent_ptid IS NULL) OR 
                         (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                         AND pt.mrmdid = a.mrmdid   
                         GROUP BY b.subname, pt.ptiid, pt.tdkname,pt.mrmdid, rd.regpid 
                         ORDER BY pt.tdkname ) AS jumlah) AS jumlah
                        FROM master_rl_rehab_medik_detail a
                        WHERE a.mrmid = '".$mrmid_search."'";
           
           $resisi1            = $base->dbquery($sql_isi);
           
           $isi    = '';
           $no =1;
           $jumlah = 0;

           // echo"<pre>";
           // var_dump($info['kode_rs']);
           // echo"</pre>";

           while (!$resisi1->EOF){
                  
                  if($resisi1->fields['jumlah']==null){
                    $jumlah = 0;
                  }else{
                    $jumlah = intval($resisi1->fields['jumlah']);
                  }
                  
                  $isi    .= ($xls) ? "<tr>
                  			   <td align=center >".$info['kode_provinsi']."</td>
                  			   <td align=center >".$info['city']."</td>
                  			   <td align=center >".$info['kode_rs']."</td>
                  			   <td align=center >".$info['nama_rs']."</td>
                  			   <td align=center >".$ynow."</td>
                               <td align=center >".$rs_sql_header1->fields['mrmid'].'.'.$no++."</td>
                               <td >".$resisi1->fields['name_detail']."</td>
                               <td align=center>".$jumlah."</td>
                              </tr>" : "<tr style='font-size:12px;'>
                               <td style='padding:4px' width=2 align=center >".$rs_sql_header1->fields['mrmid'].'.'.$no++."</td>
                               <td style='padding:4px' width=2 >".$resisi1->fields['name_detail']."</td>
                               <td style='padding:4px' width=2 align=center>".$jumlah."</td>
                              </tr>";
                   $total_jumlah += $jumlah;
                   $resisi1->moveNext();  
           }
           
           $header = ($xls) ? "<tr>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center>".$info['kode_provinsi']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center>".$info['city']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center>".$info['kode_rs']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center>".$info['nama_rs']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center>".$ynow."</td>
                      <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" align=center><strong>".$rs_sql_header1->fields['mrmid']."</strong></td>
                      <td colspan=2 style=\"background: none repeat scroll 0 0 #dfe8f6\"><strong>".$rs_sql_header1->fields['name_header']."</strong></td>
                      </tr>" : "<tr>
                      <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center><strong>".$rs_sql_header1->fields['mrmid']."</strong></td>
                      <td colspan=12 style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px><strong>".$rs_sql_header1->fields['name_header']."</strong></td>
                      </tr>"; 
            
           $tpl->assignDynamic('row',array(
                'VNO'              => $no++,
                'DID'              => ($rs_sql_header1->fields['mrmid'] != $mrmid)?$header:'',
                'ISI'              => $isi,

            ));
            $mrmid = $rs_sql_header1->fields['mrmid']; 
            $tpl->parseConcatDynamic('row');                
            $rs_sql_header1->movenext();
            
        }
        
		$tpl->assign(array(
		'TOTAL2'	=> $total2,
		'NAMA2'		=> $base->getlang('Jenis Tindakan'),
		'Jumlah'	=>$base->getlang('Jumlah'),
		'Total'		=>$base->getlang('Total'),
        'VTotal'		=>$total_jumlah,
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
		'thn' => $this->get_var('ryear'),
		));
		
		$tpl->assign($this->_general_info($base));
		
		$this->tpl = $tpl;
	}

	function sub_rehab_medik_new___26062015($base)
	{
		$is_excel = $this->get_var('is_excel',0);
		$xls = ($is_excel==1) ? true : false;
		$inp = $this->get_var('inp');
		// $base->db->debug = true;
		//if($_SESSION['userdata']->pid==2) $base->db->debug = false; # debug
		if ($xls) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			// $tpl = $base->_get_tpl('rehab_medik_lap_excel.html');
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

		$info = $this->_general_info($base);
		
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
		
		$sql_header1 = "SELECT a.mrmid, a.name_header
                        FROM master_rl_rehab_medik_header a";
        
        $rs_sql_header1         = $base->dbQuery($sql_header1);
        
        if($rs_sql_header1->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        while(!$rs_sql_header1->EOF){
            
           $mrmid_search = $rs_sql_header1->fields['mrmid'];
           
           $sql_isi =  "SELECT a.mrmid, a.mrmdid ,a.name_detail,
                        (SELECT sum(jumlah_order) FROM(SELECT rd.regpid ,count(rd.ptid) AS jumlah_order
                         FROM rehab_medik_tindakan_list rd 
                         INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                         INNER JOIN poly_tdk_sub b ON ( pt.ptsid=b.ptsid AND b.did=23)
                         INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                         INNER JOIN person p ON rg.pid = p.pid 
                         WHERE rd.is_confirmed='t' 
                         AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$ynow."'
                         AND ((rd.paket_parent_ptid IS NULL) OR 
                         (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                         AND pt.mrmdid = a.mrmdid   
                         GROUP BY b.subname, pt.ptiid, pt.tdkname,pt.mrmdid, rd.regpid 
                         ORDER BY pt.tdkname ) AS jumlah) AS jumlah
                        FROM master_rl_rehab_medik_detail a
                        WHERE a.mrmid = '".$mrmid_search."'";
           
           $resisi1            = $base->dbquery($sql_isi);
           
           $isi    = '';
           $no =1;
           $jumlah = 0;

           // echo"<pre>";
           // var_dump($info['kode_rs']);
           // echo"</pre>";

           while (!$resisi1->EOF){
                  
                  if($resisi1->fields['jumlah']==null){
                    $jumlah = 0;
                  }else{
                    $jumlah = intval($resisi1->fields['jumlah']);
                  }
                  
                  $isi    .= ($xls) ? "<tr style='font-size:12px;'>
                  			   <td style='padding:4px' width=2 align=center >".$info['kode_provinsi']."</td>
                  			   <td style='padding:4px' width=2 align=center >".$info['city']."</td>
                  			   <td style='padding:4px' width=2 align=center >".$info['kode_rs']."</td>
                  			   <td style='padding:4px' width=2 align=center >".$info['nama_rs']."</td>
                  			   <td style='padding:4px' width=2 align=center >".$ynow."</td>
                               <td style='padding:4px' width=2 align=center >".$rs_sql_header1->fields['mrmid'].'.'.$no++."</td>
                               <td style='padding:4px' width=2 >".$resisi1->fields['name_detail']."</td>
                               <td style='padding:4px' width=2 align=center>".$jumlah."</td>
                              </tr>" : "<tr style='font-size:12px;'>
                               <td style='padding:4px' width=2 align=center >".$rs_sql_header1->fields['mrmid'].'.'.$no++."</td>
                               <td style='padding:4px' width=2 >".$resisi1->fields['name_detail']."</td>
                               <td style='padding:4px' width=2 align=center>".$jumlah."</td>
                              </tr>";
                   $total_jumlah += $jumlah;
                   $resisi1->moveNext();  
           }
           
           $header = ($xls) ? "<tr>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center>".$info['kode_provinsi']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center>".$info['city']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center>".$info['kode_rs']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center>".$info['nama_rs']."</td>
           			  <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center>".$ynow."</td>
                      <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center><strong>".$rs_sql_header1->fields['mrmid']."</strong></td>
                      <td colspan=12 style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px><strong>".$rs_sql_header1->fields['name_header']."</strong></td>
                      </tr>" : "<tr>
                      <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center><strong>".$rs_sql_header1->fields['mrmid']."</strong></td>
                      <td colspan=12 style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px><strong>".$rs_sql_header1->fields['name_header']."</strong></td>
                      </tr>"; 
            
           $tpl->assignDynamic('row',array(
                'VNO'              => $no++,
                'DID'              => ($rs_sql_header1->fields['mrmid'] != $mrmid)?$header:'',
                'ISI'              => $isi,

            ));
            $mrmid = $rs_sql_header1->fields['mrmid']; 
            $tpl->parseConcatDynamic('row');                
            $rs_sql_header1->movenext();
            
        }
        
		$tpl->assign(array(
		'TOTAL2'	=> $total2,
		'NAMA2'		=> $base->getlang('Jenis Tindakan'),
		'Jumlah'	=>$base->getlang('Jumlah'),
		'Total'		=>$base->getlang('Total'),
        'VTotal'		=>$total_jumlah,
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
		'thn' => $this->get_var('ryear'),
		));
		
		$tpl->assign($this->_general_info($base));
		
		$this->tpl = $tpl;
	}

	function sub_rehab_medik_new___________23062015($base)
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
		
		$sql_header1 = "SELECT a.mrmid, a.name_header
                        FROM master_rl_rehab_medik_header a";
        
        $rs_sql_header1         = $base->dbQuery($sql_header1);
        
        if($rs_sql_header1->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        while(!$rs_sql_header1->EOF){
            
           $mrmid_search = $rs_sql_header1->fields['mrmid'];
           
           $sql_isi =  "SELECT a.mrmid, a.mrmdid ,a.name_detail,
                        (SELECT sum(jumlah_order) FROM(SELECT rd.regpid ,count(rd.ptid) AS jumlah_order
                         FROM rehab_medik_tindakan_list rd 
                         INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
                         INNER JOIN poly_tdk_sub b ON ( pt.ptsid=b.ptsid AND b.did=23)
                         INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
                         INNER JOIN person p ON rg.pid = p.pid 
                         WHERE rd.is_confirmed='t' 
                         AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '".$ynow."'
                         AND ((rd.paket_parent_ptid IS NULL) OR 
                         (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL))
                         AND pt.mrmdid = a.mrmdid   
                         GROUP BY b.subname, pt.ptiid, pt.tdkname,pt.mrmdid, rd.regpid 
                         ORDER BY pt.tdkname ) AS jumlah) AS jumlah
                        FROM master_rl_rehab_medik_detail a
                        WHERE a.mrmid = '".$mrmid_search."'";
           
           $resisi1            = $base->dbquery($sql_isi);
           
           $isi    = '';
           $no =1;
           $jumlah = 0;
           while (!$resisi1->EOF){
                  
                  if($resisi1->fields['jumlah']==null){
                    $jumlah = 0;
                  }else{
                    $jumlah = intval($resisi1->fields['jumlah']);
                  }
                  
                  $isi    .= "<tr style='font-size:12px;'>
                               <td style='padding:4px' width=2 align=center >".$rs_sql_header1->fields['mrmid'].'.'.$no++."</td>
                               <td style='padding:4px' width=2 >".$resisi1->fields['name_detail']."</td>
                               <td style='padding:4px' width=2 align=center>".$jumlah."</td>
                              </tr>";
                   $total_jumlah += $jumlah;
                   $resisi1->moveNext();  
           }
           
           $header = "<tr>
                      <td  style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px align=center><strong>".$rs_sql_header1->fields['mrmid']."</strong></td>
                      <td colspan=12 style=\"background: none repeat scroll 0 0 #dfe8f6\" height=30px><strong>".$rs_sql_header1->fields['name_header']."</strong></td>
                      </tr>"; 
            
           $tpl->assignDynamic('row',array(
                'VNO'              => $no++,
                'DID'              => ($rs_sql_header1->fields['mrmid'] != $mrmid)?$header:'',
                'ISI'              => $isi,

            ));
            $mrmid = $rs_sql_header1->fields['mrmid']; 
            $tpl->parseConcatDynamic('row');                
            $rs_sql_header1->movenext();
            
        }
        
		$tpl->assign(array(
		'TOTAL2'	=> $total2,
		'NAMA2'		=> $base->getlang('Jenis Tindakan'),
		'Jumlah'	=>$base->getlang('Jumlah'),
		'Total'		=>$base->getlang('Total'),
        'VTotal'		=>$total_jumlah,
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

	function sub_rehab_medik_new19Juni2014($base)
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
			$tpl = $base->_get_tpl('rehab_medik_lap_back_up.html');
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
			// $tpl=$base->_get_tpl('rl_lab_new_excel.html');
			$tpl=$base->_get_tpl('rl_lab_new_kadua_excel.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratorium_biaya_pemeriksaan.'.xls);
		}
		
		$tpl->defineDynamicBlock('row');

		$info = $this->_general_info($base); // report.inc.php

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
					'VKODE_PROP'=>$info['kode_provinsi'],
					'VCITY'=>$info['city'],
					'VKODE_RS2'=>$info['kode_rs'],
					'VNAMA_RS'=>$info['nama_rs'],
					'VTAHUN'=>$ynow,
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
			'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			'VTAHUN'=>$ynow,
			));
	
		
	
	
		$this->tpl=$tpl;
}/*}}}*/
    
	function sub_lab_new__________23062015($base)/*{{{*/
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
          // $tpl=$base->_get_tpl('xls_rl_rad.html');
     		$tpl=$base->_get_tpl('xls_rl_rad_aslina.html');
          	header('content-type: application/vnd.ms-excel');
          	header('Content-Disposition: attachment; filename='.$type_name.''.'kegiatan_radiologi'.'.xls');
        } else $tpl=$base->_get_tpl('rl_rad_new.html');
		
		$tpl->defineDynamicBlock(array('row'));

		$info=$this->_general_info($base); // report.inc.php
		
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
				GROUP BY d.rgrid, d.rad_group_name, a.rsid, e.jenis_periksa ORDER BY UPPER(d.rad_group_name), UPPER(e.jenis_periksa)";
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
		'VKODE_PROP'=>$info['kode_provinsi'],
		'VCITY'=>$info['city'],
		'VKODE_RS2'=>$info['kode_rs'],
		));
		
		$this->tpl = $tpl;
	}


function sub_radiologi____23062015($base)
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
				GROUP BY d.rgrid, d.rad_group_name, a.rsid, e.jenis_periksa ORDER BY UPPER(d.rad_group_name), UPPER(e.jenis_periksa)";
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

	function sub_radiologi_lama($base)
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
    

	function sub_pembedahan($base)
	{
		//$base->db->debug =true;
     if($this->get_var('Submit')=='xls') {
          // $tpl=$base->_get_tpl('xls_pembedahan.html');
     	$tpl=$base->_get_tpl('xls_pembedahan_seram.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'pembedahan'.'.xls');
        } else $tpl=$base->_get_tpl('pembedahan.html');
		
        $tpl->defineDynamicBlock(array('row'));

        $info=$this->_general_info($base); // report.inc.php
		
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
		
        $SQL_TINDAKAN_OPERASI = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,

                                /*Start Total Operasi*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS total,
                                /*End Total Operasi*/
                                
                                /*Start Operasi Khusus*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 1 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS khusus,
                                /*End Operasi Khusus*/
                                
                                /*Start Operasi Sedang*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 3 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS sedang,
                                /*End Operasi Sedang*/
                                
                                /*Start Operasi Besar*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 2 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS besar,
                                /*End Operasi Besar*/
                                
                                /*Start Operasi Kecil*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 4 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS kecil
                                /*End Operasi Kecil*/
                                
                                FROM master_layanan_rl a 
                                WHERE a.rl_id = 10
                                
                                UNION ALL
                                
                                SELECT '999' AS lrl_id, 'Total' AS nama_layanan,
                                /*Start Total Operasi*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS total,
                                /*End Total Operasi*/
                                
                                /*Start Operasi Khusus*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 1 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS khusus,
                                /*End Operasi Khusus*/
                                
                                /*Start Operasi Sedang*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 3 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS sedang,
                                /*End Operasi Sedang*/
                                
                                /*Start Operasi Besar*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 2 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS besar,
                                /*End Operasi Besar*/
                                
                                /*Start Operasi Kecil*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 4 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS kecil
                                /*End Operasi Kecil*/
                                
                                ) AS rl_pembedahan";
                                
        $RS = $base->dbQuery($SQL_TINDAKAN_OPERASI);
        $style2= '';
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
            $no2 = '';
			while(!$RS->EOF){
                 
            if($RS->fields['lrl_id']=='999'){
                $no2 = '';
                $style2 = "background-color:#B7B7B7;";
            }else{
               $no2 = $no++;
               $style2 = "";
            }
            
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no2,
                    'VJENISOPERASI' 		=> $RS->fields['nama_layanan'],
                    'VTOTALJENISOPERASI' 		=> $RS->fields['total'],
                    'VJENISOPERASIKHUSUS' 		=> $RS->fields['khusus'],
                    'VJENISOPERASIBESAR' 		=> $RS->fields['besar'],
                    'VJENISOPERASISEDANG' 		=> $RS->fields['sedang'],
                    'VJENISOPERASIKECIL' 		=> $RS->fields['kecil'],
                    'VSTYLE' 		=> $style2,
                   
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        //$TOTAL = $TOTAL; 
        
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
			'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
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

    function sub_pembedahan________23062015($base)
	{
		//$base->db->debug =true;
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_pembedahan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'pembedahan'.'.xls');
        } else $tpl=$base->_get_tpl('pembedahan.html');
		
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
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
        $SQL_TINDAKAN_OPERASI = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,

                                /*Start Total Operasi*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS total,
                                /*End Total Operasi*/
                                
                                /*Start Operasi Khusus*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 1 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS khusus,
                                /*End Operasi Khusus*/
                                
                                /*Start Operasi Sedang*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 3 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS sedang,
                                /*End Operasi Sedang*/
                                
                                /*Start Operasi Besar*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 2 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS besar,
                                /*End Operasi Besar*/
                                
                                /*Start Operasi Kecil*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan = a.lrl_id AND e.otid = 4 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS kecil
                                /*End Operasi Kecil*/
                                
                                FROM master_layanan_rl a 
                                WHERE a.rl_id = 10
                                
                                UNION ALL
                                
                                SELECT '999' AS lrl_id, 'Total' AS nama_layanan,
                                /*Start Total Operasi*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS total,
                                /*End Total Operasi*/
                                
                                /*Start Operasi Khusus*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 1 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS khusus,
                                /*End Operasi Khusus*/
                                
                                /*Start Operasi Sedang*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 3 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS sedang,
                                /*End Operasi Sedang*/
                                
                                /*Start Operasi Besar*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 2 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS besar,
                                /*End Operasi Besar*/
                                
                                /*Start Operasi Kecil*/
                                (SELECT COUNT(x.regpid)
                                FROM or_order x
                                LEFT JOIN or_order_tdk b ON (x.ooid = b.ooid)
                                JOIN or_tindakan c ON (b.otdkid = c.otdkid)
                                JOIN or_jenis d ON (c.orjid = d.orjid)
                                JOIN or_type e ON (e.otid = x.or_type)
                                WHERE c.jenis_kegiatan IN (SELECT lrl_id FROM master_layanan_rl WHERE rl_id = 10) AND e.otid = 4 AND TO_CHAR(x.tgl_operasi,'YYYY')='".$ynow."') AS kecil
                                /*End Operasi Kecil*/
                                
                                ) AS rl_pembedahan";
                                
        $RS = $base->dbQuery($SQL_TINDAKAN_OPERASI);
        $style2= '';
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
            $no2 = '';
			while(!$RS->EOF){
                 
            if($RS->fields['lrl_id']=='999'){
                $no2 = '';
                $style2 = "background-color:#B7B7B7;";
            }else{
               $no2 = $no++;
               $style2 = "";
            }
            
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no2,
                    'VJENISOPERASI' 		=> $RS->fields['nama_layanan'],
                    'VTOTALJENISOPERASI' 		=> $RS->fields['total'],
                    'VJENISOPERASIKHUSUS' 		=> $RS->fields['khusus'],
                    'VJENISOPERASIBESAR' 		=> $RS->fields['besar'],
                    'VJENISOPERASISEDANG' 		=> $RS->fields['sedang'],
                    'VJENISOPERASIKECIL' 		=> $RS->fields['kecil'],
                    'VSTYLE' 		=> $style2,
                   
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        //$TOTAL = $TOTAL; 
        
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

	function sub_pembedahan_22April2014($base)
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
          // $tpl=$base->_get_tpl('xls_perinatologi.html');
     	$tpl=$base->_get_tpl('xls_perinatologi_bidadari.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'perinatologi'.'.xls');
        } else $tpl=$base->_get_tpl('perinatologi.html');
		
		$info=$this->_general_info($base); // report.inc.php 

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
			'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			// 'VTAHUN'=>$ynow,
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

	function sub_perinatologi____23062015($base)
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
          // $tpl=$base->_get_tpl('xls_kebidanan.html');
     		$tpl=$base->_get_tpl('xls_kebidanan_sutisna.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kebidanan'.'.xls');
        } else $tpl=$base->_get_tpl('kebidanan.html');

		$tpl->defineDynamicBlock(array('row'));

		$info=$this->_general_info($base);
		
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
		
                $SQL_TINDAKAN = "SELECT * FROM (SELECT a.keterangan, a.lrl_id, a.nama_layanan,

                                /* Start Rumah Sakit */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS rumah_sakit,
                                /* END Rumah Sakit */
                                
                                /* Start Bidan */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS bidan,
                                /* End Bidan */

                                /* Start Puskesmas */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS puskesmas,
                                /* End Puskesmas */

                                /* Start ASKES Lainnya */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS askes_lainnya,
                                /* End ASKES Lainnya */
                                
                                /* Start Jumlah Hidup */
                                  (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup,
                                    /* End Jumlah Hidup */
                                
                                    /*  Start Jumlah Mati */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NOT NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati,
                                    /* End Jumlah Mati */
                                
                                     /* Start Jumlah Mati + Hidup */
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NOT NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS total,
                                        /* End Jumlah Mati + Hidup */
                                        /* Start Jumlah Hidup Non Medis */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup_nonmedis,
                                        /* End Jumlah Hidup Non Medis */
                                        
                                        /* Start Jumlah Mati Non Medis */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati_nonmedis,
                                        /* End Jumlah Mati Non Medis */
                                        
                                        /* Start Jumlah Hidup Mati Non Medis */
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)+(SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS jumlah_mati_hidup_nonmedis,
                                        /* End Jumlah Hidup Mati Non Medis */
                                        
                                        /* Start Jumlah Hidup Keinginan Sendiri*/
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup_nonrujuk,
                                        /* End Jumlah Hidup Keinginan Sendiri */
                                        
                                        /* Start Jumlah Mati Keinginan Sendiri*/
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati_nonrujuk,
                                        /* End Jumlah Mati Keinginan Sendiri */
                                        
                                        /* Start Jumlah Hidup Mati Keinginan Sendiri*/
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)+(SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS jumlah_hidup_mati_nonrujuk,
                                        /* End Jumlah Hidup Mati Keinginan Sendiri */
                                
                                         /* Start Jumlah Hidup Mati Rujuk */
                                         (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.reg_status IN ('rujuk') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                         AS rujuk
                                 /* End Jumlah Hidup Mati Rujuk */
                                
                                FROM master_layanan_rl a WHERE a.rl_id = 8) AS kebidanan
                                
                                ORDER BY lrl_id
                                ";

        $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
			while(!$RS->EOF){
			    //$TOTAL += $RS->fields['jumlah'];
                $total_rujuk_rs                             += $RS->fields['rumah_sakit'];
                $total_rujuk_bidan                          += $RS->fields['bidan'];
                $total_rujuk_askes_lainnya                  += $RS->fields['askes_lainnya'];
                $total_rujuk_askes_puskesmas                += $RS->fields['puskesmas'];
                $total_rujuk_jumlah_hidup                   += $RS->fields['jumlah_hidup'];
				$total_rujuk_jumlah_mati                    += $RS->fields['jumlah_mati'];
                $total_rujuk_jumlah_mati_hidup              += $RS->fields['total'];
                $total_rujuk_jumlah_hidup_nonmedis                += $RS->fields['jumlah_hidup_nonmedis'];
                $total_rujuk_jumlah_mati_nonmedis                 += $RS->fields['jumlah_mati_nonmedis'];
                $total_rujuk_jumlah_mati_hidup_nonmedis           += $RS->fields['jumlah_mati_hidup_nonmedis'];
                $total_rujuk_jumlah_hidup_nonrujuk                += $RS->fields['jumlah_hidup_nonrujuk'];
                $total_rujuk_jumlah_mati_nonrujuk                 += $RS->fields['jumlah_mati_nonrujuk'];
                $total_rujuk_jumlah_hidup_mati_nonrujuk           += $RS->fields['jumlah_hidup_mati_nonrujuk'];
                $total_rujuk                                      += $RS->fields['rujuk'];
                
                if($no_temp == $RS->fields['keterangan']){
                    $no = '';
                }else{
                    $no = $RS->fields['keterangan'];
                }
                
                $tpl->assignDynamic('row',array(
					'VNO' 		                                => $no,
                    'VJENISTINDAKAN' 	                      	=> $RS->fields['nama_layanan'],
                    'VRUJUK_RS' 	                           	=> $RS->fields['rumah_sakit'],
                    'VRUJUK_BIDAN' 	                        	=> $RS->fields['bidan'],
                    'VRUJUK_PUSKESMAS' 	                    	=> $RS->fields['puskesmas'],
                    'VRUJUK_ASKES_LAINNYA' 	                	=> $RS->fields['askes_lainnya'],
                    'VRUJUK_JUMLAH_HIDUP' 		                => $RS->fields['jumlah_hidup'],
                    'VRUJUK_JUMLAH_MATI' 		                => $RS->fields['jumlah_mati'],
                    'VRUJUK_JUMLAH_MATI_HIDUP' 		            => $RS->fields['total'],
                    'VRUJUK_JUMLAH_HIDUP_NONMEDIS' 		        => $RS->fields['jumlah_hidup_nonmedis'],
                    'VRUJUK_JUMLAH_MATI_NONMEDIS' 		        => $RS->fields['jumlah_mati_nonmedis'],
                    'VRUJUK_JUMLAH_MATI_HIDUP_NONMEDIS' 		=> $RS->fields['jumlah_mati_hidup_nonmedis'],
                    'VRUJUK_JUMLAH_HIDUP_NONRUJUK' 		        => $RS->fields['jumlah_hidup_nonrujuk'],
                    'VRUJUK_JUMLAH_MATI_NONRUJUK' 		        => $RS->fields['jumlah_mati_nonrujuk'],
                    'VRUJUK_JUMLAH_HIDUP_MATI_NONRUJUK' 		        => $RS->fields['jumlah_hidup_mati_nonrujuk'],
                    'VRUJUK' 		                                     => $RS->fields['rujuk'],
				));
				
                $no_temp = $RS->fields['keterangan'];
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        $total_rujuk_rs                         = $total_rujuk_rs;  
        $total_rujuk_bidan                      = $total_rujuk_bidan;  
        $total_rujuk_askes_lainnya              = $total_rujuk_askes_lainnya;       
        $total_rujuk_askes_puskesmas            = $total_rujuk_askes_puskesmas;
        $total_rujuk_jumlah_hidup               = $total_rujuk_jumlah_hidup;
        $total_rujuk_jumlah_mati                = $total_rujuk_jumlah_mati;
        $total_rujuk_jumlah_mati_hidup          = $total_rujuk_jumlah_mati_hidup;
        $total_rujuk_jumlah_hidup_nonmedis      = $total_rujuk_jumlah_hidup_nonmedis;
        $total_rujuk_jumlah_mati_nonmedis       = $total_rujuk_jumlah_mati_nonmedis;
        $total_rujuk_jumlah_mati_hidup_nonmedis = $total_rujuk_jumlah_mati_hidup_nonmedis;
        $total_rujuk_jumlah_hidup_nonrujuk      = $total_rujuk_jumlah_hidup_nonrujuk;
        $total_rujuk_jumlah_mati_nonrujuk       = $total_rujuk_jumlah_mati_nonrujuk;
        $total_rujuk_jumlah_hidup_mati_nonrujuk  =$total_rujuk_jumlah_hidup_mati_nonrujuk  ;
        $total_rujuk  =$total_rujuk ;
		
        $tpl->assign(array(
			'VKODE_RS'                           		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'                           		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'                           		=> $ryear,
			'VTAHUN'	                            	=> $ynow,
            'VT_RUJUK_RS'                       		=> $total_rujuk_rs,
            'VT_RUJUK_BIDAN'	                       	=> $total_rujuk_bidan,
            'VT_RUJUK_ASKES_LAINNYA'            		=> $total_rujuk_askes_lainnya,
            'VT_RUJUK_PUSKESMAS'	                   	=> $total_rujuk_askes_puskesmas,
            'VT_RUJUK_JUMLAH_HIDUP'	                	=> $total_rujuk_jumlah_hidup,
            'VT_RUJUK_JUMLAH_MATI'	                 	=> $total_rujuk_jumlah_mati,
            'VT_RUJUK_JUMLAH_MATI_HIDUP'		        => $total_rujuk_jumlah_mati_hidup,
            'VT_RUJUK_JUMLAH_HIDUP_NONMEDIS'		    => $total_rujuk_jumlah_hidup_nonmedis,
            'VT_RUJUK_JUMLAH_MATI_NONMEDIS'		        => $total_rujuk_jumlah_mati_nonmedis,
            'VT_RUJUK_JUMLAH_MATI_HIDUP_NONMEDIS'		=> $total_rujuk_jumlah_mati_hidup_nonmedis,
            'VT_RUJUK_JUMLAH_HIDUP_NONRUJUK'    		=> $total_rujuk_jumlah_hidup_nonrujuk,
            'VT_RUJUK_JUMLAH_MATI_NONRUJUK'    		    => $total_rujuk_jumlah_mati_nonrujuk,
            'VT_RUJUK_JUMLAH_HIDUP_MATI_NONRUJUK'    		    => $total_rujuk_jumlah_hidup_mati_nonrujuk,
            'VT_RUJUK'    		    => $total_rujuk,
            'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			// 'VTAHUN'=>$ynow,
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

	function sub_kebidanan_________23062015($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_kebidanan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kebidanan'.'.xls');
        } else $tpl=$base->_get_tpl('kebidanan.html');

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
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
                $SQL_TINDAKAN = "SELECT * FROM (SELECT a.keterangan, a.lrl_id, a.nama_layanan,

                                /* Start Rumah Sakit */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS rumah_sakit,
                                /* END Rumah Sakit */
                                
                                /* Start Bidan */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS bidan,
                                /* End Bidan */

                                /* Start Puskesmas */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS puskesmas,
                                /* End Puskesmas */

                                /* Start ASKES Lainnya */
                                (SELECT count(regpid) FROM (SELECT xx.regpid
                                 FROM patient_tindakan xx 
                                 JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                 JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                 WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                 AS askes_lainnya,
                                /* End ASKES Lainnya */
                                
                                /* Start Jumlah Hidup */
                                  (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                   FROM patient_tindakan xx 
                                   JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                   JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                   WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup,
                                    /* End Jumlah Hidup */
                                
                                    /*  Start Jumlah Mati */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NOT NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati,
                                    /* End Jumlah Mati */
                                
                                     /* Start Jumlah Mati + Hidup */
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.referrer_dr IN ('Dalam R.S.') AND zz.dead_time IS NOT NULL AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk = 3) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('2')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) + (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('1','8')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS total,
                                        /* End Jumlah Mati + Hidup */
                                        /* Start Jumlah Hidup Non Medis */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup_nonmedis,
                                        /* End Jumlah Hidup Non Medis */
                                        
                                        /* Start Jumlah Mati Non Medis */
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati_nonmedis,
                                        /* End Jumlah Mati Non Medis */
                                        
                                        /* Start Jumlah Hidup Mati Non Medis */
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)+(SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.id_perujuk_luar IN (SELECT plid FROM perujuk_luar WHERE tipe_perujuk IN ('5','6','7')) AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS jumlah_mati_hidup_nonmedis,
                                        /* End Jumlah Hidup Mati Non Medis */
                                        
                                        /* Start Jumlah Hidup Keinginan Sendiri*/
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_hidup_nonrujuk,
                                        /* End Jumlah Hidup Keinginan Sendiri */
                                        
                                        /* Start Jumlah Mati Keinginan Sendiri*/
                                        (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit) AS jumlah_mati_nonrujuk,
                                        /* End Jumlah Mati Keinginan Sendiri */
                                        
                                        /* Start Jumlah Hidup Mati Keinginan Sendiri*/
                                        ((SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)+(SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.dead_time IS NOT NULL  AND zz.referrer_dr IN ('Keinginan Sendiri') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)) AS jumlah_hidup_mati_nonrujuk,
                                        /* End Jumlah Hidup Mati Keinginan Sendiri */
                                
                                         /* Start Jumlah Hidup Mati Rujuk */
                                         (SELECT count(regpid) FROM (SELECT xx.regpid
                                         FROM patient_tindakan xx 
                                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                                         JOIN regpatient zz ON (xx.regpid = zz.regpid)
                                         WHERE yy.jenis_kegiatan_kebidanan = a.lrl_id   AND zz.reg_status IN ('rujuk') AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."' GROUP BY xx.regpid) AS rujuk_rumah_sakit)
                                         AS rujuk
                                 /* End Jumlah Hidup Mati Rujuk */
                                
                                FROM master_layanan_rl a WHERE a.rl_id = 8) AS kebidanan
                                
                                ORDER BY lrl_id
                                ";

        $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
			while(!$RS->EOF){
			    //$TOTAL += $RS->fields['jumlah'];
                $total_rujuk_rs                             += $RS->fields['rumah_sakit'];
                $total_rujuk_bidan                          += $RS->fields['bidan'];
                $total_rujuk_askes_lainnya                  += $RS->fields['askes_lainnya'];
                $total_rujuk_askes_puskesmas                += $RS->fields['puskesmas'];
                $total_rujuk_jumlah_hidup                   += $RS->fields['jumlah_hidup'];
				$total_rujuk_jumlah_mati                    += $RS->fields['jumlah_mati'];
                $total_rujuk_jumlah_mati_hidup              += $RS->fields['total'];
                $total_rujuk_jumlah_hidup_nonmedis                += $RS->fields['jumlah_hidup_nonmedis'];
                $total_rujuk_jumlah_mati_nonmedis                 += $RS->fields['jumlah_mati_nonmedis'];
                $total_rujuk_jumlah_mati_hidup_nonmedis           += $RS->fields['jumlah_mati_hidup_nonmedis'];
                $total_rujuk_jumlah_hidup_nonrujuk                += $RS->fields['jumlah_hidup_nonrujuk'];
                $total_rujuk_jumlah_mati_nonrujuk                 += $RS->fields['jumlah_mati_nonrujuk'];
                $total_rujuk_jumlah_hidup_mati_nonrujuk           += $RS->fields['jumlah_hidup_mati_nonrujuk'];
                $total_rujuk                                      += $RS->fields['rujuk'];
                
                if($no_temp == $RS->fields['keterangan']){
                    $no = '';
                }else{
                    $no = $RS->fields['keterangan'];
                }
                
                $tpl->assignDynamic('row',array(
					'VNO' 		                                => $no,
                    'VJENISTINDAKAN' 	                      	=> $RS->fields['nama_layanan'],
                    'VRUJUK_RS' 	                           	=> $RS->fields['rumah_sakit'],
                    'VRUJUK_BIDAN' 	                        	=> $RS->fields['bidan'],
                    'VRUJUK_PUSKESMAS' 	                    	=> $RS->fields['puskesmas'],
                    'VRUJUK_ASKES_LAINNYA' 	                	=> $RS->fields['askes_lainnya'],
                    'VRUJUK_JUMLAH_HIDUP' 		                => $RS->fields['jumlah_hidup'],
                    'VRUJUK_JUMLAH_MATI' 		                => $RS->fields['jumlah_mati'],
                    'VRUJUK_JUMLAH_MATI_HIDUP' 		            => $RS->fields['total'],
                    'VRUJUK_JUMLAH_HIDUP_NONMEDIS' 		        => $RS->fields['jumlah_hidup_nonmedis'],
                    'VRUJUK_JUMLAH_MATI_NONMEDIS' 		        => $RS->fields['jumlah_mati_nonmedis'],
                    'VRUJUK_JUMLAH_MATI_HIDUP_NONMEDIS' 		=> $RS->fields['jumlah_mati_hidup_nonmedis'],
                    'VRUJUK_JUMLAH_HIDUP_NONRUJUK' 		        => $RS->fields['jumlah_hidup_nonrujuk'],
                    'VRUJUK_JUMLAH_MATI_NONRUJUK' 		        => $RS->fields['jumlah_mati_nonrujuk'],
                    'VRUJUK_JUMLAH_HIDUP_MATI_NONRUJUK' 		        => $RS->fields['jumlah_hidup_mati_nonrujuk'],
                    'VRUJUK' 		                                     => $RS->fields['rujuk'],
				));
				
                $no_temp = $RS->fields['keterangan'];
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        $total_rujuk_rs                         = $total_rujuk_rs;  
        $total_rujuk_bidan                      = $total_rujuk_bidan;  
        $total_rujuk_askes_lainnya              = $total_rujuk_askes_lainnya;       
        $total_rujuk_askes_puskesmas            = $total_rujuk_askes_puskesmas;
        $total_rujuk_jumlah_hidup               = $total_rujuk_jumlah_hidup;
        $total_rujuk_jumlah_mati                = $total_rujuk_jumlah_mati;
        $total_rujuk_jumlah_mati_hidup          = $total_rujuk_jumlah_mati_hidup;
        $total_rujuk_jumlah_hidup_nonmedis      = $total_rujuk_jumlah_hidup_nonmedis;
        $total_rujuk_jumlah_mati_nonmedis       = $total_rujuk_jumlah_mati_nonmedis;
        $total_rujuk_jumlah_mati_hidup_nonmedis = $total_rujuk_jumlah_mati_hidup_nonmedis;
        $total_rujuk_jumlah_hidup_nonrujuk      = $total_rujuk_jumlah_hidup_nonrujuk;
        $total_rujuk_jumlah_mati_nonrujuk       = $total_rujuk_jumlah_mati_nonrujuk;
        $total_rujuk_jumlah_hidup_mati_nonrujuk  =$total_rujuk_jumlah_hidup_mati_nonrujuk  ;
        $total_rujuk  =$total_rujuk ;
		
        $tpl->assign(array(
			'VKODE_RS'                           		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'                           		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'                           		=> $ryear,
			'VTAHUN'	                            	=> $ynow,
            'VT_RUJUK_RS'                       		=> $total_rujuk_rs,
            'VT_RUJUK_BIDAN'	                       	=> $total_rujuk_bidan,
            'VT_RUJUK_ASKES_LAINNYA'            		=> $total_rujuk_askes_lainnya,
            'VT_RUJUK_PUSKESMAS'	                   	=> $total_rujuk_askes_puskesmas,
            'VT_RUJUK_JUMLAH_HIDUP'	                	=> $total_rujuk_jumlah_hidup,
            'VT_RUJUK_JUMLAH_MATI'	                 	=> $total_rujuk_jumlah_mati,
            'VT_RUJUK_JUMLAH_MATI_HIDUP'		        => $total_rujuk_jumlah_mati_hidup,
            'VT_RUJUK_JUMLAH_HIDUP_NONMEDIS'		    => $total_rujuk_jumlah_hidup_nonmedis,
            'VT_RUJUK_JUMLAH_MATI_NONMEDIS'		        => $total_rujuk_jumlah_mati_nonmedis,
            'VT_RUJUK_JUMLAH_MATI_HIDUP_NONMEDIS'		=> $total_rujuk_jumlah_mati_hidup_nonmedis,
            'VT_RUJUK_JUMLAH_HIDUP_NONRUJUK'    		=> $total_rujuk_jumlah_hidup_nonrujuk,
            'VT_RUJUK_JUMLAH_MATI_NONRUJUK'    		    => $total_rujuk_jumlah_mati_nonrujuk,
            'VT_RUJUK_JUMLAH_HIDUP_MATI_NONRUJUK'    		    => $total_rujuk_jumlah_hidup_mati_nonrujuk,
            'VT_RUJUK'    		    => $total_rujuk,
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
     if($this->get_var('Submit')=='xls') {
          // $tpl=$base->_get_tpl('xls_gigimulut.html');
     		$tpl=$base->_get_tpl('xls_gigimulut_abc.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_gigi_dan_mulut'.'.xls');
        } else $tpl=$base->_get_tpl('gigimulut.html');
        
        $tpl->defineDynamicBlock(array('row'));
		
		$info=$this->_general_info($base); // report.inc.php
		
		$ynow = $this->get_var('ryear',date('Y'));
		
		//$base->db->debug = true;
		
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
                
        $SQL_TINDAKAN = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan AS tdkname,
                        (SELECT COUNT(xx.regpid) FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         WHERE yy.jenis_kegiatan = a.lrl_id   AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah 
                        FROM master_layanan_rl a 
                        WHERE a.rl_id = 7) AS rl_gigi_mulut
                        ORDER BY lrl_id";

        $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
			while(!$RS->EOF){
			    $TOTAL += $RS->fields['jumlah'];
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no++,
                    'VJENISTINDAKAN' 		=> $RS->fields['tdkname'],
                    'VJUMLAH' 		=> $RS->fields['jumlah'],
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        $TOTAL = $TOTAL;     
        
        
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
            'VTOTAL'		=> $TOTAL,
            'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			// 'VTAHUN'=>$ynow,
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

function sub_gigimulut____23062015($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_gigimulut.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_gigi_dan_mulut'.'.xls');
        } else $tpl=$base->_get_tpl('gigimulut.html');
        
        $tpl->defineDynamicBlock(array('row'));
		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = true;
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
                
        $SQL_TINDAKAN = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan AS tdkname,
                        (SELECT COUNT(xx.regpid) FROM patient_tindakan xx 
                         JOIN poly_tdk_list yy ON (xx.ptiid = yy.ptiid)
                         WHERE yy.jenis_kegiatan = a.lrl_id   AND TO_CHAR(xx.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah 
                        FROM master_layanan_rl a 
                        WHERE a.rl_id = 7) AS rl_gigi_mulut
                        ORDER BY lrl_id";

        $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
			while(!$RS->EOF){
			    $TOTAL += $RS->fields['jumlah'];
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no++,
                    'VJENISTINDAKAN' 		=> $RS->fields['tdkname'],
                    'VJUMLAH' 		=> $RS->fields['jumlah'],
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        $TOTAL = $TOTAL;     
        
        
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
            'VTOTAL'		=> $TOTAL,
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


	function sub_gigimulut_22April2014($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_gigimulut.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_gigi_dan_mulut'.'.xls');
        } else $tpl=$base->_get_tpl('gigimulut.html');
        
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
		
		//$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		//$rs = $base->dbQuery($sql);
        
        
        //================================Begin Ridwan===============================================
        
        //16 Aprril 2014 
        
        /*
            Buat sementara saya bikin hardcode dulu ya ^_^ nanti kalo udh ada inspirasi
            saya ubah jd otomatis
        */
        
        $data_poly_gigi = $base->dbGetOne("SELECT ptsid FROM poly_tdk_sub WHERE did IN (SELECT did FROM department WHERE dept_code = 'Gigi')");
        //echo $data_poly_gigi;
        
        
        $SQL_TINDAKAN = "SELECT a.ptiid, a.ptsid, a.tdkname, (SELECT COUNT(b.regpid) FROM patient_tindakan b WHERE b.ptiid = a.ptiid AND TO_CHAR(b.tgl_tindakan,'YYYY')='".$ynow."') AS jumlah  
                         FROM poly_tdk_list a WHERE a.ptsid = '".$data_poly_gigi."' 
                         ORDER BY a.tdkname ASC ";
        $RS = $base->dbQuery($SQL_TINDAKAN);
        $TOTAL = 0;
        //===========================================================================================
		if ($RS->EOF) $tpl->assign('row', '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>');
		else 
			$no = 1;
			while(!$RS->EOF){
			    $TOTAL += $RS->fields['jumlah'];
				$tpl->assignDynamic('row',array(
					'VNO' 		            => $no++,
                    'VJENISTINDAKAN' 		=> $RS->fields['tdkname'],
                    'VJUMLAH' 		=> $RS->fields['jumlah'],
				));
				
				$tpl->parseConcatDynamic('row');
				$RS->moveNext();
            
            }
        $TOTAL = $TOTAL;     
        
        
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
            'VTOTAL'		=> $TOTAL,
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

	function sub_gigimulut_OLD($base)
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
          // $tpl=$base->_get_tpl('rawatdarurat_baru_xls.html');
          $tpl=$base->_get_tpl('rawatdarurat_paling_baru_xls.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'rawat_darurat'.'.xls');
     } else if ($this->get_var('Submit')=='XLS Upload'){
		  $tpl=$base->_get_tpl('rawatdarurat_baru_xls_up.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'rawat_darurat'.'.xls');
	}else $tpl=$base->_get_tpl('rawatdarurat_baru.html');

		$tpl->defineDynamicBlock(array('row'));

		$info=$this->_general_info($base); // report.inc.php
		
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
			'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			// 'VTAHUN'=>$ynow,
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

	function sub_rawatdarurat____23062015($base)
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
		//$base->db->debug = true;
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
			// $tpl=$base->_get_tpl('rl31_rawat_inap_excel.html');
			$tpl=$base->_get_tpl('rl31_rawat_inap_excel_paling_baru_sekali.html');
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

        $info=$this->_general_info($base);
				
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
		//$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		
       $sqlKelas = "SELECT a.mkid, a.nama_long as class_name, (SELECT array(SELECT hcid FROM hotel_class WHERE mkid = a.mkid AND hcid NOT IN (0,13))) as hcid
FROM master_kelas_rl a";
        $rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
		  
                $Kelas = str_replace("{","",$rsKelas->fields['hcid']);
                $Kelas = str_replace("}","",$Kelas);
                //echo $Kelas;
				$arrClass[$Kelas] = $rsKelas->fields['class_name'];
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
        
        //========tahun awal==============
        $tahun_awal2 = "31-12-".$tahun_awal;
        //================================
		if($submit || $is_excel || $prn)
		{
				
            $sql = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,
                    
                    /*Start Pasien Awal Tahun*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Pasien Awal Tahun*/
                    
                    /*Start Pasien Masuk*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk,
                    /*END Pasien Masuk*/
                    
                    /*Start Pasien Keluar Hidup*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup,
                    /*END Pasien Keluar Hidup*/ 
                    
                    /*Start Pasien Keluar Mati < 48 Jam */
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_mati_lebih48) 
                    as pasien_keluar_mati_kurang48,
                    /*END Pasien Keluar Mati < 48 Jam*/ 
                    
                    /*Start Pasien Keluar Mati > 48 Jam */
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_mati_lebih48) 
                    as pasien_keluar_mati_lebih48,
                    /*END Pasien Keluar Mati > 48 Jam*/ 
                    
                    /*Start Lama Rawat */
                    (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN ((SELECT * FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_lama_rawat)))
                    as lama_rawat,
                    /*END Lama Rawat*/ 
                    
                    /*Start Pasien Akhir Tahun*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Pasien Akhir Tahun*/              
                    
                    /*Start Hari Rawat */
                    (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN ((SELECT * FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_hari_rawat)))
                    as hari_rawat
                    /*END Hari Rawat*/   
                    
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115','110','109','112','30')
                    GROUP BY a.lrl_id, a.nama_layanan
                    
                    UNION ALL 
                    /*Start Subtotal Pasien Awal Tahun (no perinatologi)*/
                    SELECT '888' AS lrl_id, 'SUBTOTAL' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','115','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (no perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (no perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (no perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','115','30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (no perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','115','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (no perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (no perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','115','30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (no perinatologi)*/
                    
                    UNION ALL
                    
                    /*Start Subtotal Pasien Awal Tahun (perinatologi)*/
                    SELECT '889' AS lrl_id, 'PERINATOLOGI/BAYI' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id IN ('30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id IN ('30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (perinatologi)*/
                    
                    UNION ALL
                    
                    /*Start Subtotal Pasien Awal Tahun (w/ perinatologi)*/
                    SELECT '999' AS lrl_id, 'TOTAL' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','115') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (w/ perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','115')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (w/ perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (w/ perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','115') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (w/ perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','115') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (w/ perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (w/ perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','115') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (w/ perinatologi)*/
                    
                    ) AS report_rawat_inap
                    ORDER BY lrl_id";
                		
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 0;
                $nomor = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati_kurang48'];
					$pasien_besar = $rs->fields['pasien_keluar_mati_lebih48'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
                    $nama_layanan = '';
                    $lrl_id = '';
                    $pasien_awal_tahun = '';
                    $pasien_masuk='';
                    $pasien_keluar_hidup = '';
                    $pasien_akhir_tahun = '';
                    $display = '';
                    
                    if($rs->fields['lrl_id']=='2'|| $rs->fields['lrl_id']=='110'){
                        $lrl_id = '110,2';
                        $nama_layanan = 'Kesehatan Anak';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('110','2') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                       $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");                                                                                                                       
                    }elseif($rs->fields['lrl_id']=='3'|| $rs->fields['lrl_id']=='109'){
                        $lrl_id = '109,3';
                        $nama_layanan = 'Obstetri';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109')   AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk");   
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup");
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='4'|| $rs->fields['lrl_id']=='112'){
                        $lrl_id = '112,4';
                        $nama_layanan = 'Ginekologi';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112')    AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk"); 
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup");
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='889'){
                        $lrl_id = '30';
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }elseif($rs->fields['lrl_id']=='888'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        //echo $lrl_id ;
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }elseif($rs->fields['lrl_id']=='999'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }else{
                        $lrl_id = $rs->fields['lrl_id'];
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }
                    
					$tpl->assignDynamic('row',array(
						'VNO'			=> $nomor++,
						'VJNS_LAYANAN'	=> strtoupper($nama_layanan),
						'VPAWAL'	  	=> $pasien_awal_tahun,
						'VPMSK'			=> $pasien_masuk,
						'VKHDP' 		=> $pasien_keluar_hidup,
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $pasien_akhir_tahun,
                        'VLMRWT'	  	=> $lama_rawat,
                        
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						      $hcid2 = '';
                            if($hcid == '' ||$hcid == ' '){
                                $hcid2 = '00';
                            }else{
                                $hcid2 = $hcid;
                            }
                            
                            if($rs->fields['lrl_id']=='888'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }elseif($rs->fields['lrl_id']=='999'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }else{
        							$sqdClass = "SELECT 
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN (".$lrl_id.") AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN (".$lrl_id.")
                                                GROUP BY a.lrl_id, a.nama_layanan";
                             }           
                          
                           
                                        
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
                            //$vClass2 = $base->dbquery($sqdClass2);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['lama_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						
                        'VJML_HR_RWT'	 	=>  $hari_rawat,
					));
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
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
			'VKODE_PROP'=>$info['kode_provinsi'],
			'VCITY'=>$info['city'],
			'VKODE_RS2'=>$info['kode_rs'],
			'VNAMA_RS'=>$info['nama_rs'],
			// 'VTAHUN'=>$ynow,
		));
		
		$this->tpl = $tpl;
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
	
    //Update by ridwan


    
    function sub_rawat_inap__________23062015($base) /*{{{*/
	{		
		//$base->db->debug = true;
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
		//$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		
       $sqlKelas = "SELECT a.mkid, a.nama_long as class_name, (SELECT array(SELECT hcid FROM hotel_class WHERE mkid = a.mkid AND hcid NOT IN (0,13))) as hcid
FROM master_kelas_rl a";
        $rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
		  
                $Kelas = str_replace("{","",$rsKelas->fields['hcid']);
                $Kelas = str_replace("}","",$Kelas);
                //echo $Kelas;
				$arrClass[$Kelas] = $rsKelas->fields['class_name'];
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
        
        //========tahun awal==============
        $tahun_awal2 = "31-12-".$tahun_awal;
        //================================
		if($submit || $is_excel || $prn)
		{
				
            $sql = "SELECT * FROM (SELECT a.lrl_id, a.nama_layanan,
                    
                    /*Start Pasien Awal Tahun*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Pasien Awal Tahun*/
                    
                    /*Start Pasien Masuk*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk,
                    /*END Pasien Masuk*/
                    
                    /*Start Pasien Keluar Hidup*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup,
                    /*END Pasien Keluar Hidup*/ 
                    
                    /*Start Pasien Keluar Mati < 48 Jam */
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_mati_lebih48) 
                    as pasien_keluar_mati_kurang48,
                    /*END Pasien Keluar Mati < 48 Jam*/ 
                    
                    /*Start Pasien Keluar Mati > 48 Jam */
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_mati_lebih48) 
                    as pasien_keluar_mati_lebih48,
                    /*END Pasien Keluar Mati > 48 Jam*/ 
                    
                    /*Start Lama Rawat */
                    (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN ((SELECT * FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_lama_rawat)))
                    as lama_rawat,
                    /*END Lama Rawat*/ 
                    
                    /*Start Pasien Akhir Tahun*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Pasien Akhir Tahun*/              
                    
                    /*Start Hari Rawat */
                    (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN ((SELECT * FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_hari_rawat)))
                    as hari_rawat
                    /*END Hari Rawat*/   
                    
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','110','109','112','30')
                    GROUP BY a.lrl_id, a.nama_layanan
                    
                    UNION ALL 
                    /*Start Subtotal Pasien Awal Tahun (no perinatologi)*/
                    SELECT '888' AS lrl_id, 'SUBTOTAL' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (no perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (no perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (no perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (no perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (no perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (no perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (no perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (no perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (no perinatologi)*/
                    
                    UNION ALL
                    
                    /*Start Subtotal Pasien Awal Tahun (perinatologi)*/
                    SELECT '889' AS lrl_id, 'PERINATOLOGI/BAYI' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id IN ('30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id IN ('30') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (perinatologi)*/
                    
                    UNION ALL
                    
                    /*Start Subtotal Pasien Awal Tahun (w/ perinatologi)*/
                    SELECT '999' AS lrl_id, 'TOTAL' AS nama_layanan,
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                    as pasien_masuk_awal_tahun,
                    /*END Subtotal Pasien Awal Tahun (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Masuk (w/ perinatologi)*/
                    (SELECT SUM(pasien_masuk) AS pasien_masuk FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                    as pasien_masuk                       
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal)AS pasien_masuk,
                    /*END Subtotal Pasien Masuk (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Hidup (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_hidup, 
                    /*END Subtotal Pasien Keluar Hidup (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati < 48 Jam (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_kurang48, 
                    /*END Subtotal Pasien Keluar Mati < 48 Jam (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Keluar Mati > 48 Jam (w/ perinatologi)*/
                    (SELECT SUM(pasien_keluar_hidup ) AS pasien_keluar_hidup  FROM (SELECT 
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup) 
                    as pasien_keluar_hidup                      
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111')
                    GROUP BY a.lrl_id, a.nama_layanan) AS subtotal) AS pasien_keluar_mati_lebih48,
                    /*END Subtotal Pasien Keluar Mati > 48 Jam (w/ perinatologi)*/
                    
                    /*Start Subtotal Lama Rawat (w/ perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as lama_rawat,
                    /*END Subtotal Lama Rawat (w/ perinatologi)*/
                    
                    /*Start Subtotal Pasien Akhir Tahun (w/ perinatologi)*/
                    (SELECT COUNT(regpid) FROM (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') GROUP BY x.regpid)as pasien_masuk_akhir_tahun) 
                    as pasien_masuk_akhir_tahun,
                    /*END Subtotal Pasien Akhir Tahun (w/ perinatologi)*/
                    
                    /*Start Subtotal Hari Rawat (w/ perinatologi)*/
                    (SELECT sum(lama_rawat) as lama_rawat FROM (SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                    as selisih
                    from v_pbu_class WHERE regpid IN (SELECT x.regpid
                    FROM patient_tindakan x 
                    LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                    JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                    as lama_rawat
                    FROM master_layanan_rl a
                    LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                    WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                    GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx) as lama_rawat) as hari_rawat
                    /*END Subtotal Hari Rawat (w/ perinatologi)*/
                    
                    ) AS report_rawat_inap
                    ORDER BY lrl_id";
                		
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 0;
                $nomor = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati_kurang48'];
					$pasien_besar = $rs->fields['pasien_keluar_mati_lebih48'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
                    $nama_layanan = '';
                    $lrl_id = '';
                    $pasien_awal_tahun = '';
                    $pasien_masuk='';
                    $pasien_keluar_hidup = '';
                    $pasien_akhir_tahun = '';
                    $display = '';
                    
                    if($rs->fields['lrl_id']=='2'|| $rs->fields['lrl_id']=='110'){
                        $lrl_id = '110,2';
                        $nama_layanan = 'Kesehatan Anak';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('110','2') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                       $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");                                                                                                                       
                    }elseif($rs->fields['lrl_id']=='3'|| $rs->fields['lrl_id']=='109'){
                        $lrl_id = '109,3';
                        $nama_layanan = 'Obstetri';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109')   AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk");   
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup");
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='4'|| $rs->fields['lrl_id']=='112'){
                        $lrl_id = '112,4';
                        $nama_layanan = 'Ginekologi';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112')    AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                              FROM patient_tindakan x 
                                                              LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                              JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2')GROUP BY x.regpid) AS pasien_masuk_awal_tahun");
                         $pasien_masuk = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                          FROM patient_tindakan x 
                                                          LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                          JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk"); 
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT COUNT(regpid) FROM (SELECT x.regpid
                                                                FROM patient_tindakan x 
                                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_keluar_hidup");
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='889'){
                        $lrl_id = '30';
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }elseif($rs->fields['lrl_id']=='888'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        //echo $lrl_id ;
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }elseif($rs->fields['lrl_id']=='999'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }else{
                        $lrl_id = $rs->fields['lrl_id'];
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }
                    
					$tpl->assignDynamic('row',array(
						'VNO'			=> $nomor++,
						'VJNS_LAYANAN'	=> strtoupper($nama_layanan),
						'VPAWAL'	  	=> $pasien_awal_tahun,
						'VPMSK'			=> $pasien_masuk,
						'VKHDP' 		=> $pasien_keluar_hidup,
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $pasien_akhir_tahun,
                        'VLMRWT'	  	=> $lama_rawat,
                        
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						      $hcid2 = '';
                            if($hcid == '' ||$hcid == ' '){
                                $hcid2 = '00';
                            }else{
                                $hcid2 = $hcid;
                            }
                            
                            if($rs->fields['lrl_id']=='888'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }elseif($rs->fields['lrl_id']=='999'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }else{
        							$sqdClass = "SELECT 
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN (".$lrl_id.") AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN (".$lrl_id.")
                                                GROUP BY a.lrl_id, a.nama_layanan";
                             }           
                          
                           
                                        
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
                            //$vClass2 = $base->dbquery($sqdClass2);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['lama_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						
                        'VJML_HR_RWT'	 	=>  $hari_rawat,
					));
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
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
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
    
    function sub_rawat_inap_17Juni2014 ($base) /*{{{*/
	{		
		//$base->db->debug = true;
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
		//$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		
       $sqlKelas = "SELECT a.mkid, a.nama_long as class_name, (SELECT array(SELECT hcid FROM hotel_class WHERE mkid = a.mkid AND hcid NOT IN (0,13))) as hcid
FROM master_kelas_rl a";
        $rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
		  
                $Kelas = str_replace("{","",$rsKelas->fields['hcid']);
                $Kelas = str_replace("}","",$Kelas);
                //echo $Kelas;
				$arrClass[$Kelas] = $rsKelas->fields['class_name'];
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
        
        //========tahun awal==============
        $tahun_awal2 = "31-12-".$tahun_awal;
        //================================
		if($submit || $is_excel || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				/*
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
				
                $sql="SELECT a.lrl_id, a.nama_layanan,
                        --pasien awal tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                        as pasien_masuk_awal_tahun,
                        --Pasien masuk 
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                        as pasien_masuk,
                        --pasien keluar hidup
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_hidup,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_lebih48,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_kurang48,
                        --pasien akhir tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                        as pasien_masuk_akhir_tahun,
                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as lama_rawat
                        FROM master_layanan_rl a
                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','110','109','112')
                        GROUP BY a.lrl_id, a.nama_layanan
                        ORDER BY  a.lrl_id";
                        */			
					//$rs_cek = $base->dbquery($sqlcek);
                $sql = "SELECT a.lrl_id, a.nama_layanan,
                        --pasien awal tahun
                        (SELECT COUNT(regpid) FROM (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') GROUP BY x.regpid)as pasien_masuk_awal_tahun) 
                        as pasien_masuk_awal_tahun,
                        --Pasien masuk 
                        (SELECT COUNT(regpid) FROM (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') GROUP BY x.regpid) AS pasien_masuk) 
                        as pasien_masuk,
                        --pasien keluar hidup
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_hidup,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_lebih48,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_kurang48,
                        --pasien akhir tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                        as pasien_masuk_akhir_tahun,
                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as lama_rawat,
                        --pasien hari rawat

                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as hari_rawat
                        FROM master_layanan_rl a
                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','110','109','112','30')
                        GROUP BY a.lrl_id, a.nama_layanan
                        
                        UNION ALL
                        
                        SELECT '888' AS lrl_id, 'SUBTOTAL' AS nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','30') AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat,
                                                --pasien hari rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','30') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as hari_rawat
                        UNION ALL
                        
                        SELECT '889' AS lrl_id, a.nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat,
                                                --pasien hari rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as hari_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                                                GROUP BY a.lrl_id, a.nama_layanan
                        UNION ALL
                         
                         SELECT '999' AS lrl_id, 'TOTAL' AS nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat,
                                                --pasien hari rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','110','109','112')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as hari_rawat
                                               
                                                ORDER BY lrl_id
                     ";
						
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 0;
                $nomor = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati_kurang48'];
					$pasien_besar = $rs->fields['pasien_keluar_mati_lebih48'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
                    $nama_layanan = '';
                    $lrl_id = '';
                    $pasien_awal_tahun = '';
                    $pasien_masuk='';
                    $pasien_keluar_hidup = '';
                    $pasien_akhir_tahun = '';
                    $display = '';
                    
                    if($rs->fields['lrl_id']=='2'|| $rs->fields['lrl_id']=='110'){
                        $lrl_id = '110,2';
                        $nama_layanan = 'Kesehatan Anak';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                       $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");                                                                                                                       
                    }elseif($rs->fields['lrl_id']=='3'|| $rs->fields['lrl_id']=='109'){
                        $lrl_id = '109,3';
                        $nama_layanan = 'Obstetri';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109')   AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='4'|| $rs->fields['lrl_id']=='112'){
                        $lrl_id = '112,4';
                        $nama_layanan = 'Ginekologi';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112')    AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='889'){
                        $lrl_id = '30';
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('30') AND xxx.is_discharged = 't'  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $hari_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('30')    AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('30')
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='888'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        //echo $lrl_id ;
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $lama_rawat  = $base->dbGetOne("SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx");
                         $hari_rawat  = $base->dbGetOne("SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx");  
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }elseif($rs->fields['lrl_id']=='999'){
                        $lrl_id2 = $base->dbGetOne("(SELECT array(SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3'))");
                        
                        $lrl_id = str_replace("{","",$lrl_id2);
                        $lrl_id = str_replace("}","",$lrl_id);
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $lama_rawat  = $base->dbGetOne("SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND xxx.is_discharged = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx");
                        $hari_rawat  = $base->dbGetOne("SELECT sum(xxxxxx.lama_rawat) FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end'))) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx");  
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }else{
                        $lrl_id = $rs->fields['lrl_id'];
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $hari_rawat  =$rs->fields['hari_rawat'];
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }
                    
					$tpl->assignDynamic('row',array(
						'VNO'			=> $nomor++,
						'VJNS_LAYANAN'	=> strtoupper($nama_layanan),
						'VPAWAL'	  	=> $pasien_awal_tahun,
						'VPMSK'			=> $pasien_masuk,
						'VKHDP' 		=> $pasien_keluar_hidup,
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $pasien_akhir_tahun,
                        'VLMRWT'	  	=> $lama_rawat,
                        
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						      $hcid2 = '';
                            if($hcid == '' ||$hcid == ' '){
                                $hcid2 = '00';
                            }else{
                                $hcid2 = $hcid;
                            }
                            
                            if($rs->fields['lrl_id']=='888'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111','30') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }elseif($rs->fields['lrl_id']=='999'){
                                $sqdClass = "SELECT sum(xxxxxx.lama_rawat) as lama_rawat FROM (SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN (SELECT lrl_id FROM master_layanan_rl WHERE lrl_id NOT IN ('111') and rl_id = '3')
                                                GROUP BY a.lrl_id, a.nama_layanan) AS xxxxxx";
                            }else{
        							$sqdClass = "SELECT 
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN (".$lrl_id.") AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN (".$lrl_id.")
                                                GROUP BY a.lrl_id, a.nama_layanan";
                             }           
                          
                           
                                        
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
                            //$vClass2 = $base->dbquery($sqdClass2);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['lama_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						
                        'VJML_HR_RWT'	 	=>  $hari_rawat,
					));
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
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
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
    function sub_rawat_inap_xxx($base) /*{{{*/
	{		
		//$base->db->debug = true;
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
		//$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		
       $sqlKelas = "SELECT a.mkid, a.nama_long as class_name, (SELECT array(SELECT hcid FROM hotel_class WHERE mkid = a.mkid AND hcid NOT IN (0,13))) as hcid
FROM master_kelas_rl a";
        $rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
		  
                $Kelas = str_replace("{","",$rsKelas->fields['hcid']);
                $Kelas = str_replace("}","",$Kelas);
                //echo $Kelas;
				$arrClass[$Kelas] = $rsKelas->fields['class_name'];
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
        
        //========tahun awal==============
        $tahun_awal2 = "31-12-".$tahun_awal;
        //================================
		if($submit || $is_excel || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				/*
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
				
                $sql="SELECT a.lrl_id, a.nama_layanan,
                        --pasien awal tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                        as pasien_masuk_awal_tahun,
                        --Pasien masuk 
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                        as pasien_masuk,
                        --pasien keluar hidup
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_hidup,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_lebih48,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_kurang48,
                        --pasien akhir tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                        as pasien_masuk_akhir_tahun,
                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as lama_rawat
                        FROM master_layanan_rl a
                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','110','109','112')
                        GROUP BY a.lrl_id, a.nama_layanan
                        ORDER BY  a.lrl_id";
                        */			
					//$rs_cek = $base->dbquery($sqlcek);
                $sql = "SELECT a.lrl_id, a.nama_layanan,
                        --pasien awal tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                        as pasien_masuk_awal_tahun,
                        --Pasien masuk 
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                        as pasien_masuk,
                        --pasien keluar hidup
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_hidup,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_lebih48,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_kurang48,
                        --pasien akhir tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                        as pasien_masuk_akhir_tahun,
                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as lama_rawat
                        FROM master_layanan_rl a
                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111','110','109','112','30')
                        GROUP BY a.lrl_id, a.nama_layanan
                        
                        UNION ALL
                        
                        SELECT '888' AS lrl_id, 'SUBTOTAL' AS nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','110','109','112','30') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat
                        UNION ALL
                        
                        SELECT '889' AS lrl_id, a.nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat
                                                FROM master_layanan_rl a
                                                LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                WHERE a.rl_id = 3 AND a.lrl_id IN ('30')
                                                GROUP BY a.lrl_id, a.nama_layanan
                        UNION ALL
                         
                         SELECT '999' AS lrl_id, 'TOTAL' AS nama_layanan,
                                                --pasien awal tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                as pasien_masuk_awal_tahun,
                                                --Pasien masuk 
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                as pasien_masuk,
                                                --pasien keluar hidup
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_hidup,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_lebih48,
                                                --pasien keluar mati
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                as pasien_keluar_mati_kurang48,
                                                --pasien akhir tahun
                                                (SELECT COUNT(x.regpid)
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                as pasien_masuk_akhir_tahun,
                                                --pasien lama rawat
                                                (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                 as selisih
                                                 from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                FROM patient_tindakan x 
                                                LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl NOT IN ('111','110','109','112') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                as lama_rawat
                        
                                               
                                                ORDER BY lrl_id
                     ";
						
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 0;
                $nomor = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati_kurang48'];
					$pasien_besar = $rs->fields['pasien_keluar_mati_lebih48'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
                    $nama_layanan = '';
                    $lrl_id = '';
                    $pasien_awal_tahun = '';
                    $pasien_masuk='';
                    $pasien_keluar_hidup = '';
                    $pasien_akhir_tahun = '';
                    $display = '';
                    
                    if($rs->fields['lrl_id']=='2'|| $rs->fields['lrl_id']=='110'){
                        $lrl_id = '110,2';
                        $nama_layanan = 'Kesehatan Anak';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('2','110')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('2','110') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('2','110') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");                                                                                        
                    }elseif($rs->fields['lrl_id']=='3'|| $rs->fields['lrl_id']=='109'){
                        $lrl_id = '109,3';
                        $nama_layanan = 'Obstetri';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('3','109')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','109') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('3','109') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }elseif($rs->fields['lrl_id']=='4'|| $rs->fields['lrl_id']=='112'){
                        $lrl_id = '112,4';
                        $nama_layanan = 'Ginekologi';
                        $lama_rawat  = $base->dbGetOne("SELECT (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                                         as selisih
                                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN ('4','112')  AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                                                        as lama_rawat
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                        $pasien_awal_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                                                        as pasien_masuk_awal_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                         $pasien_masuk = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                                                        as pasien_masuk
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");  
                         $pasien_keluar_hidup = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_hidup
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_kecil =   $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                         $pasien_besar =  $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                                                        as pasien_keluar_mati_kurang48
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id"); 
                        $pasien_akhir_tahun = $base->dbGetOne("SELECT (SELECT COUNT(x.regpid)
                                                        FROM patient_tindakan x 
                                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('4','112') AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                                                        as pasien_masuk_akhir_tahun
                                                        FROM master_layanan_rl a
                                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN ('4','112') 
                                                        GROUP BY a.lrl_id, a.nama_layanan
                                                        ORDER BY  a.lrl_id");
                    }else{
                        $lrl_id = $rs->fields['lrl_id'];
                        $nama_layanan = $rs->fields['nama_layanan'];
                        $pasien_awal_tahun = $rs->fields['pasien_masuk_awal_tahun'];
                        $display = '';
                        $lama_rawat = $rs->fields['lama_rawat'];
                        $pasien_masuk = $rs->fields['pasien_masuk'];
                        $pasien_keluar_hidup = $rs->fields['pasien_keluar_hidup'];
                        $pasien_akhir_tahun =$rs->fields['pasien_masuk_akhir_tahun'];
                    }
                    
					$tpl->assignDynamic('row',array(
						'VNO'			=> $nomor++,
						'VJNS_LAYANAN'	=> strtoupper($nama_layanan),
						'VPAWAL'	  	=> $pasien_awal_tahun,
						'VPMSK'			=> $pasien_masuk,
						'VKHDP' 		=> $pasien_keluar_hidup,
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $pasien_akhir_tahun,
                        'VLMRWT'	  	=> $lama_rawat,
                        
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						      $hcid2 = '';
                            if($hcid == '' ||$hcid == ' '){
                                $hcid2 = '00';
                            }else{
                                $hcid2 = $hcid;
                            }
							$sqdClass = "SELECT 
                                        --pasien lama rawat
                                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                         as selisih
                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                        FROM patient_tindakan x 
                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl IN (".$lrl_id.") AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                        as lama_rawat
                                        FROM master_layanan_rl a
                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id IN (".$lrl_id.")
                                        GROUP BY a.lrl_id, a.nama_layanan";
                                        
                             $hp_NEW                     = $base->dbGetOne("SELECT SUM(hp) as jml_hp
                                            FROM (
                                                    SELECT (exit_date - start_date)+1 as hp
                                                    FROM (
                                                            SELECT a.regpid
                                                            ,(case when date(a.start_date) <= DATE('$start') then DATE('$start') else date(a.start_date) end) as start_date
                                                            ,date(a.exit_date) as exit_date
                                                            ,a.hcid 
                                                            FROM v_pbu_class a
                                                            JOIN regpatient b ON (a.regpid = b.regpid)
                                                            JOIN patient_tindakan x ON (b.regpid = x.regpid)
                                                            LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                            WHERE (date(a.exit_date) BETWEEN DATE('$start') AND DATE('$end'))
                                                            AND a.hcid IN (".$hcid2.")  AND xx.jenis_layanan_rl IN (".$lrl_id.") GROUP BY a.regpid, a.start_date, a.exit_date, a.hcid
                                                                                                                    ) as foo
                                                                                                        ) AS foo2");
                                        
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['lama_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						
                        'VJML_HR_RWT'	 	=>  ($hp_NEW=='')?'0':$hp_NEW,
					));
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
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
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
    
    function sub_rawat_inap_16Juni2014($base) /*{{{*/
	{		
		//$base->db->debug = true;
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
		//$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		
       $sqlKelas = "SELECT a.mkid, a.nama_long as class_name, (SELECT array(SELECT hcid FROM hotel_class WHERE mkid = a.mkid AND hcid NOT IN (0,13))) as hcid
FROM master_kelas_rl a";
        $rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
		  
                $Kelas = str_replace("{","",$rsKelas->fields['hcid']);
                $Kelas = str_replace("}","",$Kelas);
                //echo $Kelas;
				$arrClass[$Kelas] = $rsKelas->fields['class_name'];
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
        
        //========tahun awal==============
        $tahun_awal2 = "31-12-".$tahun_awal;
        //================================
		if($submit || $is_excel || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				/*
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
				*/
                $sql="SELECT a.lrl_id, a.nama_layanan,
                        --pasien awal tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) = ('$tahun_awal2') ) 
                        as pasien_masuk_awal_tahun,
                        --Pasien masuk 
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end') ) 
                        as pasien_masuk,
                        --pasien keluar hidup
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status !='dead' AND xxx.reg_status !='doa') AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_hidup,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '5' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_lebih48,
                        --pasien keluar mati
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 't' AND (xxx.reg_status ='dead' OR xxx.reg_status ='doa') AND xxx.keadaan_keluar = '4' AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) 
                        as pasien_keluar_mati_kurang48,
                        --pasien akhir tahun
                        (SELECT COUNT(x.regpid)
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = a.lrl_id AND xxx.is_inpatient = 't' AND xxx.is_discharged = 'f' AND DATE(xxx.reg_date) >= date('$awal_tahun') AND date(xxx.reg_date) <= date('$tahun_sekarang') ) 
                        as pasien_masuk_akhir_tahun,
                        --pasien lama rawat
                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                         as selisih
                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                        FROM patient_tindakan x 
                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')))
                        as lama_rawat
                        FROM master_layanan_rl a
                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111')
                        GROUP BY a.lrl_id, a.nama_layanan
                        ORDER BY  a.lrl_id";			
					//$rs_cek = $base->dbquery($sqlcek);

						
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 0;
                $nomor = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati_kurang48'];
					$pasien_besar = $rs->fields['pasien_keluar_mati_lebih48'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
					//$pasien_akhir = ($rs->fields['pasien_awal']+$rs->fields['pasien_masuk']) - ($rs->fields['pasien_keluar_hidup']+$pasien_mati);
					
					$tpl->assignDynamic('row',array(
						'VNO'			=> $nomor++,
						'VJNS_LAYANAN'	=> strtoupper($rs->fields['nama_layanan']),
						'VPAWAL'	  	=> $rs->fields['pasien_masuk_awal_tahun'],
						'VPMSK'			=> $rs->fields['pasien_masuk'],
						'VKHDP' 		=> $rs->fields['pasien_keluar_hidup'],
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $rs->fields['pasien_masuk_akhir_tahun'],//$pasien_akhir,
                        'VLMRWT'	  	=> $rs->fields['lama_rawat'],
                        
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						      $hcid2 = '';
                            if($hcid == '' ||$hcid == ' '){
                                $hcid2 = '00';
                            }else{
                                $hcid2 = $hcid;
                            }
							$sqdClass = "SELECT 
                                        --pasien lama rawat
                                        (SELECT (CASE WHEN sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) IS NULL THEN 0 ELSE sum((CASE WHEN (date(exit_date) - date(start_date)) = 0 THEN 1 ELSE (date(exit_date) - date(start_date)) END)) END)
                                         as selisih
                                         from v_pbu_class WHERE regpid IN (SELECT x.regpid
                                        FROM patient_tindakan x 
                                        LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                        JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xxx.is_inpatient = 't' AND xx.jenis_layanan_rl = a.lrl_id AND DATE(xxx.reg_date) BETWEEN DATE('$start') AND DATE('$end')) AND hcid IN (".$hcid2.")) 
                                        as lama_rawat
                                        FROM master_layanan_rl a
                                        LEFT JOIN poly_tdk_list b ON (a.lrl_id = b.jenis_layanan_rl)
                                        WHERE a.rl_id = 3 AND a.lrl_id NOT IN ('111') AND a.lrl_id = '".$rs->fields['lrl_id']."'
                                        GROUP BY a.lrl_id, a.nama_layanan";
                                        
                             $hp_NEW                     = $base->dbGetOne("SELECT SUM(hp) as jml_hp
                                            FROM (
                                                    SELECT (exit_date - start_date)+1 as hp
                                                    FROM (
                                                            SELECT a.regpid
                                                            ,(case when date(a.start_date) <= DATE('$start') then DATE('$start') else date(a.start_date) end) as start_date
                                                            ,date(a.exit_date) as exit_date
                                                            ,a.hcid 
                                                            FROM v_pbu_class a
                                                            JOIN regpatient b ON (a.regpid = b.regpid)
                                                            JOIN patient_tindakan x ON (b.regpid = x.regpid)
                                                            LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                                                            WHERE (date(a.exit_date) BETWEEN DATE('$start') AND DATE('$end'))
                                                            AND a.hcid IN (".$hcid2.")  AND xx.jenis_layanan_rl = '".$rs->fields['lrl_id']."' GROUP BY a.regpid, a.start_date, a.exit_date, a.hcid
                                                                                                                    ) as foo
                                                                                                        ) AS foo2");
                                        
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['lama_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						
                        'VJML_HR_RWT'	 	=>  ($hp_NEW=='')?'0':$hp_NEW,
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
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
    
	function sub_rawat_inap_13_Juni_2014 ($base) /*{{{*/
	{		
		//$base->db->debug = true;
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
												--AND f.kcrlid = ".$hcid." 
                                                AND f.hcid = ".$hcid."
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
		//echo '<pre>'.$sql.'</pre>';
	} /*}}}*/
	
  }	
?>
