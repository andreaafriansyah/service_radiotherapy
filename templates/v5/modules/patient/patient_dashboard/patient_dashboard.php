<?php 

	# load class patient
	require_once('../patient.php');

	class patient_dashboard extends patient
	{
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

		function index(&$base)
		{
      $pid = intval($this->reset_medical_record($this->get_var('pid',210083))); //demo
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
        $sql = "SELECT a.photo,a.pid,b.no_reg,b.regpid,is_inpatient FROM person a, regpatient b WHERE a.pid=b.pid AND $where";
        $rs = $base->db->Execute($sql, array($param));
        $photo = $this->show_person_photo($rs->fields['pid'],$rs->fields['photo'],50,50);
        $pid = $rs->fields['pid'];
        $regnum = $rs->fields['no_reg'];
        $regpid = $rs->fields['regpid'];
        $is_inpatient = $rs->fields['is_inpatient'];
      }
      else //gunakan pid sbg base
      {
        $sql = "SELECT a.photo,a.pid,b.no_reg,is_inpatient,b.regpid FROM person a, regpatient b WHERE a.pid=b.pid AND a.pid=? ORDER BY regpid DESC LIMIT 1";
        $rs = $base->db->Execute($sql, array($pid));
        $pid = $rs->fields['pid'];
        $regnum = $rs->fields['no_reg'];
        $regpid = $rs->fields['regpid'];
        $photo = $this->show_person_photo($pid,$rs->fields['photo'],50,50);
        $is_inpatient = $rs->fields['is_inpatient'];
      }

      $sql = "select pid ,regpid ,no_reg AS regnum FROM regpatient where pid={$pid} AND regpid < {$regpid} ORDER BY regpid DESC LIMIT 1";
      $rs0 = $base->dbquery($sql);
      $sql2 = "select pid ,regpid ,no_reg AS regnum FROM regpatient where pid={$pid} AND regpid > {$regpid} ORDER BY regpid LIMIT 1";
      $rs1 = $base->dbquery($sql2);
      
			$tpl = $base->_get_tpl('modules/patient/patient_dashboard/patient_dashboard.html');
      $jwt = create_token(null,600);

			$tpl->assign(array(
				'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
				'url' 		=> $kcfg['url'] . 'index5.php#templates/v5/modules',
        'PID'     => $pid,
        'REGNUM'  => $regnum,
        'REGNUM_BEFORE'  => $rs0->fields['regnum'] == '' ? $regnum:$rs0->fields['regnum'],
        'REGNUM_AFTER'  => $rs1->fields['regnum'] == '' ? $regnum:$rs1->fields['regnum'],
        'IS_INPATIENT' => $is_inpatient,
        'PHOTO'   => $photo,
        'JWT'     => $jwt,
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'randomId'     => uniqid('',true),
			));
	   	$tpl->echoParsedPage();
		}

    // ====================api=====================
		function sub_apiGetRegdata (&$base) /*{{{*/
		{
      validate_token();

      $pid = intval($this->get_var('pid')); // aman krn dibuat integer
      $regnum = $this->get_var('regnum');
      $regpid = intval($this->get_var('regpid')); // aman krn dibuat integer

      if ($regnum == '') $regnum = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid);

      $sql = "SELECT SUBSTRING(AGE(a.date_birth)::TEXT, 1, 8) AS myage, format_rm(a.pid) AS pidnum, TO_CHAR(a.date_birth, 'DD Mon YYYY') AS birth_date,
                TO_CHAR(b.reg_date,'DD Mon YYYY') AS myregdate, a.*, b.*, c.temperature AS temperatur, c.rr, c.pr, TO_CHAR(c.entry_time, 'DD Mon YYYY') AS check_date,
                COALESCE(c.bp, '') || ' / ' || COALESCE(c.bp_diastolik, '') AS bp, dr.name_real AS dokter, de.name_short AS dept
              FROM person a, regpatient b
              LEFT JOIN (SELECT aa.* FROM patient_vital_signs aa WHERE aa.pid = ? ORDER BY aa.entry_time DESC LIMIT 1) c ON b.pid = c.pid
              LEFT JOIN person dr ON b.doctor_id = dr.pid
              LEFT JOIN department de ON b.current_dept_nr = de.did
              WHERE a.pid = b.pid AND b.no_reg = ?";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($pid, $regnum));

			die(json_encode($rs->fields));
		} /*}}}*/

    //bisa pake regnum atau pid (all icd)
    function sub_apiGetPatientIcd ($base)/*{{{*/
    {
      validate_token();
      $regnum = $this->get_var('regnum');
      $pid = $this->get_var('pid');
      if ($regnum != '')
      {
        $where = "f.no_reg=?";
        $param = $regnum;
      }      
      else
      {
        $where = "f.pid=?";
        $param = $pid;
      }

      $sql = "SELECT a.paid,c.no_dtd,b.nama as diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, a.is_dead, b.singkatan,a.kasus,f.pid,f.no_reg
                ,to_char(f.reg_date,'DD Mon YYYY') AS regdate, g.name_real AS doctor_name
                ,(CASE WHEN a.is_utama=true THEN '[*]' ELSE '' END) AS icd_type
        FROM patient_icd a
        join regpatient f on a.regpid=f.regpid
        join person g ON (f.doctor_id=g.pid)
           left join icd10 b on (a.icdid=b.icdid)
           left join icd_diagnosa c on (c.icddid=b.icddid)
        WHERE {$where} ORDER BY f.reg_date DESC        
        ";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($param));
      $res = array();
      while ($rs->EOF !== true)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));

    }/*}}}*/

		function sub_apiGetMedicine(&$base)/*{{{*/
		{
      validate_token();
      $regnum = $this->get_var('regnum');
      $pid = $this->get_var('pid');
      if ($regnum != '')
      {
        $where = "h.no_reg=?";
        $param = $regnum;
      }      
      else
      {
        $where = "a.norm=?";
        $param = $pid;
      }



      $sql = "SELECT (CASE WHEN g.kode_brg IS NULL THEN e.nama_brg ELSE 'Puyer:'||e.nama_brg END) AS obat, to_char(a.tanggal,'DD Mon YYYY') AS tgl,b.signa
        FROM regpatient h,transaksi a, transaksi_d b LEFT JOIN transaksi_puyer_d g ON (b.kode_trans_d=g.kode_trans_d), mst_barang e
        WHERE a.kode_trans=b.kode_trans AND e.kode_brg=(CASE WHEN g.kode_brg IS NOT NULL THEN g.kode_brg ELSE b.kode_brg END)
        AND a.noreg=h.regpid AND e.kel_brg != 'ALAT KESEHATAN' AND e.kel_brg != 'ALKES' AND e.is_logistik != true
        AND {$where}
        GROUP BY (CASE WHEN g.kode_brg IS NULL THEN e.nama_brg ELSE 'Puyer:'||e.nama_brg END) ,a.tanggal,b.signa
        ORDER BY a.tanggal DESC";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($param));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));
		}/*}}}*/

		function sub_apiGetOperation(&$base)/*{{{*/
		{
      validate_token();
      $pid= $this->get_var('pid',0);
      $sql = "SELECT tdkname,to_char(tgl_operasi,'DD Mon YYYY') AS tgl
        FROM or_order a, or_order_tdk b, or_tindakan c, regpatient d
        WHERE a.ooid=b.ooid AND b.otdkid=c.otdkid AND a.regpid=d.regpid AND d.pid=?
        ORDER BY tgl_operasi DESC";
      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql,array($pid));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;
        $rs->moveNext();
      }

			die(json_encode($res));
		}/*}}}*/

		function sub_apiGetLabRad (&$base) /*{{{*/
		{
      validate_token();

      $pid = $this->get_var('pid');
      $regnum = $this->get_var('regnum');

      if ($regnum != '')
      {
        $where = "g.no_reg = ?";
        $param = $regnum;
      }
      else
      {
        $where = "g.pid = ?";
        $param = $pid;
      }

      $sql = "(SELECT 'laboratory' AS type, f.lpname,a.result, nnormal, f.lpsatuan, h.order_date
              FROM laboratory_order_chem_detail a, laboratory_param_detail b, laboratory_param f, regpatient g, laboratory_order_chem h
              WHERE $where AND a.lpid_parent = b.lpid_parent AND a.lpid = b.lpid
                AND f.lpid = b.lpid AND a.locid = h.locid AND h.regpid = g.regpid
                AND a.result <> ''
              ORDER BY h.order_date, a.lodid)

              UNION ALL

              (SELECT 'radiology' AS type, b.jenis_periksa AS lpname, a.diagnosa AS result, NULL AS nnormal, NULL AS lpsatuan, h.tgl_order
              FROM radiologi_order a, radiologi_setup b, radiologi_order_mst h, regpatient g
              WHERE $where AND b.rsid = a.rsid AND h.romid = a.romid AND g.regpid = h.regpid
                AND a.diagnosa <> ''
              ORDER BY h.tgl_order, a.roid)";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($param, $param));
      $res = array();
      while (!$rs->EOF)
      {
        $res[] = $rs->fields;

        $rs->MoveNext();
      }

			die(json_encode($res));
		} /*}}}*/

    function sub_apiGetTimeline($base)/*{{{*/
    {
      validate_token();
      $regnum = $this->get_var('regnum');
      $sql = "SELECT regpid FROM regpatient WHERE no_reg=?";
      $rs = $base->db->Execute($sql,array($regnum));
      $regpid = intval($rs->fields['regpid']);

      //query kebawah aman pakai regpid krn sudah integer ...

      $arr = array();

      //===============resep obat
      //$sql = "SELECT kode_trans,to_char(tanggal,'yyyy-mm-dd hh24:mi:ss') as tgl,b.otoritas_d FROM transaksi a, mst_otoritas_d b WHERE a.kode_gk=b.kode_otoritas_d AND noreg=$regpid ORDER BY tanggal";
      $sql = "SELECT tgl, text_sum2(brg) AS brg FROM
            (
            SELECT to_char(tanggal,'yyyy-mm-dd 12:00') as tgl
            ,d.nama_brg AS brg
            FROM transaksi a, transaksi_d c, mst_barang d
            WHERE a.noreg=$regpid
            AND a.kode_trans=c.kode_trans AND c.kode_brg=d.kode_brg
            AND d.kel_brg='OBAT'
            GROUP BY to_char(tanggal,'yyyy-mm-dd 12:00'),d.nama_brg
            ) a GROUP BY tgl ORDER BY tgl";
      $rs = $base->dbquery($sql);
      $arr['dateTimeFormat'] = 'iso8601';
      while (!$rs->EOF)
      {
        $arr['events'][] = array(
              'start' => $rs->fields['tgl'],
              'title' => '',
              'description' => '<div class="listing" style="margin: 5px;">'.str_replace('#','<br/>',$rs->fields['brg']) . '</div>',
              'image' => '',
              'link' => '',
              //'link' => $base->kcfg['url'] . "?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans={$rs->fields['kode_trans']}&" . MYSID,
              'isDuration' => false,
              //'icon' => 'images/application/obat.png',
              'icon' => 'templates/v5/img/episode/obat.png',
              'color' => 'red',
              'textColor' => 'black'
            );
        $rs->moveNext();
      }


      //===============LAB
      $sql = "SELECT text_sum2(lpname) AS param,c.locid, to_char(c.order_date,'yyyy-mm-dd HH24:00:00') AS tgl
  FROM laboratory_order_chem c,               laboratory_order_chem_detail a,laboratory_param b
                WHERE (a.lpid=b.lpid AND c.regpid=$regpid AND a.lpid_parent IS NULL AND a.locid=c.locid)
                GROUP BY c.locid,tgl ORDER BY tgl, locid";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $pdf = '';
        $mainlink = '';
        $pdf_href = $this->_get_sysmex_file(null, $rs->fields['locid']);

        if($pdf_href && is_array($pdf_href))
        {
          $mainlink = $pdf_href[0];

          foreach($pdf_href as $k => $v)
          {
             if($v != "")
             {
                  $pdf .= '<a href="'.$v.'" target="_blank"><img src="images/icons/pdf.png"></a>';
                  $btn_hapus = '';
             }else{
                  $pdf .= "";
             }
          }
        }

        $arr['events'][] = array(
              'start' => $rs->fields['tgl'],
              'title' => '',
              'description' => '<div class="listing" style="margin: 5px;">'. ucwords(strtolower(str_replace("#","<br> ",$rs->fields['param']))) . "<br/>$pdf".'</div>',
              'image' => '',
              'link' => '',
             'isDuration' => false,
              'icon' => 'templates/v5/img/episode/lab.png',
              'color' => 'red',
              'textColor' => 'black'
            );

        $rs->moveNext();
      }

      //==================PROGRESS NOTE
      //$sqlold = "SELECT * FROM v_visite WHERE regpid ={$regpid} AND notes <> 'Entry to system for billing concern' ORDER BY tgl";
        $sql = "SELECT to_char(tgl::date,'yyyy-mm-dd 12:00') AS tgl,text_sum2(replace(nama,'#',' ')) AS nama,text_sum2(replace(notes,'#',' ')) AS notes ,
          text_sum2(to_char(tgl::timestamp,'yyyy-mm-dd hh24:mi')) AS detailjam
        FROM v_visite WHERE regpid =$regpid
         AND notes <> 'Entry to system for billing concern' 
        GROUP BY to_char(tgl::date,'yyyy-mm-dd 12:00')
        ORDER BY to_char(tgl::date,'yyyy-mm-dd 12:00')";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $arrnama = explode('#',$rs->fields['nama']);
        $arrnote = explode('#',$rs->fields['notes']);
        $arrjam = explode('#',$rs->fields['detailjam']);
        $d = '';
        foreach ($arrnama as $k=>$v)
        {
          $d .= '<div class="listing" style="margin: 5px;"> <strong>'.$v.'</strong> <font style="font-size: 10px;"> '.$arrjam[$k].'</font><br/>'.$arrnote[$k] . '</div>';
          //$d .= $v . ' : ';
        }
        $arr['events'][] = array(
              'start' => $rs->fields['tgl'],
              'title' => '',
              'description' => $d,
              'image' => '',
              'link' => '',
              'isDuration' => false,
              'icon' => 'images/application/dokter.png',
              'color' => 'red',
              'textColor' => 'black'
            );

        $rs->moveNext();
      }

      //==================RAD
      $sql = "select (d.rad_group_name || ' - ' || b.jenis_periksa) as jenis_periksa, a.diagnosa ,a.romid,to_char(c.tgl_order,'yyyy-mm-dd HH24:mi:ss') AS tgl
                      FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c, radiologi_group d 
                    WHERE a.rsid=b.rsid AND a.romid=c.romid AND a.regpid=$regpid AND d.rgrid=b.rgrid
                    ORDER BY romid";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $arr['events'][] = array(
              'start' => $rs->fields['tgl'],
              'title' => '',
              'description' => '<div class="listing" style="margin: 5px;"> <strong>'.$rs->fields['jenis_periksa'].'</strong><br/>'.$rs->fields['diagnosa'] . '</div>',
              'image' => '',
              'link' => '',
              'isDuration' => false,
              'icon' => 'templates/v5/img/episode/radiology.png',
              'color' => 'red',
              'textColor' => 'black'
            );

        $rs->moveNext();
      }
      //==================OT
      $sql = "select to_char(input_date,'yyyy-mm-dd HH24:mi:ss') AS tgl,description  from bill_patient_row WHERE regpid=$regpid AND bphid=10 ORDER BY input_date";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $arr['events'][] = array(
              'start' => $rs->fields['tgl'],
              'title' => '',
              'description' => '<div class="listing" style="margin: 5px;">'.$rs->fields['description'] . '</div>',
              'image' => '',
              'link' => '',
              'isDuration' => false,
              'icon' => 'templates/v5/img/episode/ot1.png',
              'color' => 'red',
              'textColor' => 'black'
            );

        $rs->moveNext();
      }

      /**
      //ubah ke format custom timeline3
      $arr2['events'] = array();
      $n = 1;
      foreach ($arr['events'] as $k=>$v)
      {
        $tmp = array();
        $tmp['media'] = array('url'=>$v['icon'],'caption'=>'');
        $tgls = explode(' ',$v['start']);
        $tgls2 = explode('-', $tgls[0]);
        $tgls3 = explode(':', $tgls[1]);
        $tmp['start_date'] = array('month'=>$tgls2[1], 'day'=>$tgls2[2], 'year'=>$tgls2[0], 'hour'=>$tgls3[0], 'minute'=>$tgls3[1]);
        $tmp['text'] = array('headline'=>' ','text'=>$v['description']);
        $arr2['events'][] = $tmp;
        $n++;
      }
      */
      //ubah ke format custom timeline vis.org
      $arr3 = array();
      if (!is_array($arr['events'])) $arr['events'] = array();
      $n = 0;
      foreach ($arr['events'] as $k=>$v)
      {
        $tmp = array();
        $tmp['id'] = $n;
        $tmp['content'] = "<img src='{$v['icon']}' onCLick='PatientDashboard.openModal($n);'>";
        $mystart = $v['start'];
        $tgls = explode(' ',$v['start']);
        $tgls2 = explode('-', $tgls[0]);
        $tgls3 = explode(':', $tgls[1]);
        $tmp['start'] = $mystart;
        $tmp['group'] = $tgls[0];
        $tmp['desc'] = $mystart . '<br>' . $v['description'];
        $arr3[$n] = $tmp;
        $n++;
      }



      $str = json_encode($arr3);
      echo $str;exit;


    }/*}}}*/

    // bisa pake regnum atau pid ( all allergy )
    function sub_apiGetAllergy ($base) /*{{{*/
    {
      validate_token();

      $regnum = $this->get_var('regnum');
      $pid = $this->get_var('pid');

      if ($regnum != '')
      {
        $where = "b.no_reg = ?";
        $param = $regnum;
      }
      else
      {
        $where = "b.pid = ?";
        $param = $pid;
      }

      $sql = "SELECT a.tipe, a.data AS allergy, a.severity, a.nature_of_reaction, a.entry_by, TO_CHAR(a.entry_time,'DD Mon YYYY') AS tgl_entry,
                b.pid, b.no_reg, TO_CHAR(b.reg_date, 'DD Mon YYYY') AS regdate, get_doctor_name(b.doctor_id) AS doctor_name
              FROM patient_alergi a
              JOIN regpatient b on b.regpid = a.regpid
              WHERE $where
              ORDER BY b.reg_date, a.entry_time";

      // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);
      $rs = $base->db->Execute($sql, array($param));
      $res = array();

      while ($rs->EOF !== true)
      {
        $res[] = $rs->fields;

        $rs->MoveNext();
      }

      die(json_encode($res));
    } /*}}}*/
	}

	auto_exec(__FILE__);
