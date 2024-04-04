<?php
/**
 * Luki R <luki@terakorp.com>
 * lastupdated  2003-12-28
 * Last Updated: 2004/11/09 13:36:14, Firman Wandayandi <firman@php.net>
 * Last Updated: 2008/02/25 11:56:14, antio <antio_7@yahoo.com> (453)
 * Last Updated: 2010/08/02 15:26:14, Raden Mas Akim <yayasunarya@gmail.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class alasan_po extends Modules
{
	var $tpl = "";
	var $modname = "Alasan PO";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function alasan_po(&$base,$submenu="") {
        if (!defined("BASE_LOADED")) die("doctor: base class not loaded");

        //run parent's constructor
        $this->Modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else {
            htmldie("alasan po: no submenu '$submenu' function");
        }
        return $this;
	}
	
	function sub_controller($base) {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))) {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else {
            return $this->sub_view_flow($base);
        }
    }

	function sub_view_flow($base) {
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/doctor_flow.png');
		$this->tpl =& $tpl;
    }

    /**
     * untuk submenu halaman master data > setup > alasan po
     */
    function sub_alasan_po_setup_submenu($base) {
        $tpl = $base->_get_tpl('alasan_po_submenu.html');

        $type = $this->get_var('type');

        if($type == 'list') {
            $show_list = 'hidden';
            $show_add = '';
        } else if($type == 'add' || $type == 'edit') {
            $show_list = '';
            $show_add = 'hidden';
        }

        $tpl->assign(array(
            'SHOW_LIST' => $show_list,
            'SHOW_ADD'  => $show_add,
            'MYSID'     => MYSID
        ));
		$this->tpl =& $tpl;
    }
    
    /**
     * untuk menambah master data alasan po
     */
    function sub_alasan_po_form($base) {
        $tpl = $base->_get_tpl('alasan_po_form.html');

        $type           = $this->get_var('type');
        $tipe_alasan    = 1;

        if($type == 'add') {
            $show_add = '';
            $show_edit = 'hidden';

            $tpl->assign(array(
                'VAPOID'            => '',
                'VALASAN'           => '',
                'CHECKED_ACTIVE'    => 'checked',
                'CHECKED_NONACTIVE' => ''
            ));
        } else if($type == 'edit') {
            $show_add = 'hidden';
            $show_edit = '';

            $apoid  = $this->get_var('apoid');

            $sql    = "SELECT * FROM alasan_po WHERE apoid = {$apoid}";
            $rs     = $base->dbquery($sql);

            if($rs->fields['is_active'] == 't') {
                $active     = 'checked';
                $non_active = '';
            } else {
                $active     = '';
                $non_active = 'checked';
            }

            $tipe_alasan = $rs->fields['tipe_alasan'];

            $tpl->assign(array(
                'VAPOID'            => $rs->fields['apoid'],
                'VALASAN'           => $rs->fields['alasan'],
                'CHECKED_ACTIVE'    => $active,
                'CHECKED_NONACTIVE' => $non_active
            ));
        }

        $sql_cb_alasan  = "SELECT 'CLOSE PO' AS tipe_alasan, 1 AS id_alasan
                            UNION ALL
                            SELECT 'CANCEL PR' AS tipe_alasan, 2 AS id_alasan
                            UNION ALL
                            SELECT 'PENDING PR' AS tipe_alasan, 3 AS id_alasan";
		$rs_cb_alasan   = $base->dbquery($sql_cb_alasan);			
		$cb_alsan       = $rs_cb_alasan->getmenu2('tipe_alasan',$tipe_alasan,true,false,0,'class="textbox" id="tipe_alasan_po"');

        $tpl->assign(array(
            'TITLE'     => $base->getLang('Tambah Data Alasan PR / PO'),
            'TITLE_P'   => $base->getLang('Data Alasan PR / PO'),
            'SHOW_EDIT' => $show_edit,
            'SHOW_ADD'  => $show_add,
            'TYPE'      => $type,
            'CBALASAN'  => $cb_alsan,
            'MYSID'     => MYSID
        ));
        
		$this->tpl =& $tpl;
    }

    /**
     * untuk menyimpan atau menghapus master data alasan po
     */
    function sub_alasan_po_act($base) {
        $pid        = $_SESSION['userdata']->pid;
        // DEBUG
        // if($pid == 1) { $base->db->debug = true; }

        $type           = $this->get_var('type');
        $apoid          = $this->get_var('apoid');
        $alasan         = $this->get_var('alasan');
        $tipe_alasan    = $this->get_var('tipe_alasan');
        $is_active      = $this->get_var('is_active');
        $sid            = $this->get_var('MYSID');
        $msg            = "";     
        
        $base->db->beginTrans();

        if($type == 'add') {
            $apoid      = $base->dbGetOne("SELECT nextval('alasan_po_apo_id_seq')");
            
            $record                 = array();
            $record['apoid']        = $apoid;
            $record['alasan']       = $alasan;
            $record['tipe_alasan']  = $tipe_alasan;
            $record['is_active']    = $is_active;
            $record['create_id']    = $pid;
            $record['modify_id']    = $pid;
            $record['create_time']  = 'now()';
            $record['modify_time']  = 'now()';
            
            $sql    = "SELECT * FROM alasan_po WHERE 1=2";
            $rs     = $base->dbquery($sql);
            $sql    = $base->db->getInsertSQL($rs, $record);
            $ok     = $base->dbquery($sql);
            
            if($ok) {
                $msg    = "Tambah data alasan PR / PO berhasil !";
            } else {
                $msg    = "Tambah data alasan PR / PO gagal !";
            }
        } else if($type == 'edit') {

            $record                 = array();
            $record['alasan']       = $alasan;
            $record['tipe_alasan']  = $tipe_alasan;
            $record['is_active']    = $is_active;
            $record['modify_id']    = $pid;
            $record['modify_time']  = 'now()';
            
            $sql    = "SELECT * FROM alasan_po WHERE apoid = {$apoid}";
            $rs     = $base->dbquery($sql);
            $sql    = $base->db->GetUpdateSQL($rs, $record);
            $ok     = $base->dbquery($sql);

            if($ok) {
                $msg    = "Ubah data alasan PR / PO berhasil !";
            } else {
                $msg    = "Ubah data alasan PR / PO gagal !";
            }
        } else if($type == 'delete') {
            
            $sql    = "DELETE FROM alasan_po WHERE apoid = {$apoid}";
            $ok     = $base->dbquery($sql);

            if($ok) {
                $msg    = "Hapus data alasan PR / PO berhasil !";
            } else {
                $msg    = "Hapus data alasan PR / PO gagal !";
            }
        }

        // DEBUG
        if($base->db->debug == true) {
            $base->db->rollbackTrans();
            die("DEBUG");
        }

        if($ok) {
            $base->db->commitTrans();
            echo "<script language='javascript'>
                        window.alert('".$msg."');
                        window.location.replace('?mod=alasan_po_list&type=list&".MYSID."');         
                </script>";
        } else {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                        window.alert('".$msg."');
                        window.location.replace('?mod=alasan_po_list&type=list&".MYSID."');         
                </script>";
        }
    }

    /**
     * untuk melihat master data alasan po
     */
    function sub_alasan_po_list($base) {
        $tpl = $base->_get_tpl('alasan_po_list.html');
        $tpl->defineDynamicBlock('row');

        $sql    = "SELECT * FROM alasan_po ORDER BY tipe_alasan ASC, alasan ASC";
        $p      = new TeraNavbar($base, 'row');
        $rs     = $p->Execute($sql, ($base->kcfg['maxnum']), ($base->kcfg['maxnum']));

        $l      = "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0) {
            for ($y = 0; $y < count($links); $y++) {
                $l .= $links[$y] ."&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT', $l);
        } else {
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF) {
            $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        } else {
            $no = 1;
            while(!$rs->EOF) {
                
                $tpl->assignDynamic('row', array(
                    'VNO'           => $no,
                    'VAPOID'        => $rs->fields['apoid'],
                    'VALASAN'       => $rs->fields['alasan'],
                    'VTIPEALASAN'   => $this->get_tipe_alasan_po($rs->fields['tipe_alasan']),
                    'VIS_ACTIVE'    => ($rs->fields['is_active'] == 'f') ? 'Tidak Aktif' : 'Aktif'
                ));
      
                $no++;
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }
        }

        $tpl->assign(array(
            'TITLE'     => $base->getLang('Data Alasan PR / PO'),
            'TITLE_P'   => $base->getLang('Data Alasan PR / PO'),
            'TYPE'      => $type,
            'MYSID'     => MYSID
        ));
        
		$this->tpl = $tpl;
    }

    function get_tipe_alasan_po($alasan) {
        $result = '';
        switch ($alasan) {
            case '1': $result = 'Close PO'; break;
            case '2': $result = 'Cancel PR'; break;
            case '3': $result = 'Pending PR'; break;
        }
        return $result;
    }

}
?>
