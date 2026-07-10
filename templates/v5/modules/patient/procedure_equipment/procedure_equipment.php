<?php

    # load class patient
    require_once('../patient.php');

    class procedure_equipment extends patient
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
            $tpl = $base->_get_tpl('modules/patient/procedure_equipment/procedure_equipment.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $mdl = $this->get_var('mdl','Pro');
            $back = $this->get_var('back', '');
            $jwt = create_token();
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

             $is_bill = _getIsBill($base,$regpid);

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'PID'               => $pid,
                'REGNUM'            => $regnum,
                'REGPID'            => $regpid,
                'MDL'               => $mdl,
                'BACK'              => $back,
                'JWT'               => $jwt,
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

        function sub_apiGetResultPatient ($base)
        {
            # untuk function api harus validasi token dulu
            # validate_token();

            $type = $this->get_var('type', 'Pro');

            switch ($type)
            {
                case 'Pro':
                    $this->_ProData($base);
                    break;

                case 'Equ':
                    $this->_EquData($base);
                    break;

                case 'All':
                    $this->_AllData($base);
                    break;

                default:
                    $this->_LabData($base);
                    break;
            }
        }

        function _ProData (&$base) /*{{{*/
        {
            // validate_token();
            // $base->db->debug = 1;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $arr_disc = array(
                            'f' => 'Diskon Jasa Dokter',
                            's' => 'Diskon Rumah Sakit',
                            'd' => 'Diskon Jasa Dokter & Rumah Sakit',
                            'c' => 'Diskon Campuran'
                        );

            $sql = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul,
                        --BBB.ptsid, 
                        z.is_confirmed, z.bpid, pc.name_real AS create_person, E.class_name, A.is_subspecialist,
                        -- (CASE WHEN a.doctor_id_k = 0 THEN '' ELSE pk.name_real END) AS nursing,
                        (CASE WHEN A.perawat_id != 0 THEN get_name(A.perawat_id) ELSE '' END) AS nursing,
                        (CASE WHEN A.is_tub = 'f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr) ELSE C.tarif_tdk END) AS tarif,
                        (CASE WHEN a.doctor_id = 0 THEN '' ELSE D.name_real END) AS nama_dokter
                        --, BB.subname
                        , r.pid, r.no_reg AS regnum, r.regpid, A.is_disc, A.disc_type, A.disc_value
                        , ro.romid, B.is_rad
                    FROM patient_tindakan A
                        INNER JOIN poly_tdk_list B ON B.ptiid = A.ptiid
                        --INNER JOIN poly_tdk_list_sub BBB ON BBB.ptiid = B.ptiid
                        --JOIN poly_tdk_sub BB ON BB.ptsid = BBB.ptsid AND BB.did = A.did
                        --JOIN department DD ON (DD.did=BB.did AND DD.dept_type<>'1' AND DD.is_dept_list<>'3')
                        LEFT JOIN poly_tdk_tarif C ON A.pttid = C.pttid
                        INNER JOIN person D ON D.pid = A.doctor_id
                        LEFT JOIN hotel_class E ON C.hcid = E.hcid
                        LEFT JOIN bill_patient_row z ON a.ptid = z.bill_id AND a.regpid = z.regpid
                        LEFT JOIN person pk ON A.doctor_id_k = pk.pid
                        LEFT JOIN person pc ON A.create_id = pc.pid
                        INNER JOIN regpatient r ON r.regpid = A.regpid
                        LEFT JOIN radiologi_order_mst ro ON A.ptid = ro.no_photo AND source = 'tindakan'
                    WHERE COALESCE(A.status, '0') <> '1' AND A.regpid = ?
                    ORDER BY A.tgl_tindakan";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($regpid));

            $data = array();
            $no = 1;
            while ( !$rs->EOF )
            {
                if($rs->fields['is_disc']=='f') $txtdisc = '';
                else $txtdisc = '<br><i class="text-danger text-sm">['.$arr_disc[$rs->fields['disc_type']].' - '.round($rs->fields['disc_value']).'%]</i>';

                $idOrder = $rs->fields['romid'];
                $pid = $rs->fields['pid'];
                $regpid = $rs->fields['regpid'];
                $regnum = $rs->fields['regnum'];
                $is_rad = $rs->fields['is_rad'];

                if ($is_rad == 't') {
                  $btnRadiologi = '
                    <div class="btn-group">
                        <a id="idModalRad1" class="btn btn-default btn-xs" title="Lihat Label" 
                          data-idorder="'.$idOrder.'" data-pid="'.$pid.'" data-regpid="'.$regpid.'" data-regnum="'.$regnum.'">
                          <i class="fa fa-tag"></i>
                        </a>
                        <a id="idModalRad2" class="btn btn-default btn-xs" title="Hasil Expertise" 
                          data-idorder="'.$idOrder.'" data-pid="'.$pid.'" data-regpid="'.$regpid.'" data-regnum="'.$regnum.'">
                          <i class="fa fa-file-text"></i>
                        </a>
                        <a id="idModalRad4" class="btn btn-default btn-xs" title="Edit Hasil Expertise" 
                          data-idorder="'.$idOrder.'" data-pid="'.$pid.'" data-regpid="'.$regpid.'" data-regnum="'.$regnum.'">
                          <i class="fa fa-pencil-square-o"></i>
                        </a>
                        <a id="idModalRad3" class="btn btn-default btn-xs" title="Lihat Gambar PACS" 
                          data-idorder="'.$idOrder.'" data-pid="'.$pid.'" data-regpid="'.$regpid.'" data-regnum="'.$regnum.'">
                          <i class="fa fa-picture-o"></i>
                        </a>
                    </div>';
                } else {
                  $btnRadiologi = '';
                }

                $data[] = array(
                    $rs->fields['ptid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Pro',
                    $no++,
                    date('d F Y H:i',strtotime($rs->fields['tgl_tindakan'])),
                    $rs->fields['tdkname'].$txtdisc,
                    $rs->fields['jumlah'],
                    $rs->fields['nama_dokter'],
                    $rs->fields['nursing'],
                    $rs->fields['class_name'],
                    $rs->fields['create_person'],
                    $rs->fields['diagnosa'],
                    $btnRadiologi,
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function _EquData(&$base)/*{{{*/
        {
          //validate_token();
          //$base->db->debug = 1; 
          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $regnum = $this->get_var('regnum');
          
          $sql = "SELECT a.paid, a.tgl_pakai,a.numcount,a.diagnosa,/*myconcats(b.shortname, myconcats('-',b.longname))*/ 
                        myconcats('',b.longname) as shortname,d.class_name,a.paid,
                        a.doctor_id, get_doctor_name(a.doctor_id) as nama_dokter,a.is_tub,
                        (CASE WHEN e.ifirm_id IS NULL THEN
                             c.tarif_khusus
                          ELSE
                             c.tarif_khusus_p
                          END) as amount, 
                        f.share_visite,get_name(a.create_id) as name,
                        e.bpid, e.is_confirmed, r.pid, r.no_reg as regnum, r.regpid 
                  FROM patient_alat a 
                        JOIN equipment b ON a.eqid=b.eqid 
                        LEFT JOIN equipment_tarif c ON c.etid=a.etid
                        LEFT JOIN hotel_class d ON d.hcid=c.hcid
                        LEFT JOIN bill_patient_row e ON (e.bphid=2 AND a.paid=e.bill_id)
                        LEFT JOIN emp f ON (e.doctor_id=f.pid)
                        INNER JOIN regpatient r ON r.regpid=a.regpid
                  WHERE a.regpid=? AND b.is_medical = 't' ORDER BY tgl_pakai DESC";

          //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
          $base->dbsetMode(ADODB_FETCH_ASSOC);

          $rs = $base->db->Execute($sql,array($regpid));

          $data = array();

          $no = 1;

          while( !$rs->EOF )
          {

            $data[] = array(
              $rs->fields['paid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|Equ',
							// $no++,
              date('d F Y H:i',strtotime($rs->fields['tgl_pakai'])),
              $rs->fields['shortname'],
              $rs->fields['numcount'],
              $rs->fields['nama_dokter'],
              $rs->fields['class_name'],
              $rs->fields['name'],
              $rs->fields['diagnosa'],
              ''
            );

            $rs->moveNext();
          }
            
          header('Content-Type: application/json');
          die(json_encode($data));
        }/*}}}*/

        function _AllData(&$base)/*{{{*/
        {
          //validate_token();
          //$base->db->debug = 1; 
          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $regnum = $this->get_var('regnum');

          $sql = "SELECT b.hdrname, b.no_urut,  
                        a.bprid, a.is_confirmed, a.confirm_date, 
                        a.description, a.input_date, a.numcount, 
                        c.name_real as dokter,
                        (CASE WHEN a.bphid=2 THEN e.class_name 
                          WHEN a.bphid=3 THEN d.class_name 
                            WHEN a.bphid IN (4,5) THEN i.name_formal
                            WHEN a.bphid IN (16,40) THEN (CASE WHEN f.is_inpatient='f' THEN 'RAWAT JALAN' ELSE 'RAWAT INAP' END)
                            WHEN a.bphid=42 THEN g.class_name
                            WHEN a.bphid=48 THEN h.class_name
                          ELSE '' END) as kelas,
                            j.name_real as usercreate
                  FROM bill_patient_row a
                        INNER JOIN bill_patient_header b ON (CASE WHEN a.bphid_assign IS NOT NULL THEN a.bphid_assign ELSE a.bphid END)=b.bphid
                        LEFT JOIN person c ON c.pid=a.doctor_id
                        LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM patient_tindakan x, poly_tdk_tarif y, hotel_class z 
                              WHERE x.pttid=y.pttid AND y.hcid=z.hcid) d ON (d.ptid=a.bill_id AND a.bphid=3)
                        LEFT JOIN (SELECT x.paid, z.hcid, z.class_name FROM patient_alat x, equipment_tarif y, hotel_class z 
                              WHERE x.etid=y.etid AND y.hcid=z.hcid) e ON (e.paid=a.bill_id AND a.bphid=2)
                      INNER JOIN regpatient f ON f.regpid=a.regpid
                        LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM hemodialisa_tindakan_list x, poly_tdk_tarif y, hotel_class z 
                              WHERE x.pttid=y.pttid AND y.hcid=z.hcid) g ON (g.ptid=a.bill_id AND a.bphid=42)
                        LEFT JOIN (SELECT x.ptid, z.hcid, z.class_name FROM rehab_medik_tindakan_list x, poly_tdk_tarif y, hotel_class z 
                              WHERE x.pttid=y.pttid AND y.hcid=z.hcid) h ON (h.ptid=a.bill_id AND a.bphid=48)
                        INNER JOIN department i ON i.did=f.current_dept_nr
                        LEFT JOIN person j ON j.pid=a.create_id
                        LEFT JOIN (SELECT DISTINCT v.ptid FROM patient_tindakan v, poly_tdk_list w, poly_tdk_list_sub x, poly_tdk_sub y, department z
                                  WHERE v.ptiid=w.ptiid AND w.ptiid=x.ptiid AND x.ptsid=y.ptsid AND y.did=z.did 
                                        AND z.dept_type<>'1' AND z.is_dept_list<>'3') k ON (k.ptid=a.bill_id AND a.bphid=3)
                  WHERE (a.bpid IS NULL OR a.is_billed='f') AND a.parent_bprid IS NULL 
                        AND b.bphid IN (2,3,4,5,16,40,42,48) AND a.regpid=? 
                        AND (CASE WHEN b.bphid=3 THEN k.ptid ELSE a.bill_id END)=a.bill_id
                  ORDER BY b.no_urut, a.skb_amount, a.is_paket, a.ppid, a.input_date";

          //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
          $base->dbsetMode(ADODB_FETCH_ASSOC);
          $rs = $base->db->Execute($sql,array($regpid));

          $data = array();
          $no = 1;
          while( !$rs->EOF )
          {
            $diagnosa = nl2br(str_replace(" ","&nbsp;",$rs->fields['diagnosa']));

            if($res->fields['is_finished']=='t') 
              $hsl_pemeriksaan = nl2br($res->fields['hsl_pemeriksaan']);
            else 
              $hsl_pemeriksaan="<font color=red><i>".$base->getLang('(Belum ada jawaban / jawaban belum selesai)')."</i></font>";

            $data[] = array(
              $rs->fields['bprid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|All',
              $rs->fields['is_confirmed'].'|'.date('F d, Y H:i',strtotime($rs->fields['confirm_date'])),
              $rs->fields['hdrname'] . ' - ' . $rs->fields['description'],
              date('H:i',strtotime($rs->fields['input_date'])),          
              $rs->fields['numcount'],
              $rs->fields['dokter'],
              $rs->fields['kelas'],
              $rs->fields['usercreate']
            );

            $rs->moveNext();
          }
            
          header('Content-Type: application/json');
          die(json_encode($data));
        }/*}}}*/

        function sub_editDisc($base)
        {
          // if($this->S['userdata']->pid == 1)$base->db->debug = true;

          $pid = $this->get_var('pid');
          $idorder     = $this->get_var('idorder');
          $regpid   = @intval($this->get_var('regpid'));
          $mdl      = $this->get_var('mdl');

          check_login($base, $regpid, 't');

          $tpl      = $base->_get_tpl('/modules/patient/edit_diskon_proc.html');

          $conf_disk = $base->dbQuery("SELECT confname, data 
                        FROM configs_rs c
		                    WHERE confname = 'diskon_pada_input_tindakan'");

          if  ($conf_disk->fields['data'] == '1')
          {
            $arr_disk = array("f");
          }

          $arr_type_diskon = array(
            'f' => 'Diskon Jasa Dokter',
            's' => 'Diskon Rumah Sakit',
            'd' => 'Diskon Jasa Dokter & Rumah Sakit'
          );

          $CBDISK = '<select name="disc_type" id="disc_type" class="input-sm selectpicker">';

          foreach ($arr_disk as $id_disc)
          {
            $sel_disc = $id_disc == $disc_type ? 'selected' : '';
            $disc_name = $arr_type_diskon[$id_disc];

            $CBDISK .= "<option value='$id_disc' $sel_disc>$disc_name</option>";
          }

          $CBDISK .= '</select>';

          $sql = "SELECT A.ptid, A.tgl_tindakan, A.diagnosa, B.ptiid, B.tdkname, A.jumlah, A.is_tub, C.cost_dr, C.sales_rs, B.is_konsul, 
                    z.is_confirmed, z.bpid, pc.name_real AS create_person, E.class_name, A.is_subspecialist,
                    (CASE WHEN A.perawat_id != 0 THEN get_name(A.perawat_id) ELSE '' END) AS nursing,
                    (CASE WHEN A.is_tub = 'f' AND C.cost_dr IS NOT NULL THEN (C.tarif_tdk - C.cost_dr) ELSE C.tarif_tdk END) AS tarif,
                    (CASE WHEN a.doctor_id = 0 THEN '' ELSE D.name_real END) AS nama_dokter
                    , r.pid, r.no_reg AS regnum, r.regpid, A.is_disc, A.disc_type, COALESCE(a.disc_value, 100) as disc_value, dept.name_formal as nama_dept
                  FROM patient_tindakan A
                  INNER JOIN poly_tdk_list B ON B.ptiid = A.ptiid
                  LEFT JOIN poly_tdk_tarif C ON A.pttid = C.pttid
                  INNER JOIN person D ON D.pid = A.doctor_id
                  LEFT JOIN hotel_class E ON C.hcid = E.hcid
                  LEFT JOIN bill_patient_row z ON a.ptid = z.bill_id AND a.regpid = z.regpid
                  LEFT JOIN person pk ON A.doctor_id_k = pk.pid
                  LEFT JOIN person pc ON A.create_id = pc.pid
                  INNER JOIN regpatient r ON r.regpid = A.regpid
                  inner join department dept on r.current_dept_nr = dept.did
                  WHERE COALESCE(A.status, '0') <> '1' AND A.regpid = $regpid
                      AND a.ptid = $idorder
              ORDER BY A.tgl_tindakan";
          $rs_tdk = $base->dbQuery($sql);

          $tpl->assign(array(
            'CBDISK'  => $CBDISK,
            'VDEPT'   => $rs_tdk->fields['nama_dept'],
            'VDOC'    => $rs_tdk->fields['nama_dokter'],
            'VPROC'   => $rs_tdk->fields['tdkname'],
            'VIS_DISC'=> ($rs_tdk->fields['is_disc'] == 't') ? 'checked' : '',
            'VDISC'   => @intval($rs_tdk->fields['disc_value']),
            'VPTID'  => $rs_tdk->fields['ptid']
          ));

          echo "<script>var module = '".$mdl."'; var _JWT = '".create_token()."'; var IDORDER = '".$idorder."'; REGPID = ".$regpid.";</script>";

  		    $tpl->echoParsedPage();

        }

        function sub_apiDelTreatment(&$base)/*{{{*/
        {
          # untuk function api harus validasi token dulu
          # validate_token();

          $type = $this->get_var('type');

          switch ($type) {
            case 'Pro':
              $this->_ProDel($base);
              break;

            case 'Equ':
              $this->_EquDel($base);
              break;        

            case 'Med':
              $this->_MedDel($base);
              break;

            case 'Gizi':
              $this->_GiziDel($base);
              break;
            
            default:
              // empty return
              break;
          }
        }/*}}}*/

        function _ProDel(&$base)/*{{{*/
        {
          $type = $this->get_var('type');
          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $regnum = $this->get_var('regnum');
          $idorder = $this->get_var('idorder');
          $notes = $this->get_var('val');

          $is_orderable = $this->is_orderable($base, $regpid);
          if($is_orderable!=1)
          {
            $data['status'] = 'billConfirm';
          } else {
            $sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='3' AND bill_id=?";
            $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
            if($bpid == '') {
              $ok = true;
              $base->kcfg['soft_error'] = true;
              $base->db->beginTrans();
              //$base->db->debug = 1; // debug

              $sql = "INSERT INTO patient_tindakan_backup SELECT ?, now(), ?, * FROM patient_tindakan WHERE ptid=?";            
              if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $notes, $idorder));

              $sql = "delete from patient_tindakan where ptid=?";            
              if($ok) $ok = $base->db->Execute($sql,array($idorder));

              $sql = "delete from radiologi_order_mst where source = 'tindakan' AND no_photo=?";
              if($ok) $ok = $base->db->Execute($sql,array($idorder));  
              
              $sql="delete from bill_patient_row where bill_id=? and bphid=3";
              if($ok) $ok = $base->db->Execute($sql,array($idorder));

              if (($ok == false) || $base->db->debug){
                $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
                $data['msg'] = $errmsg;
                $base->db->rollBackTrans();
                $data['status'] = 'debug';
              }else{
                $base->db->commitTrans();       
              }
              $base->kcfg['soft_error'] = false;

              if($ok) $data['status'] = 'success';
              else $data['status'] = 'failed';
            } else {
              $sqd = "SELECT b.tdkname FROM patient_tindakan a, poly_tdk_list b WHERE a.ptiid=b.ptiid AND a.ptid=?";
              $tdkname = $base->db->GetOne($sqd,array($idorder));
              
              $data['status'] = 'billPayment';
              $data['ordername'] = $tdkname;
            }
          }

          header('Content-Type: application/json');
          die(json_encode($data));

        }/*}}}*/

        function _EquDel(&$base)/*{{{*/
        {
          $type = $this->get_var('type');
          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $regnum = $this->get_var('regnum');
          $idorder = $this->get_var('idorder');
          $notes = $this->get_var('val');

          $is_orderable = $this->is_orderable($base, $regpid);
          if($is_orderable!=1)
          {
            $data['status'] = 'billConfirm';
          } else {
            $sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='2' AND bill_id=?";
            $bpid = $base->db->GetOne($sqc,array($regpid,$idorder));
            if($bpid == '') {
              $ok = true;
              $base->kcfg['soft_error'] = true;
              $base->db->beginTrans();
              //$base->db->debug = 1; // debug

              $sql = "INSERT INTO patient_alat_backup SELECT ?, now(), ?, * FROM patient_alat WHERE paid=?";            
              if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $notes, $idorder));

              $sql = "delete from patient_alat where paid=?";            
              if($ok) $ok = $base->db->Execute($sql,array($idorder));
              
              $sql="delete from bill_patient_row where bill_id=? and bphid=2";
              if($ok) $ok = $base->db->Execute($sql,array($idorder));

              if (($ok == false) || $base->db->debug){
                $errmsg = $base->getLang('Kesalahan Insert.' . $base->db->errormsg());
                $data['msg'] = $errmsg;
                $base->db->rollBackTrans();
                $data['status'] = 'debug';
              }else{
                $base->db->commitTrans();       
              }
              $base->kcfg['soft_error'] = false;

              if($ok) $data['status'] = 'success';
              else $data['status'] = 'failed';
            } else {
              $sqd = "SELECT b.longname FROM patient_alat a, equipment b WHERE a.eqid=b.eqid AND a.paid=?";
              $longname = $base->db->GetOne($sqd,array($idorder));
              
              $data['status'] = 'billPayment';
              $data['ordername'] = $longname;
            }
          }

          header('Content-Type: application/json');
          die(json_encode($data));

        }/*}}}*/

        function sub_apiUpdateBillConfirmation($base) 
        {
          //$base->db->debug = true;

          $pid = $this->get_var('pid');
          $regpid = $this->get_var('regpid');
          $arr = $this->get_var('arr');
          $userid = $_SESSION["userdata"]->pid;
          $date_now = date("d-m-Y H:i:s", time());

          foreach($arr as $k => $bprid) {
            $rec["modify_time"] = $date_now;
            $rec["modify_id"] = $userid;

            $rec["is_confirmed"] = "t"; 
            $rec["confirm_date"] = $date_now;
            $rec["confirm_pid"] = $userid;

            $sql = "SELECT * FROM bill_patient_row WHERE bprid = " . $bprid;
            $rs  = $base->dbQuery($sql);
            $sqlu = $base->db->getUpdateSql($rs, $rec);
            
            $ok = $base->dbQuery($sqlu);
            if(!$ok) break;                       
            $rec = ''; // membersihkan array    
          }

          $base->kcfg['soft_error'] = true;
          $base->db->beginTrans();

          if($base->db->debug == true) 
          {
            $base->db->rollBackTrans();
            die('DEBUG');
          }
          
          if(!$ok) {
            $data['msg'] = 'Error!';
            $base->db->rollBackTrans();
          } else {
            $data['msg'] = 'Success';
            $base->db->commitTrans();
          }
          
          $base->kcfg['soft_error'] = false;

          header('Content-Type: application/json');
          die(json_encode($data));

        }
    }

    auto_exec(__FILE__);
?>
