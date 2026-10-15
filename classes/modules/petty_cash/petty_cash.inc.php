<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-02-25 05:58:03 PM
**/  

class petty_cash extends modules
{
  var $tpl = '';

  function petty_cash(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("petty_cash: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("petty_cash: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_new ($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1') $base->db->debug =true;

    if ($this->get_var('save','f') != 'f')
    {
      $rec = array();
      $rec['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
      $rec['gttid'] = 51;
      $rec['description'] = $this->get_var('desc_header');
			$rec['create_id'] = $_SESSION['userdata']->pid;
      $rec['modify_id'] = $rec['create_id'];
      $rec['is_posted'] = 'f';
      $rec['reff_id'] = $this->get_var('pcbid');
      $rec['curr_rate'] = 1;
      $rec['gcid'] = 1;
      $rec['other_id'] = $base->dbGetOne("SELECT MAX(other_id) FROM gl_trans WHERE gttid=51 AND to_char(trans_date,'YYYY')=to_char(now(),'YYYY')")+1;
      $rec['glstatus'] = intval($this->get_var('save'));
      

      $sql = "SELECT * FROM gl_trans WHERE 1=2";
      $rs = $base->dbquery($sql);

      $sqli = array();

      $sql = $base->db->getInsertSQL($rs,$rec);
      //insert dulu biar dapet gltidnmya ...
      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      $base->dbquery($sql);

      $sql = "SELECT a.coaid,a.pccid,a.is_out FROM petty_cash_charge a";
      $rs = $base->dbquery($sql);
      $dbc = array();
      while (!$rs->EOF)
      {
        $dbc[$rs->fields['pccid']]['coaid'] = $rs->fields['coaid'];
        $dbc[$rs->fields['pccid']]['is_out'] = $rs->fields['is_out'];
        $rs->moveNext();
      }

      //
      $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
      $rs = $base->dbquery($sql);
      $numline= $this->get_var('numline',0);
      $pccids = $this->get_var('pccid',array());
      $dccids = $this->get_var('dccid',array());
      $btypes = $this->get_var('btype',array());
      $debets = $this->get_var('debet',array());
      $credits = $this->get_var('credit',array());
      $detailnotes = $this->get_var('detailnote',array());
      $totd = $totc = 0;
      $rec['gltid'] = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");
      $coa_selisih = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_selisih'");
      $coa_selisih_array = array_map('intval', explode(',', $coa_selisih));

      $selisih_coa = false;

      for ($i=0; $i<$numline; $i++)
      {
        unset($rec['coid']);
        unset($rec['coaid']);

        if (floatval($debets[$i]) == 0 &&  floatval($credits[$i]) == 0)
        {
          continue;
        }

        $rec['gttid_type'] = 1;
        $rec['debet'] = 0;
        $rec['credit'] = 0;
        $pccid = intval(str_replace('#','',$pccids[$i]));
        $rec['other_id'] = $pccid;
        if ($pccid < 0 || $pccid == 999999999)
        {
          $coid = intval($btypes[$i]);
          $rec['coid'] = $coid;
          $sql = "SELECT reffid FROM company0 a WHERE a.coid={$rec['coid']}";
          $rec['coaid'] = $base->dbGetOne($sql);
        }
        else
        {
          $rec['coaid'] = $dbc[$pccid]['coaid'];
        }
        if (in_array($rec['coaid'], $coa_selisih_array)) {
          $selisih_coa = true;
        }
        //
        if ($dbc[$pccid]['is_out'] == 't')
        {
          $rec['debet'] = $debets[$i];
          $totd += $rec['debet'];
        }
        else
        {
          $rec['credit'] = $credits[$i];
          $totc += $rec['credit'];
        }
        $rec['detailnote'] = $detailnotes[$i];
        $rec['dccid'] = $dccids[$i] ? $dccids[$i] : NULL;
        //
        $sqli[] = $base->db->getInsertSQL($rs,$rec);
      }

      //
      unset($rec['coid']);
      unset($rec['dccid']);
      $rec['debet'] = 0;
      $rec['credit'] = 0;
      $rec['gttid_type'] = 2;
      $sql = "SELECT coaid,description FROM petty_cash_book WHERE pcbid={$rec['reff_id']}";
      $rst = $base->dbquery($sql);
      $rec['coaid'] = $rst->fields['coaid'];
      $rec['other_text'] = $rst->fields['description'];
      $rec['detailnote'] = $this->get_var('desc_header');
			$diff = $totd - $totc;
      if ($diff > 0)
      {
        $rec['credit'] = $diff;
      }
      else
      {
        $rec['debet'] = $diff*-1;
      }
      if (in_array($rec['coaid'], $coa_selisih_array)) {
        $selisih_coa = true;
      }
      $sqli[] = $base->db->getInsertSQL($rs,$rec);
      //
      if ($rec['glstatus'] == 4)
      {
        if ($selisih_coa == true) {
          $is_posted = 'f'; // Jika coaid adalah 225, set is_posted ke 'f'^M
        } else {
          $is_posted = 't'; // Jika bukan, set is_posted ke 't'^M
        }
        $sqli[] = "UPDATE gl_trans SET is_posted='{$is_posted}' WHERE gltid=currval('gl_trans_gltid_seq')";
      }

      //executes ...
      //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
      $ret = $base->array_execute($sqli);
      
      if($base->db->debug){
        $base->db->rollbackTrans();
        die("DEBUGCX");
      }
      if ($ret == '')
      {
	$gltid = $base->dbGetOne("SELECT CURRVAL('gl_trans_gltid_seq')");

        $base->db->commitTrans();
        echo "<script>
		alert('Transaction OK.');
		if (window.confirm('Print Voucher Kas Masuk / Kas Keluar ?'))
                  window.open('print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash&print=yes&bpbid=0&gltid=".$gltid."&".MYSID."', 'print_detail', 'status=1, toolbar=0, scrollbars=1, width=800, height=600');
		location.replace('?mod=petty_cash&cmd=new&".MYSID."');
	      </script>";
        exit;
      }
      else
      {
        $base->db->rollbackTrans();
        $err = '<font color=red>'.$ret.'</font>';
      }
    }

    $tpl = $base->_get_tpl('petty_cash_edit.html');
    $tpl->defineDynamicBlock(array('row'));

    $rec = array();
    $rec['DEBO'] = '';
    $rec['CREO'] = '';

    $modname= 'Kas & Bank';
    $cmd= 'new';
    $star = $this->get_var('start');

    //
    $sql = "SELECT description,pcbid FROM petty_cash_book ORDER BY description";
    $rscb = $base->dbquery($sql);
    $rec['pcbid'] = $this->get_var('pcbid',1);
    $rec['CBOOK'] =  $rscb->getMenu2('pcbid',$rec['pcbid'],true,false,false,'id="pcbid" onChange="frm.submit();"');
    $rec['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
    //saldo
	/*
    $sql = "SELECT SUM(debet-credit) AS saldo
      FROM gl_transdetail a , petty_cash_book b
      WHERE DATE(a.trans_date) <= '{$rec['trans_date']}' AND a.gttid=51
      AND a.coaid=b.coaid AND a.reff_id=b.pcbid AND b.pcbid={$rec['pcbid']}
    AND a.gttid_type=2
    ";*/
    // saldo ambil semua transaksi berdasarkan COA nya
    
    $sql = "SELECT SUM(gd.debet - gd.credit)
        FROM gl_transdetail gd
        JOIN petty_cash_book pcb ON pcb.coaid = gd.coaid
        WHERE DATE(gd.trans_date) <= '{$rec['trans_date']}'
          AND pcb.pcbid = {$rec['pcbid']}"; 
    $rec['SALDO'] = floatval($base->dbGetOne($sql));

    //$this->my_print_r($this->P);

    $rec['numline'] = $this->get_var('numline',7);
    if ($this->get_var('real_addline') == 'yes')
       $rec['numline'] += 3;

    $gltdid = $this->get_var('gltdid',array());
    $debet = $this->get_var('debet',array());
    $credit = $this->get_var('credit',array());
    $detailnote = $this->get_var('detailnote',array());
    $real_addline = $this->get_var('real_addline');
    $pccid = $this->get_var('pccid',array());
    $dccid = $this->get_var('dccid',array());
    $btype = $this->get_var('btype',array());

    $sql = "SELECT x.* FROM(
		SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as is_out
		,a.pccid||(CASE WHEN a.is_out=true THEN '' else '#' END) as pccid
		FROM petty_cash_charge a 
		INNER JOIN gl_coa gc ON gc.coaid = a.coaid 
		WHERE a.is_aktif = 't' AND gc.is_valid IS TRUE AND gc.is_del IS NOT TRUE 
		UNION ALL
		SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as is_out
		,a.pccid||(CASE WHEN a.is_out=true THEN '' else '#' END) as pccid
		FROM petty_cash_charge a 
		WHERE a.pccid in (-1,-2)
	) x
	ORDER BY x.is_out DESC,x.pccid";
    $rst = $base->dbquery($sql);
    //
    $sql = "SELECT a.coname,a.coid FROM company0 a
    JOIN gl_coa b ON (a.reffid=b.coaid)
    WHERE is_bank='t' ORDER BY coname";
    $rsbank = $base->dbquery($sql);

    $sqlcc = "SELECT dcccode || ' ' || dccname, dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sqlcc);

    for($i=0; $i<$rec['numline']; $i++)
    {
      if ($pccid[$i] == '') $pccid[$i] = '-1';
      $rst->moveFirst();

      // $ctype = $rst->getMenu2('pccid['.$i.']',$pccid[$i],'0',false,false,'onChange="update_type(this.value,'.$i.')"');
      $ctype = $rst->getMenu2('pccid['.$i.']',$pccid[$i],true,false,1,'onChange="update_type(this.value,'.$i.')" id="combobox'.$i.'" class="tipetrans"');
      //
      $rsbank->moveFirst();
      $cbtype = $rsbank->getMenu2('btype['.$i.']',$btype[$i],'0',false);

      if ($dccid[$i] == '') $dccid[$i] = '-1';
        $rscc->moveFirst();

      $ccost = $rscc->getMenu2('dccid['.$i.']', $dccid[$i], true, false, 1, 'class="costcenter" id="dccid'.$i.'"');

      $tpl->assignDynamic('row',array(
        'DEBO' => '',
        'DEBO' => '',
        'GLTDID' => $i,
        'DEB' => $debet[$i],
        'CRE' => $credit[$i],
        'COANAME' => $cbtype,
        'DESC' => $detailnote[$i],
        'trtype' => $ctype,
        'trcost' => $ccost,
        ));
      $tpl->parseConcatDynamic('row');
    }

    // $rec['trtype'] = $rst->getMenu2('pccid',$rec['pccid'],'0',false,false,'onChange="frm.submit();"');
  $rec['trtype'] = $rst->getMenu2('pccid',$rec['pccid'],'0',false,false,'onChange="frm.submit();"id="combobox'.$i.'" class="tipetrans"');
	$rec['trcost'] = $rscc->getMenu2('dccid', $rec['dccid'], true, false, false, 'class="costcenter" id="dccid'.$i.'"');

    $tpl->assign($rec);

    $tpl->defineDynamicBlock(array('approval'));
    $tpl->Assign('approval','');

    $tpl->Assign(array(
      'OPS' => $modname,
      'DOCID' => '(New)',
      'CMD' => $cmd,
      'MAP' => '',
      'BALANCE' => 0,
      'ERR' => $err,
      'ALERT' => 'update_type_all();',
      'MYSAVE' => '',
      'MYDEL' => 'none',
      'MYDEL0' => 'none',
      'DBY' => '',
      'FBY' => '',
      'gltid' => $gltid,
      'SID' => MYSID,
			'desc_header'=>$this->get_var('desc_header'),
      'DISP'=> ($cmd=='new') || ($star == 'Drafted') ? 'display:none;' : '',
      'VBTN_DELETE' => ''
      //'' => $,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  //teguh ubah dari autogen
  function sub_list_new ($base)/*{{{*/
  {  
	//$base->db->debug = true;
	
	$tpl = $base->_get_tpl("list_petty_cash_transaction.html");
	$tpl -> defineDynamicBlock('row');
	$urladd = "?mod=petty_cash&cmd=edit&__submenu=5";
	$OWHERE = "";
	
	
	$sql = "
		SELECT format_id_date(gaa.trans_date) as gaadate, format_glcode(trans_date,gt.prefix_code,gaa.form_id,gaa.gltid) AS kode,
			co.description AS pcbname, p1.name_real AS draftby,
			(CASE WHEN glstatus=4 THEN p2.name_real END) AS finalby,
			get_list_status('petty_cash',gaa.glstatus,'{$urladd}&mystatus='||gaa.glstatus||'&gltid='||gaa.gltid||'&".MYSID."') as mystat
		FROM gl_trans gaa
			JOIN gl_transtype gt ON (gaa.gttid=gt.gttid)
			left join petty_cash_book co on gaa.reff_id=co.pcbid
			LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (gaa.create_id=p1.pid)
			LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (gaa.modify_id=p2.pid)
		WHERE gaa.gttid=51 {$OWHERE}
		ORDER BY gaa.trans_date DESC
	";
	//die($sql);
	
	if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
		
	$p = new TeraNavbar($base,'row');
	$maxnum = 20;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row','tidak ada data');
	}
	$no = 1+$arr['row']*$maxnum;
	
	if($rs->EOF){
			$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
	} else {
		while (!$rs->EOF) {
			$tpl->assignDynamic('row',array(
				"VNO"			=> $no,
				"VDATE"			=> $rs->fields['gaadate'],
				"VDOC_NO"		=> $rs->fields['kode'],
				"VCASH_BOOK"	=> $rs->fields['pcbname'],
				"VDRAFTED_BY"	=> $rs->fields['draftby'],
				"VFINALY_BY"	=> $rs->fields['finalby'],
				"VSTATUS"		=> $rs->fields['mystat'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
	}
	
	$this->tpl = $tpl;
	
  } /*}}}*/
  
  function sub_list($base)/*{{{*/
  {
    //$base->db->debug=true;
	$dp = new dateparse;
	$is_excel = $this->get_var('is_excel'); // default 0 jika tidak ada
	if ($is_excel == 't') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=ar_payment_list.xls');       
		$tpl = $base->_get_tpl('petty_list_xls.html');
	} else {
    		$tpl = $base->_get_tpl('petty_list.html');
	}
  
	 $tpl->defineDynamicBlock(array('row'));    	 
	 $cb		= strtoupper($this->get_var('cashbook'));
	 $final		= strtoupper($this->get_var('final'));
	 $draft		= strtoupper($this->get_var('draft'));
	 $docno		= $this->get_var('docno');
	 $filter	= $this->get_var('filter');
	 $startdate = $this->get_var('startdate',date('d-m-Y'));
	 $enddate = $this->get_var('enddate',date('d-m-Y'));
   $pcbid    = strtoupper($this->get_var('pcbid'));
   $approval_filter = $this->get_var('approval_filter', '', 'txt');
   $tipe_laporan = $this->get_var('tipe_laporan',2, 'int');
	 
	 if ($cb !=""){$addcb = "AND  UPPER(co.description) like '%".$cb."%'";}
	 if ($final !=""){$addfinal = "AND   UPPER((CASE WHEN glstatus=4 THEN p2.name_real END)) like '%".$final."%'";}
	 if ($draft !=""){$adddraft = "AND  UPPER(p1.name_real) like '%".$draft."%'";}
	 if ($docno !=""){$adddoc = "AND  format_glcode(gaa.trans_date,gt.prefix_code,gaa.form_id,gaa.gltid) = '".$docno."'";}
   if ($pcbid !=""){$add_pcbid = "AND co.pcbid=".$pcbid;}
	 
	if ($filter == 2){
		$filt		= "AND glstatus ='2'";
	}elseif ($filter ==4){
		$filt		= "AND glstatus ='4'";
	}else{
		$filt		= "";
	}

  $add_approval = "";

  if ($approval_filter != '') {
	  if ($approval_filter == 'approved') {
			// $add_join = "INNER JOIN approval_log al ON al.ref_id = gaa.gltid ";
          $add_approval = " AND al.alstatus IS NOT NULL AND gaa.is_posted = 't' AND al.altype = 26";
      } elseif ($approval_filter == 'onproses') {
          $add_approval = " AND gaa.glstatus = 4 AND gaa.is_posted = 'f' ";
          
      } elseif ($approval_filter == 'tidakada') {
          $add_approval = " AND gaa.glstatus=4 AND gaa.is_posted = 't' ";
      }
  }

	if($tipe_laporan == '2'){
		$sql = "
SELECT 
  format_id_date(gaa.trans_date) as gaadate, 
  format_glcode(
    gaa.trans_date, gt.prefix_code, gaa.form_id, 
    gaa.gltid
  ) AS kode, 
  co.description AS pcbname, 
  p1.name_real AS draftby, 
  (
    CASE WHEN glstatus = 4 THEN p2.name_real END
  ) AS finalby, 
  gaa.glstatus, 
  gaa.gltid, 
  get_list_status(
    'petty_cash', gaa.glstatus, '?mod=petty_cash&cmd=edit&__submenu=5&mystatus=' || gaa.glstatus || '&gltid=' || gaa.gltid || '&TMV3=ab7640114abc14b03a29a8f8b6ec9377'
  ) as mystat, 
  gaa.is_posted, 
  format_id_date(al.create_time) AS al_create_time, --  , al.alstatus      
 e.description AS tipe, 
  a.detailnote AS descr, 
  format_coa(f.coacode, f.coaname) AS coa, 
  (
    CASE WHEN f.default_debet = 't' THEN debet - credit ELSE credit - debet END
  ) AS amount, 
	al.alnote
FROM 
  gl_trans gaa 
  JOIN gl_transtype gt ON (gaa.gttid = gt.gttid) 
  left join petty_cash_book co on gaa.reff_id = co.pcbid 
  LEFT JOIN (
    SELECT 
      pid, 
      name_real 
    FROM 
      person 
    WHERE 
      pid < 3
  ) p1 ON (gaa.create_id = p1.pid) 
  LEFT JOIN (
    SELECT 
      pid, 
      name_real 
    FROM 
      person 
    WHERE 
      pid < 3
  ) p2 ON (gaa.modify_id = p2.pid) --  
  /* STEP 1 — Ambil create_time terbaru */
LEFT JOIN (
    SELECT ref_id, MAX(create_time) AS last_time
    FROM approval_log
    WHERE altype = 26
    GROUP BY ref_id
) almax ON almax.ref_id = gaa.gltid

/* STEP 2 — Ambil row actual */
LEFT JOIN approval_log al
       ON al.ref_id = almax.ref_id
      AND al.create_time = almax.last_time
  LEFT JOIN gl_transdetail a ON gaa.gltid = a.gltid
  LEFT JOIN petty_cash_charge e ON a.other_id = e.pccid
  LEFT JOIN gl_coa f ON a.coaid = f.coaid
$add_join
WHERE 
  gaa.gttid IN (51)
AND a.gttid = 51 AND a.gttid_type = 1
$addcb $addfinal $adddraft $adddoc $filt $add_pcbid $add_approval 
AND DATE(gaa.trans_date) BETWEEN DATE('$startdate') AND DATE('$enddate')
ORDER BY 
  gaa.trans_date DESC 


		";


	}else{

		$sql = "SELECT 
  format_id_date(gaa.trans_date) AS gaadate, 
  format_glcode(
    gaa.trans_date, gt.prefix_code, gaa.form_id, 
    gaa.gltid
  ) AS kode, 
  co.description AS pcbname, 
  p1.name_real AS draftby, 
  (
    CASE WHEN glstatus = 4 THEN p2.name_real END
  ) AS finalby, 
  gaa.glstatus, 
  gaa.gltid, 
  get_list_status(
    'petty_cash', gaa.glstatus, '?mod=petty_cash&cmd=edit&__submenu=5&mystatus=' || gaa.glstatus || '&gltid=' || gaa.gltid || '&TMV3=ab7640114abc14b03a29a8f8b6ec9377'
  ) AS mystat, 
  gaa.is_posted, 
  format_id_date(al.create_time) AS al_create_time, 
  al.alnote,
  SUM(glt.amount) AS amount,
COALESCE(rj.reject,0) AS total_reject
FROM 
  gl_trans gaa 
  JOIN gl_transtype gt ON (gaa.gttid = gt.gttid) 
  LEFT JOIN petty_cash_book co ON gaa.reff_id = co.pcbid 
  LEFT JOIN (
    SELECT pid, name_real FROM person WHERE pid < 3
  ) p1 ON (gaa.create_id = p1.pid) 
  LEFT JOIN (
    SELECT pid, name_real FROM person WHERE pid < 3
  ) p2 ON (gaa.modify_id = p2.pid)
/* STEP 1 — Ambil create_time terbaru */
LEFT JOIN (
    SELECT ref_id, MAX(create_time) AS last_time
    FROM approval_log
    WHERE altype = 26 
    GROUP BY ref_id
) almax ON almax.ref_id = gaa.gltid

/* STEP 2 — Ambil row actual */
LEFT JOIN approval_log al
       ON al.ref_id = almax.ref_id
      AND al.create_time = almax.last_time
  LEFT JOIN (
  	SELECT a.ref_id, count(*) AS reject  FROM approval_log a
    WHERE a.alstatus = 0
    GROUP BY a.ref_id
  )rj ON gaa.gltid = rj.ref_id
  LEFT JOIN (
    SELECT d.gltid, e.description AS tipe, a.detailnote AS descr, format_coa(f.coacode, f.coaname) AS coa,
                  (CASE WHEN f.default_debet = 't' THEN debet - credit ELSE credit - debet END) AS amount
                FROM gl_transdetail a, petty_cash_book b, gl_transtype c, gl_trans d, petty_cash_charge e, gl_coa f
                WHERE a.gttid = 51 AND a.gttid_type = 1 AND a.reff_id = b.pcbid AND a.coaid = f.coaid AND a.gttid=c.gttid
                  AND a.gltid = d.gltid AND a.other_id = e.pccid
                ORDER BY a.gltdid
  ) glt ON gaa.gltid = glt.gltid
$add_join
WHERE 
  gaa.gttid IN (51) 
$addcb $addfinal $adddraft $adddoc $filt $add_pcbid $add_approval
AND DATE(gaa.trans_date) BETWEEN DATE('$startdate') AND DATE('$enddate')
GROUP BY
  gaa.gltid,
  gaa.trans_date,
  gt.prefix_code,
  gaa.form_id,
  co.description,
  p1.name_real,
  p2.name_real,
  gaa.glstatus,
  gaa.is_posted,
  al.create_time,
  al.alnote,
  reject
 ";


	 $sql2	= "SELECT format_id_date(gaa.trans_date) as gaadate, 
						format_glcode(trans_date,gt.prefix_code,gaa.form_id,gaa.gltid) AS kode,
						co.description AS pcbname, p1.name_real AS draftby,
						(CASE WHEN glstatus=4 THEN p2.name_real END) AS finalby,gaa.glstatus, gaa.gltid,
						get_list_status('petty_cash',gaa.glstatus,'?mod=petty_cash&cmd=edit&__submenu=5&mystatus='||gaa.glstatus||'&gltid='||gaa.gltid||'&TMV3=ab7640114abc14b03a29a8f8b6ec9377') as mystat	
            , is_posted, format_id_date(al.create_time) AS al_create_time, al.alnote
					--	, al.alstatus		  
				FROM gl_trans gaa
						JOIN gl_transtype gt ON (gaa.gttid=gt.gttid)
						left join petty_cash_book co on gaa.reff_id=co.pcbid
						LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (gaa.create_id=p1.pid)
						LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (gaa.modify_id=p2.pid)
					--	$add_join
            LEFT JOIN approval_log al ON al.ref_id = gaa.gltid AND al.altype = 26
				WHERE gaa.gttid IN (51)
						$addcb $addfinal $adddraft $adddoc $filt $add_pcbid $add_approval
						AND DATE(gaa.trans_date) BETWEEN DATE('$startdate') AND DATE('$enddate')
				ORDER BY gaa.trans_date DESC";
			 
	}	
     if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list";
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    if ($this->get_var('is_excel') == 't')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }
    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }

    if ($rs->recordCount()<1)
    {
      $tpl->assign('row','<tr><td colspan="13" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];


  $nomer = 1;
   while (!$rs->EOF)
    {

      $is_posted = $rs->fields['is_posted'];
      $gaaid = $rs->fields['gltid']; 
      $approval_status = $base->dbgetone("SELECT al.alstatus
FROM approval_log al
JOIN (
    SELECT ref_id, MAX(alid) AS last_id
    FROM approval_log
    WHERE altype = 26
    GROUP BY ref_id
) x ON x.last_id = al.alid
WHERE al.ref_id = $gaaid
");
      //$approval_status = $base->dbGetOne("SELECT alstatus FROM approval_log WHERE altype=26 AND ref_id=".$gaaid);
      $approval_needed = ($approval_status === null || $approval_status == 0); // true jika belum pernah di-approve

      $btl_approve = '';
      if ($approval_status === null && $is_posted == 't'){
        $approval_text = '<span style="color:green;">Tidak Ada Selisih</span>';
      } else if ($approval_status === null || $approval_status == 0) {
        $approval_text = $approval_needed ? '<span style="color:orange;">On Prosess</span>' : '<span style="color:green;">Auto Approved</span>';
      } else if ($approval_status == 1) {
        $approval_text = '<span style="color:green;">Approved</span>';
                  
              $btl_approve = '<input type="checkbox" name="btn_approval_checkbox[]" value="' . $rs->fields['gltid'] . '" /> Batal approve';
      } else {
        $approval_text = '<span style="color:red;">Rejected</span>';
      }

      if($rs->fields['glstatus']==2)
          $status_text = 'Drafted';
        elseif($rs->fields['glstatus']==4 || $rs->fields['glstatus'] == 1)
          $status_text = 'Final';
        else
          $status_text = '';

	//$btn_prn = '<a href="print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash&print=yes&bpbid=0&gltid='.$rs->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href, \'print_detail\', \'800\', \'600\', \'yes\');return false;"><img border="0" src="images/print.gif" title="Print Data"></a>';
  $btn_detail = '<input class="btn btn-small btn-primary" type="button" value="LIHAT" onclick="window.location.replace(\'?mod=petty_cash&cmd=edit&__submenu=5&mystatus='.$rs->fields['glstatus'].'&gltid='.$rs->fields['gltid'].'&star='.$status_text.'&'.MYSID.'\');return false;">';
  $btn_prn = '<input class="btn btn-small btn-default" type="button" value="CETAK" onclick="NewWindow(\'print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash&print=yes&bpbid=0&gltid='.$rs->fields['gltid'].'&'.MYSID.'\',\'print_detail\',\'800\',\'600\',\'yes\');return false;">';

	$sqld = "SELECT e.description AS tipe, a.detailnote AS descr, format_coa(f.coacode, f.coaname) AS coa,
                (CASE WHEN f.default_debet = 't' THEN debet - credit ELSE credit - debet END) AS amount
              FROM gl_transdetail a, petty_cash_book b, gl_transtype c, gl_trans d, petty_cash_charge e, gl_coa f
              WHERE a.gttid = 51 AND a.gttid_type = 1 AND a.reff_id = b.pcbid AND a.coaid = f.coaid AND a.gttid=c.gttid
                AND a.gltid = d.gltid AND a.other_id = e.pccid 
                AND d.gltid = ".$rs->fields['gltid']."
              ORDER BY a.gltdid";
      $rss = $base->dbQuery($sqld);


      $noo = 1;

      if($tipe_laporan == 2) {

        $tr_detail = '<tr" id="detil_'.$nomer.'">
                      <td colspan="9" style="padding: 0; margin: 0; border-top: none;">
                       <div class="detail-container">
                        <table class="table detail-table">
                          <thead class="thead-light">
                              <tr>
                                <th>No</th>
                                <th>Tipe Transaksi</th>
                                <th>Keterangan</th>
                                <th>C.O.A</th>
                                <th>Nominal</th>
                              </tr>
                            </thead>
                            <tbody>';
        while (!$rss->EOF)
        {
          $tr_detail .= '<tr>';
          $tr_detail .= '<td align="center">'.$noo++.'</td>';
          $tr_detail .= '<td>'.$rss->fields['tipe'].'</td>';
          $tr_detail .= '<td>'.$rss->fields['descr'].'</td>';
          $tr_detail .= '<td>'.$rss->fields['coa'].'</td>';
          $tr_detail .= '<td align="right">'.$this->format_money($base, $rss->fields['amount']).'</td>';
          $tr_detail .= '</tr>';
  
          $rss->MoveNext();
        }
  
        $tr_detail .= '     </tbody>
                          </table>
                        </td>
                      </tr>';
      } else {
         $tr_detail = '<tr style="display:none;" id="detil_'.$nomer.'">
                      <td colspan="8" style="padding: 0; margin: 0;">
                        <table width="100%">
                          <thead>
                            <tr>
                              <th>No</th>
                              <th>Tipe Transaksi</th>
                              <th>Keterangan</th>
                              <th>C.O.A</th>
                              <th>Nominal</th>
                            </tr>
                          </thead>
                          <tbody>';
      while (!$rss->EOF)
      {
        $tr_detail .= '<tr>';
        $tr_detail .= '<td align="center">'.$noo++.'</td>';
        $tr_detail .= '<td>'.$rss->fields['tipe'].'</td>';
        $tr_detail .= '<td>'.$rss->fields['descr'].'</td>';
        $tr_detail .= '<td>'.$rss->fields['coa'].'</td>';
        $tr_detail .= '<td align="right">'.$this->format_money($base, $rss->fields['amount']).'</td>';
        $tr_detail .= '</tr>';

        $rss->MoveNext();
      }

      $tr_detail .= '     </tbody>
                        </table>
                      </td>
                    </tr>';

      }



        // add by man 
        $show_checkbox = '';

        if ($rs->fields['glstatus']==4) {
		$checked_disabled = in_array($approval_status, [1]) ? 'disabled' : '';
		if($rs->fields['is_posted'] != 't' && $rs->fields['alstatus'] === null ){
		 $show_checkbox = '<input type="checkbox" name="approval_checkbox[]" value="' . $rs->fields['gltid'] . '" ' . $checked_disabled . ' />';
		} else if ($rs->fields['total_reject'] > 0){
			$show_checkbox = 'tes';
		}
                            
	}else if ($rs->fields['glstatus'] == 1){
		 $checked_disabled = in_array($approval_status, [1]) ? 'disabled' : '';
                if($rs->fields['is_posted'] != 't' && $rs->fields['alstatus'] === null ){
                 $show_checkbox = '<input type="checkbox" name="approval_checkbox[]" value="' . $rs->fields['gltid'] . '" ' . $checked_disabled . ' />';
                }

          
        }

        $tpl->assignDynamic('row',array(
          'VNO'         			=> ++$no,
          'VTRANS'         			=> $rs->fields['gaadate'],
          'VDOCNO'         			=> $rs->fields['kode'],
          'VCASHBOOK'         		=> $rs->fields['pcbname'],
          'VDRAFT'         			=> $rs->fields['draftby'],
          'VFINAL'         			=> $rs->fields['finalby'],
          'VSTATUS'         		=> $status_text,
          'VBTNDETAIL'             => '&nbsp;'.$btn_detail,
          'VBTNPRN'         		=> '&nbsp;'.$btn_prn,
          //'TR_DETAIL'           => $tr_detail,
          'VDET'         	      => $nomer,
          'VAPPROVAL_STATUS' => $approval_text,
          'VCREATE_APPROVED'     => $rs->fields['al_create_time'] ? $rs->fields['al_create_time'] : '',
	  'VCHCEKBOX_APPROVE' => $show_checkbox,
	  'VTIPE_TRANSAKSI' => $rs->fields['tipe'],
	  'VKETERANGAN' => $rs->fields['descr'],
	  'VCOA' => $rs->fields['coa'],
	  'VAMOUNT' => $this->format_money($base, $rs->fields['amount']),
	  'VAPPROVE_NOTE' => $rs->fields['alnote'],
    'VBTL_APPROVE' => $btl_approve
        ));

	$nomer++;
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }

    $sql = "SELECT description,pcbid FROM petty_cash_book ORDER BY description";
    $rscb = $base->dbquery($sql);

    $sql_tipe = "SELECT 'Rekap','1' UNION ALL
                 SELECT 'Detail','2'";
    $rt       = $base->dbQuery($sql_tipe);
    $combo_tipe = $rt->getMenu2('tipe_laporan',$tipe_laporan,false,false,0,"class='textbox' id='tipe_laporan'");

    $show_hide_btn_petty_ar  = $this->show_hide_petty_ar($base);

    $tpl->assign('CHK_STYLE', $show_hide_btn_petty_ar  ? '<button class="btn btn-success" type="button" onclick="submitApprovalAjax(1)">Approve Yang dipilih</button>' : '"');
    
    $show_btn_btl_approve = $this->show_btn_btl_approve($base);

    $tpl->assign('CHK_STYLE_BTL', $show_btn_btl_approve ? '<button class="btn btn-update" type="button" onclick="submitBtlApprovalAjax(0)">Reject Approve Yang dipilih</button>' : '');



 
 		$tpl->assign(array(
			//'TITLE'						=>  $base->getLang('List Petty Cash Transaction'),
			'TITLE'						=>  $base->getLang('Daftar Transaksi Kas & Bank'), 
			'Tampil'					=>	$base->getLang('Tampil'),
			'NO'						=>	$base->getLang('No.'),
			'DOCNO'						=>	$base->getLang('NO. DOKUMEN'),
			//'DOCNO'						=>	$base->getLang('DOC.NO'),
			'CASHBOOK'					=>	$base->getLang('BUKU KAS'),
			//'CASHBOOK'					=>	$base->getLang('CASH BOOK'),
			'DRAFTEDBY'					=>	$base->getLang('DIBUKUKAN OLEH'),
			//'DRAFTEDBY'					=>	$base->getLang('DRAFTED BY'),
			'FINALBY'					=>	$base->getLang('FINASILASI OLEH'), 
			//'FINALBY'					=>	$base->getLang('FINAL BY'),
			'STATUS'					=>	$base->getLang('STATUS'),
			'TRANS'						=>	$base->getLang('TGL. TRANSAKSI'),
			//'TRANS'						=>	$base->getLang('TRANS DATE'),
			'FILTER'					=>	$base->getLang('FILTER'),
			'CBVALUE'					=>	$this->get_var('cashbook'),
			'DRAFTVALUE'				=>	$this->get_var('draft'),
			'FINALVALUE'				=>	$this->get_var('final'),
			'DOCNOVALUE'				=>	$this->get_var('docno'),
			'TGLS'						=> $startdate,
			'TGLE'						=> $enddate,
			'ACTION'					=>	"?mod=petty_cash&cmd=list&".MYSID,
      'CBOOK'           => $rscb->getMenu2('pcbid',$pcbid,true,false,false,''),
      'SELAPPROVED' => ($approval_filter == 'approved') ? 'selected' : '',
      'SELONPROSES' => ($approval_filter == 'onproses') ? 'selected' : '',
      'SELTIDAKADA' => ($approval_filter == 'tidakada') ? 'selected' : '',
      'VCOMBO_LAP'      => $combo_tipe,
      'DISPLAY' => ($tipe_laporan == 2) ? 'display:none' : '',
      
   
		));	
                $header_print = $this->temp_kop_surat($base);
            $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($is_excel != 't') ? $header_print : '',
        'header_excel' => ($is_excel == 't') ? $header_excel : '',
      
      ));
    // echo 'ini' . $status_hide_approval;exit;
    

    $this->tpl = $tpl;  
  }

  function sub_list_oldsss($base)/*{{{*/
  {
  
    $base->db->debug = true;
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
    /*
    $tpl->Assign('ONE',"<table><tr><td><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=finance_ap&cmd=register_invoice&".MYSID."')\" value=\"Add Supplier's Invoice\"></form></td></tr></table>");
    $tpl->parseConcat();
    */

    $urladd = "?mod=petty_cash&cmd=edit&__submenu=5";
    $key = strtolower($this->get_var('key')); 
    $sql = "
      SELECT format_id_date(gaa.trans_date) as gaadate, format_glcode(trans_date,gt.prefix_code,gaa.form_id,gaa.gltid) AS kode,
        co.description AS pcbname, p1.name_real AS draftby,
        (CASE WHEN glstatus=4 THEN p2.name_real END) AS finalby,
        get_list_status('petty_cash',gaa.glstatus,'{$urladd}&mystatus='||gaa.glstatus||'&gltid='||gaa.gltid||'&".MYSID."') as mystat
      
        FROM gl_trans gaa
        JOIN gl_transtype gt ON (gaa.gttid=gt.gttid)
        left join petty_cash_book co on gaa.reff_id=co.pcbid
        LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (gaa.create_id=p1.pid)
        LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (gaa.modify_id=p2.pid)
        WHERE gaa.gttid=51 {OWHERE}
        ORDER BY gaa.trans_date DESC
      ";
    $page = new complex_page();
    $page->complex_list['title'] = '<h2>List Petty Cash Transaction</h2>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Date','Doc. No', 'Cash Book','Drafted By','Final By','Status');
    //$page->complex_list['row_pkey'] = array('tid_po');
    $page->complex_list['pager_attributes']['row_cmds'] = array(
    );
    $page->complex_list['pager_attributes']['orderby']['gaadate']='y';
    $page->complex_list['pager_attributes']['orderby']['pcbname']='y';
    $page->complex_list['pager_attributes']['orderby']['mystat']='y';


    $page->complex_list['search_fields']['co.description'] = 'Cash Book';
    $page->complex_list['search_fields']['p1.name_real'] = 'DraftBy';
    $page->complex_list['search_fields']['p2.name_real'] = 'FinalBy';
    $page->complex_list['search_fields']['format_id_date(gaa.trans_date)'] = 'Trans. Date';
    $page->complex_list['search_fields']['format_glcode(trans_date,gt.prefix_code,gaa.form_id,gaa.gltid)'] = 'Doc. No';

    $page->complex_list['filter_fields'] = array(
      'glstatus@eq@2' => 'Draft',
      'glstatus@eq@4' => 'Final',
      'glstatus@neq@-1' => 'ALL',
    );

    $tpl2 =& $page->gen_complex_list($base,$base->db);

    //$tpl->assign('ONE','<div id="tableIn">');
    //$tpl->parseConcat();
    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();
    //$tpl->assign('ONE','</div>');
    //$tpl->parseConcat();

    $tpl->Assign('ONE','<table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Drafted&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Final&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_edit ($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    if($this->get_var('save') == 'del')
    {
      $gltid = $this->get_var('gltid',0);
      $sql = "SELECT reverse_journal_by_gltid($gltid)";
      $base->dbquery($sql);
      $this->tpl = $base->getMessagePage($base->getLang('Record Deleted.'));
      return;
    }
    elseif (($this->get_var('save','f') != 'f') && $this->get_var('save') != 'del')
    {
      $gltid = $this->get_var('gltid',0);
      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      //lock
      $sql = "SELECT * FROM gl_trans WHERE gltid=$gltid FOR UPDATE";
      $rs = $base->dbquery($sql);
      //check
      if ($rs->fields['glstatus'] == 4)
      {
        $base->db->rollbackTrans();die('Can not edit final transaction.');
      }

      $rec = array();
      $pcbid = $this->get_var('pcbid');
      $rec['gltid'] = $gltid;
      $rec['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
      $rec['gttid'] = 51;
      $rec['glstatus'] = intval($this->get_var('save'));
      $rec['description'] = $this->get_var('desc_header');//'Petty Cash Transaction' . $base->dbGetOne("SELECT ':'||description FROM petty_cash_book WHERE pcbid=$pcbid");
      if ($rec['glstatus'] != 4)
        $rec['create_id'] = $_SESSION['userdata']->pid;
      else
        $rec['create_id'] = $rs->fields['create_id'];
      $rec['modify_id'] = $_SESSION['userdata']->pid;
      $rec['modify_time'] = date('Y-m-d H:i');
      $rec['is_posted'] = 'f';
      $rec['reff_id'] = $this->get_var('pcbid');
      $rec['curr_rate'] = 1;
      $rec['gcid'] = 1;

      $sqli = array();

      $sqli[] = $base->db->getUpdateSQL($rs,$rec);
      //del detail
      $sqli[] = "DELETE FROM gl_transdetail WHERE gltid={$gltid}";

      $sql = "SELECT a.coaid,a.pccid,a.is_out FROM petty_cash_charge a";
      $rs = $base->dbquery($sql);
      $dbc = array();
      while (!$rs->EOF)
      {
        $dbc[$rs->fields['pccid']]['coaid'] = $rs->fields['coaid'];
        $dbc[$rs->fields['pccid']]['is_out'] = $rs->fields['is_out'];
        $rs->moveNext();
      }

      //
      $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
      $rs = $base->dbquery($sql);
      $numline= $this->get_var('numline',0);
      $pccids = $this->get_var('pccid',array());
      $dccids = $this->get_var('dccid',array());
      $btypes = $this->get_var('btype',array());
      $debets = $this->get_var('debet',array());
      $credits = $this->get_var('credit',array());
      $detailnotes = $this->get_var('detailnote',array());
      $totd = $totc = 0;
      for ($i=0; $i<$numline; $i++)
      {
        unset($rec['coid']);
        unset($rec['coaid']);

        if (floatval($debets[$i]) == 0 &&  floatval($credits[$i]) == 0)
        {
          continue;
        }

        $rec['gttid_type'] = 1;
        $rec['debet'] = 0;
        $rec['credit'] = 0;
        $pccid = intval(str_replace('#','',$pccids[$i]));
        $rec['other_id'] = $pccid;
        if ($pccid < 0 || $pccid == 999999999)
        {
          $coid = intval($btypes[$i]);
          $rec['coid'] = $coid;
          $sql = "SELECT reffid FROM company0 a WHERE a.coid={$rec['coid']}";
          $rec['coaid'] = $base->dbGetOne($sql);
        }
        else
        {
          $rec['coaid'] = $dbc[$pccid]['coaid'];
        }
        //
        if ($dbc[$pccid]['is_out'] == 't')
        {
          $rec['debet'] = $debets[$i];
          $totd += $rec['debet'];
        }
        else
        {
          $rec['credit'] = $credits[$i];
          $totc += $rec['credit'];
        }
        $rec['detailnote'] = $detailnotes[$i];
        $rec['dccid'] = $dccids[$i] ? $dccids[$i] : NULL;
        //
        $sqli[] = $base->db->getInsertSQL($rs,$rec);
      }

      //
      unset($rec['coid']);
      unset($rec['dccid']);
      $rec['debet'] = 0;
      $rec['credit'] = 0;
      $rec['gttid_type'] = 2;
      $sql = "SELECT coaid,description FROM petty_cash_book WHERE pcbid={$rec['reff_id']}";
      $rst = $base->dbquery($sql);
      $rec['coaid'] = $rst->fields['coaid'];
      $rec['other_text'] = $rst->fields['description'];
      $rec['detailnote'] = $rec['description'];
      $diff = $totd - $totc;
      if ($diff > 0)
      {
        $rec['credit'] = $diff;
      }
      else
      {
        $rec['debet'] = $diff*-1;
      }
      $sqli[] = $base->db->getInsertSQL($rs,$rec);
      //
      if ($rec['glstatus'] == 4)
      {
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=$gltid";
      }

      //executes ...
      //$this->myprint_r($sqli);$base->db->rollbackTrans();exit;
      $ret = $base->array_execute($sqli);
      if ($ret == '')
      {
        $base->db->commitTrans();
        echo "<script>
		alert('Transaction OK.');
		if (window.confirm('Print Voucher Kas Masuk / Kas Keluar ?'))
                  window.open('print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash&print=yes&bpbid=0&gltid=".$gltid."&".MYSID."', 'print_detail', 'status=1, toolbar=0, scrollbars=1, width=800, height=600');
		location.replace('?mod=petty_cash&cmd=edit&gltid=$gltid&".MYSID."');
	      </script>";
        exit;
      }
      else
      {
        $base->db->rollbackTrans();
        $err = '<font color=red>'.$ret.'</font>';
      }
    }

    $tpl = $base->_get_tpl('petty_cash_edit.html');
    $tpl->defineDynamicBlock(array('row'));

    $rec = array();
    $rec['DEBO'] = '';
    $rec['CREO'] = '';

    $modname= 'Edit Petty Cash';

    //query old values
    $gltid = $this->get_var('gltid');
    $sql = "SELECT aa.glstatus,format_glcode(aa.trans_date,c.prefix_code,aa.form_id,aa.gltid) AS glcode, format_id_date(aa.trans_date) AS mydate,
      p1.name_real AS draftby,
      (CASE WHEN glstatus=4 THEN p2.name_real END) AS finalby,
      pcc.is_out, 
      --al.alstatus,
      a.* FROM gl_trans aa, gl_transtype c ,gl_transdetail a
      LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
      LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
      LEFT JOIN petty_cash_charge pcc ON (other_id=pccid)
      --INNER JOIN approval_log al ON al.ref_id = a.gltid AND al.altype = 26
      WHERE aa.gltid=a.gltid AND a.gltid=$gltid AND aa.gttid=c.gttid AND aa.gttid=51 order by gltdid asc";
    $rs = $base->dbquery($sql);
    $glcode = $rs->fields['glcode'];
    $dby = $rs->fields['draftby'];
    $fby = $rs->fields['finalby'];
    $glstatus = $rs->fields['glstatus'];
    //$alstatus = $rs->fields['alstatus'];
  
    if ($rs->fields['glstatus'] == 4 & $rs->fields['is_posted'] == 't' ) {
      $status_approved = 't';
    }

    if ($glstatus == 2)
    {
      $mydel = 'none';
      $mydel0 = '';
      $mysave = '';
    }
    else
    {
      $mydel = '';
      $mysave = 'none';
    }

    if ($this->get_var('save') == '') // first time
    {
      $this->Q['pcbid'] = $rs->fields['reff_id'];
      $this->Q['trans_date'] = $rs->fields['mydate'];
      $this->Q['numline'] = $rs->recordCount() - 1;
    }

    while (!$rs->EOF)
    {
      if ($rs->fields['gttid_type'] == 2) 
      {
          $jmltot = $rs->fields['debet'] - $rs->fields['credit'];
          $rs->moveNext();
          continue;
      }

      if ($this->get_var('save') == '') // first time
      {
        $this->Q['detailnote'][] = $rs->fields['detailnote'];
        $this->Q['debet'][] = $rs->fields['debet'];
        $this->Q['credit'][] = $rs->fields['credit'];
        $addt = '';
        if ($rs->fields['is_out'] != 't') $addt = '#'; //hack
        $this->Q['pccid'][] = $rs->fields['other_id'] . $addt;
        $this->Q['dccid'][] = $rs->fields['dccid'];
        $this->Q['btype'][] = $rs->fields['coid'];
      }

      $rs->moveNext();
    }
    //$this->myprint_r($this->Q);

    /*if ($glstatus == 2)
      $this->Q['numline'] += 3;*/

    //
    $sql = "SELECT description,pcbid FROM petty_cash_book ORDER BY description";
    $rscb = $base->dbquery($sql);
    $rec['pcbid'] = $this->get_var('pcbid',1);
    $rec['CBOOK'] =  $rscb->getMenu2('pcbid',$rec['pcbid'],'0',false,false,'onChange="frm.submit();"');
    $rec['trans_date'] = $this->get_var('trans_date',date('d-m-Y'));
    //saldo
    $sql = "SELECT SUM(debet-credit) AS saldo
      FROM gl_transdetail a , petty_cash_book b
      WHERE DATE(a.trans_date) <= '{$rec['trans_date']}' AND a.gttid=51
      AND a.coaid=b.coaid AND a.reff_id=b.pcbid AND b.pcbid={$rec['pcbid']}
    AND a.gttid_type=2
    ";
    $saldo = floatval($base->dbGetOne($sql));
    //echo "INI: $saldo $jmltot";
    $rec['SALDO'] = $saldo - $jmltot;

    //$this->my_print_r($this->P);

    $rec['numline'] = $this->get_var('numline',7);
    if ($this->get_var('real_addline') == 'yes')
       $rec['numline'] += 3;

    $gltdid = $this->get_var('gltdid',array());
    $debet = $this->get_var('debet',array());
    $credit = $this->get_var('credit',array());
    $detailnote = $this->get_var('detailnote',array());
    $real_addline = $this->get_var('real_addline');
    $pccid = $this->get_var('pccid',array());
    $dccid = $this->get_var('dccid',array());
    $btype = $this->get_var('btype',array());

    $sql = "SELECT x.* FROM(
                SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as is_out
                ,a.pccid||(CASE WHEN a.is_out=true THEN '' else '#' END) as pccid
                FROM petty_cash_charge a
                INNER JOIN gl_coa gc ON gc.coaid = a.coaid
                WHERE a.is_aktif = 't' AND gc.is_valid IS TRUE AND gc.is_del IS NOT TRUE
                UNION ALL
                SELECT a.description||(CASE WHEN a.is_out=true THEN ' (cash out)' else ' (cash in)' END) as is_out
                ,a.pccid||(CASE WHEN a.is_out=true THEN '' else '#' END) as pccid
                FROM petty_cash_charge a
                WHERE a.pccid in (-1,-2)
        ) x
        ORDER BY x.is_out DESC,x.pccid";
    $rst = $base->dbquery($sql);
    //
    $sql = "SELECT a.coname,a.coid FROM company0 a
    JOIN gl_coa b ON (a.reffid=b.coaid)
    WHERE is_bank='t' ORDER BY coname";
    $rsbank = $base->dbquery($sql);

    $sqlcc = "SELECT dcccode || ' ' || dccname, dccid FROM dept_cost_center ORDER BY dcccode";
    $rscc = $base->dbquery($sqlcc);

    $status = $base->dbGetOne("SELECT alstatus FROM approval_log al WHERE altype=26 AND ref_id={$gltid}");
    $status_history = 'f';
    if ($status == 1) {
      $status_history = 't';
    }

    //echo 'INI STATUS'. $status_history;

    for($i=0; $i<$rec['numline']; $i++)
    {
      if ($pccid[$i] == '') $pccid[$i] = '-1';
      $rst->moveFirst();
      $ctype = $rst->getMenu2('pccid['.$i.']',$pccid[$i],true,false,1,'id="combobox'.$i.'" class="combobox" onChange="update_type(this.value,'.$i.')" '); // joko tambahin str_replace
      //
      $rsbank->moveFirst();
      $cbtype = $rsbank->getMenu2('btype['.$i.']',$btype[$i],'0',false);

      if ($dccid[$i] == '') $dccid[$i] = '-1';
      $rscc->moveFirst();

      $ccost = $rscc->getMenu2('dccid['.$i.']', $dccid[$i], true, false, 1, 'class="textbox" id="dccid'.$i.'"');

      $tpl->assignDynamic('row',array(
        'DEBO' => '',
        'DEBO' => '',
        'GLTDID' => $i,
        'DEB' => str_replace('.00','',$debet[$i]),
        'CRE' => str_replace('.00','',$credit[$i]),
        'COANAME' => $cbtype,
        'DESC' => $detailnote[$i],
        'trtype' => $ctype,
        'trcost' => $ccost,
        ));
      $tpl->parseConcatDynamic('row');
    }

    $rec['trtype'] = $rst->getMenu2('pccid',$rec['pccid'],'0',false,false,'onChange="frm.submit();"');
    $rec['trcost'] = $rscc->getMenu2('dccid', $rec['dccid'], true, false, false, 'class="textbox" id="dccid'.$i.'"');

    $tpl->assign($rec);

    $sql  = "
      SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
			al.alnote, al.alstatus, p.name_real
			FROM approval_log al, person p
      WHERE al.alby=p.pid AND al.altype=26 AND ref_id={$gltid} ";
    $rs = $base->dbQuery($sql);

    // total_approve
    $approve_log = 0;
    // approval log
    $tpl->defineDynamicBlock('log');

    if ($rs->EOF) $tpl->assign('log', '');
      while(!$rs->EOF)
      {
        $approve_log++;
        $tpl->assignDynamic('log', array(
        'log_date'  => $rs->fields['aldate'],
        'log_note'  => $rs->fields['alnote'],
        'log_by'    => $rs->fields['name_real'],
        'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected',
        ));
        $tpl->parseConcatDynamic('log');
        $rs->moveNext();
    }


    $tpl->defineDynamicBlock(array('approval'));
    $tpl->Assign('approval','');

    $cek_last_approve = $base->dbgetone("SELECT al.alstatus
FROM approval_log al
JOIN (
    SELECT ref_id, MAX(alid) AS last_id
    FROM approval_log
    WHERE altype = 26
    GROUP BY ref_id
) x ON x.last_id = al.alid WHERE al.ref_id = {$gltid}");
    if($approve_log > 0){
	    if($cek_last_approve == '1'){
		    $css_approve = '';
		    $css_form_approve =  '';
		    $css_hide_btn_approve = 'display:none;';
	    }else{
	    	$css_approve = 'display:none;';
	    }
   }else{
   	$css_approve = '';
	$css_form_approve = '';
   }
    $tpl->Assign(array(
      'OPS' => $modname,
      'DOCID' => $glcode,
      'CMD' => 'edit',
      'MAP' => '',
      'BALANCE' => 0,
      'ERR' => $err,
      'MYSAVE' => $mysave,
      'MYDEL' => $mydel,
      'MYDEL0' => $mydel0,
      'ALERT' => 'update_type_all();',
      'DBY' => $dby,
      'FBY' => $fby,
      'gltid' => $gltid,
			'desc_header'=> $base->dbGetOne("SELECT description FROM gl_trans WHERE gltid = $gltid"),
      'SID' => MYSID,
      'CURRENT_DATE' => date('d-m-Y'),
      'DISP'	 => ($status_approved == 't') ? 'display:none' : '',
      'DISP2'	 => $css_form_approve,
      'VBTN_DELETE' => ($approve_log == 0) ? '<input class="btn btn-default" type=button name="savenow5" value=" HAPUS " onCLick="chek_values(5);" style="display:{MYDEL0}">' : '',
      'DISP_APPROVE' => $css_approve,
      'HIDE_BTN_APPROVE' => $css_hide_btn_approve
      //'' => $,
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_setup_type($base){
   if ($_SESSION['userdata']->pid==1) $base->db->debug=true; 
    $tpl = $base->_get_tpl('petty_list_setup.html');
    $tpl->defineDynamicBlock(array('row'));
	$coa		= strtoupper ($this->get_var('coa'));
	$desc		= strtoupper ($this->get_var('desc'));
	$filter		= $this->get_var('filter');
	$status         = $this->get_var('status');
	
	if ($coa !=""){$addc	= "AND coacode||' '||coaname LIKE '%$coa%'";}
	if ($desc !=""){$addd	= "AND upper(gt.description) LIKE upper('%$desc%')";}
	if ($filter !=""){$adde	= "AND gt.is_out  is $filter";}
	if ($status !=""){$adds = "AND gt.is_aktif  is $status";}

    $urladd = "?mod=petty_cash&cmd=edit_type&__submenu=5".MYSID;
    $urldel = "?mod=petty_cash&cmd=del_type&__submenu=5".MYSID;
    $urlaktif = "?mod=petty_cash&cmd=aktif_type&__submenu=5".MYSID;
    $cek_transaksi =
    $sql = "SELECT gt.description,gt.pccid,
      (case when gt.is_out='t' THEN 'CASH OUT' ELSE 'CASH IN' END) AS tipe,
      coacode||' '||coaname AS coa,
      '<a href=\"{$urladd}&pccid='||pccid||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
        || ' &nbsp; ' ||
      '<a href=\"#\" onClick=\"if (confirm(''Delete this Type ?''))location.replace(''{$urldel}&pccid='||pccid||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>'
        || ' &nbsp; ' ||
      '<a href=\"#\" onClick=\"if (confirm(''Active / Non Active this Type ?''))location.replace(''{$urlaktif}&pccid='||pccid||'''); \"><img border=\"0\" src=\"images/ceklist.gif\" title=\"Aktif / Non Aktif\"></a>' 
        as stat, gt.is_aktif
        FROM petty_cash_charge gt 
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE pccid NOT IN (-1,-2) AND pccid<>999999999
		$addc $addd $adde $adds
        ORDER BY gt.is_out,gt.description
      ";
//echo "<pre>".$sql."</pre>";


	if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
		
	$p = new TeraNavbar($base,'row');
  $p->show_page_num = false;
	$maxnum = 100;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row','tidak ada data');
	}
	$no = 1+$arr['row']*$maxnum;
	
	if($rs->EOF){
			$tpl ->assign("row","<tr><td colspan='5'>tidak ada data</td></tr>");
	} else {
		while (!$rs->EOF) {
      if ($rs->fields['is_aktif'] != 't') $warna = 'style="background: #FFCCCC;"';
      else $warna = '';

      $edit = "<a href=\"{$urladd}&pccid=".$rs->fields['pccid']."\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>";
//      $cek_transaksi = $base->dbGetone("SELECT count(gltdid) FROM gl_transdetail WHERE gttid=51 AND other_id=".$rs->fields['pccid']." LIMIT 1");
//      if($cek_transaksi > 0){
      	$btn_status = "<a href=\"#\" onClick=\"if (confirm('Active / Non Active this Type ?'))location.replace('{$urlaktif}&pccid=".$rs->fields['pccid']."'); \"><img border=\"0\" src=\"images/ceklist.gif\" title=\"Aktif / Non Aktif\"></a>";
//      }
//      else{
//      	$btn_status = "<a href=\"#\" onClick=\"if (confirm('Delete this Type ?'))location.replace('{$urldel}&pccid=".$rs->fields['pccid']."'); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>";
//      }
			$tpl->assignDynamic('row',array(
				"VNO"			=> $no++,
				"VDESC"			=> $rs->fields['description'],
				"VTYPE"			=> $rs->fields['tipe'],
				"VCOA"			=> $rs->fields['coa'],
//				"VAKSI"			=> $rs->fields['stat'],
				"VCOL"      => $warna,
				"VAKSI"                 => $edit.' '.$btn_status,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
	}
 		$tpl->assign(array(
			'TITLE'						=>  $base->getLang('SETTING TIPE TRANSAKSI KAS BANK'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'NO'						=>	$base->getLang('No.'),
			'COA'						=>	$base->getLang('C.O.A'),
			'DESC'						=>	$base->getLang('Keterangan'),
			'TYPE'						=>	$base->getLang('Type'),
			'STATUS'					=>	$base->getLang('STATUS'),
			'FILTER'					=>	$base->getLang('FILTER'),
			'COAVALUE'					=>	$this->get_var('coa'),
			'DESCVALUE'					=>	$this->get_var('desc'),
			'TIPEVALUE'					=>	$this->get_var('tipe'),
			'SID'						=> MYSID,
			'AKSI'						=> $base->getLang('ACTION'),
			'ACTION'					=>	"?mod=petty_cash&cmd=setup_type&".MYSID,
			'CHK1'						=> $filter=='' ? 'selected="selected"' :'',
			'CHK2'                                          => $filter=='false' ? 'selected="selected"' :'',
			'CHK3'                                          => $filter=='true' ? 'selected="selected"' :'',
			'CHK_STATUS1'                                   => $status=='' ? 'selected="selected"' :'',
                        'CHK_STATUS2'                                   => $status=='true' ? 'selected="selected"' :'',
                        'CHK_STATUS3'                                   => $status=='false' ? 'selected="selected"' :'',

		));	
    $this->tpl = $tpl;
  }

  function sub_aktif_type ($base)/*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

    $base->kcfg['soft_error'] = true;

    $pccid = intval($this->get_var('pccid'));
    $pid = $_SESSION['userdata']->pid;

    $sql = "UPDATE petty_cash_charge SET is_aktif = (CASE WHEN is_aktif = TRUE THEN FALSE ELSE TRUE END), modify_id = $pid, modify_time = NOW() WHERE pccid = ".$pccid;
    $ret = $base->dbquery($sql);

    if ($base->db->debug)
    {
      $base->db->RollbackTrans();
      die("DEBUG");
    }

    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->RollbackTrans();
        return;
    }
    else
    {
      $base->db->CommitTrans();
      echo "<script>alert('Process Successful.');location.replace('?mod=petty_cash&cmd=setup_type&".MYSID."');</script>";
      return;
    }

  }/*}}}*/
  
  function sub_setup_type_olds ($base)/*{{{*/
  {
    //$base->db->debug = true;
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',"<table><tr><td><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=petty_cash&cmd=new_type&".MYSID."')\" value=\"Add Transaction Type\"></form></td></tr></table>");
    $tpl->parseConcat();

    $urladd = "?mod=petty_cash&cmd=edit_type&__submenu=5".MYSID;
    $urldel = "?mod=petty_cash&cmd=del_type&__submenu=5".MYSID;
    $key = strtolower($this->get_var('key')); 
    $sql = "SELECT gt.description,
      (case when gt.is_out='t' THEN 'CASH OUT' ELSE 'CASH IN' END) AS tipe,
      coacode||' '||coaname AS coa,
      '<a href=\"{$urladd}&pccid='||pccid||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
        || ' &nbsp; ' ||
      '<a href=\"#\" onClick=\"if (confirm(\'Delete this Type ?\'))location.replace(\'{$urldel}&pccid='||pccid||'\'); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
        as stat
        FROM petty_cash_charge gt 
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE pccid<>-1 AND pccid<>999999999 {OWHERE}
        ORDER BY gt.is_out,gt.description
      ";
    $page = new complex_page();
    $page->complex_list['title'] = '<h2>Setup Petty Cash Transaction Type</h2>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Description','Type', 'C.O.A','Action');
    //$page->complex_list['row_pkey'] = array('tid_po');
    $page->complex_list['pager_attributes']['row_cmds'] = array(
    );
    $page->complex_list['pager_attributes']['orderby']['description']='y';
    $page->complex_list['pager_attributes']['orderby']['coa']='y';
    $page->complex_list['pager_attributes']['orderby']['tipe']='y';


    $page->complex_list['search_fields']['(coacode||coaname)'] = 'C.O.A';
    $page->complex_list['search_fields']['gt.description'] = 'Description';
    $page->complex_list['search_fields']['(case when gt.is_out=\'t\' THEN \'CASH OUT\' ELSE \'CASH IN\' END)'] = 'Tipe';

    $page->complex_list['filter_fields'] = array(
      'is_out@neq@-1' => 'ALL',
      'is_out@eq@false' => 'Cash In',
      'is_out@eq@true' => 'Cash Out',
    );

    $tpl2 =& $page->gen_complex_list($base,$base->db);

    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();

    /*

    $tpl->Assign('ONE','<table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Drafted&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Final&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    */
    $this->tpl = $tpl;


  }/*}}}*/

  function sub_edit_type ($base)/*{{{*/
  {
    $pccid = $this->get_var('pccid');
    
    $tpl = $base->_get_tpl('edit_type_petty_cash.html');

    //bila data sudah ada transaksi maka coaid tidak bisa diganti
    $sql = "SELECT gltdid,coaid FROM gl_trans a, gl_transdetail b
      WHERE a.gttid=51 AND a.gltid=b.gltid AND b.other_id=$pccid
      LIMIT 1";
    $rs = $base->dbquery($sql);
    if ($rs->fields['gltdid'] != '')
    {
      die("Anda tidak bisa edit tipe transaksi yang sudah ada jurnalnya.");
      $this->tpl = $base->getMessagePage($base->getLang('<b><font color=red>Anda tidak bisa edit tipe transaksi yang sudah ada jurnalnya.</font></b>')."<br>". $base->kcfg['backh']);
      return $tpl;
    }

    $rs = $base->dbquery("SELECT * FROM petty_cash_charge WHERE pccid=".$pccid);

    $rs_coa = $base->dbQuery("select coacode|| ' '||coaname,coaid from gl_coa WHERE (coacode > '400000' AND allow_post='t') OR use_petty_cash='t' ORDER BY coacode");

    $rs_tipe = $base->dbQuery("SELECT 'CASH OUT','t' UNION SELECT 'CASH IN','f'");

    $tpl->assign(array(
      'cb_coa' => $rs_coa->GetMenu2('coaid',$rs->fields['coaid'],true,false,1,'id="coaid"'),
      'cb_tipe' => $rs_tipe->GetMenu2('is_out',$rs->fields['is_out'],true,false,1,'id="is_out"'),
      'pccid' => $rs->fields['pccid'],
      'description' => $rs->fields['description']
    ));
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_act_edit_type ($base)/*{{{*/
  {
    $pccid = intval($this->get_var('pccid'));
    #$base->db->debug = true;
    $base->kcfg['sotf_error'] = true;
    $base->db->beginTrans();
    $sql = "SELECT * FROM petty_cash_charge WHERE pccid=$pccid FOR UPDATE";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
        echo "<font color=red>ERROR: Data tidak ditemukan</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_type($base);
    }
    $rec = $this->P;
    $rec['pccid'] = $pccid;
    //print_r($rec);
    //bila coaid nya berubah, ga bisa

    if ((($rs->fields['coaid'] != $rec['coaid']) || ($rs->fields['is_out'] != $rec['is_out']))&& $rs->fields['coaid']!='' )
    {
      $sql = "SELECT gltdid FROM gl_transdetail WHERE gttid=51 AND other_id=$pccid AND coaid={$rs->fields['coaid']} LIMIT 1";
      $rsc = $base->dbquery($sql);
      if (!$rsc->EOF)
      {
        echo "<font color=red>ERROR: Data Transaksi sudah ada di database dan tidak bisa di ubah</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_type($base);
      }
    }

    $sqlu = $base->db->getUpdateSQL($rs,$rec);
    $ret = $base->dbquery($sqlu);
    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_type($base);
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Saved.');location.replace('?mod=petty_cash&cmd=setup_type&".MYSID."');</script>";
      return;
    }
  }/*}}}*/

  function sub_new_type($base)
  {
    $tpl = $base->_get_tpl('petty_cash_new.html');

    $rs_tipe = $base->dbQuery("SELECT 'CASH IN','f' UNION ALL SELECT  'CASH OUT','t'");
    $cbtipe = $rs_tipe->getMenu2('is_out',$is_out,true,false,0,'class="texbox" id="is_out"');

    $rs_coa = $base->dbQuery("SELECT coacode || ' ' || coaname,coaid FROM gl_coa WHERE 1=1 AND allow_post = 't' AND use_petty_cash = 't' ORDER BY coacode");
    $cbcoa = $rs_coa->getMenu2('coaid',$coaid,true,false,0,'class="texbox" id="coaid" required=""');

    $tpl->assign(array(
      'CBTIPE' => $cbtipe,
      'CBCOA' => $cbcoa,
    ));


    $this->tpl = $tpl;
  }

  function sub_new_type_old ($base)/*{{{*/
  {
    //global
    $tpl0 = $base->_get_tpl('one_var.html');

    //INIT ADD
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'bank','add');
    $ag->modval['add']['fieldNotNull'] = 'f[]=description&f[]=is_out';
    $ag->modval['add']['title'] = 'PENGAJUAN TRANSAKSI BARU';
    $ag->modval['add']['fieldTitle'] = 'f[]=Keterangan&f[]=Tipe&f[]=C.O.A';
    $ag->modval['add']['lookup_sql'] = 'f[2]=select coacode||\' \'||coaname,coaid from gl_coa WHERE (coacode > \'400000\' AND allow_post=\'t\') OR use_petty_cash=\'t\' ORDER BY coacode&f[1]=SELECT \'CASH OUT\',\'t\' UNION SELECT \'CASH IN\',\'f\'';
    $ag->modval['add']['sql'] = "SELECT description,is_out,coaid FROM petty_cash_charge WHERE 1=2";
    $ag->modval['add']['act_url'] = "?mod=petty_cash&cmd=act_new_type&".MYSID;

    //$this->myprint_r($ag);
    $ag->do_add($base);

    //title ngga usah, udah di script
    $tpl0->assign('ONE',$ag->tpl,'template');
    $tpl0->parseConcat();

    $this->tpl = $tpl0;

  }/*}}}*/

  function sub_act_new_type ($base)/*{{{*/
  {
    $base->kcfg['sotf_error'] = true;
    $base->db->beginTrans();
    $sql = "SELECT * FROM petty_cash_charge WHERE 1=2";
    $rs = $base->dbquery($sql);
    $rec = $this->P;
    //$rec['pccid'] = $pccid;
    //print_r($rec);
    //bila coaid nya berubah, ga bisa

    $sqlu = $base->db->getInsertSQL($rs,$rec);
    $ret = $base->dbquery($sqlu);
    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return $this->sub_new_type($base);
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Saved.');location.replace('?mod=petty_cash&cmd=setup_type&".MYSID."');</script>";
      return;
    }
  }/*}}}*/

  function sub_del_type ($base)/*{{{*/
  {
    $pccid = intval($this->get_var('pccid'));

    $base->db->beginTrans();
    $base->kcfg['soft_error'] = true;
    $base->dbquery("SELECT * FROM petty_cash_charge WHERE pccid=$pccid FOR UPDATE");
    //check dulu
    $sql = "SELECT gltdid FROM gl_transdetail WHERE gttid=51 AND other_id=$pccid LIMIT 1";
    $rsc = $base->dbquery($sql);
    if (!$rsc->EOF)
    {
      echo "<font color=red>ERROR: Data Transaksi sudah ada di database dan tidak bisa di hapus</font>";
      $base->db->rollbackTrans();
      return;
    }

    $sql = "DELETE FROM petty_cash_charge WHERE pccid=$pccid";
    $ret = $base->dbquery($sql);
    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return;
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Deleted.');location.replace('?mod=petty_cash&cmd=setup_type&".MYSID."');</script>";
      return;
    }

  }/*}}}*/

  function sub_report ($base)/*{{{*/
  {
    //if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

    $print = $this->get_var('print');
    $xls = $this->get_var('xls');
    $pcbid = $this->get_var('pcbid');
    $pccid = $this->get_var('pccid');
    $glstatus = $this->get_var('glstatus', 4);
    $jenis_report = $this->get_var('jenis_report');
    $gttid = $this->get_var('gttid');
    $pid = $this->get_var('pid');
    $from = $this->get_var('tgl1',date('d-m-Y'));
    $to = $this->get_var('tgl2',date('d-m-Y'));


    set_time_limit(0);
    $sql = "set statement_timeout=0";
    $base->dbquery($sql);

    //B: use_db_mirror
    $this->_check_use_db_mirror($base);
    if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
    $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

    $base->dbQuery("set statement_timeout=0"); // no timeout
    $base->dbQuery("set work_mem to '1GB'"); // set work memory
    }
    //E: use_db_mirror

    // if ($_SESSION['userdata']->pid==1) $base->db->debug = true;


    //XLS ATAU HTML ?
    if ($xls == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=petty_cash_report_'.$pcbid.'_'.$from.'-'.$to.'.xls');

      if ($jenis_report == 2)
        $tpl = $base->_get_tpl('petty_cash_report_xls.html');
      else
        $tpl = $base->_get_tpl('print_report_petty_cash.html');

      // CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);
      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');

      $this->no_format_money = true;
    }
    elseif($print=='yes')
      $tpl = $base->_get_tpl('print_report_petty_cash.html');
   else
      $tpl = $base->_get_tpl('petty_cash_report.html');

    $sql = "SELECT description,pcbid FROM petty_cash_book ORDER BY description";
    $rsb = $base->dbquery($sql);
    //
    $sql = "SELECT 'ALL',-1 UNION SELECT 'FINAL',4 UNION SELECT 'DRAFT',2";
    $rst = $base->dbquery($sql);
	
    $sql = "(SELECT 'ALL' as description,-2 as pccid) UNION ALL (SELECT description,pccid FROM petty_cash_charge ORDER BY description)";
    $rstype = $base->dbquery($sql);
    //
	
    if ($glstatus != -1)
    {
      $addsql = " AND d.glstatus=$glstatus";
	 #$addsql2 = " AND d.glstatus=$glstatus";
      $addsql2 = ($glstatus=='4') ? " AND d.is_posted='t'" : " AND d.is_posted='f'";
    }
	
	if($pccid != -2)
	{
      $addsql .= " AND a.other_id=$pccid";
	  $addsql2 .= " AND 1=2 ";
	}

    if ($gttid) {
      $addsql = " AND d.gttid = ".$gttid;
      $addsql2 = " AND d.gttid = ".$gttid;
    }

    if ($pid) {
      $addsql = " AND d.create_id = ".$pid;
      $addsql2 = " AND d.create_id = ".$pid;
    }

    $sqlj = "SELECT 'Detail' AS name, 1 AS id UNION
            SELECT 'Rekap' AS name, 2
            ORDER BY id";
    $rsj = $base->dbQuery($sqlj);

    $sqltt = "SELECT typename, gttid FROM gl_transtype ORDER BY typename";
    $rstt = $base->dbQuery($sqltt);

    $sqlui = "SELECT name_real, pid FROM person WHERE pid < 2 AND pid <> 0 ORDER BY name_real";
    $rsui = $base->dbQuery($sqlui);

    $this->_infors($base, $tpl);
    $tpl->Assign(array(
      'cb'        => $rsb->getMenu2('pcbid',$pcbid,false,false,0,'class="texbox" id="pcbid"'),
      'st'        => $rst->getMenu2('glstatus',$glstatus,false,false,0,'id="glstatus"'),
	     'CBTYPE'     => $rstype->getMenu2('pccid',$pccid,false,false,0,'id="pccid"'),
      'from'      => $from,
      'to'        => $to,
      'cbname'    => $pcbname,
      'VDATE'     => date('d-m-Y'),
      'TTD_NAME1' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
      'TTD_NAME2' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kepala_akunting'"),
      'TTD_NAME3' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ar_nama_keuangan'"),
      'CBJENIS'   => $rsj->getMenu2('jenis_report', $jenis_report, false, false, 0, 'class="jenis_report" id="jenis_report"'),
      'HIDEREKAP' => $jenis_report == 2 ? 'hidden' : '',
      'CBTIPET'   => $rstt->getMenu2('gttid', $gttid, true, false, 0, 'class=textbox id="gttid" style="width:250px"'),
      'CBUSERI'   => $rsui->getMenu2('pid', $pid, true, false, 0, 'class=textbox id="pid" style="width:250px"'),
    ));


    if ($pcbid == '')
    {
      $tpl->defineDynamicBlock(array('lst'));
      $tpl->Assign('lst','');
      $this->tpl = $tpl;return;
    }

    $tpl->defineDynamicBlock(array('row'));

    $sql = "SELECT description FROM petty_cash_book WHERE pcbid=$pcbid";
    $pcbname = $base->dbGetOne($sql);
    $tpl->Assign(array(
      'cbname' => $pcbname,
    ));

    /*$sql = "SELECT SUM(debet-credit) 
      FROM gl_transdetail a, petty_cash_book b, gl_trans d
      WHERE a.gttid=51 AND a.reff_id=b.pcbid AND a.coaid=b.coaid AND a.gltid=d.gltid
      AND DATE(d.trans_date) < '$from' AND b.pcbid=$pcbid $addsql
      AND a.gttid_type=2";
 
    $sql = "SELECT SUM(debet-credit) 
	  FROM gl_transdetail a, petty_cash_book b, gl_trans d
	  WHERE a.coaid=b.coaid AND a.gltid=d.gltid
		  AND DATE(a.trans_date) < '$from' AND (a.coaid = (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid) ) $addsql
			 ";
	//echo '<pre>'.$sql.'</pre>';
    $bal = $base->dbGetOne($sql);*/
	$sql2 = "SELECT sum(debet-credit) 
              FROM gl_transdetail a, petty_cash_book b, gl_trans d
              WHERE a.coaid=b.coaid AND a.gltid=d.gltid $addsql2 AND DATE(d.trans_date) < '$from' AND b.pcbid='$pcbid'";
    $bal = $base->dbGetOne($sql2);
	$print ="<img onClick='print_voucher();' style='cursor: pointer;' src='images/icon/bubble-jet-printer-icon.png' title='Print Selected Voucher'>";
	$cek_print = '<input id="chk_all_vcr" name="chk_all_vcr" type="checkbox" onclick="check_voucher(1);" value="0">';
    //
    $tpl->assignDynamic('row',array(
      'tgl' => '',
			'vno' => '',
      'docno' => '',
      'tipe' => '',
      'descr' => '',
      'coa' => '',
      'draft' => '',
      'final' => '',
      'approve' => '',
      'status' => '',
      'amount' => '',
      'print_voucher' => $print,
      'cek_voucher' => $cek_print,
      'bal' => $this->format_money($base,$bal),
      'HIDEREKAP' => $jenis_report == 2 ? 'hidden' : '',
    ));
    $tpl->parseConcatDynamic('row');
    //
    $sql = "SELECT format_id_date(d.trans_date) AS tgl, 
				  format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS docno,
				  e.description AS tipe, a.detailnote AS descr, format_coa(f.coacode,f.coaname) AS coa,
				  p1.name_real AS draft,
				  (CASE WHEN glstatus=4 THEN p2.name_real END) AS final,
				  (CASE WHEN glstatus=4 THEN 'Final' ELSE 'Draft' END) AS status,
				  (debet-credit) AS amount,'' as reff_name
			  FROM gl_transdetail a
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
				  , petty_cash_book b, gl_transtype c, gl_trans d,
					petty_cash_charge e, gl_coa f
			  WHERE a.gttid=51 AND a.gttid_type=1 AND a.reff_id=b.pcbid AND a.coaid=f.coaid
				  AND a.gttid=c.gttid AND a.gltid=d.gltid AND a.other_id=e.pccid 
				  AND DATE(d.trans_date) BETWEEN '$from' AND '$to' AND b.pcbid=$pcbid $addsql
			  ORDER BY d.trans_date,d.gltid,a.gltdid";
 
	// PETTY CASH
    	$sql1 = "SELECT date(d.trans_date) AS tgl,d.gltid,
				  format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS docno,
				  e.description AS tipe, a.detailnote AS descr, format_coa(f.coacode,f.coaname) AS coa,
				  p1.name_real AS draft,
				  (CASE WHEN glstatus=4 THEN p2.name_real END) AS final,
				  (CASE WHEN glstatus=4 THEN 'Final' ELSE 'Draft' END) AS status,
				  (CASE WHEN b.pcbid=$pcbid THEN credit-debet ELSE debet-credit END) AS amount, 
				  a.gttid, a.coid,'' as reff_name
			  FROM gl_transdetail a
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
				  , petty_cash_book b, gl_transtype c, gl_trans d,
					petty_cash_charge e, gl_coa f
			  WHERE a.gttid=51 AND a.gttid_type = 1
					AND a.reff_id=b.pcbid AND a.coaid=f.coaid
				  AND a.gttid=c.gttid AND a.gltid=d.gltid AND a.other_id=e.pccid 
				  AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
				  AND (a.coaid = (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) OR b.pcbid=$pcbid )
				  AND (CASE WHEN a.gttid=51 AND b.pcbid=$pcbid THEN a.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
				  $addsql
			  --ORDER BY d.trans_date,d.gltid,a.gltdid
				";
		
	// SELAIN PETTY CASH YANG PAKAI COA CASH BOOK
	$sql2 ="SELECT date(d.trans_date) AS tgl,d.gltid,
					format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS docno,
					'*'||c.typename AS tipe, a.detailnote AS descr, format_coa(f.coacode,f.coaname) AS coa,
					p1.name_real AS draft,
					p1.name_real AS final,
					--'Final' AS status,
					(CASE WHEN d.is_posted = 't' THEN 'Final' ELSE 'Draft' END) AS status,
					(debet-credit) AS amount, a.gttid, a.coid,d.reff_name
				FROM gl_transdetail a
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
					LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
					  ,petty_cash_book b 
					  ,gl_transtype c, gl_trans d,
					   gl_coa f
				WHERE a.coaid=f.coaid
					AND COALESCE(a.gttid, d.gttid) = c.gttid AND a.gltid=d.gltid 
					AND b.pcbid=$pcbid AND a.coaid = b.coaid
					AND COALESCE(a.gttid, d.gttid) <> 51
					$addsql2
					AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
				--ORDER BY d.trans_date,d.gltid,a.gltdid
				";
	
	//echo '<pre>'.$sql2.'</pre>';
	  
	$sql = "SELECT * 
			FROM ((".$sql1.")
					UNION ALL
				  (".$sql2.")) aa
			ORDER BY aa.tgl,aa.gltid,aa.docno";

	// $this->myprint_r($sql);
			
    $rs = $base->dbquery($sql);
    $old_docno = '';
	$all_hltid = 0;
	$no = 1;
    while (!$rs->EOF)
    {
      $rec = $rs->fields;
			$rec['vno'] = $no++;
      $bal += round($rec['amount']);
      $rec['bal'] = $this->format_money($base,$bal);
      $rec['amount'] = $this->format_money($base,$rec['amount']);	  
      $tot += round($rs->fields['amount']);
	  
	  if ($gltid!=$rs->fields['gltid']) {
		$act_print = "print.php?mod=petty_cash_noheader&__submenu=1&cmd=print_voucher_petty_cash_report&print=yes&tgl1=$from&tgl2=$to&glstatus=$glstatus&pcbid=$pcbid&pccid=$pccid&gltid=".$rs->fields['gltid']."&".MYSID;
		$print ="<img onClick='NewWindow(\"$act_print\",\"print_voucher\",\"800\",\"600\",\"yes\");return false;' style='cursor: pointer;' src='images/icon/tb_print.png' title='Print Voucher'>";
		$cek_print = '<input id="chk_vcr[]" name="chk_vcr" type="checkbox" onclick="check_voucher(2);" value="' . $rs->fields['gltid'] . '">';
		$rec['print_voucher'] = $print;
		$rec['cek_voucher'] = $cek_print;
	  } else {
		$rec['print_voucher'] = '';	  
    $rec['cek_voucher'] = '';
		$rec['HIDEREKAP'] = $jenis_report == 2 ? 'hidden' : '';
	  }
	  $gltid=$rs->fields['gltid'];
	  
	  //untuk transaksi2 penerimaan Suplier Tunai, baik itu dari gizi,logisitik dan farmasi.
	  //Tambahkan icon fungsi untuk lihat/print Penerimaan
	  //BEGIN PRINT GRN
	  if ($rs->fields['gttid'] == '5') {
		$is_tunai = $base->dbGetOne("SELECT is_tunai FROM mst_supplier WHERE coid=" . $rs->fields['coid']);
		if ($is_tunai == 't') {		
			$url_grn = "print.php?mod=print_penerimaan_rev&gltid=".$rs->fields['gltid']."&from=AP&".MYSID;
			$rec['descr'] = "<a href='#' onClick=\"NewWindow('$url_grn','DaftarPenerimaan', 1024, 800, 'yes');\">" . $rs->fields['descr'] . "</a>";
		} else {
			$rec['descr'] = $rs->fields['descr'];
		}
	  }
	  //END PRINT GRN
	  if ($rs->fields['gttid'] == '67' && $rs->fields['reff_name']!='') {
		$rec['final'] = $base->dbgetOne("SELECT name_real from person where pid=".$rec['reff_name']);
	  }
	  
      $tpl->assignDynamic('row',$rec);
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    if($this->use_db_mirror == 't') {
	    $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
	    $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
	    $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

     $header_print = $this->temp_kop_surat($base);
            $header_excel = $this->temp_kop_excel($base);
      $tpl->assign(array(
        'header_print' => ($xls != 'yes') ? $header_print : '',
        'header_excel' => ($xls == 'yes') ? $header_excel : '',

      ));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_setup_bookOLD ($base)/*{{{*/
  {
    $base->db->debug = true;
    loadclass('modules.autogen');
    loadclass('list_pager');
    loadClass('complex_page');
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE',"<table><tr><td><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=petty_cash&cmd=new_book&".MYSID."')\" value=\"Add Cash Book\"></form></td></tr></table>");
    $tpl->parseConcat();

    $urladd = "?mod=petty_cash&cmd=edit_book&__submenu=5".MYSID;
    $urldel = "?mod=petty_cash&cmd=del_book&__submenu=5".MYSID;
    $key = strtolower($this->get_var('key')); 
    $sql = "SELECT gt.description,
      coacode||' '||coaname AS coa,
      '<a href=\"{$urladd}&pcbid='||pcbid||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
        || ' &nbsp; ' ||
      '<a href=\"#\" onClick=\"if (confirm(''Delete this Book ?''))location.replace(''{$urldel}&pcbid='||pcbid||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
        as stat
        FROM petty_cash_book gt 
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE 1=1 {OWHERE}
        ORDER BY gt.description
      ";
    $page = new complex_page();
    $page->complex_list['title'] = '<h2>Setup Petty Cash Book</h2>';
    $page->complex_list['msg'] = $this->msg;
    $page->complex_list['sql'] = $sql;
    $page->complex_list['gridHeader'] = array('Description','C.O.A','Action');
    //$page->complex_list['row_pkey'] = array('tid_po');
    $page->complex_list['pager_attributes']['row_cmds'] = array(
    );
    $page->complex_list['pager_attributes']['orderby']['description']='y';
    $page->complex_list['pager_attributes']['orderby']['coa']='y';
    $page->complex_list['pager_attributes']['orderby']['tipe']='y';


    $page->complex_list['search_fields']['(coacode||coaname)'] = 'C.O.A';
    $page->complex_list['search_fields']['gt.description'] = 'Description';

    $page->complex_list['filter_fields'] = array();
    /*
    $page->complex_list['filter_fields'] = array(
      'is_out@neq@-1' => 'ALL',
      'is_out@eq@false' => 'Cash In',
      'is_out@eq@true' => 'Cash Out',
    );
    */

    $tpl2 =& $page->gen_complex_list($base,$base->db);

    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();

    $this->tpl = $tpl;


  }/*}}}*/
  
  /*
   * New model Petty Cash --> Setup Cash Book, yg lama model autogen
   * author icep@terakorp.com [110212]
   */
  function sub_setup_book ($base)/*{{{*/
  {  
	//$base->db->debug = true;
	$tpl = $base->_get_tpl("setup_cash_book.html");
	$tpl->defineDynamicBlock('row');
	$urladd = "?mod=petty_cash&cmd=edit_book&__submenu=5";
    $urldel = "?mod=petty_cash&cmd=del_book&__submenu=5";
    $coa    = $this->get_var('src_coa','');
    $des    = $this->get_var('src_des','');
	
    $sqlcoa = "(SELECT 'ALL',NULL) UNION ALL (select coacode|| ' ' ||coaname as coa,coaid from gl_coa WHERE coacode < '20000' AND allow_post='t' ORDER BY coacode)";
	$rscoa  = $base->dbQuery($sqlcoa);
	$cb_coa = $rscoa->GetMenu2('src_coa',$coa,false,false,0, '');
        
    $tpl->assign(array(
		'TITLE'		        =>$base->getLang('Pengaturan Buku Kas & Bank'),
        'SRC'               => $base->getLang('Cari'),
		'NO'				=> $base->getLang('No.'),
		'DESCRIPTION'		=> $base->getLang('Keterangan'),
        'COA'		     	=> $base->getLang('C.O.A'),
		'FUNGSI'			=> $base->getLang('Fungsi'),
        'VSRC_COA'          => $cb_coa,
        'VSRC_DES'          => $this->get_var('src_des',''),
	));
	if($coa!='')
        $addSQL = " AND gt.coaid=".$coa." ";
    if($des!='')
        $addSQL = " AND LOWER(gt.description) LIKE LOWER('%".$des."%') ";
        
	$sql = "SELECT gt.description,
      coacode||' '||coaname AS coa,pcbid,
      '<a href=\"{$urladd}&pcbid='||pcbid||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
        || ' &nbsp; ' ||
      '<a href=\"#\" onClick=\"if (confirm(''Delete this Book ?''))location.replace(''{$urldel}&pcbid='||pcbid||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
        as stat
        FROM petty_cash_book gt 
        LEFT JOIN gl_coa c ON (gt.coaid=c.coaid)
        WHERE 1=1 {$addSQL}
        ORDER BY gt.description
      ";
	//die($sql);
	
	if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
		
	$p = new TeraNavbar($base,'row');
	$maxnum = 20;
	$rs = $p->Execute($sql,$maxnum,$maxnum);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	if($rs->EOF)
	{
		$tpl->assign('row','tidak ada data');
	}
	$no = 1+$arr['row']*$maxnum;
	
	if($rs->EOF){
			$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
	} else {
		while (!$rs->EOF) {
            /*$fungsi = "<a href=\"?mod=petty_cash&cmd=edit_book&__submenu=5TMV3=cd2574d3a290eb8eeeba8bd6c26d26fb&pcbid=7\">
<a onclick=\"if (confirm('Delete this Book ?'))location.replace('?mod=petty_cash&cmd=del_book&__submenu=5TMV3=cd2574d3a290eb8eeeba8bd6c26d26fb&pcbid=7'); \" href=\"#\">";*/
			$tpl->assignDynamic('row',array(
				"VNO"			=> $no,
				"VDESCRIPTION"	=> $rs->fields['description'],
				"VCOA"		    => $rs->fields['coa'],
                "VFUNGSI"		=> $rs->fields['stat'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
            $no++;
		}
	}
	$this->tpl = $tpl;
  } /*}}}*/

  function sub_edit_book ($base)/*{{{*/
  {
	return $this->sub_edit_book_new($base);

    $pcbid = $this->get_var('pcbid');
    //global
    $tpl0 = $base->_get_tpl('one_var.html');

    //INIT ADD
    $base->db->debug = true;
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'bank','edit');
    $ag->modval['edit']['fieldNotNull'] = 'f[]=description&f[]=coaid';
    $ag->modval['edit']['title'] = 'Edit Cash Book';
    //$ag->modval['list']['row_pkey'] = 'f[]=pcbid';
    $ag->modval['edit']['fieldTitle'] = 'f[]=Description&f[]=C.O.A';
    $ag->modval['edit']['lookup_sql'] = 'f[1]=select coacode||\' \'||coaname,coaid from gl_coa WHERE coacode < \'200000\' AND allow_post=\'t\' ORDER BY coacode';
    $ag->modval['edit']['sql'] = "SELECT description,coaid FROM petty_cash_book";
    $ag->modval['edit']['act_url'] = "?mod=petty_cash&cmd=act_edit_book&pcbid=$pcbid&".MYSID;

    //$this->myprint_r($ag);
    $ag->do_edit($base,"f[]=pcbid");

    //title ngga usah, udah di script
    $tpl0->assign('ONE',$ag->tpl,'template');
    $tpl0->parseConcat();

    $this->tpl = $tpl0;

  }/*}}}*/

  function sub_edit_book_new ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('cash_book_add.html');

    $pcbid = $this->get_var('pcbid', 0);

    $sql = "SELECT pcbid, description, coaid FROM petty_cash_book WHERE pcbid = ".$pcbid;
    $rs = $base->dbQuery($sql);

    if (!$rs->EOF)
    {
      $pcbid = $rs->fields['pcbid'];
      $description = $rs->fields['description'];
      $coaid = $rs->fields['coaid'];
    }

    $sql_coa = "SELECT coacode || ' ' || coaname AS coa, coaid FROM gl_coa WHERE coacode < '200000' AND allow_post = 't' ORDER BY coacode";
    $rs_coa = $base->dbQuery($sql_coa);

    $tpl->Assign(array(
      'title'       => $base->getLang('Edit Cash Book'),
      'cmd'         => 'act_edit_book&pcbid='.$pcbid,
      'pcbid'       => $pcbid,
      'description' => $description,
      'cmb_coa'     => $rs_coa->GetMenu2('coaid', $coaid, true, false, 0, 'class="texbox" id="coaid"'),
      'SID'         => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_edit_book ($base)/*{{{*/
  {
    $pcbid = intval($this->get_var('pcbid'));
    
    $base->kcfg['sotf_error'] = true;
    $base->db->beginTrans();
    $sql = "SELECT * FROM petty_cash_book WHERE pcbid=$pcbid FOR UPDATE";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
        echo "<font color=red>ERROR: Data tidak ditemukan</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_book($base);
    }
    $rec = $this->P;
    $rec['pcbid'] = $pcbid;
    //print_r($rec);
    //bila coaid nya berubah, ga bisa
    if (($rs->fields['coaid'] != $rec['coaid']))
    {
      $sql = "SELECT gltdid FROM gl_transdetail WHERE gttid=51 AND reff_id=$pcbid AND coaid={$rs->fields['coaid']} LIMIT 1";
      $rsc = $base->dbquery($sql);
      if (!$rsc->EOF)
      {
        echo "<font color=red>ERROR: Data Transaksi sudah ada di database dan tidak bisa di ubah</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_book($base);
      }
    }

    $sqlu = $base->db->getUpdateSQL($rs,$rec);
    //echo $sqlu;exit;
    if ($sqlu != '')
      $ret = $base->dbquery($sqlu);
    else $ret = true;

    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return $this->sub_edit_book($base);
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Saved.');location.replace('?mod=petty_cash&cmd=setup_book&".MYSID."');</script>";
      return;
    }
  }/*}}}*/

  function sub_new_book_old ($base)/*{{{*/
  {
    //global
    $tpl0 = $base->_get_tpl('one_var.html');

    //INIT ADD
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'bank','add');
    $ag->modval['add']['fieldNotNull'] = 'f[]=description&f[]=coaid';
    $ag->modval['add']['title'] = 'PENGAJUAN TRANSAKSI';
    $ag->modval['add']['fieldTitle'] = 'f[]=Keterangan&f[]=C.O.A';
    $ag->modval['add']['lookup_sql'] = 'f[1]=select coacode||\' \'||coaname,coaid from gl_coa WHERE coacode < \'200000\' AND allow_post=\'t\' ORDER BY coacode';
    $ag->modval['add']['sql'] = "SELECT description,coaid FROM petty_cash_book WHERE 1=2";
    $ag->modval['add']['act_url'] = "?mod=petty_cash&cmd=act_new_book&".MYSID;

    //$this->myprint_r($ag);
    $ag->do_add($base);

    //title ngga usah, udah di script
    $tpl0->assign('ONE',$ag->tpl,'template');
    $tpl0->parseConcat();

    $this->tpl = $tpl0;

  }/*}}}*/

  function sub_new_book ($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('cash_book_add.html');

    $sql_coa = "SELECT coacode || ' ' || coaname AS coa, coaid FROM gl_coa WHERE coacode < '200000' OR coacode IN ('201050104') AND allow_post = 't' ORDER BY coacode";
    $rs_coa = $base->dbQuery($sql_coa);

    $tpl->Assign(array(
      'title'       => $base->getLang('Tambah Cash Book'),
      'cmd'         => 'act_new_book',
      'description' => '',
      'cmb_coa'     => $rs_coa->GetMenu2('coaid', 0, true, false, 0, 'class="texbox" id="coaid"'),
      'SID'         => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_new_book ($base)/*{{{*/
  {
    $base->kcfg['sotf_error'] = true;
    $base->db->beginTrans();
    $sql = "SELECT * FROM petty_cash_book WHERE 1=2";
    $rs = $base->dbquery($sql);
    $rec = $this->P;

    $sqlu = $base->db->getInsertSQL($rs,$rec);
    $ret = $base->dbquery($sqlu);
    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return $this->sub_new_book($base);
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Saved.');location.replace('?mod=petty_cash&cmd=setup_book&".MYSID."');</script>";
      return;
    }
  }/*}}}*/

  function sub_del_book ($base)/*{{{*/
  {
    $pcbid = intval($this->get_var('pcbid'));

    $base->db->beginTrans();
    $base->kcfg['soft_error'] = true;
    $base->dbquery("SELECT * FROM petty_cash_book WHERE pcbid=$pcbid FOR UPDATE");
    //check dulu
    $sql = "SELECT gltdid FROM gl_transdetail WHERE gttid=51 AND reff_id=$pcbid LIMIT 1";
    $rsc = $base->dbquery($sql);
    if (!$rsc->EOF)
    {
      echo "<font color=red>ERROR: Data Transaksi sudah ada di database dan tidak bisa di hapus</font>";
      $base->db->rollbackTrans();
      return;
    }

    $sql = "DELETE FROM petty_cash_book WHERE pcbid=$pcbid";
    $ret = $base->dbquery($sql);
    if (!$ret)
    {
        echo "<font color=red>ERROR: $ret</font>";
        $base->db->rollbackTrans();
        return;
    }
    else
    {
      $base->db->commitTrans();
      echo "<script>alert('Data Deleted.');location.replace('?mod=petty_cash&cmd=setup_book&".MYSID."');</script>";
      return;
    }

  }/*}}}*/

  function sub_print_voucher_petty_cash($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_voucher_petty_cash.html');
    
    $tpl->defineDynamicBlock('list');
  
  $this->info_rs($base,$tpl);
    
    $gltid = $this->get_var('gltid');
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
  $address =  $base->dbGetOne("select data from configs where confname='company_address'");
  $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
  $city    =  $base->dbGetOne("select data from configs where confname='city'");
  $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
  $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
  $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
  
  $tpl->assign(array(
  'VCOMPANY'  => $base->getLang($company),
  'VADDRESS'  => $base->getLang($address),
  'PHONEFAX'  => $base->getLang('Phone/Fax'),
  'VLOGO'   => $vimg,
  'VFAX'    => $vfax,
  'VPHONE'  => $phone,
  'VCITY' => $city,
    'VPROV'     => $provinsi,
  ));
    
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
  
    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya 
    if($dept=='17' || $dept=='18')
    $add_filter = "";
    else
  $add_filter = " AND (b.debet+b.credit) > 0";
      #$add_filter = " AND b.debet > 0";
        
    $sql = "SELECT detailnote, debet+credit AS nominal,
                 
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out,f.coacode || ' [ ' || f.coaname || ' ] ' as coa
    ,format_glcode(a.trans_date,e.prefix_code,a.form_id,a.gltid) AS kode
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
            INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            INNER JOIN gl_transtype e ON(a.gttid=e.gttid)
            INNER JOIN gl_coa f ON(b.coaid=f.coaid)
            WHERE a.gltid=$gltid AND b.gttid_type='1'
                $add_filter 
            ";
  #if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql."</pre>";            
    $rs = $base->dbQuery($sql);
    
    $total = $rs->fields['nominal']*1;
    $tpl->assign(array(
          'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          'VPETTY_CASH' => $rs->fields['petty_cash'],
          'VTERBILANG'  => $rs->fields['petty_cash'],
          'VNO_DOK'   => $rs->fields['kode'],
    //'VTOTAL'  => number_format($total,2,',','.'),
    ));
    
    $total = 0;
    while(!$rs->EOF)
    {
    if($dept=='17')
    {
      if ($rs->fields['is_out'] == 't') {
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
      else {
        #$type = "PEMASUKAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }
      
      
      $tpl->assignDynamic('list',array(
         'VKETERANGAN'  => $rs->fields['detailnote'],
         'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
         'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
      ));
      
      $total += $rs->fields['nominal'];
          $tpl->parseConcatDynamic('list');
    }
    else
    {
      if ($rs->fields['is_out'] == 't')
      {     
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";

        $tpl->assignDynamic('list',array(
           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
        ));
        
        $total += $rs->fields['nominal'];
        $tpl->parseConcatDynamic('list');
      }
      else
      {     
        #$type = "PENERIMAAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
        $tpl->assignDynamic('list',array(
           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
        ));
        
        $total += $rs->fields['nominal'];
        $tpl->parseConcatDynamic('list');
      }
    }
          $rs->movenext();        
    }    

    if($total > 100000000){
      $disp_1 = 'none';
      $disp_2 = '';
    }
    else{
      $disp_1 = '';
      $disp_2 = 'none'; 
    }
  
    $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$_SESSION['language'])." RUPIAH #",
    'TYPE'  => $type,
    'VTOTAL'  => number_format($total,2,',','.'),
    'VKA_KEUANGAN'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
    // 'VKA_KEUANGAN' => $_SESSION['userdata']->real_name,
    'VKA_AKUNTING'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
  'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
    'VJUDUL2'      => $judul_ttd2,
    'disp1'   => $disp_1,
    'disp2'   => $disp_2,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_voucher_petty_cash_14juli2020($base)/*{{{*/
  {
//	  if($this->S['userdata']->pid==1)$base->db->debug=true;
    $tpl = $base->_get_tpl('print_voucher_petty_cash.html');
    
    $tpl->defineDynamicBlock('list');
	
	$this->info_rs($base,$tpl);
    
    $gltid = $this->get_var('gltid');
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
	$address =  $base->dbGetOne("select data from configs where confname='company_address'");
	$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
	$city    =  $base->dbGetOne("select data from configs where confname='city'");
	$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
	$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
	
	$tpl->assign(array(
	'VCOMPANY'	=> $base->getLang($company),
	'VADDRESS'	=> $base->getLang($address),
	'PHONEFAX'	=> $base->getLang('Phone/Fax'),
	'VLOGO'		=> $vimg,
	'VFAX'		=> $vfax,
	'VPHONE'	=> $phone,
	'VCITY'	=> $city,
    'VPROV'     => $provinsi,
	));
    
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
	
    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya 
    if($dept=='17' || $dept=='18')
		$add_filter = "";
    else
	$add_filter = " AND (b.debet+b.credit) > 0";
    	#$add_filter = " AND b.debet > 0";
		    
    $sql = "SELECT detailnote, debet+credit AS nominal,
                 
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
		pcc.is_out as is_out,d.coacode,d.coaname
            FROM gl_trans a
            INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
            INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
	    INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
                       LEFT JOIN gl_coa d ON(b.coaid=d.coaid)
            WHERE a.gltid=$gltid AND b.gttid_type='1'
                $add_filter 
            ";
	#if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql."</pre>";            
    $rs = $base->dbQuery($sql);
    
    $total = $rs->fields['nominal']*1;
    $tpl->assign(array(
          'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          'VPETTY_CASH' => $rs->fields['petty_cash'],
          'VTERBILANG'  => $rs->fields['petty_cash'],
	  //'VTOTAL'	=> number_format($total,2,',','.'),
    ));
    
    $total = 0;
    while(!$rs->EOF)
    {
		if($dept=='17')
		{
			if ($rs->fields['is_out'] == 't') {
        #$type = "PENGELUARAN";
				$type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
			else {
        #$type = "PEMASUKAN";
				$type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }
			
			
			$tpl->assignDynamic('list',array(
				 'VKETERANGAN'  => $rs->fields['detailnote'],
				 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),				 
				 'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coacode'].' '.$rs->fields['coaname']
			));
			
			$total += $rs->fields['nominal'];
        	$tpl->parseConcatDynamic('list');
		}
		else
		{
			if ($rs->fields['is_out'] == 't')
			{			
				#$type = "PENGELUARAN";
				$type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";

				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
					 'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coacode'].' '.$rs->fields['coaname']
				));
				
				$total += $rs->fields['nominal'];
				$tpl->parseConcatDynamic('list');
			}
			else
			{			
				#$type = "PENERIMAAN";
				$type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
					 'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
				));
				
				$total += $rs->fields['nominal'];
				$tpl->parseConcatDynamic('list');
			}
		}
        	$rs->movenext();        
    }    
	
    $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$_SESSION['language'])." RUPIAH #",
		'TYPE'  => $type,
		'VTOTAL'	=> number_format($total,2,',','.'),
		 'VKA_KEUANGAN'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
//		'VKA_KEUANGAN'	=> $_SESSION['userdata']->real_name,
		'VKA_AKUNTING'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
	'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
		'VJUDUL2'	     => $judul_ttd2,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_voucher_petty_cash_report($base)/*{{{*/
  {


//       if($this->S['userdata']->pid==1)$base->db->debug=true;
    $tpl = $base->_get_tpl('print_voucher_petty_cash.html');

    $tpl->defineDynamicBlock('list');

  $this->info_rs($base,$tpl);

    $gltid = $this->get_var('gltid');
    $pcbid = $this->get_var('pcbid');
    $pccid = $this->get_var('pccid');
    $glstatus = $this->get_var('glstatus');
    $from_ceklist = $this->get_var('from_ceklist');

    if ($glstatus != -1)
    {
      $addsql = " AND d.glstatus=$glstatus";
    #$addsql2 = " AND d.glstatus=$glstatus";
    $addsql2 = ($glstatus=='4') ? " AND d.is_posted='t'" : " AND d.is_posted='f'";
    }

  if($pccid != -2)
  {
      $addsql .= " AND a.other_id=$pccid";
    $addsql2 .= " AND 1=2 ";
  }

    $from = $this->get_var('tgl1',date('d-m-Y'));
    $to = $this->get_var('tgl2',date('d-m-Y'));

    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
  $address =  $base->dbGetOne("select data from configs where confname='company_address'");
  $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
  $city    =  $base->dbGetOne("select data from configs where confname='city'");
  $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
  $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
  $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");

  $tpl->assign(array(
  'VCOMPANY'  => $base->getLang($company),
  'VADDRESS'  => $base->getLang($address),
  'PHONEFAX'  => $base->getLang('Phone/Fax'),
  'VLOGO'   => $vimg,
  'VFAX'    => $vfax,
  'VPHONE'  => $phone,
  'VCITY' => $city,
    'VPROV'     => $provinsi,
  ));

    // $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid IN ($gltid)");

    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya
    if($dept=='17' || $dept=='18')
    $add_filter = "";
    else
  $add_filter = " AND (b.debet+b.credit) > 0";
      #$add_filter = " AND b.debet > 0";

    $sql = " SELECT detailnote, debet+credit AS nominal,
          a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
          pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
          pcc.is_out as is_out, a.gltid
        FROM gl_trans a
          INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
          INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
          INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
        WHERE a.gltid IN ($gltid) AND b.gttid_type='1'
                $add_filter ";

  // PETTY CASH
  $sql1 = "SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
            d.trans_date, b.description AS petty_cash,e.is_out as is_out, d.gltid,
            e.description||(CASE WHEN e.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
            (CASE WHEN b.pcbid=$pcbid THEN credit-debet ELSE debet-credit END) AS nominal,d.description,a.coaid
        FROM gl_transdetail a
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
            , petty_cash_book b, gl_transtype c, gl_trans d,
            petty_cash_charge e, gl_coa f
        WHERE a.gttid=51 AND a.gttid_type = 1
            AND a.reff_id=b.pcbid AND a.coaid=f.coaid
            AND a.gttid=c.gttid AND a.gltid=d.gltid AND a.other_id=e.pccid
            AND DATE(d.trans_date) BETWEEN '$from' AND '$to'
            AND (a.coaid = (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) OR b.pcbid=$pcbid )
            AND (CASE WHEN a.gttid=51 AND b.pcbid=$pcbid THEN a.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
            AND d.gltid IN ($gltid)
            $addsql
        --ORDER BY d.trans_date,d.gltid,a.gltdid
        ";

  // SELAIN PETTY CASH YANG PAKAI COA CASH BOOK
  $sql2 ="SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
            d.trans_date--, b.description AS petty_cash
            , (CASE WHEN a.coaid NOT IN (4301,4295,5186) THEN f.coacode ELSE f.coaname END) AS petty_cash
            , NULL as is_out, d.gltid,
            c.typename AS tipe,(debet-credit) AS nominal,d.description,a.coaid
        FROM gl_transdetail a
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
--            ,petty_cash_book b
            ,gl_transtype c, gl_trans d,
            gl_coa f
        WHERE a.coaid=f.coaid
          AND COALESCE(a.gttid, d.gttid) = c.gttid AND a.gltid=d.gltid
          --AND b.pcbid=$pcbid AND a.coaid = b.coaid
          --AND a.coaid IN (5143,5246,4990,5049,5144,4828,4886,5596,4663,4301,4318,4295,5186,6217,5187)
          AND COALESCE(a.gttid, d.gttid) <> 51
          AND a.debet > 0
          AND a.gltid IN ($gltid)
          AND DATE(d.trans_date) BETWEEN '$from' AND '$to'
          $addsql2
        --ORDER BY d.trans_date,d.gltid,a.gltdid
        ";

  $sql = " SELECT *
        FROM (
          (".$sql1.")
          UNION ALL
          (".$sql2.")
        ) aa
        ORDER BY aa.gltid
        ";
//   if($this->S['userdata']->pid == 1) echo "<pre>".$sql."</pre>";
    $rs = $base->dbQuery($sql);

    $total = $rs->fields['nominal']*1;

    if($rs->fields['coaid'] =='4301' OR $rs->fields['coaid'] =='4295' OR $rs->fields['coaid'] =='5186'){
  $petty_cash = $rs->fields['petty_cash'];
    }
    else{
  $petty_cash = 'COA - '.$rs->fields['petty_cash'];
    }
    $tpl->assign(array(
          // 'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VNO_DOK'  => $rs->fields['no_voucher'],
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          'VPETTY_CASH' => $petty_cash,
//          'VPETTY_CASH' => ($pcbid != '' ) ? $base->dbGetOne("SELECT description FROM petty_cash_book WHERE pcbid=$pcbid ") : $rs->fields['petty_cash'] ,
          'VTERBILANG'  => $rs->fields['petty_cash'],
    //'VTOTAL'  => number_format($total,2,',','.'),
    ));

    $total = 0;
    while(!$rs->EOF)
    {
    if($dept=='17')
    {
      if ($rs->fields['is_out'] == 't') {
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
      else {
        #$type = "PEMASUKAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }

      $tpl->assignDynamic('list',array(
//         'VKETERANGAN'  => $rs->fields['detailnote'],
         'VKETERANGAN'  => $rs->fields['description'] =='Petty Cash Transaction' ? $rs->fields['detailnote'] : $rs->fields['description'],
         'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
         'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
      ));

      $total += $rs->fields['nominal'];
          $tpl->parseConcatDynamic('list');
    }
    else
    {
      //if ($rs->fields['is_out'] == 't' || intval($rs->fields['nominal']) < 0)
      if(in_array($rs->fields['gttid'], [28,64,88])) {
                    $type = "KELUAR";
                    $judul_ttd1 = "Yg Menerima";
                    $judul_ttd2 = "Yg Membayarkan";
                    $nominal = abs($rs->fields['nominal']);
                    if ($from_ceklist == 't' ) {
                            $vnominal = "(" . number_format($nominal,2,',','.') . ")";
                    } else {
                            $vnominal = number_format($nominal,2,',','.');
                    }
                    $tpl->assignDynamic('list',array(
                            //           'VKETERANGAN'  => $rs->fields['detailnote'],
                            'VKETERANGAN'  => $rs->fields['description'] =='Petty Cash Transaction' ? $rs->fields['detailnote'] : $rs->fields['description'],
                            'VNOMINAL'     => $vnominal,
                            'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
                    ));

                    if ($from_ceklist == 't' ) {
                            $total += $rs->fields['nominal'];
                    } else {
                            $total += $nominal;
                    }
                    $tpl->parseConcatDynamic('list');
      } else if (intval($rs->fields['nominal']) < 0)
      {
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
        $nominal = abs($rs->fields['nominal']);
        if ($from_ceklist == 't' ) {
          $vnominal = "(" . number_format($nominal,2,',','.') . ")";
        } else {
          $vnominal = number_format($nominal,2,',','.');
        }
        $tpl->assignDynamic('list',array(
//           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VKETERANGAN'  => $rs->fields['description'] =='Petty Cash Transaction' ? $rs->fields['detailnote'] : $rs->fields['description'],
           'VNOMINAL'     => $vnominal,
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
        ));

        if ($from_ceklist == 't' ) {
          $total += $rs->fields['nominal'];
        } else {
          $total += $nominal;
        }
        $tpl->parseConcatDynamic('list');
      }
      else
      {
        #$type = "PENERIMAAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
        $nominal = 1*$rs->fields['nominal'];
        $tpl->assignDynamic('list',array(
//           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VKETERANGAN'  => $rs->fields['description'] =='Petty Cash Transaction' ? $rs->fields['detailnote'] : $rs->fields['description'],
           'VNOMINAL'     => number_format($nominal,2,',','.'),
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
        ));

        if ($from_ceklist == 't' ) {
          $total += $rs->fields['nominal'];
        } else {
          $total += $nominal;
        }
        $tpl->parseConcatDynamic('list');
      }
    }
          $rs->movenext();
    }

  $totalX = $total;
  $total = ( @intval($total) < 0 ) ? abs($total) : $total;

  if ($from_ceklist == 't' ) {
    if( @intval($totalX) < 0 ) {
      $vtotal = "(" . number_format($total,2,',','.') . ")";
      #$type = "PENGELUARAN";
      $type = "KELUAR";
      $judul_ttd1 = "Yg Menerima";
      $judul_ttd2 = "Yg Membayarkan";
    } else {
      $vtotal = number_format($total,2,',','.');
      #$type = "PENERIMAAN";
      $type = "MASUK";
      $judul_ttd1 = "Yg Membayar";
      $judul_ttd2 = "Yg Menerima";
    }
  } else {
    $vtotal = number_format($total,2,',','.');
  }

    $money = $this->_numround($base, $total);
  $moneyTxt = ($money < 0) ? $money * -1 : $money;

  if($total > 100000000){
      $disp_1 = 'none';
      $disp_2 = '';
    }
    else{
      $disp_1 = '';
      $disp_2 = 'none';
    }

    $tpl->assign(array(
//        'VTERBILANG'  => "# ".$base->money2string($total*1,$this->S['language'])." RUPIAH #",
    'VTERBILANG'=> "# ". $base->money2string($moneyTxt, $this->S['language']) . ' RUPIAH #',
    'TYPE'  => $type,
    'VTOTAL'  => $vtotal,
    // 'VKA_KEUANGAN' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
    'VKA_KEUANGAN'  => $this->S['userdata']->real_name,
    'VKA_AKUNTING'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
    'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
    'VJUDUL2'      => $judul_ttd2,
    'disp1'   => $disp_1,
    'disp2'   => $disp_2,
    'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_voucher_petty_cash_report_29sep2020($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_voucher_petty_cash.html');
    
    $tpl->defineDynamicBlock('list');
  
  $this->info_rs($base,$tpl);
    
    $gltid = $this->get_var('gltid');
    $pcbid = $this->get_var('pcbid');
    $pccid = $this->get_var('pccid');
    $glstatus = $this->get_var('glstatus');
    $from_ceklist = $this->get_var('from_ceklist');
  
    if ($glstatus != -1)
    {
      $addsql = " AND d.glstatus=$glstatus";
    #$addsql2 = " AND d.glstatus=$glstatus";
    $addsql2 = ($glstatus=='4') ? " AND d.is_posted='t'" : " AND d.is_posted='f'";
    }
  
  if($pccid != -2)
  {
      $addsql .= " AND a.other_id=$pccid";
    $addsql2 .= " AND 1=2 ";
  }
  
    $from = $this->get_var('tgl1',date('d-m-Y'));
    $to = $this->get_var('tgl2',date('d-m-Y'));
  
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
  $address =  $base->dbGetOne("select data from configs where confname='company_address'");
  $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
  $city    =  $base->dbGetOne("select data from configs where confname='city'");
  $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
  $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
  $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
  
  $tpl->assign(array(
  'VCOMPANY'  => $base->getLang($company),
  'VADDRESS'  => $base->getLang($address),
  'PHONEFAX'  => $base->getLang('Phone/Fax'),
  'VLOGO'   => $vimg,
  'VFAX'    => $vfax,
  'VPHONE'  => $phone,
  'VCITY' => $city,
    'VPROV'     => $provinsi,
  ));
    
    // $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid IN ($gltid)");
  
    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya 
    if($dept=='17' || $dept=='18')
    $add_filter = "";
    else
  $add_filter = " AND (b.debet+b.credit) > 0";
      #$add_filter = " AND b.debet > 0";

// $sql = "SELECT detailnote, debet+credit AS nominal,
                 
//                    a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
//                    pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
//     pcc.is_out as is_out,f.coacode || ' [ ' || f.coaname || ' ] ' as coa
//     ,format_glcode(a.trans_date,e.prefix_code,a.form_id,a.gltid) AS kode
//             FROM gl_trans a
//             INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
//             INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
//             INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
//             INNER JOIN gl_transtype e ON(a.gttid=e.gttid)
//             INNER JOIN gl_coa f ON(b.coaid=f.coaid)
//             WHERE a.gltid=$gltid AND b.gttid_type='1'
//                 $add_filter 
//             ";
        
    $sql = " SELECT detailnote, debet+credit AS nominal,
          a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
          pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
          pcc.is_out as is_out, a.gltid
        FROM gl_trans a
          INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
          INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
          INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
        WHERE a.gltid IN ($gltid) AND b.gttid_type='1'
                $add_filter ";
  
  // PETTY CASH
  $sql1 = "SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
            d.trans_date, b.description AS petty_cash,e.is_out as is_out, d.gltid,
            e.description||(CASE WHEN e.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
            (CASE WHEN b.pcbid=$pcbid THEN credit-debet ELSE debet-credit END) AS nominal,f.coacode || ' [ ' || f.coaname || ' ] ' as coa
        FROM gl_transdetail a
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
            , petty_cash_book b, gl_transtype c, gl_trans d,
            petty_cash_charge e, gl_coa f
        WHERE a.gttid=51 AND a.gttid_type = 1
            AND a.reff_id=b.pcbid AND a.coaid=f.coaid
            AND a.gttid=c.gttid AND a.gltid=d.gltid AND a.other_id=e.pccid 
            AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
            AND (a.coaid = (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) OR b.pcbid=$pcbid )
            AND (CASE WHEN a.gttid=51 AND b.pcbid=$pcbid THEN a.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
            AND d.gltid IN ($gltid)
            $addsql
        --ORDER BY d.trans_date,d.gltid,a.gltdid
        ";
    
  // SELAIN PETTY CASH YANG PAKAI COA CASH BOOK
  $sql2 ="SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
            d.trans_date, b.description AS petty_cash, NULL as is_out, d.gltid,
            c.typename AS tipe,(debet-credit) AS nominal,f.coacode || ' [ ' || f.coaname || ' ] ' as coa
        FROM gl_transdetail a
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
              LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
            ,petty_cash_book b 
            ,gl_transtype c, gl_trans d,
            gl_coa f
        WHERE a.coaid=f.coaid
          AND COALESCE(a.gttid, d.gttid) = c.gttid AND a.gltid=d.gltid 
          AND b.pcbid=$pcbid AND a.coaid = b.coaid
          AND COALESCE(a.gttid, d.gttid) <> 51
          AND a.gltid IN ($gltid)
          AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
          $addsql2
        --ORDER BY d.trans_date,d.gltid,a.gltdid
        ";
        
  $sql = " SELECT * 
        FROM (
          (".$sql1.")
          UNION ALL
          (".$sql2.")
        ) aa 
        ORDER BY aa.gltid";
  // if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql1."</pre>";            
    $rs = $base->dbQuery($sql);
    
    $total = $rs->fields['nominal']*1;
    $tpl->assign(array(
          // 'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VNO_VOCHER'  => $rs->fields['no_voucher'],
          'VNO_DOK'  => $rs->fields['no_voucher'],
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          //'VPETTY_CASH' => $rs->fields['petty_cash'],
          'VPETTY_CASH' => ($pcbid != '' ) ? $base->dbGetOne("SELECT description FROM petty_cash_book WHERE pcbid=$pcbid ") : $rs->fields['petty_cash'] ,
          'VTERBILANG'  => $rs->fields['petty_cash'],
    //'VTOTAL'  => number_format($total,2,',','.'),
    ));
    
    $total = 0;
    while(!$rs->EOF)
    {
    if($dept=='17')
    {
      if ($rs->fields['is_out'] == 't') {
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
      else {
        #$type = "PEMASUKAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }     
      
      $tpl->assignDynamic('list',array(
         'VKETERANGAN'  => $rs->fields['detailnote'],
         'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
         'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
      ));
      
      $total += $rs->fields['nominal'];
          $tpl->parseConcatDynamic('list');
    }
    else
    {
      //if ($rs->fields['is_out'] == 't' || intval($rs->fields['nominal']) < 0)
      if (intval($rs->fields['nominal']) < 0)
      {     
        #$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
        $nominal = abs($rs->fields['nominal']);
        if ($from_ceklist == 't' ) {
          $vnominal = "(" . number_format($nominal,2,',','.') . ")";
        } else {
          $vnominal = number_format($nominal,2,',','.');
        }
        $tpl->assignDynamic('list',array(
           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VNOMINAL'     => $vnominal,
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
        ));
        
        if ($from_ceklist == 't' ) {
          $total += $rs->fields['nominal'];
        } else {
          $total += $nominal;
        }
        $tpl->parseConcatDynamic('list');
      }
      else
      {     
        #$type = "PENERIMAAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
        $nominal = 1*$rs->fields['nominal'];
        $tpl->assignDynamic('list',array(
           'VKETERANGAN'  => $rs->fields['detailnote'],
           'VNOMINAL'     => number_format($nominal,2,',','.'),
           'VTYPE_TRANSAKSI'  => $rs->fields['tipe'].' - '.$rs->fields['coa']
        ));
        
        if ($from_ceklist == 't' ) {
          $total += $rs->fields['nominal'];
        } else {
          $total += $nominal;
        }
        $tpl->parseConcatDynamic('list');
      }
    }
          $rs->movenext();        
    }
  
  $totalX = $total;
  $total = ( @intval($total) < 0 ) ? abs($total) : $total;
  
  if ($from_ceklist == 't' ) {
    if( @intval($totalX) < 0 ) {
      $vtotal = "(" . number_format($total,2,',','.') . ")";
      #$type = "PENGELUARAN";
      $type = "KELUAR";
      $judul_ttd1 = "Yg Menerima";
      $judul_ttd2 = "Yg Membayarkan";
    } else {
      $vtotal = number_format($total,2,',','.');
      #$type = "PENERIMAAN";
      $type = "MASUK";
      $judul_ttd1 = "Yg Membayar";
      $judul_ttd2 = "Yg Menerima";
    }
  } else {
    $vtotal = number_format($total,2,',','.');
  }

  if($total > 100000000){
      $disp_1 = 'none';
      $disp_2 = '';
    }
    else{
      $disp_1 = '';
      $disp_2 = 'none'; 
    }
    
    $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$_SESSION['language'])." RUPIAH #",
    'TYPE'  => $type,
    'VTOTAL'  => $vtotal,
    // 'VKA_KEUANGAN' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
    'VKA_KEUANGAN'  => $_SESSION['userdata']->real_name,
    'VKA_AKUNTING'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
    'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
    'VJUDUL2'      => $judul_ttd2,
    'disp1'   => $disp_1,
    'disp2'   => $disp_2,
    'SID' => MYSID,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_voucher_petty_cash_report_14agustus2020($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_voucher_petty_cash.html');
    
    $tpl->defineDynamicBlock('list');
	
	$this->info_rs($base,$tpl);
    
    $gltid = $this->get_var('gltid');
    $pcbid = $this->get_var('pcbid');
    $pccid = $this->get_var('pccid');
    $glstatus = $this->get_var('glstatus');
    $from_ceklist = $this->get_var('from_ceklist');
	
    if ($glstatus != -1)
    {
      $addsql = " AND d.glstatus=$glstatus";
	  #$addsql2 = " AND d.glstatus=$glstatus";
	  $addsql2 = ($glstatus=='4') ? " AND d.is_posted='t'" : " AND d.is_posted='f'";
    }
	
	if($pccid != -2)
	{
      $addsql .= " AND a.other_id=$pccid";
	  $addsql2 .= " AND 1=2 ";
	}
	
    $from = $this->get_var('tgl1',date('d-m-Y'));
    $to = $this->get_var('tgl2',date('d-m-Y'));
	
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
	$address =  $base->dbGetOne("select data from configs where confname='company_address'");
	$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
	$city    =  $base->dbGetOne("select data from configs where confname='city'");
	$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
	$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
	
	$tpl->assign(array(
	'VCOMPANY'	=> $base->getLang($company),
	'VADDRESS'	=> $base->getLang($address),
	'PHONEFAX'	=> $base->getLang('Phone/Fax'),
	'VLOGO'		=> $vimg,
	'VFAX'		=> $vfax,
	'VPHONE'	=> $phone,
	'VCITY'	=> $city,
    'VPROV'     => $provinsi,
	));
    
    // $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid=$gltid");
    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid IN ($gltid)");
	
    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya 
    if($dept=='17' || $dept=='18')
		$add_filter = "";
    else
	$add_filter = " AND (b.debet+b.credit) > 0";
    	#$add_filter = " AND b.debet > 0";
		    
    $sql = " SELECT detailnote, debet+credit AS nominal,
					a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
					pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
					pcc.is_out as is_out, a.gltid
				FROM gl_trans a
					INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
					INNER JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
					INNER JOIN petty_cash_charge pcc ON (b.other_id=pccid)
				WHERE a.gltid IN ($gltid) AND b.gttid_type='1'
                $add_filter ";
	
	// PETTY CASH
	$sql1 = "SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
						d.trans_date, b.description AS petty_cash,e.is_out as is_out, d.gltid,
						e.description||(CASE WHEN e.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
						(CASE WHEN b.pcbid=$pcbid THEN credit-debet ELSE debet-credit END) AS nominal
				FROM gl_transdetail a
							LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
							LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
						, petty_cash_book b, gl_transtype c, gl_trans d,
						petty_cash_charge e, gl_coa f
				WHERE a.gttid=51 AND a.gttid_type = 1
						AND a.reff_id=b.pcbid AND a.coaid=f.coaid
						AND a.gttid=c.gttid AND a.gltid=d.gltid AND a.other_id=e.pccid 
						AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
						AND (a.coaid = (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) OR b.pcbid=$pcbid )
						AND (CASE WHEN a.gttid=51 AND b.pcbid=$pcbid THEN a.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
						AND d.gltid IN ($gltid)
						$addsql
				--ORDER BY d.trans_date,d.gltid,a.gltdid
				";
		
	// SELAIN PETTY CASH YANG PAKAI COA CASH BOOK
	$sql2 ="SELECT a.detailnote, format_glcode(d.trans_date,c.prefix_code,d.form_id,d.gltid) AS no_voucher,
						d.trans_date, b.description AS petty_cash, NULL as is_out, d.gltid,
						c.typename AS tipe,(debet-credit) AS nominal
				FROM gl_transdetail a
							LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p1 ON (a.create_id=p1.pid)
							LEFT JOIN (SELECT pid,name_real FROM person WHERE pid < 3) p2 ON (a.modify_id=p2.pid)
						,petty_cash_book b 
						,gl_transtype c, gl_trans d,
						gl_coa f
				WHERE a.coaid=f.coaid
					AND COALESCE(a.gttid, d.gttid) = c.gttid AND a.gltid=d.gltid 
					AND b.pcbid=$pcbid AND a.coaid = b.coaid
					AND COALESCE(a.gttid, d.gttid) <> 51
					AND a.gltid IN ($gltid)
					AND DATE(d.trans_date) BETWEEN '$from' AND '$to' 
					$addsql2
				--ORDER BY d.trans_date,d.gltid,a.gltdid
				";
				
	$sql = " SELECT * 
				FROM (
					(".$sql1.")
					UNION ALL
					(".$sql2.")
				) aa 
				ORDER BY aa.gltid";
	// if($_SESSION['userdata']->pid == 1) echo "<pre>".$sql1."</pre>";            
    $rs = $base->dbQuery($sql);
    
    $total = $rs->fields['nominal']*1;
    $tpl->assign(array(
          // 'VNO_VOCHER'  => date('y',strtotime($rs->fields['trans_date'])).'-'.str_pad($rs->fields['no_voucher'], 6, '0', STR_PAD_LEFT),
          'VNO_VOCHER'  => $rs->fields['no_voucher'],
          'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
          //'VPETTY_CASH' => $rs->fields['petty_cash'],
          'VPETTY_CASH' => ($pcbid != '' ) ? $base->dbGetOne("SELECT description FROM petty_cash_book WHERE pcbid=$pcbid ") : $rs->fields['petty_cash'] ,
          'VTERBILANG'  => $rs->fields['petty_cash'],
	  //'VTOTAL'	=> number_format($total,2,',','.'),
    ));
    
    $total = 0;
    while(!$rs->EOF)
    {
		if($dept=='17')
		{
			if ($rs->fields['is_out'] == 't') {
				#$type = "PENGELUARAN";
        $type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
      }
			else {
				#$type = "PEMASUKAN";
        $type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
      }			
			
			$tpl->assignDynamic('list',array(
				 'VKETERANGAN'  => $rs->fields['detailnote'],
				 'VNOMINAL'     => number_format($rs->fields['nominal'],2,',','.'),
				 'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
			));
			
			$total += $rs->fields['nominal'];
        	$tpl->parseConcatDynamic('list');
		}
		else
		{
			//if ($rs->fields['is_out'] == 't' || intval($rs->fields['nominal']) < 0)
			if (intval($rs->fields['nominal']) < 0)
			{			
				#$type = "PENGELUARAN";
				$type = "KELUAR";
        $judul_ttd1 = "Yg Menerima";
        $judul_ttd2 = "Yg Membayarkan";
				$nominal = abs($rs->fields['nominal']);
				if ($from_ceklist == 't' ) {
					$vnominal = "(" . number_format($nominal,2,',','.') . ")";
				} else {
					$vnominal = number_format($nominal,2,',','.');
				}
				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => $vnominal,
					 'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
				));
				
				if ($from_ceklist == 't' ) {
					$total += $rs->fields['nominal'];
				} else {
					$total += $nominal;
				}
				$tpl->parseConcatDynamic('list');
			}
			else
			{			
				#$type = "PENERIMAAN";
				$type = "MASUK";
        $judul_ttd1 = "Yg Membayar";
        $judul_ttd2 = "Yg Menerima";
				$nominal = 1*$rs->fields['nominal'];
				$tpl->assignDynamic('list',array(
					 'VKETERANGAN'  => $rs->fields['detailnote'],
					 'VNOMINAL'     => number_format($nominal,2,',','.'),
					 'VTYPE_TRANSAKSI'  => $rs->fields['tipe']
				));
				
				if ($from_ceklist == 't' ) {
					$total += $rs->fields['nominal'];
				} else {
					$total += $nominal;
				}
				$tpl->parseConcatDynamic('list');
			}
		}
        	$rs->movenext();        
    }
	
	$totalX = $total;
	$total = ( @intval($total) < 0 ) ? abs($total) : $total;
	
	if ($from_ceklist == 't' ) {
		if( @intval($totalX) < 0 ) {
			$vtotal = "(" . number_format($total,2,',','.') . ")";
			#$type = "PENGELUARAN";
			$type = "KELUAR";
      $judul_ttd1 = "Yg Menerima";
      $judul_ttd2 = "Yg Membayarkan";
		} else {
			$vtotal = number_format($total,2,',','.');
			#$type = "PENERIMAAN";
			$type = "MASUK";
      $judul_ttd1 = "Yg Membayar";
      $judul_ttd2 = "Yg Menerima";
		}
	} else {
		$vtotal = number_format($total,2,',','.');
	}
    
    $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$_SESSION['language'])." RUPIAH #",
		'TYPE'  => $type,
		'VTOTAL'	=> $vtotal,
		// 'VKA_KEUANGAN'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
		'VKA_KEUANGAN'	=> $_SESSION['userdata']->real_name,
		'VKA_AKUNTING'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' "),
		'VKEUANGAN2'  => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'"),
    'VJUDUL1'      => $judul_ttd1,
    'VJUDUL2'      => $judul_ttd2,
		'SID'	=> MYSID,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_report_petty_cash($base){/*{{{*/
    
    $tpl = $base->_get_tpl('print_report_petty_cash.html');
    
    #$rs = $base->dbQuery("SELECT FROM ");
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_voucher_petty_cash2($base)/*{{{*/
  {

//if ($this->S['userdata']->pid==1) $base->db->debug = true;
    $tpl = $base->_get_tpl('print_voucher_petty_cash2.html');

    $tpl->defineDynamicBlock('list');

  $this->info_rs($base,$tpl);

  $gltid = $this->get_var('gltid');
  $pcbid = $this->get_var('pcbid');
  $gltdid = $this->get_var('gltdid');
  $kasir = $this->get_var('kasir');
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
  $address =  $base->dbGetOne("select data from configs where confname='company_address'");
  $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
  $city    =  $base->dbGetOne("select data from configs where confname='city'");
  $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
  $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
  $vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");

    $dept = $base->dbGetOne("SELECT reff_id FROM gl_trans WHERE gltid IN ($gltid)");

    //Khusus tuk KAS FINANCE saja yang dimunculkan kas masuk nya
    if($dept=='17' || $dept=='18')
    $add_filter = "";
    else
  $add_filter = " AND (b.debet+b.credit) > 0";
      #$add_filter = " AND b.debet > 0";

  if($pcbid == "21"){
  $add = "AND b.gttid_type=1";
  }else {
  $add = " AND d.pcbid=$pcbid";
  }
/*    $sql = "SELECT b.detailnote, debet+credit AS nominal,format_glcode(a.trans_date,gt.prefix_code,a.form_id,a.gltid) AS kode,

                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out
            FROM gl_trans a
            LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
            LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
            LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
            WHERE a.gltid IN ($gltid) $add
                 $add_filter
            ";

*/

  //NEW
            $rs_pilih = $base->dbQuery("
                                          SELECT * FROM ((
                                            SELECT debet+credit AS nominal,b.gltdid
                                                        FROM gl_trans a
                                                        LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
                                                        LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
                                                        LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
                                                        LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
                                                        LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
                                                        WHERE a.gltid IN ($gltid) 
                                                        AND (CASE WHEN b.gttid=51 AND c.pcbid=$pcbid THEN b.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
                                                        --AND a.gttid=51 AND b.gttid_type = 1
                                                              $add_filter
                                                                    )UNION ALL(
                                                                SELECT debet+credit AS nominal,b.gltdid
                                                        FROM gl_trans a
                                                        LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
                                                        LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
                                                         LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
                                                        LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
                                                        LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
                                                        WHERE a.gltid IN ($gltid) AND d.pcbid=$pcbid
              AND a.gttid<>51
                                                              $add_filter
                                                                )) ee
                                      ");
            if ($rs_pilih->EOF) {
                $cb_pilih = "";
            }else{
              $cb_pilih = "<select name='gltdid' id='gltdid'>";
              $cb_pilih .= '<option value="" onClick="reload_nominal(this.value);"></option>';
              while (!$rs_pilih->EOF) {
                  if ($gltdid == $rs_pilih->fields['gltdid']) {
                    $selected = "selected";
                  }else{
                    $selected = "";
                  }

                  $cb_pilih .= '<option value="'.$rs_pilih->fields['gltdid'].'" '.$selected.' onClick="reload_nominal(this.value);">'.number_format($rs_pilih->fields['nominal'],2,',','.').'</option>';
                  $rs_pilih->movenext();

              }
              $cb_pilih .= "</select>";
          }

              if ($gltdid!='') $add_cond = "AND b.gltdid = ".$gltdid;
  //NEW

        if($kasir =='t'){
     $sql = "SELECT * FROM ((
SELECT b.detailnote, debet+credit AS nominal,format_glcode(a.trans_date,gt.prefix_code,a.form_id,a.gltid) AS kode,
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out,a.description,get_name(a.reff_id) as nama_user
            FROM gl_trans a
            LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
            LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
            LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
            WHERE a.gltid IN ($gltid) --AND a.gttid=51 AND b.gttid_type = 1
                  AND (CASE WHEN b.gttid=51 AND c.pcbid=$pcbid THEN b.coaid <> (SELECT coaid FROM petty_cash_book WHERE pcbid=$pcbid ) ELSE 1=1 END)
                  $add_filter $add_cond
                        )UNION ALL(
                    SELECT b.detailnote, debet+credit AS nominal,format_glcode(a.trans_date,gt.prefix_code,a.form_id,a.gltid) AS kode,
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out,a.description,get_name(a.reff_id) as nama_user
            FROM gl_trans a
            LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
            LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
            LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
            WHERE a.gltid IN ($gltid) AND b.coaid IN (5143,5246,4990,5049,5144,4828,4886,5596,4663,4301,4318,4295,5186)  --AND d.pcbid=$pcbid
                AND a.gttid<>51 --AND b.debet > 0
                  $add_filter $add_cond
                    )) ee LIMIT 1";

  }
  else{

  $sql = "SELECT * FROM ((
SELECT b.detailnote, debet+credit AS nominal,format_glcode(a.trans_date,gt.prefix_code,a.form_id,a.gltid) AS kode,
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out,a.description,get_name(a.reff_id) as nama_user
            FROM gl_trans a
            LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
            LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
            LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
            WHERE a.gltid IN ($gltid) AND a.gttid=51 AND b.gttid_type = 1
                  $add_filter $add_cond
                    )UNION ALL(
                    SELECT b.detailnote, debet+credit AS nominal,format_glcode(a.trans_date,gt.prefix_code,a.form_id,a.gltid) AS kode,
                   a.other_id AS no_voucher, a.trans_date, c.description AS petty_cash,
                   pcc.description||(CASE WHEN pcc.is_out=true THEN ' (cash out)' else ' (cash in)' END) AS tipe,
    pcc.is_out as is_out,a.description,get_name(a.reff_id) as nama_user
            FROM gl_trans a
            LEFT JOIN gl_transdetail b ON(a.gltid=b.gltid)
            LEFT JOIN petty_cash_book c ON(c.pcbid=a.reff_id)
            LEFT JOIN petty_cash_book d ON(d.coaid=b.coaid)
            LEFT JOIN petty_cash_charge pcc ON (b.other_id=pccid)
            LEFT JOIN gl_transtype gt ON (a.gttid=gt.gttid)
            WHERE a.gltid IN ($gltid) --AND b.coaid IN (5143,5246,4990,5049,5144,4828,4886,5596,4663,4301,4318,4295,5186)
    AND d.pcbid=$pcbid
    AND a.gttid<>51
                  $add_filter $add_cond
                    )) ee";
  }
  //if($this->S['userdata']->pid == 1) echo "<pre>".$sql."</pre>";
    $rs = $base->dbQuery($sql);
  $tpl->defineDynamicBlock(array('row'));
    $total = 0;
  $ka_akuntan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kepala_akunting' ");
  $ke_keuangan2 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'penerima_setoran_kasir'");

  $count_gltid = explode(",", $gltid);

   $tpl->assign(array(
          'VCOMPANY'  => $base->getLang($company),
          'VADDRESS'  => $base->getLang($address),
          'PHONEFAX'  => $base->getLang('Phone/Fax'),
          'VLOGO'   => $vimg,
          'VFAX'    => $vfax,
          'VPHONE'  => $phone,
          'VCITY' => $city,
          'gltid'   => $gltid, //NEW RHX
          'pcbid'   => $pcbid, //NEW RHX
          'disp_kasir'   => $kasir == 't' ? 'none' : '', //NEW RHX
          'CBNOMINAL'  => $cb_pilih, //NEW RHX
          'VPROV'     => $provinsi,
       // 'VKA_KEUANGAN' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ass_staff_ketua_keuangan' "),
          'VKA_KEUANGAN'  => $this->S['userdata']->real_name,
          'VKA_AKUNTING'  => $ka_akuntan,
    'VUSER'   => $kasir == 't' ? $rs->fields['nama_user'] : '',
          'VKEUANGAN2'  => $ka_keuangan2,
    'disp_kasir2'   => $kasir != 't' ? 'none' : '',
      ));

      if(count($count_gltid) >1){
   while(!$rs->EOF)
      {
        $total += $rs->fields['nominal']*1;
        $rs->movenext();
      }

      $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$this->S['language'])." RUPIAH #",
        'VTOTAL'  => number_format($total,2,',','.'),
        'disp_keterangan' => 'none',
  'VTANGGAL' => date('d F Y'),
  'VKET' => $rs->fields['description'],
      ));
    }else if($rs->recordCount() > 1) {
   while(!$rs->EOF)
      {
        $total += $rs->fields['nominal']*1;
        $rs->movenext();
      }
   $tpl->assign(array(
        'VTERBILANG'  => "# ".$base->money2string($total*1,$this->S['language'])." RUPIAH #",
        'VTOTAL'  => number_format($total,2,',','.'),
        'disp_keterangan' => 'none',
        'VTANGGAL' => date('d F Y'),
  'VKET' => $rs->fields['description'],
      ));


  }else {
   $total = $rs->fields['nominal']*1;
  $tpl->assign(array(
  'disp_keterangan_manual' => 'none',
  'VTANGGAL'    => date('d F Y',strtotime($rs->fields['trans_date'])),
  'VTERBILANG'  => "# ".$base->money2string($total*1,$this->S['language'])." RUPIAH #",
  'VTOTAL'  => number_format($total,2,',','.'),
  'VNO_DOK'  => $rs->fields['kode'],
        'VKETERANGAN'  => $kasir == 't' ? $rs->fields['description'] : $rs->fields['detailnote'],
  'VKET' => $kasir == 't' ? 'Transaksi Kasir' : $rs->fields['description'],
  ));
  }


 $this->tpl = $tpl;
  }/*}}}*/

  // nilai pembulatan numeric untuk total payment
  function _numround($base, $num)
  {
    $num = @intval($num);
    if($num == 0) return 0;

    //$res = (round($num / 100)) * 100;
    $res = $num;
    return $res;
  }

}
?>
