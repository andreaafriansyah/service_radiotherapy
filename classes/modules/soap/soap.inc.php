<?php
/**
 * antio antio_7@yahoo.com
 * lastupdated  2005-03-04
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class soap extends Modules
{
	var $tpl = "";
	var $modname = "Soap";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function soap(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Soap: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Soap: no submenu '$submenu' function");
    return $this;
	}
	
	function sub_controller($base)
	{
		$submenu = $this->get_var('cmd');
	    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
		else return $this->sub_template_soap_list($base);
	}
	
		
	function sub_soap_submenu($base)
    {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

	 	$tpl->defineDynamicBlock('lst');
    	$menus = array(
			$base->getLang('Daftar Template SOAP') => '?mod=doctor_soap_template&cmd=template_soap_list&' . SID,
			$base->getLang('Tambah Template SOAP') => '?mod=doctor_soap_template&cmd=template_soap_add&' . SID,
				);

		
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }

  # myTask_template_soap, fungsi ini untuk parsing data SOAP format baru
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
	
	function sub_template_soap_add($base)
	{
		$tpl = $base->_get_tpl('template_soap_add.html');
		$id = $this->get_var('id',-1);
		
		$sql = "select * from formula_soap where fsobid={$id}";
		$rs = $base->dbquery($sql);
		
		$addsql = $id==-1 && $this->_is_doctor($base, $_SESSION['userdata']->pid) ? " and A.pid={$_SESSION['userdata']->pid}" : "";
		$sql_dok = "SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' {$addsql} ORDER BY lower(A.name_real)";
		$rs_dok = $base->dbquery($sql_dok);
		$get2=$rs_dok->getMenu2('doc_id',$rs->fields['doc_id'],false,false,0,'class="textbox" id="doc_id"');
		
		$diagnosa = "";
		if(!$rs->EOF)
		{
			$diagnosa = unserialize($rs->fields['isi']);
		}
		else
		{
			$diagnosa['s'] = '';
			$diagnosa['o'] = '';
			$diagnosa['a'] = '';
			$diagnosa['p'] = '';
		}
		
		$is_fisio = 'f';

		if($this->get_var('mod')=='doctor_soap_template_fisio')
		{
			$is_fisio = 't';
		}

		/* myTask_template_soap */
		$v_cchpi = '';
		// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
		$v_cchpi_ss = '';
		// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
		$v_pmh = '';
		$v_psh = '';
		$v_sub_other = '';

		$v_pexam = '';
		$v_sexam = '';
		$v_obser = '';
		$v_obj_other = '';

		$v_problem = '';
		$v_pnote = '';
		$v_ass_other = '';

		$v_advice = '';
		$v_pla_other = '';

		if ( $rs->fields['subjective'] ) {
			$v_cchpi 			= $this->getContents($rs->fields['subjective'],'[cchpi]','[/cchpi]');
			$v_pmh 				= $this->getContents($rs->fields['subjective'],'[pmh]','[/pmh]');
			$v_psh 				= $this->getContents($rs->fields['subjective'],'[psh]','[/psh]');
			$v_sub_other 	= $this->getContents($rs->fields['subjective'],'[sub_other]','[/sub_other]');
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
			$v_cchpi_ss 	= $this->getContents($rs->fields['subjective'],'[cchpi_ss]','[/cchpi_ss]');
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
		}

		if ( $rs->fields['objective'] ) {
			$v_pexam 			= $this->getContents($rs->fields['objective'],'[pexam]','[/pexam]');
			$v_sexam 			= $this->getContents($rs->fields['objective'],'[sexam]','[/sexam]');
			$v_obser 			= $this->getContents($rs->fields['objective'],'[obser]','[/obser]');
			$v_obj_other 	= $this->getContents($rs->fields['objective'],'[obj_other]','[/obj_other]');
			$v_o_lainnya 	= $this->getContents($rs->fields['objective'],'[o_lainnya]','[/o_lainnya]');
		}

		if ( $rs->fields['assesment'] ) {
			$v_problem 						= $this->getContents($rs->fields['assesment'],'[problem]','[/problem]');
			$v_diagnosis_freetext = $this->getContents($rs->fields['assesment'],'[diagnosis_freetext]','[/diagnosis_freetext]');
			$v_pnote 							= $this->getContents($rs->fields['assesment'],'[pnote]','[/pnote]');
			$v_ass_other 					= $this->getContents($rs->fields['assesment'],'[ass_other]','[/ass_other]');
			$v_a_lainnya 					= $this->getContents($rs->fields['assesment'],'[a_lainnya]','[/a_lainnya]');
		}

		if ( $rs->fields['planning'] ) {
			$v_advice 		= $this->getContents($rs->fields['planning'],'[advice]','[/advice]');
			$v_pla_other 	= $this->getContents($rs->fields['planning'],'[pla_other]','[/pla_other]');
		}

		$tpl->assign(array(

			'v_cchpi' 							=> $v_cchpi, /* myTask_template_soap */
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
			'v_cchpi_ss' 						=> $v_cchpi_ss,
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
			'v_pmh' 								=> $v_pmh,
			'v_psh' 								=> $v_psh,
			'v_sub_other' 					=> $v_sub_other,
			'v_pexam' 							=> $v_pexam,
			'v_sexam' 							=> $v_sexam,
			'v_obser' 							=> $v_obser,
			'v_obj_other' 					=> $v_obj_other,
			'v_o_lainnya' 					=> $v_o_lainnya,
			'v_problem' 						=> $v_problem,
			'v_pnote' 							=> $v_pnote,
			'v_ass_other' 					=> $v_ass_other,
			'v_diagnosis_freetext' 	=> $v_diagnosis_freetext,
			'v_a_lainnya' 					=> $v_a_lainnya,
			'v_advice' 							=> $v_advice,
			'v_pla_other' 					=> $v_pla_other,

			'id' => $id,
			'SID'	=> MYSID,
			'VIS_FISIO'=> $is_fisio,
			'VTITLE'	=> $rs->fields['title'],
			'VDESC'		=> $rs->fields['description'],
			'diagnosa_s'=> $diagnosa['s'],
			'diagnosa_o'=> $diagnosa['o'],
			'diagnosa_a'=> $diagnosa['a'],
			'diagnosa_p'=> $diagnosa['p'],
			'VDOKTER' => $get2,
			'Template_Soap'=>$id==-1?$base->getLang('Tambah Template Soap'):$base->getLang('Rubah Template Soap'),
			'Header'=>$base->getLang('Title'),
			'Template'=>$base->getLang('Template'),
			'Deskripsi'=>$base->getLang('Deskripsi'),
			'Simpan'=>$base->getLang('Simpan'),
			'Batal'=>$base->getLang('Batal'),
			'Dokter'=>$base->getLang('Dokter'),
		));
		
		$this->tpl = $tpl;
	}
	
	
	function sub_soap_add_act($base)
	{
		//$base->db->debug=true;
        $id = $this->get_var('id');
	$doc_id = $this->get_var('doc_id');//add icep
		$is_fisio = $this->get_var('is_fisio');
		$data['title'] = $this->get_var('title');
		$data['description'] = $this->get_var('description');		
		$isi = array(
					's'=>$this->get_var('diagnosa_s'),
					'o'=>$this->get_var('diagnosa_o'),
					'a'=>$this->get_var('diagnosa_a'),
					'p'=>$this->get_var('diagnosa_p'),
					);

		/* myTask_template_soap */
		$cchpi 			= $this->get_var('cchpi','');
		$pmh 				= $this->get_var('pmh','');
		$psh 				= $this->get_var('psh','');
		$sub_other 	= $this->get_var('sub_other','');
		$subjective = '';
		if ( $cchpi ) {
			$subjective .= '[cchpi]'.str_replace(array('"',"'"), array('``','`'), $cchpi).'[/cchpi]';
		}
		// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
		$cchpi_ss = $this->get_var('cchpi_ss','');
		if ( $cchpi_ss ) {
			$subjective .= '[cchpi_ss]'.str_replace(array('"',"'"), array('``','`'), $cchpi_ss).'[/cchpi_ss]';
		}
		// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
		if ( $pmh ) {
			$subjective .= '[pmh]'.str_replace(array('"',"'"), array('``','`'), $pmh).'[/pmh]';
		}
		if ( $psh ) {
			$subjective .= '[psh]'.str_replace(array('"',"'"), array('``','`'), $psh).'[/psh]';
		}
		if ( $sub_other ) {
			$subjective .= '[sub_other]'.str_replace(array('"',"'"), array('``','`'), $sub_other).'[/sub_other]';
		}

		$pexam 			= $this->get_var('pexam','');
		$sexam 			= $this->get_var('sexam','');
		$obser 			= $this->get_var('obser','');
		$obj_other 	= $this->get_var('obj_other','');
		$o_lainnya 	= $this->get_var('o_lainnya','');
		$objective = '';
		if ( $pexam ) {
			$objective .= '[pexam]'.str_replace(array('"',"'"), array('``','`'), $pexam).'[/pexam]';
		}
		if ( $sexam ) {
			$objective .= '[sexam]'.str_replace(array('"',"'"), array('``','`'), $sexam).'[/sexam]';
		}
		if ( $obser ) {
			$objective .= '[obser]'.str_replace(array('"',"'"), array('``','`'), $obser).'[/obser]';
		}
		if ( $obj_other ) {
			$objective .= '[obj_other]'.str_replace(array('"',"'"), array('``','`'), $obj_other).'[/obj_other]';
		}
		if ( $o_lainnya ) {
			$objective .= '[o_lainnya]'.str_replace(array('"',"'"), array('``','`'), $o_lainnya).'[/o_lainnya]';
		}

		$problem 							= $this->get_var('problem','');
		$pnote 								= $this->get_var('pnote','');
		$ass_other 						= $this->get_var('ass_other','');
		$diagnosis_freetext 	= $this->get_var('diagnosis_freetext','');
		$a_lainnya 						= $this->get_var('a_lainnya','');
		$assesment = '';
		if ( $problem ) {
			$assesment .= '[problem]'.str_replace(array('"',"'"), array('``','`'), $problem).'[/problem]';
		}
		if ( $pnote ) {
			$assesment .= '[pnote]'.str_replace(array('"',"'"), array('``','`'), $pnote).'[/pnote]';
		}
		if ( $ass_other ) {
			$assesment .= '[ass_other]'.str_replace(array('"',"'"), array('``','`'), $ass_other).'[/ass_other]';
		}
		if ( $diagnosis_freetext ) {
			$assesment .= '[diagnosis_freetext]'.str_replace(array('"',"'"), array('``','`'), $diagnosis_freetext).'[/diagnosis_freetext]';
		}
		if ( $a_lainnya ) {
			$assesment .= '[a_lainnya]'.str_replace(array('"',"'"), array('``','`'), $a_lainnya).'[/a_lainnya]';
		}

		$advice 		= $this->get_var('advice','');
		$pla_other 	= $this->get_var('pla_other','');
		$planning = '';
		if ( $advice ) {
			$planning .= '[advice]'.str_replace(array('"',"'"), array('``','`'), $advice).'[/advice]';
		}
		if ( $pla_other ) {
			$planning .= '[pla_other]'.str_replace(array('"',"'"), array('``','`'), $pla_other).'[/pla_other]';
		}

		/* myTask_template_soap */
		$data['subjective'] = $subjective;
		$data['objective'] 	= $objective;
		$data['assesment'] 	= $assesment;
		$data['planning'] 	= $planning;

		$data['isi'] = serialize($isi);		
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['doc_id'] = $doc_id; //icep
		$data['is_fisio'] = $is_fisio;
		$data['item'] = 'O';
				
		$sql = "select * from formula_soap where fsobid={$id}";		
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
			$sqli = $base->db->getInsertSql($rs,$data);
		else 
			$sqli = $base->db->getUpdateSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		if ($is_fisio=='t') {
			die('<script language="javascript">
				window.location.replace(\'?mod=doctor_soap_template_fisio&from=fisio&'.MYSID.'\');
			</script>');	
		}else{
			die('<script language="javascript">
				window.location.replace(\'?mod=doctor_soap_template&'.MYSID.'\');
			</script>');
		}
	}
	
	function sub_template_soap_list($base)
	{
		//if($_SESSION['userdata']->pid =='1')$base->db->debug=true;
        //$base->db->debug=true;
        $doc_id =$_SESSION['userdata']->pid;
		$tpl = $base->_get_tpl('template_soap_list.html');
		$tpl->defineDynamicBlock('row');
		$from = $this->get_var('from');
		
		$judul = $this->get_var('judul');
		$deskripsi = $this->get_var('deskripsi');
		
		$tpl->assign(array(
				'VJUDUL'	=> $judul,
				'VDESKRIPSI'	=> $deskripsi,
		));
		
		if($judul!='')
			$sqlcari = " AND LOWER(title) like lower('%".strtolower($judul)."%') ";
		if($deskripsi!='')
			$sqlcari .= " AND LOWER(description) like lower('%".strtolower($deskripsi)."%') ";
		
		if($_SESSION['userdata']->is_admin=='t')
		{
			$add_sql =' true ';
		}
		else
		{
			$add_sql=" doc_id = '$doc_id'";
		}




		if($from=='fisio')
		{
			$add_sql .= " AND is_fisio = 't'";
		}

		$sql = "select * from formula_soap WHERE  $add_sql $sqlcari order by title";
		
		//echo $sql;
		//break;
	 
	 	$base->kcfg['maxnum'] = 10;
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
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>Data tidak ada</em></td></tr>');
		}
		while(!$rs->EOF)
		{
			$isi="";
			if($rs->fields['isi'])
			{
				$isi = unserialize($rs->fields['isi']);				
			}

			# myTask_template_soap
			$v_cchpi = '';
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
			$v_cchpi_ss = array();
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
			$v_pmh = '';
			$v_psh = '';
			$v_sub_other = '';

			$v_pexam = '';
			$v_sexam = '';
			$v_obser = '';
			$v_obj_other = '';

			$v_problem = '';
			$v_pnote = '';
			$v_ass_other = '';

			$v_advice = '';
			$v_pla_other = '';

			if ( $rs->fields['subjective'] ) {
				$v_cchpi 			= $this->getContents($rs->fields['subjective'],'[cchpi]','[/cchpi]');
				$v_pmh 				= $this->getContents($rs->fields['subjective'],'[pmh]','[/pmh]');
				$v_psh 				= $this->getContents($rs->fields['subjective'],'[psh]','[/psh]');
				$v_sub_other 	= $this->getContents($rs->fields['subjective'],'[sub_other]','[/sub_other]');
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
				$v_cchpi_ss 	= $this->getContents($rs->fields['subjective'],'[cchpi_ss]','[/cchpi_ss]');
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
			}

			if ( $rs->fields['objective'] ) {
				$v_pexam 			= $this->getContents($rs->fields['objective'],'[pexam]','[/pexam]');
				$v_sexam 			= $this->getContents($rs->fields['objective'],'[sexam]','[/sexam]');
				$v_obser 			= $this->getContents($rs->fields['objective'],'[obser]','[/obser]');
				$v_obj_other 	= $this->getContents($rs->fields['objective'],'[obj_other]','[/obj_other]');
				$v_o_lainnya 	= $this->getContents($rs->fields['objective'],'[o_lainnya]','[/o_lainnya]');
			}

			if ( $rs->fields['assesment'] ) {
				$v_problem 						= $this->getContents($rs->fields['assesment'],'[problem]','[/problem]');
				$v_diagnosis_freetext = $this->getContents($rs->fields['assesment'],'[diagnosis_freetext]','[/diagnosis_freetext]');
				$v_pnote 							= $this->getContents($rs->fields['assesment'],'[pnote]','[/pnote]');
				$v_ass_other 					= $this->getContents($rs->fields['assesment'],'[ass_other]','[/ass_other]');
				$v_a_lainnya 					= $this->getContents($rs->fields['assesment'],'[a_lainnya]','[/a_lainnya]');
			}

			if ( $rs->fields['planning'] ) {
				$v_advice 		= $this->getContents($rs->fields['planning'],'[advice]','[/advice]');
				$v_pla_other 	= $this->getContents($rs->fields['planning'],'[pla_other]','[/pla_other]');
			}
			
			$tpl->assignDynamic('row',array(

				'v_cchpi' 							=> $v_cchpi, /* myTask_template_soap */
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
				'v_cchpi_ss' 						=> $v_cchpi_ss,
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
				'v_pmh' 								=> $v_pmh,
				'v_psh' 								=> $v_psh,
				'v_sub_other' 					=> $v_sub_other,
				'v_pexam' 							=> $v_pexam,
				'v_sexam' 							=> $v_sexam,
				'v_obser' 							=> $v_obser,
				'v_obj_other' 					=> $v_obj_other,
				'v_o_lainnya' 					=> $v_o_lainnya,
				'v_problem' 						=> $v_problem,
				'v_diagnosis_freetext' 	=> $v_diagnosis_freetext,
				'v_a_lainnya' 					=> $v_a_lainnya,
				'v_pnote' 							=> $v_pnote,
				'v_ass_other' 					=> $v_ass_other,
				'v_advice' 							=> $v_advice,
				'v_pla_other' 					=> $v_pla_other,

				'FSOBID'	=> $rs->fields['fsobid'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VDESC'		=> $rs->fields['description'],
				//'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'vs'		=> nl2br($isi['s']),
				'vo'		=> nl2br($isi['o']),
				'va'		=> nl2br($isi['a']),
				'vp'		=> nl2br($isi['p']),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}


		if($from=='fisio')
		{
			$jul = "Template Soap Fisioterapi";
		}
		else
		{
			$jul = "Template Soap";
		}

		$tpl->assign(array(
			'Header'=>$base->getlang('Title'),
			'Template Soap'=>$jul,
			'from'=>$from,
			'Judul Resep'=>$base->getlang('Judul Resep'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Cari'=>$base->getlang('Cari'),
			'Template'=>$base->getlang('Template'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Tambah'=>$base->getlang('Tambah'),
			'Ubah'=>$base->getlang('Ubah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus Template'=> 'Delete Template',
			'vmoda'=> ($from=='fisio') ? 'doctor_soap_template_fisio' : 'doctor_soap_template',
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	function sub_template_ubah($base)
	{
		$tpl = $base->_get_tpl('template_soap_add.html');
		$fsobid = $this->get_var('fsobid');
		$doc_id=$this->get_var('doc_id');
		
		if($_SESSION['userdata']->is_admin=='t')
		{
			$tpl->assign('none','');
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t'  ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
			
			$tpl->assign(array(
				'VDOKTER'=>$get2,
				'temp'=>''
					));
		}
		else
		{
			$doc_id=$_SESSION['userdata']->pid;
			$tpl->assign(array(
				'none'	=>'none',
				'temp'  =>'<input type="hidden" name="doc_id" value="'.$doc_id.'" />',
			));
		
		}
		
		$sql = "select * from formula_soap where fsobid={$fsobid}";
		$rs  = $base->dbQuery($sql);
		$tpl->assign(array(
			'VTITLE'	=> $rs->fields['title'],
			'VDESC'		=> $rs->fields['description'],
			'VISI'		=> $rs->fields['isi'],
			'CMD'		=> 'cmd=template_ubah_act&fsobid='.$fsobid,
			'Template'=>$base->getLang('Template'),
			'Deskripsi'=>$base->getLang('Deskripsi'),
			'Simpan'=>$base->getLang('Simpan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Batal'=>$base->getLang('Batal'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	function sub_template_ubah_act($base)
	{
		$fsobid = $this->get_var('fsobid');
		
		$this->P['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "select * from formula_soap where fsobid=".$fsobid;
		
		$rs  = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs,$this->P);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		
		if(!$ok)
			$bas->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;
	}
	
	
	function sub_template_hapus($base)
	{	
		$fsobid = $this->Q['fsobid'];
		$tipe = $this->get_var('tipe');
		
		$sql = "delete from formula_soap where fsobid=".$fsobid;
		$hapus = $base->dbQuery($sql);
		if(!$hapus)
			die('Delete Failed...!');
		else
		{
            die('<script language="javascript">
				window.location.replace(\'?mod=doctor_soap_template&'.MYSID.'\');
			</script>');
		}
	}


 	function sub_soap_object_select($base)
	{
		$from = $this->get_var('from'); # myTask_template_soap

		# myTask_template_soap
		if ( $from == 'newsoap' ) {
			$tpl = $base->_get_tpl('soap_object_select_newsoap.html');
		} else {
			$tpl = $base->_get_tpl('soap_object_select.html');
		}
		$tpl->defineDynamicBlock('row');
		$locid=$this->get_var('locid');
		$reply=$this->get_var('reply');
		$roid = $this->get_var('roid',0);
		//$base->db->debug = true;
	
		if($roid==0)
			$roid2=$locid;
		else
			$roid2=$roid;
			
		$sql_rad = $sql_lab = '';	
		$doc_id=$this->get_var('doc_id',0);
		$judul = $this->get_var('judul');
		$deskripsi = $this->get_var('deskripsi');
		
		$tpl->assign(array(
				'VJUDUL'	=> $judul,
				'VDESKRIPSI'	=> $deskripsi,
		));
		
		if($judul!='')
			$sqlcari = " AND LOWER(title) like lower('%".strtolower($judul)."%') ";
		if($deskripsi!='')
			$sqlcari .= " AND LOWER(description) like lower('%".strtolower($deskripsi)."%') ";
			
		if($_SESSION['userdata']->pid==1)
			$sql_add = "";
		else
			$sql_add =  " AND doc_id=$doc_id ";
		
		$sql = "select * from formula_soap WHERE item = 'O' {$sqlcari} ".$sql_add." order by title";
		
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
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>'.$base->getLang('Data tidak ada').'</em></td></tr>');
		}
		while(!$rs->EOF)
		{
			$isi="";
			if($rs->fields['isi'])
			{
				$isi = unserialize($rs->fields['isi']);				
			}

			# myTask_template_soap
			$v_cchpi = '';
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
			$v_cchpi_ss = array();
			// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
			$v_pmh = '';
			$v_psh = '';
			$v_sub_other = '';

			$v_pexam = '';
			$v_sexam = '';
			$v_obser = '';
			$v_obj_other = '';

			$v_problem = '';
			$v_pnote = '';
			$v_ass_other = '';

			$v_advice = '';
			$v_pla_other = '';

			if ( $rs->fields['subjective'] ) {
				$v_cchpi 			= $this->getContents($rs->fields['subjective'],'[cchpi]','[/cchpi]');
				$v_pmh 				= $this->getContents($rs->fields['subjective'],'[pmh]','[/pmh]');
				$v_psh 				= $this->getContents($rs->fields['subjective'],'[psh]','[/psh]');
				$v_sub_other 	= $this->getContents($rs->fields['subjective'],'[sub_other]','[/sub_other]');
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
				$v_cchpi_ss 	= $this->getContents($rs->fields['subjective'],'[cchpi_ss]','[/cchpi_ss]');
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
			}

			if ( $rs->fields['objective'] ) {
				$v_pexam 			= $this->getContents($rs->fields['objective'],'[pexam]','[/pexam]');
				$v_sexam 			= $this->getContents($rs->fields['objective'],'[sexam]','[/sexam]');
				$v_obser 			= $this->getContents($rs->fields['objective'],'[obser]','[/obser]');
				$v_obj_other 	= $this->getContents($rs->fields['objective'],'[obj_other]','[/obj_other]');
				$v_o_lainnya 	= $this->getContents($rs->fields['objective'],'[o_lainnya]','[/o_lainnya]');
			}

			if ( $rs->fields['assesment'] ) {
				$v_problem 						= $this->getContents($rs->fields['assesment'],'[problem]','[/problem]');
				$v_diagnosis_freetext = $this->getContents($rs->fields['assesment'],'[diagnosis_freetext]','[/diagnosis_freetext]');
				$v_pnote 							= $this->getContents($rs->fields['assesment'],'[pnote]','[/pnote]');
				$v_ass_other 					= $this->getContents($rs->fields['assesment'],'[ass_other]','[/ass_other]');
				$v_a_lainnya 					= $this->getContents($rs->fields['assesment'],'[a_lainnya]','[/a_lainnya]');
			}

			if ( $rs->fields['planning'] ) {
				$v_advice 		= $this->getContents($rs->fields['planning'],'[advice]','[/advice]');
				$v_pla_other 	= $this->getContents($rs->fields['planning'],'[pla_other]','[/pla_other]');
			}

      if ( $rs->fields['instruksi'] ) {
        $v_target     = $this->getContents($rs->fields['instruksi'],'[target]','[/target]');
      }


			$tpl->assignDynamic('row',array(

				'v_cchpi' 		=> $v_cchpi, /* myTask_template_soap */
				'v_pmh' 			=> $v_pmh,
				'v_psh' 			=> $v_psh,
				'v_sub_other' => $v_sub_other,
				'v_pexam' 		=> $v_pexam,
				'v_sexam' 		=> $v_sexam,
				'v_obser' 		=> $v_obser,
				'v_obj_other' => $v_obj_other,
				'v_o_lainnya' => $v_o_lainnya,
				'v_problem' 	=> $v_problem,
				'v_diagnosis_freetext' 	=> $v_diagnosis_freetext,
				'v_a_lainnya' 	=> $v_a_lainnya,
				'v_pnote' 		=> $v_pnote,
				'v_ass_other' => $v_ass_other,
				'v_advice' 		=> $v_advice,
				'v_pla_other' => $v_pla_other,
        'v_target'    => $v_target,
				'v_cchpi_js' 		=> base64_encode($v_cchpi[0]), /* myTask_template_soap */
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
				'v_cchpi_ss' 		=> $v_cchpi_ss,
				'v_cchpi_ss_js' => base64_encode($v_cchpi_ss[0]),
				// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
				'v_pmh_js' 			=> base64_encode($v_pmh[0]),
				'v_psh_js' 			=> base64_encode($v_psh[0]),
				'v_sub_other_js' => base64_encode($v_sub_other[0]),
				'v_pexam_js' 		=> base64_encode($v_pexam[0]),
				'v_sexam_js' 		=> base64_encode($v_sexam[0]),
				'v_obser_js' 		=> base64_encode($v_obser[0]),
				'v_obj_other_js' => base64_encode($v_obj_other[0]),
				'v_o_lainnya_js' => base64_encode($v_o_lainnya[0]),
				'v_problem_js' 	=> base64_encode($v_problem[0]),
				'v_diagnosis_freetext_js' 	=> base64_encode($v_diagnosis_freetext[0]),
				'v_a_lainnya_js' 	=> base64_encode($v_a_lainnya[0]),
				'v_pnote_js' 		=> base64_encode($v_pnote[0]),
				'v_ass_other_js' => base64_encode($v_ass_other[0]),
				'v_advice_js' 		=> base64_encode($v_advice[0]),
				'v_pla_other_js' => base64_encode($v_pla_other[0]),
        'v_target_js' => base64_encode($v_target[0]),
				'VFSOBID'		=> $rs->fields['fsobid'],
				'VROID'		=> ($reply!='t')?$roid2:0,
				'VTITLE'	=> $rs->fields['title'],
				'VDESC'		=> $rs->fields['description'],
				'vs'		=> nl2br($isi['s']),
				'vo'		=> nl2br($isi['o']),
				'va'		=> nl2br($isi['a']),
				'vp'		=> nl2br($isi['p']),
				'VISI'		=> nl2br(str_replace(" ","&nbsp;",$rs->fields['isi'])),
				'VISI_PILIH'	=> $rs->fields['isi'],
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
			'INFO'	=> $base->getLang('List Formula Obat'),
			'Isi'	=>$base->getLang('Isi'),
			'Deskripsi'	=>$base->getLang('Deskripsi'),
			'Fungsi'	=>$base->getLang('Fungsi'),
			'Pilih'		=>$base->getLang('Pilih'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Soap Template'=>$base->getLang('SOAP Template'),
			'doc_id'	=>$doc_id,
			'roid'		=>$roid,
			'Cari'		=>$base->getLang('Cari'),
		));		
		$this->tpl = $tpl;
	}
	
	function sub_get_template_soap($base)
	{
		$id = $this->get_var('id');
		$isi = $base->dbGetOne('SELECT isi from formula_soap where fsobid='.$id);
		$dt = unserialize($isi);
		$data['s'] = $dt['s'];
		$data['o'] = $dt['o'];
		$data['a'] = $dt['a'];
		$data['p'] = $dt['p'];
		
		die(json_encode($data));
	}
	
}
?>
