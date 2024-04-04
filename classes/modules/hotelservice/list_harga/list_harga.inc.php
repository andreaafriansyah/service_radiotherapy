<?php
/**
 * @author adit <a_d_i_t@yahoo.com>
 * todo : list harga pelayanan
 * 
*/

class list_harga extends hotelservice
{
	var $tpl = "";

	function sub_list_harga($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('list_harga.html');

		$arr_layan = array(''.$base->getLang('Laboratorium').'',''.$base->getLang('Poliklinik').'');
		$did=$this->get_var('did');

		$onchange = "onchange=\"window.location.replace('?mod=list_harga&did='+did.options[did.selectedIndex].value+'&".MYSID."'); \"";

		$sql = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal,-1 as did) UNION (SELECT '".$base->getLang('Operasi')."' as name_formal,-2 as did) UNION (SELECT '".$base->getLang('Rawat Inap')."' as name_formal,-3 as did) UNION SELECT name_formal,did FROM department where did NOT IN(17,5,19) ORDER BY name_formal DESC"; // except adm(17),inap(5),anasthesi(19)
		$rs = $base->dbquery($sql);
		$pelayanan = $rs->getmenu2('did',$did,false,false,0,"class=\"textbox\" $onchange");
		
		
		$hight = '490';
		$width = '370';
		if ($did =='16') // radiologi
		{
			$sql = "select jenis_periksa as nama,stdprice as harga,a.rsid as id,(select tarif_khusus from radiologi_tarif where rsid=a.rsid and hcid='1')as khusus from radiologi_setup a order by jenis_periksa";
			$from = 'radio';
			}elseif($did =='15') // lab
		{
			$sql = "select a.lpgrname as subname,b.lpname as nama ,c.test_price as harga,c.ltpid as id,(select tarif from lab_tarif where hcid='1' and ltpid=c.ltpid)as khusus  from lab_paramgroup a,lab_param b,lab_test_param c where a.lpgid=c.lpgid and b.lpid=c.lpid order by c.lpgid,c.lpid";
			$from = 'lab';
			}elseif($did =='-3') // Rawat inap
		{
			$tpl = $base->_get_tpl('list_harga_inap.html');
			$sql = "select hcid as id,class_name as nama,stdprice as harga,service_price as khusus from hotel_class order by hcid";
			$from = 'ri';
		}elseif($did =='-2') // operasi
		{
			$sql = "SELECT b.kategori as subsubname,c.nama as subname,a.tdkname as nama,(select tarif_dokter from or_tarif_standard where hcid='1' and otdkid=a.otdkid)as khusus,a.otdkid as id   FROM or_tindakan a,or_kategori b,or_jenis c WHERE a.orkid=b.orkid AND a.orjid=c.orjid ORDER BY a.otdkid";
			$from = 'or';
			$hight = '800';
			$width = '370';
		}elseif($did =='-1' || $did =='') //blank
		{
			$sql ="select did,name_formal from department where did='-1'";
		}elseif($did != ''){			// poly
			$sql = "select b.subname as subname,a.tdkname as nama ,a.tdkprice as harga,a.ptiid as id,(select tarif_tdk from poly_tdk_tarif where hcid='1' and ptiid=a.ptiid)as khusus from poly_tdk_list a,poly_tdk_sub b where b.did='$did' and b.ptsid=a.ptsid order by b.subname,a.tdkname";
			$from = 'poly';
		}
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}

		$tpl->defineDynamicBlock('list_harga');

		$kosong="<tr align=\"center\"> <td bgcolor=\"#F8F8F8\" colspan=\"3\"><em><font color=\"maroon\">".$base->getLang('Tidak ada List Harga')."</font></em></td></tr>";
		if($rs->EOF)
		{
			$tpl->assign(array(
											'list_harga'=>'',
											'KOSONG'=>$kosong
											));
		}else{
			$tpl->assign('KOSONG','');
		}

		while(!$rs->EOF)
		{		
				if($rs->fields['subsubname'] && $rs->fields['subsubname'] != $subsub){
					$tpl->assignDynamic('list_harga',array(
										'NM_TINDAKAN'=>"<b>".ucfirst($rs->fields['subsubname'])."</b>",
										'HARGA'=>'',
										'BGCOLOR'=>'#C4C4C4',
										'KHUSUS'=>''
													));
				$tpl->parseConcatDynamic('list_harga');
				$subsub = $rs->fields['subsubname'];
				}

				if($rs->fields['subname'] && $rs->fields['subname'] != $sub){
					$tpl->assignDynamic('list_harga',array(
										'NM_TINDAKAN'=>"<b>".ucfirst($rs->fields['subname'])."</b>",
										'HARGA'=>'',
										'BGCOLOR'=>'#E9E9E9',
										'KHUSUS'=>''
													));
				$tpl->parseConcatDynamic('list_harga');
				$sub = $rs->fields['subname'];
				}
				$id = $rs->fields['id'];
				$khusus = ($rs->fields['khusus'])?'<a href=""><img src="images/icon/rp.gif" onClick="NewWindow(\'?mod=harga_khusus_list_pelayanan&did='.$did.'&id='.$id.'&from='.$from.'&'.MYSID.'\',\'list_harga\',\''.$hight.'\',\''.$width.'\',\'yes\');return false;" alt="'.$base->getLang('Lihat Harga Khusus').'" border=0></a>':'';
				if($did == '-3')$khusus= number_format($rs->fields['khusus'],2,',','.');
				$tpl->assignDynamic('list_harga',array(
										'NM_TINDAKAN'=>$rs->fields['nama'],
										'HARGA'=>($rs->fields['harga'] !='')?number_format($rs->fields['harga'],2,',','.'):"", 
										'BGCOLOR'=>'#F8F8F8',
										'KHUSUS'=>$khusus
													));
				$tpl->parseConcatDynamic('list_harga');
				$rs->moveNext();
		}

		$tpl->assign(array(
								'LIST_HARGA_PELAYANAN'=>$base->getlang('LIST HARGA PELAYANAN'),
								'PELAYANAN'=>$pelayanan,
								'VDEPTNAME'=>($did < 100 )? "".$base->getLang('DEPARTEMEN')." ".strtoupper($this->_get_dept_name($base,$did)): "".$base->getLang('OPERASI')."",
								'Pilih_Layanan'=>$base->getlang('Pilih Layanan'),	
								'LIST_HARGA'=>$base->getlang('LIST HARGA'),
								'JENIS_PELAYANAN'=>$base->getlang('JENIS PELAYANAN'),
								'TARIF_STANDARD'=>$base->getlang('TARIF STANDAR'),
								'KHUSUS'=>$base->getlang('KHUSUS'),
									));

					
		$this->tpl = $tpl;
	}/*}}}*/


	function sub_list_harga_khusus($base)/*{{{*/
	{
		$did = $this->get_var('did');
		$id   = @intval($this->get_var('id'));
		$from = $this->get_var('from');

		if($from == 'lab')
		{
				die ("<script language=\"javascript\">window.location.replace('?mod=laboratorium_harga_khusus&ltpid=".$id."&set=false&".MYSID."');</script>");
		}

		if($from =='radio')
		{
			die ("<script language=\"javascript\">window.location.replace('?mod=tarif_khusus_radiologi&rsid=".$id."&set=false&".MYSID."');</script>");
		}

		if($from == 'poly')
		{
			die ("<script language=\"javascript\">window.location.replace('?mod=poly_harga_khusus&ptiid=".$id."&set=false&".MYSID."');</script>");
		}

		if($from == 'or')
		{
		$tpl = $base->_get_tpl('or_harga_khusus.html');
		$tpl->defineDynamicBlock('hot_class');

		$tpl->assign(array(
									'TITLE'				=>$base->getLang('List Harga Khusus Operasi'),
									'NAMA_CLASS'  =>$base->getLang('Nama Class'),
									'TARIF_KAMAR'=>$base->getLang('Tarif Kamar'),
									'HARGA_DOKTER'=>$base->getLang('Tarif Dokter'),
									'HARGA_ASDOK'=>$base->getLang('Tarif Asisten Dokter'),
									'HARGA_DK_ANS'=>$base->getLang('Tarif Dokter Anastesi'),
									'HARGA_ASDK_ANS'=>$base->getLang('Tarif Asisten Dokter anastesi'),
									'NM_OP'=>strtoupper($base->dbgetOne("select tdkname from or_tindakan where otdkid='$id'"))
									));
		
		$sql = "SELECT a.hcid,a.class_name,b.tarif_kamar,b.tarif_dokter,b.tarif_dokter2,b.tarif_anastesi,b.tarif_anastesi2 FROM hotel_class a LEFT JOIN or_tarif_standard b ON b.hcid=a.hcid AND b.otdkid='$id' ";
		$rs=$base->dbquery($sql);

		while(!$rs->EOF)
		{
			$tarif_kamar = ($rs->fields['tarif_kamar'] == '0')? "":$rs->fields['tarif_kamar'];
			$tarif_dokter = ($rs->fields['tarif_dokter'] == '0')? "":$rs->fields['tarif_dokter'];
			$tarif_dokter2 = ($rs->fields['tarif_dokter2'] == '0')? "":$rs->fields['tarif_dokter2'];
			$tarif_anastesi = ($rs->fields['tarif_anastesi'] == '0')? "":$rs->fields['tarif_anastesi'];
			$tarif_anastesi2 = ($rs->fields['tarif_anastesi2'] == '0')? "":$rs->fields['tarif_anastesi2'];
			
			$tpl->assignDynamic('hot_class',array(
													'VNAMA_CLASS' =>$rs->fields['class_name'],
													'VHARGA_KMR'=>$tarif_kamar,
													'VHARGA_DOK'=>$tarif_dokter,
													'VHARGA_ASDOK'=>$tarif_dokter2,
													'VHARGA_DK_ANS'=>$tarif_anastesi,
													'VHARGA_ASDK_ANS'=>$tarif_anastesi2
														));
			$tpl->ParseConcatDynamic('hot_class');
			$rs->moveNext();
		}


		$this->tpl = $tpl;
		}

}/*}}}*/
		

	
}
?>
