<?php
/**
  * Created : 14 DES 2018 10:31:00, Benetto
  * report kebutuhan dokter
*/
class doctor_report extends Doctor
{

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  }/*}}}*/
  
  function sub_report_soap($base)/*{{{*/
  {
    //$base->db->debug = 1;
    $xls = $this->get_var('xls');
    $tpl = $base->_get_tpl('doctor.report_soap.html');
    if($xls=='t') 
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=resport_soap.xls');
      $tpl = $base->_get_tpl('doctor.report_soap_xls.html');
    }
    $tpl->defineDynamicBlock('row');
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $jenis_soap = $this->get_var('jenis_soap', 'all');
    $id_periksa = $this->get_var('id_periksa');

    $q = "SELECT subjective, objective, assesment, planning, NULL AS intruksi, 't' AS is_verif
                    , NULL AS verif_date
                    , NULL AS verif_time
                    , NULL AS verif_by
                    , TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
                    , TO_CHAR(tgl_kunjungan, 'HH24:MI') as diag_time
                    , kdid as id, get_name(pid) as doctor
                    , 'Dokter' as source
                    , null::integer as gambar
                    , regpid
                    , get_name(create_id) as username
                    , pid as id_periksa
              FROM kunjungan_dokter
              WHERE DATE(tgl_kunjungan) BETWEEN '{$tgl1}' AND '{$tgl2}' $condition

              UNION ALL

              SELECT subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , TO_CHAR(create_time, 'DD Month YYYY') as diag_date
                    , TO_CHAR(create_time, 'HH24:MI') as diag_time
                    , catperid as id, get_name(create_id::integer) as doctor
                    , (CASE WHEN is_farmasi = 't' THEN 'Farmasi Klinis' WHEN is_fisioterapi = 't' THEN 'Fisioterapi' WHEN is_gizi = 't' THEN 'Gizi' ELSE 'Perawat' END) as source
                    , null::integer as gambar
                    , regpid
                    , get_name(create_id::integer) as username
                    , create_id as id_periksa
              FROM ops_catper
              WHERE DATE(create_time) BETWEEN '{$tgl1}' AND '{$tgl2}' $condition

              UNION ALL

              SELECT subjective, objective, assesment, planning, NULL AS intruksi, 't' AS is_verif
                  , NULL AS verif_date
                  , NULL AS verif_time
                  , NULL AS verif_by
                  , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                  , TO_CHAR(diag_date, 'HH24:MI') as diag_time
                  , odid as id, get_name(doctor_id) as doctor
                  , 'Dokter' as source,odid as gambar
                  , regpid
                  , get_name(create_id) as username
                  , doctor_id as id_periksa
              FROM ops_diagnosa
              WHERE DATE(diag_date) BETWEEN '{$tgl1}' AND '{$tgl2}' $condition
              AND is_perawat is false

              UNION ALL

              SELECT subjective, objective, assesment, planning, intruksi, is_verif
                    , TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
                    , TO_CHAR(verif_time, 'HH24:MI') as verif_time
                    , get_name(verif_by) as verif_by
                    , TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
                    , TO_CHAR(diag_date, 'HH24:MI') as diag_time
                    , odpid as id, get_name(create_id) as doctor
                    , 'Perawat' as source,null::integer as gambar
                    , regpid
                    , get_name(create_id) as username
                    , create_id as id_periksa
              FROM ops_diagnosa_perawat 
              WHERE DATE(diag_date) BETWEEN '{$tgl1}' AND '{$tgl2}' $condition";

        $addsql = "";
        if($jenis_soap != '' && $jenis_soap != 'all') {
          if($jenis_soap == 'doctor') $addsql .= " AND x.source = 'Dokter'";
          else $addsql .= " AND x.source <> 'Dokter'";
        }
        if($id_periksa) $addsql .= " AND x.id_periksa = {$id_periksa}";
        $sql = "SELECT x.diag_date, x.diag_time, x.doctor, y.no_reg, (CASE WHEN y.pid = 0 THEN y.nama_bebas ELSE z.name_real END) as name_real,
                (CASE WHEN y.is_inpatient = 't' THEN h.class_name ELSE d.name_formal END) as ruangan, x.username,
                x.subjective, x.objective, x.assesment, x.planning
            FROM ($q) x 
              JOIN regpatient y ON y.regpid = x.regpid 
              JOIN person z ON z.pid = y.pid 
              JOIN department d ON d.did = y.current_dept_nr 
              LEFT JOIN vhotel_allbed h ON h.hbid = y.current_bed_nr     
            WHERE 1=1 {$addsql}       
            ORDER BY x.diag_date::DATE DESC, x.diag_time::TIME DESC";
        //echo "<pre>$sql</pre>";

        if($xls=='t') 
        {
          $rs = $base->dbquery($sql);

          $no = 1;
        }
        else 
        {
          $p = new TeraNavbar($base);
    
      $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
          $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      
      if($rs->EOF)
      {
        $tpl->assign('row' , '<tr><td colspan="6" align="center"><em>Data tidak ada</em></td></tr>');
      }
      
      $no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
        }

    
    while(!$rs->EOF)
    {

      /* Japar: Format SOAP Biar Rapi*/
      $SOAPContents['subjective'] = "CCHPI,PMH,PSH,ALERGI,OTHER";
      $SOAPContents['objective'] = "VITAL,PEXAM,SEXAM,OBSER,OTHER";
      $SOAPContents['assesment'] = "DIAGNOSIS,PROBLEM,PNOTE,OTHER,DIAGNOSIS_FREETEXT";
      $SOAPContents['planning'] = "ORDER,ADVICE,KONSUL,ORDEROKVK,PRESCRIP,OTHER";

      $SOAP['before'] = '<table style="width:100%">';
      foreach($SOAPContents as $SOAPTipe => $SOAPSubtipe) {
        $SOAPCut = explode(",", $SOAPContents[$SOAPTipe]);

        for($i=0;$i<count($SOAPCut);$i++) {

          $SOAPSubtipeContents = getContents($rs->fields[$SOAPTipe],'['.$SOAPCut[$i].']','[/'.$SOAPCut[$i].']');
          if($i == 0) {
            $SOAP['before'] .= "<tr><td>[$SOAPTipe]</td><td>";
          }

          if(isset($SOAPSubtipeContents[0])) {
            $SOAP['before'] .= '<b>'.$SOAPCut[$i].'</b><br>'.$SOAPSubtipeContents[0]."<br>";
          }

          if($i == count($SOAPCut)) {
            $SOAP['before'] .="</td></tr>";
          }

        }
      }
      $SOAP['before'] .="</table>";

      $soap_before = $SOAP['before'];
      /* Japar: Format SOAP Biar Rapi*/

      $tpl->assignDynamic('row',array(
        'no'    => $no++,
        'inputdate' => $rs->fields['diag_date'] . ' ' . $rs->fields['diag_time'],
        'docname' => $rs->fields['doctor'],
        'no_reg'  => $rs->fields['no_reg'],       
        'name_real' => $rs->fields['name_real'],
        'ruangan' => $rs->fields['ruangan'],
        // 'soap'    => $rs->fields['subjective'] . '<br>' . $rs->fields['objective'] . '<br>' . $rs->fields['assesment'] . '<br>' . $rs->fields['planning'],
        'soap'    => $soap_before,
        'username'  => $rs->fields['username'],
        'SID'   => MYSID,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
    $sqlTipe = "select deptname, rdid FROM referrer_dept";
    $rsTipe = $base->dbQuery($sqlTipe);
    $cbTipe = $rsTipe->getMenu2('tipe_perujuk', $tipe, true, false, 0, 'id="tipe_perujuk"');

    $sqlPeriksa = "select name_real, a.pid FROM person a, emp b WHERE b.pid = a.pid ORDER BY UPPER(name_real)";
    $rsPeriksa = $base->dbQuery($sqlPeriksa);
    $cbPeriksa = $rsPeriksa->getMenu2('id_periksa', $this->get_var('id_periksa'), true, false, 0, 'id="id_periksa"');
    
    $tpl->assign(array(
      'LIST' => 'Daftar Perujuk Luar RS',
      'CARI_DOKTER' => $base->getlang('Cari Perujuk'),
      'tgl1' => $this->get_var('tgl1', date('d-m-Y')),
      'tgl2' => $this->get_var('tgl2', date('d-m-Y')),
      'sall' => $this->get_var('jenis_soap')=='all'?'selected':'',
      'sdoctor' => $this->get_var('jenis_soap')=='doctor'?'selected':'',
      'snurse' => $this->get_var('jenis_soap')=='nurse'?'selected':'',
      'cbPeriksa' => $cbPeriksa,

      'jenis_soap' => $jenis_soap,
      'doctor' => $id_periksa ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = {$id_periksa}") : '',

      'Tipe' => $base->getlang('Tipe'),
      'CBTIPE' => $cbTipe,
      'FIND'=>$base->getlang('Cari'),
      'Nama'=>$base->getlang('Nama'),
      'Telepon'=>$base->getlang('No. Telp'),
      'Alamat'=>$base->getlang('Alamat'),
      'Fungsi'=>$base->getlang('Fungsi'),
      'Add'=>$base->getlang('Tambah'),
      'Edit'=>$base->getlang('Edit'),
      'Hapus'=>$base->getlang('Hapus'),
      'SID'   => MYSID,
    ));
    
    
    $this->tpl = $tpl;
  }/*}}}*/

}

# thanks to raina77ow from stackoverflow who did this pretty function
function getContents($str, $startDelimiter, $endDelimiter)
{
  $contents = array();
  $startDelimiterLength = strlen($startDelimiter);
  $endDelimiterLength = strlen($endDelimiter);
  $startFrom = $contentStart = $contentEnd = 0;

  while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
    $contentStart += $startDelimiterLength;
    $contentEnd = strpos($str, $endDelimiter, $contentStart);
    if (false === $contentEnd) {
      break;
    }
    $contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
    $startFrom = $contentEnd + $endDelimiterLength;
  }

  return $contents;
} 
?>
