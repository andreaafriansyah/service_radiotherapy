<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2004-03-15
 * Edited: Firman Wandayandi <firman@php.net>, 2004/10/29 16:49:27
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('base.autoweb');
class keuangan_posting extends Keuangan
{
  var $tpl = "";
  var $modname = "Posting Transaksi";
  var $errmsg = '';
  var $_gltids = array();

  //parameter 'base' is a caller class that extends base class
  function keuangan_posting(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan_posting: base class not loaded");

    //run parent's constructor
    $this->Keuangan($base,$submenu);

    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_posting_flow.png');
    $this->tpl = $tpl;
	}/*}}}*/

  function sub_keuangan_posting_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      $base->getLang('Regular Posting')=> '?mod=keuangan_posting&cmd=regular_posting&' . MYSID,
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


  //------------------ start [Regular Posting]----------------------

  function sub_regular_posting($base)/*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl('keuangan_posting.html');
    $tpl->defineDynamicBlock(array('row'));
    if ($this->get_var('cari') == '')
    {
      $tpl->defineDynamicBlock(array('raw'));
      $tpl->assign('raw','');
    }

    $dt = $this->fill_safe_date_options($base,$tpl);

    //static vars
    $this->_fill_static_jurnal($base,$tpl);

    #$base->kcfg['soft_error'] = true;
    #$base->db->debug = true;

    // <<<
    /**
     * Filtering patient discharged status.
     * Firman, 2004/10/27 15:43:07
     * luki: add  'OR a.regpid IS NULL' untuk transaksi tanpa regpid!! [Tue Feb  1 14:29:32 WIT 2005]
     */

    $v_is_discharged = $this->get_var('is_discharged', 'f');
	$sql_apotik = "AND b.glsrcid!=3";
    $vpat_out_t = '';
    $vpat_out_f = 'checked';
    $sql_pat_out = ' AND '.
                     '((SELECT d.is_discharged '.
                       'FROM regpatient d '.
                       "WHERE d.regpid=a.regpid)='f' OR a.regpid IS NULL) ";
    if ($v_is_discharged == 't') {
	  $sql_apotik = "";
      $vpat_out_t = 'checked';
      $vpat_out_f = '';
      $sql_pat_out = ' AND '.
                     '((SELECT d.is_discharged '.
                       'FROM regpatient d '.
                       "WHERE d.regpid=a.regpid)='t' OR a.regpid IS NULL)";
    }

    // >>>

    $s = array('','','');
    $s[$this->get_var('status')] = 'selected'; 
    /*
		$autosql1 = "SELECT 
									a.gmtid,date(a.trans_date) AS tgl,b.glsrcname, 
									c.gmtdesc,COUNT(gltid) AS numcnt,-1 AS gltid 
								FROM gl_source b,gl_trans a,gl_master_trans c 
								WHERE 
									a.glsrcid=b.glsrcid AND a.gmtid=c.gmtid AND 
									date(a.trans_date) >= '{$dt['start']}' AND 
									date(a.trans_date) <= '{$dt['end']}' AND 
									b.is_auto='t' $sql_pat_out  AND 
									( (a.regpid IS NOT NULL AND a.glsrcid=2 AND 
                    (
                     ((SELECT f.is_inpatient 
                       FROM regpatient f 
                       WHERE f.regpid=a.regpid)='f' AND 
                      (SELECT d.is_discharged 
                       FROM regpatient d 
                       WHERE d.regpid=a.regpid)='t') OR 
                     ((SELECT f.is_inpatient 
                       FROM regpatient f 
                       WHERE f.regpid=a.regpid)='t' AND 
                      (SELECT d.is_discharged 
                       FROM regpatient d 
                       WHERE d.regpid=a.regpid)='f')) 
                    ) OR 
							  	  (a.glsrcid>2) OR 
								    (a.regpid IS NULL)
                  ) ";
    */
    $autosql1 = "SELECT 
									a.gmtid,date(a.trans_date) AS tgl,b.glsrcname, 
									c.gmtdesc,COUNT(gltid) AS numcnt,-1 AS gltid,a.glsrcid 
								FROM gl_source b,gl_trans a LEFT JOIN gl_master_trans c ON (a.gmtid=c.gmtid)
								WHERE 
									a.glsrcid=b.glsrcid AND 
									date(a.trans_date) >= '{$dt['start']}' AND 
									date(a.trans_date) <= '{$dt['end']}' AND 
									b.is_auto='t' $sql_pat_out  AND 
									( (a.regpid IS NOT NULL AND a.glsrcid=2 AND 
                    (
                     ((SELECT f.is_inpatient 
                       FROM regpatient f 
                       WHERE f.regpid=a.regpid)='f' AND (SELECT f.is_discharged FROM regpatient f WHERE f.regpid=a.regpid)='t') OR 
                     ((SELECT f.is_inpatient 
                       FROM regpatient f 
                       WHERE f.regpid=a.regpid)='t')) 
                    ) OR 
							  	  (a.glsrcid>2 $sql_apotik) OR 
								    (a.regpid IS NULL $sql_apotik)
                  ) ";

