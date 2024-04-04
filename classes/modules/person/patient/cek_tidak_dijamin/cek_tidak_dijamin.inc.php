<?php
/**
* @author Erik 
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class cek_tidak_dijamin extends patient
{
	var $modname = 'cek_tidak_dijamin';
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
	
	// fungsi daily dose =====================
	function sub_cek_tidak_dijamin($base)/*{{{*/
	{
    	$regpid  = $this->get_var('regpid');
        $bphid   = $this->get_var('bphid');   
    	$kode    = $this->get_var('kode');
        $cekdata = 0;                 
    	$ifirm_id = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
        if(!empty($ifirm_id)){
            $addkode = '';
            if($bphid==16){
                $addkode = "select mbid from mst_barang where kode_brg = '$kode'";
            }else 
            if($bphid==3){
                $addkode = "select ptiid from poly_tdk_list where ptiid = '$kode'";
            }   
            $cekdata  = $base->dbGetOne("
            SELECT count(a.ifirm_id) from insurance_exception a where ifirm_id = $ifirm_id 
            and a.bphid =$bphid and a.service_id in ($addkode)
            "); #kalo hasil cek >0 berarti obat tdk dijamin dan no insert
        }     
        die($cekdata);
    }/*}}}*/
    
    function sub_auth_tidak_dijamin($base)/*{{{*/
	{
		$tpl   =& $base->_get_tpl('form_auth_tidak_dijamin.html');
        $stat  = $this->get_var("stat");
        $kode  = $this->get_var("kode");
        $direct = $this->get_var("direct");
        if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
        {
            if(!empty($kode)){
                die("<script language='javascript'>window.opener.check_input('$kode');window.close();</script>");
            }else if(!empty($direct)){
                die("<script language='javascript'>window.opener.check_submit();window.close();</script>");
            }else{
                die("<script language='javascript'>window.opener.check_input();window.close();</script>");
            }
        }
        
        if ($stat=="auth")
        {
            $title = "Otorisasi untuk menambah data dikarenakan <br><b>Tidak dijamin oleh perusahaan</b>";
            $bgcolor = "#FFFFCC";
        }
        
        $tpl->assign(array(
        "ALERTMSG" => $title,
        "BGCOLOR"  => $bgcolor,
        "TITLE"    => "OTORISASI",
        "PASSWD"   => "Password",
        "LOGIN"    => "OK",
        "CLOSE"    => $base->getlang("Tutup"),
        "ACTION"   => "",
        ));
        
        $this->tpl = $tpl;
	}/*}}}*/
    
}

?>
