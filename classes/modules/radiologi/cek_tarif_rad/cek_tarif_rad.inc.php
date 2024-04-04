<?php
/**
* @author Erik 
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class cek_tarif_rad extends radiologi
{
	var $modname = 'cek_tarif_rad';
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
        else
        {
			die("controller : no submenu '".$submenu."'");
   	    }
	} /*}}}*/
	
    
    
    
    
    
    
	// fungsi pengecekan tarif radiologi =====================
	function sub_cek_tarif_rad($base)/*{{{*/
	{
	    $rsid    = $this->get_var('rsid');
        if(($rsid==null)||($rsid=="")){ die("Parameter rsid null, cek tarif gagal"); }
        
        $regpid  = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("Parameter regpid null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("Parameter fgid null, cek tarif gagal"); }
		
        $hcid  = $this->get_var('hcid');		
		if(($hcid==null)||($hcid=="")){ die("Cek tarif gagal. Tidak ada kelas."); }
		
        $tgl_input   = $this->get_var('tgl_input',date('Y-m-d H:i:s'));
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);
			
        //cek tarif
        $check_sql = "SELECT d.tarif_khusus 
						FROM radiologi_tarif d 
        				WHERE d.hcid = $hcid and d.rsid = $rsid and d.fgid = $fgid AND 
								periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
    	$cs = $base->dbGetone($check_sql);
        die($cs);
    }/*}}}*/
	
	function sub_cek_tarif_rad2($base)/*{{{*/
	{
	    $rsid    = $this->get_var('rsid');
        if(($rsid==null)||($rsid=="")){ die("Parameter rsid null, cek tarif gagal"); }
        
        $regpid  = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("Parameter regpid null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("Parameter fgid null, cek tarif gagal"); }
        		
        $hcid  = $this->get_var('hcid');		
		if(($hcid==null)||($hcid=="")){ die("Cek tarif gagal. Tidak ada kelas."); }
		
        $tgl_input   = $this->get_var('tgl_input',date('Y-m-d H:i:s'));
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);
							
        //cek tarif
        $check_sql = "SELECT d.tarif_khusus 
						FROM radiologi_tarif d 
        				WHERE d.hcid = $hcid and d.rsid = $rsid and d.fgid = $fgid AND 
								periode_start <= '".$periode_date."' AND is_active ='t' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
    	$cs = $base->dbGetone($check_sql);
        die($cs);
    }/*}}}*/
    
    // fungsi pengecekan config radiologi =====================
	function sub_cek_config_rad($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'rad_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config radiologi null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
    // fungsi pengecekan tarif equipment =====================
	function sub_cek_tarif_equipment($base)/*{{{*/
	{
	    $eqid  = $this->get_var('eqid');
        if(($eqid==null)||($eqid=="")){ die("error.Parameter eqid null, cek tarif gagal"); }
        
        $regpid = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Parameter regpid null, cek tarif gagal"); }
        
        $hcid   = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
        
        //$doc_id = $this->get_var('doc_id');
        //if(($doc_id==null)||($doc_id=="")){ die("error.Parameter doc_id null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
        $tgl_input   = $this->get_var('tgl_input',date('Y-m-d H:i:s'));
        if(($tgl_input==null)||($tgl_input=="")){ die("error.Parameter tanggal dan waktu input null, cek tarif gagal"); }

        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);
    
	    //cek tarif
        $check_sql = "SELECT tarif_khusus 
						FROM equipment_tarif 
			    	    WHERE hcid=$hcid  AND fgid=$fgid AND eqid=$eqid AND 
								periode_start <= '".$periode_date."' AND tarif_khusus > 0 AND is_active = 't'";
    	$cs = $base->dbGetone($check_sql);

        die($cs);
    }/*}}}*/
  
    // fungsi pengecekan config equipment =====================
	function sub_cek_config_equipment($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'equipment_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config equipment null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
    
    
    
    
    
    
    // fungsi pengecekan tarif fisioterapi =====================
	function sub_cek_tarif_fisioterapi($base)/*{{{*/
	{
	    $ptiid  = $this->get_var('ptiid');
        if(($ptiid==null)||($ptiid=="")){ die("error.Parameter ptiid null, cek tarif gagal"); }
        
        $regpid = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Parameter regpid null, cek tarif gagal"); }
        
        $hcid   = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
        
        $doc_id = $this->get_var('doc_id');
        if(($doc_id==null)||($doc_id=="")){ die("error.Parameter doc_id null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
       
        $ttid = $base->dbGetone("select ttid from person where pid = $doc_id");
        if(($ttid==null)||($ttid=="")){ $ttid=1; }
        //if(($ttid==null)||($ttid=="")){ die("error.Parameter ttid null, cek tarif gagal"); }
        
        //cek tarif
        $check_sql = "SELECT tarif_tdk FROM poly_tdk_tarif 
        WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $ptiid";
    	$cs = $base->dbGetone($check_sql);

        die($cs);
    }/*}}}*/
  
    // fungsi pengecekan config fisioterapi =====================
	function sub_cek_config_fisioterapi($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'fisioterapi_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config fisioterapi null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
    
    
    
    
    
    
   	// fungsi pengecekan tarif laboratorium =====================
	function sub_cek_tarif_lab($base)/*{{{*/
	{
	    $lpid    = $this->get_var('lpid');
        if(($lpid==null)||($lpid=="")){ die("error.Parameter lpid null, cek tarif gagal"); }
        
        $regpid  = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Parameter regpid null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
        $hcid = $this->get_var('hcid','0');
		if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, Pilih kelas terlebih dahulu"); }
        
        $tgl_input   = $this->get_var('tgl_input',date('Y-m-d H:i:s'));
        $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$tgl_input);
		
        //cek tarif
        $check_sql = "select d.tarif 
						FROM laboratory_tarif d 
						WHERE d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid AND 
								periode_start <= '".$periode_date."' AND is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
    	$cs = $base->dbGetone($check_sql);
        die($cs);
    }/*}}}*/
    
    // fungsi pengecekan config laboratorium =====================
	function sub_cek_config_lab($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'lab_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config laboratorium null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
    
    
    
    
    
    
    // fungsi pengecekan tarif visite =====================
	function sub_cek_tarif_visite($base)/*{{{*/
	{
	    $doc_id    = $this->get_var('doc_id');
        if(($doc_id==null)||($doc_id=="")){ die("error.Parameter doc_id null, cek tarif gagal"); }
        
        $regpid  = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Parameter regpid null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
        //nyari hcidnya berdasarkan rawat inap atau kaga atau request titipan tea
        $hcid = $this->get_var('hcid');
		if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
        
        //cek tarif
        $check_sql = "select (COALESCE(d.tarif_khusus,0)+COALESCE(d.tarif_khusus_p,0)) as tarif  
        from doctor_tarif_visite d 
        where d.hcid = $hcid and d.pid = $doc_id and d.fgid = $fgid";
    	$cs = $base->dbGetone($check_sql);
        die($cs);
    }/*}}}*/
    
    // fungsi pengecekan config visite =====================
	function sub_cek_config_visite($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'visite_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config visite null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
    
    
    
    
    
    
    // fungsi pengecekan tarif persalinan =====================
	function sub_cek_tarif_vk($base)/*{{{*/
	{
	    $ptiid  = $this->get_var('ptiid');
        if(($ptiid==null)||($ptiid=="")){ die("error.Parameter ptiid null, cek tarif gagal"); }
        
        $regpid = $this->get_var('regpid');
        if(($regpid==null)||($regpid=="")){ die("error.Parameter regpid null, cek tarif gagal"); }
        
        $hcid   = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
        
        $doc_id = $this->get_var('doc_id');
        if(($doc_id==null)||($doc_id=="")){ die("error.Parameter doc_id null, cek tarif gagal"); }
        
        $fgid = $this->get_var('fgid');
        //nyari fgid jika ga ada parsing
        if(!$fgid){        
            //nentuin dijamin atau kaga
            $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
            if(!$ifirm_id){
                $fgid = "1";
            }else{
                $fgid = $base->dbGetone("select b.fgid FROM regpatient a, insurance_firm b
                WHERE a.ifirm_id = b.ifirm_id AND a.regpid='$regpid'");
            }
        }
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
       
        $ttid = $base->dbGetone("select ttid from person where pid = $doc_id");
        if(($ttid==null)||($ttid=="")){ $ttid=1; }
        //if(($ttid==null)||($ttid=="")){ die("error.Parameter ttid null, cek tarif gagal"); }
        
        //cek tarif
        $check_sql = "SELECT tarif_tdk FROM poly_tdk_tarif 
        WHERE hcid=$hcid  AND fgid=$fgid AND ttid=$ttid AND ptiid = $ptiid";
    	$cs = $base->dbGetone($check_sql);

        die($cs);
    }/*}}}*/
  
    // fungsi pengecekan config persalinan =====================
	function sub_cek_config_vk($base)/*{{{*/
	{
	    //cek config database
        $config = $base->dbGetone("SELECT data FROM configs_rs a where a.confname = 'vk_tanpa_standarisasi'");
        //jika config ga ada
        if(($config==null)||($config=="")){ die("error.Settingan general setup config treatment null, cek tarif gagal"); }
        die($config);
    }/*}}}*/
}

?>
