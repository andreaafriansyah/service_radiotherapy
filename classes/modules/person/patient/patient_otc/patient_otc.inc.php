<?php
Base::loadClass('dateparse');
/**
 *
 * @author Megaloman
 * @since 15 maret 2012
 */
class patient_otc extends patient
{
    var $tpl = null;
	var $modname = "patient_otc";
    var $page_msg = "";
	
    function facility(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('person.patient.patient_otc: base class not loaded');
        }
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("person.patient.patient_otc: undefined method $func");
        }
    }
	
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_edit_info_otc($base);
        }
    }
	
	function sub_edit_info_otc(&$base)
    {
        $tpl =& $base->_get_tpl('edit_patient_otc.html');
        $regpid = $this->get_var('regpid');

        // auth basic
        if(!$regpid) die('Tidak menemukan No ID Registrasi!');

        $sql = "SELECT regpid, nama_bebas, sex_bebas, TO_CHAR(lahir_bebas,'DD-MM-YYYY') as lahir_bebas, alamat_bebas, mobile_nr_bebas, ph_code_bebas, ph_nr_bebas, kelurahan_bebas, kecamatan_bebas, kabupaten_bebas, provinsi_bebas, addr_zip_bebas 
        		FROM regpatient WHERE regpid = {$regpid}";
        $rs = $base->dbquery($sql);

        $rs->fields['se'] = $rs->fields['sex_bebas'] == '' ? 'selected' : '';
        $rs->fields['sm'] = $rs->fields['sex_bebas'] == 'm' ? 'selected' : '';
        $rs->fields['sf'] = $rs->fields['sex_bebas'] == 'f' ? 'selected' : '';
        $rs->fields['sid'] = MYSID;

        $tpl->assign($rs->fields);
                
        $this->tpl =& $tpl;
    }

    function sub_act_info_otc($base) /*{{{*/
	{
		//$base->db->debug = 1;
		$regpid = $this->get_var('regpid');

		// auth basic
        if(!$regpid) die('Tidak menemukan No ID Registrasi!');

		$sql = "SELECT nama_bebas, sex_bebas, lahir_bebas, alamat_bebas, mobile_nr_bebas, ph_code_bebas, ph_nr_bebas, 
						kelurahan_bebas, kecamatan_bebas, kabupaten_bebas, provinsi_bebas, addr_zip_bebas 
        		FROM regpatient WHERE regpid = {$regpid}";
        $rs = $base->dbquery($sql);

        $rec = array();
        $rec['nama_bebas'] = $this->get_var('nama_bebas');
        $rec['sex_bebas'] = $this->get_var('sex_bebas');
        $rec['lahir_bebas'] = $this->get_var('lahir_bebas');
        $rec['alamat_bebas'] = $this->get_var('alamat_bebas');
        $rec['mobile_nr_bebas'] = $this->get_var('mobile_nr_bebas');
        $rec['ph_code_bebas'] = $this->get_var('ph_code_bebas');
        $rec['ph_nr_bebas'] = $this->get_var('ph_nr_bebas');
        $rec['kelurahan_bebas'] = $this->get_var('kelurahan_bebas');
        $rec['kecamatan_bebas'] = $this->get_var('kecamatan_bebas');
        $rec['kabupaten_bebas'] = $this->get_var('kabupaten_bebas');
        $rec['provinsi_bebas'] = $this->get_var('provinsi_bebas');
        $rec['addr_zip_bebas'] = $this->get_var('addr_zip_bebas');

        $base->db->beginTrans();
        $sqlu = $base->db->getUpdateSql($rs, $rec);
        $ok = $base->dbquery($sqlu);

        if($base->db->debug==true){
			$base->db->RollbackTrans();
            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
			die();
		}
		
		if($ok)
        {
			$base->db->commitTrans();
			die("<script language='javascript'>window.opener.location.reload(); window.close();</script>");
		}
        else
        {
			$base->db->RollbackTrans();
			$this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' . $base->db->errormsg();
        }
	} /*}}}*/

    function sub_auth_pass($base) /*{{{*/
    {
        $login_name = $this->S['userdata']->login_name;
        $login_pass = md5($this->get_var('mypass'));

        $sql = "SELECT login_id FROM web_users WHERE login_name = '{$login_name}' AND login_pass = '{$login_pass}'";
        $rs = $base->dbquery($sql);

        if($rs->EOF) $dt['status'] = 2;
        else $dt['status'] = 1;
        
        header('Content-Type: application/json');
        die(json_encode($dt));
    } /*}}}*/

}
?>
