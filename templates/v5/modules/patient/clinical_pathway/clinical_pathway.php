<?php

  # load class patient
  require_once('../patient.php');

  class clinical_pathway extends patient
  {
    var $spasi = " &nbsp;&nbsp; ";

    function __construct(&$base)
    {
      parent::__construct($base);
    }

    function run(&$base)
    {
      check_login($base);
      $submenu = $this->get_var('cmd');
          if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
          {
              $func = "sub_{$submenu}";
              $this->$func($base);
          }
          else
              $this->index($base);
    }

    function index(&$base)/*{{{*/
    {      
      //$base->db->debug = true;
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      echo $relpath;
      $pid = intval($this->get_var('pid',210083)); //demo
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      if (($regnum != '') || ($regpid != ''))
      {
        if ($regnum != '')
        {
          $where = 'b.no_reg=?';
          $param = $regnum;
        }
        else
        {
          $where = 'b.regpid=?';
          $param = intval($regpid);
        }
        $sql = "SELECT DATE(COALESCE(b.discharge_date,NOW()))-DATE(b.reg_date) AS real_los, DATE(b.reg_date) AS reg_date,a.photo,a.pid,b.no_reg,b.regpid,is_inpatient FROM person a, regpatient b WHERE a.pid=b.pid AND $where";
        $rs = $base->db->Execute($sql, array($param));
        $photo = $this->show_person_photo($rs->fields['pid'],$rs->fields['photo'],50,50);
        $pid = $rs->fields['pid'];
        $regnum = $rs->fields['no_reg'];
        $regpid = $rs->fields['regpid'];
        $is_inpatient = $rs->fields['is_inpatient'];
      }
      else //gunakan pid sbg base
      {
        $sql = "SELECT DATE(COALESCE(b.discharge_date,NOW()))-DATE(b.reg_date) AS real_los, DATE(b.reg_date) AS reg_date,a.photo,a.pid,b.no_reg,is_inpatient,b.regpid FROM person a, regpatient b WHERE a.pid=b.pid AND a.pid=? ORDER BY regpid DESC LIMIT 1";
        $rs = $base->db->Execute($sql, array($pid));
        $pid = $rs->fields['pid'];
        $regnum = $rs->fields['no_reg'];
        $regpid = $rs->fields['regpid'];
        $photo = $this->show_person_photo($pid,$rs->fields['photo'],50,50);
        $is_inpatient = $rs->fields['is_inpatient'];
      }
      $reg_date = $rs->fields['reg_date'];
      $real_los = $rs->fields['real_los'];
      if ($rs->fields['is_inpatient'] != 't')
      {
        $real_los = 1;
      }

      $sql = "select pid ,regpid ,no_reg AS regnum FROM regpatient where pid={$pid} AND regpid < {$regpid} ORDER BY regpid DESC LIMIT 1";
      $rs0 = $base->dbquery($sql);
      $sql = "select pid ,regpid ,no_reg AS regnum FROM regpatient where pid={$pid} AND regpid > {$regpid} ORDER BY regpid LIMIT 1";
      $rs1 = $base->dbquery($sql);
      
      $tpl = $base->_get_tpl('modules/patient/clinical_pathway/clinical_pathway.html');
      $jwt = create_token(null,600);

			$tpl->assign(array(
				'RELPATH' => $relpath,
				'url' 		=> $base->kcfg['url'] . 'index5.php#templates/'.$_SESSION['template'].'/modules',
        'PID'     => $pid,
        'REGNUM'  => $regnum,
        'REGNUM_BEFORE'  => $rs0->fields['regnum'] == '' ? $regnum:$rs0->fields['regnum'],
        'REGNUM_AFTER'  => $rs1->fields['regnum'] == '' ? $regnum:$rs0->fields['regnum'],
        'IS_INPATIENT' => $is_inpatient,
        'PHOTO'   => $photo,
        'JWT'     => $jwt,
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
			));

      if ($this->get_var('cpmid') != '')
      {
        $base->db->beginTrans();
        $base->dbquery("DELETE FROM cp_patient WHERE regpid=$regpid");
        $sql = "INSERT INTO cp_patient (cpdid,regpid,create_id,cppprice) SELECT cpdid,$regpid,".$this->S['userdata']->pid.",price FROM cp_detail WHERE cpmid=".intval($this->get_var('cpmid')) . " ORDER BY sort_order";
        $base->dbquery($sql);
        $base->db->commitTrans();
      }


      $sql = "SELECT a.*,b.*,c.*,d.*,e.kode AS icd10_master_kode, e.nama AS icd10_master_nama, f.diagnosa_name
        FROM cp_patient a, cp_detail b, cp_content c, cp_master d LEFT JOIN icd10 e ON (d.icdid=e.icdid) LEFT JOIN icd_diagnosa f ON (e.icddid=f.icddid)
        WHERE a.cpdid=b.cpdid AND b.cpcid=c.cpcid
        AND b.cpmid=d.cpmid AND a.regpid=$regpid
        ORDER BY b.sort_order";
      $rs = $base->dbquery($sql);

      if ($rs->EOF)
      {
        $cp_content = '';
        $cp_option = "<form id=\"frmc\" name=\"frmc\" action=\"\" method=\"GET\">
          Select Clinical Pathway : ";
        $sql = "SELECT cpname,cpmid FROM cp_master WHERE is_inpatient='$is_inpatient'  AND is_valid='t' ORDER BY cpname";
        $rs = $base->dbquery($sql);
        $cp_option .= $rs->getMenu2('cpmid', null, true,0,false,'');
        $cp_option .="<input type='button' value='Create' onCLick='if (confirm(\"Create Clinical Pathway ?\")) {frmc.action=\"".$base->kcfg['relpath'] . "index5.php#m/patient/clinical_pathway/?regnum={$regnum}&cpmid=\"+frmc.cpmid.value;location.replace(frmc.action);} else {alert(\"Cancelled.\");return false;}'></form>";

      }
      else
      {
        $tplc = $base->_get_tpl('modules/patient/clinical_pathway/cp_template.html');

        $data = array();
        $data['los'] = $rs->fields['los'] . ' ' . $base->getLang($rs->fields['los_type']);
        $data['cpname'] = $rs->fields['cpname'];
        $data['icd10_master_nama'] = $rs->fields['diagnosa_name'] == '' ?  $rs->fields['icd10_master_nama'] : $rs->fields['diagnosa_name'];
        $data['icd10_master_kode'] = $rs->fields['icd10_master_kode'];

        $colnum =  $rs->fields['los'];
        if ($real_los > $colnum)
        {
          $colnum = $real_los;
        }
        $tipe = 'hari';
        $tbl = '<table border="1" width="100%" ><tr><td>Aktivitas Pelayanan</td>';
        for ($a=1; $a <= $colnum; $a++)        
        {
          $tbl .= "<td> $tipe $a</td>";
        }
        $tbl .= "<td width=\"20%\">Keterangan</td>";
        $tbl .= "<td class=\"harga\">Harga (Rp)</td>";
        $tbl .= "</tr>\n";

        $has_visite = 2;
        $has_rad = 2;
        $has_lab = 2;
        $real_penunjang = 2;
        $real_obat = 2;
        $real_tindakan = 2;
        $wajib = 'green';
        $boleh = 'yellow';
        $tot = 0;
        while (!$rs->EOF)
        {
          //echo "{$rs->fields['cpctype']} real_obat=$real_obat <br>\n";
          //$tot += floatval($rs->fields['cppprice']);
          //kasih format
          //$rs->fields['cppprice'] = "<p style=\"text-align:right\">".$this->format_money($base, $rs->fields['cppprice']) . "</p>";

          if ($rs->fields['cpctype'] == 'freeheader')
          {
            if (1==1)
            {
              //echo "real_lab=$real_lab <br>\n";
              if ($has_rad == 1)
              {
                $has_rad = 0;
                $this->_isi_rad_varian ($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }
              elseif ($has_lab == 1)
              {
                $has_lab = 0;
                $this->_isi_lab_varian ($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }
              //bila meninggalkan header obat, maka print obat yg digunakan sebelum masuk ke header baru
              elseif ($real_obat == 1)
              {

                $real_obat = 0;
                //obat
                $sql = "select (DATE(a.tanggal)-DATE('$reg_date'))+1 AS hari, 
              c.nama_brg ,c.kode_brg ,SUM(f.real_amount) AS real_amount, COUNT(b.kode_trans_d) AS cnt
              from transaksi a JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
              LEFT JOIN bill_patient_row f ON (f.bphid=16 AND f.bill_id=b.kode_trans_d AND a.noreg=f.regpid), mst_barang c 
              where  b.kode_brg=c.kode_brg AND a.noreg=$regpid
              AND c.kel_brg<>'ALAT KESEHATAN' AND c.is_logistik='f' 
              AND b.kode_brg NOT IN (SELECT DISTINCT reff_id FROM cp_detail aa WHERE aa.cpcid=9 AND aa.cpmid={$rs->fields['cpmid']})
              GROUP BY DATE(a.tanggal),c.nama_brg,c.kode_brg
              ORDER BY DATE(a.tanggal),c.nama_brg";

                $rs0 = $base->dbquery($sql);
                $arr_obt = array();
                while (!$rs0->EOF)
                {
                  $arr_obt[$rs0->fields['kode_brg']]['nama'] = $rs0->fields['nama_brg'];
                  $arr_obt[$rs0->fields['kode_brg']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                  $arr_obt[$rs0->fields['kode_brg']]['harga'] += $rs0->fields['real_amount'];
                  $tot += $rs0->fields['real_amount'];

                  $rs0->moveNext();
                }

                foreach ($arr_obt as $kode=>$vvv)
                {
                  $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                  //if ($rs0->fields['hari'] <= $colnum)
                  //{
                    for ($a=1; $a<= $colnum; $a++)
                    {
                      $valr = '';
                      if ($vvv['hari'.$a] > 0) //real nya ada
                      {
                        for ($aa=0; $aa<intval($vvv['hari'.$a]); $aa++)
                        {
                          $valr .= '<font style="color:blue">&#10004</font>';
                        }

                      }

                      $tbl.= "<td>$valr </td>";
                    }

                  //}
                  $tbl .= "<td>varian</td><td class=\"harga\">" . $this->format_money($base, $vvv['harga']) . "</td>";
                  $tbl .= "</tr>\n";
                  $rs0->moveNext();
                }

              }
              elseif ($real_tindakan == 1)
              {
                $this->_isi_tindakan( $base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }
            }

            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>{$rs->fields['reff_id']}</b></td></tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'header')
          {
            //bila meninggalkan header penunjang/lab/rad, maka print our real lab/rad order sebelum masuk ke header baru
            //if (($rs->fields['notes'] != 'lab') && ($rs->fields['notes'] != 'rad'))
            if (1==1)
            {
              //echo "real_lab=$real_lab <br>\n";
              if ($has_rad == 1)
              {
                $has_rad = 0;
                $this->_isi_rad_varian ($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }
              elseif ($has_lab == 1)
              {
                $has_lab = 0;
                $this->_isi_lab_varian ($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }
              //bila meninggalkan header obat, maka print obat yg digunakan sebelum masuk ke header baru
              elseif ($real_obat == 1)
              {

                $real_obat = 0;
                //obat
                $sql = "select (DATE(a.tanggal)-DATE('$reg_date'))+1 AS hari, 
              c.nama_brg ,c.kode_brg ,SUM(f.real_amount) AS real_amount, COUNT(b.kode_trans_d) AS cnt
              from transaksi a JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
              LEFT JOIN bill_patient_row f ON (f.bphid=16 AND f.bill_id=b.kode_trans_d AND a.noreg=f.regpid), mst_barang c 
              where  b.kode_brg=c.kode_brg AND a.noreg=$regpid
              AND c.kel_brg<>'ALAT KESEHATAN' AND c.is_logistik='f' 
              AND b.kode_brg NOT IN (SELECT DISTINCT reff_id FROM cp_detail aa WHERE aa.cpcid=9 AND aa.cpmid={$rs->fields['cpmid']})
              GROUP BY DATE(a.tanggal),c.nama_brg,c.kode_brg
              ORDER BY DATE(a.tanggal),c.nama_brg";

                $rs0 = $base->dbquery($sql);
                $arr_obt = array();
                while (!$rs0->EOF)
                {
                  $arr_obt[$rs0->fields['kode_brg']]['nama'] = $rs0->fields['nama_brg'];
                  $arr_obt[$rs0->fields['kode_brg']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                  $arr_obt[$rs0->fields['kode_brg']]['harga'] += $rs0->fields['real_amount'];
                  $tot += $rs0->fields['real_amount'];

                  $rs0->moveNext();
                }

                foreach ($arr_obt as $kode=>$vvv)
                {
                  $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                  //if ($rs0->fields['hari'] <= $colnum)
                  //{
                    for ($a=1; $a<= $colnum; $a++)
                    {
                      $valr = '';
                      if ($vvv['hari'.$a] > 0) //real nya ada
                      {
                        for ($aa=0; $aa<intval($vvv['hari'.$a]); $aa++)
                        {
                          $valr .= '<font style="color:blue">&#10004</font>';
                        }

                      }

                      $tbl.= "<td>$valr </td>";
                    }

                  //}
                  $tbl .= "<td>varian</td><td class=\"harga\">" . $this->format_money($base, $vvv['harga']) . "</td>";
                  $tbl .= "</tr>\n";
                  $rs0->moveNext();
                }

              }
              elseif ($real_tindakan == 1)
              {
                $this->_isi_tindakan( $base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
              }

            }

            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>{$rs->fields['cpctitle']}</b></td></tr>\n";
            if ($rs->fields['notes'] == 'penunjang')
            {
              $real_penunjang = 1;
            }
            elseif ($rs->fields['notes'] == 'obat')
            {
              $real_obat = 1;
            }
            elseif ($rs->fields['notes'] == 'tindakan')
            {
              $real_tindakan = 1;
            }
            elseif ($rs->fields['notes'] == 'lab')
            {
              $has_lab = 1;
            }
            elseif ($rs->fields['notes'] == 'rad')
            {
              $has_rad = 1;
            }


          }
          elseif ($rs->fields['cpctype'] == 'lab')
          {
            $rowtitle = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid=" . intval($rs->fields['reff_id']));
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $sql = "select (DATE(a.order_date)-DATE('$reg_date'))+1 AS hari, SUM(bpr.real_amount) AS real_amount, COUNT(b.lpid) AS cnt
              from laboratory_order_chem a 
              JOIN laboratory_order_chem_detail b ON (a.locid=b.locid)
              LEFT JOIN bill_patient_row bpr ON (bpr.regpid=a.regpid AND bpr.bphid=4 AND bpr.bill_id=b.lodid)
              where a.regpid=$regpid AND b.lpid=" . intval($rs->fields['reff_id']). " GROUP BY DATE(a.order_date)"            ;
            $rslab = $base->dbquery($sql);
            $real_lab = array();
            while (!$rslab->EOF)
            {
              if ($rslab->fields['hari'] < 1)
                $rslab->fields['hari'] = 1;
              $real_lab['lab'.$rslab->fields['hari']]['hari'] = $rslab->fields['cnt'];
              $real_lab['harga'] += $rslab->fields['real_amount'];
              $rslab->moveNext();
            }
            $tot += $real_lab['harga'];
            //echo "<pre>";print_r($real_lab);echo "<br>$sql</pre>\n";

            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              if ($real_lab['lab'.$a]['hari'] > 0) //real nya ada
              {
                for ($aa=0; $aa<intval($real_lab['lab'.$a]['hari']); $aa++)
                {
                  $valr .= '<font style="color:blue">&#10004</font>';
                }
              }

              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">".$this->format_money($base, $real_lab['harga'])."</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'rad')
          {
            $rowtitle = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=" . intval($rs->fields['reff_id']));

            $sql = "select (DATE(a.tgl_order)-DATE('$reg_date'))+1 as hari
              , SUM(bpr.real_amount) AS real_amount, COUNT(a.roid) AS cnt
              from radiologi_order a JOIN radiologi_setup b ON (a.rsid=b.rsid)
              LEFT JOIN bill_patient_row bpr ON (bpr.regpid=a.regpid AND bpr.bphid=5 AND bpr.bill_id=a.roid)
              WHERE a.regpid=$regpid AND b.rsid=". intval($rs->fields['reff_id']) ." GROUP BY DATE(a.tgl_order)";
            $rsrad = $base->dbquery($sql);
            $real_rad = array();
            while (!$rsrad->EOF)
            {
              $real_rad['rad'.$rsrad->fields['hari']]['hari'] = $rsrad->fields['cnt'];
              $real_rad['harga'] += $rsrad->fields['real_amount'];
              $rsrad->moveNext();
            }
            $tot += $real_rad['harga'];
            //echo "<pre>";print_r($real_rad);echo "</pre>\n";

            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              if ($real_rad['rad'.$a]['hari'] > 0)
              {
                for ($aa=0; $aa < $real_rad['rad'.$a]['hari']; $aa++)
                {
                  $valr .= '<font style="color:blue">&#10004</font>';
                }
              }

              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">".$this->format_money($base, $real_rad['harga'])."</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'tindakan')
          {
            $sql = "select (DATE(a.tgl_tindakan)-DATE('$reg_date'))+1 as hari
                , SUM(bpr.real_amount) AS real_amount, COUNT(a.ptid) AS cnt
              from patient_tindakan a JOIN poly_tdk_list b ON (a.ptiid=b.ptiid)
                LEFT JOIN bill_patient_row bpr ON (a.regpid=bpr.regpid AND bpr.bphid=3 AND bpr.bill_id=a.ptid)
              WHERE a.regpid=$regpid AND b.ptiid=". intval($rs->fields['reff_id']) . " GROUP BY DATE(a.tgl_tindakan)";
            $rstdk = $base->dbquery($sql);
            $real_tdk = array();
            while (!$rstdk->EOF)
            {
              $real_tdk['tdk'.$rstdk->fields['hari']] = $rstdk->fields['cnt'];
              $real_tdk['harga'] += $rstdk->fields['real_amount'];
              $rstdk->moveNext();
            }
            $tot += $real_tdk['harga'];

            $rowtitle = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=" . intval($rs->fields['reff_id']));
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_tdk['tdk'.$a] > 0)
                {
                  for ($aa=0; $aa < intval($real_tdk['tdk'.$a]); $aa++)
                   $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">". $this->format_money($base, $real_tdk['harga'])  ."</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'obat')
          {
            $sql = "select (DATE(a.tanggal)-DATE('$reg_date'))+1 AS hari
              ,SUM(f.real_amount) AS real_amount, COUNT(b.kode_trans_d) AS cnt
              from transaksi a JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
              LEFT JOIN bill_patient_row f ON (f.bphid=16 AND f.bill_id=b.kode_trans_d AND a.noreg=f.regpid)
              where a.kode_trans=b.kode_trans AND a.noreg=$regpid
              AND b.kode_brg='{$rs->fields['reff_id']}'
              GROUP BY DATE(a.tanggal)";
            $rsobt = $base->dbquery($sql);
            $real_obt = array();
            while (!$rsobt->EOF)
            {
              $real_obt['obt'.$rsobt->fields['hari']] = $rsobt->fields['cnt'];
              $real_obt['harga'] += $rsobt->fields['real_amount'];

              $rsobt->moveNext();
            }
            $tot += $real_obt['harga'];

            $rowtitle = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='" . $rs->fields['reff_id'] ."'");
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_obt['obt'.$a] > 0)
                {
                  for ($aaa=0; $aaa < $real_obt['obt'.$a]; $aaa++)
                    $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">". $this->format_money($base, $real_obt['harga'])  ."</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'visite')
          {
            $has_visite = 0;

            $sql = "select (DATE(a.tgl_kunjungan)-DATE('$reg_date'))+1 as hari  
              ,SUM(bpr.real_amount) AS real_amount, COUNT(a.kdid) AS cnt
              from kunjungan_dokter a LEFT JOIN bill_patient_row bpr ON (a.regpid=bpr.regpid AND bpr.bphid=8 AND bpr.bill_id=a.kdid)
              WHERE a.regpid=$regpid GROUP BY DATE(a.tgl_kunjungan)";
            $rstdk = $base->dbquery($sql);
            $real_tdk = array();
            while (!$rstdk->EOF)
            {
              $real_tdk['tdk'.$rstdk->fields['hari']] = $rstdk->fields['cnt'];
              $real_tdk['harga'] += $rstdk->fields['real_amount'];
              $rstdk->moveNext();
            }
            $tot += $real_tdk['harga'];

            $rowtitle = $rs->fields['cpctitle'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_tdk['tdk'.$a] > 0)
                {
                  for ($aaa=0; $aaa < $real_tdk['tdk'.$a]; $aaa++)
                    $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">". $this->format_money($base,$real_tdk['harga'])  ."</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'ft:+/-')
          {
            $rowtitle = $rs->fields['reff_id'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $val = '';
              foreach ($stdval as $k=>$v)
              {
                if ($v == $a) 
                {
                  $val = '+';
                  break;
                }
                else
                {
                  $val = '-';
                }
              }
              $tbl.= "<td>$val </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'ft:boolean')
          {
            $rowtitle = $rs->fields['reff_id'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();

            $fills = json_decode($rs->fields['cppvalue'], true);
            if (!is_array($fills)) $fills = array();

            for ($a=1; $a<= $colnum; $a++)
            {

              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }


              if ($fills["$a"] == 't')
              {
                $st = 'checked';
                $fi = '&#10004';
              }
              else
              {
                $st = '';
                $fi = '';
              }

              $tbl.= "<td title=\"Click to edit\" $val onclick=\"set_checkbox({$rs->fields['cppid']},$a,'$st');\"> $fi </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] != 'none')
          {
            $tbl .= "<tr><td>{$this->spasi} {$rs->fields['cpctitle']}</td>";
            for ($a=1; $a<= $colnum; $a++)
            {
              $stdval = explode(",",$rs->fields['std_value']);
              if (!is_array($stdval)) $stdval = array();
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl .= "<td  $val> </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td class=\"harga\">" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";

          }
          //&#10004;
          $rs->moveNext();
        }
        //========================+DONE========================================
        //check kl ada header di akhir
        $rs->moveFirst();
        if (($real_obat == 1) || ($real_obat == 2))
        {
          if ($real_obat == 2) //ga ada header ini di template nya
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>Obat obatan</b></td></tr>\n";
          }

              $real_obat = 0;
              //obat
              $sql = "select (DATE(a.tanggal)-DATE('$reg_date'))+1 AS hari, 
            c.nama_brg ,c.kode_brg ,SUM(f.real_amount) AS real_amount, COUNT(b.kode_trans_d) AS cnt
            from transaksi a JOIN transaksi_d b ON (a.kode_trans=b.kode_trans)
            LEFT JOIN bill_patient_row f ON (f.bphid=16 AND f.bill_id=b.kode_trans_d AND a.noreg=f.regpid), mst_barang c 
            where  b.kode_brg=c.kode_brg AND a.noreg=$regpid
            AND c.kel_brg<>'ALAT KESEHATAN' AND c.is_logistik='f' 
            AND b.kode_brg NOT IN (SELECT DISTINCT reff_id FROM cp_detail aa WHERE aa.cpcid=9 AND aa.cpmid={$rs->fields['cpmid']})
            GROUP BY DATE(a.tanggal),c.nama_brg,c.kode_brg
            ORDER BY DATE(a.tanggal),c.nama_brg";

              $rs0 = $base->dbquery($sql);
              $arr_obt = array();
              while (!$rs0->EOF)
              {
                $arr_obt[$rs0->fields['kode_brg']]['nama'] = $rs0->fields['nama_brg'];
                $arr_obt[$rs0->fields['kode_brg']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                $arr_obt[$rs0->fields['kode_brg']]['harga'] += $rs0->fields['real_amount'];

                $rs0->moveNext();
              }

              foreach ($arr_obt as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                //if ($rs0->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if ($vvv['hari'.$a] > 0) //real nya ada
                    {
                      for ($aa=0; $aa<intval($vvv['hari'.$a]); $aa++)
                      {
                        $valr .= '<font style="color:blue">&#10004</font>';
                      }

                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">" . $this->format_money($base, $vvv['harga']) . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }
        }

        if (($real_tindakan == 1) || ($real_tindakan == 2))
        {
          if ($real_tindakan == 2)
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>Tindakan Medis</b></td></tr>\n";
          }
          $real_tindakan = 0;
          $this->_isi_tindakan($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
        }

        if (($has_lab == 1) || ($has_lab == 2))
        {
          if ($has_lab == 2)
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>Laboratorium</b></td></tr>\n";
          }
          $has_lab = 0;
          $this->_isi_lab_varian($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
        }

        if (($has_rad == 1) || ($has_rad == 2))
        {
          //echo "GA ADA LAB??";
          if ($has_rad == 2)
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>Radiologi</b></td></tr>\n";
          }
          $has_rad = 0;
          $this->_isi_rad_varian($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
        }

        if (($has_visite == 2))
        {
          //echo "GA ADA LAB??";
          if ($has_visite == 2)
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>Visite Dokter</b></td></tr>\n";
          }
          $has_visite = 0;
          $this->_isi_visite_varian($base, $tbl, $rs, $reg_date, $regpid, $tot, $colnum);
        }



        $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b> &nbsp; </b></td></tr>\n";
        $tots = $this->format_money($base, $tot);
        $tbl .= "<tr class=\"harga\"><td colspan='" . ($colnum+2) . "' align='right'>Jumlah Biaya </td><td style=\"text-align:right\">{$tots}</td></tr>\n";

        $tbl .= "\n</table>";
        $data['table'] = $tbl;

        $sql = "SELECT kode,nama,diagnosa_name FROM patient_icd a, icd10 b LEFT JOIN icd_diagnosa c ON (c.icddid=b.icddid) WHERE a.icdid=b.icdid AND a.regpid=$regpid AND is_utama='t' ORDER BY paid";
        $rs = $base->dbquery($sql);
        $data['icd10_kode'] = $rs->fields['kode']; 
        $data['icd10_nama'] = $rs->fields['diagnosa_name'] == '' ? $rs->fields['nama'] : $rs->fields['diagnosa_name'];
        $sql = "SELECT kode,nama,diagnosa_name FROM patient_icd a, icd10 b LEFT JOIN icd_diagnosa c ON (c.icddid=b.icddid) WHERE a.icdid=b.icdid AND a.regpid=$regpid AND is_utama='f' ORDER BY paid";
        $rs = $base->dbquery($sql);
        $penyerta_nama = '';
        $penyerta_kode = '';
        while (!$rs->EOF)
        {
          $penyerta_nama .= ($rs->fields['diagnosa_name'] == '' ? $rs->fields['nama'] : $rs->fields['diagnosa_name']) . "<br>\n";
          $penyerta_kode .= $rs->fields['kode'] . "<br>\n";
          $rs->moveNext();
        }
        $data['penyerta_nama'] = $penyerta_nama;
        $data['penyerta_kode'] = $penyerta_kode;


        $tplc->Assign($data);


        //detail reg
        $sql = "SELECT (CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END) as name_real,
                      (CASE WHEN a.pid=0 THEN a.sex_bebas ELSE b.sex END) as sex,
                      (CASE WHEN a.pid=0 THEN (CASE WHEN a.sex_bebas='f' THEN 'Female' ELSE 'Male' END) ELSE (CASE WHEN b.sex='f' THEN 'Female' ELSE 'Male' END) END) as gender, AGE(DATE(a.reg_date), DATE(b.date_birth)) as age, 
                      (CASE WHEN a.is_inpatient='f' THEN 'OP' ELSE 'IP' END) as code_inpatient, 
                      a.no_reg, a.reg_date, c.name_formal, (COALESCE(d.class_name,'') || ' - ' || COALESCE(d.room_prefix,'')) as class_name,
                      e.name_real as doctor, 
                      f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(a.pid) AS norm,
                      a.pid, a.regpid,DATE(a.discharge_date) AS discharge_date,to_char(age(a.discharge_date,a.reg_date),'FMDDD') AS los_real
                FROM regpatient a
                    INNER JOIN person b ON b.pid=a.pid
                    INNER JOIN department c ON c.did=a.current_dept_nr
                    LEFT JOIN vhotel_allbed d ON d.hbid=a.current_bed_nr
                    INNER JOIN person e ON e.pid=a.doctor_id
                    LEFT JOIN general f ON f.regpid=a.regpid
                WHERE a.regpid=?";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        //$base->db->debug = true;
        $rs = $base->db->Execute($sql,array($regpid));

        $tplc->assign(array(
          'norm' => $rs->fields['norm'],
          'name_real' => $rs->fields['name_real'],
          'gender' => $rs->fields['gender'],
          'age' => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs->fields['age'])))),
          'no_reg' => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
          'reg_date' => date('d F, Y', strtotime($rs->fields['reg_date'])),
          'name_formal' => $rs->fields['name_formal'] . ($rs->fields['code_inpatient']=='IP' ? ', ' . $rs->fields['class_name'] : ''),
          'doctor' => $rs->fields['doctor'],
          'weight' => $rs->fields['weight'] ? $rs->fields['weight'] : '-',
          'height' => $rs->fields['height'] ? $rs->fields['height'] : '-',
          'bmi' => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
          'blood_group' => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
          'tgl_pulang' => date('d F, Y', strtotime($rs->fields['discharge_date'])),
          'los_real' => (intval($rs->fields['los_real'])+1),
        ));


        $cp_content = $tplc->parsedpage();
        $cp_option = "<form id=\"frmc\" name=\"frmc\" action=\"\" method=\"GET\">
          Select Clinical Pathway : ";
        $sql = "SELECT cpname,cpmid FROM cp_master WHERE is_inpatient='$is_inpatient' AND is_valid='t' ORDER BY cpname";
        $rsm = $base->dbquery($sql);
        $cp_option .= $rsm->getMenu2('cpmid', null, true,0,false,'');
        $rnd = rand(100,10000);
        $cp_option .="<input type='button' value='Update' onCLick='if (confirm(\"Update Clinical Pathway ?\")) {frmc.action=\"index5.php#m/patient/clinical_pathway/?regnum={$regnum}&rnd={$rnd}&cpmid=\"+frmc.cpmid.value;location.replace(frmc.action);} else {alert(\"Cancelled.\");return false;}'></form>";

      }

      $tpl->Assign(array(
        'CP_CONTENT' => $cp_content,
        'CP_OPTION' => $cp_option,
      ));


	   	$tpl->echoParsedPage();


    }/*}}}*/

  function _isi_lab_varian (&$base, &$tbl, $rs, $reg_date, $regpid, &$tot, $colnum)/*{{{*/
  {
              //lab
              $sql = "select (DATE(a.order_date)-DATE('$reg_date'))+1 AS hari, c.lpname,c.lpid , SUM(bpr.real_amount) AS real_amount, COUNT(b.lodid) AS cnt
              from laboratory_order_chem a JOIN laboratory_order_chem_detail b ON (a.locid=b.locid) LEFT JOIN bill_patient_row bpr ON (bpr.regpid=a.regpid AND bpr.bphid=4 AND bpr.bill_id=b.lodid), laboratory_param c 
              where a.locid=b.locid AND b.lpid=c.lpid AND a.regpid=$regpid
              AND b.id_parent=1
              /**
              AND b.lpid NOT IN 
              (SELECT e.lpid FROM laboratory_order_chem g, laboratory_order_chem_detail f, laboratory_param_detail e 
                WHERE f.lpid=e.lpid AND g.locid=f.locid AND g.regpid=$regpid)
              **/
              AND b.lpid NOT IN (SELECT DISTINCT COALESCE(reff_id,'0')::INTEGER FROM cp_detail aa WHERE aa.cpcid=5 AND aa.cpmid={$rs->fields['cpmid']})               
              GROUP BY ((DATE(a.order_date)-DATE('$reg_date'))+1) , c.lpname,c.lpid
              ORDER BY ((DATE(a.order_date)-DATE('$reg_date'))+1)";
              //echo "<pre>$sql</pre>";
              $rs0 = $base->dbquery($sql);
              $arr_lab = array();
              while (!$rs0->EOF)
              {
                if ($rs0->fields['hari'] < 1)
                  $rs0->fields['hari'] = 1;
                $arr_lab[$rs0->fields['lpid']]['nama'] = $rs0->fields['lpname'];
                $arr_lab[$rs0->fields['lpid']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                $arr_lab[$rs0->fields['lpid']]['harga'] += $rs0->fields['real_amount'];
                $tot += $rs0->fields['real_amount'];
                //echo "{$rs0->fields['lpname']}:{$rs0->fields['hari']}:{$rs0->fields['real_amount']}:({$rs0->fields['cnt']})<br>\n";
                $rs0->moveNext();
              }

              foreach ($arr_lab as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                //if ($rs0->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if (intval($vvv['hari'.$a]) > 0) //real nya ada
                    {
                      $valr = '';
                      for ($aa=0; $aa<intval($vvv['hari'.$a]); $aa++)
                      {
                        $valr .= '<font style="color:blue">&#10004</font>';
                      }
                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">" . $this->format_money($base, $vvv['harga']) . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }
  }/*}}}*/

  function _isi_rad_varian (&$base, &$tbl, $rs, $reg_date, $regpid, &$tot, $colnum)/*{{{*/
  {
    //$base->db->debug = true;
              //rad
              $sql = "select (DATE(a.tgl_order)-DATE('$reg_date'))+1 as hari, b.rsid,b.jenis_periksa , SUM(c.real_amount) AS real_amount, COUNT(a.rsid) AS cnt
                from radiologi_order a
                LEFT JOIN bill_patient_row c ON (a.regpid=c.regpid AND c.bphid=5 AND a.roid=c.bill_id)
                , radiologi_setup b
              WHERE a.rsid=b.rsid AND a.regpid=$regpid AND 
              b.rsid NOT IN (SELECT COALESCE(reff_id,'0')::integer FROM cp_detail aa WHERE aa.cpcid=14 AND aa.cpmid={$rs->fields['cpmid']})
              GROUP BY ((DATE(a.tgl_order)-DATE('$reg_date'))+1) , b.rsid,b.jenis_periksa
              ";
              $rs0 = $base->dbquery($sql);
              $arr_rad = array();
              while (!$rs0->EOF)
              {
                $arr_rad[$rs0->fields['rsid']]['nama'] = $rs0->fields['jenis_periksa'];
                //$arr_rad[$rs0->fields['rsid']]['hari'.$rs0->fields['hari']] = $rs0->fields['hari'];
                $arr_rad[$rs0->fields['rsid']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                $arr_rad[$rs0->fields['rsid']]['harga'] += $rs0->fields['real_amount'];
                $tot += $rs0->fields['real_amount'];

                $rs0->moveNext();
              }

              foreach ($arr_rad as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                //if ($rs->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if (intval($vvv['hari'.$a]) > 0) //real nya ada
                    {
                      $valr = '';
                      for ($aa=0; $aa<intval($vvv['hari'.$a]); $aa++)
                      {
                        $valr .= '<font style="color:blue">&#10004</font>';
                      }
                    }
                    /**
                    if ($vvv['hari'.$a] == $a) //real nya ada
                    {
                      $valr = '<font style="color:blue">&#10004</font>';
                    }
                    */

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">" .$this->format_money($base,$vvv['harga']). "</td>";
                $tbl .= "</tr>\n";
              }
  }/*}}}*/

  function _isi_tindakan (&$base, &$tbl, $rs, $reg_date, $regpid, &$tot, $colnum)/*{{{*/
  {
                $real_tindakan = 0;
                //tdk
                $sql = "select (DATE(a.tgl_tindakan)-DATE('$reg_date'))+1 AS hari, c.tdkname, c.ptiid
                , SUM(bpr.real_amount) AS real_amount, COUNT(a.ptid) AS cnt
                from patient_tindakan a JOIN poly_tdk_list c ON (a.ptiid=c.ptiid)
                LEFT JOIN bill_patient_row bpr ON (a.regpid=bpr.regpid AND bpr.bphid=3 AND bpr.bill_id=a.ptid)
                where a.regpid=$regpid
                AND c.ptiid NOT IN (SELECT DISTINCT reff_id::integer 
                    FROM cp_detail aa WHERE aa.cpcid=7 AND aa.cpmid={$rs->fields['cpmid']})               
                GROUP BY DATE(a.tgl_tindakan),c.tdkname,c.ptiid
                ORDER BY DATE(a.tgl_tindakan),c.tdkname";
                $rs0 = $base->dbquery($sql);
                $arr_tdk = array();
                while (!$rs0->EOF)
                {
                  $arr_tdk[$rs0->fields['ptiid']]['nama'] = $rs0->fields['tdkname'];
                  $arr_tdk[$rs0->fields['ptiid']]['hari'.$rs0->fields['hari']] = $rs0->fields['cnt'];
                  $arr_tdk[$rs0->fields['ptiid']]['harga'] += $rs0->fields['real_amount'];                  
                  $tot += $rs0->fields['real_amount'];

                  $rs0->moveNext();
                }

                foreach ($arr_tdk as $kode=>$vvv)
                {
                  $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} {$vvv['nama']}</font></td>";
                  //if ($rs0->fields['hari'] <= $colnum)
                  //{
                    for ($a=1; $a<= $colnum; $a++)
                    {
                      $valr = '';
                      if ($vvv['hari'.$a] > 0) //real nya ada
                      {
                        for ($aaa=0; $aaa < intval($vvv['hari'.$a]); $aaa++)
                          $valr = '<font style="color:blue">&#10004</font>';
                      }

                      $tbl.= "<td>$valr </td>";
                    }

                  //}
                  $tbl .= "<td>varian</td><td class=\"harga\">". $this->format_money($base, $vvv['harga']) . "</td>";
                  $tbl .= "</tr>\n";
                  $rs0->moveNext();
                }

  }/*}}}*/

  function _isi_visite_varian (&$base, &$tbl, $rs, $reg_date, $regpid, &$tot, $colnum)/*{{{*/
  {
            $sql = "select (DATE(a.tgl_kunjungan)-DATE('$reg_date'))+1 as hari  
              ,SUM(bpr.real_amount) AS real_amount, COUNT(a.kdid) AS cnt
              from kunjungan_dokter a LEFT JOIN bill_patient_row bpr ON (a.regpid=bpr.regpid AND bpr.bphid=8 AND bpr.bill_id=a.kdid)
              WHERE a.regpid=$regpid GROUP BY DATE(a.tgl_kunjungan)";
            $rstdk = $base->dbquery($sql);
            $real_tdk = array();
            while (!$rstdk->EOF)
            {
              $real_tdk['tdk'.$rstdk->fields['hari']] = $rstdk->fields['cnt'];
              $real_tdk['harga'] += $rstdk->fields['real_amount'];
              $rstdk->moveNext();
            }
            $tot += $real_tdk['harga'];

            $rowtitle = 'Visite Dokter';
            $tbl .= "<tr><td><font style=\"color:blue\">{$this->spasi} $rowtitle</font></td>";
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
                if ($real_tdk['tdk'.$a] > 0)
                {
                  for ($aaa=0; $aaa < $real_tdk['tdk'.$a]; $aaa++)
                    $valr = '<font style="color:blue">&#10004</font>';
                }

              $tbl.= "<td>$valr </td>";
            }
            $tbl .= "<td>varian</td>";
            $tbl .= "<td class=\"harga\">". $this->format_money($base,$real_tdk['harga'])  ."</td>";
            $tbl .= "</tr>\n";

  }/*}}}*/

  function sub_list_cp ($base)/*{{{*/
  {
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $tpl = $base->_get_tpl('modules/patient/clinical_pathway/list_cp.html');
      $jwt = create_token(null,300);

      $tpl->defineDynamicBlock(array('row'));
      $sql = "SELECT a.*,b.name_real,to_char(a.modify_time, 'DD-MM-YYYY HH24:MI:SS') AS modify_time0 FROM cp_master a LEFT JOIN person b ON (a.modify_id=b.pid) ORDER BY cpname";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        if ($rs->fields['is_inpatient'] == 't')
          $tipe = 'Inpatient';
        else
          $tipe = 'Outpatient';

        if ($rs->fields['is_valid']=='t') 
        {
          $status = 'Enabled';
        }
        else
        {
          $status = 'Disabled';
        }
        $tpl->assignDynamic('row',array(
          'ID' => $rs->fields['cpmid'],
          'TIPE' => $tipe,
          'STATUS' => $status,
          'NAMA'=> $rs->fields['cpname'],
          'LAST' => $rs->fields['name_real'] . ' , '. $rs->fields['modify_time0'],
          'CMD' => "<a href=\"#m/patient/clinical_pathway/?cmd=edit_cp&cpmid={$rs->fields['cpmid']}\" title=\"Edit\"><i class=\"fa fa-edit\"></i></a> &nbsp; <a title=\"Create New Copy\" onCLick=\"if (confirm('Create New (Copy) ?')) location.href='#m/patient/clinical_pathway/?cmd=edit_cp&cpmid={$rs->fields['cpmid']}&copy=yes';\"><i class=\"fa fa-copy\"></i></a> &nbsp; <a onClick=\"location.href='#m/patient/clinical_pathway/?cmd=preview_cp&cpmid={$rs->fields['cpmid']}';\" title=\"Preview\"><i class=\"fa fa-eye\"></i></a> &nbsp; <a onClick=\"if (confirm('Change Status?')) {location.href='#m/patient/clinical_pathway/?cmd=change_status_cp&cpmid={$rs->fields['cpmid']}';}\" title=\"Enable/Disable\"><i class=\"fa fa-unlock-alt\"></i></a>",
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }


			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
				'url' 		=> $kcfg['url'] . 'index5.php#templates/v5/modules',
        'JWT'     => $jwt,
			));


	   	$tpl->echoParsedPage();
  }/*}}}*/


  function sub_edit_cp ($base)/*{{{*/
  {
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $tpl = $base->_get_tpl('modules/patient/clinical_pathway/edit_cp.html');
      $cpmid = intval($this->get_var('cpmid'));
      if ($this->get_var('copy') == 'yes')
      {
        $base->db->beginTrans();
        //create new copy
        $sql = "INSERT INTO cp_master (cpname, is_inpatient, los, los_type, icdid, modify_id, modify_time ) SELECT cpname||' (copy)', is_inpatient, los, los_type, icdid,".$this->S['userdata']->pid.",NOW() FROM cp_master WHERE cpmid=$cpmid";
        $ok = $base->dbquery($sql);
        if ($ok)
        {
          $new_cpmid = $base->dbGetOne("SELECT currval('cp_master_cpmid_seq')");
          $sql = "INSERT INTO cp_detail (cpmid,cpcid,sort_order,reff_id, std_value, price,description ) SELECT $new_cpmid,cpcid,sort_order,reff_id, std_value, price,description FROM cp_detail WHERE cpmid=$cpmid";
          $ok = $base->dbquery($sql);          
        }
        if ($ok)
        {
          $base->db->commitTrans();
          $cpmid = $new_cpmid;
          echo "<script>location.replace(\"index5.php#m/patient/clinical_pathway/?cmd=edit_cp&cpmid=$cpmid\");</script>";
          exit;
        }
        else
        {
          $base->db->rollbackTrans();
          die('Error Copy from DB');
        }

      }
      //bila sudah di assign ke pasien, tdk bisa edit
      $sql = "SELECT count(*) FROM cp_patient a, cp_detail b WHERE a.cpdid=b.cpdid AND b.cpmid=$cpmid";
      $sudah = intval($base->dbGetOne($sql));
      if ($sudah > 0)
      {
        $tpl->Assign('ALERT','alert("You can not edit this Clinical Pathways because its already assigned!"); var _NOSAVE="yes";');
        $tpl->defineDynamicBlock(array('save'));
        $tpl->Assign('save','');
      }
      else
      {
        $tpl->Assign('ALERT','');
      }

      $jwt = create_token(null,300);

      $sql = "SELECT 'Rawat Inap' AS tipe, true AS is_inpatient UNION ALL SELECT 'Rawat Jalan', false";
      $rst = $base->dbquery($sql);

      $sql = "SELECT 'Days' AS tipe, 'days' AS los_type UNION ALL SELECT '30 minutes', '30m'";
      $rsl = $base->dbquery($sql);

      $tpl->defineDynamicBlock(array('row'));
      $sql = "SELECT a.*,b.*,c.*,d.kode,d.nama FROM cp_master a 
        LEFT JOIN icd10 d ON (a.icdid=d.icdid)
        LEFT JOIN cp_detail b ON (a.cpmid=b.cpmid) 
        LEFT JOIN cp_content c ON (b.cpcid=c.cpcid)
        WHERE a.cpmid=$cpmid
        ORDER by sort_order";
      $rs = $base->dbquery($sql);
      $tpl->Assign(array(
          'ID' => $rs->fields['cpmid'],
          'CPMID'=> $rs->fields['cpmid'],
          'NAMA'=> $rs->fields['cpname'],
          'LAST' => $rs->fields['modify_time'],
          'IPOP' => $rst->getMenu2('is_inpatient', $rs->fields['is_inpatient'],false,false),
          'ICD10' => $rs->fields['kode'] . ' ' . $rs->fields['nama'],
          'ICDID' => $rs->fields['icdid'],
          'LOS' => $rs->fields['los'],
          'LOSTYPE' => $rsl->getMenu2('los_type',$rs->fields['los_type'],false,false),
      ));


      while (!$rs->EOF)
      {
        $reff_id = '';
        $style = '';
        $content = $rs->fields['cpctitle'];
        if ($rs->fields['cpctype'] == 'header')
        {
          $style = 'font-weight:bold';
        }
        elseif (($rs->fields['cpctype'] == 'ft:boolean') || ($rs->fields['cpctype']=='freeheader') || ($rs->fields['cpctype']=='ft:+/-') )
        {
          $content = $rs->fields['reff_id'];
          if ($rs->fields['cpctype']=='freeheader') $content = '<b>'.$content.'</b>';
        }
        elseif ($rs->fields['cpctype'] == 'lab')
        {
          $content = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid=" . intval($rs->fields['reff_id']));
          $reff_id = $rs->fields['reff_id'];
        }
        elseif ($rs->fields['cpctype'] == 'rad')
        {
          $content = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=" . intval($rs->fields['reff_id']));
          $reff_id = $rs->fields['reff_id'];
        }
        elseif ($rs->fields['cpctype'] == 'obat')
        {
          $content = $base->dbgetone("select nama_brg from mst_barang where kode_brg='" . $rs->fields['reff_id'] ."'");
          $reff_id = $rs->fields['reff_id'];
        }
        elseif ($rs->fields['cpctype'] == 'tindakan')
        {
          $content = $base->dbgetone("select tdkname from poly_tdk_list where ptiid='" . $rs->fields['reff_id'] ."'");
          $reff_id = $rs->fields['reff_id'];
        }

        $tpl->assignDynamic('row',array(
          //'CMD' => "<a href=\"#m/patient/clinical_pathway/?cmd=edit_cp&cpmid={$rs->fields['cpmid']}\"><i class=\"fa fa-eye\"></i></a>",
          'content' => $content,
          'sort' => $rs->fields['sort_order'], 
          'range' => $rs->fields['std_value'],
          'price' => $rs->fields['price'],
          'type' => $rs->fields['cpctype'],
          'cpdid' => $rs->fields['cpdid'],
          'cpcid' => $rs->fields['cpcid'],
          'style' => $style,
          'reff_id' => $reff_id,
          'description' => $rs->fields['description'],
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      //$sql = "select distinct ON (cpctype,notes) * from cp_content WHERE NOT (cpctype ='header' AND notes is null) ORDER BY cpctype";
      $sql = "select * from cp_content ORDER BY cpctype,cpcid";
      $rs = $base->dbquery($sql);
      $jsobj = "'0':''";
      while (!$rs->EOF)
      {
        if ($rs->fields['notes'] != '' && $rs->fields['cpctype'] == 'header')
        {
          $rs->fields['cpctype'] .= " ({$rs->fields['notes']})";
        }
        //if ($rs->fields['cpctype']=='header') $rs->fields['cpctitle'] = '<b>' . $rs->fields['cpctitle'] . '</b>';
        $jsobj .= " ,'{$rs->fields['cpcid']}':'{$rs->fields['cpctitle']} , {$rs->fields['cpctype']}'";
        $rs->moveNext();
      }



			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
				'url' 		=> $kcfg['url'] . 'index5.php#templates/v5/modules',
        'JWT'     => $jwt,
        'CPCTYPES' => $jsobj,
			));


	   	$tpl->echoParsedPage();
  }/*}}}*/
 
  function sub_update_cp ($base)/*{{{*/
  {
    //echo "<pre>";
    //print_r($this->P);
    //echo "</pre>";
    //$base->db->debug = true;
    //validate_token();
    $updated = $this->get_var('updated', array());
    $sort = $this->get_var('sort', array());
    $reff_id = $this->get_var('reff_id', array());
    $price = $this->get_var('price', array());
    $range = $this->get_var('range', array());
    $description = $this->get_var('description', array());
    $cpmid = intval($this->get_var('cpmid'));
    $sql = "SELECT * FROM cp_master WHERE cpmid=$cpmid";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      die('No ID found');
    }
    $arr = array(
      'cpname' => $this->get_var('cpmname'),
      'icdid' => $this->get_var('icdid'),
      'los' => $this->get_var('los'),
      'los_type' => $this->get_var('los_type'),
      'is_inpatient' => $this->get_var('is_inpatient'),
      'modify_id' => $this->S['userdata']->pid,
      'modify_time' => date('Y-m-d H:i:s'),
    );
    $base->db->beginTrans();
    $ok = $base->dbquery($base->db->getUpdateSQL($rs,$arr));
    if (!$ok)
    {
      $base->db->rollbackTrans();
      die('error db');
    }

    //update
    foreach ($updated as $k=>$v)
    {
      if ($v == 'yes')
      {
        $cpdid = intval($k);
        $sql = "SELECT * FROM cp_detail WHERE cpdid=$cpdid";
        $rs = $base->dbquery($sql);
        if ($rs->EOF) continue;
        $arr = null;
        $arr = array(
          'sort_order' => $sort[$cpdid],
          'reff_id' => $reff_id[$cpdid],
          'std_value' => $range[$cpdid],
          'price' => $price[$cpdid],
          'description' => $description[$cpdid],
        );
        $ok = $base->dbquery($base->db->getUpdateSQL($rs,$arr));
        if (!$ok)
        {
          $base->db->rollbackTrans();
          die('error db');
        }
      }
    }

    //new
    $sort = $this->get_var('nsort', array());
    $reff_id = $this->get_var('nreff_id', array());
    $nid = $this->get_var('nid', array());
    $price = $this->get_var('nprice', array());
    $cpctype = $this->get_var('ntype', array());
    $range = $this->get_var('nrange', array());
    $description = $this->get_var('ndesc', array());

    $sql = "SELECT * FROM cp_detail WHERE 1=2";
    $rs = $base->dbquery($sql);
    foreach ($sort as $k=>$v)
    {
        $cpdid = intval($k);
        if ($nid[$cpdid] != '') $reff_id[$cpdid] = $nid[$cpdid];
        $arr = null;
        $arr = array(
          'cpmid' => $cpmid,
          'cpcid' => $cpctype[$cpdid],
          'sort_order' => $sort[$cpdid],
          'reff_id' => $reff_id[$cpdid],
          'std_value' => $range[$cpdid],
          'price' => $price[$cpdid],
          'description' => $description[$cpdid],
        );
        if ($ok)
          $ok = $base->dbquery($base->db->getInsertSQL($rs,$arr));
        if (!$ok)
        {
          $base->db->rollbackTrans();
          die('error db');
        }
    }

    //del
    $del = $this->get_var('del',array());
    foreach ($del as $k=>$v)
    {
      if ($v == 'yes')
      {
        $sql = "DELETE FROM cp_detail WHERE cpdid=".intval($k);
        if ($ok)
          $ok = $base->dbquery($sql);
      }
    }


    if ($base->db->debug == true)
    {
      $base->db->rollbackTrans();
      die('ok');
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Updated.');location.replace('".$base->kcfg['url'] . "index5.php#m/patient/clinical_pathway/?cmd=edit_cp&cpmid=$cpmid')</script>";
      exit;
    }
    
    
  }/*}}}*/

  function sub_change_status_cp (&$base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $cpmid = intval($this->get_var('cpmid'));
    $base->dbquery("UPDATE cp_master SET is_valid = (NOT is_valid) WHERE cpmid=$cpmid");
    die("<Script>alert('done.');location.href='index5.php#m/patient/clinical_pathway/?cmd=list_cp';</script>");
  }/*}}}*/


  function sub_preview_cp (&$base)/*{{{*/
  {
      //$base->db->debug = true;
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $reg_date = '';
      $real_los = 1;
      $cpmid = intval($this->get_var('cpmid'));

      $tpl = $base->_get_tpl('modules/patient/clinical_pathway/preview_cp.html');
      $jwt = create_token(null,600);

			$tpl->assign(array(
				'RELPATH' => $relpath,
				'url' 		=> $base->kcfg['url'] . 'index5.php#templates/'.$_SESSION['template'].'/modules',
        'JWT'     => $jwt,
        'cpmid'   => $cpmid,
			));


      $sql = "SELECT b.*,c.*,d.*,e.kode AS icd10_master_kode, e.nama AS icd10_master_nama, f.diagnosa_name
        FROM cp_detail b, cp_content c, cp_master d LEFT JOIN icd10 e ON (d.icdid=e.icdid) LEFT JOIN icd_diagnosa f ON (e.icddid=f.icddid)
        WHERE b.cpcid=c.cpcid
        AND b.cpmid=d.cpmid AND d.cpmid=$cpmid
        ORDER BY b.sort_order";
      $rs = $base->dbquery($sql);

      if ($rs->EOF)
      {
        die('CP not found.');
      }
      else
      {
        $tplc = $base->_get_tpl('modules/patient/clinical_pathway/cp_template.html');

        $data = array();
        $data['los'] = $rs->fields['los'] . ' ' . $base->getLang($rs->fields['los_type']);
        $data['cpname'] = $rs->fields['cpname'];
        $data['icd10_master_nama'] = $rs->fields['diagnosa_name'] == '' ?  $rs->fields['icd10_master_nama'] : $rs->fields['diagnosa_name'];
        $data['icd10_master_kode'] = $rs->fields['icd10_master_kode'];

        $colnum =  $rs->fields['los'];
        if ($real_los > $colnum)
        {
          $colnum = $real_los;
        }
        $tipe = 'hari';
        $tbl = '<table border="1" width="100%"><tr><td>Aktivitas Pelayanan</td>';
        for ($a=1; $a <= $colnum; $a++)        
        {
          $tbl .= "<td> $tipe $a</td>";
        }
        $tbl .= "<td width=\"20%\">Keterangan</td>";
        $tbl .= "<td>Harga (Rp)</td>";
        $tbl .= "</tr>\n";

        $real_penunjang = 0;
        $real_obat = 0;
        $real_tindakan = 0;
        $wajib = 'green';
        $boleh = 'yellow';
        $tot = 0;
        while (!$rs->EOF)
        {
          $tot += floatval($rs->fields['cppprice']);
          //kasih format
          $rs->fields['cppprice'] = "<p style=\"text-align:right\">".$this->format_money($base, $rs->fields['cppprice']) . "</p>";

          if ($rs->fields['cpctype'] == 'freeheader')
          {
            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>{$rs->fields['reff_id']}</b></td></tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'header')
          {
            //bila meninggalkan header penunjang, maka print our real lab/rad order sebelum masuk ke header baru
            if (($rs->fields['notes'] != 'lab') && ($rs->fields['notes'] != 'rad'))
            {
            if ($real_penunjang == 1)
            {
              $real_penunjang = 0;
              //lab
              $sql = "SELECT false where 1=2";

              $rs0 = $base->dbquery($sql);
              $arr_lab = array();
              while (!$rs0->EOF)
              {
                if ($rs0->fields['hari'] < 1)
                  $rs0->fields['hari'] = 1;
                $arr_lab[$rs0->fields['lpid']]['nama'] = $rs0->fields['lpname'];
                $arr_lab[$rs0->fields['lpid']]['hari'.$rs0->fields['hari']] = $rs0->fields['hari'];

                $rs0->moveNext();
              }

              foreach ($arr_lab as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$vvv['nama']}</font></td>";
                //if ($rs0->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if ($vvv['hari'.$a] == $a) //real nya ada
                    {
                      $valr = '<font style="color:blue">&#10004</font>';
                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">?" . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }
              //rad
            $sql = "SELECT false WHERE 1=2";
              $rs0 = $base->dbquery($sql);
              $arr_rad = array();
              while (!$rs0->EOF)
              {
                $arr_rad[$rs0->fields['rsid']]['nama'] = $rs0->fields['jenis_periksa'];
                $arr_rad[$rs0->fields['rsid']]['hari'.$rs0->fields['hari']] = $rs0->fields['hari'];

                $rs0->moveNext();
              }

              foreach ($arr_rad as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$vvv['nama']}</font></td>";
                //if ($rs->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if ($vvv['hari'.$a] == $a) //real nya ada
                    {
                      $valr = '<font style="color:blue">&#10004</font>';
                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">?" . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }

            }
            //bila meninggalkan header obat, maka print obat yg digunakan sebelum masuk ke header baru
            elseif ($real_obat == 1)
            {
              $real_obat = 0;
              //obat
              $sql = "SELECT false where 1=2";
              $rs0 = $base->dbquery($sql);
              $arr_obt = array();
              while (!$rs0->EOF)
              {
                $arr_obt[$rs0->fields['kode_brg']]['nama'] = $rs0->fields['nama_brg'];
                $arr_obt[$rs0->fields['kode_brg']]['hari'.$rs0->fields['hari']] = $rs0->fields['hari'];

                $rs0->moveNext();
              }

              foreach ($arr_obt as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$vvv['nama']}</font></td>";
                //if ($rs0->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if ($vvv['hari'.$a] == $a) //real nya ada
                    {
                      $valr = '<font style="color:blue">&#10004</font>';
                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">?" . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }

            }
            elseif ($real_tindakan == 1)
            {
              $real_tindakan = 0;
              //tdk
              $sql = "SELECT false where 1=2";
              $rs0 = $base->dbquery($sql);
              $arr_tdk = array();
              while (!$rs0->EOF)
              {
                $arr_tdk[$rs0->fields['ptiid']]['nama'] = $rs0->fields['tdkname'];
                $arr_tdk[$rs0->fields['ptiid']]['hari'.$rs0->fields['hari']] = $rs0->fields['hari'];

                $rs0->moveNext();
              }

              foreach ($arr_tdk as $kode=>$vvv)
              {
                $tbl .= "<tr><td><font style=\"color:blue\">{$vvv['nama']}</font></td>";
                //if ($rs0->fields['hari'] <= $colnum)
                //{
                  for ($a=1; $a<= $colnum; $a++)
                  {
                    $valr = '';
                    if ($vvv['hari'.$a] == $a) //real nya ada
                    {
                      $valr = '<font style="color:blue">&#10004</font>';
                    }

                    $tbl.= "<td>$valr </td>";
                  }

                //}
                $tbl .= "<td>varian</td><td class=\"harga\">?" . "</td>";
                $tbl .= "</tr>\n";
                $rs0->moveNext();
              }

            }
            }

            $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b>{$rs->fields['cpctitle']}</b></td></tr>\n";
            if ($rs->fields['notes'] == 'penunjang')
            {
              $real_penunjang = 1;
            }
            elseif ($rs->fields['notes'] == 'obat')
            {
              $real_obat = 1;
            }
            elseif ($rs->fields['notes'] == 'tindakan')
            {
              $real_tindakan = 1;
            }


          }
          elseif ($rs->fields['cpctype'] == 'lab')
          {
            $rowtitle = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid=" . intval($rs->fields['reff_id']));
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $sql = "SELECT false where 1=2";
            $rslab = $base->dbquery($sql);
            $real_lab = array();
            while (!$rslab->EOF)
            {
              if ($rslab->fields['hari'] < 1)
                $rslab->fields['hari'] = 1;
              $real_lab['lab'.$rslab->fields['hari']] = 'ada';
              $rslab->moveNext();
            }

            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              if ($real_lab['lab'.$a] == 'ada') //real nya ada
              {
                $valr = '<font style="color:blue">&#10004</font>';
              }

              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'rad')
          {
            $rowtitle = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=" . intval($rs->fields['reff_id']));

            $sql = "SELECT false where 1=2";
            $rsrad = $base->dbquery($sql);
            $real_rad = array();
            while (!$rsrad->EOF)
            {
              $real_rad['rad'.$rsrad->fields['hari']] = 'ada';
              $rsrad->moveNext();
            }

            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_rad['rad'.$a] == 'ada')
                {
                  $valr = '<font style="color:blue">&#10004</font>';
                }
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'tindakan')
          {
            $sql = "SELECT false WHERE 1=2";
            $rstdk = $base->dbquery($sql);
            $real_tdk = array();
            while (!$rstdk->EOF)
            {
              $real_tdk['tdk'.$rstdk->fields['hari']] = 'ada';
              $rstdk->moveNext();
            }

            $rowtitle = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=" . intval($rs->fields['reff_id']));
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_tdk['tdk'.$a] == 'ada')
                {
                  $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'obat')
          {
            $sql = "SELECT false WHERE 1=2";
            $rsobt = $base->dbquery($sql);
            $real_obt = array();
            while (!$rsobt->EOF)
            {
              $real_obt['obt'.$rsobt->fields['hari']] = 'ada';
              $rsobt->moveNext();
            }

            $rowtitle = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='" . $rs->fields['reff_id'] ."'");
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_obt['obt'.$a] == 'ada')
                {
                  $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'visite')
          {
            $sql = "SELECT false WHERE 1=2";
            $rstdk = $base->dbquery($sql);
            $real_tdk = array();
            while (!$rstdk->EOF)
            {
              $real_tdk['tdk'.$rstdk->fields['hari']] = 'ada';
              $rstdk->moveNext();
            }

            $rowtitle = $rs->fields['cpctitle'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $valr = '';
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                if ($real_tdk['tdk'.$a] == 'ada')
                {
                  $valr = '<font style="color:blue">&#10004</font>';
                }

                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl.= "<td $val>$valr </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'ft:+/-')
          {
            $rowtitle = $rs->fields['reff_id'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $val = '';
              foreach ($stdval as $k=>$v)
              {
                if ($v == $a) 
                {
                  $val = '+';
                  break;
                }
                else
                {
                  $val = '-';
                }
              }
              $tbl.= "<td>$val </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] == 'ft:boolean')
          {
            $rowtitle = $rs->fields['reff_id'];
            $tbl .= "<tr><td>{$this->spasi} $rowtitle</td>";
            $stdval = explode(",",$rs->fields['std_value']);
            if (!is_array($stdval)) $stdval = array();
            for ($a=1; $a<= $colnum; $a++)
            {
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }

              $tbl.= "<td $val> </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";
          }
          elseif ($rs->fields['cpctype'] != 'none')
          {
            $tbl .= "<tr><td>{$this->spasi} {$rs->fields['cpctitle']}</td>";
            for ($a=1; $a<= $colnum; $a++)
            {
              $stdval = explode(",",$rs->fields['std_value']);
              if (!is_array($stdval)) $stdval = array();
              $val = '';
              foreach ($stdval as $k=>$vv)
              {
                $v = substr($vv,0,1);
                if ($v == $a) 
                {
                  if (strlen($vv) == 1)
                    $val = 'bgcolor="'.$wajib.'"';
                  else
                    $val = 'bgcolor="'.$boleh.'"';

                  break;
                }
              }
              $tbl .= "<td  $val> </td>";
            }
            $tbl .= "<td>" . $rs->fields['description'] . "</td>";
            $tbl .= "<td>" . $rs->fields['cppprice'] . "</td>";
            $tbl .= "</tr>\n";

          }
          //&#10004;
          $rs->moveNext();
        }
        $tbl .= "<tr><td colspan='" . ($colnum+3) . "' align='left'><b> &nbsp; </b></td></tr>\n";
        $tots = $this->format_money($base, $tot);
        $tbl .= "<tr><td colspan='" . ($colnum+2) . "' align='right'>Jumlah Biaya </td><td style=\"text-align:right\">{$tots}</td></tr>\n";

        $tbl .= "\n</table>";
        $data['table'] = $tbl;

            $sql = "SELECT false WHERE 1=2";
        $rs = $base->dbquery($sql);
        $data['icd10_kode'] = $rs->fields['kode']; 
        $data['icd10_nama'] = $rs->fields['diagnosa_name'] == '' ? $rs->fields['nama'] : $rs->fields['diagnosa_name'];
            $sql = "SELECT false WHERE 1=2";
        $rs = $base->dbquery($sql);
        $penyerta_nama = '';
        $penyerta_kode = '';
        while (!$rs->EOF)
        {
          $penyerta_nama .= ($rs->fields['diagnosa_name'] == '' ? $rs->fields['nama'] : $rs->fields['diagnosa_name']) . "<br>\n";
          $penyerta_kode .= $rs->fields['kode'] . "<br>\n";
          $rs->moveNext();
        }
        $data['penyerta_nama'] = $penyerta_nama;
        $data['penyerta_kode'] = $penyerta_kode;


        $tplc->Assign($data);


        //detail reg
            $sql = "SELECT false WHERE 1=2";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        //$base->db->debug = true;
        $rs = $base->db->Execute($sql,array($regpid));

        $tplc->assign(array(
          'norm' => $rs->fields['norm'],
          'name_real' => $rs->fields['name_real'],
          'gender' => $rs->fields['gender'],
          'age' => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs->fields['age'])))),
          'no_reg' => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
          'reg_date' => '',
          'name_formal' => $rs->fields['name_formal'] . ($rs->fields['code_inpatient']=='IP' ? ', ' . $rs->fields['class_name'] : ''),
          'doctor' => $rs->fields['doctor'],
          'weight' => $rs->fields['weight'] ? $rs->fields['weight'] : '-',
          'height' => $rs->fields['height'] ? $rs->fields['height'] : '-',
          'bmi' => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
          'blood_group' => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
          'tgl_pulang' => '',
          'los_real' => '',
        ));


        $cp_content = $tplc->parsedpage();
        $cp_option = "<form id=\"frmc\" name=\"frmc\" action=\"\" method=\"GET\">
          Select Clinical Pathway : ";

            $sql = "SELECT false WHERE 1=2";
        $rsm = $base->dbquery($sql);
        $cp_option .= $rsm->getMenu2('cpmid', null, true,0,false,'');
        $rnd = rand(100,10000);

      }

      $tpl->Assign(array(
        'CONTENT' => $cp_content,
      ));


	   	$tpl->echoParsedPage();




  }/*}}}*/

  function sub_fill_cp (&$base)/*{{{*/
  {
    $base->db->debug = true;
    $cppid = intval($this->get_var('cppid'));
    $val = $this->get_var('cppvalue');
    $time = intval($this->get_var('time'));
    $ret = $this->get_var('ret');
    //$base->dbsetMode(ADODB_FETCH_ASSOC);
    $sql = "SELECT * FROM cp_patient WHERE cppid=$cppid";
    $rs = $base->dbquery($sql);
    if ($rs->EOF) die('error');
    $regpid = $rs->fields['regpid'];
    $myval = json_decode($rs->fields['cppvalue'], true);
    if ($myval == '') $myval = array();
    //print_r($myval);
    $myval[$time] = $val;
    $rs->fields['cppvalue'] = json_encode($myval);
    print_r($rs->fields);
    $sql = $base->db->getUpdateSQL($rs, $rs->fields);
    //echo $sql;
    $base->dbquery($sql);
    //exit;
    if ($ret == 'json')
    {
      echo json_encode(array('result'=>'ok'));
      exit;
    }
    else
    {
      echo "<script>location.href='index5.php#m/patient/clinical_pathway/?regpid=$regpid';</script>";
    }
  }/*}}}*/

  }

	auto_exec(__FILE__);
