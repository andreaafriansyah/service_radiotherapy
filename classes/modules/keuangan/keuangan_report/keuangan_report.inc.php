<?php
/**
  * Report class untuk module keuangan
  * @author Luki R (luki@terakorp.com)
  * @updated [Fri Jun 26 17:46:54 WIT 2004]
  */
loadClass('navbar.teranavbar');
loadClass('dateparse');

class keuangan_report extends keuangan
{
  var $tpl = "";
  var $modname = "Report Keuangan";
  var $params  = array();
  var $jenis   = array(
      'tb' => 'Trial Balance',
      'ic' => 'Income Statement',
      'bc' => 'Balance Sheet',
      'rk' => 'Rasio Keuangan',
      'cf' => 'Cash Flow',
      );
	var $_cur  = 0;
	var $_cury = 0;
  var $_ret_earn = 0;

	//==================START HARD CODE====================
	var $coaids = array(
		'Kewajiban Lancar'                       => 109,
		'Kas dan Setara Kas'                     => 2,
		'Piutang Pelayanan'                      => 72,
		'Aktiva Lancar'                          => 1,
		'Aktiva Tetap'                           => 208,
		'Akumulasi Penyusutan Aktiva Tetap'      => 272,
		'Amortisasi Aktiva Tidak Berwujud'       => 99,
		'Gedung dan bangunan'                    => 1840,
		'Tanah'                                  => 1844,
		'Peralatan dan Mesin'                    => 1839,
		'Peralatan dan Mesin Medis'              => 1842, //new!!
		'Kendaraan'                              => 1843, //new!!
		'Sarana Fisik Lainnya'                   => 1841,
		'Persediaan'                             => 41,
		'Perlengkapan'                           => 1838, //new!!
		'Pendapatan Operasional'                 => 24,
		'Pendapatan Non Operasional'             => 1581,
		'Pengurangan Pendapatan operasional'     => 293,
		'Beban Operasional'                      => 216,
		'Beban Non Operasional'                  => 1860,
		'Beban Bahan'                            => 218,
		'Hutang Usaha'                           => 110,
	);
	//==================START HARD CODE====================
	
  //parameter 'base' is a caller class that extends base class
  function keuangan_report(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan_report: base class not loaded");

    //run parent's constructor
    $this->Keuangan($base,$submenu);

    return $this;
  }/*}}}*/

  function sub_keuangan_report_main($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("keuangan_report_main.html");
    $tpl->defineDynamicBlock(array('row'));

    $jenis = $this->get_var('jenis','dummy');
    if ($this->params[$jenis])
    {
    }
    else
    {
      $tpl->Assign(array(
            'ADD_PARAM' => '',
            'row' => ''));
    }
    
    $vjenis = '';
    foreach ($this->jenis as $k=>$v)
    {
      if ($jenis == $k) $sel = 'selected';
      else $sql = '';
      $vjenis .= "<option value='$k' $sel>$v</option>\r\n";
    }

    $dp = new dateparse;
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y'));
        
    
    $tpl->Assign(array(
      'LISTJURNAL' => $base->getLang('Parameter Laporan'),
      'PERIOD'     => $base->getLang('Periode'),
      'BULAN'      => $base->getLang('Bulan'),
      'TAHUN'      => $base->getLang('Tahun'),
      'REP'        => $base->getLang('Jenis Laporan'),
      'GO'         => $base->getLang('Submit'),
      'VJENIS'     => $vjenis,
      'SID'        => MYSID,
      'M'           => $optm,
      'Y'           => $opty,
    ));


    $this->tpl = $tpl;
  }/*}}}*/

  
  function sub_preview_report($base)/*{{{*/
  {
    $tpl0 = $base->_get_tpl('print_index.html');
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    if ((!$bln || !$thn) || ($bln < 1) || ($bln > 12))
    {
      $tpl0 = $base->getMessagePage($base->getLang('Data kurang lengkap.'));
      $tpl0->echoParsedPage();exit;
    }

    $jenis = $this->get_var('jenis');
    switch ($jenis)
    {
      case 'tb':
        $this->sub_trial_balance($base);
        break;
      case 'ic':
        $this->sub_income_statement($base);
        break;
      case 'bc':
        $this->sub_balance_sheet($base);
        break;
      case 'rk':
        $this->sub_rasio_keuangan($base);
        break;
      case 'cf':
        $this->sub_cash_flow($base);
        break;
      default:
        $tpl0 = $base->getMessagePage($base->getLang('Harap memilih jenis laporan.'));
        $tpl0->echoParsedPage();exit;
    }
   
    $tpl0->Assign('MAIN',$this->tpl,'template');
    $tpl0->echoParsedPage();
    exit;
  }/*}}}*/

