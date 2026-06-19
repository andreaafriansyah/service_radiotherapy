<?php

    # load class patient
    require_once('../patient.php');

    class patient_diagnosa extends patient
    {

        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('run', $submenu)))
            {
                $func = "sub_$submenu";
                $this->$func($base);
            }
            else
                $this->index($base);
        }

        function index (&$base)
        {
            $tpl = $base->_get_tpl('modules/patient/patient_diagnosa/patient_diagnosa.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl','ICD10');
            $back = $this->get_var('back', '');
            $jwt = create_token();
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $is_bill = _getIsBill($base,$regpid);

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),                
                'BACK'              => $back,
                'randomId'          => uniqid('',true),
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _MDL = '".$mdl."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var _ISBACK = '".$back."';
                    var _ISBILL = '".$is_bill."';
                </script>";

            $tpl->echoParsedPage();
        }

        function sub_apiGetDiagnosaPatient ($base)
        {
            # untuk function api harus validasi token dulu
            # validate_token();

            $type = $this->get_var('type', 'ICD10');

            switch ($type)
            {
                case 'ICD10':
                    $this->_ICD10Data($base);
                    break;

                # myTask : ICD 9 CM di Laporan Operasi
                case 'ICD9':
                    $this->_ICD9Data($base);
                    break;

                default:
                    $this->_ICD10Data($base);
                    break;
            }
        }

        function _ICD10Data (&$base) /*{{{*/
        {
            // validate_token();
            // $base->db->debug = 1;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $user   = $_SESSION['userdata']->pid;

            $sql = "SELECT a.paid, b.kode || ' ' || b.nama as nama, a.create_time, d.name_real as created_user,
                        CASE WHEN a.is_utama = 't' THEN 'Utama' ELSE 'Tambahan' END as is_utama,
                        b.icdid as id, (CASE WHEN a.create_id = ? THEN 't' ELSE 'f' END) as is_created_user,
                        c.pid, c.no_reg as regnum, c.regpid
                  FROM patient_icd a 
                      INNER JOIN icd10 b ON b.icdid = a.icdid
                      INNER JOIN regpatient c ON c.regpid=a.regpid
                      INNER JOIN person d ON d.pid=a.create_id
                  WHERE a.regpid = ? 
                  ORDER BY a.is_utama DESC";
            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($user, $regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                $data[] = array(
                    $rs->fields['paid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|ICD10',
                    date('F d, Y',strtotime($rs->fields['create_time'])),
                    $rs->fields['nama'],
                    $rs->fields['is_utama'],
                    $rs->fields['created_user'],
                    $rs->fields['is_created_user'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        # myTask : ICD 9 CM di Laporan Operasi
        function _ICD9Data (&$base) /*{{{*/
        {
            # $base->db->debug = 1;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $user   = $_SESSION['userdata']->pid;

            $sql = "SELECT a.picd9, b.code || ' ' || b.str as nama,
                        c.pid, c.no_reg as regnum, c.regpid
                  FROM patient_icd9 a 
                      INNER JOIN icd9_rel b ON b.aui = a.aui
                      INNER JOIN regpatient c ON c.regpid=a.regpid
                  WHERE a.regpid = ?
                  ORDER BY b.code, b.str";

            # supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                $data[] = array(
                    $rs->fields['picd9'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|ICD9',
                    $rs->fields['nama'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/
        
    }

    auto_exec(__FILE__);
?>