    $autosql2 = " GROUP BY a.gmtid,tgl,b.glsrcname,c.gmtdesc,a.glsrcid";
    
    $manusql = "SELECT
                  -1 AS gmtid,date(a.trans_date) AS tgl,b.glsrcname,
                  a.description AS gmtdesc,1 AS numcnt,a.gltid,a.glsrcid
                FROM gl_source b,gl_trans a
                WHERE
                  a.glsrcid=b.glsrcid AND
                  date(a.trans_date) >= '{$dt['start']}' AND
                  date(a.trans_date) <= '{$dt['end']}' AND
                  b.is_auto='f'";

    $osql = " ORDER BY tgl,a.gmtid";

    $isposted_sql = '';
    if ($this->get_var('status') == 0) //not posted
    {
      $isposted_sql = " AND a.is_posted='f'";
    }
    elseif ($this->get_var('status') == 1) //posted
    {
      $isposted_sql = " AND a.is_posted='t'";
    }
    
    if ($this->get_var('mjurnal') == $this->get_var('ajurnal'))
    {
      $vajurnal = $vmjurnal = 'checked';
      $sql  = "SELECT * FROM (";
      $sql .= $manusql . $isposted_sql;
      $sql .= " UNION ";
      $sql .= $autosql1 . $isposted_sql . $autosql2;
      $sql .= ") alltr ";
      $sql .= "ORDER BY tgl,gmtid";
    }
    elseif ($this->get_var('mjurnal') != '')
    {
      $vmjurnal = 'checked';
      $sql = $manusql . $isposted_sql . $osql;
    }
    elseif ($this->get_var('ajurnal') != '')
    {
      $vajurnal = 'checked';
      $sql = $autosql1 . $isposted_sql . $autosql2 . $osql;
    }

    //echo $sql;
    $tpl->assign(array(
      'LISTTITLE'   => $base->getLang('List Jurnal') .' : &nbsp; '.$dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
      'OPT'         => '&nbsp',
      'S0'          => $s[0],
      'S1'          => $s[1],
      'S2'          => $s[2],
      'VPAT_OUT_T'  => $vpat_out_t,
      'VPAT_OUT_F'  => $vpat_out_f,
      'VAJURNAL'    => $vajurnal,
      'VMJURNAL'    => $vmjurnal
    ));

    #print "sql=$sql\n";
    $p  = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum']+60,$base->kcfg['maxnum']+60);
    $l  = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

    $i = 0;
    while (!$rs->EOF)
    {
      if ($this->get_var('status') == 0) //not posted
      {
        $opt = "
              <input type=\"hidden\" name=\"tgls[$iz]\" value=\"{$rs->fields['tgl']}\">
              <input type=\"hidden\" name=\"gmtids[$i]\" value=\"{$rs->fields['gmtid']}\">
              <input type=\"hidden\" name=\"gltids[$i]\" value=\"{$rs->fields['gltid']}\">
              <input type=\"checkbox\" name=\"topos[$i]\" value=\"1\">";
        $i++;
      }
      elseif ($this->get_var('status') == 1) //posted
      {
        $opt = "";
      }

      $mygmtid = $rs->fields['gmtid'];
      if ($rs->fields['gmtid'] == -1) //
      {
        $mygmtid .= "&gltid=".$rs->fields['gltid'];
      }

      $tpl->assignDynamic('row', array(
        'VTGL'  => $dp->dbtstamp2string($rs->fields['tgl']),
        'VSRC'  => $rs->fields['glsrcname'],
        'VDESC' => $rs->fields['gmtdesc'],
        'VCNT'  => $rs->fields['numcnt'],
        'START' => $dt['start'],
        'END'   => $dt['end'],
		'TGLHR' => $rs->fields['tgl'],
        'VSTATUS' => $this->get_var('status'),
//        'VGMTID'=> $rs->fields['gmtid'],
		'VGLSRCID'=> $rs->fields['glsrcid'],
        'VGMTID'=> $mygmtid,
        'VOPT'  => $opt,
        'IS_DISCHARGED' => $v_is_discharged,
        'SID'   => MYSID
      ));
      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }

    $cek = $this->is_trans_valid($base,$dt['start'],$dt['end']);

    $onc = "return false;";
    if (($i > 0) && ($cek))
    {
      $onc = "if (confirm('Post Transaction ?')) return true;else return false;";
    }
    elseif (!$cek)
    {
      $onc = "alert('".$base->getLang('Error: Posting tidak dapat dilakukan bila\nADA pasien rawat jalan yang belum discharge')."');return false;";
    }
    
    $tpl->Assign( array(
      'ONSCLICK' => $onc,
      'BEG' => '0',
      'END' => $i,
      'SD'  => $dt['start'],
      'ED'  => $dt['end']
    ));


    $this->tpl = $tpl;
  }/*}}}*/

  function sub_more_detail_jurnal($base)/*{{{*/
  {
    	$dp = new dateparse;
		$tpl = $base->_get_tpl('keuangan_posting_detail1.html');
    	$tpl->defineDynamicBlock(array('row'));
		$gmtid=$this->get_var('gmtid');
		$glsrcid = $this->get_var('glsrcid');
		$gltid=$this->get_var('gltid');
		$start=$this->get_var('start');
		$end=$this->get_var('end');
		$tglhr=$this->get_var('tglhr');

		if ($gmtid < 0) $sqlgmtid = ' AND a.gmtid IS NULL ';
		else $sqlgmtid = " AND a.gmtid=$gmtid ";

    $sqlgltid = "";
    if ($gltid != '') $sqlgltid = " AND a.gltid=$gltid";
		
	$isposted_sql = '';
    if ($this->get_var('status') == 0) //not posted
    {
      $isposted_sql = " AND a.is_posted='f'";
    }
    elseif ($this->get_var('status') == 1) //posted
    {
      $isposted_sql = " AND a.is_posted='t'";
    }

    // <<<
    /**
     * Filtering patient discharged status.
     * Firman, 2004/10/27 15:43:07
     * luki: add  'OR a.regpid IS NULL' untuk transaksi tanpa regpid!! [Tue Feb  1 14:29:32 WIT 2005]
     */

    $v_is_discharged = $this->get_var('is_discharged', 'f');
    $sql_pat_out = ' AND '.
                     '((SELECT d.is_discharged '.
                       'FROM regpatient d '.
                       "WHERE d.regpid=a.regpid)='f' OR a.regpid IS NULL)";
    if ($v_is_discharged == 't') {
      $sql_pat_out = ' AND '.
                     '((SELECT d.is_discharged '.
                       'FROM regpatient d '.
                       "WHERE d.regpid=a.regpid)='t' OR a.regpid IS NULL)";
    }

    // >>>

/*		
		$sql = "SELECT 
              a.*,b.glsrcname FROM gl_trans a,gl_source b
            WHERE
              a.glsrcid=b.glsrcid AND a.gmtid=$gmtid AND date(a.trans_date) = '$tglhr' 
			  AND ((a.regpid IS NOT NULL AND a.glsrcid=2 
			  AND (SELECT d.is_discharged FROM regpatient d WHERE d.regpid=a.regpid)='t') OR (a.glsrcid>2) OR (a.regpid IS NULL)) $isposted_sql
			ORDER BY a.trans_date";
*/
		// ??????? RIO
		
        $sql = "SELECT
			        a.*,b.glsrcname 
						FROM gl_trans a,gl_source b
						WHERE 
							a.glsrcid=b.glsrcid $sqlgmtid $sqlgltid AND		
									date(a.trans_date) = '{$tglhr}' AND ((b.is_auto='t' $sql_pat_out) OR b.is_auto='f') AND 
									( (a.regpid IS NOT NULL AND a.glsrcid=2 ";
		$sql .= "				AND 
							      (
							       ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='f' AND  
											(SELECT d.is_discharged 
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='t') OR 
										 ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='t' AND  
											(SELECT d.is_discharged                   
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='f') OR
										  ((SELECT d.is_discharged 
												FROM regpatient d 
												WHERE d.regpid=a.regpid)='t')
										 ) 
							     ) OR 
							  	(a.glsrcid<>2) OR 
								  (a.regpid IS NULL)) ";
		$sql .= " 			AND a.glsrcid=$glsrcid";
		$sql .= "			  $isposted_sql 
								ORDER BY a.trans_date	
									";//echo $sql;
	//echo $sql;								
//echo nl2br("$sql");		 
	//static vars
    $this->_fill_static_jurnal($base,$tpl);
	 $tpl->assign(array(
      'LISTTITLE'   => $base->getLang('Detail List Jurnal') .' : &nbsp; '.$dp->isodate2string($start).' - '.$dp->isodate2string($end),
	  'ID'			=> $base->getLang('ID')
	  ));
	
	$p  = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l  = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

		 while (!$rs->EOF)
    {
			$jam = explode(' ',$rs->fields['trans_date']);
			$jam = explode('.',$jam[1]);
			$jam = explode(':',$jam[0]);
			$regpid = @intval($rs->fields['regpid']);
      $tpl->assignDynamic('row', array(
		'VBG'	=> ($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid='{$regpid}'")=='f')?'#FFFFCC':'#F5F5F5',
        'VTGL'  => $dp->dbtstamp2string($rs->fields['trans_date']) . " {$jam[0]}:{$jam[1]}",
        'VSRC'  => $rs->fields['glsrcname'],
        'GLTID' => $this->format_gljurnal($rs->fields['glsrcid'],$rs->fields['gltid']),
        'VDESC' => $rs->fields['description'],
        'SID'   => MYSID,
        'VGLTID'=> $rs->fields['gltid'],
        'VOPT'  => ''
      ));
      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }
		  $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_regular_posting($base)/*{{{*/
  {
    loadClass('modules.keuangan.general_ledger');
    $startdate = $this->get_var('startdate');
    $enddate   = $this->get_var('enddate');
    if (!$startdate || !$enddate)
    {
      $this->tpl = $this->error_page($base,'Insufficient data.');
      return;
    }

    $newsplit1 = explode("-",$startdate); 
    $mystartdate = mktime(0,0,0,$newsplit1[1],$newsplit1[2],$newsplit1[0]);
    $newsplit2 = explode("-",$enddate); 
    $myenddate = mktime(0,0,0,$newsplit2[1],$newsplit2[2],$newsplit2[0]);

    $dnow = time();
    if (($mystartdate > $dnow) || ($myenddate > $dnow))
    {
      $this->tpl = $this->error_page($base,$base->getLang("Posting hanya untuk transaksi pada hari ini ($dnow) dan sebelumnya $startdate $enddate"));
      return;
    }
    
    if (!$this->is_trans_valid($base,$startdate,$enddate))
    {
      $this->tpl = $this->error_page($base,$base->getLang('Error: Ada pasien rawat jalan yang belum di discharge!'));
      return;
    }

    $topos  = $this->get_var('topos');
    $gmtids = $this->get_var('gmtids');
    $gltids = $this->get_var('gltids');
    $tgls   = $this->get_var('tgls');
    if (!is_array($topos))
    {
      $this->tpl = $this->error_page($base,$base->getLang('Tidak ada data'));
      return;
    }
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $ok = true;
    $sqls = array();
    foreach ($topos as $k=>$v)
    {
      if (!$ok) break;
      if ($v != '1') continue;
      if (@intval($gmtids[$k]) > 0) //automated
      {
        $ok = $this->posting_by_gmtid($base,$gmtids[$k],$tgls[$k]);
        if ($ok)
        {
          foreach ($this->_gltids as $kgltid=>$vgltid)
          {
            if ($ok)
            {
              $sql = "UPDATE gl_trans SET is_posted='t' WHERE gmtid='{$gmtids[$k]}' AND date(trans_date)='{$tgls[$k]}' AND is_posted='f' AND gltid='{$vgltid}'";
//            echo "<br>$sql\r\n";
              $ok = $base->dbquery($sql);
            }
          }
        }
      }
      else //from manual jurnal
      {
        $ok = $this->posting_by_gltid($base,$gltids[$k]);
        if ($ok)
        {
          $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltids[$k]}' AND date(trans_date)='{$tgls[$k]}' AND is_posted='f'";
          $ok = $base->dbquery($sql);
        }
      }
    }

    if (!$ok)
    {
      $this->tpl = $this->error_page($base,"Error when posting. ".$base->db->errormsg());
      $base->db->rollbackTrans();
    }
    else
    {
      $this->tpl = $base->getMessagePage($base->getLang("Posting OK").".<br><input type=\"button\" onClick=\"window.location.replace('?mod=keuangan_posting&cmd=regular_posting&d={$newsplit1[2]}&m={$newsplit1[1]}&y={$newsplit1[0]}&d2={$newsplit2[2]}&m2={$newsplit2[1]}&y2={$newsplit2[0]}&".MYSID."')\" value=\"Kembali\">");
      //$this->tpl = $this->error_page($base,'Posting OK.');
      $base->db->commitTrans();
    }
  }/*}}}*/

  //automated
  function posting_by_gmtid($base,$gmtid,$tgl)/*{{{*/
  {
    $t = explode('-',$tgl);
		$sql = "SELECT a.gltid,b.*,c.gctid
						FROM gl_trans a,gl_trans_detail b,gl_coa c
						WHERE 
							a.gltid=b.gltid AND b.coaid=c.coaid AND a.gmtid='$gmtid' AND		
									date(a.trans_date) = '{$tgl}' AND 
									a.is_posted='f' AND 
									( (a.regpid IS NOT NULL AND a.glsrcid=2 AND 
							      (
							       ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='f' AND  
											(SELECT d.is_discharged 
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='t') OR 
										 ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='t' AND  
											(SELECT d.is_discharged 
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='f') OR
                      ((SELECT d.is_discharged
                        FROM regpatient d
                        WHERE d.regpid=a.regpid)='t')
										 ) 
							     ) OR 
							  	(a.glsrcid>2) OR 
								  (a.regpid IS NULL)) ";
/*
    $sql = "SELECT a.gltid,b.*,c.gctid 
            FROM gl_trans a,gl_trans_detail b,gl_coa c 
            WHERE 
              a.gltid=b.gltid AND b.coaid=c.coaid AND a.gmtid='$gmtid' AND 
              date(a.trans_date)='$tgl' AND a.is_posted='f' AND ((a.regpid IS NOT NULL AND a.glsrcid=2 AND (SELECT d.is_discharged FROM regpatient d WHERE d.regpid=a.regpid)='t') OR (a.glsrcid>2) OR (a.regpid IS NULL)) ";
*/							
//    echo "<br>$sql\r\n";
    $rs = $base->dbquery($sql);
    $ok = true;
    $this->_gltids = array();
		if ($rs->EOF)
		{
			$sql = "SELECT a.gltid
						FROM gl_trans a
						WHERE 
							a.gmtid='$gmtid' AND		
									date(a.trans_date) = '{$tgl}' AND 
									a.is_posted='f' AND 
									( (a.regpid IS NOT NULL AND a.glsrcid=2 AND 
							      (
							       ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='f' AND  
											(SELECT d.is_discharged 
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='t') OR 
										 ((SELECT f.is_inpatient 
											 FROM regpatient f 
											 WHERE f.regpid=a.regpid)='t' AND  
											(SELECT d.is_discharged 
											 FROM regpatient d 
											 WHERE d.regpid=a.regpid)='f') OR
                      ((SELECT d.is_discharged
                        FROM regpatient d
                        WHERE d.regpid=a.regpid)='t')
										) 
							     ) OR 
							  	(a.glsrcid>2) OR 
								  (a.regpid IS NULL)) ";
			$rs = $base->dbquery($sql);
	    while (!$rs->EOF)
  	  {
    	  $this->_gltids[] = $rs->fields['gltid'];
      	$rs->moveNext();
			}
		}
		else
		{
	    while (!$rs->EOF)
  	  {
    	  $this->_gltids[] = $rs->fields['gltid'];
      	if (!$ok)
	      {
  	      $this->_gltids = array();
    	    return false;
      	}
//      echo "<br>general_ledger::insert_glactual(\$base,$t[0],{$rs->fields['coaid']},$t[1],{$rs->fields['debet']},{$rs->fields['credit']});<br>\r\n";
      $ok = general_ledger::update_glactual($base,$t[0],$rs->fields['coaid'],intval($t[1]),$rs->fields['debet'],$rs->fields['credit'],$rs->fields['gctid']);
      $rs->moveNext();
			}
    }
    return true;
  }/*}}}*/


  //manual
  function posting_by_gltid($base,$gltid)/*{{{*/
  {
    $sql = "SELECT b.*,date(a.trans_date) as tgl,c.gctid 
            FROM gl_trans a,gl_trans_detail b,gl_coa c 
            WHERE 
              a.gltid=b.gltid AND b.coaid=c.coaid AND a.gltid='$gltid' AND 
              a.is_posted='f'";
    $rs = $base->dbquery($sql);
    $ok = true;
    while (!$rs->EOF)
    {
      if (!$ok) return $ok;
      $t = explode("-",$rs->fields['tgl']);
      $ok = general_ledger::update_glactual($base,$t[0],$rs->fields['coaid'],intval($t[1]),$rs->fields['debet'],$rs->fields['credit'],$rs->fields['gctid']);
      $rs->moveNext();
    }
    return true;
  }/*}}}*/

  
  
  //------------------ end   [Regular Posting]----------------------


  
  //------------------ start [SYSTEM Chart Of Account]----------------------

	function sub_list_system_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_posting_coa_list.html');
		$tpl->defineDynamicBlock(array('row','colname'));
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'TITLE' => 'Setup C.O.A Khusus untuk System',
					'GCTID' => $gctid,
					'TITLE_NAME' => $base->getLang('Deskripsi System Akun'),
					'TITLE_TYPE' => $base->getLang('No. Akun'),
					'TITLE_BAL' => $base->getLang('Tipe Akun')));

		//select coa
		$sql = "SELECT a.*,b.coacode,b.coaname,c.gctname,c.gctcode 
            FROM system_coa a,gl_coa b,gl_coa_type c
            WHERE a.coaid=b.coaid AND a.gctid=c.gctid
						ORDER BY a.keyname";
		$rs = $base->dbquery($sql);

		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
						'TYPE'  => $s . $b. $this->format_coa($rs->fields['coacode']) .' &nbsp; '. $base->getLang($rs->fields['coaname']) . $b1,
						'NAME'    => $rs->fields['description'],
            'ONCLICK' => $onclick,
            'SYSCID'   => $rs->fields['syscid'],
						'BAL'     => $rs->fields['gctname']));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_edit_system_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('keuangan_edit_system_coa.html');

		$syscid = $this->get_var('syscid',-1);

		$sql = "SELECT a.*,b.coacode,b.coaname,c.gctname,c.gctcode 
            FROM system_coa a,gl_coa b,gl_coa_type c
            WHERE a.coaid=b.coaid AND a.gctid=c.gctid AND a.syscid=$syscid
						ORDER BY a.keyname";
    $rs3 = $base->dbquery($sql);
    if ($rs3->EOF)
    {
			$this->tpl = $base->getMessagePage($base->getLang('Akun C.O.A tidak ada.'));
			return;
    }
    $gctid = $rs3->fields['gctid'];

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE is_summary='f' AND gctid='$gctid' ORDER BY coacode";
		$rs2 = $base->dbquery($sql);
		
		$tpl->Assign(array(
					'SID' => SID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Edit C.O.A system').' : ',
					'ACCTYPE' => $rs3->fields['description'],
					'VSYSCID' => $syscid,
          'CMD'   => 'act_edit_system_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'VGLTIPE' => $this->format_coa($rs3->fields['gctcode']).' '.$rs3->fields['gctname'],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $rs3->fields['fcode'],
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $rs3->fields['coaname'],
					'PARENT' => $base->getLang('No. Akun'),
					'VPARENT' => $rs2->getMenu2('coaid',$rs3->fields['coaid'],true,false,0,'class="textbox"'),
					'SUBMIT' => $base->getLang('Simpan'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_system_coa($base)/*{{{*/
	{
		$syscid = @intval($this->get_var('syscid'));
		$coaid  = @intval($this->get_var('coaid'));

		if ($syscid=='' || $coaid=='' )
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_edit_system_coa($base);
		}

		$record = array();
		$record['syscid'] = $syscid;
		$record['coaid'] = $coaid;

		$rs = $base->dbquery("SELECT * FROM system_coa WHERE syscid='$syscid'");
		$sql = $base->db->getUpdateSQL($rs,$record);
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($sql);
		$base->kcfg['soft_error'] = false;
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_edit_system_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/


  //------------------ end [SYSTEM Chart Of Account]----------------------
  

  
  //------------------ start [master transaction code]----------------------
  
  function sub_master_transaction($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_posting_gmtcode_list.html');
    $tpl->defineDynamicBlock(array('row'));

    //static
    $tpl->assign(array(
      'TITLE'          => $base->getLang('Setup Kode Transaksi'),
      'T_CODE'         => $base->getLang('Kode Transaksi'),
      'T_DESC'         => $base->getLang('Deskripsi'),
      'T_COAID'        => $base->getLang('COA'),
      'SID'            => MYSID,
      'ADD'            => $base->getLang('Tambah Kode Transaksi'),
      'T_COAID_POS'    => $base->getLang('Posisi COA'),
      'T_BAL_COAID'    => $base->getLang('Linked COA'),
      'T_BAL_COAID_POS'=> $base->getLang('Posisi Linked COA')));
    
    $sql = "SELECT * FROM v_gl_master_trans ORDER BY gmtcode";

    $p  = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l  = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }

    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'GMTID'        => $rs->fields['gmtid'],
        'SID'          => MYSID,
        'GMTCODE'      => $rs->fields['gmtcode'],
        'GMTDESC'      => $rs->fields['gmtdesc'],
        'COAID'        => $this->format_coa($rs->fields['coacode']),
        'COANAME'      => $rs->fields['coaname'],
        'COAID_POS'    => $rs->fields['coaid_pos'],
        'BAL_COAID'    => $this->format_coa($rs->fields['bal_coacode']),
        'BAL_COANAME'  => $rs->fields['bal_coaname'],
        'BAL_COAID_POS'=> $rs->fields['bal_coaid_pos']));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_master_transaction($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_edit_gmt.html');
    $this->_fill_static_kode_transaksi($base,$tpl);

    $sql = "SELECT 
              format_coa(coacode)||' '||coaname,coaid 
            FROM gl_coa 
            WHERE is_summary='f'
            ORDER BY coacode";
    $rs = $base->dbquery($sql);
    $vcoa = $rs->getMenu2('coaid','',false,false,0,'class="textbox"');
    $rs->moveFirst();
    $vbalcoa = $rs->getMenu2('bal_coaid','',false,false,0,'class="textbox"');
    $tpl->Assign(array(
      'CMD'       => 'act_add_master_transaction',
      'GMTID'     => '',
      'GMTCODE'   => '',
      'VCOA'      => $vcoa,
      'VBAL_COA'  => $vbalcoa,
      'VGMTCODE'  => $vgctcode,
      'VDESC'     => $vdesc,
      'VNOTE'     => $vnote,
      'SD'      => 'checked',
      'SK2'     => 'checked'
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_add_master_transaction($base)/*{{{*/
  {
    foreach ($this->P as $k=>$v)
    {
      $record[$k] = $v;
    }
    $sql = "SELECT * FROM gl_master_trans WHERE 1=2";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs,$record);
    $base->dbquery($sql);
    die("<script language='javascript'>window.opener.reload;window.close();</script>");
  }/*}}}*/

  function sub_edit_system_gmt($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('keuangan_edit_gmt.html');
    $this->_fill_static_kode_transaksi($base,$tpl);
    $gmtid = @intval($this->get_var('gmtid',-1));
    
    $sql = "SELECT a.* FROM gl_master_trans a WHERE gmtid='$gmtid'";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      die("<script language='javascript'>alert('Data not found');window.close();</script>");
    }

    $bal_coaid_pos = $rs->fields['bal_coaid_pos'];
    $coaid_pos = $rs->fields['bal_coaid_pos'];
    if ($bal_coaid_pos == 'K')
    {
      $tpl->assign(array('SK2'=>'checked','SD'=>'checked'));
    }
    else
    {
      $tpl->assign(array('SK'=>'checked','SD2'=>'checked'));
    }
    

    $sql = "SELECT 
              format_coa(coacode)||' '||coaname,coaid 
            FROM gl_coa 
            WHERE is_summary='f'
            ORDER BY coacode";
    $rss = $base->dbquery($sql);
    $vcoa = $rss->getMenu2('coaid',$rs->fields['coaid'],false,false,0,'class="textbox"');
    $rss->moveFirst();
    $vbalcoa = $rss->getMenu2('bal_coaid',$rs->fields['bal_coaid'],false,false,0,'class="textbox"');


    $tpl->Assign(array(
      'CMD'       => 'act_edit_system_gmt',
      'GMTID'     => $gmtid,
      'GMTCODE'   => $rs->fields['gmtcode'],
      'VCOA'      => $vcoa,
      'VBAL_COA'  => $vbalcoa,
      'VGMTCODE'  => $rs->fields['gmtcode'],
      'VDESC'     => $rs->fields['gmtdesc'],
      'VNOTE'     => $rs->fields['mynote'],
      'OPS'     => $base->getLang('Edit Kode Transaksi')
    ));
    $this->tpl = $tpl;

  }/*}}}*/

  function sub_act_edit_system_gmt($base)/*{{{*/
  {
    $gmtid = @intval($this->get_var('gmtid',-1));
    foreach ($this->P as $k=>$v)
    {
      $record[$k] = $v;
    }
    $sql = "SELECT * FROM gl_master_trans WHERE gmtid='{$gmtid}'";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getUpdateSQL($rs,$record);
    if ($sql != '')
      $base->dbquery($sql);
    die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
  }/*}}}*/
  
  //------------------ end [master transaction code]----------------------
 

  /** fill date range html options, bila ada tgl yg di depan / future
    * maka akan di set default hari ini
    * @return array(start=>(isodate),end=>(isodate))
    */
  function fill_safe_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);

    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-5,date('Y'));

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));

    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
  }/*}}}*/

  function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/

  /** check validitas dari proses posting transaction yg automated
    * @return bool
    */
  function is_trans_valid($base,$startdate,$enddate)
  {

    //2004-04-26: bisa posting untuk pasien2 yg sudah discharge saja ...
    //2004-04-28: bisa posting untuk semua pasien2 ...
    return true;

    $sql = "SELECT COUNT(a.gltid)
            FROM gl_trans a,regpatient b
            WHERE 
              a.regpid=b.regpid AND a.glsrcid=2 AND
              b.is_inpatient='f' AND b.is_discharged='f' AND
              date(a.trans_date) >= '$startdate' AND
              date(a.trans_date) <= '$enddate' AND b.is_perjanjian='f'
            ";
    $num = $base->dbGetOne($sql);
    if ($num > 0) return false;
    return true;
  }



  
  //----------------PRIVATE-------------------

  function _fill_static_jurnal($base,&$tpl)/*{{{*/
  {
    $tpl->assign(array(
      'LISTJURNAL'  => $base->getLang('Parameter Pencarian Jurnal Posting'),
      'PERIOD'      => $base->getLang('Perioda'),
      'GO'          => $base->getLang(' Cari '),
      'TGL'         => $base->getLang('Tanggal'),
      'SRC'         => $base->getLang('Asal'),
      'DESC'        => $base->getLang('Deskripsi'),
      'ADD'         => $base->getLang('Tambah'),
      'SID'         => MYSID,
      'BACK'        => $base->getLang('Batal'),
      'ACC'         => $base->getLang('Nomor Akun'),
      'POST'        => $base->getLang('Posting'),
      'DEBET'       => $base->getLang('Debit'),
      'KREDIT'      => $base->getLang('Kredit'),
      'TRID'        => $base->getLang('Jml. Tr'),
      'MSG'         => $this->errmsg,
      'OPT'         => '&nbsp',
      'VAJURNAL'=> $this->get_var('ajurnal'),
      'VMJURNAL'=> $this->get_var('mjurnal'),
      'S0'      => '',
      'S1'      => '',
      'S2'      => ''
    ));

  }/*}}}*/

  function _fill_combo_date($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1);
    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty
    ));
    return "$y-$m-$d";
  }/*}}}*/

  function _fill_static_kode_transaksi($base,&$tpl)/*{{{*/
  {
    $tpl->Assign(array(
      'MSG'     => $this->page_msg,
      'OPS'     => $base->getLang('Tambah Kode Transaksi'),
      'COA'     => $base->getLang('COA'),
      'COAPOS'  => $base->getLang('Posisi COA'),
      'KODE'    => $base->getLang('Kode'),
      'BAL_COA' => $base->getLang('Linked COA'),
      'BAL_COAPOS' => $base->getLang('Posisi Linked COA'),
      'DESC'    => $base->getLang('Deskripsi'),
      'NOTE'    => $base->getLang('Keterangan'),
      'SUBMIT'  => $base->getLang('Simpan'),
      'BATAL'   => $base->getLang('Batal'),
      'SID'     => MYSID,
      'VAJURNAL'=> $this->get_var('ajurnal'),
      'VMJURNAL'=> $this->get_var('mjurnal'),
    ));

  }/*}}}*/
}


?>