  function sub_trial_balance($base)/*{{{*/
  {
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    $tpl = $base->_get_tpl('kr_trial_balance.html');
	$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row'));
    $tpl->Assign(array(
      'VBLN' => $bln,
      'VTHN' => $thn,
    ));

    if ($bln > 12)
    {
      die('Incorrect month.');
    }
    
    $sam = '';
    if ($bln > 1)
    {
      $blnmin = $bln - 1;
      $fbefore = " get_opening_bal($blnmin,a.*) AS ab,";
      //$fbefore = " get_tb_amount($blnmin,a.amount{$blnmin}_debet,a.amount{$blnmin}_credit,a.*) AS ab,";
/* 
      for ($x=$bln;$x>=1;$x--)
      {
        $sam .= "CASE WHEN (a.amount{$x}_debet=0 AND a.amount{$x}_credit=0) THEN (";
      }
      $sam .= "a.openingbal";
      for ($x=1;$x<=$bln;$x++)
      {
        $sam .= ") ELSE a.amount{$x} END";
      }

      $sam .= " AS am";
*/      
    }
    else
    {
      $fbefore = "(CASE WHEN (b.gctid=4 OR b.gctid=5) THEN 0 ELSE a.openingbal END) AS ab,";
    }

              //a.openingbal,a.amount{$bln} AS am,a.closingbal,{$fbefore}
              //a.openingbal,get_tb_amount($bln,a.amount{$bln}_debet,a.amount{$bln}_credit,a.*) AS am,a.closingbal,{$fbefore}
    $sql = "SELECT 
              a.openingbal,a.amount{$bln} AS am,a.closingbal,{$fbefore}
              a.amount{$bln}_debet AS amd,a.amount{$bln}_credit AS amc,
              a.glyear,
              b.is_debet,b.gctid,
              format_coa(b.coacode) as glcoa, b.coaname
            FROM 
              gl_coa b LEFT JOIN gl_actual a ON (a.coaid=b.coaid)
            WHERE 
              a.glaid IS NOT NULL AND 
              a.glyear IN 
                (SELECT MAX(c.glyear) 
                 FROM gl_actual c WHERE c.glyear <={$thn} AND c.coaid=a.coaid)
            ORDER BY b.coacode
                ";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $allcre = $alldeb = 0;
    $i = 0;
    while (!$rs->EOF)
    {
      if ($rs->fields['is_debet'] == 't')
      {
        $pos = 'Dr';
      }
      else
      {
        $pos = 'Cr';
      }
      $i++;

      if ($rs->fields['glyear'] == $thn)
      {
        $allcre += floatval($rs->fields['amc']);
        $alldeb += floatval($rs->fields['amd']);
        $bbal = $this->format_money($base,$rs->fields['ab']);
        $deb  = $this->format_money($base,$rs->fields['amd']);
        $kre  = $this->format_money($base,$rs->fields['amc']);
        $eb   = $this->format_money($base,floatval($rs->fields['am'])+floatval($rs->fields['ab']));
      }
      elseif ($rs->fields['glyear'] < $thn)
      {
        if ((($rs->fields['is_debet'] == 'f') && ($rs->fields['gctid'] == '4')) || (($rs->fields['is_debet'] == 't') && ($rs->fields['gctid'] == '5')))
        {
          $bbal = $this->format_money($base,0); //resetted every year
          $eb   = $this->format_money($base,0);
        }
        else
        {
          $bbal = $this->format_money($base,$rs->fields['closingbal']);
          $eb   = $this->format_money($base,$rs->fields['closingbal']);
        }
        $deb  = $this->format_money($base,0);
        $kre  = $this->format_money($base,0);
      }
      else
      {
        $rs->moveNext();
        continue;
      }
      $tpl->AssignDynamic('row', array(
        'VNO'    => $i,
        'VCOA'   => $rs->fields['glcoa'],
        'VDESC'  => $rs->fields['coaname'],
        'SNORM'  => $pos,
        'BBAL'   => $bbal,
        'DEB'    => $deb,
        'KRE'    => $kre,
        'EB'     => $eb,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
      'ADEB'   => $this->format_money($base,$alldeb),
      'ACRE'   => $this->format_money($base,$allcre),
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_income_statement($base)/*{{{*/
  {
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    $tpl = $base->_get_tpl('kr_income_statement.html');
	$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row'));
		/*
    $sql1 = "SELECT 
              a.openingbal,a.amount{$bln} AS am,a.closingbal,
              a.amount{$bln}_debet AS amd,a.amount{$bln}_credit AS amc,
              a.glyear,
              b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
              format_coa(b.coacode) as glcoa, b.coaname,b.coacode
            FROM 
              gl_coa b LEFT JOIN gl_actual a ON (a.coaid=b.coaid)
            WHERE 
              b.gctid = %s AND
              a.glaid IS NOT NULL AND 
              a.glyear={$thn}
            ORDER BY b.coacode
              ";
		*/
    $sql1 = "SELECT 
              a.openingbal,a.amount{$bln} AS am,a.closingbal,
              a.amount{$bln}_debet AS amd,a.amount{$bln}_credit AS amc,
              a.glyear,
              b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
              format_coa(b.coacode) as glcoa, b.coaname,b.coacode
            FROM 
              gl_coa b LEFT JOIN gl_actual a ON (a.coaid=b.coaid AND a.glyear={$thn})
            WHERE 
              b.gctid = %s
            ORDER BY b.coacode
              ";

    //tipe 4
    $sql = sprintf($sql1,4);
    $rs = $base->dbquery($sql);
    $objs = array();
    while (!$rs->EOF)
    {
      $objs[$rs->fields['coaid']] = new _internal_rep_coa($rs->fields['coaid'],$rs->fields['parent_coaid'],$rs->fields['glcoa'],$rs->fields['coaname'],$rs->fields['is_summary']);
      $objs[$rs->fields['coaid']]->adjust_balance($base,$objs,$rs->fields['am'],$rs->fields['closingbal'],$rs->fields['gctid'],$rs->fields['is_debet']);
      $rs->moveNext();
    }
    
    //tipe 5
    $sql = sprintf($sql1,5);
    $rs = $base->dbquery($sql);
    $objs2 = array();
    while (!$rs->EOF)
    {
      $objs2[$rs->fields['coaid']] = new _internal_rep_coa($rs->fields['coaid'],$rs->fields['parent_coaid'],$rs->fields['glcoa'],$rs->fields['coaname'],$rs->fields['is_summary']);
      $objs2[$rs->fields['coaid']]->adjust_balance($base,$objs2,$rs->fields['am'],$rs->fields['closingbal'],$rs->fields['gctid'],$rs->fields['is_debet']);
      $rs->moveNext();
    }

    $cur = $cury = 0;
    $i = 0;
    //asort($objs);
    //reset($objs);
    $sobjs = array();
    foreach ($objs as $k=>$v)
    {
      $sobjs[$v->coacode] = $v;
    }
    $objs =& $sobjs;
    ksort($objs);
    reset($objs);
		$ovalue = 0;
    foreach ($objs as $k=>$v)
    {
      $s = explode('.',$v->coacode);
      if ($this->is_format_child($v->coacode,$v->is_summary))
      {
        $i++;
        $cur  += $v->balance;
        $cury += $v->closingbal;
        $tpl->assignDynamic('row', array(
          'VNO'   => $i,
          'VCOA'  => $v->coacode,
          'VDESC' => $v->coaname,
          'SBLN'  => $this->format_money($base,$v->balance),
          'STHN'  => $this->format_money($base,$v->closingbal),
        ));
        $tpl->parseConcatDynamic('row');
      }
      elseif ($this->is_format_sub($v->coacode,$v->is_summary))
      {
				if ($i > 0)
				{
	        $tpl->assignDynamic('row', array(
  	        'VNO'   => '&nbsp;',
    	      'VCOA'  => "<strong>&nbsp;</strong>",
      	    'VDESC' => "<strong>SUB TOTAL</strong>",
        	  'SBLN'  => '&nbsp;<i>'.$ovalue1.'</i>',
          	'STHN'  => '&nbsp;<i>'.$ovalue2.'</i>',
	        ));
  	      $tpl->parseConcatDynamic('row');
				}
				$ovalue1 = $this->format_money($base,$v->balance);
				$ovalue2 = $this->format_money($base,$v->closingbal);
        $tpl->assignDynamic('row', array(
          'VNO'   => '&nbsp;',
          'VCOA'  => "<strong>{$v->coacode}</strong>",
          'VDESC' => "<strong>{$v->coaname}</strong>",
          'SBLN'  => '&nbsp;',
          'STHN'  => '&nbsp;',
        ));
        $tpl->parseConcatDynamic('row');

      }
    }

		if ($i > 0)
		{
	      $tpl->assignDynamic('row', array(
  	     'VNO'   => '&nbsp;',
         'VCOA'  => "<strong>&nbsp;</strong>",
        'VDESC' => "<strong>SUB TOTAL</strong>",
     	  'SBLN'  => '&nbsp;<i>'.$ovalue1.'</i>',
       	'STHN'  => '&nbsp;<i>'.$ovalue2.'</i>',
	       ));
  	     $tpl->parseConcatDynamic('row');
		}


		//======untuk 5 (beban)======

    $sobjs = array();
    foreach ($objs2 as $k=>$v)
    {
      $sobjs[$v->coacode] = $v;
    }
    $objs2 =& $sobjs;
    ksort($objs2);
    reset($objs2);

    foreach ($objs2 as $k=>$v)
    {
      $s = explode('.',$v->coacode);
      if ($this->is_format_child($v->coacode,$v->is_summary))
      {
        $i++;
        $cur  -= $v->balance;
        $cury -= $v->closingbal;
        $tpl->assignDynamic('row', array(
          'VNO'   => $i,
          'VCOA'  => $v->coacode,
          'VDESC' => $v->coaname,
          'SBLN'  => $this->format_money($base,$v->balance),
          'STHN'  => $this->format_money($base,$v->closingbal),
        ));
        $tpl->parseConcatDynamic('row');
      }
      elseif ($this->is_format_sub($v->coacode,$v->is_summary))
      {
        $tpl->assignDynamic('row', array(
          'VNO'   => '&nbsp;',
          'VCOA'  => "<strong>{$v->coacode}</strong>",
          'VDESC' => "<strong>{$v->coaname}</strong>",
          'SBLN'  => '&nbsp;',
          'STHN'  => '&nbsp;',
        ));
        $tpl->parseConcatDynamic('row');

      }
    }


    if ($i < 1)
    {
      $tpl->Assign('row','');
    }

    $tpl->Assign(array(
      'VBLN' => $bln,
      'VTHN' => $thn,
      'TOT'  => $this->format_money($base,$cur),
      'TOTY' => $this->format_money($base,$cury),
    ));
    $this->tpl = $tpl;
		$this->_cur  = $cur;
		$this->_cury = $cury;
  }/*}}}*/

	function sub_balance_sheet($base)/*{{{*/
	{
		//untuk nyari laba ditahan tahun berjalan
		$this->sub_income_statement($base);

		$tpl = $base->_get_tpl('kr_balance_sheet.html');
		$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row','row2'));
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    $tpl->Assign(array(
      'VBLN' => $bln,
      'VTHN' => $thn,
    ));
/*		
    $sql1 = "SELECT 
              a.openingbal,a.amount{$bln} AS am,a.closingbal,
              a.amount{$bln}_debet AS amd,a.amount{$bln}_credit AS amc,
              a.glyear,
              b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
              format_coa(b.coacode) as glcoa, b.coaname,b.coacode
            FROM 
              gl_coa b LEFT JOIN gl_actual a 
							ON (a.coaid=b.coaid AND a.glaid IS NOT NULL AND a.glyear={$thn})
            WHERE 
              b.gctid = %s
            ORDER BY b.coacode
              ";

    $sql1 = "SELECT 
              a.closingbal,
			        (CASE WHEN (b.gctid=4 OR b.gctid=5) THEN 0 ELSE a.openingbal END) AS openingbal,
              a.glyear,
              b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
              format_coa(b.coacode) as glcoa, b.coaname
            FROM 
              gl_coa b LEFT JOIN gl_actual a ON (a.coaid=b.coaid)
            WHERE 
              a.glaid IS NOT NULL AND 
							b.gctid = %s AND
              a.glyear IN 
                (SELECT MAX(c.glyear) 
                 FROM gl_actual c WHERE c.glyear <={$thn} AND c.coaid=a.coaid)
            ORDER BY b.coacode
                ";
*/
		$sql1 = "
					SELECT 
						(CASE 
					    WHEN (a.closingbal IS NULL OR ((b.gctid=4 OR b.gctid=5) AND (a.glyear < {$thn}))) 
		  				THEN 0 ELSE a.closingbal END) AS closingbal,
					(CASE WHEN (a.openingbal IS NULL OR (b.gctid=4 OR b.gctid=5)) THEN 0 ELSE a.openingbal END) AS openingbal, 
							a.glyear, 
        		  b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
		          format_coa(b.coacode) as glcoa, b.coaname
					FROM gl_coa b 
					LEFT JOIN gl_actual a 
					ON (a.coaid=b.coaid AND 
							a.glyear IN (SELECT MAX(c.glyear) FROM gl_actual c WHERE c.glyear <={$thn} AND c.coaid=a.coaid)) 
					WHERE b.gctid = %s ORDER BY b.coacode 
							";
							
		//-=-=-=-=-=-=-=-=-=-=-=kiri (AKTIVA) tipe 1-=-=-=-=-=-=-=-=-=-=-=-=-=-=
		$this-> _process_bal_sheet($base,$sql1,'A','row',1,$tpl);

		//-=-=-=-=-=-=-=-=-=-=-=kanan (KEWAJIBAN) tipe 2-=-=-=-=-=-=-=-=-=-=-=-=-=-=
		$kw = $this-> _process_bal_sheet($base,$sql1,'B','row2',2,$tpl);
		//-=-=-=-=-=-=-=-=-=-=-=kanan (EQUITAS) tipe 3-=-=-=-=-=-=-=-=-=-=-=-=-=-=
		$tpl->assignDynamic('row2', array(
			'VNO'   => '&nbsp;',
			'VCOA'  => '&nbsp;',
			'VDESC' => '&nbsp;',
			'SBLN'  => '&nbsp;',
			'STHN'  => '&nbsp;',
		));
		$tpl->parseConcatDynamic('row2');

    //=====================cari ret earning prev. year
    $sql1 = "SELECT 
              SUM(a.closingbal) as closingbal,
              b.gctid
            FROM 
              gl_coa b,gl_actual a
            WHERE 
              (b.gctid = 4 OR b.gctid=5) AND a.coaid=b.coaid AND a.glyear<{$thn}
            GROUP BY b.gctid
              ";
    $rs2 = $base->dbquery($sql1);
    $ptot = array();
    while (!$rs2->EOF)
    {
      $ptot[$rs2->fields['gctid']] += $rs2->fields['closingbal'];
      $rs2->moveNext();
    }
    $this->_ret_earn = $ptot[4] - $ptot[5];

    //cari judul
    $sql = "SELECT format_coa(coacode) as coacode,coaname 
            FROM gl_coa a,system_coa b
            WHERE a.coaid=b.coaid AND b.keyname='INCOMESUMMARY_ACCT'";
    $rsf = $base->dbquery($sql);

		$eq = $this-> _process_bal_sheet($base,$sql1,'C','row2',3,$tpl);
		$tpl->assignDynamic('row2', array(
			'VNO'   => '&nbsp;',
			'VCOA'  => $rsf->fields['coacode'],
			'VDESC' => '&nbsp;<i>'.$rsf->fields['coaname'].'</i>',
			'SBLN'  => '&nbsp;',
			'STHN'  => $this->format_money($base,$this->_cury),
		));
		$tpl->parseConcatDynamic('row2');

		$tmp_totcury = $eq['totcury'] + $this->_cury;
		
		//khusus equitas + kewajiban
		$totcur  = $kw['totcur'] + $eq['totcur'];
		$totcury = $kw['totcury'] + $eq['totcury'] + $this->_cury;
		
		  $tpl->assignDynamic('row2', array(
  		  'VNO'   => '&nbsp;',
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>TOTAL ".$eq['maintitle']."</b>",
  	    'SBLN'  => '<b>'.$this->format_money($base,$eq['totcur']).'</b>',
    	  'STHN'  => '<b>'.$this->format_money($base,$tmp_totcury).'</b>',
		  ));
  		$tpl->parseConcatDynamic('row2');

		$tpl->assignDynamic('row2', array(
			'VNO'   => '&nbsp;',
			'VCOA'  => '&nbsp;',
			'VDESC' => '&nbsp;',
			'SBLN'  => '&nbsp;',
			'STHN'  => '&nbsp;',
		));
		$tpl->parseConcatDynamic('row2');

			  $tpl->assignDynamic('row2', array(
  		  'VNO'   => '&nbsp;',
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>TOTAL ".$eq['maintitle']." + KEWAJIBAN </b>",
  	    'SBLN'  => '<b>'.$this->format_money($base,$totcur).'</b>',
    	  'STHN'  => '<b>'.$this->format_money($base,$totcury).'</b>',
		  ));
  		$tpl->parseConcatDynamic('row2');
	

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_rasio_keuangan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('kr_rasio_keuangan.html');
$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row'));
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    $tpl->Assign(array(
      'VBLN' => $bln,
      'VTHN' => $thn,
    ));

		$n = 0;
		$all_objs = $this->get_all_summary($base,$thn);
		$objs_aktiva      = $all_objs['aktiva'];
		$objs_kewajiban   = $all_objs['kewajiban'];
		$objs_equity      = $all_objs['equity'];
		$objs_penghasilan = $all_objs['penghasilan'];
		$objs_beban       = $all_objs['beban'];

    //=-=-=-=-=-= Likuiditas/*{{{*/
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;<b>Likuiditas</b>",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #1: CashRatio/*{{{*/
		$n++;
		$obj = $objs_aktiva[$this->coaids['Kas dan Setara Kas']];
    $kas = $kewajiban_lancar = "?";
		if (is_object($obj))
		{
			$kas = $obj->closingbal;
		}
		$obj = $objs_kewajiban[$this->coaids['Kewajiban Lancar']];
		if (is_object($obj))
		{
			$kewajiban_lancar = $obj->closingbal;
		}

    $cash_ratio = '?';
		if ("$kas" != '?' && "$kewajiban_lancar" != '?' && $kewajiban_lancar != 0)
		{
		  $cash_ratio = round(($kas/$kewajiban_lancar)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Cash Ratio",
	      'VDESC' => "&nbsp;(kas dan setara kas/total kewajiban lancar)*100%",
  	    'SBLN'  => "&nbsp;{$cash_ratio} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #2: Acid Test Ratio (Quick Ratio)/*{{{*/
		$n++;
		$obj = $objs_aktiva[$this->coaids['Piutang Pelayanan']];
		$piutang_pelayanan = '?';
		if (is_object($obj))
		{
			$piutang_pelayanan = $obj->closingbal;
		}

    $acid_ratio = '?';
		if ("$kas" != '?' && "$kewajiban_lancar" != '?' && "$piutang_pelayanan" != '?' && $kewajiban_lancar != 0)
		{
		  $acid_ratio = round((($kas+$piutang_pelayanan)/$kewajiban_lancar)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Acid Test Ratio (Quick Ratio)",
	      'VDESC' => "&nbsp;(kas dan setara kas + Piutang Pelayanan)/total kewajiban lancar)*100%",
  	    'SBLN'  => "&nbsp;{$acid_ratio} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #3: Current Ratio/*{{{*/
		$n++;
		$obj = $objs_aktiva[$this->coaids['Aktiva Lancar']];
		$aktiva_lancar = '?';
		if (is_object($obj))
		{
			$aktiva_lancar = $obj->closingbal;
		}

    $current_ratio = '?';
		if ("$aktiva_lancar" != '?' && "$kewajiban_lancar" != '?' && $kewajiban_lancar != 0)
		{
		  $current_ratio = round((($aktiva_lancar)/$kewajiban_lancar)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Current Ratio",
	      'VDESC' => "&nbsp;(total aktiva lancar/total kewajiban lancar)*100%",
  	    'SBLN'  => "&nbsp;{$current_ratio} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #4: Net Working Capital of Sales/*{{{*/
		$n++;
		$obj = $objs_penghasilan[$this->coaids['Pendapatan Operasional']];
		$pendapatan_operasional = '?';
		if (is_object($obj))
		{
			$pendapatan_operasional = $obj->closingbal;
		}

    $net = '?';
		if ("$aktiva_lancar" != '?' && "$kewajiban_lancar" != '?' && "$pendapatan_operasional" != '?' && $pendapatan_operasional != 0)
		{
		  $net = round((($aktiva_lancar-$kewajiban_lancar)/$pendapatan_operasional)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Net Working Capital of Sales",
	      'VDESC' => "&nbsp;((total aktiva lancar-total kewajiban lancar)/pendapatan operasional)*100%",
  	    'SBLN'  => "&nbsp;{$net} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');


		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/


    //=-=-=-=-=-= Rasio Aktivitas/*{{{*/
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;<b>Rasio Aktivitas</b>",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #5: Inventory Turn Over/*{{{*/
		$n++;
		$obj = $objs_beban[$this->coaids['Beban Bahan']];
		$beban_bahan = '?';
		if (is_object($obj))
		{
			$beban_bahan = $obj->closingbal;
		}
		
		$obj = $objs_aktiva[$this->coaids['Persediaan']];
		$total_persediaan = '?';
		if (is_object($obj))
		{
			$total_persediaan = $obj->closingbal;
		}

    $ito = '?';
		if ("$beban_bahan" != '?' && "$total_persediaan" != '?')
		{
			if ($total_persediaan != 0)
			  $ito = round(($beban_bahan/$total_persediaan),2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Inventory Turn Over",
	      'VDESC' => "&nbsp;(beban bahan/total persediaan)",
  	    'SBLN'  => "&nbsp;{$ito} X",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #6: Receivable Turn Over/*{{{*/
		$n++;

    $receivable_to = '?';
		if ("$piutang_pelayanan" != '?' && "$pendapatan_operasional" != '?' && $piutang_pelayanan != 0 )
		{
		  $receivable_to = round(($pendapatan_operasional/$piutang_pelayanan),2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Receivable Turn Over",
	      'VDESC' => "&nbsp;(pendapatan operasional/piutang pelayanan)",
  	    'SBLN'  => "&nbsp;{$receivable_to} X",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #7: Collection Period/*{{{*/
		$n++;
		$obj = $objs_beban[$this->coaids['Beban Operasional']];
		$beban_operasional = '?';
		if (is_object($obj))
		{
			$beban_operasional = $obj->closingbal;
		}

		$obj = $objs_penghasilan[$this->coaids['Pengurangan Pendapatan operasional']];
		$pengurangan_pendapatan_operasional = '?';
		if (is_object($obj))
		{
			$pengurangan_pendapatan_operasional = $obj->closingbal;
		}

		$sd_setelah_operasional = '?';
		if (("$beban_operasional" != '?') && ("$pendapatan_operasional" != '?') && ("$pengurangan_pendapatan_operasional" != '?'))
		{
			$sd_setelah_operasional = $pendapatan_operasional - $pengurangan_pendapatan_operasional - $beban_operasional;
		}

    $colper = '?';
		if (("$piutang_pelayanan" != '?') && ("$beban_operasional" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($sd_setelah_operasional != 0)
			  $colper = round(($piutang_pelayanan/$sd_setelah_operasional)*365,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Collection Period",
	      'VDESC' => "&nbsp;(total piutang pelayanan/surplus (defisit) setelah biaya operasional)*365 hari",
  	    'SBLN'  => "&nbsp;{$colper}",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #8: Current Asset Turn Over/*{{{*/
		$n++;

    $cato = '?';
		if (("$aktiva_lancar" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($aktiva_lancar != 0)
			  $cato = round(($pendapatan_operasional/$aktiva_lancar),2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Current Asset Turn Over",
	      'VDESC' => "&nbsp;(pendapatan operasional/total aktiva lancar)",
  	    'SBLN'  => "&nbsp;{$cato} X",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #9: Fixed Asset Turn Over/*{{{*/
		$n++;
		$obj = $objs_aktiva[$this->coaids['Aktiva Tetap']];
		$aktiva_tetap = '?';
		if (is_object($obj))
		{
			$aktiva_tetap = $obj->closingbal;
		}

    $fato = '?';
		if (("$aktiva_tetap" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($aktiva_tetap != 0)
			  $fato = round(($pendapatan_operasional/$aktiva_tetap),2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Fixed Asset Turn Over",
	      'VDESC' => "&nbsp;(pendapatan operasional/total aktiva tetap)",
  	    'SBLN'  => "&nbsp;{$fato} X",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #10: Total Asset Turn Over/*{{{*/
		$n++;
		$total_aktiva = '?';
		$total_aktivas = $this->_hitung_total_summary($objs_aktiva);
		$total_aktiva = $total_aktivas['closingbal'];

    $tato = '?';
		if (("$total_aktiva" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($total_aktiva != 0)
			  $tato = round(($pendapatan_operasional/$total_aktiva),2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Total Asset Turn Over",
	      'VDESC' => "&nbsp;(pendapatan operasional/total aktiva)",
  	    'SBLN'  => "&nbsp;{$tato} X",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #11: Sales to Net Earned/*{{{*/
		$n++;
		$sd_thn_berjalan = '?';

		//untuk nyari laba ditahan tahun berjalan
		$this->sub_income_statement($base);
		$sd_thn_berjalan = $this->_cury;

    $stn = '?';
		if (("$sd_thn_berjalan" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($pendapatan_operasional != 0)
			  $stn = round(($sd_thn_berjalan/$pendapatan_operasional)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Sales to Net Earned",
	      'VDESC' => "&nbsp;(surplus (defisit) tahun berjalan/pendapatan operasional)*100%",
  	    'SBLN'  => "&nbsp;{$stn} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');
/*}}}*/

		
    //=-=-=-=-=-= Rasio Leverage/*{{{*/
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;<b>Rasio Leverage</b>",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');
/*}}}*/

    //rasio #12: Debt to Total Asset/*{{{*/
		$n++;
		$total_kewajiban = '?';
		$total_kewajibans = $this->_hitung_total_summary($objs_kewajiban);
		$total_kewajiban = $total_kewajibans['closingbal'];

    $dta = '?';
		if (("$total_aktiva" != '?') && ("$total_kewajiban" != '?'))
		{
		  if ($total_aktiva != 0)
			  $dta = round(($total_kewajiban/$total_aktiva)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Debt to Total Asset",
	      'VDESC' => "&nbsp;(total kewajiban/total aktiva)*100%",
  	    'SBLN'  => "&nbsp;{$dta} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');
		/*}}}*/
		
		
    //=-=-=-=-=-= Rasio Solvabilitas/*{{{*/
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;<b>Rasio Solvabilitas</b>",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #13: Solvabilitas/*{{{*/
		$n++;
		$total_equity = '?';
		$total_equitys = $this->_hitung_total_summary($objs_equity);
		$total_equity = $total_equitys['closingbal'] + $sd_thn_berjalan;

    $rsov = '?';
		if (("$total_aktiva" != '?') && ("$total_equity" != '?'))
		{
		  if ($total_equity != 0)
			  $rsov = round(($total_aktiva/$total_equity)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Solvabilitas",
	      'VDESC' => "&nbsp;(total aktiva/total equity)*100%",
  	    'SBLN'  => "&nbsp;{$rsov} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #14: Debt To Equity Ratio/*{{{*/
		$n++;

    $der = '?';
		if (("$total_kewajiban" != '?') && ("$total_equity" != '?'))
		{
		  if ($total_equity != 0)
			  $der = round(($total_kewajiban/$total_equity)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Debt To Equity Ratio",
	      'VDESC' => "&nbsp;(total kewajiban/total equity)*100%",
  	    'SBLN'  => "&nbsp;{$der} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');
		/*}}}*/


    //=-=-=-=-=-= Rasio Rentabilitas/*{{{*/
		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;",
    		'VCOA'  => "&nbsp;<b>Rasio Rentabilitas</b>",
	      'VDESC' => "&nbsp;",
  	    'SBLN'  => "&nbsp;",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #15: Gross Profit Margin/*{{{*/
		$n++;

    $gpm = '?';
		if (("$sd_setelah_operasional" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($pendapatan_operasional != 0)
			  $gpm = round(($sd_setelah_operasional/$pendapatan_operasional)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Gross Profit Margin",
	      'VDESC' => "&nbsp;(surplus (defisit) setelah biaya operasional/pendapatan operasional)*100%",
  	    'SBLN'  => "&nbsp;{$gpm} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #16: Net Profit Margin/*{{{*/
		$n++;

    $npm = '?';
		if (("$sd_thn_berjalan" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($pendapatan_operasional != 0)
			  $npm = round(($sd_thn_berjalan/$pendapatan_operasional)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Net Profit Margin",
	      'VDESC' => "&nbsp;(surplus (defisit) tahun berjalan/pendapatan operasional)*100%",
  	    'SBLN'  => "&nbsp;{$npm} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #17: Net Return on Investment/*{{{*/
		$n++;

    $nri = '?';
		if (("$sd_thn_berjalan" != '?') && ("$pendapatan_operasional" != '?'))
		{
		  if ($total_aktiva != 0)
			  $nri = round(($sd_thn_berjalan/$total_aktiva)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Net Return on Investment",
	      'VDESC' => "&nbsp;(surplus (defisit) tahun berjalan/total aktiva)*100%",
  	    'SBLN'  => "&nbsp;{$nri} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/

    //rasio #18: Net Return to Equity/*{{{*/
		$n++;

    $nre = '?';
		if (("$sd_thn_berjalan" != '?') && ("$total_equity" != '?'))
		{
		  if ($total_equity != 0)
			  $nre = round(($sd_thn_berjalan/$total_equity)*100,2);
		}

		$tpl->AssignDynamic('row', array(
  		  'VNO'   => "&nbsp;$n.",
    		'VCOA'  => "&nbsp;Net Return to Equity",
	      'VDESC' => "&nbsp;(surplus (defisit) tahun berjalan/total equity)*100%",
  	    'SBLN'  => "&nbsp;{$nre} %",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic('row');/*}}}*/


		$this->tpl = $tpl;
	}/*}}}*/

	function sub_cash_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('kr_cash_flow.html');
		$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock(array('row','rew'));
    $bln = intval($this->get_var('m'));
    $thn = intval($this->get_var('y'));
    $tpl->Assign(array(
      'VBLN' => $bln,
      'VTHN' => $thn,
    ));

		$all_objs = $this->get_all_summary($base,$thn);

		$pendapatan_operasional = $this->get_coaid_closingbal($all_objs['penghasilan'],$this->coaids['Pendapatan Operasional']);
		$pendapatan_non_operasional = $this->get_coaid_closingbal($all_objs['penghasilan'],$this->coaids['Pendapatan Non Operasional']);

		$begbal = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Piutang Pelayanan']);
		$endbal = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Piutang Pelayanan']);
		$piutang_pelayanan = $endbal - $begbal;
		if ($piutang_pelayanan < 0)
		{
			$piutang_pelayanan = abs($piutang_pelayanan);
		}
		else
		{
			$piutang_pelayanan = ($piutang_pelayanan * -1);
		}

		$a1_num = $pendapatan_operasional + $pendapatan_non_operasional + $piutang_pelayanan;
		$a1 = $this->format_money($base,$a1_num);

		//---a2
		$total_biaya_operasional = $this->get_coaid_closingbal($all_objs['beban'],$this->coaids['Beban Operasional']);

		$inventori2 = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Persediaan']);
		$inventori1 = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Persediaan']);
		$inventori = $inventori2 - $inventori1;
		
		$perlengkapan2 = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Perlengkapan']);
		$perlengkapan1 = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Perlengkapan']);
		$perlengkapan = $perlengkapan2 - $perlengkapan1;
		//$hutang2 = $this->get_coaid_closingbal($all_objs['kewajiban'],$this->coaids['Hutang Usaha']);
		//$hutang1 = $this->get_coaid_openingbal($all_objs['kewajiban'],$this->coaids['Hutang Usaha']);
		$hutang_arr = $this->_hitung_total_summary($all_objs['kewajiban']);
		$hutang2    = $hutang_arr['closingbal'];
		$hutang1    = $hutang_arr['totopen'];
		$hutang = $hutang2 - $hutang1;
		if ($hutang < 0)
		{
			$hutang = abs($hutang);
		}
		else
		{
			$hutang = $hutang * -1;
		}

		$biaya_non_operasional = $this->get_coaid_closingbal($all_objs['beban'],$this->coaids['Beban Non Operasional']);

		$begdep = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Akumulasi Penyusutan Aktiva Tetap']);
		$enddep = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Akumulasi Penyusutan Aktiva Tetap']);
		$depr = $enddep - $begdep;
		/*
		if ($depr < 0)
		{
			$depr = abs($depr);
		}
		else
		{
			$depr = ($depr * -1);
		}
		*/

		$amortisasi = 0;
		$begamo = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Amortisasi Aktiva Tidak Berwujud']);
		$endamo = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Amortisasi Aktiva Tidak Berwujud']);
		$amortisasi = $endamo - $begamo;
		/*
		if ($amortisasi < 0)
		{
			$amortisasi = abs($amortisasi);
		}
		else
		{
			$amortisasi = ($amortisasi * -1);
		}
		*/

		$a2_num = ($total_biaya_operasional + $inventori + $biaya_non_operasional + $hutang + $depr + $amortisasi + $perlengkapan) * -1;
		$a2 = $this->format_money($base,$a2_num);

		//$aa
		$aa_num = $a1_num + $a2_num;
		$aa = $this->format_money($base,$aa_num);

		//===$b1/*{{{*/
		$begtb = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Gedung dan bangunan']);
		$endtb = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Gedung dan bangunan']);
		$b1_num = $endtb - $begtb;
		if ($b1_num < 0)
		{
			$b1_num = abs($b1_num);
		}
		else
		{
			$b1_num = $b1_num * -1;
		}
		$b1 = $this->format_money($base,$b1_num);/*}}}*/

		//===$b2/*{{{*/
		$begalat = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Peralatan dan Mesin']);
		$endalat = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Peralatan dan Mesin']);
		$b2_num = $endalat - $begalat;
		if ($b2_num < 0)
		{
			$b2_num = abs($b2_num);
		}
		else
		{
			$b2_num = $b2_num * -1;
		}
		$b2 = $this->format_money($base,$b2_num);/*}}}*/

		//===$b3/*{{{*/
		$begalain = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Sarana Fisik Lainnya']);
		$endalain = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Sarana Fisik Lainnya']);
		$b3_num = $endalain - $begalain;
		if ($b3_num < 0)
		{
			$b3_num = abs($b3_num);
		}
		else
		{
			$b3_num = $b3_num * -1;
		}
		$b3 = $this->format_money($base,$b3_num);/*}}}*/
		
		//===$b4/*{{{*/
		$begtnh = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Tanah']);
		$endtnh = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Tanah']);
		$b4_num = $endtnh - $begtnh;
		if ($b4_num < 0)
		{
			$b4_num = abs($b4_num);
		}
		else
		{
			$b4_num = $b4_num * -1;
		}
		$b4 = $this->format_money($base,$b4_num);/*}}}*/

		//===$b5/*{{{*/
		$begalat2 = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Peralatan dan Mesin Medis']);
		$endalat2 = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Peralatan dan Mesin Medis']);
		$b5_num = $endalat2 - $begalat2;
		if ($b5_num < 0)
		{
			$b5_num = abs($b5_num);
		}
		else
		{
			$b5_num = $b5_num * -1;
		}
		$b5 = $this->format_money($base,$b5_num);/*}}}*/

		//===$b6/*{{{*/
		$begkdr = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Kendaraan']);
		$endkdr = $this->get_coaid_closingbal($all_objs['aktiva'],$this->coaids['Kendaraan']);
		$b6_num = $endkdr - $begkdr;
		if ($b6_num < 0)
		{
			$b6_num = abs($b6_num);
		}
		else
		{
			$b6_num = $b6_num * -1;
		}
		$b6 = $this->format_money($base,$b6_num);/*}}}*/


		//===$bb
		$bb_num = $b1_num + $b2_num + $b3_num + $b4_num + $b5_num + $b6_num;
		$bb = $this->format_money($base,$bb_num);

		//print_r($all_objs['equity']);
		$c1_arr = $this->_hitung_total_summary($all_objs['equity']);
		$c1_num = $c1_arr['closingbal'] - $c1_arr['openingbal'];
		$c1 = $this->format_money($base,$c1_num);
		//===$cc
		$cc_num = $c1_num;
		$cc = $this->format_money($base,$cc_num);
		
		//===kenaikan bersih
		$kbersih_num = $aa_num + $bb_num + $cc_num;
		$kbersih = $this->format_money($base,$kbersih_num);

		//===kas awal
		$kas_num = $this->get_coaid_openingbal($all_objs['aktiva'],$this->coaids['Kas dan Setara Kas']);
		$kas = $this->format_money($base,$kas_num);

		$total_num = $kbersih_num + $kas_num;
		$total = $this->format_money($base,$total_num);
		


		$this->_parse_line_cash_flow($tpl,'a1','Penerimaan dari Langganan',$a1,'dari perhitungan');
		$this->_parse_line_cash_flow($tpl,'a2','Pengeluaran untuk pemasok dan karyawan',$a2,'dari perhitungan');
		$this->_parse_line_cash_flow($tpl,'','<b>Arus kas bersih dari aktivitas operasional</b>',$aa,'');
		$this->_parse_line_cash_flow($tpl,'','','','');
		$this->_parse_line_cash_flow($tpl,'<b>B</b>','<b>AKTIVITAS INVESTASI</b>','','');
		$this->_parse_line_cash_flow($tpl,'b1','Kenaikan Nilai Gedung',$b1,'selisih nilai gedung di b/s');
		$this->_parse_line_cash_flow($tpl,'b2','Peralatan dan Mesin',$b2,'selisih alat medis di b/s');
		$this->_parse_line_cash_flow($tpl,'b3','Sarana Fisik Lainnya',$b3,'');
		$this->_parse_line_cash_flow($tpl,'b4','Tanah',$b4,'');
		$this->_parse_line_cash_flow($tpl,'b5','Peralatan dan Mesin Medis',$b5,'');
		$this->_parse_line_cash_flow($tpl,'b6','Kendaraan',$b6,'');
		$this->_parse_line_cash_flow($tpl,'','<b>Arus kas bersih dari aktivitas Investasi</b>',$bb,'');

		$this->_parse_line_cash_flow($tpl,'','','','');
		$this->_parse_line_cash_flow($tpl,'<b>C</b>','<b>AKTIVITAS PENDANAAN</b>','','');
		$this->_parse_line_cash_flow($tpl,'c1','Kenaikan Ekuitas',$c1,'selisih ekuitas di b/s');
		$this->_parse_line_cash_flow($tpl,'','<b>Arus kas bersih dari aktivitas pendanaan</b>',$cc,'');

		$this->_parse_line_cash_flow($tpl,'','','','');
		$this->_parse_line_cash_flow($tpl,'','<b>Kenaikan bersih kas</b>',$kbersih,'');
		$this->_parse_line_cash_flow($tpl,'','Kas dan setara kas awal',$kas,'saldo kas periode sebelumnya');


		$tpl->assign('TOT',$total);

		//perhitungan
		$this->_parse_line_cash_flow($tpl,'<b>a1</b>','Penerimaan dari Langganan','','','rew');
		$this->_parse_line_cash_flow($tpl,'','Pendapatan Operasional',$this->format_money($base,$pendapatan_operasional),'saldo pendapatan operasional i/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Pendapatan Non Operasional',$this->format_money($base,$pendapatan_non_operasional),'saldo pendapatan non operasional i/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Piutang Pelayanan (-)',$this->format_money($base,$piutang_pelayanan),'selisih piutang pelayanan di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','<b>TOTAL</b>',"<b>$a1<b>",'','rew');

		$this->_parse_line_cash_flow($tpl,'','','','','rew');
		
		$this->_parse_line_cash_flow($tpl,'<b>a2</b>','Pengeluaran untuk pemasok dan karyawan','','','rew');
		$this->_parse_line_cash_flow($tpl,'','Total Biaya operasional',$this->format_money($base,$total_biaya_operasional),'saldo biaya operasional di i/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Persediaan (+)',$this->format_money($base,$inventori),'selisih inventori di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Perlengkapan (+)',$this->format_money($base,$perlengkapan),'selisih perlengkapan di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Hutang (-)',$this->format_money($base,$hutang),'selisih hutang di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Biaya non operasional',$this->format_money($base,$biaya_non_operasional),'saldo biaya non operasional di i/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Depresiasi',$this->format_money($base,$depr),'selisih depresiasi di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','Amortisasi',$this->format_money($base,$amortisasi),'selisih Amortisasi di b/s','rew');
		$this->_parse_line_cash_flow($tpl,'','<b>TOTAL</b>',"<b>$a2<b>",'','rew');

		$this->_parse_line_cash_flow($tpl,'','','','','rew');







		$this->tpl = $tpl;
	}/*}}}*/



	function _parse_line_cash_flow(&$tpl,$v1='',$v2='',$v3='',$v4='',$dname='row')/*{{{*/
	{
		$tpl->AssignDynamic($dname, array(
  		  'VNO'   => "&nbsp;{$v1}",
    		'VCOA'  => "&nbsp;{$v2}",
	      'VDESC' => "&nbsp;{$v3}",
  	    'SBLN'  => "&nbsp;{$v4}",
    	  'STHN'  => "&nbsp;",
		  ));
		$tpl->parseConcatDynamic($dname);
	}/*}}}*/


	function _process_bal_sheet($base,$sql1,$abjad,$rowname,$tipe,&$tpl)/*{{{*/
	{
		global $__cek;
		$__cek = 0;
		$sql = "SELECT * FROM gl_coa_type WHERE gctid=$tipe";
		$rs  = $base->dbquery($sql);
		$tpl->assignDynamic($rowname, array(
			'VNO'   => '<strong>'.$abjad.'</strong>',
			'VCOA'  => '<strong>'.$this->format_coa($rs->fields['gctcode']).'</strong>',
			'VDESC' => '<strong>'.strtoupper($rs->fields['gctname']).'</strong>',
			'SBLN'  => '&nbsp;',
			'STHN'  => '&nbsp;',
		));
		$tpl->parseConcatDynamic($rowname);
		$maintitle = strtoupper($rs->fields['gctname']);

		$tpl->assignDynamic($rowname, array(
			'VNO'   => '&nbsp;',
			'VCOA'  => '&nbsp;',
			'VDESC' => '&nbsp;',
			'SBLN'  => '&nbsp;',
			'STHN'  => '&nbsp;',
		));
		$tpl->parseConcatDynamic($rowname);

		$rs->close();
    //tipe 1
    if ($tipe != 3)
    {
      $sql = sprintf($sql1,$tipe);
    }
    else //special, tanpa akun ret earn
    {
      //cari caoid ret_earn
      $sqlc = "SELECT format_coa(coacode) as coacode,coaname,a.coaid 
               FROM system_coa a,gl_coa b
               WHERE a.coaid=b.coaid AND a.keyname='RETAINEDEARNING_ACCT'";
      $rt = $base->dbquery($sqlc);
      $coaid_ret = intval($rt->fields['coaid']);
      $coaid_ret_name = $rt->fields['coaname'];
      $coaid_ret_code = $rt->fields['coacode'];
      
      $sql = sprintf($sql1,"$tipe AND coaid<> $coaid_ret");
    }
		//if ($tipe==3) echo "$sql<br>";
    $rs = $base->dbquery($sql);
    $objs = array();
		$z = 0;
    while (!$rs->EOF)
    {
			$z++;
      $objs[$rs->fields['coaid']] = new _internal_rep_coa($rs->fields['coaid'],$rs->fields['parent_coaid'],$rs->fields['glcoa'],$rs->fields['coaname'],$rs->fields['is_summary']);
      $objs[$rs->fields['coaid']]->adjust_balance($base,$objs,$rs->fields['openingbal'],$rs->fields['closingbal'],$rs->fields['gctid'],$rs->fields['is_debet']);
      $rs->moveNext();
			//if ($z > 10) break;
    }
   
		$is_started = false;
    $cur = $cury = 0;
    $totcur = $totcury = 0;
    $i = 0;
    //asort($objs);
    //reset($objs);
    $sobjs = array();
    foreach ($objs as $k=>$v)
    {
      $sobjs[$v->coacode] = $v;
    }
    $objs =& $sobjs;
    ksort($objs);
    reset($objs);
    foreach ($objs as $k=>$v)
    {
      $s = explode('.',$v->coacode);
      if ($this->is_format_child($v->coacode,$v->is_summary))
      {
        $i++;
        $cur  += $v->balance;
        $cury += $v->closingbal;
        $tpl->assignDynamic($rowname, array(
          'VNO'   => $i,
          'VCOA'  => $v->coacode,
          'VDESC' => $v->coaname,
          'SBLN'  => $this->format_money($base,$v->balance),
          'STHN'  => $this->format_money($base,$v->closingbal),
        ));
        $tpl->parseConcatDynamic($rowname);
      }
      elseif ($this->is_format_sub($v->coacode,$v->is_summary))
      {
				if ($is_started)
				{
	        $tpl->assignDynamic($rowname, array(
  	        'VNO'   => '&nbsp;',
    	      'VCOA'  => "&nbsp;",
      	    'VDESC' => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b><i>SUB TOTAL ".strtoupper($cur_title)."</i></b>",
        	  'SBLN'  => '<b><i>'.$this->format_money($base,$cur).'</i></b>',
          	'STHN'  => '<b><i>'.$this->format_money($base,$cury).'</i></b>',
	        ));
  	      $tpl->parseConcatDynamic($rowname);
				}

        $tpl->assignDynamic($rowname, array(
          'VNO'   => '&nbsp;',
          'VCOA'  => "&nbsp;",
          'VDESC' => "&nbsp;",
          'SBLN'  => '&nbsp;',
          'STHN'  => '&nbsp;',
        ));
        $tpl->parseConcatDynamic($rowname);

        $totcur  += $cur;
        $totcury += $cury;
    		$cur = $cury = 0;

        $tpl->assignDynamic($rowname, array(
          'VNO'   => '&nbsp;',
          'VCOA'  => "<strong>{$v->coacode}</strong>",
          'VDESC' => "<strong>{$v->coaname}</strong>",
          'SBLN'  => '&nbsp;',
          'STHN'  => '&nbsp;',
        ));
        $tpl->parseConcatDynamic($rowname);

				$is_started = true;
				$cur_title  = $v->coaname;
      }
    }
		
		//last sub ...
				if ($is_started)
				{
	        $tpl->assignDynamic($rowname, array(
  	        'VNO'   => '&nbsp;',
    	      'VCOA'  => "&nbsp;",
      	    'VDESC' => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b><i>SUB TOTAL ".strtoupper($cur_title)."</i></b>",
        	  'SBLN'  => '<b><i>'.$this->format_money($base,$cur).'</i></b>',
          	'STHN'  => '<b><i>'.$this->format_money($base,$cury).'</i></b>',
	        ));
  	      $tpl->parseConcatDynamic($rowname);
        	$totcur  += $cur;
	        $totcury += $cury;
				}

		//JEDA
	  $tpl->assignDynamic($rowname, array(
  	  'VNO'   => '&nbsp;',
    	'VCOA'  => "&nbsp;",
      'VDESC' => "&nbsp;",
      'SBLN'  => '&nbsp;',
      'STHN'  => '&nbsp;',
	  ));
  	$tpl->parseConcatDynamic($rowname);

		if ($tipe != 3)
		{
			//TOTAL
		  $tpl->assignDynamic($rowname, array(
  		  'VNO'   => '&nbsp;',
    		'VCOA'  => "&nbsp;",
	      'VDESC' => "&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>TOTAL ".$maintitle."</b>",
  	    'SBLN'  => '<b>'.$this->format_money($base,$totcur).'</b>',
    	  'STHN'  => '<b>'.$this->format_money($base,$totcury).'</b>',
		  ));
  		$tpl->parseConcatDynamic($rowname);
		}
    else
    {
		  $tpl->assignDynamic($rowname, array(
  		  'VNO'   => '&nbsp;',
    		'VCOA'  => $coaid_ret_code,
	      'VDESC' => "&nbsp;<i>".$coaid_ret_name."</i>",
  	    'SBLN'  => '<b>'.$this->format_money($base,$this->_ret_earn).'</b>',
    	  'STHN'  => '<b>'.$this->format_money($base,$this->_ret_earn).'</b>',
		  ));
  		$tpl->parseConcatDynamic($rowname);

      $totcur += $this->_ret_earn;
      $totcury += $this->_ret_earn;
    }

		return array('maintitle'=>$maintitle,'totcur'=>$totcur,'totcury'=>$totcury);
	}/*}}}*/


	function _hitung_summary($base,$sqll,$tipe)/*{{{*/
	{
		$sql = sprintf($sqll,$tipe);
		$rs = $base->dbquery($sql);

    $objs = array();
		$z = 0;
    while (!$rs->EOF)
    {
			$z++;
      $objs[$rs->fields['coaid']] = new _internal_rep_coa($rs->fields['coaid'],$rs->fields['parent_coaid'],$rs->fields['glcoa'],$rs->fields['coaname'],$rs->fields['is_summary']);
			$objs[$rs->fields['coaid']]->openingbal = $rs->fields['openingbal'];
      $objs[$rs->fields['coaid']]->adjust_balance($base,$objs,$rs->fields['openingbal'],$rs->fields['closingbal'],$rs->fields['gctid'],$rs->fields['is_debet']);

      $rs->moveNext();
			//if ($z > 10) break;
    }
//		print_r($first_obj);
		return $objs;
	}/*}}}*/

	function _hitung_total_summary($objs)/*{{{*/
	{
		$is_started = false;
    $cur = $cury = 0;
    $totcur = $totcury = $totopen = 0;
    $i = 0;

    $sobjs = array();
    foreach ($objs as $k=>$v)
    {
      $sobjs[$v->coacode] = $v;
    }
    $objs =& $sobjs;
    ksort($objs);
    reset($objs);
    foreach ($objs as $k=>$v)
    {
      $s = explode('.',$v->coacode);
      if ($this->is_format_child($v->coacode,$v->is_summary))
      {
        $i++;
        $cur  += $v->balance;
        $cury += $v->closingbal;
        $topen += $v->openingbal;
      }
      elseif ($this->is_format_sub($v->coacode,$v->is_summary))
      {
        $totcur  += $cur;
        $totcury += $cury;
        $totopen += $topen;
    		$cur = $cury = $topen = 0;

				$is_started = true;
      }
    }
		
		//last sub ...
				if ($is_started)
				{
        	$totcur  += $cur;
	        $totcury += $cury;
        	$totopen += $topen;
				}

		return array('openingbal'=>$totopen,'currentbal'=>$totcur,'closingbal'=>$totcury);
	}/*}}}*/

	function get_all_summary($base,$thn)/*{{{*/
	{
		$sql1 = "
					SELECT 
						(CASE 
					    WHEN (a.closingbal IS NULL OR ((b.gctid=4 OR b.gctid=5) AND (a.glyear < {$thn}))) 
		  				THEN 0 ELSE a.closingbal END) AS closingbal,
					(CASE WHEN (a.openingbal IS NULL OR (b.gctid=4 OR b.gctid=5)) THEN 0 ELSE a.openingbal END) AS openingbal, 
							a.glyear, 
        		  b.is_debet,b.gctid,b.parent_coaid,b.coaid,b.is_summary,
		          format_coa(b.coacode) as glcoa, b.coaname
					FROM gl_coa b 
					LEFT JOIN gl_actual a 
					ON (a.coaid=b.coaid AND 
							a.glyear IN (SELECT MAX(c.glyear) FROM gl_actual c WHERE c.glyear <={$thn} AND c.coaid=a.coaid)) 
					WHERE b.gctid = %s ORDER BY b.coacode 
							";
		
		$objs_aktiva      = $this->_hitung_summary($base,$sql1,1);
		$objs_kewajiban   = $this->_hitung_summary($base,$sql1,2);
		$objs_equity      = $this->_hitung_summary($base,$sql1,3);
		$objs_penghasilan = $this->_hitung_summary($base,$sql1,4);
		$objs_beban       = $this->_hitung_summary($base,$sql1,5);

		$ret = array(
			'aktiva'      => $objs_aktiva,
			'kewajiban'   => $objs_kewajiban,
			'equity'      => $objs_equity,
			'penghasilan' => $objs_penghasilan,
			'beban'       => $objs_beban,
		);
		return $ret;
	}/*}}}*/

	function get_coaid_closingbal($objs,$coaid)/*{{{*/
	{
		$obj = $objs[$coaid];
		$ret = '?';
		if (is_object($obj))
		{
			$ret = $obj->closingbal;
		}
		return $ret;
	}/*}}}*/

	function get_coaid_openingbal($objs,$coaid)/*{{{*/
	{
		$obj = $objs[$coaid];
		$ret = '?';
		if (is_object($obj))
		{
			$ret = $obj->openingbal;
		}
		return $ret;
	}/*}}}*/

  function is_format_child($coacode,$is_summary=false)
  {
    if ($is_summary === false) return true;
    $s = explode('.',$coacode);
    if (($s[3] == '00') && ($s[2] != '00')) return true;
    else return false;
  }
  
  function is_format_sub($coacode,$is_summary=true)
  {
    if ($is_summary === true) return true;
    $s = explode('.',$coacode);
    if (($s[3] == '00') && ($s[2] == '00') ) return true;
    else return false;
  }


  
}

$__cek = 0;
/**
  * Helper class internal
*/
class _internal_rep_coa/*{{{*/
{
  var $coaid;
  var $parent_id; //actually it is parent ID
  var $balance = 0;
  var $closingbal = 0;
  var $openingbal = 0;
  var $coaname;
  var $coacode;
  var $is_summary;

  function _internal_rep_coa($coaid,$parent_id,$coacode,$coaname,$is_summary=false)/*{{{*/
  {
    global $__cek;
    $__cek++;
    if ($__cek > 2500) //posible unstopped loop ?
    {
      htmldie('error: Kemungkinan loop parent COA terus-menerus.');
    }
    $this->coaid = $coaid;
    $this->parent_id = $parent_id;
    $this->coacode = $coacode;
    $this->coaname = $coaname;
    $this->is_summary = $is_summary;
//		echo "coaid,parent_id,coacode,coaname: $coaid,$parent_id,$coacode,$coaname <br>\r\n";
  }/*}}}*/

  function adjust_balance($base,&$objs,$amount, $closing_amount,$gctid,$is_debet)
  {
    if ((($gctid==4) && ($is_debet=='f')) || (($gctid==5)&&($is_debet=='t')) || (($gctid==1)&&($is_debet=='t')) || (($gctid==3)&&($is_debet=='f'))  || (($gctid==2)&&($is_debet=='f')))
    {
      $this->balance += $amount;
      $this->closingbal += $closing_amount;
    }
    else
    {
      $this->balance -= $amount;
      $this->closingbal -= $closing_amount;
    }

    if ((is_object($objs[$this->parent_id])) && ($this->parent_id != ''))
    {
      $objs[$this->parent_id]->adjust_balance($base,$objs,$amount,$closing_amount,$gctid,$is_debet);
    }
    elseif (@intval($this->parent_id) > 0)
    {
      $sql = "SELECT 
                parent_coaid,format_coa(coacode) as glcoa,
                coacode,coaname,is_summary 
              FROM gl_coa WHERE coaid={$this->parent_id}";
      $rsz = $base->dbquery($sql);
      $objs[$this->parent_id] = new _internal_rep_coa($this->parent_id,$rsz->fields['parent_coaid'],$rsz->fields['glcoa'],$rsz->fields['coaname'],$rs->fields['is_summary']);
      $objs[$this->parent_id]->adjust_balance($base,$objs,$amount,$closing_amount,$gctid,$is_debet);
    }

  }
}/*}}}*/
?>
