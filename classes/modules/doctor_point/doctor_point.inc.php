<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App doctor_point
 *
*/

class doctor_point extends modules
{
  var $tpl = "";
  var $modname = "doctor_point";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function doctor_point(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("doctor_point: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("doctor_point: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_doctor_point_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

    $tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      //$base->getLang('Kode Transaksi') => '?mod=doctor_point&cmd=master_transaction&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_view_doctor_point ($base,$param=false)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    loadclass('dateparse');
    $dp= new dateparse;

    $tpl1 = $base->_get_tpl('doctor_point_filter.html');

    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $doctor_id = $this->get_var('doctor_id',-1);



    $sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";

    $rs = $base->dbquery($sql);
    $cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"');

    $tpl1->Assign(array(
      'Lihat' => $base->getLang('Lihat'),
      'LIHAT_TRANSAKSI_DOKTER' => $base->getLang('LIST DOCTOR POINT'),
      'VMOD' => $this->get_var('mod'),
      'Perioda_Tanggal' => $base->getLang('Perioda Tanggal'),
      'MONTHS' => $dp->get_combo_option_month_long($m),
      'YEARS' => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      'Nama_Dokter' => $base->getLang('Nama Dokter'),
      'LSTDOKTER' => $cb_doc,
    ));
    $tpl->Assign('ONE',$tpl1,'template');
    $tpl->parseConcat();


    if (($this->get_var('dolist') != '') || ($param==true))
    {
      $tpl2 = $base->_get_tpl('doctor_point_xls.html');
      $tpl2->defineDynamicBlock(array('row'));

      $sql =  "select b.regpid,c.pid,c.name_real,b.no_reg,format_id_date(b.reg_date) AS regdate,
        (MIN(a.bill_type)||'-'||MIN(a.bill_no)) as billno,d.name_formal
          from bill_patient a, regpatient b, person c,department d
          where
          a.regpid=b.regpid AND b.pid=c.pid AND b.current_dept_nr IN (26,5) 
          AND b.current_dept_nr=d.did 
          --AND a.drpoint_calculated='f'
          AND b.referrer_internal_dr=$doctor_id 
          AND DATE(date_trunc('month',a.bill_date))='$y-$m-01'
          GROUP BY c.pid,c.name_real,b.no_reg,regdate,b.regpid,
              d.name_formal
          ";

      $rs = $base->dbquery($sql);
      //echo $sql;

      if ($rs->EOF)
      {
        $tpl2->Assign('row','');
      }
      
      $n = $jml_okvk = $jml_inap = 0;
      while (!$rs->EOF)
      {
        $cat = "&nbsp; Dengan Tindakan VK/OK/ICU";
        //check ada kamar OT/OR/VK/ICU ngga
        //$base->db->debug = true;
        $sql = "SELECT description FROM bill_patient_row a 
          WHERE a.regpid={$rs->fields['regpid']} AND
          (bphid IN (14,10,9) OR (bphid=7 AND description LIKE '%ICU%'))
          ORDER BY a.real_amount DESC
          LIMIT 1";
        $rsc = $base->dbquery($sql);
        if ($rsc->EOF)
        {
          $jml_inap++;
          $cat = "&nbsp; Tanpa Tindakan";
        }
        else
        {
          $jml_okvk++;
        }
        $n++;
        $tpl2->assignDynamic('row',array(
          'VNO' => $n,
          'VRM' => $rs->fields['pid'],
          'VNAME' => $rs->fields['name_real'],
          'VNO_VISIT' => $rs->fields['no_reg'],
          'VREG_DATE' => $rs->fields['regdate'],
          'VBILL_NO' => $rs->fields['billno'],
          'VITEM' => $rsc->fields['description'],
          'VQTY' => 1,
          'VFROM' => $rs->fields['name_formal'],
          'VCAT' => $cat,
          'VNOTE' => '&nbsp;'.$vnote,
        ));
        $tpl2->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tot = 0;
      
      //masuk mana ...
      if ($jml_okvk < 4)
      {
        //tambahin ke tanpa tindakan
        $jml_inap += $jml_okvk;
      }
      elseif ($jml_okvk <= 5)
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_1_3'"));
        //tambahin ke tanpa tindakan
        $jml_inap += (5-$jml_okvk);
      }
      elseif ($jml_okvk <= 8)
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_1_5'"));
        //tambahin ke tanpa tindakan
        $jml_inap += (8-$jml_okvk);
      }
      else
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_1_8'"));
        //tambahin ke tanpa tindakan
        $jml_inap += (9-$jml_okvk);
      }

      //untuk tanpa tindakan
      if ($jml_inap < 4)
      {
        //no action
      }
      elseif ($jml_okvk <= 5)
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_2_3'"));
      }
      elseif ($jml_okvk <= 9)
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_2_5'"));
      }
      else
      {
        $tot += intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='drpoint_2_9'"));
      }

      


      $tpl2->Assign(array(
        'DATA_BIAYA_PEMERIKSAAN_DOKTER' => $base->getLang('Doctor Point'),
        'TGL2' => '',
        'VTOT' => intval($tot),
      ));

      $tpl->Assign('ONE',$tpl2,'template');
      $tpl->parseConcat();
    }
    

    $this->tpl = $tpl;
    
    return $tpl2;
  }/*}}}*/
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
