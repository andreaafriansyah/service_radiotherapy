<?php
/**
#:set foldmethod=marker
 * @author: Luki R <luki@terakorp.com>
 * Edited by: Firman Wandayandi <firman@php.net>, 2005/02/17 14:18:17
 * Edited by: antio <antio_7@yahoo.com>, 2008/02/27 11:47:17
*/
// FT-221882-TC90184-Penyesuaian_create_IHS[AI] START
require_once __DIR__ . '/../satusehat/satusehat.inc.php';
// FT-221882-TC90184-Penyesuaian_create_IHS[AI] END
loadClass('navbar.teranavbar');
loadClass('dateparse');
class person extends Modules
{
	var $tpl = "";
	var $modname = "Person";
	var $page_msg = "";
	
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else 
            return;
    }/*}}}*/
    
	//parameter 'base' is a caller class that extends base class
	function person(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("person: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("person: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_person_search($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("search_simple.html");

    $tpl->assign('MOD','?mod=person_search&' . MYSID);
    $tpl->assign('SEARCH',$base->getLang('Search Person '));
    $tpl->assign('DOSEARCH',$base->getLang('Find'));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_person_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("person_menu.html");
		$tpl->assign('SEARCH',$base->getLang('Search'));
		$tpl->assign('NEW',$base->getLang('New'));
    $tpl->assign('HREFS','?mod=person_search&' . MYSID);
    $tpl->assign('HREFA','?mod=person_add&' . MYSID);
    $this->tpl =& $tpl;
  }/*}}}*/
  
 	function sub_add_person_old($base)/*{{{*/
  	{		
        $d = new DateParse();
        $tpl = $base->_get_tpl("person_add_simple3.html");
        //static
        $this->_fill_tpl_static_vars($base,$d,$tpl);
        //dynamic
        if($this->get_var('peid')!==''){
            $disb= "disabled=\"disabled\"";
		}
		else
        {
			$disb ='';
		}
		
		
		// start iwenk:
		// list country:
		$country[0]="Abkhazia ";
		$country[2]="Afganistan"; 
		$country[3]="Afrika Selatan"; 
		$country[4]="Republik Afrika Tengah"; 
		$country[5]="Akrotiri dan Dhekelia"; 
		$country[6]="�land"; 
		$country[7]="Albania"; 
		$country[8]="Aljazair"; 
		$country[9]="Amerika Serikat"; 
		$country[10]="Andorra"; 
		$country[11]="Antillen_Belanda"; 
		$country[12]="Angola"; 
		$country[13]="Anguilla"; 
		$country[14]="Antigua dan Barbuda"; 
		$country[15]="Arab Saudi"; 
		$country[16]="Argentina"; 
		$country[17]="Armenia"; 
		$country[18]="Aruba"; 
		$country[19]="Ascension"; 
		$country[20]="Australia";
		$country[21]="Austria"; 
		$country[22]="Azerbaijan";
		
		$country[23]="Bahama"; 
		$country[24]="Bahrain"; 
		$country[25]="Bangladesh"; 
		$country[26]="Barbados"; 
		$country[27]="Belanda"; 
		$country[28]="Belarus"; 
		$country[29]="Belgia"; 
		$country[30]="Belize"; 
		$country[31]="Benin"; 
		$country[32]="Bermuda"; 
		$country[33]="Bhutan"; 
		$country[34]="Bolivia"; 
		$country[35]="Bosnia-Herzegovina"; 
		$country[36]="Botswana"; 
		$country[37]="Brasil"; 
		$country[38]="Britania Raya"; 
		$country[39]="Brunei"; 
		$country[40]="Bulgaria"; 
		$country[41]="Burkina Faso"; 
		$country[42]="Burundi";
		
		$country[43]="Chad"; 
		$country[44]="Kepulauan Cayman"; 
		$country[45]="Republik Ceko"; 
		$country[46]="Chili"; 
		$country[47]="Republik China (Taiwan)"; 
		$country[48]="Kepulauan Cook"; 
		$country[49]="Cina (lihat Republik Rakyat Tiongkok)"; 
		$country[50]="Kepulauan Cocos (Keeling)"; 
		$country[51]="C�te d'Ivoire (Pantai Gading)";
		
		
		$country[52]="Denmark"; 
		$country[53]="Djibouti"; 
		$country[54]="Dominika"; 
		$country[55]="Republik Dominika";
		
		$country[56]="Ekuador"; 
		$country[57]="El Salvador"; 
		$country[58]="Eritrea"; 
		$country[59]="Estonia"; 
		$country[60]="Ethiopia";
		
		$country[61]="Fiji"; 
		$country[62]="Filipina"; 
		$country[63]="Finlandia"; 
		$country[64]="Kepulauan Falkland";
		$country[65]="Kepulauan Faroe";
		
		$country[66]="Gabon"; 
		$country[67]="Gambia"; 
		$country[68]="Jalur Gaza (lihat Palestina)"; 
		$country[69]="Georgia"; 
		$country[70]="Ghana"; 
		$country[71]="Gibraltar"; 
		$country[72]="Grenada"; 
		$country[73]="Greenland"; 
		$country[74]="Guatemala"; 
		$country[75]="Guadeloupe"; 
		$country[76]="Guinea"; 
		$country[77]="Guinea Bissau"; 
		$country[78]="Guinea Khatulistiwa"; 
		$country[79]="Guam"; 
		$country[80]="Guernsey"; 
		$country[81]="Guyana"; 
		$country[82]="Guyana Perancis";
		
		$country[83]="Haiti"; 
		$country[84]="Honduras"; 
		$country[85]="Hong Kong"; 
		$country[86]="Hongaria";
		
		$country[87]="India"; 
		$country[88]="Indonesia"; 
		$country[89]="Inggris (lihat Britania Raya)"; 
		$country[90]="Irak"; 
		$country[91]="Iran"; 
		$country[92]="Republik Irlandia"; 
		$country[93]="Irlandia Utara"; 
		$country[94]="Islandia"; 
		$country[95]="Israel";
		$country[96]="Italia";
		
		$country[97]="Jamaika"; 
		$country[98]="Jepang"; 
		$country[99]="Jerman"; 
		$country[100]="Jersey";
		
		$country[101]="Kamboja"; 
		$country[102]="Kamerun"; 
		$country[103]="Kanada"; 
		$country[104]="Kaledonia Baru"; 
		$country[105]="Kazakhstan"; 
		$country[106]="Kenya"; 
		$country[107]="Kirgizstan"; 
		$country[108]="Kiribati"; 
		$country[109]="Kolombia"; 
		$country[110]="Komoro"; 
		$country[111]="Republik Kongo"; 
		$country[112]="Republik Demokratik Kongo"; 
		$country[113]="Korea Selatan"; 
		$country[114]="Korea Utara"; 
		$country[115]="Kosta Rika"; 
		$country[116]="Kroasia"; 
		$country[117]="Kuba"; 
		$country[118]="Kuwait";
		
		$country[119]="Laos"; 
		$country[120]="Latvia"; 
		$country[121]="Lebanon"; 
		$country[122]="Lesotho"; 
		$country[123]="Liberia"; 
		$country[124]="Libya"; 
		$country[125]="Liechtenstein"; 
		$country[126]="Lituania"; 
		$country[127]="Luksemburg";
		
		$country[128]="Makau"; 
		$country[129]="Madagaskar"; 
		$country[130]="Maladewa"; 
		$country[131]="Malawi"; 
		$country[132]="Malaysia"; 
		$country[133]="Mali"; 
		$country[134]="Malta"; 
		$country[135]="Republik Makedonia"; 
		$country[136]="Pulau Man"; 
		$country[137]="Kepulauan Mariana Utara"; 
		$country[138]="Maroko"; 
		$country[139]="Martinique (Martinik/Martinika)"; 
		$country[140]="Kepulauan Marshall"; 
		$country[141]="Mauritania"; 
		$country[142]="Mauritius"; 
		$country[143]="Mayotte"; 
		$country[144]="Meksiko"; 
		$country[145]="Mesir"; 
		$country[146]="Federasi Mikronesia"; 
		$country[147]="Moldova"; 
		$country[148]="Rep. Moldavia Pridnestrovian (lihat Transnistria)"; 
		$country[149]="Monako"; 
		$country[150]="Mongolia"; 
		$country[151]="Montenegro"; 
		$country[152]="Montserrat"; 
		$country[153]="Mozambik"; 
		$country[154]="Myanmar";
		
		$country[155]="Nagorno-Karabakh"; 
		$country[156]="Namibia"; 
		$country[157]="Pulau Natal"; 
		$country[158]="Nauru"; 
		$country[159]="Nepal"; 
		$country[160]="Nikaragua";
		$country[161]="Niger"; 
		$country[162]="Nigeria"; 
		$country[163]="Niue"; 
		$country[164]="Norwegia"; 
		$country[165]="Pulau Norfolk";
		
		$country[166]="Oman"; 
		$country[167]="Ossetia Selatan";
		
		$country[168]="Pakistan"; 
		$country[169]="Palau"; 
		$country[170]="Otoritas Nasional Palestina: Tepi Barat dan Jalur Gaza"; 
		$country[171]="Panama"; 
		$country[172]="Pantai Gading"; 
		$country[173]="Papua Nugini"; 
		$country[174]="Paraguay"; 
		$country[175]="Perancis"; 
		$country[176]="Peru"; 
		$country[177]="Polandia"; 
		$country[178]="Polinesia Perancis"; 
		$country[179]="Portugal"; 
		$country[180]="Puerto Riko"; 
		$country[181]="Pitcairn";
		
		$country[182]="Qatar";
		
		$country[183]="R�union"; 
		$country[184]="Rumania"; 
		$country[185]="Federasi Rusia"; 
		$country[186]="Rwanda";
		
		$country[187]="Sahara Barat"; 
		$country[188]="Saint Helena"; 
		$country[189]="Saint Kitts dan Nevis"; 
		$country[190]="Saint Lucia"; 
		$country[191]="Saint-Pierre dan Miquelon"; 
		$country[192]="Saint Vincent dan Grenadines"; 
		$country[193]="San Marino"; 
		$country[194]="Samoa"; 
		$country[195]="Sao Tome dan Principe"; 
		$country[196]="Selandia Baru"; 
		$country[197]="Senegal"; 
		$country[198]="Serbia"; 
		$country[199]="Seychelles"; 
		$country[200]="Sierra Leone"; 
		$country[201]="Singapura"; 
		$country[202]="Siprus"; 
		$country[203]="Republik Turki Siprus Utara"; 
		$country[204]="Skotlandia (lihat Britania Raya)"; 
		$country[205]="Slowakia"; 
		$country[206]="Slovenia"; 
		$country[207]="Solomon"; 
		$country[208]="Somalia"; 
		$country[210]="Somaliland"; 
		$country[211]="Spanyol"; 
		$country[212]="Sri Lanka"; 
		$country[213]="Sudan"; 
		$country[214]="Suriah"; 
		$country[215]="Suriname"; 
		$country[216]="Svalbard"; 
		$country[217]="Swaziland"; 
		$country[218]="Swedia"; 
		$country[219]="Swiss";
		
		$country[220]="Taiwan (lihat Republik China)"; 
		$country[221]="Tajikistan"; 
		$country[222]="Tanjung Verde"; 
		$country[223]="Tanzania"; 
		$country[224]="Tepi Barat (lihat Palestina)"; 
		$country[225]="Thailand"; 
		$country[226]="Timor Timur"; 
		$country[227]="Republik Rakyat Tiongkok (RRT)"; 
		$country[228]="Togo"; 
		$country[229]="Tokelau"; 
		$country[230]="Tonga"; 
		$country[231]="Transnistria"; 
		$country[232]="Tristan da Cunha"; 
		$country[233]="Trinidad dan Tobago";
		$country[234]="Tunisia"; 
		$country[235]="Turki"; 
		$country[236]="Turkmenistan"; 
		$country[237]="Tuvalu"; 
		$country[238]="Kepulauan Turks dan Caicos";
		
		$country[239]="Uganda"; 
		$country[240]="Ukraina"; 
		$country[241]="Uni Emirat Arab"; 
		$country[242]="Uruguay"; 
		$country[243]="Uzbekistan";
		
		$country[244]="Vanuatu"; 
		$country[245]="Vatikan"; 
		$country[246]="Venezuela"; 
		$country[247]="Vietnam"; 
		$country[248]="Kepulauan Virgin Britania Raya"; 
		$country[249]="Kepulauan Virgin Amerika Serikat";
		
		$country[250]="Wales"; 
		$country[251]="Wallis dan Futuna";
		
		$country[252]="Yaman"; 
		$country[253]="Yordania(Jordania)"; 
		$country[254]="Yunani";
		
		$country[255]="Zambia";
		$country[256]="Zimbabwe";
		
		$citizen = "<select name='citizenship' id='citizenship' >";
		$i=0;
		foreach($country as $row) {						
			if($row=='Indonesia') $selected = 'selected';
			else $selected = '';
			$citizen .= "<option value='$row' $selected>$row</option>";
			$i++;
		}
		$citizen .= "</select>";		
		$tpl->assign('VCITIZEN', $citizen);
		
		$kab = array();
		$kab[0]=$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		
		$kbpt = "<select name=\"kabupaten\" id=\"kabupaten\" >";		
				
		$i=0;
		foreach($kab as $row => $data){	
			//echo $kab[$i]."==".$rs->fields['kabupaten']."<br>";
			if($kab[$i]==$rs->fields['kabupaten']){
				$kbpt.="<option value=\"".$kab[$i]."\" selected >".$kab[$i]."</option>";				
			}
			else{
				$kbpt.="<option value=\"".$kab[$i]."\" >".$kab[$i]."</option>";
			}
	      		$i++;
	      	}
	      	$kbpt .= "</select>";
		
		$kecamatan = $rs->fields['kecamatan'];
		
		$sql_cb = "select kecamatan,kecamatan from kecamatan order by kecamatan";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('kecamatan',$kecamatan,true,false,0,'class="textbox"');				
		
		$tpl->assign(array(
			'KEC' =>  $cmb,
			'Kecamatan' => 'Kecamatan'
		));
		
		// Relationship untuk patient
		$c_rel[0]='';
		$c_rel[1]=$base->getLang('Ibu');
		$c_rel[2]=$base->getLang('Ayah');
		$c_rel[3]=$base->getLang('Suami');
		$c_rel[4]=$base->getLang('Istri');
		$c_rel[5]=$base->getLang('Saudara Kandung Laki-laki');
		$c_rel[6]=$base->getLang('Saudara Kandung Perempuan');
		$c_rel[8]=$base->getLang('Anak');
		$c_rel[7]=$base->getLang('Lainnya');
		
		$cont_rel = "<select name='contact_relation' id='contact_relation' >";
		$i=0;
		foreach($c_rel as $data) {						
			$cont_rel .= "<option value='$data' >$data</option>";
			$i++;
		}
		$cont_rel .= "</select>";		
		$tpl->assign('VCONTACTRELATION', $cont_rel);
		
		
		// Relationship untuk patient guarantor
		$c_g_rel[0]=$base->getLang('Ibu');
		$c_g_rel[1]=$base->getLang('Ayah');
		$c_g_rel[2]=$base->getLang('Suami');
		$c_g_rel[3]=$base->getLang('Istri');
		$c_g_rel[4]=$base->getLang('Saudara Kandung Laki-laki');
		$c_g_rel[5]=$base->getLang('Saudara Kandung Perempuan');
		$c_g_rel[8]=$base->getLang('Anak');
		$c_g_rel[6]=$base->getLang('Lainnya');		
		$cont_g_rel = "<select name='hub_pegawai' id='hub_pegawai' >";
		$i=0;
		foreach($c_g_rel as $data2) {						
			$cont_g_rel .= "<option value='$data2' >$data2</option>";
			$i++;
		}
		$cont_g_rel .= "</select>";
		
		$sqh = "
			select '".$base->getLang('Ayah')."', 'Ayah' as id union
			select '".$base->getLang('Ibu')."', 'Ibu' as id union
			select '".$base->getLang('Suami')."', 'Suami' as id union
			select '".$base->getLang('Istri')."', 'Istri' as id union
			select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
			select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
			select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
			select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
			select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
			select '".$base->getLang('Anak')."', 'Anak' as id union
			select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
			order by id desc
			";
		#echo '<pre>'.$sqh.'</pre>';
		$rh = $base->dbQuery($sqh);
		$cont_g_rel = $rh->getMenu2('hub_pegawai', $this->get_var('hub_pegawai'), true, false, 0, 'class="textbox"');
						
		$tpl->assign('VHUBPEG', $cont_g_rel);
		
		//end iwebk 
		
		$edu = array('Tidak sekolah'=>$base->getlang('Tidak sekolah'),'Belum / Tidak tamat SD'=>$base->getlang('Belum / Tidak tamat SD'),'Tamat SD'=>$base->getlang('Tamat SD'),'Tamat SMTP'=>$base->getlang('Tamat SMTP'),'Tamat SLTA'=>$base->getlang('Tamat SLTA'),'Tamat PT'=>$base->getlang('Tamat PT'));
		$last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
		$last_edu .= "<option></option>\r\n";
		foreach($edu as $id => $name)
		{
			$sel = ($name == $this->P['last_edu'])?  "SELECTED" :"";
			$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
		}
			$last_edu .="</select>\r\n";

		$st_name = array ('Belum Kawin '=>$base->getlang('Belum Kawin'),'Kawin      '=>$base->getlang('Kawin'),'Janda           '=>$base->getlang('Janda'),'Duda           '=>$base->getlang('Duda'));
		foreach($st_name as $name)
		{
			$check = ($name == $this->P['status'])?  "CHECKED" :"";
			$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
		}

			$on_ch = "_reload();";
		    
			$res_firm = $base->dbQuery("
			SELECT a.ifirm_name, a.ifirm_id 
			FROM insurance_firm a,firm_type b 
			WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid ORDER BY LOWER(a.ifirm_name) 
			");						
            	$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        true, false, 0, 'onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!=''){
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              				FROM insurance_firm a,firm_type b
              				WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              				AND a.parent_firm='".$this->get_var('ifirm_id')."'ORDER BY a.ifirm_name");
          				$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              				true, false, 0, '');
          				$dis_jamin='';
        	}

    		$sqa = "select name_area, aid 
            		from area where level=2 
            		order by name_area";
    		$ra = $base->dbQuery($sqa);
    		$vkel = $ra->getMenu2('aid',$this->get_var('aid', 0),true,false,0,'class="textbox" onChange="search_area(this);"');
    		$sqa2 = "select a.aid as id_kel ,a.name_area as kelurahan, a.zip_code
                  	, b.ref_aid as id_kec, b.name_area as kecamatan
             		from area a, area b
             		where b.aid=a.ref_aid and a.aid=".$this->get_var('aid', 0);
    		$ra2 = $base->dbQuery($sqa2);
   
    		if($ra2->fields['id_kec'] == '') $ra2->fields['id_kec'] = 0;
    		else $ra2->fields['id_kec'] = $ra2->fields['id_kec'];
    		$sqa3 = "select a.ref_aid as id_kab, a.name_area as kabupaten 
             			from area a 
             			where a.aid=".$ra2->fields['id_kec'];
    		$ra3 = $base->dbQuery($sqa3);

	    	$sqp = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, 'K01' as kd_kerjaan UNION 
	    	    	select '".$base->getLang('Akademik/Pengajar')."' as job, 'K02' as kd_kerjaan UNION					
					select '".$base->getLang('Ibu Rumah Tangga')."' as job, 'K11' as kd_kerjaan UNION 
		    	select '".$base->getLang('Karyawan Swasta')."' as job, 'K03' as kd_kerjaan UNION
		    	select '".$base->getLang('Tidak Bekerja')."' as job, 'K09' as kd_kerjaan UNION
		    	select '".$base->getLang('Lain-Lain')."' as job, 'K10' as kd_kerjaan UNION
		    	select '".$base->getLang('Pemerintahan/Militer')."' as job, 'K05' as kd_kerjaan UNION
		    	select '".$base->getLang('Karyawan BUMN')."' as job, 'K08' as kd_kerjaan UNION
		    	select '".$base->getLang('Profesional(dokter, pengacara, dll)')."' as job, 'K07' as kd_kerjaan UNION
		    	select '".$base->getLang('Pensiunan')."' as job, 'K06' as kd_kerjaan UNION
		    	select '".$base->getLang('Wiraswasta')."' as job, 'K04' as kd_kerjaan				
		    	ORDER BY job";
    		$rp = $base->dbQuery($sqp);
    		$vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan'),true,false,0,'class="textbox"');
    
		$ol = $this->get_var('ol','no');
        
        if ($this->get_var("odc")=="yes")
        {
            $odc = "yes";
        }
        
		$tglbirth = $this->get_var('tgl1',date('d-m-Y'));
        		
		$tpl->assign(array(
            'SID'=>MYSID,
			'OL'					=>	$ol,
            'ODC' => $odc,
			'Person registration'  => $base->getLang('Form Identitas Pasien Baru'),
			'DATENOW'	=> date('d M Y',time()),
			'TIMENOW' => date('H:m',time()),					
			'VTITLE' => $this->P['title'],
			'VDISB' => $disb,
			'VNAME_FAMILY' => $this->P['name_family'],
			'VNAME_REAL' => $this->get_var('name_real'),
			'VNAME_MARGA'  => $this->P['name_marga'],
			'VWORKPLACE' => $this->P['workplace'],
			
			'MALE_CHECKED' => ($this->get_var('sex')=='m' || $this->get_var('sex')=='') ? 'checked':'',
			'FEMALE_CHECKED' => ($this->get_var('sex')=='f') ? 'checked':'',
			
			'CHK_RELIGION_1'	=> ($this->get_var('religion')=='islam') ? 'checked':'',
			'CHK_RELIGION_2'	=> ($this->get_var('religion')=='kristen') ? 'checked':'',
			'CHK_RELIGION_3'	=> ($this->get_var('religion')=='katholik') ? 'checked':'',
			'CHK_RELIGION_4'	=> ($this->get_var('religion')=='budha') ? 'checked':'',
			'CHK_RELIGION_5'	=> ($this->get_var('religion')=='hindu') ? 'checked':'',
			'CHK_RELIGION_6'	=> ($this->get_var('religion')=='kepercayaan') ? 'checked':'',
			'CHK_RELIGION_7'	=> ($this->get_var('religion')=='lain2') ? 'checked':'',
			//'VBIRTH_PLACE' => $this->get_var('birth_place'),
			'VBIRTH_PLACE' => $this->get_var('birth_place', $base->dbgetone("SELECT data FROM configs WHERE confname='city' ")),
			'VDATE_BIRTH' => $this->P['date_birth'],					
		  	
            'tgl1'  => $tglbirth,
			
            'UM'		=> $this->get_var('umur'),
			'VADDR_STR' => $this->get_var('addr_str'),
			'VADDR_STR1' => $this->get_var('addr_str1'),
			'VADDR_CITY' => $this->P['addr_city'],
			'VADDR_ZIP' => $this->P['addr_zip'],
			'VKELURAHAN' => $this->get_var('kelurahan', $ra2->fields['kelurahan']),
			'VKEL'       => $vkel,
			'VKECAMATAN' => $ra2->fields['kecamatan'],
			'VKABUPATEN' => $ra3->fields['kabupaten'],
			'VADDR_PROV' => $this->P['addr_prov'],
			
			'VO_ADDR_STR' => $this->get_var('o_addr_str'),
			'VO_PH_CODE' => $this->P['o_ph_code'],
			'VO_PH_NR' => $this->P['o_ph_nr'],
			
			'VC_ADDR_STR' => $this->get_var('c_addr'),
			'VC_ADDR_CITY' => $this->P['c_addr_city'],
			'VC_ADDR_ZIP' => $this->P['c_zip'],
			'VC_KELURAHAN' => $this->get_var('c_kelurahan', $ra2->fields['c_kelurahan']),
			'VC_KEL'       => $vkel,
			'VC_KECAMATAN' => $ra2->fields['c_kecamatan'],
			'VC_KABUPATEN' => $ra3->fields['c_kabupaten'],
			'VC_ADDR_PROV' => $this->P['c_addr_prov'],
			'VC_PH_CODE' => $this->get_var('c_ph_code'),
			'VC_PH_NR' => $this->get_var('c_ph_nr'),
			
			'VC_MOBILE_NR' => $this->P['c_mobile_nr'],
			'KAB'					=> $kbpt,
			
			
			'VSTATUS' => $status,
			'VETHNIC_ORIG' => $this->P['ethnic_orig'],
			'VCITIZENSHIP' => $this->P['citizenship'],
			'VJOB'     => $this->P['job'],
			'VCOMPANY_NAME' => $this->get_var('workplace'),
			'VK'		=> $vk,
			'VPH_CODE' => $this->get_var('ph_code'),
			'VPH_NR' => $this->get_var('ph_nr'),
			'VOPH_CODE' => $this->P['oph_code'],
			'VOPH_NR' => $this->get_var('oph_nr'),
			'VMOBILE_NR' => $this->get_var('mobile_nr'),
			'VMOBILE_NR1' => $this->P['mobile_nr1'],
			'VWORKPLACE'	=> $this->P['workplace'],
			'VOFF_ADDR' => $this->P['off_addr'],
			'VFAX_CODE' => $this->P['fax_code'],
			'VFAX_NR' => $this->P['fax_nr'],
			'VEMAIL' => $this->P['email'],
			'VLAST_EDU' => $last_edu,
			'VETHNIC' => $this->P['ethnic'],
			'VOTHER_ID' => $this->P['other_id'],
			'VOTHER_IDNR' => $this->P['other_idnr'],
			'VNAT_IDNR' => $this->get_var('nat_idnr'),
			'VRELIGION' => $this->P['religion'],
			'VGUARANTOR' => $this->P['guarantor'],
			'VBLOOD_GROUP' => $this->P['blood_group'],
			'VALERGY' => $this->P['alergy'],
			'VCONTACT_PERSON' => $this->P['contact_person'],
			'VCONTACT_RELATION' => $this->P['contact_relation'],
			'VCONTACT_ADDR' => $this->P['contact_addr'],
			'VCONTACT_CITY' => $this->P['contact_city'],
			'VCONTACT_ZIP' => $this->P['contact_zip'],
			'VCONTACT_KELURAHAN' => $this->P['contact_kelurahan'],
			'VCONTACT_KECAMATAN' => $this->P['contact_kecamatan'],
			'VCONTACT_KABUPATEN' => $this->P['contact_kabupaten'],
			'VCONTACT_PROV' => $this->P['contact_prov'],
			'VCONTACT_PHCODE' => $this->P['contact_phcode'],
			'VCONTACT_PHNR' => $this->get_var('contact_phnr'),
			'VCONTACT_MOBILENR' => $this->P['contact_mobilenr'],
			'VPID' => $this->P['pid'],
			'VPENJAMIN' => $cbo_firm,
			'VPENJAMIN_A'=>$cbo_firm1,
			'VDISJAMIN'=>$dis_jamin,
			'DISP'			=> ($this->P['ifirm_id']=='') ? 'none' : '',
			'VBAGIAN'  =>$this->get_var('bagian'),
			'VGROUP'=>$this->get_var('subgroup'),
			'VNOPEG'=>$this->get_var('nopeg'),
			'VNAMAPEG'=>$this->get_var('nama_pegawai'),
			//'VHUBPEG'=>$this->get_var('hub_pegawai'),
			'REGISTRASI'	=> $base->getLang('PENJAMIN'),
			'VPEID' => $this->get_var('peid'),
			'VWHOAMI' => $this->P['user_id'],
			'VVIP_POSITION' => $this->get_var('vip_position'),
			
			'VKD_KERJAAN'	=> $this->get_var('kd_kerjaan'),
			'VNO_KTP'			=> $this->get_var('no_ktp'),
			'VKAMPUNG'		=> $this->get_var('kampung'),
			'VRT'					=> $this->get_var('rt'),
			'VRW'					=> $this->get_var('rw'),
			'VAYAH'				=> $this->get_var('ayah'),
			'VIBU'				=> $this->get_var('ibu'),
			'VSUTRI'			=> $this->get_var('sutri'),
			'VKERJA_AYAH'	=> $this->get_var('kerja_ayah'),
			'VKERJA_IBU'	=> $this->get_var('kerja_ibu'),
			'VKERJA_SUTRI'	=> $this->get_var('kerja_sutri'),
			
			'VNAME_NICK'	=> $this->get_var('name_nick'),
			'Harap_memilih_jenis_kelamin'=>$base->getLang('Please select sex'),
			'SIMPAN'=>$base->getLang('Simpan'),

			
            
		));
		
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		
    		$this->tpl =& $tpl;
  	}/*}}}*/
  
/******************************************* START CODING ICEP DATA PROV,KAB,KEC,KEL ********************************************/
    /*
	 * popup_select_kelurahan
	 * @icep [icep@terakorp.com]
	 * @2_jan_2012
	 */
     function sub_popup_select_kelurahan($base)/*{{{*/
     {
        //if($_SESSION['userdata']->pid == 1) $base->db->debug = true; 
        $key     = $this->get_var('key','','text');
        $tipe = $this->get_var('tipe','','int');
        $kec = $this->get_var('kec','','text');
        $keluarga = $this->get_var('keluarga','','text'); // add 070513
        $ktp = $this->get_var('ktp','','text');
        
        $key = str_replace("'", "", $key);

        if($tipe=='1'){
            $tpl = $base->_get_tpl('popup_list_kelurahan.html');
            $title = $base->getLang('List Data Kelurahan');
        }
        if ($tipe=='2'){
            $tpl = $base->_get_tpl('popup_list_kecamatan.html');
            $title = $base->getLang('List Data Kecamatan');
        }
        if ($tipe=='3'){
            $tpl = $base->_get_tpl('popup_list_kabupaten.html');
            $title = $base->getLang('List Data Kabupaten');
        }
        
        
        $tpl->defineDynamicBlock('row');
                
		// lihat defauldnya di configs dong. jangan hardcode. (jadi tiap project ngga perlu coding lagi <-- REPOT)
        // ya monggo di edit, lagian tadinya juga project dephan kok, kalo project lain mau ya edit sendiri mas bro
		$mydefprovinsi = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"));
		$mydefprovinsi = $base->dbgetone("SELECT prov_id FROM provinsi WHERE UPPER(provinsi) LIKE '%".$mydefprovinsi."%'");
				
		$mydefkabupaten = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='company_kabupaten_kota'"));
		$mydefkabupaten = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='company_kabupaten_kota'"));
		
		
		$provinsi = $this->get_var('province',$mydefprovinsi);
		//pengecekan kab  biar gx nempel terus di query (default ke bandung kab_id = 04)
		$sql_cek_kab = $base->dbgetone("SELECT kabupaten FROM kabupaten WHERE prov_id ='$provinsi' AND UPPER(kabupaten) LIKE '%".$mydefkabupaten."%'");
		
			if (!empty($sql_cek_kab)){
				//echo "masuk";
				$mydefkabupaten = $base->dbgetone("SELECT kab_id FROM kabupaten WHERE UPPER(kabupaten) LIKE '%".$mydefkabupaten."%'");
			}else $mydefkabupaten = '';
		$kabupaten = $this->get_var('kabupaten',$mydefkabupaten);
		
        $sql_prov = "(SELECT '[Semua]' as provinsi,'-1' as prov_id)
					UNION ALL 
					(SELECT provinsi,prov_id FROM provinsi WHERE COALESCE(is_del, 'f') <> 't' ORDER BY prov_id asc)";
		$rs_prov  = $base->dbquery($sql_prov);
        $cbprov = $rs_prov->getmenu2('province',$provinsi,false,false,0,'class="textbox" onChange="_reload()"');
		
        //*
        if($tipe=='1' || $tipe=='2')
		{
			$addSQLKAB = ($provinsi=='-1' || $provinsi == '')?" WHERE prov_id IS NOT NULL AND COALESCE(is_del, 'f') <> 't' " : " WHERE prov_id='".$provinsi."' AND COALESCE(is_del, 'f') <> 't' ";
			
			$sql_kab = "(SELECT '[Semua]' as kabupaten,'-1' as kab_id)
						UNION ALL 
						(SELECT kabupaten,kab_id FROM kabupaten ".$addSQLKAB." ORDER BY kabupaten asc)";
			$rs_kab  = $base->dbquery($sql_kab);
			$cbkab = $rs_kab->getmenu2('kabupaten',$kabupaten,false,false,0,'class="textbox" onChange="_reload()"');
        }
        //*/
		
        $tpl->assign(array(
             'TITLE'           => $title,//$base->getLang('List Data Kelurahan'),
             'Cari'            => $base->getLang('Cari'),
             'Kelurahan'       => $base->getLang('Nama Kelurahan'),
             'Kecamatan'       => $base->getlang('Kecamatan'),
             'Kabupaten'       => $base->getLang('Kabupaten / Kota'),
             'Provinsi'        => $base->getLang('Provinsi'),
             'VKEY'            => $key,
             'VFROM'           => $from,
             'VERSION'         => $version,
             'Pilih'           => $base->getLang('Pilih'), 
             'Close'           => $base->getLang('Tutup'),
             'VCBPROV'         => $cbprov, 
             'VCBKAB'          => $cbkab,
             'VKELUARGA'       => $keluarga,//add 070513 
             'ktp'						=> $ktp,
        ));
				
		$addSQL = ($provinsi=='-1' || $provinsi == '')?" WHERE a.prov_id IS NOT NULL AND COALESCE(a.is_del, 'f') <> 't' " : " WHERE a.prov_id='".$provinsi."' AND COALESCE(a.is_del, 'f') <> 't' ";
		//$addSQL .= ($kabupaten=='-1' || $kabupaten == '')?" AND b.kab_id IS NOT NULL " : " AND b.kab_id='".$kabupaten."' ";
		
        if($tipe=='1'){
            $addSQL .= ($key=='')?"":" AND LOWER(d.kelurahan) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id,c.kecamatan,c.kec_id, d.kelurahan,d.kel_id,d.kode_pos
                    FROM provinsi a
                    	LEFT JOIN kabupaten b ON a.prov_id=b.prov_id AND COALESCE(b.is_del, 'f') <> 't'
                        LEFT JOIN kecamatan c ON b.kab_id=c.kab_id AND a.prov_id=c.prov_id AND COALESCE(c.is_del, 'f') <> 't'
                        LEFT JOIN kelurahan d ON c.kec_id=d.kec_id AND a.prov_id=d.prov_id AND b.kab_id=d.kab_id AND COALESCE(d.is_del, 'f') <> 't'
                        ".$addSQL." ORDER BY d.kelurahan ASC ";
        }   
        if($tipe=='2'){
            $addSQL .= ($key=='')?"":" AND LOWER(c.kecamatan) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id,c.kecamatan,c.kec_id
                    FROM provinsi a
                    	LEFT JOIN kabupaten b ON a.prov_id=b.prov_id AND COALESCE(b.is_del, 'f') <> 't'
                        LEFT JOIN kecamatan c ON b.kab_id=c.kab_id AND a.prov_id=c.prov_id AND COALESCE(c.is_del, 'f') <> 't'
                        ".$addSQL." ORDER BY c.kecamatan ASC ";
        }  
        if($tipe=='3'){
            $addSQL .= ($key=='')?"":" AND LOWER(b.kabupaten) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id
                    FROM provinsi a
                    	LEFT JOIN kabupaten b ON (a.prov_id=b.prov_id AND COALESCE(b.is_del, 'f') <> 't')
                        ".$addSQL." ORDER BY b.kabupaten ASC ";
        } 
        if(!empty($this->P))  
           $arr=$this->P;
        else if(!empty($this->Q)) 
           $arr=$this->Q;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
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
           
        if($rs->recordCount() < 1)
           $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        
        while(!$rs->EOF)
        {
           $tpl->assignDynamic('row',array(
                 'VID'          => $id++,
                 'VKEL'         => $rs->fields['kelurahan'],
                 'VKEC'         => $rs->fields['kecamatan'],
                 'VKAB'         => $rs->fields['kabupaten'],
                 'VPROV'        => $rs->fields['provinsi'],
                 'VKELID'       => $rs->fields['kel_id'],
                 'VKECID'       => $rs->fields['kec_id'],
                 'VKABID'       => $rs->fields['kab_id'],
                 'VPROVID'      => $rs->fields['prov_id'],
                 'Vkelurahan'   => $rs->fields['kelurahan'],
                 'Vkecamatan'   => $rs->fields['kecamatan'],
                 'Vkabupaten'   => $rs->fields['kabupaten'],
                 'Vprovinsi'    => $rs->fields['provinsi'],
                 'vkode_pos'	=> $rs->fields['kode_pos'],
                 'VUSER'        => $rs->fields['petugas_peminta']
           ));
           
           $tpl->parseConcatDynamic('row');
           $rs->movenext();
        }
        
        $this->tpl = $tpl;
     }/*}}}*/

    /******************************************* SEND CODING ICEP DATA PROV,KAB,KEC,KEL ********************************************/
    function sub_get_perusahaan($base)
    {
    	//$base->db->debug = true;
    	$ifirm_id = $this->get_var('ifirm_id');
					
		if($ifirm_id!='')
		{
			$ifirm_bpjs 		= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
			$arr_ifirm_bpjs	= explode(",",$ifirm_bpjs);
			
			if(in_array($ifirm_id,$arr_ifirm_bpjs)) {
				$is_bpjs = true;
			} else {
				$is_bpjs = false;
			}
			
      		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
				          				FROM insurance_firm a,firm_type b
				          				WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
					                        AND a.end_date >= now() 
					          				AND a.parent_firm='".$ifirm_id."'
					          			ORDER BY a.ifirm_name");
			$cbo_firm1 = $res_firm1->getMenu2('firm_member', 0, true, false, 0, '');
    	}

    	$data = array();

    	$data['is_bpjs'] = $is_bpjs;
    	$data['hasil'] 	 = $cbo_firm1;

		die(json_encode($data));
    }

    function sub_get_status_piutang($base)
    {
    	//$base->db->debug = true;
    	$id = $this->get_var('id');

    	$sql_piutang = "SELECT count(*) from bill_patient_payment where split_part(replace(description, ' Penjamin.', ''), ' ', 1) = '$id' and settled_amount < amount";

    	$cek_piutang = $base->dbGetOne($sql_piutang);


    	if($cek_piutang > 0)
    	{
    		$sql = "SELECT amount-settled_amount as sisa_utang from bill_patient_payment where split_part(replace(description, ' Penjamin.', ''), ' ', 1) = '$id'";
    		$sisa_hutang = $base->dbGetOne($sql);


    	}
    	else
    	{
    		$sisa_hutang = 0;
    	}
    	$data = array();

    	$data['sisa_hutang'] = $sisa_hutang;
    	$data['hasil'] = $this->format_money($base,$cek_piutang);

    	//header("Content-Type: application/json");
		die(json_encode($data));
    }

  	function sub_add_person($base)/*{{{*/
  	{
      //if($this->S['userdata']->pid==1) die('DEVEL');
	    $d = new DateParse();
	    $tpl = $base->_get_tpl("person_add_simple2.html");
	    $pid = $this->get_var('pid', '', 'int'); 

		$site_initial = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");
		$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");

	    $tpl->assign(array(
			'disp_dum' =>  $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? '' : 'none',
			'disp_real' =>  $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") != 't' ? '' : 'none',
			'disp_konsol' => $this->get_var('api','','txt') == 't' ? 'none' : '',
			'site_initial' => $site_initial,
			'use_konsol' => $use_konsol == 't' ? '' : 'none',
		));	

		// data form mobile
		$peid = $this->get_var('peid','0', 'int');
		$data_form_mobile = $base->dbGetOne("SELECT data_lain FROM perjanjian WHERE peid = ".$peid);
		$data_form_mobile = json_decode($data_form_mobile);
		$data_form_mobile = $data_form_mobile->otc_info_form;
		$data_mobile_agama = $data_form_mobile->religion;
		$data_mobile_status = $data_form_mobile->marital_status;
		$data_mobile_job = $data_form_mobile->profession;
		$data_mobile_alamatdom = $data_form_mobile->address_of_domicile;
		$data_mobile_cp = $data_form_mobile->name_family;
		$data_mobile_cp_hubungan = $data_form_mobile->relationship_family;
		$data_mobile_cp_telepon = $data_form_mobile->phone_number_family;
		// data form mobile

	    //static
	    $this->_fill_tpl_static_vars($base,$d,$tpl);
	    //dynamic
	    if($this->get_var('peid')!==''){
			 	$disb= "disabled=\"disabled\"";
			}
			else{
				$disb ='';
			}

			// edit
			if($pid > 0) {				
				//$base->db->debug = 1;
				$ps = $base->dbquery("SELECT * FROM person WHERE pid={$pid}");
				$date_birth = explode('-', $ps->fields['date_birth']);
				$byear = $date_birth[0]; $bmonth = $date_birth[1]; $bdate = $date_birth[2];				
				$id_pendidikan = $base->dbGetOne("SELECT id_pendidikan from pendidikan where pendidikan = '{$ps->fields['last_education']}'");
				$ps->fields['get_information_this_hospital'] = ' ' . $ps->fields['get_information_this_hospital'];
				$job = $base->dbgetone("SELECT id_job from pekerjaan where pekerjaan='{$ps->fields['job']}'");
			}
		
		// start iwenk:
		// list country:
		$country[0]="Abkhazia ";
		$country[2]="Afganistan"; 
		$country[3]="Afrika Selatan"; 
		$country[4]="Republik Afrika Tengah"; 
		$country[5]="Akrotiri dan Dhekelia"; 
		$country[6]="�land"; 
		$country[7]="Albania"; 
		$country[8]="Aljazair"; 
		$country[9]="Amerika Serikat"; 
		$country[10]="Andorra"; 
		$country[11]="Antillen_Belanda"; 
		$country[12]="Angola"; 
		$country[13]="Anguilla"; 
		$country[14]="Antigua dan Barbuda"; 
		$country[15]="Arab Saudi"; 
		$country[16]="Argentina"; 
		$country[17]="Armenia"; 
		$country[18]="Aruba"; 
		$country[19]="Ascension"; 
		$country[20]="Australia";
		$country[21]="Austria"; 
		$country[22]="Azerbaijan";
		
		$country[23]="Bahama"; 
		$country[24]="Bahrain"; 
		$country[25]="Bangladesh"; 
		$country[26]="Barbados"; 
		$country[27]="Belanda"; 
		$country[28]="Belarus"; 
		$country[29]="Belgia"; 
		$country[30]="Belize"; 
		$country[31]="Benin"; 
		$country[32]="Bermuda"; 
		$country[33]="Bhutan"; 
		$country[34]="Bolivia"; 
		$country[35]="Bosnia-Herzegovina"; 
		$country[36]="Botswana"; 
		$country[37]="Brasil"; 
		$country[38]="Britania Raya"; 
		$country[39]="Brunei"; 
		$country[40]="Bulgaria"; 
		$country[41]="Burkina Faso"; 
		$country[42]="Burundi";
		
		$country[43]="Chad"; 
		$country[44]="Kepulauan Cayman"; 
		$country[45]="Republik Ceko"; 
		$country[46]="Chili"; 
		$country[47]="Republik China (Taiwan)"; 
		$country[48]="Kepulauan Cook"; 
		$country[49]="Cina (lihat Republik Rakyat Tiongkok)"; 
		$country[50]="Kepulauan Cocos (Keeling)"; 
		$country[51]="C�te d'Ivoire (Pantai Gading)";
		
		
		$country[52]="Denmark"; 
		$country[53]="Djibouti"; 
		$country[54]="Dominika"; 
		$country[55]="Republik Dominika";
		
		$country[56]="Ekuador"; 
		$country[57]="El Salvador"; 
		$country[58]="Eritrea"; 
		$country[59]="Estonia"; 
		$country[60]="Ethiopia";
		
		$country[61]="Fiji"; 
		$country[62]="Filipina"; 
		$country[63]="Finlandia"; 
		$country[64]="Kepulauan Falkland";
		$country[65]="Kepulauan Faroe";
		
		$country[66]="Gabon"; 
		$country[67]="Gambia"; 
		$country[68]="Jalur Gaza (lihat Palestina)"; 
		$country[69]="Georgia"; 
		$country[70]="Ghana"; 
		$country[71]="Gibraltar"; 
		$country[72]="Grenada"; 
		$country[73]="Greenland"; 
		$country[74]="Guatemala"; 
		$country[75]="Guadeloupe"; 
		$country[76]="Guinea"; 
		$country[77]="Guinea Bissau"; 
		$country[78]="Guinea Khatulistiwa"; 
		$country[79]="Guam"; 
		$country[80]="Guernsey"; 
		$country[81]="Guyana"; 
		$country[82]="Guyana Perancis";
		
		$country[83]="Haiti"; 
		$country[84]="Honduras"; 
		$country[85]="Hong Kong"; 
		$country[86]="Hongaria";
		
		$country[87]="India"; 
		$country[88]="Indonesia"; 
		$country[89]="Inggris (lihat Britania Raya)"; 
		$country[90]="Irak"; 
		$country[91]="Iran"; 
		$country[92]="Republik Irlandia"; 
		$country[93]="Irlandia Utara"; 
		$country[94]="Islandia"; 
		$country[95]="Israel";
		$country[96]="Italia";
		
		$country[97]="Jamaika"; 
		$country[98]="Jepang"; 
		$country[99]="Jerman"; 
		$country[100]="Jersey";
		
		$country[101]="Kamboja"; 
		$country[102]="Kamerun"; 
		$country[103]="Kanada"; 
		$country[104]="Kaledonia Baru"; 
		$country[105]="Kazakhstan"; 
		$country[106]="Kenya"; 
		$country[107]="Kirgizstan"; 
		$country[108]="Kiribati"; 
		$country[109]="Kolombia"; 
		$country[110]="Komoro"; 
		$country[111]="Republik Kongo"; 
		$country[112]="Republik Demokratik Kongo"; 
		$country[113]="Korea Selatan"; 
		$country[114]="Korea Utara"; 
		$country[115]="Kosta Rika"; 
		$country[116]="Kroasia"; 
		$country[117]="Kuba"; 
		$country[118]="Kuwait";
		
		$country[119]="Laos"; 
		$country[120]="Latvia"; 
		$country[121]="Lebanon"; 
		$country[122]="Lesotho"; 
		$country[123]="Liberia"; 
		$country[124]="Libya"; 
		$country[125]="Liechtenstein"; 
		$country[126]="Lituania"; 
		$country[127]="Luksemburg";
		
		$country[128]="Makau"; 
		$country[129]="Madagaskar"; 
		$country[130]="Maladewa"; 
		$country[131]="Malawi"; 
		$country[132]="Malaysia"; 
		$country[133]="Mali"; 
		$country[134]="Malta"; 
		$country[135]="Republik Makedonia"; 
		$country[136]="Pulau Man"; 
		$country[137]="Kepulauan Mariana Utara"; 
		$country[138]="Maroko"; 
		$country[139]="Martinique (Martinik/Martinika)"; 
		$country[140]="Kepulauan Marshall"; 
		$country[141]="Mauritania"; 
		$country[142]="Mauritius"; 
		$country[143]="Mayotte"; 
		$country[144]="Meksiko"; 
		$country[145]="Mesir"; 
		$country[146]="Federasi Mikronesia"; 
		$country[147]="Moldova"; 
		$country[148]="Rep. Moldavia Pridnestrovian (lihat Transnistria)"; 
		$country[149]="Monako"; 
		$country[150]="Mongolia"; 
		$country[151]="Montenegro"; 
		$country[152]="Montserrat"; 
		$country[153]="Mozambik"; 
		$country[154]="Myanmar";
		
		$country[155]="Nagorno-Karabakh"; 
		$country[156]="Namibia"; 
		$country[157]="Pulau Natal"; 
		$country[158]="Nauru"; 
		$country[159]="Nepal"; 
		$country[160]="Nikaragua";
		$country[161]="Niger"; 
		$country[162]="Nigeria"; 
		$country[163]="Niue"; 
		$country[164]="Norwegia"; 
		$country[165]="Pulau Norfolk";
		
		$country[166]="Oman"; 
		$country[167]="Ossetia Selatan";
		
		$country[168]="Pakistan"; 
		$country[169]="Palau"; 
		$country[170]="Otoritas Nasional Palestina: Tepi Barat dan Jalur Gaza"; 
		$country[171]="Panama"; 
		$country[172]="Pantai Gading"; 
		$country[173]="Papua Nugini"; 
		$country[174]="Paraguay"; 
		$country[175]="Perancis"; 
		$country[176]="Peru"; 
		$country[177]="Polandia"; 
		$country[178]="Polinesia Perancis"; 
		$country[179]="Portugal"; 
		$country[180]="Puerto Riko"; 
		$country[181]="Pitcairn";
		
		$country[182]="Qatar";
		
		$country[183]="R�union"; 
		$country[184]="Rumania"; 
		$country[185]="Federasi Rusia"; 
		$country[186]="Rwanda";
		
		$country[187]="Sahara Barat"; 
		$country[188]="Saint Helena"; 
		$country[189]="Saint Kitts dan Nevis"; 
		$country[190]="Saint Lucia"; 
		$country[191]="Saint-Pierre dan Miquelon"; 
		$country[192]="Saint Vincent dan Grenadines"; 
		$country[193]="San Marino"; 
		$country[194]="Samoa"; 
		$country[195]="Sao Tome dan Principe"; 
		$country[196]="Selandia Baru"; 
		$country[197]="Senegal"; 
		$country[198]="Serbia"; 
		$country[199]="Seychelles"; 
		$country[200]="Sierra Leone"; 
		$country[201]="Singapura"; 
		$country[202]="Siprus"; 
		$country[203]="Republik Turki Siprus Utara"; 
		$country[204]="Skotlandia (lihat Britania Raya)"; 
		$country[205]="Slowakia"; 
		$country[206]="Slovenia"; 
		$country[207]="Solomon"; 
		$country[208]="Somalia"; 
		$country[210]="Somaliland"; 
		$country[211]="Spanyol"; 
		$country[212]="Sri Lanka"; 
		$country[213]="Sudan"; 
		$country[214]="Suriah"; 
		$country[215]="Suriname"; 
		$country[216]="Svalbard"; 
		$country[217]="Swaziland"; 
		$country[218]="Swedia"; 
		$country[219]="Swiss";
		
		$country[220]="Taiwan (lihat Republik China)"; 
		$country[221]="Tajikistan"; 
		$country[222]="Tanjung Verde"; 
		$country[223]="Tanzania"; 
		$country[224]="Tepi Barat (lihat Palestina)"; 
		$country[225]="Thailand"; 
		$country[226]="Timor Timur"; 
		$country[227]="Republik Rakyat Tiongkok (RRT)"; 
		$country[228]="Togo"; 
		$country[229]="Tokelau"; 
		$country[230]="Tonga"; 
		$country[231]="Transnistria"; 
		$country[232]="Tristan da Cunha"; 
		$country[233]="Trinidad dan Tobago";
		$country[234]="Tunisia"; 
		$country[235]="Turki"; 
		$country[236]="Turkmenistan"; 
		$country[237]="Tuvalu"; 
		$country[238]="Kepulauan Turks dan Caicos";
		
		$country[239]="Uganda"; 
		$country[240]="Ukraina"; 
		$country[241]="Uni Emirat Arab"; 
		$country[242]="Uruguay"; 
		$country[243]="Uzbekistan";
		
		$country[244]="Vanuatu"; 
		$country[245]="Vatikan"; 
		$country[246]="Venezuela"; 
		$country[247]="Vietnam"; 
		$country[248]="Kepulauan Virgin Britania Raya"; 
		$country[249]="Kepulauan Virgin Amerika Serikat";
		
		$country[250]="Wales"; 
		$country[251]="Wallis dan Futuna";
		
		$country[252]="Yaman"; 
		$country[253]="Yordania(Jordania)"; 
		$country[254]="Yunani";
		
		$country[255]="Zambia";
		$country[256]="Zimbabwe";
		
		$citizen = "<select name='citizenship' id='citizenship' >";
		$i=0;
		foreach($country as $row) {						
			if($ps->fields['citizenship']==$row) $selected = 'selected';
			elseif($row=='Indonesia') $selected = 'selected';
			else $selected = '';
			$citizen .= "<option value='$row' $selected>$row</option>";
			$i++;
		}
		$citizen .= "</select>";		
		$tpl->assign('VCITIZEN', $citizen);
		
		
		
		
		
		$province[0]="DKI Jakarta";
		$province[1]="Jawa Barat";
		$province[2]="Banten";
		$province[3]="Lainnya";
				
		$prov = "<select name='province' id='province' >";
		$i=0;
		foreach($province as $row_prov) {						
			if($row_prov=='DKI Jakarta') $selected = 'selected';
			else $selected = '';
			$prov .= "<option value='$row_prov' $selected>$row_prov</option>";
			$i++;
		}
		$citizen .= "</select>";		
		$tpl->assign('VPROV', $prov);
/*		$kab = array();
		$kab[0] = $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$kabdef = $this->get_var('hub_pegawai',$kab[0]);
        
		$kbpt = "<select name=\"kabupaten\" id=\"kabupaten\" >";		
	
		$i=0;
		foreach($kab as $row => $data){	
			//echo $kab[$i]."==".$rs->fields['kabupaten']."<br>";
			if($kabdef==$rs->fields['kabupaten']){
				$kbpt.="<option value=\"".$kab[$i]."\" selected >".$kab[$i]."</option>";				
			}
			else{
				$kbpt.="<option value=\"".$kab[$i]."\" >".$kab[$i]."</option>";
			}
	      		$i++;
	      	}
	      	$kbpt .= "</select>";
			
			
			
					$on_ch ="window.location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&reload=yes";
		$on_ch.="&kec_id=".$this->get_var('kec_id');
		echo "$this->get_var('kec_id')";
		$sql_cb = "select kecamatan,kec_id from kecamatan order by kecamatan";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('kec_id',$this->get_var('kec_id',$kec_id),true,false,0,'class="textbox" onChange="'.$on_ch.'"');	
		
		
		//'class="textbox" onChange="'.$on_ch.'"'.$disabled_jamin.''
			
*/				
		//$kecamatan = $rs->fields['kecamatan'];

		//LIST KARYAWAN RS
		 $sql = "select a.name_real, a.pid
			from person a, emp b
			where (a.is_emp='t' OR a.is_doctor='t' OR a.is_nurse='t') AND a.pid = b.pid AND b.is_discharged = 'f'
			ORDER BY lower(a.name_real)";
    	$rs_dok = $base->dbQuery($sql);
    	$tpl->assign('VAN_DR',$rs_dok->getMenu2('karyawan_rumah_sakit', $this->get_var('karyawan_rumah_sakit', $ps->fields['karyawan_rumah_sakit']), true, false,0,'class="textbox" onChange="cek_piutang();" id="karyawan_rs"'));
		//LIST KARYAWA RS

		$sql_cb = "select kecamatan,kecamatan from kecamatan order by kecamatan";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('kecamatan',$this->get_var('kecamatan',$kecamatan),true,false,0,'class="textbox" onChange="_reload()"');				
		
		$tpl->assign(array(
			'KEC' =>  $cmb,
			'Kecamatan' => 'Kecamatan'
		));
		
		$kecamatan=$_REQUEST['kecamatan'];
			
		if ($kecamatan !='')
		{
			
				if ($kecamatan =='Dalam Negeri' || $kecamatan =='Luar Negeri')
				{
					$tpl->assign(array(
						'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
						'inp_zip_code_ktp' =>  '<input name="zip_code_ktp" type="text" id="zip_code_ktp" value="{zip_code_ktp}" maxlength="7"> ',
            'zip_code_contact' =>  '<input name="contact_zip" type="text" id="contact_zip" value="{VCONTACT_ZIP}" maxlength="7"> ',
					));				
				}
				else
				{			
					$sql_kab = "select p.kode_pos, p.kode_pos from kode_pos p
								left join kecamatan k ON (k.kab_id=p.kab_id)
								where k.kecamatan='$kecamatan'";
					
					$rs_sql_kab = $base->dbquery($sql_kab);
					$kodepos = $rs_sql_kab->getmenu2('addr_zip',$this->get_var('addr_zip',$kodepos),true,false,0,'class="textbox"');

					$rs_sql_kab = $base->dbquery($sql_kab);
					$kodepos_ktp = $rs_sql_kab->getmenu2('zip_code_ktp',$this->get_var('zip_code_ktp',$kodepos),true,false,0,'class="textbox"');

          $rs_sql_kab = $base->dbquery($sql_kab);
          $kodepos_contact = $rs_sql_kab->getmenu2('contact_zip',$this->get_var('contact_zip',$kodepos),true,false,0,'class="textbox"');
			
					$tpl->assign(array(
						'VADDR_ZIPP' =>  $kodepos,
						'inp_zip_code_ktp' =>  $kodepos_ktp,
						'zip_code_contact' => $kodepos_contact,
					));		
				}		

        $tpl->assign(array(
            'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
            'inp_zip_code_ktp' =>  '<input name="zip_code_ktp" type="text" id="zip_code_ktp" value="{zip_code_ktp}" maxlength="7"> ',
            'zip_code_contact' =>  '<input name="contact_zip" type="text" id="contact_zip" value="{VCONTACT_ZIP}" maxlength="7"> ',
          ));
		
		}
		else
		{
					$tpl->assign(array(
					'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
					'inp_zip_code_ktp' =>  '<input name="zip_code_ktp" type="text"  id="zip_code_ktp" value="{zip_code_ktp}" maxlength="7" placeholder="(Sesuai KTP/ID Card)"> ',
          'zip_code_contact' =>  '<input name="contact_zip" type="text" id="contact_zip" value="{VCONTACT_ZIP}" maxlength="7"> ',
					));
		}	
		
		// Relationship untuk patient
		$c_rel[0]='';
		$c_rel[1]=$base->getLang('Ibu');
		$c_rel[2]=$base->getLang('Ayah');
		$c_rel[3]=$base->getLang('Suami');
		$c_rel[4]=$base->getLang('Istri');
		$c_rel[5]=$base->getLang('Saudara Kandung Laki-laki');
		$c_rel[6]=$base->getLang('Saudara Kandung Perempuan');
		$c_rel[8]=$base->getLang('Anak');
		$c_rel[7]=$base->getLang('Lainnya');
		
		$cont_rel = "<select name='contact_relation' id='contact_relation' >";
		$i=0;
		foreach($c_rel as $data) {		
            if($data==$this->get_var('contact_relation', ($peid != '0' ? $data_mobile_cp_hubungan : $ps->fields['contact_relation']))){
                $cont_rel .= "<option value='$data' selected='true'>$data</option>";
			}else{
                $cont_rel .= "<option value='$data' >$data</option>";
			}
			$i++;
		}
		$cont_rel .= "</select>";		
		$tpl->assign('VCONTACTRELATION', $cont_rel);
		
		
		// Relationship untuk patient guarantor
		$c_g_rel[0]=$base->getLang('Ibu');
		$c_g_rel[1]=$base->getLang('Ayah');
		$c_g_rel[2]=$base->getLang('Suami');
		$c_g_rel[3]=$base->getLang('Istri');
		$c_g_rel[4]=$base->getLang('Saudara Kandung Laki-laki');
		$c_g_rel[5]=$base->getLang('Saudara Kandung Perempuan');
		$c_g_rel[8]=$base->getLang('Anak');
		$c_g_rel[6]=$base->getLang('Lainnya');		
		$cont_g_rel = "<select name='hub_pegawai' id='hub_pegawai' >";
		$i=0;
		foreach($c_g_rel as $data2) {						
			$cont_g_rel .= "<option value='$data2' >$data2</option>";
			$i++;
		}
		$cont_g_rel .= "</select>";
		
		$sqh = "
			select '".$base->getLang('Ayah')."', 'Ayah' as id union
			select '".$base->getLang('Ibu')."', 'Ibu' as id union
			select '".$base->getLang('Suami')."', 'Suami' as id union
			select '".$base->getLang('Istri')."', 'Istri' as id union
			select '".$base->getLang('Anak')."', 'Anak' as id union
			select '".$base->getLang('Anak Pertama')."', 'Anak Pertama' as id union
			select '".$base->getLang('Anak Kedua')."', 'Anak Kedua' as id union
			select '".$base->getLang('Anak Ketiga')."', 'Anak Ketiga' as id union
			select '".$base->getLang('Saudara Kandung Laki-laki')."', 'Saudara Kandung Laki-laki' as id union
			select '".$base->getLang('Saudara Kandung Perempuan')."', 'Saudara Kandung Perempuan' as id union
			select '".$base->getLang('Lain-Lain')."', 'Lain-Lain' as id			
			order by id desc
			";
		#echo '<pre>'.$sqh.'</pre>';
		$rh = $base->dbQuery($sqh);
		$cont_g_rel = $rh->getMenu2('hub_pegawai', $this->get_var('hub_pegawai', $ps->fields['hub_pegawai']), true, false, 0, 'class="textbox"');
						
		$tpl->assign('VHUBPEG', $cont_g_rel);
		
		//end iwebk 
		
		// $edu = array('Tidak sekolah'=>$base->getlang('Tidak sekolah'),'Belum / Tidak tamat SD'=>$base->getlang('Belum / Tidak tamat SD'),'Tamat SD'=>$base->getlang('SD'),'Tamat SMTP'=>$base->getlang('SMP'),'Tamat SLTA'=>$base->getlang('SMA/SMK'),'Tamat PT'=>$base->getlang('Perguruan Tinggi'));
		// $last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
		// $last_edu .= "<option></option>\r\n";
		// foreach($edu as $id => $name)
		// {
		// 	$sel = ($name == $this->P['last_edu'])?  "SELECTED" :"";
		// 	$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
		// }
		// 	$last_edu .="</select>\r\n";

		$st_name = array (
			'Tidak Menikah'	=> $base->getlang('Tidak Menikah'),
			'Belum Nikah'	=> $base->getlang('Belum Nikah'),
			'Menikah'			=> $base->getlang('Menikah'),
			'Janda'			=> $base->getlang('Janda'),
			'Duda'			=> $base->getlang('Duda')
		);

		foreach($st_name as $name)
		{
			$check = ($name == $this->P['status'])?  "CHECKED" :"";
			$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
		}

			$on_ch = "_reload();";
		    
			$res_firm = $base->dbQuery("
										SELECT a.ifirm_name, a.ifirm_id 
										FROM insurance_firm a,firm_type b 
										WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  
                                        AND a.ftid=b.ftid  
                                        AND a.end_date >= now() 
                                        ORDER BY LOWER(a.ifirm_name) 
										");

        	$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id', $ps->fields['ifirm_id']),
                                    true, false, 0, 'onChange="'.$on_ch.'"');

			if($this->get_var('ifirm_id', $ps->fields['ifirm_id'])!=''){
				$ifirm_bpjs 		= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
				$arr_ifirm_bpjs	= explode(",",$ifirm_bpjs);
				
				if(in_array($this->get_var('ifirm_id'),$arr_ifirm_bpjs)) {
					$disp_btn_bpjs = "";
				} else {
					$disp_btn_bpjs = "display:none;";
				}
				
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              				FROM insurance_firm a,firm_type b
              				WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
                            AND a.end_date >= now() 
              				AND a.parent_firm='".$this->get_var('ifirm_id', $ps->fields['ifirm_id'])."'ORDER BY a.ifirm_name");
          				$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member', $ps->fields['firm_member']),
              				true, false, 0, '');
          				$dis_jamin='';
        	}
        	else
        	{
        		$cbo_firm1 = '<select name="firm_member"> <option></option> </select>';
        	}


    		$sqa = "select name_area, aid 
            		from area where level=2 
            		order by name_area";
    		$ra = $base->dbQuery($sqa);
    		$vkel = $ra->getMenu2('aid',$this->get_var('aid', 0),true,false,0,'class="textbox" onChange="search_area(this);"');
    		$sqa2 = "select a.aid as id_kel ,a.name_area as kelurahan, a.zip_code
                  	, b.ref_aid as id_kec, b.name_area as kecamatan
             		from area a, area b
             		where b.aid=a.ref_aid and a.aid=".$this->get_var('aid', 0);
    		$ra2 = $base->dbQuery($sqa2);
   
    		if($ra2->fields['id_kec'] == '') $ra2->fields['id_kec'] = 0;
    		else $ra2->fields['id_kec'] = $ra2->fields['id_kec'];
    		$sqa3 = "select a.ref_aid as id_kab, a.name_area as kabupaten 
             			from area a 
             			where a.aid=".$ra2->fields['id_kec'];
    		$ra3 = $base->dbQuery($sqa3);

	    // 	$sqp = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, 'K01' as kd_kerjaan UNION 
	    // 	    	select '".$base->getLang('Akademik/Pengajar')."' as job, 'K02' as kd_kerjaan UNION					
					// select '".$base->getLang('Ibu Rumah Tangga')."' as job, 'K11' as kd_kerjaan UNION 
		   //  	select '".$base->getLang('Karyawan Swasta')."' as job, 'K03' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Tidak Bekerja')."' as job, 'K09' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Lain-Lain')."' as job, 'K10' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Pemerintahan/Militer')."' as job, 'K05' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Karyawan BUMN')."' as job, 'K08' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Profesional(dokter, pengacara, dll)')."' as job, 'K07' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Pensiunan')."' as job, 'K06' as kd_kerjaan UNION
		   //  	select '".$base->getLang('Wiraswasta')."' as job, 'K04' as kd_kerjaan				
		   //  	ORDER BY job";
    		//pekerjaan dari masterdata

    		if ($peid) {
    			$id_job_mobile = $base->dbGetOne("SELECT id_job FROM pekerjaan WHERE lower(pekerjaan) = lower('".$data_mobile_job."')");
    		}else{
    			$id_job_mobile = 0;
    		}

    		$sqp = "SELECT pekerjaan, id_job from pekerjaan where is_status = 't' order by pekerjaan asc";
    		$rp = $base->dbQuery($sqp);
    		$vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan', ($peid != 0 ? $id_job_mobile : $job)),true,false,0,'class="textbox"');

    		//last edu dari masterdata
    		$sqlast_edu = "SELECT pendidikan, id_pendidikan from pendidikan where is_status = 't' order by pendidikan asc";
    		$rlast_edu = $base->dbQuery($sqlast_edu);
    		$last_edu = $rlast_edu->getMenu2('kd_last_edu',$this->get_var('kd_last_edu', $id_pendidikan),true,false,0,'class="textbox"');
			

    
		$ol = $this->get_var('ol','no');
        
        if ($this->get_var("odc")=="yes")
        {
            $odc = "yes";
        }

        // s: blacklist status
        $sqb = "SELECT bsname, bsid FROM blacklist_status ORDER BY UPPER(bsname)";
    	$rb = $base->dbQuery($sqb);
    	$blacklist_status = $rb->getMenu2('bsid',$this->get_var('bsid', $ps->fields['bsid']),true,false,0,' class="textbox" id="bsid"');

    	$tpl->assign(array(
            'VCHECK_BLACKLIST_T' =>  $ps->fields['is_blacklist'] == 't' ? 'checked' : '',
            'VCHECK_BLACKLIST_F' =>  $ps->fields['is_blacklist'] != 't' ? 'checked' : '',
            'VSTATUSBLACKLIST' => $blacklist_status,
        ));
        // e: blacklist status

        //BEGIN :: Fitur upload foto untuk BPJS FRISTA
		$data = json_decode($ps->fields['list_photo']);
		if (count($data) > 0) {
			$list_photo = count($data)." File Photo, Telah tersimpan di sistem";
		}
		//END :: Fitur upload foto untuk BPJS FRISTA

        // config webcam
        $confwebcam = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'active_webcam'");

    	$tpl->assign(array(
			'disp_rmv1' => ($ps->fields['photo']=='') ? 'none' : '',
			'disp_rmv2' => ($ps->fields['ktp_capture']=='') ? 'none' : '',
		));		

		$ptrid = $this->get_var('ptrid', '', 'int');
		if ($ptrid) {
			$sql_triase = "SELECT * FROM patient_triase WHERE ptrid = ".$ptrid;
			$rs_triase = $base->dbquery($sql_triase);
		}

		$tpl->assign(array(
			'ACTIVEWEBCAM' => strtolower($confwebcam),
			'dis_btn_bpjs'	=> $disp_btn_bpjs,

			'bg_a' => $ps->fields['blood_group'] == 'A' ? 'selected' : '',
			'bg_b' => $ps->fields['blood_group'] == 'B' ? 'selected' : '',
			'bg_ab' => $ps->fields['blood_group'] == 'AB' ? 'selected' : '',
			'bg_o' => $ps->fields['blood_group'] == 'O' ? 'selected' : '',

			'title_tn' => $this->get_var('title2',$ps->fields['title'],'txt') == 'Tn.' ? 'selected' : '',
			'title_ny' => $this->get_var('title2',$ps->fields['title'],'txt') == 'Ny.' ? 'selected' : '',
			'title_nn' => $this->get_var('title2',$ps->fields['title'],'txt') == 'Nn.' ? 'selected' : '',
			'title_an' => $this->get_var('title2',$ps->fields['title'],'txt') == 'An.' ? 'selected' : '',
			'title_by' => $this->get_var('title2',$ps->fields['title'],'txt') == 'By.' ? 'selected' : '',
			
            'SID'=>MYSID,
			'OL'					=>	$ol,
            'ODC' => $odc,
			'Person registration'  => $base->getLang('Form Identitas Pasien Baru'),
			'DATENOW'	=> date('d M Y',time()),
			'TIMENOW' => date('H:m',time()),					
			'VTITLE' => $this->get_var('title2', $ps->fields['title']),
            //icep
            'CHKTIT1'	=> ($this->P['title2']=='Tn.') ? 'checked="checked"' : '',
			'CHKTIT2'	=> ($this->P['title2']=='Ny.') ? 'checked="checked"' : '',
			'CHKTIT3'	=> ($this->P['title2']=='Nn.') ? 'checked="checked"' : '',
			'CHKTIT4'	=> ($this->P['title2']=='An.') ? 'checked="checked"' : '',
			'CHKTIT5'	=> ($this->P['title2']=='By.') ? 'checked="checked"' : '',
            //end icep
            
			'VDISB' => $disb,
			'VNAME_FAMILY' => $this->get_var('name_family', $ps->fields['name_family']),
			'VNAME_REAL' => $ptrid ? $rs_triase->fields['name_real'] : $this->get_var('name_real', $ps->fields['name_real']),
			'VNAME_MARGA'  => $this->get_var('name_marga', $ps->fields['name_marga']),
			'VWORKPLACE' => $this->get_var('workplace', $ps->fields['workplace']),
			'VSATUSEHAT_NAMA' => $this->get_var('satusehat_nama', $ps->fields['satusehat_nama']),
			'SEX_CHECKED' => ($this->get_var('sex',$ps->fields['sex'])=='') ? 'selected':'',
			'MALE_CHECKED' => ($this->get_var('sex',$ps->fields['sex'])=='m') ? 'selected':'',
			'FEMALE_CHECKED' => ($this->get_var('sex',$ps->fields['sex'])=='f') ? 'selected':'',

			'STATUS_CHECKED' => ($this->get_var('status',$ps->fields['status'])=='') ? 'selected':'',
			'TIDAK_MENIKAH_CHECKED' => ($this->get_var('status',($peid != 0 ? $data_mobile_status : $ps->fields['status']))=='Tidak Menikah') ? 'selected':'',
			'BELUM_NIKAH_CHECKED' => ($this->get_var('status',($peid != 0 ? $data_mobile_status : ($ps->fields['status'] ?: 'Belum Nikah')))=='Belum Nikah') ? 'selected':'',
			'NIKAH_CHECKED' => ($this->get_var('status',($peid != 0 ? $data_mobile_status : $ps->fields['status']))=='Menikah') ? 'selected':'',
			'JANDA_CHECKED' => ($this->get_var('status',($peid != 0 ? $data_mobile_status : $ps->fields['status']))=='Janda') ? 'selected':'',
			'DUDA_CHECKED' => ($this->get_var('status',($peid != 0 ? $data_mobile_status : $ps->fields['status']))=='Duda') ? 'selected':'',

			'RELIGION_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='') ? 'selected':'',
			'ISLAM_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='islam') ? 'selected':'',
			'KRISTEN_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='kristen') ? 'selected':'',
			'KATHOLIK_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='katholik') ? 'selected':'',
			'BUDHA_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='budha') ? 'selected':'',
			'HINDU_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='hindu') ? 'selected':'',
			'KEPERCAYAAN_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='kepercayaan') ? 'selected':'',
			'KONGHUCU_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='konghucu') ? 'selected':'',
			'LAIN_CHECKED' => ($this->get_var('religion',($peid != 0 ? $data_mobile_agama : $ps->fields['religion']))=='lain2') ? 'selected':'',
			
			'CHK_RELIGION_1'	=> ($this->get_var('religion')=='islam') ? 'checked':'',
			'CHK_RELIGION_2'	=> ($this->get_var('religion')=='kristen') ? 'checked':'',
			'CHK_RELIGION_3'	=> ($this->get_var('religion')=='katholik') ? 'checked':'',
			'CHK_RELIGION_4'	=> ($this->get_var('religion')=='budha') ? 'checked':'',
			'CHK_RELIGION_5'	=> ($this->get_var('religion')=='hindu') ? 'checked':'',
			'CHK_RELIGION_6'	=> ($this->get_var('religion')=='kepercayaan') ? 'checked':'',
			'CHK_RELIGION_7'	=> ($this->get_var('religion')=='lain2') ? 'checked':'',
			'CHK_RELIGION_8'	=> ($this->get_var('religion')=='konghucu') ? 'checked':'',
			//'VBIRTH_PLACE' => $this->get_var('birth_place'),
			//'VBIRTH_PLACE' => $this->get_var('birth_place', $base->dbgetone("SELECT data FROM configs WHERE confname='city' ")),
            'VBIRTH_PLACE' => $this->get_var('birth_place', $ps->fields['birth_place']),
			'VDATE_BIRTH' => $this->get_var('date_birth', $ps->fields['date_birth']),					
		  	
            'BYEAR'     => $this->get_var('byear', $byear),
		  	#'OPT_DATE'  => $d->get_combo_option_date($this->get_var('bdate')),
		  	#'OPT_MONTH'  => $d->get_combo_option_month($this->get_var('bmonth')),
			'BDATE'  => $this->get_var('bdate', $bdate),
		  	'BMONTH'  => $this->get_var('bmonth', $bmonth),
            
			'UM'		=> $this->get_var('umur'),
			'VADDR_STR' => $this->get_var('addr_str', $ps->fields['addr_str']),
			'VADDR_STR1' => $this->get_var('addr_str1', ($peid != '0' ? $data_mobile_alamatdom : $ps->fields['addr_str1'])),
			'VADDR_CITY' => $this->get_var('addr_city', $ps->fields['addr_city']),
			'VADDR_ZIP' => $this->get_var('addr_zip', $ps->fields['addr_zip']),
			'VKELURAHAN' => $this->get_var('kelurahan', ($ps->fields['kelurahan'] ? $ps->fields['kelurahan'] : $ra2->fields['kelurahan'])),
			'VKEL'       => $vkel,
			'VKECAMATAN' => $this->get_var('kecamatan', ($ps->fields['kecamatan'] ? $ps->fields['kecamatan'] : $ra2->fields['kecamatan'])),
			'VKABUPATEN' => $this->get_var('kabupaten', ($ps->fields['kabupaten'] ? $ps->fields['kabupaten'] : $ra2->fields['kabupaten'])),
			'VPROVINSI' => $this->get_var('province', $ps->fields['addr_province']),
			'VALMT_KANTOR' => $this->get_var('off_addr', $ps->fields['office_addr']),
			
			'VO_ADDR_STR' => $this->get_var('o_addr_str', $ps->fields['o_addr_str']),
			'VO_PH_CODE' => $this->get_var('o_ph_code', $ps->fields['']),
			'VO_PH_NR' => $this->get_var('o_ph_nr'),
			
			'VC_ADDR_STR' => $this->get_var('c_addr'),
			'VC_ADDR_CITY' => $this->get_var('c_addr_city'),
			'VC_ADDR_ZIP' => $this->get_var('c_zip'),
			'VC_KELURAHAN' => $this->get_var('c_kelurahan', $ra2->fields['c_kelurahan']),
			'VC_KEL'       => $vkel,
			'VC_KECAMATAN' => $ra2->fields['c_kecamatan'],
			'VC_KABUPATEN' => $ra3->fields['c_kabupaten'],
			'VC_ADDR_PROV' => $this->get_var('c_addr_prov'),
			'VC_PH_CODE' => $this->get_var('c_ph_code'),
			'VC_PH_NR' => $this->get_var('c_ph_nr'),
			
			'VC_MOBILE_NR' => $this->get_var('c_mobile_nr'),
			'KAB'					=> $kbpt,
			
			
			'VSTATUS' => $status,
			'VETHNIC_ORIG' => $this->get_var('ethnic_orig'),
			'VCITIZENSHIP' => $this->get_var('citizenship'),
			'VJOB'     => $this->get_var('job'),
			'VCOMPANY_NAME' => $this->get_var('workplace', $ps->fields['workplace']),
			'VK'		=> $vk,
			'VPH_CODE' => $this->get_var('ph_code', $ps->fields['ph_code']),
			'VPH_NR' => $this->get_var('ph_nr', $ps->fields['ph_nr']),
			'VPH_CODE2' => $this->get_var('ph_code2'),
			'VPH_NR2' => $this->get_var('ph_nr2'),
			'VPH_CODE3' => $this->get_var('ph_code3'),
			'VPH_NR3' => $this->get_var('ph_nr3'),						
			'VOPH_CODE' => $this->get_var('oph_code', $ps->fields['office_ph_code']),
			'VOPH_NR' => $this->get_var('oph_nr', $ps->fields['office_ph_nr']),
			'VMOBILE_NR' => $this->get_var('mobile_nr'),
			'VMOBILE_NR1' => $this->get_var('mobile_nr1', $ps->fields['mobile_nr1']),
			'VCHK_nomor_1' => $this->get_var('nomor_1', $ps->fields['nomor_1']) == 't' ? 'checked' : '' , //NEW RHX
			'VCHK_nomor_2' => $this->get_var('nomor_2', $ps->fields['nomor_2']) == 't' ? 'checked' : '' , //NEW RHX
			'VWORKPLACE'	=> $this->get_var('workplace'),
			'VOFF_ADDR' => $this->get_var('off_addr'),
			'VFAX_CODE' => $this->get_var('fax_code'),
			'VFAX_NR' => $this->get_var('fax_nr'),
			'VEMAIL' => $this->get_var('email', $ps->fields['email']),
			'VLAST_EDU' => $last_edu,
			'VETHNIC' => $this->get_var('ethnic'),
			'VOTHER_ID' => $this->get_var('other_id'),
			'VOTHER_IDNR' => $this->get_var('other_idnr'),
			'VNAT_IDNR' => $ptrid ? $rs_triase->fields['nik'] : $this->get_var('nat_idnr', $ps->fields['nat_id_nr']),
			'VRELIGION' => $this->get_var('religion'),
			'VGUARANTOR' => $this->get_var('guarantor'),
			'VBLOOD_GROUP' => $this->get_var('blood_group', $ps->fields['blood_group']),
			'VALERGY' => $this->get_var('alergy', $ps->fields['alergy']),
			'suku' => $this->get_var('suku', $ps->fields['suku']),
			'VCONTACT_PERSON' => $this->get_var('contact_person', ($peid != '0' ? $data_mobile_cp : $ps->fields['contact_person'])),
			'VCONTACT_RELATION' => $this->get_var('contact_relation'),
			'VCONTACT_ADDR' => $this->get_var('contact_addr', $ps->fields['contact_addr']),
			'VCONTACT_CITY' => $this->get_var('contact_city', $ps->fields['contact_city']),
			'VCONTACT_ZIP' => $this->get_var('contact_zip', $ps->fields['contact_zip']),
			'VCONTACT_KELURAHAN' => $this->get_var('contact_kelurahan', $ps->fields['contact_kelurahan']),
			'VCONTACT_KECAMATAN' => $this->get_var('contact_kecamatan', $ps->fields['contact_kecamatan']),
			'VCONTACT_KABUPATEN' => $this->get_var('contact_kabupaten', $ps->fields['contact_kabupaten']),
			'VCONTACT_PROV' => $this->get_var('contact_prov', $ps->fields['contact_province']),
			'VCONTACT_PHCODE' => $this->get_var('contact_phcode', $ps->fields['contact_ph_code']),
			'VCONTACT_PHNR' => $this->get_var('contact_phnr', $ps->fields['contact_ph_nr']),
			'VCONTACT_MOBILENR' => $this->get_var('contact_mobilenr', ($peid != '0' ? $data_mobile_cp_telepon : $ps->fields['contact_mobile_nr'])),
			'VPID' => $this->get_var('pid', $ps->fields['pid']),
			'VPENJAMIN' => $cbo_firm,
			'VPENJAMIN_A'=>$cbo_firm1,
			'VDISJAMIN'=>$dis_jamin,
			'DISP'			=> ($this->get_var('ifirm_id')=='') ? 'none' : '',
			'VBAGIAN'  =>$this->get_var('bagian', $ps->fields['bagian']),
			'VGROUP'=>$this->get_var('subgroup', $ps->fields['subgroup']),
			'VNOPEG'=>$this->get_var('nopeg', $ps->fields['nopeg']),
			'VNAMAPEG'=>$this->get_var('nama_pegawai', $ps->fields['nama_pegawai']),
			//'VHUBPEG'=>$this->get_var('hub_pegawai'),
			'REGISTRASI'	=> $base->getLang('PENJAMIN'),
			'VPEID' => $this->get_var('peid'),
			'VWHOAMI' => $this->get_var('user_id'),
			'VVIP_POSITION' => $this->get_var('vip_position', $ps->fields['vip_position']),
			
			'VKD_KERJAAN'	=> $this->get_var('kd_kerjaan'),
			'VNO_KTP'			=> $this->get_var('no_ktp'),
			'VKAMPUNG'		=> $this->get_var('kampung'),
			'VRT'					=> $this->get_var('rt'),
			'VRW'					=> $this->get_var('rw'),
			'VAYAH'				=> $this->get_var('ayah', $ps->fields['ayah']),
			'VIBU'				=> $this->get_var('ibu', $ps->fields['ibu']),
			'VSUTRI'			=> $this->get_var('sutri', $ps->fields['sutri']),
			'VKERJA_AYAH'	=> $this->get_var('kerja_ayah', $ps->fields['kerja_ayah']),
			'VKERJA_IBU'	=> $this->get_var('kerja_ibu', $ps->fields['kerja_ibu']),
			'VKERJA_SUTRI'	=> $this->get_var('kerja_sutri', $ps->fields['kerja_sutri']),
			
			'VNAME_NICK'	=> $this->get_var('name_nick'),
			'Harap_memilih_jenis_kelamin'=>$base->getLang('Please select sex'),
			'SIMPAN'=>$base->getLang('Simpan'),
//ADD 3-1-2012
            'Cari'            => $base->getLang('Cari'),            
            'VOLD_RM' => $this->get_var('old_rm', $ps->fields['old_rm']), //add icep
            'VSUTRI_NAT_IDNR' => $this->get_var('sutri_nat_idnr', $ps->fields['sutri_nat_id_nr']),
			'VOID' =>$this->get_var('poid'),

			// ALAMAT KTP
			'addr_ktp' => $this->get_var('addr_ktp', $ps->fields['addr_ktp']),
			'kelurahan_ktp' => $this->get_var('kelurahan_ktp', $ps->fields['kelurahan_ktp']),
			'kecamatan_ktp' => $this->get_var('kecamatan_ktp', $ps->fields['kecamatan_ktp']),
			'kabupaten_ktp' => $this->get_var('kabupaten_ktp', $ps->fields['kabupaten_ktp']),
			'province_ktp' => $this->get_var('province_ktp', ( $ps->fields['province_ktp'] ? $ps->fields['province_ktp'] : strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'")))),
			'zip_code_ktp' => $this->get_var('zip_code_ktp', $ps->fields['zip_code_ktp']),
			'rt_ktp' => $this->get_var('rt_ktp', $ps->fields['rt_ktp']),
			'rw_ktp' => $this->get_var('rw_ktp', $ps->fields['rw_ktp']),
			'ph_code_ktp' => $this->get_var('ph_code_ktp', $ps->fields['ph_code_ktp']),
			'ph_nr_ktp' => $this->get_var('ph_nr_ktp', $ps->fields['ph_nr_ktp']),
			'ket_blacklist' => $this->get_var('ket_blacklist', $ps->fields['ket_blacklist']),

			'name_nick' => $this->get_var('name_nick', $ps->fields['name_nick']),

			'TV_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Tv") != '') ? 'checked':'',
			'MAJALAH_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Majalah") != '') ? 'checked':'',
			'KORAN_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Koran") != '') ? 'checked':'',
			'INTERNET_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Internet") != '') ? 'checked':'',
			'RADIO_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Radio") != '') ? 'checked':'',
			'SPANDUK_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Spanduk") != '') ? 'checked':'',
			'SEMINAR_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Seminar") != '') ? 'checked':'',
			'EVENT_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Event") != '') ? 'checked':'',
			'SMS_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"SMS / Email Blast") != '') ? 'checked':'',
			'REFERENSI_TEMAN_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Referensi Teman / Kerabat") != '') ? 'checked':'',
			'REFERENSI_DOKTER_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Referensi Dokter") != '') ? 'checked':'',
			'LAIN_CHECKED' => (strpos($ps->fields['get_information_this_hospital'],"Lain-lain") != '') ? 'checked':'',

			'photo_capture' => $this->get_var('photo_capture', $ps->fields['photo']),
			'ktp_capture' => $this->get_var('ktp_capture', $ps->fields['file_ktp']),

			// ASURANSI
			'VCHECK_PT_UMUM' => $this->get_var('ifirm_id', $ps->fields['ifirm_id']) > 0 ? '' : 'checked',
			'VCHECK_PT_PERUSAHAAN' => $this->get_var('ifirm_id', $ps->fields['ifirm_id']) > 0 ? 'checked' : '',
			'VNO_SJP'			=> $this->get_var('no_sjp'),
			'VTGLSEP'			=> $this->get_var('tgl_sep'),

			'VCONTACT_EMAIL' => $this->get_var('contact_email', $ps->fields['contact_email']),
			'VIHS_PASIEN' => $this->get_var('ihs_pasien', $ps->fields['ihs_pasien']),
			// tampilkan foto lama
			'PHOTOLAMA'		=> $ps->fields['photo'] == '' ? '' : 'document.getElementById("webcam").innerHTML = "<img src=\"photo/'.$ps->fields['photo'].'\" width=\"320\" height=\"240\" />"',
			//BEGIN :: Fitur upload foto untuk BPJS FRISTA
			'list_photo' => $list_photo, 
			//END :: Fitur upload foto untuk BPJS FRISTA

			'primary_pid' => $this->get_var('primary_pid', $ps->fields['primary_pid']), // konsolidasi

			'ptrid'		=> $ptrid,
		));
		
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		


		// shortcut data verif
		if ($this->get_var("daftarlink") == 'pj') {
			$disp_verif = "";
		}else{
			$disp_verif = "none";
		}
		$tpl->assign('disp_verif', $disp_verif);
		$tpl->assign('data_peid', $this->get_var("peid"));
		$tpl->assign('VPEID', $this->get_var("peid"));
		$tpl->assign('data_vpid', $this->get_var("vpid"));
		// shortcut data verif

    		$this->tpl =& $tpl;
  	}/*}}}*/

  /** act insert / update person */
	function sub_person_register($base)/*{{{*/
	{		
		$photoo=$this->get_var('photo_capture','','text');
		/*
		$ss = $this->P['sex'];
		if ((!$this->P['sex'])){
			$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
			$this->sub_add_person($base);
			return;
		}
	 */
		if($this->S['userdata']->pid == 1){
			//var_dump($_POST);exit;
		}
		#if($this->S['userdata']->pid==1)$base->db->debug=true;
		$base->db->beginTrans();
		$base->dbquery("SELECT confname from configs_rs where confname='pid_baru' FOR UPDATE");
		//$base->dbquery("SELECT pid FROM person FOR UPDATE");

    foreach ($this->P as $k => $v)
      $this->P[$k] = str_replace(array("'", '"'), '', str_replace('\\', '/', $v));
						
		$pid = $this->P['pid'];	

		// B : cv  17-10-2014
		/*
    $is_backup = $this->P['is_backup'];
    $pbid = $this->P['pbid']; 
    $status_backup = $this->P['status_backup'];
    $backup_info = $this->P['backup_info'];
    $from = $this->P['from'];
    
    if($this->P['name_real_new']!='') $this->P['name_real'] = trim($this->P['name_real_new']);
    if($this->P['name_family_new']!='') $this->P['name_family'] = trim($this->P['name_family_new']);
    LoadClass("modules.rekam_medis.backup_rm"); // load file backup_rm.inc.php
    $backup_rm = new backup_rm($base,'_dummy');
        
    if($pid != '' && $is_backup == 't')
    {
			//cek dulu pid nya sudah ada di person_backup belum? kalau sudah ada berarti sudah di backup, proses stop!
			$cekPID_backup = $base->dbgetone("SELECT pid FROM person_backup WHERE pid =".$pid);
			if($cekPID_backup) {
				$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' sudah ada di data backup.');
				echo('<script language="javascript">
								alert(\''.$alert.'\');
							</script>');
				$this->sub_person_edit($base);
				return;
			}

      $ok = $backup_rm->_act_backup_rm($base,$pid,$backup_info);
      if(!$ok) {
				$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' gagal di backup.');
				echo('<script language="javascript">
								alert(\''.$alert.'\');
							</script>');
				$this->sub_person_edit($base);
				return;
      }
    }
    */		
    // E : cv
    $record = $this->_fill_record_from_db();
	//die("masuk sini");
    //B: mobile_jknv2_new
    $cek_nik = $this->sub_cek_nik($base, $this->P['nat_idnr'], 't', $pid);
    if($cek_nik['code'] != 200){
			$base->db->rollbackTrans();
			$this->page_msg = "NIK ".$this->P['nat_idnr']." sudah digunakan oleh pasien :<br>".$cek_nik['msg'];
			echo "<script>alert('NIK ".$this->P['nat_idnr']." sudah digunakan oleh pasien : ".$cek_nik['msg']." ')</script>";
			$this->sub_add_person($base);
			//echo "<script type='text/javascript'>alert('NIK ".$this->P['nat_idnr']." sudah digunakan oleh pasien :\n".$cek_nik['msg']."');</script>";
			return;
    }
    //E: mobile_jknv2_new

		$use_single_rm  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");

		if ($pid == '')
		{

			if($use_single_rm == 't'){
				$seqpid = @intval($base->dbgetone('SELECT MAX(local_pid) FROM person')) + 1;
			}else{
				$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
			}
			$photo_pid = $seqpid;
						
			//insert

				if($this->P['alergy']!='')
				{
					$datas = array();
					$datas['pid'] = $seqpid;
					$datas['tipe'] = $this->get_var('tipe_alergy','','text');
					$datas['data'] = $this->P['alergy'];
					$datas['severity'] = 3;
					$datas['entry_by'] = $this->S['userdata']->pid;
					$datas['entry_time'] = 'now()';

					$sql_al = "SELECT * FROM patient_alergi where 1=2";
					$ra = $base->dbQuery($sql_al);
					$insert = $base->db->getInsertSQL($ra,$datas);
					$ok = $base->dbQuery($insert);
				}


			$record['pid'] = $seqpid;

			$record['blood_group'] = $this->get_var('blood_group','','text');
			$record['title'] = $this->get_var('title2','','text');

			//unset($record['pid']);
			$record["create_id"] = $_SESSION['userdata']->pid;
			//$record['photo']  = $_FILES['photo']['name'];
			$record['photo'] = $this->get_var('photo_capture','','text');
			$record['file_ktp'] = $this->get_var('ktp_capture','','text');
			$record['job'] = $this->get_var('kd_kerjaan','','text') != '' ? $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = ".$this->get_var('kd_kerjaan','','text')." ") : "";		
			$record['last_education'] = $this->get_var('kd_last_edu','','text') != '' ?  $base->dbGetOne("SELECT pendidikan from pendidikan where id_pendidikan = ".$this->get_var('kd_last_edu','','text')." ") : "";		
			
            // untuk upload
			$files_photo = $_FILES['file_photo'];
		    if (count($files_photo) > 0 && $files_photo['error'] == 0)
		    {
		      $rec_files_photo = $seqpid.'.'.$files_photo['name'];
		      //$record["photo"] = $files_photo['name'];
		      $record["photo"] = $rec_files_photo;
		    }

		    // BEGIN :: Fitur upload foto untuk BPJS FRISTA
		    /*
			$files_photo = $_FILES['file_photo']['tmp_name'];
			$dir_img = $base->kcfg['dir_photo'].'pasien/';
			$ktp = $this->get_var('nat_idnr');
			$filename = $_FILES['file_photo']['name'][0];
			$nama_file = $dir_img.$ktp.'.jpg';
			if (is_file($nama_file))
				$ok_file = @unlink($nama_file);
			else
				$ok_file = true;

			$err = $ok_file ? '' : 'Failed while deleting old file.';
			if (move_uploaded_file($files_photo[0], $nama_file)) {
				echo "File is valid, and was successfully uploaded.\n";
			} else {
				echo "Possible file upload attack!\n";
			}
			$data_img[] = $nama_file;
			$arr_img = json_encode($data_img);
			$record['list_photo'] = $arr_img;
			*/    
		    // END :: Fitur upload foto untuk BPJS FRISTA

			// s: upload scan ktp/sim
			$files_identity_card = $_FILES['file_ktp'];								
		    if (count($files_identity_card) > 0 && $files_identity_card['error'] == 0)
		    {
		      $rec_files_identity_card = $seqpid.'.'.$files_identity_card['name'];
		      //$record["file_ktp"] = $files_identity_card['name'];
		      $record["file_ktp"] = $rec_files_identity_card;
		    }
		    // e: upload scan ktp/sim

		    if ($this->get_var('data_vpid')) {
		    	$data_img = $base->dbGetOne("SELECT images FROM verifikasi_pasien WHERE vpid = ".$this->get_var('data_vpid'));
		    	$arr_img = json_decode($data_img);
		        if ($arr_img) {
				  $target_file = $base->kcfg['basedir'].'ektpmobile/';		        	
		          foreach ($arr_img as $key => $value) {
		            if ($key == 'id_card') {
		              $url_ktp = $value;
		              $ktp = str_replace($target_file, '', $value);
		            }
		            if ($key == 'selfie_img') {
		              $url_selfie = $value;
		              $selfie = str_replace($target_file, '', $value);
		            }
		          }
		        }
		        $record["photo"] = $selfie;
		        $record["file_ktp"] = $ktp;

		        if (copy($url_ktp, $base->kcfg['basedir'].'upload_identity_card/'.$ktp)) {
					true;
				} else {
					echo "Ktp gagal masuk";
				}

				if (copy($url_selfie, $base->kcfg['dir_photo'].''.$selfie)) {
					true;
				} else {
					echo "selfie gagal masuk";
				}

		        // echo "ktp : ".$ktp."<br>";
		        // echo "selfie : ".$selfie."<br>";


		    }

			// KONSOLIDASI
			$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
			if($base->db->debug != true && $use_konsol == 't') {
				if($record['primary_pid'] == '' || $record['primary_pid'] == '0') {
	
					$real_zip_code_ktp = $record['zip_code_ktp'];
					$id_province_ktp = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE lower(provinsi) = '".strtolower($record['province_ktp'])."'");
					$id_kabupaten_ktp = $id_province_ktp ? $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE lower(kabupaten) = '".strtolower($record['kabupaten_ktp'])."' AND prov_id = '".$id_province_ktp."'") : 0;
					$id_kelurahan_ktp = $id_kabupaten_ktp ? $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE lower(kelurahan) = '".strtolower($record['kelurahan_ktp'])."' AND kab_id = '".$id_kabupaten_ktp."'") : 0;
					$record['zip_code_ktp'] = $id_kelurahan_ktp."-".$real_zip_code_ktp."-".$id_kabupaten_ktp;
					
					$real_contact_zip = $record['contact_zip'];
					if($record['contact_zip'] && $record['contact_prov'] && $record['contact_kabupaten'] && $record['contact_kelurahan']) {
					$id_contact_province = $base->dbGetOne("
    SELECT prov_id 
    FROM provinsi 
    WHERE provinsi ILIKE '".$record['contact_prov']."'
");
								
								//if($this->S['userdata']->pid == 1)
						//{
							//echo $id_contact_province;exit;
						//}

						//$id_contact_province = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE provinsi = '".$record['contact_prov']."'");
						$id_contact_kabupaten = $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE kabupaten = '".$record['contact_kabupaten']."' AND prov_id = '".$id_contact_province."'");
						$id_contact_kelurahan = $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE kelurahan = '".$record['contact_kelurahan']."' AND kab_id = '".$id_contact_kabupaten."'");
	
						// kebutuhan data konsol di aplikasi v6 bentuk formatnya harus gini
						$record['contact_zip'] = $id_contact_kelurahan."-".$real_contact_zip."-".$id_contact_kabupaten;
					}
	
	
					LoadClass('modules.konsolidasi');
					$console = new konsolidasi($base);
					$save_console_patient = $console->sub_saveDataPatient($base,'',$record);
					$returnConsole = json_decode($save_console_patient, true);
					
					if($returnConsole['metadata']['code'] != 200) {
						$base->db->rollbackTrans();
						$this->page_msg = $returnConsole['metadata']['message'];
						echo "<script>alert('".$this->page_msg."')</script>";
						$this->sub_add_person($base);
						return;
					}

					$record['primary_pid'] = $returnConsole['response']['pid'];

					
					if($use_single_rm == 't' && @intval($record['primary_pid']) > 0){
						$record['pid'] = $record['primary_pid'];
						$record['local_pid'] = $seqpid;
					}
	
					// balikin lagi ke semula
					$record['zip_code_ktp'] = $real_zip_code_ktp;
					$record['contact_zip'] = $real_contact_zip;
				}
			}
			$record['rt_ktp'] = $this->get_var('rt_ktp','','text');
			$record['rw_ktp'] = $this->get_var('rw_ktp','','text');
			// KONSOLIDASI

			$sql = "SELECT * FROM person WHERE pid = -1";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetInsertSQL($rs, $record);
			/*echo count($files_identity_card) . "<pre>";
			print_r($record);
			echo "</pre>";
			die($newsql);*/
		}
		else
		{
			## s : insert ke table history
			$id_edit = $base->dbGetone("SELECT nextval('person_edit_history_id_edit_seq')");
			$sql_up = "INSERT INTO person_edit_history SELECT pid,name_real,name_family,workplace,date_birth,blood_group,addr_str1,addr_zip,addr_city,kecamatan,kelurahan,kabupaten,addr_province,citizenship,ph_code,ph_nr1,office_ph_code,office_ph_nr,mobile_nr1,office_addr,fax_code,fax_nr,email,civil_status,sex,title,birth_place,last_education,ethnic_orig,other_id,other_id_nr,nat_id_nr,religion,guarantor,alergy,mother_pid,contact_person,contact_pid,contact_relation,contact_addr,contact_zip,contact_city,contact_kecamatan,contact_kelurahan,contact_kabupaten,contact_province,contact_ph_code,contact_ph_nr,contact_mobile_nr,death_date,death_encounter_nr,death_cause,death_cause_code,is_dead,is_emp,is_doctor,is_nurse,status,history,modify_id,modify_time,create_id,create_time,is_del,pin_code,job,name_marga,is_born_here,deposit,ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai,vip_position,kd_kerjaan,no_ktp,ayah,kerja_ayah,ibu,kerja_ibu,sutri,kerja_sutri,rt,rw,kampung,addr_str,ph_nr,mobile_nr,file_status,is_doc_tamu,name_nick,is_break,photo,ttid,is_person_listed,modify_id_listed,modify_time_listed,member_id,member_date,merge_pid,merge_by,status_id,lastvisit_date,merge_note,ph_code2,ph_nr2,ph_code3,ph_nr3,ph_code4,ph_nr4,ph_code5,ph_nr5,time_birth,old_rm,tmid,sutri_nat_id_nr,is_backup,status_backup,pbid,fgid,vip,kd_last_education,suku,karyawan_rumah_sakit,is_pemutihan,user_putih,time_putih,addr_ktp,kelurahan_ktp,kecamatan_ktp,kabupaten_ktp,province_ktp,zip_code_ktp,ph_code_ktp,ph_nr_ktp,get_information_this_hospital,file_ktp,queuing_rules,ptvid,contact_email,'".$this->S['userdata']->pid."','now()', {$id_edit},is_blacklist,bsid FROM person WHERE pid ='".$pid."'";
			$rsp    = $base->dbQuery($sql_up);
			$kd_kerjaan = $this->get_var('kd_kerjaan','','text');
			## e : insert ke table history
			//update		
			$is_edit = true;
			if($kd_kerjaan){
				$pekerjaan = $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = ".$kd_kerjaan." ");
			}else{
				$pekerjaan = '';
			}

			$record['contact_person'] = $this->get_var('contact_person','','text');
			$record['contact_addr'] = $this->get_var('contact_addr','','text');
			$record['contact_zip'] = $this->get_var('contact_zip','','text');
			$record['contact_kabupaten'] = $this->get_var('contact_kabupaten','','text');
			$record['contact_province'] = $this->get_var('contact_prov','','text');
			$record['contact_ph_nr'] = $this->get_var('contact_phnr','','text');
			$record['contact_mobile_nr'] = $this->get_var('contact_mobilenr','','text');
			$record['ayah'] = $this->get_var('ayah','','text');
			$record['kerja_ayah'] = $this->get_var('kerja_ayah','','text');
			$record['ibu'] = $this->get_var('ibu','','text');
			$record['kerja_ibu'] = $this->get_var('kerja_ibu','','text');
			$record['sutri'] = $this->get_var('sutri','','text');		
			$record['kerja_sutri'] = $this->get_var('kerja_sutri','','text');
			$record['job'] = $pekerjaan;		
			$record['last_education'] = $this->get_var('kd_last_edu','','text') != '' ?  $base->dbGetOne("SELECT pendidikan from pendidikan where id_pendidikan = ".$this->get_var('kd_last_edu','','text')." ") : "";		
			$record['rt_ktp'] = $this->get_var('rt_ktp','','text');
			$record['rw_ktp'] = $this->get_var('rw_ktp','','text');

			#$base->db->debug = true;

			// BEGIN :: Fitur upload foto untuk BPJS FRISTA
			/*
			$files_photo = $_FILES['file_photo']['tmp_name'];
			$dir_img = $base->kcfg['dir_photo'].'pasien/';
			$ktp = $this->get_var('nat_idnr');
			$filename = $_FILES['file_photo']['name'][0];
			$nama_file = $dir_img.$ktp.'.jpg';
			if (is_file($nama_file))
				$ok_file = @unlink($nama_file);
			else
				$ok_file = true;

			$err = $ok_file ? '' : 'Failed while deleting old file.';
			print_r($nama_file);
			if (move_uploaded_file($files_photo[0], $nama_file)) {
				echo "File is valid, and was successfully uploaded.\n";
			} else {
				echo "Possible file upload attack!\n";
			}
			$data_img[] = $nama_file;
			$arr_img = json_encode($data_img);
			$record['list_photo'] = $arr_img;
	 		*/
			// END :: Fitur upload foto untuk BPJS FRISTA

			/*if($_FILES['photo']['name']!='')
			{
				$record['photo']  = $_FILES['photo']['name'];
			}*/
			// if($this->get_var('photo_capture') != '')
   //   		 {
        		$record['photo'] = $this->get_var('photo_capture','','text');  
      		 // }

			// if($this->get_var('ktp_capture') != '')
   //   		 {
				$record['file_ktp'] = $this->get_var('ktp_capture','','text');  
      		 // }
             //die('cek');

            // untuk upload
			$files_photo = $_FILES['file_photo'];
		    if (count($files_photo) > 0 && $files_photo['error'] == 0)
		    {
		      $rec_files_photo = $pid.'.'.$files_photo['name'];
		      //$record["photo"] = $files_photo['name'];
		      $record["photo"] = $rec_files_photo;
		    }

			// s: upload scan ktp/sim
			$files_identity_card = $_FILES['file_ktp'];								
		    if (count($files_identity_card) > 0 && $files_identity_card['error'] == 0)
		    {
		      $rec_files_identity_card = $pid.'.'.$files_identity_card['name'];
		      //$record["file_ktp"] = $files_identity_card['name'];
		      $record["file_ktp"] = $rec_files_identity_card;
		    }
		    // e: upload scan ktp/sim

      		 //$this->myprint_r($record);

			// KONSOLIDASI
			$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
		    if($base->db->debug != true && $use_konsol == 't') {
			    //if($this->S['userdata']->pid == 1){
				    //var_dump($_POST);exit;
			    //}
				$real_zip_code_ktp = $record['zip_code_ktp'];
				$id_province_ktp = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE lower(provinsi) = '".strtolower($record['province_ktp'])."'");
				$id_kabupaten_ktp = $id_province_ktp ? $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE lower(kabupaten) = '".strtolower($record['kabupaten_ktp'])."' AND prov_id = '".$id_province_ktp."'") : 0;
				$id_kelurahan_ktp = $id_kabupaten_ktp ? $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE lower(kelurahan) = '".strtolower($record['kelurahan_ktp'])."' AND kab_id = '".$id_kabupaten_ktp."'") : 0;
				$record['zip_code_ktp'] = $id_kelurahan_ktp."-".$real_zip_code_ktp."-".$id_kabupaten_ktp;
				
				$real_contact_zip = $record['contact_zip'];
				if($record['contact_zip'] && $record['contact_prov'] && $record['contact_kabupaten'] && $record['contact_kelurahan']) {
					$id_contact_province = $base->dbGetOne("
    SELECT prov_id 
    FROM provinsi 
    WHERE provinsi ILIKE '%".$record['contact_prov']."%'
");
					//$id_contact_province = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE provinsi = '".$record['contact_prov']."'");
					$id_contact_kabupaten = $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE kabupaten = '".$record['contact_kabupaten']."' AND prov_id = '".$id_contact_province."'");
					$id_contact_kelurahan = $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE kelurahan = '".$record['contact_kelurahan']."' AND kab_id = '".$id_contact_kabupaten."'");

					// kebutuhan data konsol di aplikasi v6 bentuk formatnya harus gini
					$record['contact_zip'] = $id_contact_kelurahan."-".$real_contact_zip."-".$id_contact_kabupaten;
				}


				LoadClass('modules.konsolidasi');
				$console = new konsolidasi($base);
				$save_console_patient = $console->sub_saveDataPatient($base,$record['primary_pid'],$record);
				$returnConsole = json_decode($save_console_patient, true);
				
				if($returnConsole['metadata']['code'] != 200) {
					$base->db->rollbackTrans();
					$this->page_msg = $returnConsole['metadata']['message'];
					echo "<script>alert('".$this->page_msg."')</script>";
					$this->sub_add_person($base);
					return;
				}

				$record['primary_pid'] = $returnConsole['response']['pid'];
				$use_single_rm  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");
				if($use_single_rm == 't'  && @intval($record['primary_pid']) > 0){
					$record['pid'] = $record['primary_pid'];
					$record['local_pid'] = $pid;
				}

				// balikin lagi ke semula
				$record['zip_code_ktp'] = $real_zip_code_ktp;
				$record['contact_zip'] = $real_contact_zip;
			}
			// KONSOLIDASI

			$record['rt_ktp'] = $this->get_var('rt_ktp','','text');
			$record['rw_ktp'] = $this->get_var('rw_ktp','','text');

			$sql = "SELECT * FROM person WHERE pid = $pid";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);
			#die($newsql);	

			// SYNC DATA PASIEN TO MOBILE
			if ($newsql & $rs->fields['mobile_sync_status'] === 't') {
				$url		= "/push/editPatient";
				$json_data 	= array(
					"pid"  => $pid,
					"nama"  => $record["name_real"],
					"tanggal"   => $record["date_birth"],
					"idcard"   => $record["nat_id_nr"],
					"sex"   => $record["sex"],
					"alamat"   => $this->P['addr_ktp'],
					"ifirm_id"   => $this->P['ifirm_id'],
					"no_kartu"   => $this->P['nopeg'],
					"mobile"   => $record["mobile_nr1"]
				);
				$modRequest	= $this->mobileRequest($url, $json_data, true);
			}
			// SYNC DATA PASIEN TO MOBILE
		}

		// untuk webcam, write file
		if($this->get_var('photo_pasien','','text') != '')
		{
			//echo 'sini';
			$file_photo = $base->kcfg['dir_photo'].$record['photo'];
			$file = fopen($file_photo, "wb");
		    $photo_pasien = explode(',', $this->get_var('photo_pasien','','text'));
		    fwrite($file, base64_decode($photo_pasien[1]));
		    fclose($file);
		}

		// untuk yang upload biasa (foto)
		// $files = $base->get_uploaded_files('file_photo', array('jpg','png','gif','bmp'), $base64=false);
		// if(count($files) > 0)
		// {
        //     $namafile = $base->kcfg['dir_photo'].$rec_files_photo;

		// 	if (is_file($namafile))
		// 		$ok_file = @unlink($namafile);
		// 	else
		// 		$ok_file = true;

		// 	$err = $ok_file ? '' : 'Failed while deleting old file.';

		// 	if ($ok_file && $fp = @fopen($namafile, 'w'))
		// 	{
		// 		$ok = @fwrite($fp, $files[0]['content']);
        //         fclose($fp);
		// 	}
		// 	else
		// 	{
		// 		$ok = false;
		// 		$err = 'Failed while saving file.';
		// 	}
		// }

		// untuk yang upload biasa (ktp)
		$files = $base->get_uploaded_files('file_ktp', array('jpg','png','gif','bmp'), $base64=false);
		if(count($files) > 0)
		{
            $namafile = $base->kcfg['basedir'].'upload_identity_card/'.$rec_files_identity_card;

			if (is_file($namafile))
				$ok_file = @unlink($namafile);
			else
				$ok_file = true;

			$err = $ok_file ? '' : 'Failed while deleting old file.';

			if ($ok_file && $fp = @fopen($namafile, 'w'))
			{
				$ok = @fwrite($fp, $files[0]['content']);
                fclose($fp);
			}
			else
			{
				$ok = false;
				$err = 'Failed while saving file.';
			}
		}

		//tidk usah langsung die()
		$base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
		$base->kcfg['soft_error'] = false;
			
		if($base->db->query == true)
		{
			//echo $newsql;
			$base->db->rollbackTrans();
			die('D E B U G');
		}
		
		
		if($base->db->debug == true)
		{
			$base->db->rollbackTrans();
			die('D E B U G');
		}
			
		//if error ...
		if ($rs == FALSE)
		{			
			$base->db->rollbackTrans();
			$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
			$this->sub_add_person($base);
			return;
		}
		else
		{
			if ($pid) {
				$update = $base->dbQuery("UPDATE transaksi SET nama_pasien = '".$record["name_real"]."' WHERE norm = ".$pid);
				$update2 = $base->dbQuery("UPDATE transaksi_daily SET nama_pasien = '".$record["name_real"]."' WHERE norm = ".$pid);
			}
			$base->db->commitTrans();	
		}
		

		// B : cv, setelah data person di proses, maka update status_backup dan simpan historynya di person_backup_history
    if(($ok && $is_backup == 't') || ($is_backup == 'f' && $status_backup == '0')){
        $ok = $backup_rm->_act_update_rm($base,$pid,$backup_info);
    } 
    // E :cv

		if ($pid == '')
		{
			//lihat person pid baru
			//$sql = "select currval('person_pid_seq')";
			$newpid = $seqpid; //$base->dbGetOne($sql);
			$this->Q['pid'] = $newpid;

			// ★ Jika berasal dari triase, langsung ke registrasi IGD
			$ptrid = intval($this->get_var('ptrid', 0, 'int'));
			if ($ptrid) {
				die("<script language='JavaScript'>
						window.location.replace('?mod=patient_admit_ugd&cmd=admit_ugd&is_perj=false&pid={$newpid}&tipe=1&ptrid={$ptrid}');
					</script>");
			}

			$go_poli=$this->get_var('goto_poli','','text');
			if ($go_poli=='yes'){
				 die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=patient_select_admit&tipe=1&pid=".$newpid."&pop_jadwal=yes&".MYSID."');</SCRIPT>");
			}
		}
		else
		{
			$this->Q['pid'] = $pid;
			$newpid=$pid;
		}

		// s: upload capture photo
		/*if($this->get_var('photo_capture') != '')
	    {
	      $file_src = $base->kcfg['basedir'].'assets/jwebcam/uploads/'.$this->get_var('photo_capture');
	      $file_dest = $base->kcfg['basedir'].'photo/'.$newpid.'.'.$this->get_var('photo_capture');
	      if(file_exists($file_src)) {
		      $cp = copy($file_src, $file_dest);
		      if($cp)
		      {
		        unlink($file_src); //delete tmp file
		      }
		      else
		      {
		        die();  
		      }
		    }
	    } else {
	    	$files_photo = $_FILES['file_photo'];
	    	
	    	if (count($files_photo) > 0 && $files_photo['error'] == 0)
		    {

		    	if (move_uploaded_file($_FILES["file_photo"]["tmp_name"], $base->kcfg['dir_photo'].$rec_files_photo)) {
					  #echo "<P>FILE UPLOADED TO: $rec_files_photo</P>"; die('sini');
					} else {
					  die(error_get_last());
					}*/
					/*
		      $fp = fopen($base->kcfg['dir_photo'].$rec_files_photo,'w');
		      fwrite($fp,$files[0]['content']);
		      fclose($fp);
		      */
		   /* }
	    }*/
	    // e: upload capture photo

		// s: upload scan ktp/sim
	if($this->get_var('ktp_capture','','text') != '')
    {
      $ktp_src = $base->kcfg['basedir'].'assets/jwebcam/uploads/'.$this->get_var('ktp_capture','','text');
      $ktp_dest = $base->kcfg['basedir'].'upload_identity_card/'.$newpid.'.'.$this->get_var('ktp_capture','','text');
      if(file_exists($ktp_src)) {
      	$cp_ktp = copy($ktp_src, $ktp_dest);
	      if($cp_ktp)
	      {	      	
	        unlink($cp_ktp); //delete tmp file
	      }
	      else
	      {
	        die();  
	      }
      }      
    } else {
    	// diganti dengan yang diatas
		# Cara Primitif Syekali
		
		/*$files_identity_card = $_FILES['file_ktp'];								
	    if (count($files_identity_card) > 0 && $files_identity_card['error'] == 0)
	    {
	      $rec_files_identity_card = $seqpid.'.'.$files_identity_card['name'];
	      if (move_uploaded_file($_FILES["file_ktp"]["tmp_name"], 'upload_identity_card/'.$rec_files_identity_card)) {
				  #echo "<P>FILE UPLOADED TO: $rec_files_identity_card</P>"; die();
				} else {
				  die(error_get_last());
				}
	      
	    }
	    */

	    $files_photo = $_FILES['file_photo'];
    	/*
    	if (count($files_photo) > 0 && $files_photo['error'] == 0)
	    {
	    	// BEGIN :: Fitur upload foto untuk BPJS FRISTA
			$files_photo = $_FILES['file_photo']['tmp_name'];
			$dir_img = $base->kcfg['dir_photo'].'pasien/';
			$ktp = $this->get_var('nat_idnr');
			$filename = $_FILES['file_photo']['name'][0];
			$nama_file = $dir_img.$nik.'.jpg';
			if (is_file($nama_file))
				$ok_file = @unlink($nama_file);
			else
				$ok_file = true;

			$err = $ok_file ? '' : 'Failed while deleting old file.';

			if (move_uploaded_file($files_photo[0], $nama_file)) {
				echo "File is valid, and was successfully uploaded.\n";
			} else {
				echo "Possible file upload attack!\n";
			}
			$data_img[] = $nama_file;
			$arr_img = json_encode($data_img);
			$record['list_photo'] = $arr_img;
			// END :: Fitur upload foto untuk BPJS FRISTA
	    }
		*/

	  }
    // e: upload scan ktp/sim

		//utk janji
		$peid=$this->get_var('peid','','text');
		$poid=$this->get_var('poid','','text');
    $pid_j = $this->Q['pid'];
		if($peid!='')
    	{	
            //B: teramobilev3
    		$url		= "/push/setPidUsers";
			$json_data 	= array(
				"rsid"  => $rsid,
				"peid"  => $peid,
				"pid"   => $seqpid,
				"patientotc"   => true
			);

			$modRequest	= $this->mobileRequest($url, $json_data, true);
			$ok_mobile = $modRequest->success;
			if (!$ok_mobile) {
				$msg_mobile = "alert('Proses anda berhasil disimpan, namun proses sinkronisasi dengan mobile gagal.');";
			}
			//E: teramobilev3
			
			if ($this->get_var('data_vpid')) {
				$base->dbQuery("UPDATE verifikasi_pasien SET pid=$seqpid ,status = '3' , verify_id = ".$this->S['userdata']->pid.", verify_time = 'now()' WHERE vpid = ".$this->get_var('data_vpid'));
				$base->dbQuery("UPDATE person SET mobile_sync_status = true WHERE pid=$seqpid");
			}

			$sql_u="UPDATE perjanjian SET pid='".$pid_j."' WHERE peid='".$peid."'";
			$base->dbquery($sql_u);
			$sql_c="SELECT * FROM perjanjian WHERE peid='".$peid."'";
			$re_c=$base->dbquery($sql_c);
		
			$tgl_janji = explode(" ",$re_c->fields['tgl_janji']);
			$date_janji = explode("-",$tgl_janji[0]);
			$wkt_janji = explode(":",$tgl_janji[1]);

			$odc = $this->get_var("odc",'','text');
            
			if ($re_c->fields['did']=='5')
      {
				if ($odc)
				{                    
					$link = "?mod=patient_admit_odc&tipe=7&cmd=hal_odc&is_perj=yes&pid={$pid_j}&peid={$peid}&".MYSID;    
					die("<SCRIPT LANGUAGE='JavaScript'>w".$msg_mobile	."indow.location.replace('{$link}');</SCRIPT>");
				} 
				else
				{
					die("<SCRIPT LANGUAGE='JavaScript'>w".$msg_mobile."indow.location.replace('?mod=patient_admit&tipe=0&pid=".$pid_j."&peid=".$peid."&".MYSID."');</SCRIPT>");
				}
			}
			else
			{
				/*lamun goto_poli==yes maka luncat ka registrasi poliklinik*/
				die("<SCRIPT LANGUAGE=\"JavaScript\">".$msg_mobile."window.location.replace('?mod=patient_admit&tipe=1&pid=".$pid_j."&dsid=".$re_c->fields['dsid']."&did=".$re_c->fields['did']."&doctor_id=".$re_c->fields['doctor_id']."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$peid."&".MYSID."');</SCRIPT>");
			}
		}
		elseif($poid!='')
		{		
			$sql_u="UPDATE perjanjian_operasi SET pid='".$pid_j."' WHERE poid='".$poid."'";
			$base->dbquery($sql_u);
            
			if($is_edit == true)
				die("<SCRIPT LANGUAGE=\"JavaScript\">".$msg_mobile."window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&poid={$poid}&is_janji=f&".MYSID."');</SCRIPT>");
			else
				die("<SCRIPT LANGUAGE=\"JavaScript\">".$msg_mobile."window.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&poid={$poid}&is_janji=f&".MYSID."');</SCRIPT>");
		}
		else
		{
			if($is_edit == true)
				die("<SCRIPT LANGUAGE=\"JavaScript\">".$msg_mobile."window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&is_janji=f&".MYSID."');</SCRIPT>");
			else
				die("<SCRIPT LANGUAGE=\"JavaScript\">".$msg_mobile."window.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&is_janji=f&".MYSID."');</SCRIPT>");
    }
    
		$this->sub_person_detail($base);
	}/*}}}*/
	
  function sub_menu_person($base)/*{{{*/
  {
	$tpl = $base->_get_tpl("person_menu.html");
	$tpl->assign('SEARCH',$base->getLang('Search'));
	$tpl->assign('NEW',$base->getLang('New'));
    $tpl->assign('HREFS','?mod=patient&' . MYSID);
    $tpl->assign('HREFA','?mod=person_add&' . MYSID);
    $this->tpl =& $tpl;
  }/*}}}*/

  //link dari view detail identitas pasien
  function sub_person_act_detail($base)/*{{{*/
  {
    if ($this->P['edit'] != '')
    {
      return $this->sub_person_edit($base);
    }
  }/*}}}*/

  /** view person data */
  function sub_person_detail($base)/*{{{*/
  {  	
  
  		//---------------------------- untuk invisible some content
		if(!$this->check_spesial_content($base))
		{
			$dis = 'none';
			
			//break;
		}
		else
		{
			$dis = '';
		}
  
  		//---------------------------------------------
		
    	$upid = @intval($this->get_var('pid'));
		$is_janji = $this->get_var('is_janji','f');	
    	$d = new Dateparse();
			
		if($this->get_var('pid')=='0'){
			$tpl = $base->_get_tpl('patient_detail_bebas.html');
		}
		elseif ($this->get_var('pid') > 0){	
				$tpl = $base->_get_tpl('patient_detail.html');		
		} else {
				$this->tpl = $base->getMessagePage($base->getLang("Pasien tidak ditemukan"));
				return;
		}
	
		$regpid = $this->get_var('regpid');	
		if($regpid) {
				$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, $regpid AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
		else{
			$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
    	$rs = $base->dbquery($sql);

    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$this->Q['pid']} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}
	
    	if ($rs->fields['is_admitted'] == 'f' || $rs->fields['pid']=='0') {//belum admit pasien rawat inap		
      		$tpl->assign('ADMIT','');
      		//menu admit
      		//cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$upid AND reg_status='dead'");
			if (!$dead){				
				$blocked = $this->check_is_blocked($base, $upid);
				$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid);// nambah regpid icep 01-08-2011
					$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else{
				$tpl_admit_menu = $this->get_dead_block($base,$upid,$regpid);
					$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
				//$tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
				//$tpl->assign('TOADMIT', $tpl_dead_menu, 'template');
			}
		}
		else  
		{				
			$sql_reg = "SELECT regpid,is_in_dept FROM regpatient WHERE pid=".$upid." AND is_discharged='f' AND pid>0";
			$rss_reg = $rs_reg = $base->dbQuery($sql_reg);
			$jum_reg = $rss_reg->recordCount();
			$tpl->defineDynamicBlock('row');
			$no=1;
			$ni=1;		
			$visit="";				
			if($jum_reg >= 1){					
				$reg="";
				while(!$rs_reg->EOF){												
					//$is_in_dept = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid='{$rs->fields['regpid']}'");
					$is_in_dept = $rs_reg->fields['is_in_dept'];
					$type_admit = $this->get_admit_type($base,$rs_reg->fields['regpid']);
							
					if (($is_in_dept=='t')&&($type_admit==0)){
						//pasien yg sudah admit menu
						$tpl_tmp = $this->get_admitted_menu_block($base,$upid,$rs_reg->fields['regpid']);
					}	
					elseif (($is_in_dept=='f')&&($type_admit==0)){
						//pasien yg belum masuk bed
						$tpl_tmp = $this->get_bed_block($base,$upid,$rs_reg->fields['regpid']);
					}
					else{
						// ----------- selain pasien rawat inap ----------------
						$tpl_tmp = $this->get_admitted_menu_block($base,$upid,$rs_reg->fields['regpid']);
					}
					$tpl->assignDynamic('row', 'ADMIT' , $tpl_tmp , 'template');
					$tpl->parseConcatDynamic('row');
					//$tpl_admit .= $tpl_tmp;
					$rs_reg->movenext();
				}
					//$tpl->assign('ADMIT', $tpl_admit );
			}
			else
			{}
			$tpl->assign('TOADMIT','');      
    	}
	
	/* -- Dadan : Fixing status visit patient -- */
	$nilai_2 = $this->get_patient_visit_info($base,$upid);
	/* -- End : Fixing status visit patient -- */
	
	//medis menu		
	$tpl->assign('MED_MENU',$this->_get_med_menu($base,$rs->fields['regpid']),'template');		
	//ops menu
	$tpl->assign('OPS_MENU','');
	//$tpl->assign('OPS_MENU',$this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']),'template');
	
	if($rs->fields['vip_position']!='')	{
		$vip_position = '<tr valign="top">
		<td height="16" align="right" class="red">&nbsp;</td>
		<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
		<td colspan="3" align="left" class="red"><strong>'.$rs->fields['vip_position'].'
		</strong></td>
		</tr>';
	}
    	
		$member_id = $base->dbGetOne("SELECT member_id FROM person WHERE pid=$upid");
	
		if($member_id>0)
		{
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"PRINT MEMBER CARD\"
								 onClick=\"NewWindow('?mod=print_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false);\">";
		}	
		else 
		{
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"ADD TO MEMBER\"
								 onClick=\"if(window.confirm('Konfirmasi:\\nDaftarkan Pasien menjadi member ?')) NewWindow('?mod=add_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false);\">";
		}

			//static
    	$tpl->Assign(array(
      		'TITLE'      => $base->getLang('Identitas Pasien'),
      		'KET_PASIEN'      => $base->getLang('KETERANGAN TENTANG PASIEN'),
      		'Kunjungan'      => $base->getLang('Kunjungan'),
      		'NOREKMED'      => $base->getLang('No. Rekam Medis'),
      		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
      		'NAMA_KELUARGA'      => $base->getLang('Nama Keluarga'),
      		'KTP'      => $base->getLang('Nomor KTP'),
      		'TP_LAHIR'      => $base->getLang('Tempat, Tgl Lahir'),
      		'JK'      => $base->getLang('Jenis Kelamin'),
      		'STATUS'      => $base->getLang('Status'),
      		'SUKU'      => $base->getLang('Suku'),
      		'KEBANGSAAN'      => $base->getLang('Kebangsaan'),
      		'AGAMA'      => $base->getLang('Agama'),
      		'PENDIDIKAN'      => $base->getLang('Pendidikan'),
					'EMAIL'      => $base->getLang('Email'),
      		'PEKERJAAN'      => $base->getLang('Pekerjaan'),
	  	    'NM_KANTOR'			=> $base->getLang('Kantor'),
	  	    'ALMT_KANTOR'			=> $base->getLang('Alamat'),
	      	'ALAMAT_RUMAH'      => $base->getLang('KETERANGAN RUMAH'),
	      	'JLN_RUMAH'      => $base->getLang('Jalan'),
	      	'KEL_RUMAH'      => $base->getLang('Kelurahan'),
	      	'KPOS_RUMAH'      => $base->getLang('Kode Pos'),
	      	'KEC_RUMAH'      => $base->getLang('Kecamatan'),
	      	'KAB_RUMAH'      => $base->getLang('Kabupaten'),
	      	'TLP_RUMAH'      => $base->getLang('No.Telepon'),
	      	'HP_RUMAH'      => $base->getLang('No. HP'),
	      	'PROP_RUMAH'      => $base->getLang('Propinsi'),
	      	'GUARANTOR'      => $base->getLang('Penanggung Biaya'),
	      	'BLOOD_GR'      => $base->getLang('Golongan Darah'),
	      	'ALERGI'      => $base->getLang('Alergi'),
	      	'KET_KANTOR'      => $base->getLang('KETERANGAN PEKERJAAN'),
	      	'ALAMT_KANTOR'      => $base->getLang('Alamat Kantor'),
		      'DAT_MEDIS'      => $base->getLang('KETERANGAN MEDIS'),
	      	'KETERANGAN KELUARGA'      => $base->getLang('KETERANGAN KELUARGA'),
	      	'DPT_HUB'      => $base->getLang('Nama yg dapat di hubungi'),
	      	'HUB_KELUARGA'      => $base->getLang('Hubungan Keluarga'),
	      	'EDIT'      => $base->getLang('Ubah Data Identitas'),
	      	'CETAK'      => $base->getLang('Cetak Kartu ID'),
	      	'BATAL'      => $base->getLang('Batal'),
	      	'KETERANGAN RUMAH'      => $base->getLang('ket. Rumah'),
		      'Cetak_Kartu_ID_Perusahaan'=>$base->getLang('Cetak Label'),
		'Cetak_Label_RM'=>$base->getLang('Label RM'),
		      'Pendaftaran_Pasien_Bebas'=>$base->getLang('Pendaftaran Pasien Luar'),
		      'Silahkan_Memilih_Layanan'=>$base->getLang('Silahkan Memilih Pasien'),
					'CETAK2' 				=> $member,
					'MEMBER_ID'	=>	$base->getLang('No. ID Member'),
	));
	$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
	$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';


  
    $tpl->assign(array(
      	'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
      	'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
      	'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
      	'VNAMA_KELUARGA'=> "{$rs->fields['name_family']}&nbsp;",
      	'NAMA_MARGA'    => $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
  		  'NICK_NAME'    => $rs->fields['name_nick'] ? " ( {$rs->fields['name_nick']} )" : "&nbsp;",
		    'VIP_POSITION'  => ucwords($vip_position),
      	'VKTP'          => "{$rs->fields['nat_id_nr']} &nbsp;",
      	'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
      	'VTGL_LAHIR'    => $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
	//	    'AGE'				=>	', (' . str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia']))) . ')',
	'AGE'				=>	$usia,
      	'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
		    'VETHNIC_ORIG'   => "{$rs->fields['ethnic_orig']} &nbsp;", // TULIS DISINI
      	'VSTATUS'   => "{$rs->fields['status']} &nbsp;",
      	'VKEBANGSAAN'   => "{$rs->fields['citizenship']} &nbsp;",
      	'VAGAMA'        => $base->getLang(ucfirst($rs->fields['religion'])),//"{$rs->fields['religion']} &nbsp;",
      	'VPENDIDIKAN'   => "{$rs->fields['last_education']} &nbsp;",
		'VEMAIL'   		=> $rs->fields['email'] ."&nbsp;",
      	'VPEKERJAAN'    => $base->getLang($rs->fields['job']),//"{$rs->fields['job']} &nbsp;",
	      'VNM_KANTOR'    => "{$rs->fields['workplace']} &nbsp;",
	      'VALMT_KANTOR'    => "{$rs->fields['office_addr']} &nbsp;",
      	'VJLN_RUMAH'    => "{$rs->fields['addr_str']} &nbsp;",
      	'VKEL_RUMAH'    => "{$rs->fields['kelurahan']} &nbsp;",
      	'VKEC_RUMAH'    => "{$rs->fields['kecamatan']} &nbsp;",
      	'VKAB_RUMAH'    => "{$rs->fields['kabupaten']} &nbsp;",
      	'VPROP_RUMAH'   => "{$rs->fields['addr_province']} &nbsp;",
		    'VKPOS_RUMAH'   => "{$rs->fields['addr_zip']} &nbsp;",
      	'VTLP_RUMAH_CODE' => "{$rs->fields['ph_code']}",
      	'VTLP_RUMAH_NUM'  => "{$rs->fields['ph_nr']} &nbsp;",
      	'VHP_RUMAH'       => "{$rs->fields['mobile_nr']} &nbsp;",
      	'VJLN_KANTOR'     => "{$rs->fields['office_addr']} &nbsp;",
      	'VTLP_KANTOR_CODE' => "{$rs->fields['office_ph_code']}",
      	'VTLP_KANTOR_NUM'  => "{$rs->fields['office_ph_nr']} &nbsp;",
      	'VBLOOD_GROUP'    => strtoupper("{$rs->fields['blood_group']}"),
      	'VGUARANTOR'    => "{$rs->fields['guarantor']} &nbsp;",
      	'VALERGI'       => "{$rs->fields['alergy']} &nbsp;",
      	'VDPT_HUB'      => "{$rs->fields['contact_person']} &nbsp;",
      	'VHUB_KELUARGA' => "{$rs->fields['contact_relation']} &nbsp;",
      	'VJLN_HUB'    => "{$rs->fields['contact_addr']} &nbsp;",
      	'VKEL_HUB'    => "{$rs->fields['contact_kelurahan']} &nbsp;",
      	'VKEC_HUB'    => "{$rs->fields['contact_kecamatan']} &nbsp;",
      	'VKAB_HUB'    => "{$rs->fields['contact_kabupaten']} &nbsp;",
      	'VPROP_HUB'   => "{$rs->fields['contact_province']} &nbsp;",
      	'VPOS_HUB'    => "{$rs->fields['contact_zip']} &nbsp;",
      	'VTLP_HUB_CODE' => "{$rs->fields['contact_ph_code']}",
      	'VTLP_HUB_NUM'  => "{$rs->fields['contact_ph_nr']} &nbsp;",
      	'VHP_HUB'       => "{$rs->fields['contact_mobile_nr']} &nbsp;",
      	'VVISIT'       => $nilai_2,
      	'SID'           => MYSID,
	      'VPID'          => $rs->fields['pid'],
	      'VREGPID'		  => $rs->fields['regpid'],
		    'DISP'		=> $dis,
				'VMEMBER_ID'	=>	($member_id>0)?'BMC'.$this->resize_string_width($member_id,5,"0"):'-'
      ));
	
	/* Dadan : Check apakah pasien masih punya utang 
	$sql = "SELECT 'Pasien Punya Hutang'
			FROM   bill_patient_row a, regpatient b
			WHERE  a.regpid=b.regpid AND a.bpid IS NULL
				   AND b.is_inpatient='f' AND DATE(b.reg_date) < DATE(now() - interval '1 day')
				   AND a.is_billed='f'
				   AND b.pid=".$upid."
				   AND b.pid NOT IN(0,1,2,3,4,5,6,7,8,9,10)
				   ANd a.is_paket='f'
			LIMIT 1";
	$ada_utang = $base->dbGetOne($sql);
	if($ada_utang!='')
		echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Tagihan Yang Belum Dibayar');</script>";*/
		
	/* Dadan : Check apakah pasien masih punya utang */
	//edit lagi By rino begin
	$sql = "SELECT b.ins_pay_type,a.is_billed as utang,b.regpid,a.is_dijamin
			FROM   bill_patient_row a, regpatient b
			WHERE  a.regpid=b.regpid --AND a.bpid IS NULL
				   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
				   --AND a.is_billed='f'
				   AND b.pid=".$upid."
				   AND b.pid NOT IN(0,1,2)
				   ANd a.is_paket='f'
			LIMIT 1";
	//echo "<pre>$sql</pre>";
	$ada_utang = $base->dbquery($sql);
	
	if($ada_utang->fields['utang']=='f') {
		echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Bill Yang Belum Disimpan !!');</script>";
	}else {
	//echo "1";
	$bayar='';
	  if ($ada_utang->fields['regpid']!=''){
	  
		$bayar = $base->dbgetone("SELECT sum(amount) 
								  FROM bill_patient_row a, regpatient b 
								  WHERE a.regpid=b.regpid --AND a.bpid IS NULL
										   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
										   --AND a.is_billed='f'
										   AND b.pid=".$upid." AND b.regpid = ".$ada_utang->fields['regpid']."
										   AND b.pid NOT IN(0,1,2)
										   ANd a.is_paket='f'");
		}
			//echo "$bayar";
										   
		//if ($ada_utang->fields['is_dijamin']!='t')
		if ($bayar>0){
			$sql_utang = "SELECT sum(b.amount) as bayar,b.amount_round ,c.regpid
						  FROM regpatient c,bill_patient a,bill_patient_payment b 
						  WHERE  c.pid NOT IN(0,1,2) AND 
								a.bpid=b.bpid and c.regpid=a.regpid and c.pid = ".$upid." AND a.regpid =".$ada_utang->fields['regpid']." 
								AND DATE(c.reg_date) < DATE(now() - interval '1 day')
						  GROUP BY b.amount_round,c.regpid";
								
			$rs_utang = $base->dbquery($sql_utang);
			//echo "<pre>$sql_utang</pre>";
			if($rs_utang->EOF){
				echo "<script language='javascript'>window.alert('Informasi:\\nPasien Belum Melakukan Pembayaran');</script>";
			}else {
				//echo $rs_utang->field['regpid'];
				if ($rs_utang->fields['regpid']!=''){
				 //echo "masuk";
					if ($rs_utang->fields['bayar']<$rs_utang->fields['amount_round']){
						echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Tagihan Yang Belum Lunas');</script>";
					}
				}
			}
		}
	}
	//end
		
    $this->tpl = $tpl;
  }/*}}}*/
  function sub_person_detail_01082011($base)/*{{{*/
  {  	
  
  		//---------------------------- untuk invisible some content
		if(!$this->check_spesial_content($base))
		{
			$dis = 'none';
			
			//break;
		}
		else
		{
			$dis = '';
		}
  
  		//---------------------------------------------
		
    	$upid = @intval($this->get_var('pid'));
		$is_janji = $this->get_var('is_janji','f');	
    	$d = new Dateparse();
			
		if($this->get_var('pid')=='0'){
			$tpl = $base->_get_tpl('patient_detail_bebas.html');
		}
		elseif ($this->get_var('pid') > 0){	
				$tpl = $base->_get_tpl('patient_detail.html');		
		} else {
				$this->tpl = $base->getMessagePage($base->getLang("Pasien tidak ditemukan"));
				return;
		}
	
		$regpid = $this->get_var('regpid');	
		if($regpid) {
				$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, $regpid AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
		else{
			$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
    	$rs = $base->dbquery($sql);

    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$this->Q['pid']} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}
	
    	if ($rs->fields['is_admitted'] == 'f' || $rs->fields['pid']=='0') {//belum admit pasien rawat inap		
      		$tpl->assign('ADMIT','');
      		//menu admit
      		//cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$upid AND reg_status='dead'");
			if (!$dead){				
				$blocked = $this->check_is_blocked($base, $upid);
				$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid);
					$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else{
				$tpl_admit_menu = $this->get_dead_block($base,$upid,$regpid);
					$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
				//$tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
				//$tpl->assign('TOADMIT', $tpl_dead_menu, 'template');
			}
		}
		else  
		{				
			$sql_reg = "SELECT regpid,is_in_dept FROM regpatient WHERE pid=".$upid." AND is_discharged='f' AND pid>0";
			$rss_reg = $rs_reg = $base->dbQuery($sql_reg);
			$jum_reg = $rss_reg->recordCount();
			$tpl->defineDynamicBlock('row');
			$no=1;
			$ni=1;		
			$visit="";				
			if($jum_reg >= 1){					
				$reg="";
				while(!$rs_reg->EOF){												
					//$is_in_dept = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid='{$rs->fields['regpid']}'");
					$is_in_dept = $rs_reg->fields['is_in_dept'];
					$type_admit = $this->get_admit_type($base,$rs_reg->fields['regpid']);
							
					if (($is_in_dept=='t')&&($type_admit==0)){
						//pasien yg sudah admit menu
						$tpl_tmp = $this->get_admitted_menu_block($base,$upid,$rs_reg->fields['regpid']);
					}	
					elseif (($is_in_dept=='f')&&($type_admit==0)){
						//pasien yg belum masuk bed
						$tpl_tmp = $this->get_bed_block($base,$upid,$rs_reg->fields['regpid']);
					}
					else{
						// ----------- selain pasien rawat inap ----------------
						$tpl_tmp = $this->get_admitted_menu_block($base,$upid,$rs_reg->fields['regpid']);
					}
					$tpl->assignDynamic('row', 'ADMIT' , $tpl_tmp , 'template');
					$tpl->parseConcatDynamic('row');
					//$tpl_admit .= $tpl_tmp;
					$rs_reg->movenext();
				}
					//$tpl->assign('ADMIT', $tpl_admit );
			}
			else
			{}
			$tpl->assign('TOADMIT','');      
    	}
	
	/* -- Dadan : Fixing status visit patient -- */
	$nilai_2 = $this->get_patient_visit_info($base,$upid);
	/* -- End : Fixing status visit patient -- */
	
	//medis menu		
	$tpl->assign('MED_MENU',$this->_get_med_menu($base,$rs->fields['regpid']),'template');		
	//ops menu
	$tpl->assign('OPS_MENU','');
	//$tpl->assign('OPS_MENU',$this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']),'template');
	
	if($rs->fields['vip_position']!='')	{
		$vip_position = '<tr valign="top">
		<td height="16" align="right" class="red">&nbsp;</td>
		<td align="left" class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
		<td colspan="3" align="left" class="red"><strong>'.$rs->fields['vip_position'].'
		</strong></td>
		</tr>';
	}
    	
		$member_id = $base->dbGetOne("SELECT member_id FROM person WHERE pid=$upid");
	
		if($member_id>0)
		{
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"PRINT MEMBER CARD\"
								 onClick=\"NewWindow('?mod=print_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false);\">";
		}	
		else 
		{
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"ADD TO MEMBER\"
								 onClick=\"if(window.confirm('Konfirmasi:\\nDaftarkan Pasien menjadi member ?')) NewWindow('?mod=add_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false);\">";
		}

			//static
    	$tpl->Assign(array(
      		'TITLE'      => $base->getLang('Identitas Pasien'),
      		'KET_PASIEN'      => $base->getLang('KETERANGAN TENTANG PASIEN'),
      		'Kunjungan'      => $base->getLang('Kunjungan'),
      		'NOREKMED'      => $base->getLang('No. Rekam Medis'),
      		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
      		'NAMA_KELUARGA'      => $base->getLang('Nama Keluarga'),
      		'KTP'      => $base->getLang('Nomor KTP'),
      		'TP_LAHIR'      => $base->getLang('Tempat, Tgl Lahir'),
      		'JK'      => $base->getLang('Jenis Kelamin'),
      		'STATUS'      => $base->getLang('Status'),
      		'SUKU'      => $base->getLang('Suku'),
      		'KEBANGSAAN'      => $base->getLang('Kebangsaan'),
      		'AGAMA'      => $base->getLang('Agama'),
      		'PENDIDIKAN'      => $base->getLang('Pendidikan'),
					'EMAIL'      => $base->getLang('Email'),
      		'PEKERJAAN'      => $base->getLang('Pekerjaan'),
	  	    'NM_KANTOR'			=> $base->getLang('Kantor'),
	  	    'ALMT_KANTOR'			=> $base->getLang('Alamat'),
	      	'ALAMAT_RUMAH'      => $base->getLang('KETERANGAN RUMAH'),
	      	'JLN_RUMAH'      => $base->getLang('Jalan'),
	      	'KEL_RUMAH'      => $base->getLang('Kelurahan'),
	      	'KPOS_RUMAH'      => $base->getLang('Kode Pos'),
	      	'KEC_RUMAH'      => $base->getLang('Kecamatan'),
	      	'KAB_RUMAH'      => $base->getLang('Kabupaten'),
	      	'TLP_RUMAH'      => $base->getLang('No.Telepon'),
	      	'HP_RUMAH'      => $base->getLang('No. HP'),
	      	'PROP_RUMAH'      => $base->getLang('Propinsi'),
	      	'GUARANTOR'      => $base->getLang('Penanggung Biaya'),
	      	'BLOOD_GR'      => $base->getLang('Golongan Darah'),
	      	'ALERGI'      => $base->getLang('Alergi'),
	      	'KET_KANTOR'      => $base->getLang('KETERANGAN PEKERJAAN'),
	      	'ALAMT_KANTOR'      => $base->getLang('Alamat Kantor'),
		      'DAT_MEDIS'      => $base->getLang('KETERANGAN MEDIS'),
	      	'KETERANGAN KELUARGA'      => $base->getLang('KETERANGAN KELUARGA'),
	      	'DPT_HUB'      => $base->getLang('Nama yg dapat di hubungi'),
	      	'HUB_KELUARGA'      => $base->getLang('Hubungan Keluarga'),
	      	'EDIT'      => $base->getLang('Edit Data Identitas'),
	      	'CETAK'      => $base->getLang('Cetak Kartu ID'),
	      	'BATAL'      => $base->getLang('Batal'),
	      	'KETERANGAN RUMAH'      => $base->getLang('ket. Rumah'),
		      'Cetak_Kartu_ID_Perusahaan'=>$base->getLang('Cetak Label'),
		'Cetak_Label_RM'=>$base->getLang('Label RM'),
		      'Pendaftaran_Pasien_Bebas'=>$base->getLang('Pendaftaran Pasien Luar'),
		      'Silahkan_Memilih_Layanan'=>$base->getLang('Silahkan Memilih Pasien'),
					'CETAK2' 				=> $member,
					'MEMBER_ID'	=>	$base->getLang('No. ID Member'),
	));
	$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
	$usia = ', (' . str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia))) . ')';


  
    $tpl->assign(array(
      	'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
      	'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
      	'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
      	'VNAMA_KELUARGA'=> "{$rs->fields['name_family']}&nbsp;",
      	'NAMA_MARGA'    => $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
  		  'NICK_NAME'    => $rs->fields['name_nick'] ? " ( {$rs->fields['name_nick']} )" : "&nbsp;",
		    'VIP_POSITION'  => ucwords($vip_position),
      	'VKTP'          => "{$rs->fields['nat_id_nr']} &nbsp;",
      	'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
      	'VTGL_LAHIR'    => $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
	//	    'AGE'				=>	', (' . str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia']))) . ')',
	'AGE'				=>	$usia,
      	'VJK'           => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
		    'VETHNIC_ORIG'   => "{$rs->fields['ethnic_orig']} &nbsp;", // TULIS DISINI
      	'VSTATUS'   => "{$rs->fields['status']} &nbsp;",
      	'VKEBANGSAAN'   => "{$rs->fields['citizenship']} &nbsp;",
      	'VAGAMA'        => $base->getLang(ucfirst($rs->fields['religion'])),//"{$rs->fields['religion']} &nbsp;",
      	'VPENDIDIKAN'   => "{$rs->fields['last_education']} &nbsp;",
		'VEMAIL'   		=> $rs->fields['email'] ."&nbsp;",
      	'VPEKERJAAN'    => $base->getLang($rs->fields['job']),//"{$rs->fields['job']} &nbsp;",
	      'VNM_KANTOR'    => "{$rs->fields['workplace']} &nbsp;",
	      'VALMT_KANTOR'    => "{$rs->fields['office_addr']} &nbsp;",
      	'VJLN_RUMAH'    => "{$rs->fields['addr_str']} &nbsp;",
      	'VKEL_RUMAH'    => "{$rs->fields['kelurahan']} &nbsp;",
      	'VKEC_RUMAH'    => "{$rs->fields['kecamatan']} &nbsp;",
      	'VKAB_RUMAH'    => "{$rs->fields['kabupaten']} &nbsp;",
      	'VPROP_RUMAH'   => "{$rs->fields['addr_province']} &nbsp;",
		    'VKPOS_RUMAH'   => "{$rs->fields['addr_zip']} &nbsp;",
      	'VTLP_RUMAH_CODE' => "{$rs->fields['ph_code']}",
      	'VTLP_RUMAH_NUM'  => "{$rs->fields['ph_nr']} &nbsp;",
      	'VHP_RUMAH'       => "{$rs->fields['mobile_nr']} &nbsp;",
      	'VJLN_KANTOR'     => "{$rs->fields['office_addr']} &nbsp;",
      	'VTLP_KANTOR_CODE' => "{$rs->fields['office_ph_code']}",
      	'VTLP_KANTOR_NUM'  => "{$rs->fields['office_ph_nr']} &nbsp;",
      	'VBLOOD_GROUP'    => strtoupper("{$rs->fields['blood_group']}"),
      	'VGUARANTOR'    => "{$rs->fields['guarantor']} &nbsp;",
      	'VALERGI'       => "{$rs->fields['alergy']} &nbsp;",
      	'VDPT_HUB'      => "{$rs->fields['contact_person']} &nbsp;",
      	'VHUB_KELUARGA' => "{$rs->fields['contact_relation']} &nbsp;",
      	'VJLN_HUB'    => "{$rs->fields['contact_addr']} &nbsp;",
      	'VKEL_HUB'    => "{$rs->fields['contact_kelurahan']} &nbsp;",
      	'VKEC_HUB'    => "{$rs->fields['contact_kecamatan']} &nbsp;",
      	'VKAB_HUB'    => "{$rs->fields['contact_kabupaten']} &nbsp;",
      	'VPROP_HUB'   => "{$rs->fields['contact_province']} &nbsp;",
      	'VPOS_HUB'    => "{$rs->fields['contact_zip']} &nbsp;",
      	'VTLP_HUB_CODE' => "{$rs->fields['contact_ph_code']}",
      	'VTLP_HUB_NUM'  => "{$rs->fields['contact_ph_nr']} &nbsp;",
      	'VHP_HUB'       => "{$rs->fields['contact_mobile_nr']} &nbsp;",
      	'VVISIT'       => $nilai_2,
      	'SID'           => MYSID,
	      'VPID'          => $rs->fields['pid'],
	      'VREGPID'		  => $rs->fields['regpid'],
		    'DISP'		=> $dis,
				'VMEMBER_ID'	=>	($member_id>0)?'BMC'.$this->resize_string_width($member_id,5,"0"):'-'
      ));
	
	/* Dadan : Check apakah pasien masih punya utang */
	//edit lagi By rino begin
	$sql = "SELECT b.ins_pay_type,a.is_billed as utang,b.regpid,a.is_dijamin
			FROM   bill_patient_row a, regpatient b
			WHERE  a.regpid=b.regpid --AND a.bpid IS NULL
				   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
				   --AND a.is_billed='f'
				   AND b.pid=".$upid."
				   AND b.pid NOT IN(0,1,2)
				   ANd a.is_paket='f'
			LIMIT 1";
	//echo "<pre>$sql</pre>";
	$ada_utang = $base->dbquery($sql);
	
	if($ada_utang->fields['utang']=='f') {
		echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Bill Yang Belum Disimpan !!');</script>";
	}else {
	//echo "1";
	$bayar='';
	  if ($ada_utang->fields['regpid']!=''){
	  
		$bayar = $base->dbgetone("SELECT sum(amount) 
								  FROM bill_patient_row a, regpatient b 
								  WHERE a.regpid=b.regpid --AND a.bpid IS NULL
										   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
										   --AND a.is_billed='f'
										   AND b.pid=".$upid." AND b.regpid = ".$ada_utang->fields['regpid']."
										   AND b.pid NOT IN(0,1,2)
										   ANd a.is_paket='f'");
		}
			//echo "$bayar";
										   
		//if ($ada_utang->fields['is_dijamin']!='t')
		if ($bayar>0){
			$sql_utang = "SELECT sum(b.amount) as bayar,b.amount_round ,c.regpid
						  FROM regpatient c,bill_patient a,bill_patient_payment b 
						  WHERE  c.pid NOT IN(0,1,2) AND 
								a.bpid=b.bpid and c.regpid=a.regpid and c.pid = ".$upid." AND a.regpid =".$ada_utang->fields['regpid']." 
								AND DATE(c.reg_date) < DATE(now() - interval '1 day')
						  GROUP BY b.amount_round,c.regpid";
								
			$rs_utang = $base->dbquery($sql_utang);
			//echo "<pre>$sql_utang</pre>";
			if($rs_utang->EOF){
				echo "<script language='javascript'>window.alert('Informasi:\\nPasien Belum Melakukan Pembayaran');</script>";
			}else {
				//echo $rs_utang->field['regpid'];
				if ($rs_utang->fields['regpid']!=''){
				 //echo "masuk";
					if ($rs_utang->fields['bayar']<$rs_utang->fields['amount_round']){
						echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Tagihan Yang Belum Lunas');</script>";
					}
				}
			}
		}
	}
	//end
		
    $this->tpl = $tpl;
  }/*}}}*/

  	function sub_person_detail_soap ($base) /*{{{*/
  	{
  		//---------------------------- untuk invisible some content
		if (!$this->check_spesial_content($base))
			$dis = 'none';
		else
			$dis = '';
  		//---------------------------------------------

    	$d = New DateParse;
    	$upid = @intval($this->get_var('pid'));
		$is_janji = $this->get_var('is_janji', 'f');
		$regpid = $this->get_var('regpid');
		$poid = $this->get_var('poid');

		if ($upid == 0)
			$tpl = $base->_get_tpl('patient_detail_bebas.html');
		elseif ($upid > 0)
				$tpl = $base->_get_tpl('patient_detail_soap.html');
		else {
			$this->tpl = $base->getMessagePage($base->getLang("Pasien tidak ditemukan"));
			return;
		}

		/*
		if($regpid) {
				$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, $regpid AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
		else{
			$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) as usia FROM person a WHERE a.pid='$upid' AND a.is_doctor='f' AND a.is_nurse='f' AND a.is_emp='f'";
		}
		*/

		if ($regpid) {
			$sql = "SELECT a.*, IS_PATIENT_ADMIT(a.pid) AS is_admitted, $regpid AS regpid, age(a.date_birth) AS usia,
						DATE_PART('YEAR', AGE(DATE(NOW()), a.date_birth)) AS umur_thn,
						DATE_PART('MONTH', AGE(DATE(NOW()), a.date_birth)) AS umur_bln,
						DATE_PART('DAYS', AGE(DATE(NOW()), a.date_birth)) AS umur_hari  
                    FROM person a
                    WHERE a.pid = '$upid' AND a.is_doctor = 'f' AND a.is_nurse = 'f' AND a.is_emp = 'f'";
		}
		else{
			$sql = "SELECT a.*,IS_PATIENT_ADMIT(a.pid) AS is_admitted, get_patient_regpid(a.pid) AS regpid, age(a.date_birth) AS usia,
						DATE_PART('YEAR', AGE(DATE(NOW()), a.date_birth)) AS umur_thn,
						DATE_PART('MONTH', AGE(DATE(NOW()), a.date_birth)) AS umur_bln,
						DATE_PART('DAYS', AGE(DATE(NOW()), a.date_birth)) AS umur_hari 
                    FROM person a
                    WHERE a.pid = '$upid' AND a.is_doctor = 'f' AND a.is_nurse = 'f' AND a.is_emp = 'f'";
		}

    	$rs = $base->dbQuery($sql);

    	if ($rs->EOF) {
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$this->Q['pid']} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}
      	//menu admit

		//cek usia dan ktp by icep
        if (strlen(trim($rs->fields['nat_id_nr'])) < 6 && ($rs->fields['umur_thn'] >= 17 && $rs->fields['umur_bln'] >= 0 && $rs->fields['umur_hari'] >= 0))
            echo "<script language='javascript'>window.alert('Informasi:\\n".$base->getLang('Silahkan lengkapi nomor identitas pasien')." !!');</script>";

		//cek 'dead'
		$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid = $upid AND reg_status = 'dead'");
		if (!$dead) {
			$cek_status_bill = $this->_get_status_bill($base, $upid, $regpid);
			$cek_status_bill = ($cek_status_bill == '') ? 't' : 'f';

			// if ($cek_status_bill == 't') {
			// 	$blocked = $this->check_is_blocked($base, $upid);
			// 	//$blocked = false;

			// 	$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid,$poid);
			// 	$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			// } else
			// 	$tpl->assign('TOADMIT', '');

			$blocked = $this->check_is_blocked($base, $upid);
			//$blocked = false;

			$tpl_admit_menu = $this->_get_admit_menu($base, $upid, $blocked, $is_janji, $regpid, $poid);
			$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
		} else {
			$tpl_admit_menu = $this->get_dead_block($base, $upid, $regpid);
			$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
		}

		$cek_reg_ranap = $base->dbGetOne("SELECT regpid FROM regpatient WHERE current_dept_nr = 5 AND is_discharged IS FALSE AND pid = ".$upid);

		// B : cek RM backup, cv 16-10-2014
        $cekRM_backup = $this->_cekRM_backup($base, $upid);
        $rs_cb = $cekRM_backup;
        // E : cv

    	if ($rs->fields['is_admitted'] == 'f' || $rs->fields['pid'] == '0') { //belum admit pasien rawat inap
			# Cek RM masih aktif kah ?
			$cekRMAktif = $this->_cekRMAktif($base, $upid);

			if ($cekRMAktif == false)
				$tpl->assign('ADMIT', '');
			else {
				# RM ini sudah tidak aktif

				$tpl_message = $this->get_messageDoubleRM($base, $upid, $rc);
				$tpl->assign('ADMIT', $tpl_message, 'template');
			}

			// B : cek RM backup, cv 16-10-2014
            //$cekRM_backup = $this->_cekRM_backup($base, $upid);
            //$rs_cb= $cekRM_backup; //var_dump($cekRM_backup);
            if ($cekRM_backup != false && $rs_cb['status_backup'] == '0') {
                $tplD = $base->_get_tpl('patient_admit_menu_blocked.html');

        		$alert = $base->getLang("Pasien dengan nomor rekam medis  <strong>".$rs_cb['norm']."</strong> sudah di non aktifkan") . "<br>";
        		$alert .= $base->getLang('Tanggal backup') .  " : <strong>" . $d->dbtstamp2stringlong($rs_cb['backup_time']). '</strong><br>';
        		$alert .= $base->getLang('User backup') .  " : <strong>" . $rs_cb['user']."</strong><br>";
                $alert .= "<strong>" . $base->getLang('Silakan lakukan restore atau edit data identitas untuk mengaktifkan nomoer RM ini')."</strong>";

        		$tplD->assign(array(
        			'PILIH'	=> $base->getLang('Pilih layanan'),
        			'ALERT'	=> $alert,
        		));

                $tpl->assign('ADMIT', $tplD, 'template');
            }
            // E : cv
		} else {
		  	$sql = "SELECT a.is_billed AS utang, b.is_inpatient, b.is_confirm_akunting
					FROM bill_patient_row a, regpatient b
					WHERE a.regpid = b.regpid --AND DATE(b.reg_date) < DATE(NOW())
						AND DATE(b.reg_date) < DATE(NOW() - INTERVAL '3 DAY') AND b.pid = $upid
						AND b.pid NOT IN (0, 1) ANd a.is_paket = 'f'
					LIMIT 1";
            $ada_utang = $base->dbQuery($sql);

			$sql_reg = "SELECT regpid, is_in_dept FROM regpatient WHERE pid = ".$upid." AND is_discharged = 'f' AND pid > 0";
			$rss_reg = $rs_reg = $base->dbQuery($sql_reg);
			$jum_reg = $rss_reg->recordCount();

			$tpl->defineDynamicBlock('row');
			$no = $ni = 1;
			$visit = "";

			if ($jum_reg >= 1) {
				$reg = "";//RIOOOOOO

				while (!$rs_reg->EOF) {
					//$is_in_dept = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid='{$rs->fields['regpid']}'");
					$is_in_dept = $rs_reg->fields['is_in_dept'];
					$type_admit = $this->get_admit_type($base, $rs_reg->fields['regpid']);

					if (($is_in_dept == 't' ) && ($type_admit == 0)) //pasien yg sudah admit menu
						$tpl_tmp = $this->get_admitted_menu_block($base, $upid, $rs_reg->fields['regpid']);
					elseif (($is_in_dept == 'f') && ($type_admit == 0)) //pasien yg belum masuk bed
						$tpl_tmp = $this->get_bed_block($base, $upid, $rs_reg->fields['regpid']);
					else // ----------- selain pasien rawat inap ----------------
						$tpl_tmp = $this->get_admitted_menu_block($base, $upid, $rs_reg->fields['regpid']);

					if ($cek_reg_ranap == '' && $ada_utang->fields['utang'] == 'f' && $ada_utang->fields['is_confirm_akunting'] != 't') {
		        		if ($ada_utang->fields['is_inpatient'] != 't')
				  			$tpl_tmp = '';
				 	}

					$tpl->assignDynamic('row', 'ADMIT', $tpl_tmp, 'template');
					$tpl->parseConcatDynamic('row');
					//$tpl_admit .= $tpl_tmp;
					$rs_reg->movenext();
				}

				//$tpl->assign('ADMIT', $tpl_admit );
			}

			//	$tpl->assign('TOADMIT','');
    	}

		//menu admit
		$cekRMAktif = $this->_cekRMAktif($base, $upid);

		if ($cekRMAktif)
			$tpl->assign('TOADMIT', ''); //B : cv
        else if($cekRM_backup != false && $rs_cb['status_backup'] == '0')
        	$tpl->assign('TOADMIT', ''); //E: cv
		else {
			//cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid = $upid AND reg_status = 'dead'");

			if (!$dead) {
				$cek_status_bill = $this->_get_status_bill($base, $upid, $regpid);
				$cek_status_bill = ($cek_status_bill == '') ? 't' : 'f';

				// if ($cek_status_bill == 't') {
				// 	$blocked = $this->check_is_blocked($base, $upid);
				// 	//$blocked = false;

				// 	$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid,$poid);
				// 	$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
				// } else
				// 	$tpl->assign('TOADMIT', '');
				$blocked = $this->check_is_blocked($base, $upid);
				//$blocked = false;
#aaaaaaaaaaaaa
				$tpl_admit_menu = $this->_get_admit_menu($base, $upid, $blocked, $is_janji, $regpid, $poid);
				$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			} else {
				$tpl_admit_menu = $this->get_dead_block($base, $upid, $regpid);
				$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
		}

		/* -- Dadan : Fixing status visit patient -- */
		$nilai_2 = $this->get_patient_visit_info($base, $upid);
		/* -- End : Fixing status visit patient -- */

		//medis menu
		$tpl->assign('MED_MENU', $this->_get_med_menu($base, $rs->fields['regpid']), 'template');

		//ops menu
		$tpl->assign('OPS_MENU', '');
		//$tpl->assign('OPS_MENU',$this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']),'template');

		if ($rs->fields['vip_position'] != '')
			$vip_position = '<tr valign="top">
								<td height="16" align="right" class="red">&nbsp;</td>
								<td class="red"><strong>'.$base->getLang('Catatan Penting Pasien').'</strong></td>
								<td colspan="3" class="red"><strong>'.$rs->fields['vip_position'].'</strong></td>
							</tr>';

		$member_id = $base->dbGetOne("SELECT member_id FROM person WHERE pid = ".$upid);
	
		if ($member_id > 0)
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"PRINT MEMBER CARD\" onClick=\"NewWindow('?mod=print_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false); \">";
		else
			$member = "<input name=\"cetak2\" type=\"button\" class=\"buttons\" value=\"ADD TO MEMBER\" onClick=\"if(window.confirm('Konfirmasi:\\nDaftarkan Pasien menjadi member ?')) NewWindow('?mod=add_pcard2&pid=".$rs->fields['pid']."&MYSID', 'myname', 320, 210, false); \">";

		//B : membership by cv 10 june 2015
        $sql_membership = "SELECT a.mpid, b.code, b.member_name, a.membership_no, a.mid, a.description, TO_CHAR(a.dtstart, 'YYYY-MM-DD') AS tgl_start,
        						TO_CHAR(a.dtend,'YYYY-MM-DD') AS tgl_end, a.create_id, get_name(a.create_id) AS user, TO_CHAR(a.create_time,'YYYY-MM-DD') AS create_time
						  FROM membership_person a, membership b WHERE a.mid = b.mid AND a.pid = $upid AND DATE(a.dtend) >= DATE(NOW())";
    	$rs_membership = $base->dbQuery($sql_membership);

    	$vmember = "";
    	if (!$rs_membership->EOF) {
    		$memcode = $rs_membership->fields['code'].$this->get_admit_key($rs_membership->fields['membership_no']);
    		$vmember = $rs_membership->fields['member_name'] . ' (' . $memcode . ')';
    	}

        if ($rs_membership->fields['mpid'] == '')
            $btn_val = 'KEANGGOTAAN REG';
        else
            $btn_val = 'Membership Updates';

        $add_member = "<input name=\"bMember\" id=\"bMember\" type=\"button\" class=\"buttons\" value=\"".$btn_val."\" onClick=\"if(window.confirm('Konfirmasi:\\nDaftarkan Pasien menjadi member ?')) NewWindow('?mod=patient_reg_member&cmd=reg_member&pid=".$rs->fields['pid']."&".MYSID."', 'popRegMember', 800, 400, false); return false; \">";
        //E : membership by cv 10 june 2015 


		$usia = str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['usia'])));
		$usia = ', ('.str_replace('year', 'thn', str_replace('mon', 'bln', str_replace('day', 'hr', $usia))).')';

		//static
    	$tpl->Assign(array(
      		'TITLE'      				=> $base->getLang('Identitas Pasien'),
      		'KET_PASIEN'     			=> $base->getLang('IDENTITAS PASIEN'),
      		'Kunjungan'      			=> $base->getLang('Kunjungan'),
      		'NOREKMED'      			=> $base->getLang('No. Rekam Medis'),
      		'NAMA_PASIEN'      			=> $base->getLang('Nama Pasien'),
      		'NAMA_KELUARGA'      		=> $base->getLang('Nama Keluarga'),
      		'KTP'      					=> $base->getLang('Nomor KTP'),
      		'TP_LAHIR'      			=> $base->getLang('Tempat, Tgl Lahir'),
      		'JK'      					=> $base->getLang('Jenis Kelamin'),
      		'STATUS'      				=> $base->getLang('Status'),
      		'SUKU'      				=> $base->getLang('Suku'),
      		'KEBANGSAAN'      			=> $base->getLang('Kebangsaan'),
      		'AGAMA'      				=> $base->getLang('Agama'),
      		'PENDIDIKAN'      			=> $base->getLang('Pendidikan'),
			'EMAIL'      				=> $base->getLang('Email'),
      		'PEKERJAAN'      			=> $base->getLang('Pekerjaan'),
	  	    'NM_KANTOR'					=> $base->getLang('Kantor'),
	  	    'ALMT_KANTOR'				=> $base->getLang('Alamat'),
	      	'ALAMAT_RUMAH'      		=> $base->getLang('KETERANGAN RUMAH'),
	      	'JLN_RUMAH'      			=> $base->getLang('Alamat'),
	      	'KEL_RUMAH'      			=> $base->getLang('Kelurahan'),
	      	'KPOS_RUMAH'      			=> $base->getLang('Kode Pos'),
	      	'KEC_RUMAH'					=> $base->getLang('Kecamatan'),
	      	'KAB_RUMAH'      			=> $base->getLang('Kabupaten'),
	      	'TLP_RUMAH'      			=> $base->getLang('No.Telepon'),
	      	'HP_RUMAH'      			=> $base->getLang('No. HP'),
	      	'PROP_RUMAH'      			=> $base->getLang('Propinsi'),
	      	'GUARANTOR'      			=> $base->getLang('Penanggung Biaya'),
	      	'BLOOD_GR'      			=> $base->getLang('Golongan Darah'),
	      	'ALERGI'      				=> $base->getLang('Alergi'),
	      	'KET_KANTOR'      			=> $base->getLang('IDENTITAS PEKERJAAN'),
	      	'ALAMT_KANTOR'      		=> $base->getLang('Alamat Kantor'),
		     'DAT_MEDIS'      			=> $base->getLang('KETERANGAN MEDIS'),
	      	'KETERANGAN KELUARGA'		=> $base->getLang('IDENTITAS KELUARGA'),
	      	'DPT_HUB'      				=> $base->getLang('Nama yg dapat di hubungi'),
	      	'HUB_KELUARGA'      		=> $base->getLang('Hubungan Keluarga'),
	      	'EDIT'      				=> $base->getLang('Ubah Data Identitas'),
	      	'CETAK'      				=> $base->getLang('Cetak Kartu ID'),
	      	'BATAL'      				=> $base->getLang('Batal'),
	      	'goldar'      				=> $base->getLang('Golongan Darah'),
	      	'alergi'      				=> $base->getLang('Alergi'),
	      	'KETERANGAN RUMAH'      	=> $base->getLang('ket. Rumah'),
		    'Cetak_Kartu_ID_Perusahaan'	=> $base->getLang('Cetak Label'),
            'Cetak_Label_RM'			=> $base->getLang('Label RM'),
		    'Pendaftaran_Pasien_Bebas'	=> $base->getLang('Pendaftaran Pasien Luar'),
		    'Silahkan_Memilih_Layanan'	=> $base->getLang('Silahkan Memilih Pasien'),
			'CETAK2' 					=> $member,
			'MEMBER_ID'					=> $base->getLang('No. ID Member'),

            //add icep
            'NICK'      				=> $base->getLang('Nama Panggilan'),
            'FAMILY_NAME'				=> $base->getLang('Nama Keluarga'),
            'SUKU'	        			=> $base->getLang('Suku'),
            'Cari'          			=> $base->getLang('Cari'),

			//B : membership by cv 10 june 2015
            'ADDMEMBER'     			=> $add_member,
            'vismember' 				=> $rs_membership->fields['mpid'] ? 'visible' : 'hidden',
            'DISP_MBR'      			=> $rs_membership->fields['mpid'] ? '' : 'none',
            'VMEMBER'					=> $vmember,
            'VMEMCODE'					=> $memcode,
            'VMEMSHIPID'				=> $rs_membership->fields['mid'],
            'VMEMBERDESC'   			=> $rs_membership->fields['description'],
            'VMEMBERVD'     			=> $d->isodate2stringina($rs_membership->fields['tgl_start'])." - ".$d->isodate2stringina($rs_membership->fields['tgl_end']),
            'VMEMBERBY'     			=> $rs_membership->fields['user'],
            'VMEMBERON'     			=> $d->isodate2stringina($rs_membership->fields['create_time']),
		    'VPATIENTNOTE'				=> $rs->fields['patient_note'],
            'VMPID'         			=> $rs_membership->fields['mpid'],
            //E : membership by cv 10 june 2015

	      	'PHOTO'         			=> $this->show_person_photo($rs->fields['pid'], $rs->fields['photo']),
	      	'VNOREKMED'     			=> $this->get_medical_record_id($rs->fields['pid']),
	      	'VNAMA_PASIEN'  			=> ucwords($rs->fields['name_real']),
	      	'VNAMA_KELUARGA'			=> "{$rs->fields['name_family']}&nbsp;",
	      	'NAMA_MARGA'    			=> $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
	  		'NICK_NAME'    				=> $rs->fields['name_nick'] ? " ( {$rs->fields['name_nick']} )" : "&nbsp;",
			'VIP_POSITION'  			=> ucwords($vip_position),
	      	'VKTP'          			=> "{$rs->fields['nat_id_nr']} &nbsp;",
	      	'VTP_LAHIR'     			=> "{$rs->fields['birth_place']} &nbsp;",
	      	'VTGL_LAHIR'    			=> $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
			'AGE'						=> $usia,
	      	'VJK'           			=> ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
			'VETHNIC_ORIG'   			=> "{$rs->fields['ethnic_orig']} &nbsp;",
	      	'VSTATUS'   				=> "{$rs->fields['status']} &nbsp;",
	      	'VKEBANGSAAN'   			=> "{$rs->fields['citizenship']} &nbsp;",
	      	'VAGAMA'        			=> $base->getLang(ucfirst($rs->fields['religion'])),
	      	'VPENDIDIKAN'   			=> "{$rs->fields['last_education']} &nbsp;",
			'VEMAIL'   					=> $rs->fields['email'] ."&nbsp;",
	      	'VPEKERJAAN'    			=> $base->getLang($rs->fields['job']),
		    'VNM_KANTOR'    			=> "{$rs->fields['workplace']} &nbsp;",
		    'VALMT_KANTOR'    			=> "{$rs->fields['office_addr']} &nbsp;",
	      	'VJLN_RUMAH'    			=> "{$rs->fields['addr_str1']} &nbsp;",
	      	'VKEL_RUMAH'    			=> "{$rs->fields['kelurahan']} &nbsp;",
	      	'VKEC_RUMAH'    			=> "{$rs->fields['kecamatan']} &nbsp;",
	      	'VKAB_RUMAH'    			=> "{$rs->fields['kabupaten']} &nbsp;",
	      	'VPROP_RUMAH'   			=> "{$rs->fields['addr_province']} &nbsp;",
			'VKPOS_RUMAH'   			=> "{$rs->fields['addr_zip']} &nbsp;",
	      	'VTLP_RUMAH_CODE' 			=> "{$rs->fields['ph_code']}",
	      	'VTLP_RUMAH_NUM'  			=> "{$rs->fields['ph_nr']} &nbsp;",
	      	'VHP_RUMAH'       			=> "{$rs->fields['mobile_nr']} &nbsp;",
	      	'VJLN_KANTOR'     			=> "{$rs->fields['office_addr']} &nbsp;",
	      	'VTLP_KANTOR_CODE' 			=> "{$rs->fields['office_ph_code']}",
	      	'VTLP_KANTOR_NUM'  			=> "{$rs->fields['office_ph_nr']} &nbsp;",
	      	'VBLOOD_GROUP'    			=> strtoupper("{$rs->fields['blood_group']}"),
	      	'VGUARANTOR'    			=> "{$rs->fields['guarantor']} &nbsp;",
	      	'VALERGI'       			=> "{$rs->fields['alergy']} &nbsp;",
	      	'VDPT_HUB'      			=> "{$rs->fields['contact_person']} &nbsp;",
	      	'VHUB_KELUARGA' 			=> "{$rs->fields['contact_relation']} &nbsp;",
	      	'VJLN_HUB'    				=> "{$rs->fields['contact_addr']} &nbsp;",
	      	'VKEL_HUB'    				=> "{$rs->fields['contact_kelurahan']} &nbsp;",
	      	'VKEC_HUB'    				=> "{$rs->fields['contact_kecamatan']} &nbsp;",
	      	'VKAB_HUB'    				=> "{$rs->fields['contact_kabupaten']} &nbsp;",
	      	'VPROP_HUB'   				=> "{$rs->fields['contact_province']} &nbsp;",
	      	'VPOS_HUB'    				=> "{$rs->fields['contact_zip']} &nbsp;",
	      	'VTLP_HUB_CODE' 			=> "{$rs->fields['contact_ph_code']}",
	      	'VTLP_HUB_NUM'  			=> "{$rs->fields['contact_ph_nr']} &nbsp;",
	      	'VHP_HUB'       			=> "{$rs->fields['contact_mobile_nr']} &nbsp;",
	      	'VGOLDAR'       			=> "{$rs->fields['blood_group']} &nbsp;",
	      	'VALERGI'       			=> "{$rs->fields['alergy']} &nbsp;",
	      	'VVISIT'       				=> $nilai_2,
		    'VPID'          			=> $rs->fields['pid'],
		    'VREGPID'					=> $rs->fields['regpid'],
			'DISP'						=> $dis,
			'VMEMBER_ID'				=> ($member_id > 0) ? 'BMC'.$this->resize_string_width($member_id, 5, "0") : '-',

	        //add icep
	        'VNICK'          			=> $rs->fields['name_nick'],
	        'VFAMILY_NAME'  			=> $rs->fields['name_family'],
	        'VSUKU'          			=> $rs->fields['suku'],
	        'VKARYAWAN_RS'				=> ($rs->fields['karyawan_rumah_sakit'] != NULL || $rs->fields['karyawan_rumah_sakit'] != '') ? $base->dbGetOne("SELECT name_real FROM person where pid = '".$rs->fields['karyawan_rumah_sakit']."'") : '',

	      	'SID'           			=> MYSID,
      	));
	
		/* Dadan : Check apakah pasien masih punya utang */
		//edit lagi By rino begin
		/*$sql = "SELECT b.ins_pay_type,a.is_billed as utang,b.regpid,a.is_dijamin
				FROM   bill_patient_row a, regpatient b
				WHERE  a.regpid=b.regpid --AND a.bpid IS NULL
					   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
					   --AND a.is_billed='f'
					   AND b.pid=".$upid."
					   AND b.pid NOT IN(0,1,2)
					   ANd a.is_paket='f'
				LIMIT 1";
		//echo "<pre>$sql</pre>";
		$ada_utang = $base->dbquery($sql);
		
		if($ada_utang->fields['utang']=='f') {
			echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Bill Yang Belum Disimpan !!');</script>";
		}else {
		//echo "1";
		$bayar='';
		  if ($ada_utang->fields['regpid']!=''){
		  
			$bayar = $base->dbgetone("SELECT sum(amount) 
									  FROM bill_patient_row a, regpatient b 
									  WHERE a.regpid=b.regpid --AND a.bpid IS NULL
											   AND DATE(b.reg_date) < DATE(now() - interval '1 day')
											   --AND a.is_billed='f'
											   AND b.pid=".$upid." AND b.regpid = ".$ada_utang->fields['regpid']."
											   AND b.pid NOT IN(0,1,2)
											   ANd a.is_paket='f'");
			}
				//echo "$bayar";
											   
			//if ($ada_utang->fields['is_dijamin']!='t')
			if ($bayar>0){
				$sql_utang = "SELECT sum(b.amount) as bayar,b.amount_round ,c.regpid
							  FROM regpatient c,bill_patient a,bill_patient_payment b 
							  WHERE  c.pid NOT IN(0,1,2) AND 
									a.bpid=b.bpid and c.regpid=a.regpid and c.pid = ".$upid." AND a.regpid =".$ada_utang->fields['regpid']." 
									AND DATE(c.reg_date) < DATE(now() - interval '1 day')
							  GROUP BY b.amount_round,c.regpid";
									
				$rs_utang = $base->dbquery($sql_utang);
				//echo "<pre>$sql_utang</pre>";
				if($rs_utang->EOF){
					echo "<script language='javascript'>window.alert('Informasi:\\nPasien Belum Melakukan Pembayaran');</script>";
				}else {
					//echo $rs_utang->field['regpid'];
					if ($rs_utang->fields['regpid']!=''){
					 //echo "masuk";
						if ($rs_utang->fields['bayar']<$rs_utang->fields['amount_round']){
							echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Tagihan Yang Belum Lunas');</script>";
						}
					}
				}
			}
		}*/
		//end

		$tpl->assign('BLOCK_PL', '');

	    $ada_utang = $this->sub_cek_belum_bill($base, $upid);
	    if ($cek_reg_ranap == '' && $ada_utang->fields['ifirm_id'] == '') {
	        if ($ada_utang->fields['utang'] == 'f' && $upid != 0) {
	            if ($ada_utang->fields['is_inpatient'] != 't') {
	                echo "<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Bill Yang Belum Disimpan !!');</script>";
	                $tpl_admit_menu = $this->get_utang_block($base, $upid, $ada_utang->fields['regpid'], $ada_utang->fields['is_confirm_akunting']);
	                $tpl->assign('BLOCK_PL', $tpl_admit_menu, 'template');

	                if ($ada_utang->fields['is_confirm_akunting'] != 't')
	                	$tpl->assign('TOADMIT', '');
	            }
	        }
	    }

	    $not_pay = $this->sub_cek_belum_bayar($base, $upid);
		if ($cek_reg_ranap == '' && $not_pay->fields['ifirm_id'] == '') {
	        if ($not_pay->fields['pay'] == 'f' && $upid != 0) {
	            if ($not_pay->fields['is_inpatient'] != 't') {
	                echo("<script language='javascript'>window.alert('Informasi:\\nPasien Masih Punya Tagihan Yang Belum Lunas');</script>");
	                $tpl_admit_menu = $this->get_utang_block($base, $upid, $not_pay->fields['regpid'], $not_pay->fields['is_confirm_akunting']);
	                $tpl->assign('BLOCK_PL', $tpl_admit_menu, 'template');

	                if ($not_pay->fields['is_confirm_akunting'] != 't')
	                	$tpl->assign('TOADMIT', '');
	            }
	        }
		}

	    $this->tpl = $tpl;
	} /*}}}*/

  	function sub_cek_belum_bill ($base, $pid) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $sql = "SELECT b.ins_pay_type, a.is_billed AS utang, b.regpid, a.is_dijamin, b.is_inpatient, b.ifirm_id, b.is_confirm_akunting
                FROM bill_patient_row a, regpatient b
                WHERE a.regpid = b.regpid AND a.bpid IS NULL --AND DATE(b.reg_date) < DATE(NOW())
                	AND DATE(b.reg_date) < DATE(NOW() - INTERVAL '3 DAY')
                    AND b.pid = $pid AND b.pid NOT IN (0, 1) AND a.is_paket = 'f'
                LIMIT 1";
        $rs = $base->dbQuery($sql);

        return $rs;
    } /*}}}*/

    function sub_cek_belum_bayar ($base, $pid) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $sql = "SELECT b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed AS pay, b.ifirm_id, b.is_confirm_akunting
	            FROM bill_patient_row a
	            INNER JOIN regpatient b ON a.regpid = b.regpid
	            LEFT JOIN bill_patient c ON a.bpid = c.bpid
	            WHERE b.pid = $pid AND a.is_billed IS TRUE AND c.is_closed IS FALSE
		            --AND DATE(b.reg_date) < DATE(NOW()) 
		            AND DATE(b.reg_date) < DATE(NOW() - INTERVAL '3 DAY') AND a.is_paket = 'f'
	            GROUP BY b.ins_pay_type, b.is_inpatient, a.is_billed, b.regpid, c.is_closed, b.ifirm_id";
        $rs = $base->dbQuery($sql);

        return $rs;
    } /*}}}*/

    function get_utang_block ($base, $pid, $regpid, $is_confirm = FALSE, $is_perj = FALSE, $peid = NULL) /*{{{*/
  	{
    	$tpl_admitted = $base->_get_tpl('patient_utang_menu.html');

	 	$tpl_admitted->assign(array(
	 		'TITLE'		=> $is_confirm == 't' ? $base->getLang('Sudah Konfirmasi Keuangan') : $base->getLang('Konfirmasi Registrasi'),
	        'CATPER'	=> "href=\"#\" onClick=\"window.open('?mod=otorisasi_pendaftaran&regpid=$regpid&pid=$pid&is_perj=$is_perj&peid=$peid&is_confirm=$is_confirm&".MYSID."', 'mywindow', 'width=500, height=200'); return false;\"",
		));

    	return $tpl_admitted;
  	} /*}}}*/
  
  function _cekRMAktif($base, $pid)
  {
  	$sqc = "SELECT b.pid, b.name_real, b.sex FROM person a,person b WHERE a.merge_pid=b.pid AND a.pid=$pid";
	$rc = $base->dbQuery($sqc);
	if($rc->EOF) return false;
	else {
		# RM ini sudah tidak aktif
		return true;
	}
  }


  /**
   * _cekRM_backup
   * @author cv 16-10-2014 icep@terakorp.com
   * untuk mengecek apakah pid ini sudah di backup dan di gunakan oleh pasien lain apa belum
  */
  function _cekRM_backup($base, $pid)/*{{{*/
  {
  	$sql = "SELECT b.pid, b.name_real, b.title, b.sex ,b.is_backup ,b.status_backup,a.backup_id, get_name(a.backup_id) as user, a.backup_time ,a.is_restore ,b.pbid
            FROM person_backup a,person b 
            WHERE a.pid=b.pid AND a.pid=".$pid;
	$rs = $base->dbQuery($sql);
    $res = array(
    			'norm'           => $this->get_medical_record_id($rs->fields['pid']),
                'pid'          => $rs->fields['pid'],
                'name_real'     => $rs->fields['name_real'],
        		'title'         => $rs->fields['title'],
                'sex'           => $rs->fields['sex'],
                'is_backup'     => $rs->fields['is_backup'],
                'status_backup' => $rs->fields['status_backup'],
                'backup_id'     => $rs->fields['backup_id'],
                'user'          => $rs->fields['user'],
                'backup_time'   => $rs->fields['backup_time'],
                'is_restore'    => $rs->fields['is_restore'],
        		'pbid'          => $rs->fields['pbid'],
    	);
    
	if($rs->EOF){ 
        return false;
	}else {
		return $res;
	}
  }/*}}}*/


  function sub_person_edit($base)/*{{{*/
  {
	//die('test');
	#$base->db->debug = true;
	$pid = $this->P['pid'];

	//B: cv 24-10-14
	if($this->get_var('from')=='rm_backup'){
	   $pid = 	$this->get_var('pid');
	}
    	//E: cv
		
    	if ($pid == ''){
      		$this->tpl = $base->getMessagePage($base->getLang('Harap pilih pasien dahulu.'));
      		return;
    	}

    	$sql = "SELECT a.*,
		to_char(create_time,'DD Mon YYYY') AS tgl,
		to_char(create_time,'HH24:MI') AS jam,
            	date_part('day',date_birth) as bday, 
		date_part('day',date_birth) as bdate, 
            	date_part('month',date_birth) as bmonth, 
            	date_part('year',date_birth) as byear
            	FROM person a WHERE a.pid=".$pid;
    	$rs = $base->dbquery($sql);

    	if ($rs->EOF){
      		$this->tpl = $base->getMessagePage($base->getLang("Data tidak ditemukan"));
      		return;
    	}
	
    	$d = new DateParse();
    	$tpl = $base->_get_tpl("person_add.html");

	// B : cek RM backup, cv 16-10-2014
        LoadClass("modules.rekam_medis.backup_rm"); // load file backup_rm.inc.php
        $backup_rm = new backup_rm($base,'_dummy');
        $backup_rm->Q['pid'] = $pid;
        $cekRM_backup = $this->_cekRM_backup($base, $pid);
        $cekDP = $backup_rm->_cekUangMuka($base, $pid);
        $jml_kunj = $base->dbgetone("select count(regpid) FROM regpatient WHERE pid=".$pid);
        //echo '<br>cekRM= '; var_dump($cekRM_backup);echo '<br>cekDP= '; var_dump($cekDP); echo '<br>jml_kunj='.$jml_kunj;
        $disp_backup = 'none';
        $vis_backup =  'f';
        /* note:
        $vis_backup =  'f' -> dia tidak akan di backup, hanya update saja
        $vis_backup =  't' -> dia akan di backup lalu di update
        */
        
		if($cekRM_backup == false && $cekDP == false && $jml_kunj < 1){
            //belum di backup, tidak ada DP, tidak ada kunjungan
            $disp_backup = '';
            $disp_backup_chk = '';
            $disp_backup_info = '';
            $disp_divname= '';
            $disp_name= 'none';
            $vis_backup =  'f';
        }else if($cekRM_backup == false && $cekDP == false && $jml_kunj > 0){
            //belum di backup, tidak ada DP, sudah ada kunjungan
            $disp_backup = 'none';
            $disp_backup_chk = '';
            $disp_backup_info = 'none';
            $disp_divname= '';
            $disp_name= 'none';
            $vis_backup =  'f';
        }else if($cekRM_backup != false && $cekDP == false && $jml_kunj < 1){
            //sudah di backup, tidak ada DP, tidak ada kunjungan
            //jika sudah di backup sudah pasti tidak ada DP dan tidak ada kunjungan, tinggal cek status nya
            $rs_cb = $cekRM_backup;
            $pbid = $rs_cb['pbid'];
            $status_backup = $rs_cb['status_backup'];
            $vbackup_info = $base->dbGetOne("SELECT description FROM person_backup_history WHERE pid=".$pid." AND backup_type = 0 AND status_backup = 0 AND pbid=".$pbid." ");
            
            //jika status_backup = 1 (sudah di gunakan) atau status_backup = 2 (data restore) dan is_backup = t, maka tidak bisa di backup lagi
            if($rs_cb['status_backup']=='1' || ($rs_cb['status_backup']=='2' && $rs_cb['is_backup']=='t')){
                $disp_backup = 'none';
                $disp_backup_chk = 'none';
                $disp_backup_info = 'none';
                $disp_divname= '';
                $disp_name= 'none';
                $rs_cb = 'f';
            }elseif($cekRM_backup['status_backup']=='0'){// jika status_backup = 0 (belum di gunakan)
                $disp_backup = '';
                $disp_backup_chk = 'none';
                $disp_backup_info = 'none';
                $disp_divname= 'none';
                $disp_name= '';
                $vis_backup =  'f';
                $ket_backup = 'Data sudah di backup pada tanggal <strong>'.$d->dbtstamp2stringlong($rs_cb['backup_time']). '</strong> oleh <strong>'.$rs_cb['user'].'</strong> <br/>';
            }
        }else{
            $disp_backup = 'none';
            $disp_backup_chk = 'none';
            $disp_backup_info = 'none';
            $disp_divname= '';
            $disp_name= 'none';
            $vis_backup = 'f';
        }
        /*
        if($cekRM_backup != false){// data sudah di backup, jika sudah di backup sudah pasti tidak ada DP dan tidak ada kunjungan
            $pbid = $cekRM_backup['pbid'];
            $status_backup = $cekRM_backup['status_backup'];
            
            //jika status_backup = 1 (sudah di gunakan) atau status_backup = 2 (data restore) dan is_backup = t, maka tidak bisa di backup lagi
            if($cekRM_backup['status_backup']=='1' || ($cekRM_backup['status_backup']=='2' && $cekRM_backup['is_backup']=='t')){
                $disp_backup = 'none';
                $disp_backup_chk = 'none';
                $vis_backup = 'f';
            }elseif($cekRM_backup['status_backup']=='0'){
                $disp_backup = '';
                $disp_backup_chk = 'none';
                $vis_backup =  't';
            }


        }*/

         $sql = "select a.name_real, a.pid
			from person a, emp b
			where (a.is_emp='t' OR a.is_doctor='t' OR a.is_nurse='t') AND a.pid = b.pid AND b.is_discharged = 'f'
			ORDER BY lower(a.name_real)";
    	$rs_dok = $base->dbQuery($sql);
    	$tpl->assign('VAN_DR',$rs_dok->getMenu2('karyawan_rumah_sakit', $this->get_var('karyawan_rumah_sakit'), true, false,0,'class="textbox" onChange="cek_piutang();" id="karyawan_rs"'));
        
        $tpl->assign(array(
            //B : cv 16-10-2014
            'VFROM'             => $this->get_var('from',''),
            'DISP_BACKUP'       => $disp_backup,
            'VIS_BACKUP'        => $vis_backup,
            'DISP_BACKUP_CHK'   => $disp_backup_chk,
            'VPBID'             => $pbid,
            'VSTATUS_BACKUP'    => $status_backup,
            'ket_backup'        => $ket_backup,
            'vbackup_info'      => $vbackup_info,
            'DISP_BACKUP_INFO'  => $disp_backup_info,
            'DISP_DIVNAME'      => $disp_divname,
            'DISP_NAME'         => $disp_name,
            //E : cv 16-10-2014
        ));
        //E: cv
    	
    	//statics
    	$this->_fill_tpl_static_vars($base,$d,$tpl);
    	//dynamic
		// $edu = array('Tidak sekolah'=>$base->getLang('Tidak sekolah'),'Belum / Tidak tamat SD'=>$base->getLang('Belum / Tidak tamat SD'),'Tamat SD'=>$base->getLang('SD'),'Tamat SMTP'=>$base->getLang('SMP'),'Tamat SLTA'=>$base->getLang('SMA/SMK'),'Tamat PT'=>$base->getLang('Perguruan Tinggi'));
		
		// $last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
		// $last_edu .= "<option></option>\r\n";

		// foreach($edu as $id => $name)
		// {
		// 	$sel = ($name == $rs->fields['last_education'])?  "SELECTED" :"";
		// 	$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
		// }
		// 	$last_edu .="</select>\r\n";

		$st_name = array (
			'Tidak Menikah'	=> $base->getlang('Tidak Menikah'),
			'Belum Nikah'	=> $base->getlang('Belum Nikah'),
			'Nikah'			=> $base->getlang('Nikah'),
			'Janda'			=> $base->getlang('Janda'),
			'Duda'			=> $base->getlang('Duda')
		);
		foreach($st_name as $name)
		{
			$check = ($name == $rs->fields['status'])?  "CHECKED" :"";
			$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
		}
		//----ku urang ditambahan ieu tapi.....
		# reply : urang teh saha?
		if($this->get_var('reload')=='')
		{
			$sql = "SELECT ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai FROM person
			        WHERE pid = ".$pid;
			$rs_p  = $base->dbQuery($sql);
			if($rs->fields['ifirm_id']!='')
			{
				$this->P['ifirm_id'] 	= $rs_p->fields['ifirm_id'];
				$this->P['firm_member'] = $rs_p->fields['firm_member'];
				$this->P['bagian'] 		= $rs_p->fields['bagian'];
				$this->P['subgroup'] 	= $rs_p->fields['subgroup'];
				$this->P['nopeg'] 		= $rs_p->fields['nopeg'];
				$this->P['nama_pegawai']= $rs_p->fields['nama_pegawai'];
				$this->P['hub_pegawai'] = $rs_p->fields['hub_pegawai'];
			}
		}

		$on_ch = "_reload();";
		$res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
            			FROM insurance_firm a,firm_type b 
            			WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid
						ORDER BY LOWER(a.ifirm_name)
						");
        			$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                true, false, 0, 'onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!=''){
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              		FROM insurance_firm a,firm_type b
              		WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              		AND a.parent_firm='".$this->get_var('ifirm_id')."'
					ORDER BY LOWER(a.ifirm_name)
					");
          		$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              		true, false, 0, '');
          		$dis_jamin='';
        	}

/*
		$sqp = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, 'K01' as kd_kerjaan UNION
	            	select '".$base->getLang('Akademik/Pengajar')."' as job, 'K02' as kd_kerjaan UNION
	            	select '".$base->getLang('Karyawan Swasta')."' as job, 'K03' as kd_kerjaan UNION
	            	select '".$base->getLang('Tidak Bekerja')."' as job, 'K09' as kd_kerjaan UNION
	            	select '".$base->getLang('Lain-Lain')."' as job, 'K10' as kd_kerjaan UNION
	            	select '".$base->getLang('Pemerintahan/Militer')."' as job, 'K05' as kd_kerjaan UNION
	            	select '".$base->getLang('Karyawan BUMN')."' as job, 'K08' as kd_kerjaan UNION
	            	select '".$base->getLang('Profesional(dokter, pengacara, dll)')."' as job, 'K07' as kd_kerjaan UNION
	            	select '".$base->getLang('Pensiunan')."' as job, 'K06' as kd_kerjaan UNION
	            	select '".$base->getLang('wiraswasta/Pengusaha')."' as job, 'K04' as kd_kerjaan
            	ORDER BY kd_kerjaan";
*/				
		// $sqp = "select '".$base->getLang('Pelajar/Mahasiswa')."' as job, 'K01' as kd_kerjaan UNION 
	 //    	    	select '".$base->getLang('Akademik/Pengajar')."' as job, 'K02' as kd_kerjaan UNION					
		// 			select '".$base->getLang('Ibu Rumah Tangga')."' as job, 'K11' as kd_kerjaan UNION 
		//     	select '".$base->getLang('Karyawan Swasta')."' as job, 'K03' as kd_kerjaan UNION
		//     	select '".$base->getLang('Tidak Bekerja')."' as job, 'K09' as kd_kerjaan UNION
		//     	select '".$base->getLang('Lain-Lain')."' as job, 'K10' as kd_kerjaan UNION
		//     	select '".$base->getLang('Pemerintahan/Militer')."' as job, 'K05' as kd_kerjaan UNION
		//     	select '".$base->getLang('Karyawan BUMN')."' as job, 'K08' as kd_kerjaan UNION
		//     	select '".$base->getLang('Profesional(dokter, pengacara, dll)')."' as job, 'K07' as kd_kerjaan UNION
		//     	select '".$base->getLang('Pensiunan')."' as job, 'K06' as kd_kerjaan UNION
		//     	select '".$base->getLang('Wiraswasta')."' as job, 'K04' as kd_kerjaan				
		//     	ORDER BY job";
  //   		$rp = $base->dbQuery($sqp);

            //pekerjaan dari masterdata
            $sqp = "SELECT pekerjaan,id_job from pekerjaan where is_status = 't' order by pekerjaan asc";
    		$rp = $base->dbQuery($sqp);
    		$vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan', $rs->fields['kd_kerjaan']),true,false,0,'class="textbox"');	

    		//last education from master data

    		$sqlast_edu = "SELECT pendidikan,id_pendidikan from pendidikan where is_status = 't' order by pendidikan asc ";
    		$rlast_edu = $base->dbQuery($sqlast_edu);
    		$last_edu = $rlast_edu->getMenu2('kd_last_edu',$this->get_var('kd_last_edu', $rs->fields['kd_last_education']),true,false,0,'class="textbox"');	
		//------------------------------------------------------------------------
		
/*		$kab = array();
		$kab[0]="Medan";
		$kbpt = "<select name=\"kabupaten\" id=\"kabupaten\" >";    
		$i=0;
		foreach($kab as $row => $data){	
			//echo $kab[$i]."==".$rs->fields['kabupaten']."<br>";
			if($kab[$i]==$rs->fields['kabupaten']){
				$kbpt.="<option value=\"".$kab[$i]."\" selected >".$kab[$i]."</option>";				
			}
			else{
				$kbpt.="<option value=\"".$kab[$i]."\" >".$kab[$i]."</option>";
			}
	      		$i++;
	      	}
	      	$kbpt .= "</select>";
*/	      			
//$kecamatan = $rs->fields['kecamatan'];
		

			
		$kecamatan = $rs->fields['kecamatan'];
		
		$sql_cb = "select kecamatan,kecamatan from kecamatan order by kecamatan";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('kecamatan',$this->get_var('kecamatan',$kecamatan),true,false,0,'class="textbox" onChange="_reload()"');					
		
		$tpl->assign(array(
			'KEC' =>  $cmb,
			'Kecamatan' => 'Kecamatan'
		));
		$kecamatan=$_REQUEST['kecamatan'];
		//echo "$kecamatan";
		
		if ($kecamatan !='')
			{
				$sql_kab = "select p.kode_pos, p.kode_pos from kode_pos p
							left join kecamatan k ON (k.kab_id=p.kab_id)
							where k.kecamatan='$kecamatan'";
				
				$rs_sql_kab = $base->dbquery($sql_kab);
				$kodepos = $rs_sql_kab->getmenu2('addr_zip',$this->get_var('addr_zip',$kodepos),true,false,0,'class="textbox"');
		
		$tpl->assign(array(
			'VADDR_ZIPP' =>  $kodepos,
			
		));
		
		
			}
		else
		{

					$tpl->assign(array(
					'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
					));
		}				
	      	// Relationship untuk patient guarantor
		$c_g_rel[0]=$base->getLang('Ibu');
		$c_g_rel[1]=$base->getLang('Ayah');
		$c_g_rel[2]=$base->getLang('Saudara Kandung Laki-laki');
		$c_g_rel[3]=$base->getLang('Saudara Kandung Perempuan');
		$c_g_rel[4]=$base->getLang('Lainnya');		
		$cont_g_rel = "<select name='hub_pegawai' id='hub_pegawai' >";
		$i=0;
		foreach($c_g_rel as $data2) {		
			if($c_g_rel==$rs->fields['hub_pegawai'])				
				$cont_g_rel .= "<option value='$data2' selected >$data2</option>";
			else
				$cont_g_rel .= "<option value='$data2' >$data2</option>";
			$i++;
		}
		$cont_g_rel .= "</select>";								
		$tpl->assign('VHUBPEG', $cont_g_rel);
	      	
	      	// list country:
		$country[0]="Abkhazia ";
		$country[2]="Afganistan"; 
		$country[3]="Afrika Selatan"; 
		$country[4]="Republik Afrika Tengah"; 
		$country[5]="Akrotiri dan Dhekelia"; 
		$country[6]="�land"; 
		$country[7]="Albania"; 
		$country[8]="Aljazair"; 
		$country[9]="Amerika Serikat"; 
		$country[10]="Andorra"; 
		$country[11]="Antillen_Belanda"; 
		$country[12]="Angola"; 
		$country[13]="Anguilla"; 
		$country[14]="Antigua dan Barbuda"; 
		$country[15]="Arab Saudi"; 
		$country[16]="Argentina"; 
		$country[17]="Armenia"; 
		$country[18]="Aruba"; 
		$country[19]="Ascension"; 
		$country[20]="Australia";
		$country[21]="Austria"; 
		$country[22]="Azerbaijan";
		
		$country[23]="Bahama"; 
		$country[24]="Bahrain"; 
		$country[25]="Bangladesh"; 
		$country[26]="Barbados"; 
		$country[27]="Belanda"; 
		$country[28]="Belarus"; 
		$country[29]="Belgia"; 
		$country[30]="Belize"; 
		$country[31]="Benin"; 
		$country[32]="Bermuda"; 
		$country[33]="Bhutan"; 
		$country[34]="Bolivia"; 
		$country[35]="Bosnia-Herzegovina"; 
		$country[36]="Botswana"; 
		$country[37]="Brasil"; 
		$country[38]="Britania Raya"; 
		$country[39]="Brunei"; 
		$country[40]="Bulgaria"; 
		$country[41]="Burkina Faso"; 
		$country[42]="Burundi";
		
		$country[43]="Chad"; 
		$country[44]="Kepulauan Cayman"; 
		$country[45]="Republik Ceko"; 
		$country[46]="Chili"; 
		$country[47]="Republik China (Taiwan)"; 
		$country[48]="Kepulauan Cook"; 
		$country[49]="Cina (lihat Republik Rakyat Tiongkok)"; 
		$country[50]="Kepulauan Cocos (Keeling)"; 
		$country[51]="C�te d'Ivoire (Pantai Gading)";
		
		
		$country[52]="Denmark"; 
		$country[53]="Djibouti"; 
		$country[54]="Dominika"; 
		$country[55]="Republik Dominika";
		
		$country[56]="Ekuador"; 
		$country[57]="El Salvador"; 
		$country[58]="Eritrea"; 
		$country[59]="Estonia"; 
		$country[60]="Ethiopia";
		
		$country[61]="Fiji"; 
		$country[62]="Filipina"; 
		$country[63]="Finlandia"; 
		$country[64]="Kepulauan Falkland";
		$country[65]="Kepulauan Faroe";
		
		$country[66]="Gabon"; 
		$country[67]="Gambia"; 
		$country[68]="Jalur Gaza (lihat Palestina)"; 
		$country[69]="Georgia"; 
		$country[70]="Ghana"; 
		$country[71]="Gibraltar"; 
		$country[72]="Grenada"; 
		$country[73]="Greenland"; 
		$country[74]="Guatemala"; 
		$country[75]="Guadeloupe"; 
		$country[76]="Guinea"; 
		$country[77]="Guinea Bissau"; 
		$country[78]="Guinea Khatulistiwa"; 
		$country[79]="Guam"; 
		$country[80]="Guernsey"; 
		$country[81]="Guyana"; 
		$country[82]="Guyana Perancis";
		
		$country[83]="Haiti"; 
		$country[84]="Honduras"; 
		$country[85]="Hong Kong"; 
		$country[86]="Hongaria";
		
		$country[87]="India"; 
		$country[88]="Indonesia"; 
		$country[89]="Inggris (lihat Britania Raya)"; 
		$country[90]="Irak"; 
		$country[91]="Iran"; 
		$country[92]="Republik Irlandia"; 
		$country[93]="Irlandia Utara"; 
		$country[94]="Islandia"; 
		$country[95]="Israel";
		$country[96]="Italia";
		
		$country[97]="Jamaika"; 
		$country[98]="Jepang"; 
		$country[99]="Jerman"; 
		$country[100]="Jersey";
		
		$country[101]="Kamboja"; 
		$country[102]="Kamerun"; 
		$country[103]="Kanada"; 
		$country[104]="Kaledonia Baru"; 
		$country[105]="Kazakhstan"; 
		$country[106]="Kenya"; 
		$country[107]="Kirgizstan"; 
		$country[108]="Kiribati"; 
		$country[109]="Kolombia"; 
		$country[110]="Komoro"; 
		$country[111]="Republik Kongo"; 
		$country[112]="Republik Demokratik Kongo"; 
		$country[113]="Korea Selatan"; 
		$country[114]="Korea Utara"; 
		$country[115]="Kosta Rika"; 
		$country[116]="Kroasia"; 
		$country[117]="Kuba"; 
		$country[118]="Kuwait";
		
		$country[119]="Laos"; 
		$country[120]="Latvia"; 
		$country[121]="Lebanon"; 
		$country[122]="Lesotho"; 
		$country[123]="Liberia"; 
		$country[124]="Libya"; 
		$country[125]="Liechtenstein"; 
		$country[126]="Lituania"; 
		$country[127]="Luksemburg";
		
		$country[128]="Makau"; 
		$country[129]="Madagaskar"; 
		$country[130]="Maladewa"; 
		$country[131]="Malawi"; 
		$country[132]="Malaysia"; 
		$country[133]="Mali"; 
		$country[134]="Malta"; 
		$country[135]="Republik Makedonia"; 
		$country[136]="Pulau Man"; 
		$country[137]="Kepulauan Mariana Utara"; 
		$country[138]="Maroko"; 
		$country[139]="Martinique (Martinik/Martinika)"; 
		$country[140]="Kepulauan Marshall"; 
		$country[141]="Mauritania"; 
		$country[142]="Mauritius"; 
		$country[143]="Mayotte"; 
		$country[144]="Meksiko"; 
		$country[145]="Mesir"; 
		$country[146]="Federasi Mikronesia"; 
		$country[147]="Moldova"; 
		$country[148]="Rep. Moldavia Pridnestrovian (lihat Transnistria)"; 
		$country[149]="Monako"; 
		$country[150]="Mongolia"; 
		$country[151]="Montenegro"; 
		$country[152]="Montserrat"; 
		$country[153]="Mozambik"; 
		$country[154]="Myanmar";
		
		$country[155]="Nagorno-Karabakh"; 
		$country[156]="Namibia"; 
		$country[157]="Pulau Natal"; 
		$country[158]="Nauru"; 
		$country[159]="Nepal"; 
		$country[160]="Nikaragua";
		$country[161]="Niger"; 
		$country[162]="Nigeria"; 
		$country[163]="Niue"; 
		$country[164]="Norwegia"; 
		$country[165]="Pulau Norfolk";
		
		$country[166]="Oman"; 
		$country[167]="Ossetia Selatan";
		
		$country[168]="Pakistan"; 
		$country[169]="Palau"; 
		$country[170]="Otoritas Nasional Palestina: Tepi Barat dan Jalur Gaza"; 
		$country[171]="Panama"; 
		$country[172]="Pantai Gading"; 
		$country[173]="Papua Nugini"; 
		$country[174]="Paraguay"; 
		$country[175]="Perancis"; 
		$country[176]="Peru"; 
		$country[177]="Polandia"; 
		$country[178]="Polinesia Perancis"; 
		$country[179]="Portugal"; 
		$country[180]="Puerto Riko"; 
		$country[181]="Pitcairn";
		
		$country[182]="Qatar";
		
		$country[183]="R�union"; 
		$country[184]="Rumania"; 
		$country[185]="Federasi Rusia"; 
		$country[186]="Rwanda";
		
		$country[187]="Sahara Barat"; 
		$country[188]="Saint Helena"; 
		$country[189]="Saint Kitts dan Nevis"; 
		$country[190]="Saint Lucia"; 
		$country[191]="Saint-Pierre dan Miquelon"; 
		$country[192]="Saint Vincent dan Grenadines"; 
		$country[193]="San Marino"; 
		$country[194]="Samoa"; 
		$country[195]="Sao Tome dan Principe"; 
		$country[196]="Selandia Baru"; 
		$country[197]="Senegal"; 
		$country[198]="Serbia"; 
		$country[199]="Seychelles"; 
		$country[200]="Sierra Leone"; 
		$country[201]="Singapura"; 
		$country[202]="Siprus"; 
		$country[203]="Republik Turki Siprus Utara"; 
		$country[204]="Skotlandia (lihat Britania Raya)"; 
		$country[205]="Slowakia"; 
		$country[206]="Slovenia"; 
		$country[207]="Solomon"; 
		$country[208]="Somalia"; 
		$country[210]="Somaliland"; 
		$country[211]="Spanyol"; 
		$country[212]="Sri Lanka"; 
		$country[213]="Sudan"; 
		$country[214]="Suriah"; 
		$country[215]="Suriname"; 
		$country[216]="Svalbard"; 
		$country[217]="Swaziland"; 
		$country[218]="Swedia"; 
		$country[219]="Swiss";
		
		$country[220]="Taiwan (lihat Republik China)"; 
		$country[221]="Tajikistan"; 
		$country[222]="Tanjung Verde"; 
		$country[223]="Tanzania"; 
		$country[224]="Tepi Barat (lihat Palestina)"; 
		$country[225]="Thailand"; 
		$country[226]="Timor Timur"; 
		$country[227]="Republik Rakyat Tiongkok (RRT)"; 
		$country[228]="Togo"; 
		$country[229]="Tokelau"; 
		$country[230]="Tonga"; 
		$country[231]="Transnistria"; 
		$country[232]="Tristan da Cunha"; 
		$country[233]="Trinidad dan Tobago";
		$country[234]="Tunisia"; 
		$country[235]="Turki"; 
		$country[236]="Turkmenistan"; 
		$country[237]="Tuvalu"; 
		$country[238]="Kepulauan Turks dan Caicos";
		
		$country[239]="Uganda"; 
		$country[240]="Ukraina"; 
		$country[241]="Uni Emirat Arab"; 
		$country[242]="Uruguay"; 
		$country[243]="Uzbekistan";
		
		$country[244]="Vanuatu"; 
		$country[245]="Vatikan"; 
		$country[246]="Venezuela"; 
		$country[247]="Vietnam"; 
		$country[248]="Kepulauan Virgin Britania Raya"; 
		$country[249]="Kepulauan Virgin Amerika Serikat";
		
		$country[250]="Wales"; 
		$country[251]="Wallis dan Futuna";
		
		$country[252]="Yaman"; 
		$country[253]="Yordania(Jordania)"; 
		$country[254]="Yunani";
		
		$country[255]="Zambia";
		$country[256]="Zimbabwe";
		
		$def=$rs->fields['citizenship'];
		if($rs->fields['citizenship']=='') 
		{
			$def='Indonesia';
		}			
		$citizen = "<select name='citizenship' id='citizenship' >";
		$i=0;
		foreach($country as $row) {						
			if($row==$def)
				$citizen .= "<option value='$row' selected />$row</option>";
			else
				$citizen .= "<option value='$row' />$row</option>";
			$i++;
		}
		$citizen .= "</select>";		
		$tpl->assign('VCITIZEN', $citizen);
		
		$data_prov =$rs->fields['addr_province'];
		$province[0]="DKI Jakarta";
		$province[1]="Jawa Barat";
		$province[2]="Banten";
		$province[3]="Lainnya";
		
		$prov = "<select name='province' id='province' >";
		$i=0;
		foreach($province as $row_prov) {						
			if($row_prov=="$data_prov") {$selected = 'selected';}
			else {$selected = '';}
			$prov .= "<option value='$row_prov' $selected>$row_prov</option>";
			$i++;
		}
		$prov .= "</select>";		
		$tpl->assign('VPROV', $prov);
		// Relationship untuk patient
		$c_rel[0]='';
		$c_rel[1]=$base->getLang('Ibu');
		$c_rel[2]=$base->getLang('Ayah');
		$c_rel[3]=$base->getLang('Suami');
		$c_rel[4]=$base->getLang('Istri');
		$c_rel[5]=$base->getLang('Saudara Kandung Laki-laki');
		$c_rel[6]=$base->getLang('Saudara Kandung Perempuan');
		$c_rel[8]=$base->getLang('Anak');
		$c_rel[7]=$base->getLang('Lainnya');
		
		$cont_rel = "<select name='contact_relation' id='contact_relation' >";
		$i=0;
		foreach($c_rel as $data) {			
			if($data==$rs->fields['contact_relation'])			
				$cont_rel .= "<option value='$data' selected />$data</option>";
			else
				$cont_rel .= "<option value='$data' />$data</option>";
			$i++;
		}
		$cont_rel .= "</select>";		
		$tpl->assign('VCONTACTRELATION', $cont_rel);
	      	
	      	
    	$tpl->assign(array(
    		'KAB' => $kbpt,
            'PHOTO'         =>  $this->show_person_photo($rs->fields['pid'],$rs->fields['photo']),
        	'Person registration'  => $base->getLang('Form Edit Identitas Pasien') . " " . $this->get_medical_record_id($rs->fields['pid']),
			'DATENOW' => $rs->fields['tgl'],
			'TIMENOW' => $rs->fields['jam'],					
			'VTITLE' => $rs->fields['title'],
			'VNAME_FAMILY' => $rs->fields['name_family'],
			'VNAME_REAL' => $this->get_var('name_real', $rs->fields['name_real']),
			'VNAME_MARGA'  => $rs->fields['name_marga'],
			'VNAME_NICK'  => $this->get_var('name_nick', $rs->fields['name_nick']),
			'VWORKPLACE' => $rs->fields['workplace'],
			'MALE_CHECKED' => ($rs->fields['sex']=='m') ? 'checked':'',
			'FEMALE_CHECKED' => ($rs->fields['sex']=='f') ? 'checked':'',
			'CHK_RELIGION_1'	=> (strtolower($rs->fields['religion'])=='islam') ? 'checked':'',
			'CHK_RELIGION_2'	=> (strtolower($rs->fields['religion'])=='kristen') ? 'checked':'',
			'CHK_RELIGION_3'	=> (strtolower($rs->fields['religion'])=='katholik') ? 'checked':'',
			'CHK_RELIGION_4'	=> (strtolower($rs->fields['religion'])=='budha') ? 'checked':'',
			'CHK_RELIGION_5'	=> (strtolower($rs->fields['religion'])=='hindu') ? 'checked':'',
			'CHK_RELIGION_6'	=> (strtolower($rs->fields['religion'])=='kepercayaan') ? 'checked':'',
			'CHK_RELIGION_7'	=> (strtolower($rs->fields['religion'])=='lain2') ? 'checked':'',
			'CHK_RELIGION_8'	=> (strtolower($rs->fields['religion'])=='konghucu') ? 'checked':'',
			'VBIRTH_PLACE' => $this->get_var('birth_place', $rs->fields['birth_place']),
			'VDATE_BIRTH' => $rs->fields['date_birth'],					
			'BYEAR'     => $this->get_var('byear', $rs->fields['byear']),
            'TIMEBIRTH' => substr($rs->fields['time_birth'],0,-3),
			#'OPT_DATE'  => $d->get_combo_option_date($rs->fields['bday']),
			#'OPT_MONTH'  => $d->get_combo_option_month($rs->fields['bmonth']),
			'BDATE'  => $this->get_var('bdate', $rs->fields['bdate']),
			'BMONTH'  => $this->get_var('bmonth', $rs->fields['bmonth']),
			'VADDR_STR' => $rs->fields['addr_str'],
			'VADDR_STR1' => $rs->fields['addr_str1'],
			'VADDR_CITY' => $rs->fields['addr_city'],
			'VADDR_ZIP' => $rs->fields['addr_zip'],
			//edit 4jan2012===========
            'VPROVINSI'      => $this->get_var('province',$rs->fields['addr_province']),
            'VKABUPATEN'      => $this->get_var('kabupaten',$rs->fields['kabupaten']),
            'VKECAMATAN'      => $this->get_var('kecamatan',$rs->fields['kecamatan']),
            'VKELURAHAN'      => $this->get_var('kelurahan',$rs->fields['kelurahan']),
            //'VPOSCODE'      => $this->get_var('addr_zip'), 
			//'VADDR_PROV' => $rs->fields['addr_province'],
            //============
			'VETHNIC_ORIG' => $rs->fields['suku'],
			'VSTATUS'=>$status,
			'VCITIZENSHIP' => $rs->fields['citizenship'],
			'VPH_CODE' => $rs->fields['ph_code'],
			'VPH_NR' => $rs->fields['ph_nr'],
			'VPH_CODE2' => $rs->fields['ph_code2'],
			'VPH_NR2' => $rs->fields['ph_nr2'],
			'VPH_CODE3' => $rs->fields['ph_code3'],
			'VPH_NR3' => $rs->fields['ph_nr3'],	
      'VPH_CODE4' => $rs->fields['ph_code4'],
			'VPH_NR4' => $rs->fields['ph_nr4'],
			'VPH_CODE5' => $rs->fields['ph_code5'],
			'VPH_NR5' => $rs->fields['ph_nr5'],						
			'VJOB'     => $rs->fields['job'],
			'VK'		=> $vk,
			'VVIP_POSITION'     => ucwords($rs->fields['vip_position']),
			'VOPH_CODE' => $rs->fields['office_ph_code'],
			'VOPH_NR' => $rs->fields['office_ph_nr'],
			'VMOBILE_NR' => $rs->fields['mobile_nr'],
			'VWORKPLACE'	=> $rs->fields['workplace'],
			'VOFF_ADDR' => $rs->fields['office_addr'],
			'VFAX_CODE' => $rs->fields['fax_code'],
			'VFAX_NR' => $rs->fields['fax_nr'],
			'VEMAIL' => $rs->fields['email'],
			'VLAST_EDU' => $last_edu,
			'VETHNIC' => $rs->fields['suku'],
			'VOTHER_ID' => $rs->fields['other_id'],
			'VOTHER_IDNR' => $rs->fields['other_idnr'],
			'VNAT_IDNR' => $rs->fields['nat_id_nr'],
			'VRELIGION' => $rs->fields['religion'],
			'VBLOOD_GROUP'    => $rs->fields['blood_group'],
			'VGUARANTOR' => $rs->fields['guarantor'],
			'VALERGY' => $rs->fields['alergy'],
			'VCONTACT_PERSON' => $rs->fields['contact_person'],
			'VCONTACT_RELATION' => $rs->fields['contact_relation'],
			'VCONTACT_ADDR' => $rs->fields['contact_addr'],
			'VCONTACT_CITY' => $rs->fields['contact_city'],
			'VCONTACT_ZIP' => $rs->fields['contact_zip'],
			'VCONTACT_KELURAHAN' => $rs->fields['contact_kelurahan'],
			'VCONTACT_KECAMATAN' => $rs->fields['contact_kecamatan'],
			'VCONTACT_KABUPATEN' => $rs->fields['contact_kabupaten'],
			'VCONTACT_PROV' => $rs->fields['contact_province'],
			'VCONTACT_PHCODE' => $rs->fields['contact_ph_code'],
			'VCONTACT_PHNR' => $rs->fields['contact_ph_nr'],
			'VCONTACT_MOBILENR' => $rs->fields['contact_mobile_nr'],
			'VPENJAMIN' => $cbo_firm,
        		'VPENJAMIN_A'=>$cbo_firm1,
			'VDISJAMIN'=>$dis_jamin,
			'DISP'	=> ($this->P['ifirm_id']=='') ? 'none' : '',
			'VBAGIAN'  =>$this->get_var('bagian'),
			'VGROUP'=>$this->get_var('subgroup'),
			'VNOPEG'=>$this->get_var('nopeg'),
			'VNAMAPEG'=>$this->get_var('nama_pegawai'),
			//'VHUBPEG'=>$this->get_var('hub_pegawai'),
			'REGISTRASI'			=> $base->getLang('PENJAMIN'),
			'VWHOAMI' 			=> $_SESSION['userdata']->login_name,
			'SID' 				=> MYSID,
			'VPEID' 			=> $this->get_var('peid'),
			'VPID' 				=> $pid,
			'VKD_KERJAAN'			=> $rs->fields['kd_kerjaan'],
			'VNO_KTP'			=> $rs->fields['no_ktp'],
			'VKAMPUNG'			=> $rs->fields['kampung'],
			//'VRT'				=> $rs->fields['rt'],
			//'VRW'				=> $rs->fields['rw'],
			'VAYAH'				=> $rs->fields['ayah'],
			'VIBU'				=> $rs->fields['ibu'],
			'VSUTRI'			=> $rs->fields['sutri'],
			'VKERJA_AYAH'	=> $rs->fields['kerja_ayah'],
			'VKERJA_IBU'	=> $rs->fields['kerja_ibu'],
			'VKERJA_SUTRI'	=> $rs->fields['kerja_sutri'],		
            //icep
            'CHKTIT1'	=> ($rs->fields['title']=='Tn.') ? 'checked="checked"' : '',
			'CHKTIT2'	=> ($rs->fields['title']=='Ny.') ? 'checked="checked"' : '',
			'CHKTIT3'	=> ($rs->fields['title']=='Nn.') ? 'checked="checked"' : '',
			'CHKTIT4'	=> ($rs->fields['title']=='An.') ? 'checked="checked"' : '',
			'CHKTIT5'	=> ($rs->fields['title']=='By.') ? 'checked="checked"' : '',
            'Cari'          => $base->getLang('Cari'),
            'VOLD_RM' => $rs->fields['old_rm'],//add icep
            'VSUTRI_NAT_IDNR' => $rs->fields['sutri_nat_id_nr'],//add icep
		));

		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_patient_list_kunjungan_2_orig($base)/*{{{*/
  {
  	$d = new dateparse;
    $tpl = $base->_get_tpl('patient_list_kunjungan_2.html');
    $pid = @intval($this->get_var('pid'));

    $tpl->defineDynamicBlock('row');

    $sql = "SELECT
              a.regpid,a.pid,a.reg_date,
              (SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,
              (SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
           	  , ((select sum(d.amount)
                  from bill_patient_row d
                  where d.regpid=a.regpid) -
			     (CASE WHEN (select sum(c.amount)
                  from bill_patient b, bill_patient_payment c
                  where b.regpid=a.regpid and b.bpid=c.bpid
			    ) is null THEN 0 ELSE (select sum(c.amount)
                  from bill_patient b, bill_patient_payment c
                  where b.regpid=a.regpid and b.bpid=c.bpid
			    ) END)) as bayar
		    FROM regpatient a
            WHERE pid='{$pid}' AND parent_regpid IS NULL order by a.regpid ASC";
				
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

 
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

	$no=1;
	$ni=1;
    while (!$rs->EOF)
    {
		
	  $sqn = "select notes from bill_patient where regpid=".$rs->fields['regpid'];
	  $rn = $base->dbQuery($sqn);
	  if($rn->EOF) $rs->fields['notes'] = '-';
	  	else 
	  	while(!$rn->EOF) {
			$rs->fields['notes'] .= $rs->fields['notes'];
			$rn->moveNext();
		}      	  
	  /*$tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	  
	  if($tipe_2=='Rawat Jalan')
	  {
	  	$nilai_2='V' . $no;
		$no+=1;
	  }
	  else
	  {
	  	$nilai_2='A' . $ni;
	  	$ni+=1;
	  }*/
	  
      $tpl->assignDynamic('row', array(
	  	'AGAN'	 => $rs->fields['notes'],
        'VNOREG' => $this->get_admit_id($rs->fields['regpid']),
        'VTGL'   => $d->dbtstamp2stringlong($rs->fields['reg_date']),
        'VDEPT'  => $rs->fields['dept'],
        'VDOC'   => $rs->fields['doctor'],
        'SB'     => $this->format_money($base,($rs->fields['bayar']<0)?0:$rs->fields['bayar']),
        'PILIH'  => $base->getLang('Pilih'),
        'PID'    => $rs->fields['pid'],
        'REGPID' => $rs->fields['regpid'],
        'SID'    => MYSID,
        'VTIPE'  => $nilai_2,
      ));

      $tpl->parseConcatDynamic('row');
	  $rs->moveNext();
    }

	$nama_pasien = $base->db->getOne('select myconcats(name_real,name_family) from person where pid='.@intval($pid));
    $tpl->assign(array(
      'TITLE' => $base->getLang('List Kunjungan Pasien') . " " . $nama_pasien . " (".$this->get_medical_record_id($pid).")",
	  'Lihat'=>$base->getLang('Lihat'),
	  'Data_Tindakan_Medis'	=>$base->getLang('Data Tindakan Medis'),
	  'Data_Kunjungan'		=>$base->getLang('Data kunjungan'),
    ));

    $regpid = $this->get_current_regpid($base,$pid);

    if ($regpid == '') //belum admit
    {
      $tpl->assign('ADMIT','');

      //menu admit
      //cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
			$is_perj = $this->get_var('is_perj');
			if (!$dead)
			{
				$tpl_admit_menu = $this->_get_admit_menu($base,$pid,'f',$is_perj);
  	    $tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else
			{
				//$tpl_dead_menu = $this->Get_dead_block($base,$pid,$regpid);
				//$tpl->assign('TOADMIT', $tpl_dead_menu, 'template');
				$tpl_admit_menu = $this->get_dead_block($base,$pid,$regpid);
  	    $tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
    }
    else
    {
      $tpl->assign('TOADMIT','');
      //pasien yg sudah admit menu
      $tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
      $tpl->assign('ADMIT', $tpl_admitted, 'template');
    }

	$tpl->assign(array(
		'No.Kunjungan'		=>	$base->getLang('No. Kunjungan'),
		'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
		'Tipe_Kunjungan'	=>	$base->getLang('Tipe Kunjungan'),
		'Unit_Layanan'		=>	$base->getLang('Unit Layanan'),
		'Dokter'		=>	$base->getLang('Dokter'),
		'Status_Bayar'		=>	$base->getLang('Status Bayar'),
		'Agunan'		=>	$base->getLang('Agunan'),
	));


    $this->tpl = $tpl;
	
  }/*}}}*/	

/*Rio [Fri Jan 22 14:19:58 WIT 2010] 
  Fungsi untuk melihat list kunjungan perpasien, yang data nya dipersingkat, hanya terkait dengan registrasi nya saja
  Yang sebelumnya menyertakan juga data billing dan ICD pasien*/
/*Icep [Wed Aug 06 10:45:00 WIB 2014]
  Khusus untuk past visite pasien OTC di tampilkan kolom nama dan pasilitas searching by name
  */
  function sub_patient_list_kunjungan_2($base)/*{{{*/
  {
    //$base->db->debug = true;
  	$d = new dateparse;
    $tpl = $base->_get_tpl('patient_list_kunjungan_2.html');
    $pid = @intval($this->get_var('pid'));
    $no_reg = $this->get_var('no_reg');
		$nama = $this->get_var('nama');

    $tpl->defineDynamicBlock('row');
		if($nama != '') $addSQL = " AND lower(a.nama_bebas) LIKE lower('%".$nama."%')";
		if($no_reg != '') $addSQL .= " AND a.no_reg='$no_reg'";

    $sql = "SELECT
					a.regpid,a.pid,a.discharge_date,a.reg_date,is_discharged,a.surat_rujukan,
					(SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) AS dept,
					(SELECT COALESCE(z.name_real,'')||' '||COALESCE(y.ir_code,'') FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
					, a.create_id as pid_user, a.referrer_notes as diag_awal, a.v_counter, a.reg_status, a.current_dept_nr 
					, (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE get_name(a.pid) END) as nm_pasien
					,(CASE WHEN a.ifirm_id IS NULL THEN 'UMUM' ELSE b.ifirm_name END) ifirm_name, COALESCE(c.episode,'f') as episode
				FROM regpatient a
					LEFT JOIN insurance_firm b ON (a.ifirm_id=b.ifirm_id)
				LEFT JOIN pasien_episode c ON (a.regpid=c.regpid AND a.pid=c.pid)
				WHERE a.pid='{$pid}' 
					AND parent_regpid IS NULL 
					-- AND is_discharged='f'
				{$addSQL}
				order by a.regpid DESC";
				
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

 
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

		$no=1;
		$ni=1;
    while (!$rs->EOF)
    {
			$tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	  
			if($tipe_2=='Rawat Jalan')
			{
				//$nilai_2='V' . $no;
					#$nilai_2='OP' . $no;
			$nilai_2='OP' . $rs->fields['v_counter'];
			$no+=1;
			}
			else
			{
				//$nilai_2='A' . $ni;
					#$nilai_2='IP' . $ni;
			$nilai_2='IP' . $rs->fields['v_counter'];
				$ni+=1;
			}
			if($rs->fields['is_discharged']=='f') 
			{
				$class = 'class=cito';	  
				$status = $base->getLang('Aktif');
				$s1 = '<b>';	  
				$s2 = '</b>';	  
			}
			else
			{
				$class = '';	
				$status = $base->getLang('Discharged');	 
				$s1 = '<i>';
				$s2 = '</i>';
			}
	
			$diagAwal = $rs->fields['diag_awal'];
			$diagAkhir = $base->dbGetOne('SELECT i.nama FROM patient_icd pi, icd10 i WHERE i.icdid=pi.icdid AND pi.regpid='.$rs->fields['regpid'].' ORDER BY pi.paid DESC LIMIT 1');
			$chk_abvs = $base->dbGetOne("SELECT COUNT(a.roid) AS jml FROM radiologi_order a, radiologi_setup b WHERE b.rsid=a.rsid AND b.rgrid IN (89,91) AND a.regpid=".$rs->fields['regpid']);

			if ($rs->fields['reg_status'] == 'dead' && ($rs->fields['current_dept_nr'] == 18 || $rs->fields['current_dept_nr'] == 304))
				$reg_status = 'Meninggal Di UGD';
			elseif ($rs->fields['reg_status'] == 'dead')
				$reg_status = 'Meninggal';
			elseif ($rs->fields['reg_status'] == 'sembuh')
				$reg_status = 'Sembuh';
			elseif ($rs->fields['reg_status'] == 'belum_sembuh')
				$reg_status = 'Belum Sembuh';
			elseif ($rs->fields['reg_status'] == 'rujuk')
				$reg_status = 'Dirujuk';
			elseif ($rs->fields['reg_status'] == 'doa')
				$reg_status = 'DOA';
			elseif ($rs->fields['reg_status'] == 'pulang_paksa')
				$reg_status = 'Pulang Paksa';
			elseif ($rs->fields['reg_status'] == 'inpatient')
				$reg_status = 'Rawat Inap';
			elseif ($rs->fields['reg_status'] == 'tidak_tahu')
				$reg_status = 'Tidak Tahu';
			elseif ($rs->fields['reg_status'] == 'permintaan_sendiri')
				$reg_status = 'Atas Permintaan Sendiri';
			elseif ($rs->fields['reg_status'] == 'pindah')
				$reg_status = 'Pindah';
			else
				$reg_status = 'Masih Dirawat';
		
      $tpl->assignDynamic('row', array(
        'VNOREG'         => $s1.$this->get_admit_id($rs->fields['regpid']).$s2,
        'VTGL'           => $s1.$d->dbtstamp2stringlong($rs->fields['reg_date']).$s2,
				'VTGLKELUAR'     => $s1.$d->dbtstamp2stringlong($rs->fields['discharge_date']).$s2,
        'M_VTGL'         => $d->dbtstamp2string($rs->fields['reg_date']), //untuk mobile app
        'VDEPT'          => $s1.$rs->fields['dept'].$s2.($chk_abvs>0 ? '<br /><strong><font color="red">[ ABVS ]</font></strong>' : ""),
        'VDOC'           => $s1.$rs->fields['doctor'].$s2,
        'PILIH'          => $base->getLang('Pilih'),
        'PID'            => $rs->fields['pid'],
        'REGPID'         => $rs->fields['regpid'],
        'VIFIRM'         => $rs->fields['ifirm_name'],
        'SID'            => MYSID,
        'CLASS'          => $class,
        'STATUS_KUNJ'    => $s1.$status.$s2,
	'STATUS_PLG'     => $reg_status,
				'VDIAGAWAL'      => $diagAwal,
				'VDIAGAKHIR'     => $diagAkhir,
				'VUSER'	         => $this->_get_patient_name($base,$rs->fields['pid_user']),
        'VSURAT_RUJUKAN' => ($rs->fields['surat_rujukan']=='t') ? "&#x2714;" : "",
        'VTIPE'          => $nilai_2,
				'VNPASIEN'       => $rs->fields['nm_pasien'],
				'CHK_EPD'        => ($rs->fields['episode'] == 't') ? 'checked="checked"' : '',
      ));

      $tpl->parseConcatDynamic('row');
			$rs->moveNext();
    }

		$tpl->assign(array(
			'TITLE'           => $base->getLang('List Kunjungan Pasien'),
			'No.Kunjungan'		=>	$base->getLang('No. Kunjungan'),
			'Tgl.Masuk'		    =>	$base->getLang('Tgl. Masuk'),
			'Tgl.Keluar'		  =>	$base->getLang('Tgl. Keluar'),
			'Tipe_Kunjungan'	=>	$base->getLang('Tipe Kunjungan'),
			'Unit_Layanan'		=>	$base->getLang('Unit Layanan'),
			'Dokter'		      =>	$base->getLang('Dokter'),
			'Diagnosa Awal'	  =>	$base->getLang('Diagnosa Awal'),
			'Diagnosa Akhir'  =>	$base->getLang('Diagnosa Akhir'),
			'User'			      =>	$base->getLang('User'),
			//icep
			'NmPasien'        =>	$base->getLang('Nama Pasien'),
			'VIEWPASIEN'      => ($pid=='0')? '':'none',
			'VREGPID'         => $this->get_var('regpid'),
			'VPID'            => $pid,
			'VNAMA'           => $nama,
			'NOREG'           => $base->getLang('No. Registrasi'),
			'VNOREG'          => $no_reg,
			'SID'             => MYSID,
		));

    $this->tpl = $tpl;
	
  }/*}}}*/	


  function sub_patient_list_kunjungan_2OLD($base)/*{{{*/
  {
    //$base->db->debug = true;
  	$d = new dateparse;
    $tpl = $base->_get_tpl('patient_list_kunjungan_2.html');
    $pid = @intval($this->get_var('pid'));

    $tpl->defineDynamicBlock('row');

    $sql = "SELECT
              a.regpid,a.pid,a.reg_date,is_discharged,
              (SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) AS dept,
              (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
			  , a.create_id as pid_user, a.referrer_notes as diag_awal
		    FROM regpatient a
            WHERE pid='{$pid}' 
                AND parent_regpid IS NULL 
               -- AND is_discharged='f'
            order by a.regpid DESC";
				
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

 
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

	$no=1;
	$ni=1;
    while (!$rs->EOF)
    {
	  $tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	  
	  if($tipe_2=='Rawat Jalan')
	  {
	  	//$nilai_2='V' . $no;
        $nilai_2='OP' . $no;
		$no+=1;
	  }
	  else
	  {
	  	//$nilai_2='A' . $ni;
        $nilai_2='IP' . $ni;
	  	$ni+=1;
	  }
	if($rs->fields['is_discharged']=='f') 
	{
		$class = 'class=cito';	  
		$status = $base->getLang('Aktif');
		$s1 = '<b>';	  
		$s2 = '</b>';	  
	}
	else
	{
	   $class = '';	
		$status = $base->getLang('Discharged');	 
    $s1 = '<i>';
        $s2 = '</i>';
	}
	
		$diagAwal = $rs->fields['diag_awal'];
		$diagAkhir = $base->dbGetOne('SELECT i.nama FROM patient_icd pi, icd10 i WHERE i.icdid=pi.icdid AND pi.regpid='.$rs->fields['regpid'].' ORDER BY pi.paid DESC LIMIT 1');
      $tpl->assignDynamic('row', array(
        'VNOREG' => $s1.$this->get_admit_id($rs->fields['regpid']).$s2,
        'VTGL'   => $s1.$d->dbtstamp2stringlong($rs->fields['reg_date']).$s2,
        'M_VTGL'   => $d->dbtstamp2string($rs->fields['reg_date']), //untuk mobile app
        'VDEPT'  => $s1.$rs->fields['dept'].$s2,
        'VDOC'   => $s1.$rs->fields['doctor'].$s2,
        'PILIH'  => $base->getLang('Pilih'),
        'PID'    => $rs->fields['pid'],
        'REGPID' => $rs->fields['regpid'],
        'SID'    => MYSID,
        'CLASS'    => $class,
        'STATUS_KUNJ'    => $s1.$status.$s2,
		'VDIAGAWAL'=>$diagAwal,
		'VDIAGAKHIR'=>$diagAkhir,
		'VUSER'	=> $this->_get_patient_name($base,$rs->fields['pid_user']),
        'VTIPE'  => $nilai_2,
      ));

      $tpl->parseConcatDynamic('row');
	  $rs->moveNext();
    }

	$tpl->assign(array(
      		'TITLE' => $base->getLang('List Kunjungan Pasien'),
		'No.Kunjungan'		=>	$base->getLang('No. Kunjungan'),
		'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
		'Tipe_Kunjungan'	=>	$base->getLang('Tipe Kunjungan'),
		'Unit_Layanan'		=>	$base->getLang('Unit Layanan'),
		'Dokter'		=>	$base->getLang('Dokter'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'Diagnosa Akhir'=>	$base->getLang('Diagnosa Akhir'),
		'User'			=>	$base->getLang('User'),
	));

    $this->tpl = $tpl;
	
  }/*}}}*/	

  function sub_patient_list_kunjungan($base)/*{{{*/
  {
  	#$base->db->debug = true;
    $d = new dateparse;
    if($this->get_var('pop')=="yes")//kondisi untuk nampilin visit list dalam pop up
    {
      $tpl = $base->_get_tpl('patient_list_kunjungan_pop.html');
      $maxnum=500;
    }
    else
    {
      $tpl = $base->_get_tpl('patient_list_kunjungan.html');
      $maxnum=$base->kcfg['maxnum'];
    }
    $pid = @intval($this->get_var('pid'));

    $tpl->defineDynamicBlock('row');

    $sql = "SELECT
              a.regpid,a.pid,a.reg_date,a.current_dept_nr,a.v_counter,a_counter,
              (SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,
              (SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,
		((select sum(d.amount) from bill_patient_row d where d.regpid=a.regpid) - (CASE WHEN (select sum(c.amount) from bill_patient b, bill_patient_payment c where b.regpid=a.regpid and b.bpid=c.bpid ) is null THEN 0 ELSE (select sum(c.amount)
                from bill_patient b, bill_patient_payment c
                	where b.regpid=a.regpid and b.bpid=c.bpid
		) END)) as bayar,
		(SELECT sum(e.amount) FROM bill_patient_row e WHERE e.regpid=a.regpid) AS total_amount,
		(SELECT MAX(f.bpid) FROM bill_patient f WHERE f.regpid=a.regpid) AS bpid 
		, a.discharge_date 
		FROM regpatient a
            WHERE pid='{$pid}' AND parent_regpid IS NULL order by a.reg_date DESC, a.regpid DESC";
				#echo '<pre>'.$sql.'</pre>';
    		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l= "";
		$links = $p->getlinks("all","on");

   if($count_row > $maxnum)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}

 
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }

	$no=1;
	$ni=1;
	$vknone_status = FALSE;
    while (!$rs->EOF)
    {
		/*
      $sqb = "select a.bpid,a.regpid, a.is_closed, a.total_amount
               , sum(b.amount) as amount, a.notes
               from bill_patient a, bill_patient_payment b
               where a.bpid=b.bpid and a.regpid=".$rs->fields['regpid']."
               group by a.bpid,a.regpid, a.is_closed, a.total_amount, a.notes";
      $rb = $base->dbQuery($sqb);
      
	  if($rb->fields['is_closed'] == 't') 
      {
        $sb = '-';
      }
      else 
      {
        $sb = $rb->fields['total_amount'] - $rb->fields['amount'];		
        if($sb == 0) {
          $sqs = "select sum(a.amount) as amount
                  from bill_patient_row a
                  where regpid = ".$rs->fields['regpid'];
          $sb = $this->format_money($base,$base->dbGetOne($sqs));
        } else {
          $sb = $this->format_money($base,$sb);
        }
      }	  
	  */
	  
	  $sqn = "select notes from bill_patient where regpid=".$rs->fields['regpid'];
	  $rn = $base->dbQuery($sqn);
	  if($rn->EOF) $rs->fields['notes'] = '-';
	  else 
	  	while(!$rn->EOF) {
			$rs->fields['notes'] .= $rs->fields['notes'];
			$rn->moveNext();
		}
      
	  $tipe_2= $this->get_admit_type_name($base,$rs->fields['regpid']);
	  $modname = 'mod=patient_ops&cmd=select_diagnosa';		
	  if($tipe_2=='Rawat Jalan')
	  {
	  	$nilai_2='V' . $rs->fields['v_counter'];
	  }
	  else 
	  {
	  	#echo $tipe_2.'<br>'; 
	  	if($tipe_2=='MCU') 
		{			
			$nilai_2='V' . $rs->fields['v_counter'];
		} 
		elseif($tipe_2=='ODC')
		{
			$nilai_2='V' . $rs->fields['v_counter'];
		}
		else 
		{
			$nilai_2='A' . $rs->fields['a_counter'];
			$modname = 'mod=patient_ops&cmd=select_catper_bar';
	  	} 		
	  }
		
	  $curr=$rs->fields['current_dept_nr'];	  
	  if($curr=='15' or $curr=='16' or $curr=='45' or $curr=='27')
	  	$none='none';
	  else
	  	$none='';
	  
	  if($this->get_var('pop')=="yes")//kondisi untuk nampilin visit list dalam pop up
    {
      $regdate=$d->dbtstamp2string($rs->fields['reg_date']);
      $discdate=$d->dbtstamp2string($rs->fields['discharge_date']);
    }
    else
    {
      $regdate=$d->dbtstamp2stringlong($rs->fields['reg_date']);
      $discdate=$d->dbtstamp2stringlong($rs->fields['discharge_date']);
    }
	
	// check mom_child
	$sqc = "SELECT mcid FROM mom_child WHERE mompid=".$rs->fields['pid']." AND regpid=".$rs->fields['regpid'];
	$rc = $base->dbQuery($sqc);
	if($rc->EOF) {
		$vknone = 'none';
		$vknone_status = FALSE;
	} else { 
		$vknone = '';
		$vknone_status = TRUE;
	}
	// check mom_child	
	
	//BACK DATE
	if($rs->fields['current_dept_nr']=='5' && $_SESSION['userdata']->is_admin=='t')
	{
		$bdate_link = '[<a href="?mod=patient_discharge_popup&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'backdate\',600,400,\'yes\');return false;">Back Date</a>]';
	}
	else
	{
		$bdate_link = '';
	}
      $tpl->assignDynamic('row', array(
	      'AGAN'	 => $rs->fields['notes'],
        'VNOREG' => $this->get_admit_id($rs->fields['regpid']),
        'VTGL'   => $regdate,
				'VDISC_DATE'   => ($rs->fields['discharge_date']==NULL)?'-':$discdate,
        'VDEPT'  => $rs->fields['dept'],
        'VDOC'   => (empty($rs->fields['doctor']))?'-':$rs->fields['doctor'],
        'VBILL_NO'   => $rs->fields['bpid'],
        'VAMOUNT' => $this->format_money($base,($rs->fields['total_amount']<0)?0:$rs->fields['total_amount']),
        'SB'     => $this->format_money($base,($rs->fields['bayar']<0)?0:$rs->fields['bayar']),
        'PILIH'  => $base->getLang('Pilih'),
        'PID'    => $rs->fields['pid'],
        'REGPID' => $rs->fields['regpid'],
        'SID'    => MYSID,
		//'op'	 => (empty($none))?'-':$none,
		'none'	 =>$none,
        'VTIPE'  => $nilai_2,
		'VMOD' => $modname,
		'QVT'	=> 'va='.$nilai_2,
		'vknone'			=>	$vknone,
		'bdnone'			=>	($_SESSION['userdata']->is_admin=='t')?'':'none',
		'VBACKDATE'		=> $bdate_link,
		'Lihat Data VK'		=>	$base->getLang('Kamar Perawatan Neonatal'),
      ));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

	$nama_pasien = $base->db->getOne('select myconcats(name_real,name_family) from person where pid='.@intval($pid));
    $tpl->assign(array(
      'TITLE' => $base->getLang('List Kunjungan Pasien') . " " . $nama_pasien . " (".$this->get_medical_record_id($pid).")",
	  'Lihat'=>$base->getLang('Lihat'),
	  'Data_Tindakan_Medis'	=>$base->getLang('Data Tindakan Medis'),
	  'Data_Kunjungan'		=>$base->getLang('Data kunjungan'),
	  'data_bill'			=> $base->getLang('Bill'),
	  'none'				=> $none,
    ));

    $regpid = $this->get_current_regpid($base,$pid);

    if ($regpid == '') //belum admit
    {
      $tpl->assign('ADMIT','');
      
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
			$is_perj = $this->get_var('is_perj');
			if (!$dead)
			{
				$tpl_admit_menu = $this->_get_admit_menu($base,$pid,'f',$is_perj);
  	   		 	$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else
			{
				$tpl_admit_menu = $this->get_dead_block($base,$pid,$regpid);
  	    		$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
    }
    else
    {
      $tpl->assign('TOADMIT','');
      //pasien yg sudah admit menu
      $tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
      $tpl->assign('ADMIT', $tpl_admitted, 'template');
    }

		
		$tpl->assign('MED_MENU',$this->_get_med_menu($base,$regpid),'template');
		$tpl->assign('OPS_MENU','');
		
	$vknone='';
	if($vknone_status==FALSE) $vknone='none';

	$tpl->assign(array(
		'No.Kunjungan'		=>	$base->getLang('No. Kunjungan'),
		'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
		'Tgl.Keluar'	=>	$base->getLang('Tgl. Keluar'),
		'Tipe_Kunjungan'	=>	$base->getLang('Tipe Kunjungan'),
		'Unit_Layanan'		=>	$base->getLang('Unit Layanan'),
		'Dokter'		=>	$base->getLang('Dokter'),
		'Status_Bayar'		=>	$base->getLang('O/S Amount'),
		'Bill_No'		=>	$base->getLang('Nomor Bill'),
		'Amount'		=>	$base->getLang('Jumlah'),
		'Agunan'		=>	$base->getLang('Agunan'),
		'vknone'		=>	$vknone,
	));


    $this->tpl = $tpl;
  }/*}}}*/

  /** @return block untuk menu pasien yg sudah admit (sebelah kanan) */
  function get_admitted_menu_block($base,$pid,$regpid)/*{{{*/
  {
  		#$base->db->debug = true;
		//check status pasien
		$sql = "SELECT a.regpid,a.pid,(date(a.reg_date))as tgl_periksa,
							a.is_perjanjian,b.did,b.dept_code,b.name_short,is_inpatient,reg_type,
							v_counter,a_counter, a.reg_status, a.konfirmasi_perawat
						FROM regpatient a,department b
						WHERE a.regpid=$regpid AND b.did=a.current_dept_nr";
		$rs = $base->dbquery($sql);
		$date_now = date('Y-m-d');
				
		if($rs->fields['is_perjanjian'] =='f' )
		//if('f' =='f' )
		{
				if ($rs->fields['dept_code']=='rad')
				{
					$psn = " ".$base->getLang('Sudah Teregistrasi di Radiologi')."";
				}
				elseif ($rs->fields['dept_code']=='lab')
				{
					$psn = " ".$base->getLang('Sudah Teregistrasi di Laboratorium')."";
				}
				elseif ($rs->fields['dept_code']=='RI')
				{
					if($rs->fields['reg_status']!='' && $rs->fields['konfirmasi_perawat']!='') {
						$psn = " ".$base->getLang('Sudah dikonfirmasi <b>SIAP PULANG</b> oleh perawat')."";
					} else {
						$psn = " ".$base->getLang('<b>Sedang Menjalani Perawatan</b> di Ruang Inap')."";
					}
				}
				else
				{
					$psn = " ".$base->getLang('Sudah Teregistrasi di Unit ')."".$rs->fields['name_short'];
				}
		}
    else
    { // untuk pasien perjanjian
      //kalo IGDperlakuan khusus ...
      if ($rs->fields['dept_code']=='ugd')
      {
			  $psn = $base->getLang("Sudah Teregistrasi di IGD");
      }
			elseif ($rs->fields['dept_code']=='mcu')
			{
				$psn = $base->getLang("Sudah Teregistrasi di MCU");
				$upid = $rs->fields['pid'];
				
				$tpl_bed_menu = $this->get_bed_block($base,$upid,$rs->fields['regpid']);
  			return $tpl_bed_menu;
			}
      else
      {
			  $psn = " ".$base->getLang('adalah Pasien dengan perjanjian')."";
		  	$upid = $rs->fields['pid'];

	  		$tpl_bed_menu = $this->get_bed_block($base,$upid,$rs->fields['regpid']);
  			return $tpl_bed_menu;
      }
    }
		
    $tpl_admitted = $base->_get_tpl('patient_admitted_menu.html');
	if($rs->fields['is_inpatient']=='t') $vtipe = $rs->fields['reg_type'].$rs->fields['a_counter'];
	else $vtipe = $rs->fields['reg_type'].$rs->fields['v_counter'];
    $tpl_admitted->assign(array(
            'SUDAH_ADMIT' => $base->getLang('Pasien')." ".$psn,
            'LIHAT_DATA_ADMIT' => $base->getLang('Data Registrasi'),
            'VTIPE' => $vtipe,
            'PID'              => $pid . "&regpid={$regpid}&" . MYSID));
    return $tpl_admitted;
  }/*}}}*/

  function get_dead_block($base,$pid,$regpid)/*{{{*/
  {		
    $tpl_admitted = $base->_get_tpl('patient_dead_menu.html');	
		
		if (!$regpid)
		{
			$regpid = $base->dbGetOne("SELECT max(regpid) FROM regpatient WHERE pid=$pid");
		}  

    
		$tpl_admitted->assign(array(
            'MSG' => $base->getLang('Pasien sudah Meninggal').' !',
						'CATPER'   => "href=\"#\" onClick=\"popFullScreen('?mod=patient_ops&cmd=select_catper&regpid=$regpid&pid=$pid&".MYSID."');return false;\"",
						'SERKEM'   => "href=\"#\" onClick=\"NewWindow('?mod=sertifikat_kematian&regpid=$regpid&pid=$pid&".MYSID."','sertifikat_kematian',1000,700,'yes');return false;\"",
						'BATAL_REG'	=>	'',
						'Perkembangan Ra-In'	=> $base->getLang('Perkembangan Ra-In'),
						'Sertifikat Kematian'	=> $base->getLang('Sertifikat Kematian'),
						));
    return $tpl_admitted;
  }/*}}}*/

	// bed block untuk pasien jalan dgn perjanjian yg belum tgl registrasi dan pasien inap yg belum dimasukkan kamar
	function get_bed_block($base,$pid,$regpid)/*{{{*/
  {		
		$rs = $base->dbquery("select is_perjanjian,is_inpatient from regpatient where regpid='$regpid'");
		//message untuk rawat jalan / rawat inap
		$msg = ($rs->fields['is_perjanjian'] =='t' && $rs->fields['is_inpatient'] =='f')? $base->getLang('Pasien Perjanjian belum diperiksa').' !':$base->getLang('Pasien belum dimasukkan ke kamar').' !';

    $tpl_admitted = $base->_get_tpl('patient_dead_menu.html');
		$batal_reg = 
		'<tr> 
		  <td height="20" class="TDBorder" align="center" valign="middle" style="BACKGROUND-COLOR: #D8D3C0" onmouseover="this.style.backgroundColor=\'#C1C1C1\'" onmouseout="this.style.backgroundColor=\'#D8D3C0\'"><a href="?mod=patient_cancel&cmd=cancel_registration&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onClick="NewWindow(this.href,\'cancelreg\',500,500,\'auto\');return false;"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border="0"></a></td>
		  <td valign="middle" class="TDBorder" onmouseout="this.style.backgroundColor=\'#D8D3C0\'" onmouseover="this.style.backgroundColor=\'#C1C1C1\'" style="BACKGROUND-COLOR: #D8D3C0"><strong>&nbsp;<a href="?mod=patient_cancel&cmd=cancel_registration&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onClick="NewWindow(this.href,\'cancelreg\',500,500,\'auto\');return false;">'.$base->getLang('Batal Registrasi Pasien').'</a> </strong></td>
	  	</tr>';

	/* ADD by dadan 2007-11-23 */
	$nursery = 
	'<tr> 
		<td width="15%" height="23" align="center" valign="middle" style="BACKGROUND-COLOR: #F6F4F6" onmouseover="this.style.backgroundColor=\'#DEBFDE\'" onmouseout="this.style.backgroundColor=\'#F6F4F6\'"> 
		<a href="?mod=patient_persalinan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onClick="popFullScreen(this.href);return false;"><img src="images/icon/patient_report.gif" width="20" height="20" align="absmiddle" border="0"></a></td>
		<td width="85%" valign="middle" style="BACKGROUND-COLOR: #F6F4F6" onmouseover="this.style.backgroundColor=\'#DEBFDE\'" onmouseout="this.style.backgroundColor=\'#F6F4F6\'"> 
		&nbsp;<a href="?mod=patient_persalinan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onClick="popFullScreen(this.href);return false;">'.$base->getLang('Ruang Bersalin').' (VK)</a> </td>
	</tr>
	';
	$nursery .= 
	'<tr> 
		<td height="20" align="center" valign="middle" style="BACKGROUND-COLOR: #F6F4F6" onmouseover="this.style.backgroundColor=\'#DEBFDE\'" onmouseout="this.style.backgroundColor=\'#F6F4F6\'"> 
		<a href="#" onClick="popFullScreen(\'?mod=patient_ops&cmd=select_catper_bar&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');return false;"><img src="images/icon/patient_report.gif" width="20" height="20" align="absmiddle" border="0"></a></td>
		<td valign="middle" onmouseout="this.style.backgroundColor=\'#F6F4F6\'" onmouseover="this.style.backgroundColor=\'#DEBFDE\'" style="BACKGROUND-COLOR: #F6F4F6"> 
		&nbsp;<a href="#" onClick="popFullScreen(\'?mod=patient_ops&cmd=select_catper_bar&regpid='.$regpid.'&pid='.$pid.'&'.$MYSID.'\');return false;">'.$base->getLang('Catatan Perkembangan').' (IP)</a></td>
		</tr>
	';
	
    $tpl_admitted->assign(array(
            'MSG' => $msg,
						#'BATAL_REG'	=> $batal_reg.$nursery,
						'BATAL_REG'	=> '',
						#'Perkembangan Ra-In'=> $base->getLang('Perkembangan Ra-In'),
						'Perkembangan Ra-In'=> '&nbsp;',
						));
    return $tpl_admitted;
  }/*}}}*/

  //=========================private functions====================

  	function _fill_tpl_static_vars(&$base,&$d,&$tpl)/*{{{*/
  	{
	    	$tpl->assign(array(
			'REG_DATE' 			=> $base->getLang('Tanggal Registrasi'),
			'REG_TIME' 			=> $base->getLang('Waktu Registrasi'),
			'TITLE_P' 			=> $base->getLang('DATA IDENTITAS PASIEN'),
			'TITLE' 			=> $base->getLang('Title'),
			'NAME_PATIENT'		=> $base->getLang('nama sendiri'),
			'NAME_F'      		=> $base->getLang('nama keluarga'),
			'NAME_FAMILY' 		=> $base->getLang('Nama Keluarga'),
			'NAME_REAL' 		=> $base->getLang('Nama Lengkap Sesuai Identitas'),
			'WORKPLACE' 		=> $base->getLang('Tempat Kerja'),
			'JOB' 				=> $base->getLang('Pekerjaan'),
			'BIRTH_PLACE' 		=> $base->getLang('Tempat dan'),
			'DATE_BIRTH' 		=> $base->getLang('Tanggal Lahir'),
			'SEX' 				=> $base->getLang('Jenis Kelamin'),
			'STATUS' 			=> $base->getLang('Status'),
			'MALE' 				=> $base->getLang('Laki-laki'),
			'FEMALE' 			=> $base->getLang('Perempuan'),
			'BLOOD_GROUP' 		=> $base->getLang('Golongan Darah'),
			'ADDR_DESC'  		=> $base->getLang('Informasi Alamat'),			
			'COMPANY_NAME'  		=> $base->getLang('Perusahaan'),
			'JOB_INFORMATION'  		=> $base->getLang('Informasi Pekerjaan'),
			'ADDRESS_INFORMATION'  		=> $base->getLang('Informasi Alamat'),
			'ADDR_STR' 			=> $base->getLang('Jalan'),
			'ADDR_CITY' 		=> $base->getLang('Kota'),
			'ADDR_ZIP' 			=> $base->getLang('Kode Pos'),
			'KELURAHAN' 		=> $base->getLang('Kelurahan'),
			'KECAMATAN' 		=> $base->getLang('Kecamatan'),
			'KABUPATEN' 		=> $base->getLang('Kabupaten'),
			'ADDR_PROV' 		=> $base->getLang('Propinsi'),
			'ETHNIC_ORIG' 		=> $base->getLang('Suku'),
			'CITIZENSHIP' 		=> $base->getLang('Kewarganegaraan'),
			'PH_CODE' 			=> $base->getLang('Kode Telepon'),
			'PH_NR1' 			=> $base->getLang('Nomor Telepon Rumah'),
			'PH_NR' 			=> $base->getLang('Nomor Telepon'),
			'OPH_CODE' 			=> $base->getLang('Kode Telepon Kantor'),
			'OPH_NR' 			=> $base->getLang('Nomor Telepon Kantor'),
			'MOBILE_NR' 		=> $base->getLang('Nomor Hp'),
			'WORKPLACE'			=> $base->getLang('Nama Kantor'),
			'OFF_ADDR' 			=> $base->getLang('Alamat Kantor'),
			'FAX_CODE' 			=> $base->getLang('Kode FAX'),
			'FAX_NR' 			=> $base->getLang('Nomor FAX'),
			'EMAIL' 			=> $base->getLang('Email'),
			'CIVIL_STATUS' 		=> $base->getLang('Status'),
			'SINGLE' 			=> $base->getLang('Belum Menikah'),
			'MARRIED' 			=> $base->getLang('Nikah'),
			'DIVORCED' 			=> $base->getLang('Divorced'),
			'WIDOWED' 			=> $base->getLang('Widowed'),
			'SEPARATED' 		=> $base->getLang('Separated'),
			'LAST_EDU' 			=> $base->getLang('Pendidikan Terakhir'),
			'ETHNIC' 			=> $base->getLang('Suku'),
			'OTHER_ID' 			=> $base->getLang('ID Lain'),
			'OTHER_IDNR' 		=> $base->getLang('Nomor ID Lain'),
			'NAT_IDNR' 			=> $base->getLang('Nomor KTP / SIM / Passport'),
			'Isi_tgl/bln/thn_dengan_angka'=>$base->getLang('Isi tgl/bln/thn dengan angka'),
			'RELIGION' 			=> $base->getLang('Agama'),
			'GUARANTOR' 		=> $base->getLang('Penanggung Biaya'),
			'ALERGY' 			=> $base->getLang('Alergi'),
			'CONTACT_PERSON' 	=> $base->getLang('Keluarga Terdekat yang dapat di hubungi'),
			'CONTACT_RELATION' 	=> $base->getLang('Hubungan Keluarga'),
			'KETERANGAN KELUARGA' 	=> $base->getLang('KETERANGAN KELUARGA'),
			'KETERANGAN KESEHATAN' 	=> $base->getLang('KETERANGAN KESEHATAN'),
			'CONTACT_ADDR_DESC' 	=> $base->getLang('Informasi domisili'),
			'CONTACT_ADDR' 			=> $base->getLang('Alamat Keluarga / Domisili Sekarang'),
			'CONTACT_CITY' 			=> $base->getLang('Kota'),
			'CONTACT_ZIP' 			=> $base->getLang('Kode Pos'),
			'CONTACT_KELURAHAN' 	=> $base->getLang('Kelurahan'),
			'CONTACT_KECAMATAN' 	=> $base->getLang('Kecamatan'),
			'CONTACT_KABUPATEN' 	=> $base->getLang('Kabupaten'),
			'CONTACT_PROV' 			=> $base->getLang('Propinsi'),
			'CONTACT_PHCODE' 		=> $base->getLang('Kode Telepon'),
			'CONTACT_PHNR' 			=> $base->getLang('Nomor Telepon'),
			'CONTACT_MOBILENR' 		=> $base->getLang('Nomor Hp'),
			'PATIENT_TYPE' 			=> $base->getLang('Tipe Pasien'),
			'PENJAMIN' 				=> $base->getLang('Penjamin'),
			'PENJAMIN_A'=>$base->getLang('Perusahaan'),
			'NOPEG'=>$base->getLang('No Pegawai / No Polis'),
			'NAMAPEG'=>$base->getLang('Nama Pegawai'),
			'BAGIAN'  =>$base->getLang('Bagian'),
			'GROUP'=>$base->getLang('Group'),
			'HUBPEG'=>$base->getLang('Hubungan'),
			'IS_DEAD' => $base->getLang('IS DEAD'),
			'IS_EMP' => $base->getLang('Pegawai Negeri'),
			'IS_DOCTOR' => $base->getLang('Dokter'),
			'IS_NURSE' => $base->getLang('Perawat'),
			'IS_DEL' => $base->getLang('IS DEL'),
			'YES' => $base->getLang('Ya'),
			'NO' => $base->getLang('Tidak'),			
			'NAME_NICK'						=> $base->getLang('Nama Panggilan'),
			'NAME_FAMILY'					=> $base->getLang('Nama Keluarga'),
			'Tanggal'						=> $base->getLang('Tanggal'),
			'Bulan'							=> $base->getLang('Bulan'),
			'Tahun'							=> $base->getLang('Tahun'),
			'Isi_tgl/bln/thn_dengan_angka'	=> $base->getLang('Isi tgl/bln/thn dengan angka'),
			'Islam'							=> $base->getLang('Islam'),
			'Kristen'						=> $base->getLang('Kristen'),
			'Katholik'						=> $base->getLang('Katholik'),
			'Hindu'							=> $base->getLang('Hindu'),
			'Kepercayaan'					=> $base->getLang('Kepercayaan'),
			'Konghucu'						=> $base->getLang('Konghucu'),
			'Lain_lain'						=> $base->getLang('Lain-lain'),
			'Catatan_Penting'				=> $base->getLang('Catatan Penting'),
			'RT'						=> $base->getLang('RT'),
			'RW'						=> $base->getLang('RW'),
			'Nama_Ayah'							=> $base->getLang('Nama Ayah Pasien'),
			'Nama_Ibu'					=> $base->getLang('Nama Ibu Pasien'),
			'KETERANGAN_KELUARGA'						=> $base->getLang('KETERANGAN KELUARGA'),
			'Nama_Sutri'						=> $base->getLang('Nama Sutri'),
			'Pekerjaan_Ayah'							=> $base->getLang('Pekerjaan Ayah'),
			'Pekerjaan_Ibu'					=> $base->getLang('Pekerjaan Ibu'),
			'Pekerjaan_Sutri'						=> $base->getLang('Pekerjaan Sutri'),
			'No.KTP'						=>$base->getLang('no ktp'),
			'Kampung'					=>$base->getLang('Desa'),			
			'Lain-lain'=>$base->getLang('lain-lain'),
			'SUBMIT' => $base->getLang('Simpan'),
			'CANCEL' => $base->getLang('Batal'),
			'SUTRI_NAT_IDNR' 			=> $base->getLang('Nomor KTP / Passport Sutri'),//icep
			//B : cv 16-10-2014
            'SID'                       => MYSID,
            'backups and updates'       =>$base->getLang('Backups and Updates'),
            'backups and updates patient identity'=>$base->getLang('Backups and Updates Patient Identity'),
            'note_backup'               =>$base->getLang('Data identitas pasien yang lama akan di backup dan akan di gantikan dengan data yang baru, <br/>data yang di backup masih bisa di restore dan akan mendapatkan nomor RM baru.'),
            'backups and updates information' =>$base->getLang('Backups and Updates Information'),
            //E : cv
		));
  	}/*}}}*/

  //mengisi record dari hasil POST add / edit person
  function _fill_record_from_db()/*{{{*/
  {
		$record['kd_kerjaan'] = $this->P['kd_kerjaan'];
		
		// if($record['kd_kerjaan'] == 'K01') $record['job'] = 'Pelajar/Mahasiswa';
		// elseif($record['kd_kerjaan'] == 'K02') $record['job'] = 'Akademik/Pengajar';
		// elseif($record['kd_kerjaan'] == 'K11') $record['job'] = 'Ibu Rumah Tangga';
		// elseif($record['kd_kerjaan'] == 'K03') $record['job'] = 'Karyawan Swasta';
		// elseif($record['kd_kerjaan'] == 'K09') $record['job'] = 'Tidak Bekerja';
		// elseif($record['kd_kerjaan'] == 'K10') $record['job'] = 'Lain-Lain';
		// elseif($record['kd_kerjaan'] == 'K05') $record['job'] = 'Pemerintahan/Militer';
		// elseif($record['kd_kerjaan'] == 'K08') $record['job'] = 'Karyawan BUMN';
		// elseif($record['kd_kerjaan'] == 'K07') $record['job'] = 'Profesional(dokter, pengacara, dll)';
		// elseif($record['kd_kerjaan'] == 'K06') $record['job'] = 'Pensiunan';
		// elseif($record['kd_kerjaan'] == 'K04') $record['job'] = 'Wiraswasta';
		
        if(($this->P['time_birth']==":")||(!$this->P['time_birth'])){
            $waktulhr = '00:00:00';
        }else{
            $waktulhr = $this->P['time_birth'];
        }
        
		$record["title"] = $this->P['title2'];
		$record["name_family"] = $this->P['name_family'];
		$record["name_marga"] = $this->P['name_marga'];
		$record["name_real"] = strtoupper($this->P['name_real']);
		$record["workplace"] = $this->P['workplace'];
		$record["birth_place"] = $this->P['birth_place'];
   		$date_birth = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";//$this->P['tgl1'];//
		$record["date_birth"] = $date_birth;
        $record["time_birth"] = $waktulhr;
		$record["sex"] = $this->P['sex'];	
		$record["status"] = $this->P['status'];	
		$record["addr_str"] = $this->P['addr_str1'];
		$record["addr_str1"] = $this->P['addr_str1'];
		//$record["job"] = $this->P['job'];
		$record["addr_zip"] = $this->P['addr_zip'];
		$record["kelurahan"] = $this->P['kelurahan'];
		$record["kecamatan"] = $this->P['kecamatan'];
		$record["kabupaten"] = $this->P['kabupaten'];
		$record["addr_province"] = $this->P['province'];				
		$record["ethnic_orig"] = $this->P['ethnic_orig'];
		$record["citizenship"] = $this->P['citizenship'];
		$record["ph_code"] = $this->P['ph_code'];
		$record["ph_nr"] = $this->P['ph_nr'];	
		
		$record["ph_code2"] = $this->P['ph_code2'];
		$record["ph_nr2"] = $this->P['ph_nr2'];
		$record["ph_code3"] = $this->P['ph_code3'];
		$record["ph_nr3"] = $this->P['ph_nr3'];
    	$record["ph_code4"] = $this->P['ph_code4'];
		$record["ph_nr4"] = $this->P['ph_nr4'];
		$record["ph_code5"] = $this->P['ph_code5'];
		$record["ph_nr5"] = $this->P['ph_nr5'];
		$record['karyawan_rumah_sakit'] = $this->get_var('karyawan_rumah_sakit');
		
		$record["nomor_1"] = $this->P['nomor_1']; //NEW RHX
		$record["nomor_2"] = $this->P['nomor_2']; //NEW RHX
		$record["mobile_nr"] = $this->P['mobile_nr'];
		$record["mobile_nr1"] = $this->P['mobile_nr1'];
		$record["office_ph_code"] = $this->P['oph_code'];
		$record["office_ph_nr"] = $this->P['oph_nr'];
		$record["office_addr"] = $this->P['off_addr'];
		$record["fax_code"] = $this->P['fax_code'];
		$record["fax_nr"] = $this->P['fax_nr'];
		$record["email"] = $this->P['email'];
		$record["civil_status"] = $this->P['civil_status'];					
		$record["kd_last_education"] = $this->P['kd_last_edu']; //isinya kode dari tbl pendidikan, di set di masterdata
		$record["other_id"] = $this->P['other_id'];
		$record["other_id_nr"] = $this->P['other_idnr'];
		$record["nat_id_nr"] = $this->P['nat_idnr'];
		$record["religion"] = $this->P['religion'];
		$record["guarantor"] = $this->P['guarantor'];
		$record["blood_group"] = $this->P['blood_group'];


		$record["alergy"] = $this->P['alergy'];



		$record["contact_person"] = $this->P['contact_person'];
		$record["contact_relation"] = $this->P['contact_relation'];
		$record["contact_addr"] = $this->P['contact_addr'];
		$record["contact_city"] = $this->P['c_city'];
		$record["contact_zip"] = $this->P['contact_zip'];
		$record["contact_kelurahan"] = $this->P['contact_kelurahan'];
		$record["contact_kecamatan"] = $this->P['contact_kecamatan'];
		$record["contact_kabupaten"] = $this->P['contact_kabupaten'];
		$record["contact_province"] = $this->P['contact_prov'];
		$record["contact_ph_code"] = $this->P['contact_phcode'];
		$record["contact_ph_nr"] = $this->P['contact_phnr'];
		$record["contact_mobile_nr"] = $this->P['contact_mobilenr'];
		$record["vip_position"] = ($this->P['vip_position']=='')?"null":$this->P['vip_position'];
		//$record["is_dead"] = 'f';
		//$record["is_emp"] = 'f';
		//$record["is_doctor"] = 'f';
		//$record["is_nurse"] = 'f';
		$record["modify_id"] = $_SESSION['userdata']->pid;
		$record["create_id"] = $_SESSION['userdata']->pid;
		$record["modify_time"] = date("Y-m-d H:i:s",time());
		//$record['kd_kerjaan'] = $this->P['kd_kerjaan'];
		$record['no_ktp'] = $this->P['no_ktp'];
		$record['kampung'] = $this->P['kampung'];
		$record['rt'] 	= $this->P['rt'];
		$record['rw'] 	= $this->P['rw'];
		$record['ayah'] = $this->P['ayah'];
		$record['ibu'] 	= $this->P['ibu'];
		$record['sutri'] = $this->P['sutri'];
		$record['kerja_ayah'] = $this->P['kerja_ayah'];
		$record['kerja_ibu'] 	= $this->P['kerja_ibu'];
		$record['kerja_sutri'] = $this->P['kerja_sutri'];
		//tambahan by luthfi < luthfi.mawardi@gmail.com >
		$record["ifirm_id"] = $this->P['ifirm_id'];
		$record["firm_member"] = $this->P['firm_member'];
		$record["bagian"] = $this->P['bagian'];
		$record["subgroup"] = $this->P['subgroup'];
		$record["nopeg"] = $this->P['nopeg'];
		$record["nama_pegawai"] = $this->P['nama_pegawai'];
		$record["hub_pegawai"] = $this->P['hub_pegawai'];
		$record["name_nick"] = $this->P['name_nick'];
    $record['old_rm'] = $this->get_var('old_rm');//add icep
    $record['sutri_nat_id_nr'] = $this->P['sutri_nat_idnr'];//add icep
    $record['suku']= $this->get_var('suku');

    // ALAMAT KTP
    $record["addr_ktp"] = $this->P['addr_ktp'];
    $record["kelurahan_ktp"] = $this->P['kelurahan_ktp'];
    $record["kecamatan_ktp"] = $this->P['kecamatan_ktp'];
    $record["kabupaten_ktp"] = $this->P['kabupaten_ktp'];
    $record["province_ktp"] = $this->P['province_ktp'];
    $record["zip_code_ktp"] = $this->P['zip_code_ktp'];
    $record["ph_code_ktp"] = $this->P['ph_code_ktp'];
    $record["ph_nr_ktp"] = $this->P['ph_nr_ktp'];
    $record["contact_email"] = $this->P['contact_email'];

    // Darimanakah pasien mengetahui tentang rumah sakit ini ?
    $get_information_this_hospital = $this->P['get_information_this_hospital'];
    if($get_information_this_hospital && is_array($get_information_this_hospital) && count($get_information_this_hospital) > 0) foreach($get_information_this_hospital as $k => $v) {
    	$infoHospital .= $v . ',';
    }
    $infoHospital = rtrim($infoHospital, ',');
    $record["get_information_this_hospital"] = $infoHospital;

    // s: blacklist status
    $record["is_blacklist"] = $this->get_var('is_blacklist');
    $record["ket_blacklist"] = $this->get_var('ket_blacklist'); 
    $record["bsid"] = $this->get_var('bsid');
    // e: blacklist status
	
	// konsolidasi
    $record["primary_pid"] = $this->get_var('primary_pid','','txt');
	// konsolidasi

	$record['ihs_pasien'] = $this->get_var('ihs_pasien','','text');
	$record["satusehat_nama"] = $this->P['satusehat_nama'];

    return $record;
  }/*}}}*/

	/** medis menu */
	function _get_med_menu($base,$regpid)/*{{{*/
	{
		$tpl = $base->_get_tpl('med_menu.html');
		$pid = $this->get_var('pid');
		if (!$regpid)
		{
			$regpid = $base->dbGetOne("SELECT max(regpid) FROM regpatient WHERE pid=$pid");
		}    
    		
		if ($pid == '')
		{
      			$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'");
    	}
		
		//cek kematian
		if ($regpid) {
			$sql = "SELECT reg_status FROM regpatient WHERE regpid='$regpid'";
			$reg_status = $base->dbGetOne($sql);
			if ($reg_status=='dead')
			{
				$tpl->assign('CATRPMATI','<tr><td height="20" valign="middle" class="TDBorder" onmouseout="this.style.backgroundColor=\'#E4E4E4\'" onmouseover="this.style.backgroundColor=\'#C1C1C1\'" style="BACKGROUND-COLOR: #E4E4E4"><strong>- <a href=\'?mod=patient_rpm&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\' onClick="popFullScreen(this.href);return false;">Resume '.$base->getLang('Kematian').'</a></strong></td></tr>');
			}
			else $tpl->assign('CATRPMATI','');
		}
		else 
			$tpl->assign('CATRPMATI','');
		
		/*
		$sq_did="SELECT A.current_dept_nr FROM regpatient A INNER JOIN person B ON A.pid=B.pid WHERE B.pid='$pid' AND A.regpid='$regpid'";
		$did_2=$base->dbGetOne($sq_did);
		*/
		
		// cek baby detail
		$sqc = "SELECT mcid FROM mom_child WHERE childpid=$pid";
		$rc = $base->dbQuery($sqc);
		if($rc->EOF) $none_bayi = 'none';
		else $none_bayi = '';
		// cek baby detail
		
    		$tpl->assign(array(
			'VREGPID'  =>$regpid,
      		'PID'  => $pid . "&" . MYSID,
	  		'Data_Medis'=>$base->getLang('data medis'),
	  		'Data_Identitas_Pasien'=>$base->getLang('Data Identitas Pasien'),
	  		'Cetak_R2K' =>$base->getLang('Cetak R2K'),
	  		'Lap.Radiologi' =>$base->getLang('Laporan Radiologi'),
	  		'Lap.Laboratorium'=>$base->getLang('Laporan Laboratorium'),
	  		'Lap.Perkembangan_Poli' =>$base->getLang('Laporan Perkembangan Poli'),
	  		'Data_Kunjungan_Pasien' =>$base->getLang('Data Kunjungan Pasien'),
			'Data_Operasi_Pasien' =>$base->getLang('Data Operasi Pasien'),
			'Data Kelahiran Bayi'	=>$base->getLang('Data Kelahiran Bayi'),
			'SID'					=>	MYSID,
			
			'none_bayi'			=>	$none_bayi,
    		));

		return $tpl;
	}/*}}}*/

	/** ops menu cek jenis pasien admit untuk menu pasien*/
	function _get_ops_menu($base,$regpid,$isout)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_ops_menu.html');
		$tpl->defineDynamicBlock(array('rawat'=>'rawat','out','drgicd','persalinan'=>'persalinan','mcu','out1','nutrient_order'));
	
		$tpl_jln = &$tpl->defineDynamicBlock('jalan');
		$tpl_jln->defineDynamicBlock(array('rad','lab','diag','igd','rehab','gizi','odc', 'rehab2', 'konsul'));
		$tpl_jln->assign('rehab2', '');
		
		$tpl_jln->assignDynamic('diag',array('URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] )));

		$pid = $this->Q['pid'];
		if (!$pid) $pid = $this->P['pid'];
		if (!$pid) $pid = $base->dbgetOne("SELECT pid FROM regpatient WHERE regpid='{$regpid}'");

    		// Status tagihan pasien, 2005/06/17 14:51:32, Firman.
    		$is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = {$regpid} LIMIT 1");
    		$tpl->defineDynamicBlock('bill_status');
    		//print "is_inpatient: $is_inpatient";
    		
    		// MENU nutrient order
    		$tpl->assign(array(
				'PID'      	=> $pid,
				'Nutrient_Order'=> $base->getLang('Konsultasi Gizi')." Order",
				'URL_HTTP' 	=> str_replace('https:','http:',$base->kcfg['url']),
				'REGPID'   	=> $regpid,
				'SID'	   	=> MYSID
		));
		
    		
    		
    		if ($is_inpatient == 't'){
        		$bill_status = $base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid = {$regpid} LIMIT 1");
        		//print "bill_status: $bill_status";
        		switch ($bill_status) {
	            		case 0:
	                		$bill_status_icon = 'post_discussion.gif';
	                		$bill_status_text = ''.$base->getLang('Belum siap pulang').'';
	                		$bg = '#D8D3C0';
	                		break;
	            		case 1:
	                		$bill_status_icon = 'graph.gif';
	                		$bill_status_text = ''.$base->getLang('Pasien siap pulang').'';
	                		$bg = '#FFB888';
	                		break;
	            		case 2:
	                		$bill_status_icon = 'ceklist.gif';
	                		$bill_status_text = ''.$base->getLang('Telah dikonfirmasi').'';
	                		$bg = '#CC99FF';
	                		break;

	                	case 3:
	                		$bill_status_icon = 'ceklist.gif';
	                		$bill_status_text = ''.$base->getLang('Telah dikonfirmasi').'';
	                		$bg = '#CC99FF';
	                		break;
        		}
	        	/*//ary 
		        if(($bill_status==2)&&($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid = {$regpid} LIMIT 1")=='t'))
		        {
		          $bill_status_icon = 'waiting.gif';
		          $bill_status_text = 'Batal Keluar';
		          $bg = '#FFCC33';
		        }*/
	
	        	$tpl->assignDynamic('bill_status', array(
	            		'IMG_BILL_STATUS' => $bill_status_icon,
	            		'BILL_STATUS' => $bill_status,
	            		'BG' => $bg,
	            		'BILL_STATUS_TXT' => $bill_status_text
	        	));
	        	$tpl->parseConcatDynamic('bill_status');
    		} else {
        		$tpl->assign('bill_status', '');
    		}

	    	$catper = "";
	    	$tindakan = "";
	    	$admit_type = $this->get_admit_type($base,$regpid);
		
		$sql = "SELECT a.sex as ok FROM person a,regpatient b WHERE a.pid=b.pid and b.regpid='$regpid' AND b.current_dept_nr IN (5,18) and sex='f'";
		$pers = $base->dbgetOne($sql);
		if(!$pers )$tpl->Assign('persalinan','');
			    
		if ($admit_type == 0) { //rawat inap
      			$tpl->Assign(array(
				'jalan'=>'',
				'mcu'=>'',						
			));
			//$catper = "href=\"#\" onClick=\"popFullScreen('?mod=patient_ops&cmd=select_catper&regpid={$regpid}&pid={$pid}&".MYSID."');return false;\"";
	      		//$tindakan = "href=\"?mod=kunjungan_dokter&cmd=select_kunjungan&regpid={$regpid}&pid={$pid}&".MYSID."\"";
	      		$tpl->AssignDynamic('rawat',array(
				'PID'      => $pid,
				'REGPID'   => $regpid,
				'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
				'CATPER'   => "href=\"#\" onClick=\"popFullScreen('?mod=patient_ops&cmd=select_catper_bar&regpid={$regpid}&pid={$pid}&".MYSID."');return false;\"",
				'TINDAKAN' => "href=\"?mod=kunjungan_dokter&cmd=select_kunjungan&regpid={$regpid}&pid={$pid}&".MYSID."\""
			));
			$tpl->parseConcatDynamic('rawat');
			$tpl->assign('IS_RADIOLOGI','');
			$tpl->assignDynamic('drgicd',array(
				'PID'      => $pid,
				'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
				'REGPID'   => $regpid,
				'SID'	   => MYSID
		      	));
			$tpl->parseConcatDynamic('drgicd');
    		}

    	if (($admit_type == 1) || ($admit_type == 3))    {// jalan / odc
		$sql = "SELECT a.*,b.dept_code FROM regpatient a,department b WHERE a.current_dept_nr=b.did AND a.regpid=$regpid";//echo $sql;
		$rs = $base->dbquery($sql);

		if (!$rs->EOF){		
			if ($rs->fields['dept_code']=='rad') {//radiologi
				$tpl_jln->assign('gizi','');
				$tpl_jln->assign('rehab','');
				$tpl_jln->assign('diag','');
				$tpl_jln->assign('igd','');
				$tpl->assign('drgicd','');
				$tpl_jln->assign('lab','');
				$tpl_jln->assign('odc','');
				$tpl_jln->assign('konsul', '');
			
				if ($pid == 0) {
					$tpl_jln->defineDynamicBlock(array('olab', 'orad', 'rehab2'));
					$tpl_jln->assign('olab', '');
					$tpl_jln->assign('orad', '');
					$tpl_jln->assign('rehab2', '');
				}
			}
			elseif ($rs->fields['dept_code']=='lab') //laboratorium
			{
				$tpl_jln->assign('odc','');
				$tpl_jln->assign('gizi','');
				$tpl_jln->assign('rehab','');
				$tpl_jln->assign('rad','');
				$tpl_jln->assign('diag','');
				$tpl_jln->assign('igd','');
				$tpl->assign('drgicd','');
				$tpl_jln->assign('konsul', '');

				if ($pid == 0) {
					$tpl_jln->defineDynamicBlock(array('olab', 'orad', 'rehab2'));
					$tpl_jln->assign('olab', '');
					$tpl_jln->assign('orad', '');
					$tpl_jln->assign('rehab2', '');
				}
			}
			elseif ($rs->fields['dept_code']=='hemo') //hemodialisa
			{
				$tpl_jln->defineDynamicBlock(array('olab','orad'));
				$tpl_jln->assign('olab','');
				$tpl_jln->assign('orad','');
			
				$tpl_jln->assign('konsul', '');
				$tpl_jln->assign('odc','');
				$tpl_jln->assign('rehab','');
				$tpl_jln->assign('gizi','');
				$tpl_jln->assign('rad','');
				$tpl_jln->assign('lab','');
				$tpl_jln->assign('igd','');
										
				if ($pid == 0) {
					$tpl_jln->defineDynamicBlock(array('olab', 'orad', 'rehab2'));
					$tpl_jln->assign('olab', '');
					$tpl_jln->assign('orad', '');
					$tpl_jln->assign('rehab2', '');
				}
			}		
			elseif ($rs->fields['dept_code']=='rehab') // Rehabilitasi Medik
			{
				/** BUGS FIXED.
				 *
				 * Saving diagnosa failure, jmid is EMPTY.
				 *
				 * @author Firman Wandayandi <firman@php.net>, 2004/11/11 15:01:17
				 */
				$jmid = $base->dbGetOne("SELECT jmid FROM jangmed_order WHERE regpid = $regpid");
		
				$tpl_jln->assign('odc','');
				//$tpl_jln->assign('rehab','');
				$tpl_jln->assign('gizi','');
				$tpl_jln->assign('lab','');
				$tpl_jln->assign('rad','');
				//$tpl_jln->assign('diag','');
				$tpl_jln->assign('igd','');
				$tpl->assign('drgicd','');
				$tpl_jln->assign('konsul','');

				///* Quoted, remove rehabilitasi medik menu
				// * Firman Wandayandi <firman@php.net>, 2005/01/05 10:33:13
				$tpl_jln->assignDynamic('rehab',array('JMID'=>$this->get_var('jmid')));
				if ($pid == 0) {
					$tpl_jln->defineDynamicBlock(array('olab', 'orad'));
					$tpl_jln->assign('olab', '');
					$tpl_jln->assign('orad', '');
					//$tpl_jln->assign('rehab2', '');
				}//*/
			}
			elseif ($rs->fields['dept_code'] == 'odc') // Rehabilitasi Medik
			{		
			  $tpl_jln->assign('rehab','');
			  $tpl_jln->assign('gizi','');
			  $tpl_jln->assign('lab','');
			  $tpl_jln->assign('rad','');
		//      $tpl_jln->assign('diag','');
			  $tpl_jln->assign('igd','');
			  $tpl->assign('drgicd','');
			  $tpl_jln->assign('konsul', '');
			}
			elseif ($rs->fields['dept_code']=='gizi') // Konsultasi Gizi
			{
				/** BUGS FIXED.
				*
				* Saving diagnosa failure, jmid is EMPTY.
				*
				* @author Firman Wandayandi <firman@php.net>, 2004/11/11 15:01:17
				*/
				$jmid = $base->dbGetOne("SELECT jmid FROM jangmed_order WHERE regpid = $regpid");
				
				$tpl_jln->assign('odc','');
				$tpl_jln->assign('rehab','');
				$tpl_jln->assign('lab','');
				$tpl_jln->assign('rad','');
				$tpl_jln->assign('diag','');
				$tpl_jln->assign('igd','');
				$tpl->assign('drgicd','');
				$tpl_jln->assign('konsul', '');
				$tpl_jln->assignDynamic('gizi',array('JMID'=>$this->get_var('jmid')));
				//$tpl_jln->assignDynamic('gizi',array('JMID'=>"290"));
				//die($this->get_var('jmid')."huhuy");
				if ($pid == 0) {
					$tpl_jln->defineDynamicBlock(array('olab', 'orad', 'rehab2'));
					$tpl_jln->assign('olab', '');
					$tpl_jln->assign('orad', '');
					$tpl_jln->assign('rehab2', '');
				}
			}
			elseif ($rs->fields['dept_code']=='ugd' || $rs->fields['dept_code']=='ponek') //igd & igd_ponek
			{
				$tpl_jln->assign(array(
					'odc'=>'',
					'gizi'=>'',
					'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
					'rehab' =>'',
					'rad' => '',
					'lab' => '',
					'VDEPTNA'=>'IGD',
					'is_poly'=>'f',
				));
				$tpl->assignDynamic('drgicd',array(
					'PID'      => $pid,
					'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
					'REGPID'   => $regpid,
					'SID'			 => MYSID
				));
				$tpl->parseConcatDynamic('drgicd');
			}
			else //poly
			{			
				$tpl_jln->assign(array(
					'odc' 	=>'',
					'rehab' =>'',
					'gizi' 	=>'',
					'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
					'rad' 	=> '',
					'lab' 	=> '',
					'VDEPTNA'=>'Poliklinik',
					'is_poly'=>'t',
											
				));
				
				$tpl->assign('rawat','');			
				$tpl->assignDynamic('drgicd',array(
					'PID'      	=> $pid,
					'URL_HTTP' 	=> str_replace('https:','http:',$base->kcfg['url'] ),
					'REGPID'   	=> $regpid,
					'SID'		=> MYSID
				));
				$tpl->parseConcatDynamic('drgicd');
			}
		}


		//mcu
		if($rs->fields['dept_code']!='mcu') $tpl->Assign('mcu','');
		$tpl->Assign('rawat','');
		$tpl->AssignDynamic('jalan',array(
			'SID'    => MYSID,
			'PID'      => $pid,
			'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
			'REGPID'   => $regpid));
		$tpl->parseConcatDynamic('jalan');			
    }	
		// get locid
      /*
		$locid = $this->get_var('locid');
		if($locid == '')
		{
			$rs  = $base->dbquery("select locid from laboratory_order_chem where regpid='$regpid'");
			$locid = $rs->fields['locid'];
		}
    */
    //mcu
    $sql = "SELECT b.dept_code FROM regpatient a,department b WHERE a.current_dept_nr=b.did AND a.regpid=$regpid";
    $mcu=$base->dbGetOne($sql);
    if($mcu=='mcu')
    {
      $tpl->Assign(array(
            'rawat'=>'',
            'jalan'=>'',
            'drgicd'=>'',
            ));
    }
	 $rs_note  = $base->dbQuery("select is_closed from note_patient where regpid='$regpid'");
	 $note_stat = 0;
	 while(!$rs_note->EOF)
	 {
	 	if($rs_note->fields['is_closed']=='f')
		{
			$note_stat++;
		}
		$rs_note->movenext();	
	 }
    $tpl->assign(array(
				'PID'    => $pid,
				'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
				'REGPID' => $regpid,
				//'VLOCID' => $locid,
//        'CATPER' => $catper,
//        'TINDAKAN' => $tindakan,
        'OUT'    => $base->getLang('Pasien Keluar'),
        'SID'    => MYSID,
		'Data_Perawatan'		=>$base->getLang('data perawatan'),
		'Pmk_Alat_di_Ruangan'	=>$base->getLang('Pemakaian Alat di Ruangan'),
		'Tindakan_Medis'		=>$base->getLang('Tindakan Medis'),
		'Cat.Perawatan'			=>$base->getLang('Cat Perawatan'),
		'Cat.Perkembangan'		=>$base->getLang('Catatan Perkembangan'),
		'Konsultasi'			=>$base->getLang('Konsultasi'),
		'Detail_Radiologi'		=>$base->getLang('Detil Radiologi'),
		'Laboratorium'			=>$base->getLang('Laboratorium'),
		'Lap.Rehab_Medik'		=>$base->getLang('Lap Rehab Medik'),
		'Lap.Konsultasi_Gizi'	=>$base->getLang('Lap. Konsultasi Gizi'),
		'Cetak_R2MD'			=>$base->getLang('Cetak R2MD'),
		'Resume_Medis'			=>$base->getLang('Resume Medis'),
		'Ruang_Operasi'			=>$base->getLang('Ruang Operasi'),
		'Paket_Rumah_Bersalin'	=>$base->getLang('Paket Rumah Bersalin'),
		'Order_Laboratorium'	=>$base->getLang('Order Laboratorium'),
		'Order_Radiologi'		=>$base->getLang('Order Radiologi'),
		'Order_Rehab_Medik'		=>$base->getLang('Order Rehab Medik'),
		'Rehabilitasi_Medik'	=>$base->getLang('Rehab Medik'),
		'Tindakan_Medis'		=>$base->getLang('Tindakan Medis'),
		'Perkembangan_Ra-In'	=>$base->getLang('Perkembangan Rawat Inap'),
		'Konsultasi_Gizi'		=>$base->getLang('Konsultasi Gizi'),
		'Ruang_Operasi'			=>$base->getLang('Ruang Operasi'),
		'Makanan'				=>$base->getLang('Makanan'),
		'Pmk_Obat_dan_Alkes'	=>$base->getLang('Pemakaian Obat dan Alat kesehatan'),
		'Ruang_Bersalin'		=>$base->getLang('Ruang Bersalin'),
		'Data_Kelahiran_Bayi'	=>$base->getLang('Data Kelahiran Bayi'),
		'Cetak_R2P_Perinatal'	=>$base->getLang('Cetak R2P Perinatal'),
		'Cetak_R2P_Obstetrik'	=>$base->getLang('Cetak R2P Obstetrik'),
		'Batal_Keluar'			=>$base->getLang('Batal Keluar'),
		'Data_Dasar_Ringkasan_Pengkajian' =>$base->getLang('Data Dasar Pasien'),
        'BATALREG' 				=> $base->getLang('Batal Pendaftaran Pasien'),
		'check_list'			=> $base->getLang('Check List Patient'),
		  'VIMGNOTES'	=> ($note_stat > 0) ? '<img src="images/icon/present.gif" width="16" height="16" align="absmiddle" border="0">' : '',
          ));

		if (($regpid == '') || ($isout == 't'))
		{
			$tpl->Assign('out','');
			$nextregpid=$base->dbGetOne("SELECT regpid FROM regpatient WHERE regpid > '{$regpid}' AND pid='{$pid}'");
			#$is_billed=$base->dbGetOne("SELECT bpid FROM bill_patient WHERE regpid='{$regpid}' LIMIT 1");
			if(!(($is_inpatient=='t')&&($bill_status==2)&&(empty($nextregpid))))
			$tpl->Assign('out1','');		
		}
		else
		  $tpl->Assign('out1','');
//		if ($_SESSION['userdata']->is_admin != 't') $tpl->Assign('out1','');	

		if ($is_inpatient=='f' && $isout == 't')
		  $tpl->Assign('DISPLAYBATALKELUARRJ','');
		else
		  $tpl->Assign('DISPLAYBATALKELUARRJ','style="display:none"'); 

		
		return $tpl;
	}/*}}}*/

  /** @return block untuk menu pasien yg akan mau admit (sebelah kanan) */
	function _get_admit_menu($base,$pid,$blocked = false, $is_perj = false, $regpid=0,$poid=0)/*{{{*/
	{
    	if(@intval($pid)==0)
    	{
        	$tpl2 = $base->_get_tpl('patient_admit_menu_bebas.html');	
    	}
    	else 
    	{//$blocked = false;
    		if($blocked)
    		{
    			$tpl2 = $base->_get_tpl('patient_admit_menu_blocked.html');
    			$msg_belum_bayar = 'Note : '.$base->getLang('Diblokir oleh sistem').'';
    			$tpl2->assign('ALERT'	, $msg_belum_bayar);
    		}
    		else
            {

            	# CEK PEMUTIHAN 
            	$is_pemutihan = $base->dbGetone("SELECT is_pemutihan FROM person where pid = '".$pid."'");
            	if($is_pemutihan == 't')
            	{
            		$tpl2 = $base->_get_tpl('patient_admit_menu_blocked.html');
    				$msg_belum_bayar = 'Note : '.$base->getLang('RM ini sudah di putihkan').'';
    			$tpl2->assign('ALERT'	,$msg_belum_bayar);
            	}
            	else
            	{

	                $tpl2 = $base->_get_tpl('patient_admit_menu.html');
	                $tpl2->defineDynamicBlock('list');
					$is_doc = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid={$_SESSION['userdata']->pid}");
					//untuk dokter tidak bisa mendaftarkan pasien
	                if($is_doc=='t')
					{
						//Untuk Menu Kanan dibuat dinamis. Data2 menu disimpan di file config/config.inc By cx
						foreach($base->kcfg['listmenu'] AS $key => $value)
						{
							$tpl2->assignDynamic('list',array(
									'VLINK'       => '',
									'VTITLE_MENU' => $key,
									'VCLICK'	  => 'onclick="alert(\'Akses ditolak!!\'); return false;";',
									));
							$tpl2->parseConcatDynamic('list');
						}
					}
					else
					{
						//Untuk Menu Kanan dibuat dinamis. Data2 menu disimpan di file config/config.inc By cx
						foreach($base->kcfg['listmenu'] AS $key => $value)
						{
							$tpl2->assignDynamic('list',array(
									'VLINK'       => $value,
									'VTITLE_MENU' => $key,
									'VCLICK'	  => '',
									));
							$tpl2->parseConcatDynamic('list');
						}
					}
									
									# Erik : hanya untuk develop, kalo dah beres di convert ke yang real, dan sintak ini ditutup
									/*if($_SESSION['userdata']->pid==2) {
										$tpl2->assignDynamic('list',array(
										'VLINK'       => '?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj={IS_PERJ}&pid={PID}',
										'VTITLE_MENU' => 'Rehab Medik (Develop)'));
	                    				$tpl2->parseConcatDynamic('list');
									}*/
            	}

            }
    			
    	}
       //if ($_SESSION['userdata']->pid=='1') var_dump($regpid);
	   #if ($_SESSION['userdata']->pid=='1') var_dump($_SESSION['userdata']);
        $regpid = $this->get_var('regpid');// untuk mengembalikan nilai regpid
        $tpl2->assign(array(
          'PILIH'   => $base->getLang('Pilih layanan'),
		  'Data_Medis' => $base->getLang('Data Medis'),
					'PESAN_KAMAR_RAWAT_INAP'  => $base->getLang('Pesan Kamar Rawat Inap '),
          'RAWAT_JALAN'  => $base->getLang('Rawat Jalan'),
          'RAWAT_INAP'  => $base->getLang('Rawat Inap'),
          'UGD'  => $base->getLang('UGD'),
		  'IS_PERJ'	=>	$is_perj,
			'Laboratory'=>$base->getLang('Laboratory'),
			'Laboratorium'=>$base->getLang('Laboratorium'),
			'Radiologi'=>$base->getLang('Radiologi'),
			'Konsultasi_Gizi'=>$base->getLang('Konsultasi Gizi'),
			'Rehabilitasi_Medik'=>$base->getLang('Rehabilitasi Medik'),
			'IGD'=>$base->getLang('IGD'),
			'Poliklinik'=>$base->getLang('Poliklinik'),
			'Hemodialisa'=>$base->getLang('Hemodialisa'),
			'Fasilitas'=>$base->getLang('Fasilitas'),
			'Ambulance'=>$base->getLang('Ambulance'),
            //edit link Icep 29-juli-2011
            'REGPID' => $regpid,
			'POID'		=>$poid,
	        'PID'  => $pid . "&" . MYSID));
		return $tpl2;
	}/*}}}*/

	function _get_admit_menu_01082011($base,$pid,$blocked = false, $is_perj = false)/*{{{*/
	{
    	if(@intval($pid)==0)
    	{
        	$tpl2 = $base->_get_tpl('patient_admit_menu_bebas.html');	
    	}
    	else 
    	{//$blocked = false;
    		if($blocked)
    		{
    			$tpl2 = $base->_get_tpl('patient_admit_menu_blocked.html');
    			$msg_belum_bayar = 'Note : '.$base->getLang('Diblokir oleh sistem').'';
    			$tpl2->assign('ALERT'	, $msg_belum_bayar);
    		}
    		else
            {
                $tpl2 = $base->_get_tpl('patient_admit_menu.html');
                $tpl2->defineDynamicBlock('list');
                
                //Untuk Menu Kanan dibuat dinamis. Data2 menu disimpan di file config/config.inc By cx
                foreach($base->kcfg['listmenu'] AS $key => $value)
                {
                    $tpl2->assignDynamic('list',array(
                            'VLINK'       => $value,
                            'VTITLE_MENU' => $key));
                    $tpl2->parseConcatDynamic('list');
                }
								
								# Erik : hanya untuk develop, kalo dah beres di convert ke yang real, dan sintak ini ditutup
								/*if($_SESSION['userdata']->pid==2) {
									$tpl2->assignDynamic('list',array(
									'VLINK'       => '?mod=patient_admit_rehab&cmd=admit_rehab_dev&is_perj={IS_PERJ}&pid={PID}',
									'VTITLE_MENU' => 'Rehab Medik (Develop)'));
                    				$tpl2->parseConcatDynamic('list');
								}*/
            }
    			
    	}
    	
        $tpl2->assign(array(
          'PILIH'   => $base->getLang('Pilih layanan'),
		  'Data_Medis' => $base->getLang('Data Medis'),
					'PESAN_KAMAR_RAWAT_INAP'  => $base->getLang('Pesan Kamar Rawat Inap '),
          'RAWAT_JALAN'  => $base->getLang('Rawat Jalan'),
          'RAWAT_INAP'  => $base->getLang('Rawat Inap'),
          'UGD'  => $base->getLang('UGD'),
		  'IS_PERJ'	=>	$is_perj,
			'Laboratory'=>$base->getLang('Laboratory'),
			'Laboratorium'=>$base->getLang('Laboratorium'),
			'Radiologi'=>$base->getLang('Radiologi'),
			'Konsultasi_Gizi'=>$base->getLang('Konsultasi Gizi'),
			'Rehabilitasi_Medik'=>$base->getLang('Rehabilitasi Medik'),
			'IGD'=>$base->getLang('IGD'),
			'Poliklinik'=>$base->getLang('Poliklinik'),
			'Hemodialisa'=>$base->getLang('Hemodialisa'),
			'Fasilitas'=>$base->getLang('Fasilitas'),
			'Ambulance'=>$base->getLang('Ambulance'),
	        'PID'  => $pid . "&" . MYSID));
		return $tpl2;
	}/*}}}*/
	
	function get_messageDoubleRM($base, $pid, $rs)
	{
		if($pid != '')
		{
			$rs = $base->dbquery("SELECT a.* FROM person a,person b WHERE a.pid = b.merge_pid AND b.pid = ".$pid);
		}
			
		$tplD = $base->_get_tpl('patient_admit_menu_blocked.html');
		$alert = $base->getLang("Pasien ini tidak diaktifkan dan dialihkan ke : ") . "<br>";
		$alert .= $base->getLang('No. RM') .  " : <strong>" . $this->get_medical_record_id($rs->fields['pid']) . '</strong><br>';
		$alert .= $base->getLang('Nama') .  " : <strong>" . $rs->fields['name_real']."</strong>";
		$tplD->assign(array(
			'PILIH'		=> $base->getLang('Pilih layanan'),
			'ALERT'		=> $alert,
		));
			
		return $tplD;
	}

  /** @return block untuk mendapatkan referrer dokter */
	function _get_referrer_dr($base,$ref_dr,$regpid)/*{{{*/
	{		
		$regpid=@intval($regpid);
		$rs=$base->dbquery("select referrer_dr,referrer_internal_dr,referrer_name,rdid from regpatient where regpid='$regpid'");

		if(strtolower($ref_dr)=='keinginan sendiri'){
				return $perujuk=$ref_dr;
		}elseif(strtolower($ref_dr)=='dari luar'){
				return $perujuk=$rs->fields['referrer_name'];
		}elseif(strtolower($ref_dr)=='dokter bmc'){
				return $perujuk = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
		}		

	}/*}}}*/

	function check_is_blocked($base, $upid)
	{
		/***** BUAT NGECEK APAKAH PASIEN MASIH PUNYA TAGIHAN *****/
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		if($_SESSION['force_register'][$upid]!='t')
		{
			$sql = "SELECT 	't' 
					FROM 	bill_patient_row a, regpatient b 
					WHERE 	a.bpid IS NOT NULL AND a.is_paid='f'
							AND b.pid=".$upid." AND b.pid<>0
							AND a.regpid = b.regpid
					LIMIT 1";//echo $sql;
			$ada_belum_bayar = $base->dbGetOne($sql);
			$blocked = ($ada_belum_bayar == 't')? true : false;
		}
		else
		{
			unset($_SESSION['force_register'][$upid]);
			$blocked = false;
		}
		// ---------------- //
			$blocked = false;
		// ---------------- //
		
		$sql = "SELECT	't' 
						FROM 		regpatient b
						WHERE 	b.is_discharged='f' AND b.is_inpatient='t' AND b.pid<>0
										AND b.pid='".$upid."'
						LIMIT 1";//echo $sql;
		$ada_belum_keluar = $base->dbGetOne($sql);
		$blocked = ($ada_belum_keluar == 't')? true : false;
		
		return $blocked;
		/***               ----------------                  *****/	
	}


	function sub_patient_history_soap($base)/*{{{*/
	{
	
	
	
	
	
	}/*}}}*/	

	// begin : haekal
	function sub_patient_history($base)
	{
		$tpl = $base->_get_tpl('patient_history.html');
		
		$satu=$this->get_var('cd',0);
		$pid    = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $mod = 'kasir_act_add_bill';
        $referrer = $this->get_var('referrer', 'kasir');
        $editmode = $this->get_var('editmode', 'n');
		$step = $this->get_var('step');
		
		
		if($satu==0)
			$tpl = $base->_get_tpl('patient_history.html');
		else
			$tpl = $base->_get_tpl('patient_history_soap.html');
		
		// TEMPORARY EDIT
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid;
		$cdnr = $base->dbGetOne($sql);
		if($cdnr == 27 && $pid==0)
		{
			$tpl = $base->_get_tpl('bill_rawat_jalan_mcu.html');
		}
		
		
        $tpl->defineDynamicBlock(array(
            'row',
            'pdetail',
            'block_jaminan_kelas',
            'block_edit_step'
        ));
		/* dadan @ 4 mar 05 */
		if($referrer != 'keuangan')
		{
			$cur_bphid = $this->get_var('cb_bphid');
			$sql = "select '[Semua]' as hdrname,0 as bphid
					UNION ALL
					select replace(hdrname, 'Biaya ', '') as hdrname,bphid from bill_patient_header WHERE bphid in(2,4,5,16)
					";
			$rs_bphid = $base->dbQuery($sql);
			$onchan = "document.location='?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."&cb_bphid='+this.value+'&".MYSID."';";
			$cb_bphid = $rs_bphid->getMenu2('cb_bphid',$cur_bphid,false,false,0,'onChange="'.$onchan.'" class="textbox"');
			$ifirm_name = $this->get_firm_name_by_reg($base,$regpid);
			$tpl->assign(array(
				'SELECT_BPHID' 	=> "".$base->getLang('Biaya pelayanan')." ".$cb_bphid,
				'BABY_TO_MOM'	=> '',
				'DISP_DISC'		=> ($ifirm_name=='')?'':'none',
				//'DISP_DISC'		=> 'none',
			));
		}
		else
		{
			$tpl->assign(array(
				'SELECT_BPHID' 	=> "",
				'DISP_DISC'		=> 'none',
				
			));
			
			// MERGE bill bayi ke ibunya.
			// dadan. 2006-07-25
			
			// FIND out mom's pid
			$sql = "SELECT 	* FROM mom_child
					WHERE 	child_regpid=".$regpid."
							OR regpid=".$regpid.";
					";
			$rsmc = $base->dbQuery($sql);
			if(!$rsmc->EOF)
			{	
				// c = child;	m = mom;
				
				$mpid 		= $rsmc->fields['mompid'];
				$mregpid 	= $rsmc->fields['regpid'];
				$cpid 		= $rsmc->fields['childpid'];
				$cregpid 	= $rsmc->fields['child_regpid'];
				
				// AND mom's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$mregpid." AND bpid IS NULL";
				$open = $base->dbGetOne($sql);
				if($open!='') // BILL ibu masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="if(window.confirm(\''.$base->getLang('Gabung tagihan ?').'\'))window.location.replace(\'?mod=bill_merge_baby_to_mom&cregpid='.$cregpid.'&mregpid='.$mregpid.'&cpid='.$cpid.'&mpid='.$mpid.'&discharge_bayi=\'+document.getElementById(\'discharge_bayi\').checked+\''.'&'.MYSID.'\');">';
				else
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan ibu sudah ditutup.').'\');">';
				// AND child's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$cregpid." AND bpid IS NULL";
				$copen = $base->dbGetOne($sql);
				if($copen=='') // BILL bayi masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan bayi sudah ditutup.').'\');">';
					
				$tplb = $base->_get_tpl('bill_merge_baby_to_mom.html');
				
				$tplb->assign(array(
					'CPID'			=> $cpid,
					'CREGPID'		=> $cregpid,
					'MPID'			=> $mpid,
					'MREGPID'		=> $mregpid,
					'MERGE_BUTT'	=> $merge_butt,
				));
				$tpl->assign(array(
					'BABY_TO_MOM'	=> array($tplb , 'template'),
				));
			}
			else
			{
				$tpl->assign(array(
					'BABY_TO_MOM'	=> '',
				));
			}
			
		}
		
		//EDIT TAGIHAN
		$edit_tgl_butt = '<input type="button" name="Button" value="Edit '.$base->getLang('Tanggal').'" class="buttons" 
						onClick="NewWindow(\'?mod=bill_list_tanggal&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">&nbsp;';
		$tpl->assign(array(
			'EDIT_TANGGAL'	=> $edit_tgl_butt,
		));

			
        $billEditMode = 'false';
        $billSaved = 'false';
        $bill_status = $base->dbGetOne('SELECT bill_status FROM regpatient WHERE regpid = '. $regpid);
        if ($referrer == 'keuangan' && $bill_status != 2)
        {
            $step = $this->get_var('step', '');
            $is_new = $this->get_var('is_new', 'n');

            if (!isset($_SESSION['keuangan_data']['step']) || $is_new == 'y')
            {
                $_SESSION['keuangan_data']['step'] = '';
                $_SESSION['keuangan_data']['bill_status_saved'] = false;
            }

            if (!empty($step))
            {
                $_SESSION['keuangan_data']['step'] = $step;
                $billEditMode = 'true';
                $_SESSION['keuangan_data']['bill_status_saved'] = false;
            }
            else
            {
                if (!empty($_SESSION['keuangan_data']['step']) &&
                    $_SESSION['keuangan_data']['bill_status_saved'])
                {
                    $billEditMode = 'false';
                    $_SESSION['keuangan_data']['bill_status_saved'] = false;
                } elseif ($is_new != 'y') {
                    $billEditMode = 'true';
                }
            }

            $billSaved = $_SESSION['keuangan_data']['bill_status_saved'] ?
                         'true' : 'false';

            $steps = array(
                array(
                    'text'  => $base->getLang('Tambah Komponen Biaya'),
                    'name'  => 'tbhkom'
                ),
                array(
                    'text'  => $base->getLang('Jaminan Kelas Perawatan'),
                    'name'  => 'jaminkelas'
                ),
                array(
                    'text'  => $base->getLang('Edit Tagihan'),
                    'name'  => 'edittagihan'
                )
            );

            $sql = "SELECT is_inpatient, ifirm_id FROM regpatient WHERE regpid = $regpid ";
            $res = $base->dbQuery($sql);
            $row = $res->fetchRow();
            if ($row)
            {
                if ($row['is_inpatient'] == 'f' || !isset($row['ifirm_id']))
                {
                    unset($steps[1]);
                }
            }

            $vSteps = "<ol>\n";
            foreach ($steps as $kstep => $step) {
                $href = "?mod=kasir_lihat_bill&pid=$pid&regpid=$regpid&referrer=keuangan&step={$step['name']}&" . MYSID;
				if($step['name']=='jaminkelas')
					$vSteps .= '<li><a href="#" onClick="window.alert(\''.$base->getLang('Jaminan Kelas Perawatan dilakukan dikasir').' \n'.$base->getLang('setelah pasien dikeluarkan').'\');">'.$step['text'].'</a></li>';
				else
                	$vSteps .= sprintf('<li><a href="%s" title="%s" onClick="return checkMode(this.href);">%s</a></li>'."\n",
                                   $href, $step['text'],
                                   $_SESSION['keuangan_data']['step'] == $step['name'] ?
                                   '<font color="#ff0000"><b>' . $step['text'] . '</b></font>' :
                                   $step['text']);
            }
            $vSteps .= "</ol>\n";

            $tpl->assign('V_STEPS', $vSteps);
            $mod = 'keuangan_patient&cmd=bill_status_confirm';

            if ($_SESSION['keuangan_data']['step'] != 'jaminkelas' ||
                $row['is_inpatient'] == 'f' || !isset($row['ifirm_id']))
            {
                $tpl->assign('block_jaminan_kelas', '<input type="hidden" name="jkid" value="">');
            }

            if ($_SESSION['keuangan_data']['step'] == 'edittagihan')
            {
                $editmode = 'y';
            }
			$validator = $base->getLang('Validator');
			$vvalidator = $base->dbGetOne("SELECT CASE WHEN a.validator_id IS NOT NULL THEN (SELECT ':&nbsp;'||name_real FROM person WHERE pid=a.validator_id) ELSE NULL END as validator FROM regpatient a WHERE regpid=".$regpid);
        }
        else
        {
            $tpl->assign('block_edit_step', '');
        }

        $tpl->assign(array(
            'EDITMODE'  => $billEditMode,
            'BILLSAVED' => $billSaved,
			'VALIDATOR'	=> $validator,
			'VVALIDATOR'	=> $vvalidator,
        ));

        //edit / not edit mode
        if ($editmode != 'y')
        {
            $tipeisi = 'button';
            //$tpl->assign('EDITMODE', 'false');
        }
        else
        {
            //$tpl->assign('EDITMODE', 'true');
            /**
             * [QUOTED: Firman Wandayandi <firman@php.net>, 2005/02/14 15:53:46]
             * Aturan diubah
            if (!isset($_SESSION['kasir_data']['authenticated']) ||
                empty($_SESSION['kasir_data']['authenticated']))
            {
                die('<script language="javascript">'.
                    "window.location.replace('".
                    "?mod=kasir_lihat_bill&regpid=$regpid&pid=$pid&" . MYSID .
                    "');".
                    '</script>');
            }
            * [/QUOTED]
            */
            $tipeisi = 'text';
        }

        /*{{{ bill biasa*/
        $id_doc = '';
        $max    = 0; //nomer
        $max_mcu= 0; //nomer mcu
        $tothrg = 0; //total harga

        $bpid = $this->get_var('bpid');

        if ($bpid == '')
        {
            $tpl->assign('JAVA','');
        }
        else
        {
            $tpl->assign("JAVA","<script language=\"javascript\">if (confirm('Print ".$base->getLang('Tagihan')." ?')) popFullScreen('?mod=kasir_preview_bill&regpid={$regpid}&pid={$pid}&bpid={$bpid}&".MYSID."');</script>");
        }

        $this->_fill_static_bill($base,$tpl,$regpid);
        $this->_fill_dynamic_bill($base,$regpid,$pid,$id_doc,$tpl);

        //cari apakah ini pasien perusahaan ...
        $sqlp = "SELECT ifirm_id,is_inpatient,ins_pay_type FROM regpatient WHERE regpid=$regpid";
        $rsr = $base->dbquery($sqlp);
        $myifirm_id = $rsr->fields['ifirm_id'];
        $is_inpatient = $rsr->fields['is_inpatient'];
		$ins_pay_type = $rsr->fields['ins_pay_type'];
        if ($myifirm_id == '')
        {
            $myifirm_id = 'NULL';
            $tpl->assign('block_jaminan_kelas', '<input type="hidden" name="jkid" value="">');
        }

        $jkid = intval($this->get_var('jkid',0));
		/***** CHECK untuk patient perusahaan dan rawat inap ******/
		if($is_inpatient == 't' && $jkid == 0)
		{
			$jkid = $base->dbGetOne("	SELECT a.hcid FROM   vhotel_bed a, regpatient b
											WHERE  a.hbid = b.current_bed_nr AND b.regpid=".$regpid);
			$this->Q['jkid'] = $jkid;
		}
/*	
$sql = "
		SELECT
			a.*,c.ifirm_id,
			b.hdrname,b.tblname,b.fldname,b.is_show
			,get_bill_price_new(a.bphid,a.bill_id,$jkid,a.title,$myifirm_id,a.bphid_type) AS tarifkelas	
			,(CASE WHEN a.bphid = 16 THEN (
				SELECT e.is_paketrawat
				FROM transaksi e, transaksi_d f
				WHERE e.kode_trans = f.kode_trans AND
					  f.kode_trans_d = a.bill_id LIMIT 1)
			 ELSE NULL END
			) as must_show
		FROM bill_patient_row a,bill_patient_header b,regpatient c
		WHERE
			a.bphid=b.bphid AND a.regpid='$regpid' AND
			a.bpid IS NULL AND a.is_billed='f' AND c.regpid='$regpid'";
*/

/*
$sql = "
		SELECT
			a.*,c.ifirm_id,
			b.hdrname,b.tblname,b.fldname,b.is_show
			,get_bill_price_new(a.bphid,a.bill_id,$jkid,a.title,$myifirm_id,a.bphid_type) AS tarifkelas	
			,(CASE WHEN a.bphid = 16 THEN 't'
			 ELSE NULL END
			) as must_show
			,(CASE WHEN a.bphid=16 OR a.bphid=29 THEN (SELECT x.is_dijamin FROM transaksi_d x WHERE x.kode_trans_d=a.bill_id)
			 ELSE 'f' END
			) as is_dijamin, c.doctor_id as doc_id, c.is_malam 
		FROM bill_patient_row a,bill_patient_header b,regpatient c
		WHERE
			a.bphid=b.bphid AND a.regpid='$regpid' AND
			a.bpid IS NULL AND a.is_billed='f' AND c.regpid='$regpid'
			AND a.parent_bprid IS NULL";
*/

// copy query from pa luki	
$sql="SELECT
      a.*, c.ifirm_id, 
      b.hdrname, b.tblname, b.fldname, b.is_show
      , get_bill_price_new(a.bphid, a.bill_id, $jkid, a.title, $myifirm_id, a.bphid_type) AS tarifkelas  
      , (CASE WHEN a.bphid = 16 THEN 't'
       ELSE NULL END
      ) as must_show
      , (CASE WHEN a.bphid=16 OR a.bphid=29 THEN x.is_dijamin ELSE 'f' END) AS is_dijamin
      FROM bill_patient_row a JOIN bill_patient_header b ON (a.bphid=b.bphid)
      JOIN regpatient c ON (a.regpid=c.regpid)
      LEFT JOIN transaksi_d x ON (x.kode_trans_d=a.bill_id)
      WHERE 
	  		--a.bpid IS NULL AND 
			a.is_billed='f' AND 
			a.regpid='$regpid'
      AND a.parent_bprid IS NULL
                ";

if(!empty($cur_bphid)) $sql .= " AND b.bphid=".$cur_bphid;
$sql .= " ORDER BY a.bphid, a.description";
        #print $sql."<br>";
        $rs = $base->dbquery($sql);

        $baru=true;
        if($rs->EOF) $baru=false;

        $isMcu = false;
        $sqlMcu = 'SELECT b.paket_name, b.tarif, b.mpid, b.discount_p '.
                  'FROM mcu_pasien a, mcu_paket b ' .
                  'WHERE a.mpid = b.mpid AND a.regpid = ' . $regpid;
        $rsMcu = $base->dbQuery($sqlMcu);
        $mcuPaketList = array();
        if (!$rsMcu->EOF)
        {
            $isMcu = true;
            $sqlListMcu = 'SELECT a.*,b.module_name,b.tarif as trf ' .
                          'FROM mcu_paket_d a,mcu_module b ' .
                          'WHERE a.mmid=b.mmid AND '.
                                "mpid={$rsMcu->fields['mpid']} ".
                          'ORDER BY a.mpdid';
            $resListMcu = $base->dbQuery($sqlListMcu);
            while($row = $resListMcu->fetchRow()) {
                if(($row['mmid']=='8')||($row['mmid']=='9')) {
                    $data= unserialize($row['data']);
                    //print_r($data);
                }
                $mcuPaketList[] = $row;
            }
        }

        // Tanda untuk komponen biaya yang tidak dijamin, untuk pasien perusahaan.
        $except = '<img src="images/icon/rp.gif" ' .
                       'align="absmiddle" alt="no-insurrance" ' .
                       'title="'.$base->getLang('Komponen tidak dijamin oleh perusahaan/asuransi').'">';

    $oval = '';
    $obil = '';
    $realtot = 0;
    while (!$rs->EOF)
    {
		#$base->db->debug = true;
		#echo "get_bill_price_new(".$rs->fields['bphid'].",".$rs->fields['bill_id'].",".$jkid.",".$rs->fields['title'].",".$myifirm_id.",".$rs->fields['bphid_type'].")<br>";
        // Khusus untuk yang paket rawat, jika bukan lewat.
      if ($rs->fields['must_show'] == 'f')
      {
         $rs->moveNext();
         continue;
      }

      if ($oval != $rs->fields['bphid'])
      {
        //$tpl->assignDynamic('row','TRTITLE',"<tr><td colspan=\"8\">".$base->getLang($rs->fields['hdrname'])."</td></tr>");
        // Todo: Harus dibuat juga hidden field, yang berisi detail dari paket mcu,
        // sehingga saat menyimpan bill bisa diupdate.
        //mcu/*{{{*/
        if ($rs->fields['bphid'] == 27)
        {
          $addtitle = '
            <tr align="center">
            <td align="center" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="right" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="left" bgcolor="#F5F5F5">'.$rsMcu->fields['paket_name'].'</td>
            <td align="center" bgcolor="#F5F5F5"><strong>1</strong></td>
            <td align="right" bgcolor="#F5F5F5">&nbsp;<strong>'.round($rsMcu->fields['tarif']).'</strong></td>
			<td align="center" valign="top" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="right" bgcolor="#F5F5F5"><strong>0&nbsp;</strong></td>
            <td align="right" bgcolor="#F5F5F5"><strong>'.round($rsMcu->fields['tarif']).'</strong></td>
            <td align="center" bgcolor="#F5F5F5"><strong>Normal&nbsp;</strong></td>
            </tr>
            ';
          $x_hargatot = round($rsMcu->fields['tarif']);
          $tothrg += $x_hargatot;
          $realtot += $x_hargatot;

            //kalo mau bisa d edit harganya/*{{{*/
         /**
            * Tarif perusahaan, belum diimplementasikan.
            *
           if ($this->isPatientFirm($base, $regpid)) {
               $x_hargatot = round($rsMcu->fields['tarif_p'] - $rsMcu->fields['discount_p']);
           } else {
               $x_hargatot = round($rsMcu->fields['tarif']);
               $tothrg += $x_hargatot;
               $realtot += $x_hargatot;
           /*}*/
         //<--------------------------------------buka ini buat bisa d edit
		 /*
          $tpl->assignDynamic('row',array(
            'CHECK'         =>  '<input type="checkbox" checked name="bill_id'.$max.'" onClick="return check_line(this,'.$max.');" disabled><input type="hidden" name="bprid['.$max.']" value="'.$rs->fields['bprid'].'">',
            'VNO'           => $max,
            'VKET'          => $rsMcu->fields['paket_name'],
            'VSHARGA'       => ($rsMcu->fields['tarif'] > 0) ? round($rsMcu->fields['tarif']) : 0,
            'VHARGA'        => ($rsMcu->fields['tarif'] > 0) ? round($rsMcu->fields['tarif']) : 0,
            'VUNIT'         => 1,
            'VHARGATOT'     => $x_hargatot,
            'VPOT'          => 0, // round($rsMcu->fields['discount_p']),
            'TIPEISI'       => $tipeisi,
            'VPOT_READONLY' => $this->isPatientFirm($base, $regpid) ? '' : 'readonly'
          ));
		 */
         // $tpl->ParseNew('row');/*}}}*/

          $mcu_title='<tr><td colspan="9" bgcolor="#FFFFFF" align="center"><strong>(Medical Check Up)</strong></td></tr>'.
                     '<tr><td colspan="9">'.$base->getLang($rs->fields['hdrname']).'</td></tr>'.$addtitle;
					 
        }
        else/*}}}*/
          $tpl->assignDynamic('row','TRTITLE', '<tr bgcolor="#FFFFEC"><td colspan="8">'.$base->getLang($rs->fields['hdrname'])."</td></tr>");

        $oval = $rs->fields['bphid'];
        $sp = '';
        $obil = $rs->fields['bill_id'];

      }
      else
      {
        $tpl->assignDynamic('row','TRTITLE','');
        if ($obil != $rs->fields['bill_id'])
        {
          $obil = $rs->fields['bill_id'];
          $sp = '';
        }
        elseif ($rs->fields['is_show'] != 'f')
        {
          $sp = " &nbsp;&nbsp;&nbsp; ";
        }
        else
        {
          $sp = '';
        }
      }
      //mcu/*{{{*/
      if(($oval == 27)||((($rs->fields['bphid']==4)||($rs->fields['bphid']==5))&&($isMcu)))
      {
        $max++;

        //bprid
        $mcu_value.='<input type="hidden" name="bprid['.$max.']" value="'.$rs->fields['bprid'].'">' . "\n";

        //bill tipe
        $mcu_value.='<input type="hidden" name="bill_type['.$max.']" value="n">' . "\n";

        //harga
        $mcu_value.='<input type="hidden" name="harga['.$max.']" value="';
        $mcu_value.=($rs->fields['numcount']>0) ? round($rs->fields['amount']/$rs->fields['numcount']) : 0;
        $mcu_value.='">' . "\n";

        //sharga
        $mcu_value.='<input type="hidden" name="sharga['.$max.']" id="sharga['.$max.']" value="';
        $mcu_value.=($rs->fields['amount']>0) ? round($rs->fields['amount']) : 0;
        $mcu_value.='">' . "\n";

        //potongan
        $mcu_value.='<input type="hidden" name="potongan['.$max.']" value="0">' . "\n";

        //amount
        $mcu_value.='<input type="hidden" name="amount['.$max.']" value="'.$rs->fields['amount'].'">' . "\n";

        //jumlah
        $mcu_value.='<input type="hidden" name="jumlah['.$max.']" value="'.$rs->fields['amount'].'">' . "\n";

          $rs->moveNext();
          continue;
      }/*}}}*/
		
      $numc = $rs->fields['numcount'];
      if (($is_inpatient == 'f') && ($myifirm_id != '') && ($myifirm_id != 'NULL'))
      {
        //$vpot = round($rs->fields['amount'] * $numc);
        $rs->fields['tarifkelas'] = $rs->fields['amount'];
      }
      elseif (($is_inpatient == 't') && ($myifirm_id != '') && ($myifirm_id != 'NULL') && (floatval($rs->fields['tarifkelas']) == 0))
      {
        //$vpot = round($rs->fields['amount'] * $numc);
		if($rs->fields['bphid'] == 10 || $rs->fields['bphid'] == 11)
		{
			$rs->fields['tarifkelas'] = $this->hitung_tarif_kelas_operasi($base, $rs->fields['bphid'], $rs->fields['bill_id'], $jkid, $rs->fields['title']);
		}
		else
		{
        	$rs->fields['tarifkelas'] = $rs->fields['amount'];
			if($rs->fields['tarifkelas'] == 0)
				$rs->fields['tarifkelas'] = $rs->fields['real_amount'];
		}
      }
	  //echo "bphid : ".$rs->fields['bphid']."<br>";
	  //echo "is_askes : ".$myifirm_id."<br>";
	  	$vpot = round($rs->fields['tarifkelas'] * $numc);	
		
		if($myifirm_id != '')
		{
			$is_askes = $this->check_firm_is_askes($base,$myifirm_id);
			if($is_askes == 't')
				$vpot = round($rs->fields['discount'] * $numc);
		}	

	  #echo "vpot : ".$vpot ."<br>";
      /**
       * Bill Insurance Rules.
       *
       * Firman Wandayandi <firman@php.net>, 2005/01/28 16:39:29
       */
      $isInsuranceExcept = false;
      if ($myifirm_id !== null && !empty($myifirm_id) && $myifirm_id != 'NULL' && $ins_pay_type==0)
      {
          $isInsuranceExcept = $this->_isInsuranceException(
              $base, $myifirm_id, $rs->fields['bphid'], $rs->fields['bill_id']
          );

          if ($isInsuranceExcept)
          {
              $vpot = 0;
          }
      }
      else
      {
          $vpot = 0;
      }

      $sel = $rs->fields['amount'];
      //$realtot += floatval($sel);
      /*
      if (($jkid != '') || (($is_inpatient == 'f') && $this->isPatientFirm($base, $regpid)))
      {
        if ($rs->fields['amount'] > $vpot) //biaya lebih tinggi dari yg ditanggung-->ada selisih
        {
          $sel = $rs->fields['amount'] - $vpot;
        }
        else
        {
          $sel = 0;
        }
      }*/
      if ($vpot != 0 && $rs->fields['amount'] > $vpot) {
          //print $vpot ."\n";
          $sel = $rs->fields['amount'] - $vpot;
      } elseif ($vpot != 0 && $rs->fields['amount'] <= $vpot) {
          $sel = 0;
      }

      $max++;

        $chk_billType = array(
            'f' => '',
            'd' => '',
            't' => '',
            'n' => ''
        );

        $billTypeText = '';
  #echo $rs->fields['bill_type'].'<br>';
	#print_r($rs->fields);
        if ($bill_status != 0 && $rs->fields['real_amount'] != 0 ) {
            $sharga = $rs->fields['real_amount'];
            $harga = $rs->fields['real_amount'] / $rs->fields['numcount'];
			
			if($editmode=='y')
			{
				$potongan = ($sharga > $vpot) ? $vpot : round($sharga);
			}
			else
			{
				
				if ($rs->fields['bill_type'] != 'n') {
					$potongan = $rs->fields['potongan'];
				} else {
					$potongan = $rs->fields['discount'];
				}
			}

            switch ($rs->fields['bill_type']) {
                case 'f':
                    $chk_billType['f'] = 'selected';
                    $billTypeText = '[FOC]';
                    $voldbilltype = 'f';
                    break;
                case 'd':
                    $chk_billType['d'] = 'selected';
                    $billTypeText = '[Discount]';
                    $voldbilltype = 'd';
                    break;
                case 't':
                    $chk_billType['t'] = 'selected';
                    $billTypeText = '[TUB]';
                    $voldbilltype = 't';
                    break;
                default:
                    $chk_billType['n'] = 'selected';
                    $voldbilltype = 'n';
                    break;
            }
                        
			if($myifirm_id > 0 && $ins_pay_type==1) // 1 = jaminan dgn sejumlah uang(ada di tbl regpatient)
			{
				$harga = $sharga = ($rs->fields['amount']+$rs->fields['discount']);
				//$potongan = $rs->fields['discount'];
				$potongan = 0;
				$hargatot = $harga;
				$realtot += $harga;
				$tothrg += $harga;
				$totpot += $potongan;
			}
			else
			{
				$hargatot = round($sharga - $potongan);
				$realtot += $sharga;
				//$tothrg += $hargatot;
				$tothrg += $sharga - $potongan;
				$totpot += $potongan;	
			}
        } else {
		/*	REPLACED with the new one;  dadan
            $sharga = ($rs->fields['amount']>0) ? round($rs->fields['amount']) : 0;
            $harga = ($rs->fields['numcount']>0) ? round($rs->fields['amount']/$rs->fields['numcount']) : 0;
            $potongan = ($rs->fields['amount'] > $vpot) ? $vpot : round($rs->fields['amount']);
            $hargatot = round($sel);
			$realtot += round($sel);
            $tothrg += $sel;
            $totpot += $potongan;
		*/

            // BEGIN WITH HAEKAL
            switch ($rs->fields['bill_type']) {
                case 'f':
                    $chk_billType['f'] = 'selected';
                    $billTypeText = '[FOC]';
                    $voldbilltype = 'f';
                    break;
                case 'd':
                    $chk_billType['d'] = 'selected';
                    $billTypeText = '[Discount]';
                    $voldbilltype = 'd';
                    break;
                case 't':
                    $chk_billType['t'] = 'selected';
                    $billTypeText = '[TUB]';
                    $voldbilltype = 't';
                    break;
                default:
                    $chk_billType['n'] = 'selected';
                    $voldbilltype = 'n';
                    break;
            }
            // END WITH HAEKAL
          
			$isInsuranceExcept = false;
			if ($myifirm_id !== null && !empty($myifirm_id) && $myifirm_id != 'NULL' && $ins_pay_type==0)
			{
				$isInsuranceExcept = $this->_isInsuranceException(
										$base, $myifirm_id, $rs->fields['bphid'], $rs->fields['bill_id']
										);			
			}
			
			if($myifirm_id>0 && $is_askes=='f' && $isInsuranceExcept==false && $ins_pay_type==0)
			{
				#echo "test :".$rs->fields['bphid'] ." - ". $rs->fields['is_dijamin']."<br>";
				#var_dump($rs->fields['bphid']==16 && $rs->fields['is_dijamin']=='t');
				$harga = $sharga = ($rs->fields['amount']+$rs->fields['discount']);
				
				if($rs->fields['discount']<=0)
					$potongan = $harga;
				else
					$potongan = $rs->fields['discount'];
				
				if(($rs->fields['bphid']==16 || $rs->fields['bphid']==29) && $rs->fields['is_dijamin']=='f')
				{
					$potongan = 0;
				}

				$hargatot = $harga - $potongan;
				$realtot += $hargatot;
				$tothrg += $hargatot;
				$totpot += $potongan;
			}
			/*
			elseif($myifirm_id > 0 && $ins_pay_type==1) // 1 = jaminan dgn sejumlah uang(ada di tbl regpatient)
			{
				$harga = $sharga = ($rs->fields['amount']+$rs->fields['discount']);
				//$potongan = $rs->fields['discount'];
				$potongan = 0;
				$hargatot = $harga;
				$realtot += $harga;
				$tothrg += $harga;
				$totpot += $potongan;
			}
			*/
			else
			{
				$harga = $sharga = ($rs->fields['amount']+$rs->fields['discount']);
				$potongan = $rs->fields['discount'];
				$hargatot = $rs->fields['amount'];
				$realtot += $rs->fields['amount'];
				$tothrg += $rs->fields['amount'];
				$totpot += $potongan;
			}
			#echo $ins_pay_type;
			#echo "test : ".$myifirm_id."   potongan : ".$potongan."<br>";
			/*
			echo nl2br("
			sharga 	= $sharga
            harga 		= $harga
            potongan 	= $potongan
            hargatot 	= $hargatot
			realtot 	= $realtot
            tothrg 	= $tothrg
            totpot 	= $totpot
			");
			*/
        } // endif if ($bill_status != 0 && $rs->fields['real_amount'] != 0 )

    if($rs->fields['bill_type'] == 't') 
    {
      $vbt = ' [ TUB ] ';
    } 
    else 
    {
      $vbt = '';
    }

	  $vket = (
              $isInsuranceExcept ?
              $sp . '<font color="ff0000">' . $rs->fields['description'] . '</font>&nbsp;sdgsgs' . $except :
              $sp . $rs->fields['description'] 
          	  );
	  // bphid 8 = jasa dokter visite
	  $dp = new dateparse;
	  if($rs->fields['bphid']==8)
	  {
		$tgl_visite = explode(' ', $rs->fields['input_date']);
		$vket .= " (".$dp->isodate2string($tgl_visite[0]).")";
	  }
	  elseif($rs->fields['bphid']==7 || $rs->fields['bphid']==25)
	  {
	    $stime = $base->dbGetOne("SELECT start_date FROM patient_bed_usage WHERE pbuid=".$rs->fields['bill_id']);
		$etime = $base->dbGetOne("SELECT exit_date FROM patient_bed_usage WHERE pbuid=".$rs->fields['bill_id']);
		$vket .= "(".$dp->dbtstamp2stringlong($stime)." s/d ".$dp->dbtstamp2stringlong($etime).")";
	  }

      if($rs->fields['doc_id'] != '') {
      	$sqe = "select share_konsul,share_konsul_m from emp where pid=".$rs->fields['doc_id'];
      	#echo $sqe;
      	$re = $base->dbQuery($sqe);
      	#echo $sqe.'<br>';

      	if($rs->fields['is_malam'] == 't') 
      	{
        	$vsharedoc = round(($re->fields['share_konsul_m'] / 100) * $hargatot, -1);
        	//$vsharedoc = round($hargatot - $vdoc, -1);
      	} 
      	else
      	{
        	$vsharedoc = round(($re->fields['share_konsul'] / 100) * $rs->fields['numcount'], -1);
        	//$vsharedoc = round($hargatot - $vdoc, -1);
      	}
      } // endif jika ada dokter

      /*
      if($rs->fields['bill_type'] == 't') {
        $hargatot = $hargatot - $vsharedoc;
        $voldshare = '-'.$vsharedoc;
      } else {
        $voldshare = 0;
      }
      */

      // untuk perubahan tub karena disimpan di tindakan medis dan tidak mau disimpan di kasir
      //$sql = "select b.is_tub from bill_patient_row a, patient_tindakan b where a.";
    
      $tpl->assignDynamic('row',array(
          'CHECK'           => '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this,'.$max.');"><input type="hidden" name="bprid['.$max.']" value="'.$rs->fields['bprid'].'">',
          'VNO'             => $max,
          'VKET'            => $vket,
          /**
           * [QUOTED: Firman Wandayandi <firman@php.net>, 2005/02/16 10:45:46]
          'VSHARGA'         => ($rs->fields['amount']>0) ? round($rs->fields['amount']) : 0,
          'VHARGA'          => ($rs->fields['numcount']>0) ? round($rs->fields['amount']/$rs->fields['numcount']) : 0,
          'VHARGATOT'       => $rs->fields['amount'],
          'VHARGATOT'       => round($sel),
          'VPOT'            => ($rs->fields['amount'] > $vpot) ? $vpot : round($rs->fields['amount']),
           * [/QUOTED]
           */
          'VSHARGA'         => $this->format_money2($base, round($sharga, -1)),
          'VHARGA'          => round($harga, -1),
          'VUNIT'           => round($rs->fields['numcount'],1),
          'VHARGATOT'       => round($hargatot, -1),
          'VPOT'            => round($potongan, -1),
          'TIPEISI'         => $tipeisi,
          'BILL_TYPE_N'     => $chk_billType['n'],
          'BILL_TYPE_F'     => $chk_billType['f'],
          'BILL_TYPE_D'     => $chk_billType['d'],
          'BILL_TYPE_T'     => $chk_billType['t'],
          'VSHAREDOC'       => $vsharedoc, // untuk TUB, dokter tidak dikasih jatah duit
          'VOLDSHARE'       => $voldshare,
          'OLDBILLTYPE'     => $voldbilltype,
          'BILL_TYPE_TEXT'  => $billTypeText,
          'VPOT_READONLY'   => $this->isPatientFirm($base, $regpid) ? '' : 'readonly'
      ));
      //$tothrg += $rs->fields['amount'];
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    #print "tothrg=$tothrg\n";
    //MCU
    //if($isMcu)
	
	/*----------------------------BLOCKED BY dadan---------------------------*/
    	#$tpl->Assign('MCU',$mcu_title.$mcu_value);
		$tpl->Assign('MCU','');
	/*----------------------------BLOCKED BY dadan---------------------------*/
	
	
	//$tpl->Assign('MCU','');
	/*}}}*/

    //========check new added cost/*{{{*/
    $newk = $this->get_var('newk');
    if (!$newk) //page is just loaded
    {
      $_SESSION['newcost'] = array(); //reset session
    }

    $did = @intval($this->get_var('did'));	
	
    //add to session if newcost
    if ($this->get_var('newk_id') != '')
    {
      #print_r($this->P);
      $new_jml   = round(@floatval($this->get_var('newk_value')),2);
      $new_bphid = @intval($this->get_var('newk'));
      $new_id    = $this->get_var('newk_id',-1);
      $new_hcid  = @intval($this->get_var('newk_hcid'));
      $new_desc  = $this->get_var('newk_desc');
      $new_hdrname = $this->get_var('hdrname');
      if ($new_bphid == 8)
      {
        $newk_doctor_id = @intval($this->get_var('newk_id'));
      }
      else
      {
        $newk_doctor_id = @intval($this->get_var('newk_doctor_id'));
      }
      #echo "<b>TEST: newk_doctor_id={$newk_doctor_id}</b>";
      $sql = "SELECT * FROM bill_patient_header WHERE bphid=$new_bphid";
      #print "sql=$sql\n";
      $rs = $base->dbquery($sql);
	  
	  /***** CHECK untuk patient perusahaan dan rawat inap ******/
	  $is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
	  if($is_inp == 't' && $new_hcid <= 0)
	  		$new_hcid = $base->dbGetOne("	SELECT a.hcid FROM   vhotel_bed a, regpatient b
											WHERE  a.hbid = b.current_bed_nr AND b.regpid=".$regpid);

      if (!$rs->EOF)
      {
        if ($new_hcid > 0) //kelas
        {
          if (empty($myifirm_id) || $myifirm_id == 'NULL') //pasien umum
          {
            $sqlharga = sprintf($rs->fields['sql_specialprice'],$new_id,$new_hcid);
          }
          else
          {
            $sqlharga = sprintf($rs->fields['sql_specialprice_p'],$new_id,$new_hcid);
          }
        }
        else
        {
          if (empty($myifirm_id) || $myifirm_id == 'NULL') //pasien umum
          {
            $sqlharga = sprintf($rs->fields['sql_stdprice'],$new_id);
          }
          else
          {	
            $sqlharga = sprintf($rs->fields['sql_stdprice_p'],$new_id);
          }
        }

        if (!empty($myifirm_id) && $myfirm_id != 'NULL') {
            $tarif_kelas = $base->dbGetOne($sq=
                'SELECT get_bill_price_new(' .
                    "$new_bphid, $new_id, $jkid, '', $myifirm_id" .
					", '-1'" .
                ')'
            );
			$tarif_kelas = round($tarif_kelas,0);
        }
        //die( "<b>TEST: $sqlharga</b><br>");
        #print_r($_POST);
        #print "sqlharga=$sqlharga\n";die;
		
		/* THIS LINE IS TO MAKE SURE THAT PRICE SHOULD NOT ZERO VALUE */
		$cekharga = $base->dbGetOne($sqlharga);
		$cekharga = @intval($cekharga);
		if($cekharga==0) /* if zero, get standard cost */
		{
			$sqlharga = sprintf($rs->fields['sql_stdprice'],$new_id);
		}
		/* ---------------------------------------------------------- */
			
        $base->dbsetMode(ADODB_FETCH_NUM);
        $rss = $base->dbquery($sqlharga);
        if ($rss && !$rss->EOF)
        {
          $numf = $rss->FieldCount();
		  #echo "numf :".$numf."<br>";
          if ($numf > 1)
          {
            $found = false;
            for ($i=0;$i<$numf;$i++)
            {
              #print "harga=" . floatval($rss->fields[$i]) . "\n";
              $fld = $rss->fetchField($i);
              if ($i == 0)
              {
                $desc = $new_desc;
              }
              else
              {
                $desc = " &nbsp;&nbsp;&nbsp; ".ucwords(str_replace('_',' ',$fld->name));
              }
              $totharga  = (@floatval($rss->fields[$i]) * $new_jml);
              $potongan = 0;
              if (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 'f') {
                $potongan = $totharga;
              } elseif (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 't' && empty($tarif_kelas)) {
                $potongan = $totharga;
              } elseif (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 't' && !empty($tarif_kelas)) {
                $potongan = $tarif_kelas * $new_jml;
			  }
			  if($potongan > $totharga) $potongan = $totharga;
			  
              if ($totharga > 0)
              {	
								$found = true;
                $_SESSION['newcost'][$new_bphid][] = array(
                  'bphid'       => $new_bphid,
                  'bill_id'     => $new_id*-1,
                  'desc'        => $desc,
                  'did'         => $did,
                  'amount'      => $totharga,
                  'hdrname'     => $new_hdrname,
                  'doctor_id'   => $newk_doctor_id,
                  'numcount'    => $new_jml,
                  'potongan'    => $potongan
                );
              }
            }
            if (!$found) //harga 0
            {
                $tpl->Assign('JAVA','<script language="javascript">alert(\''.$base->getLang('Kesalahan: Tarif biaya masih kosong.').$totharga.'\');</script>');
            }
          }
          else
          {
            #print "rss->fields[0] = {$rss->fields[0]}, new_jml = $new_jml\n"; die;
            $totharga  = (@floatval($rss->fields[0]) * $new_jml);
            $potongan = 0;
            if (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 'f') {
                $potongan = $totharga;
            } elseif (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 't' && empty($tarif_kelas)) {
                $potongan = $totharga;
            } elseif (!empty($myifirm_id) && $myifirm_id != 'NULL' && $is_inpatient == 't' && !empty($tarif_kelas)) {
                $potongan = $tarif_kelas * $new_jml;
            }			
			if($potongan > $totharga) $potongan = $totharga;
			#echo "tarif kelas :".$tarif_kelas." || totharga :".$totharga."  || "."potongan :".$potongan."<br>";
            if ($totharga > 0)
            {
              $_SESSION['newcost'][$new_bphid][] = array(
                'bphid'     => $new_bphid,
                'bill_id'   => $new_id*-1,
                'desc'      => $new_desc,
                'did'       => $did,

                'amount'    => $totharga,
                'hdrname'   => $new_hdrname,
                'doctor_id' => $newk_doctor_id,
                'numcount'  => $new_jml,
                'TIPEISI'   => $tipeisi,
                'potongan'  => $potongan
              );
            }
            else //harga 0
            {
                $tpl->Assign('JAVA','<script language="javascript">alert(\''.$base->getLang('Kesalahan: Tarif biaya pelayanan kosong !!!.').'\');</script>');
            }
          }
        }
        else //ga ada tarif
        {	
			echo 'PLEASE WAIT...';
            die('<script language="javascript">alert(\''.$base->getLang('Kesalahan: Tarif biaya pelayanan belum dibuat.').'\');history.go(-1);</script>');
/*           $tpl->Assign('JAVA','<script language="javascript">alert(\''.$base->getLang('Kesalahan: Tarif biaya pelayanan belum ada.').'\');</script>');
*/			//print_r($_POST);die;
        }
        $base->dbsetMode(ADODB_FETCH_DEFAULT);
      }
    }
    elseif ($this->get_var('tambahan') != '')
    {
      $new_jml   = round(@floatval($this->get_var('newk_value')),2);
      $new_sat   = round(@floatval($this->get_var('tambahan_harga')),2);
      $totharga = $new_sat * $new_jml;
      $new_bphid = @intval($this->get_var('newk'));
      $new_hcid  = @intval($this->get_var('newk_hcid'));
      $new_desc  = $this->get_var('newk_desc');
      $new_hdrname = $this->get_var('hdrname');
      $newk_doctor_id = @intval($this->get_var('newk_doctor_id'));

      if ($totharga > 0) {
        $_SESSION['newcost'][$new_bphid][] = array(
            'bphid'     => $new_bphid,
            'bill_id'   => $new_id*-1,
            'desc'      => $new_desc,
            'did'       => $did,
            'amount'    => $totharga,
            'hdrname'   => $new_hdrname,
            'doctor_id' => $newk_doctor_id,
            'potongan'  => 0,
            'numcount'  => $new_jml
        );
      } else { // totharga = 0
        $tpl->Assign('JAVA','<script language="javascript">alert(\''.$base->getLang('Kesalahan: Tarif biaya pelayanan kosong.').'\');</script>');
      }

    }
/*}}}*/
	/*
	print('<pre>');
	print_r($_SESSION['newcost']);
	print('</pre>');
	*/

    //printout tambahan bill dari kasir/*{{{*/
    $k = count($_SESSION['newcost']);
    $l = 0;
    if ($k > 0)
    {
	//phpinfo();
	//echo 'echo : '.$_SERVER["HTTP_REFERER"].'<br><br>';
	//echo 'aks : '.$this->get_var('aks');
    	// ========================================= //

	LoadClass('modules.user');
	$user = new User($base,'_dummy');
	$user->sub_auth($base);
	    
	// ========================================= //
	
      ksort($_SESSION['newcost']);
      reset($_SESSION['newcost']);
      #print_r($_SESSION['newcost']);
      $okey = '';
      foreach ($_SESSION['newcost'] as $kk=>$vv)
      {
        if ($l == 0) $addtxt = "<tr><td colspan=\"8\" align=\"center\" bgcolor=\"#FFFFFF\"><strong>(".$base->getLang('Tambahan').")</strong></td></tr>\r\n";
        else $addtxt = "";
        $l++;
        foreach ($vv as $kkk=>$vvv)
        {
          if ($okey != $kk)
          {
            $tpl->assignDynamic('row','TRTITLE',"$addtxt<tr bgcolor=\"#FFFFEC\"><td colspan=\"8\">".$base->getLang($vv[0]['hdrname'])."</td></tr>");
            $okey = $kk;
          }
          else
          {
            $tpl->assignDynamic('row','TRTITLE','');
          }

          $vvv['bill_id'] = (int) $vvv['bill_id'];

          $isInsuranceExcept = false;
		  #echo $ins_pay_type."<br>";
		  #print_r($vv);
          if ($myifirm_id !== null && !empty($myifirm_id) && $myifirm_id != 'NULL' && $ins_pay_type==0)
          {
            $isInsuranceExcept = $this->_isInsuranceException(
              $base, $myifirm_id, $vvv['bphid'], abs($vvv['bill_id'])
            );
            if ($isInsuranceExcept)
            {
              $vvv['potongan'] = 0;
            }
			else
				$vvv['potongan'] = $vvv['amount'];
          }
		  else
		  {
		  		$vvv['potongan'] = 0;
		  }
		  
          $max++;
		  
		  // biaya tindakan
		  if($vvv['bphid']==3)
		  {
		  	$desc_print = $base->dbGetOne($sq="SELECT (CASE WHEN billname IS NULL OR billname='' THEN tdkname ELSE billname END) as desc FROM poly_tdk_list where ptiid=".abs($vvv['bill_id']));
			if($base->dbGetOne("SELECT is_req_doctor FROM poly_tdk_list where ptiid=".abs($vvv['bill_id'])) == 't' && $vvv['doctor_id'] != 0)
			{
				$desc_print .= " [".$this->_get_doctor_name($base,$vvv['doctor_id'])."]";
				#$desc_print .= " bill_id3 :".$vvv['bill_id'];
			}
			$vvv['desc'] = $desc_print;
		  }
		  
		  // kalo radiologi, tambah nama dokternya
		  if($vvv['bphid']==5 && $vvv['doctor_id']!=0)
		  {
			$vvv['desc'] .= " [".$this->_get_doctor_name($base, $vvv['doctor_id'])."]";
		  }
		  
		  $vket = (
                $isInsuranceExcept ?
                '<font color="#ff0000">' . $vvv['desc']. '</font>&nbsp;' . $except :
                $vvv['desc']
            	);
			
		
          $tpl->assignDynamic('row',array(
            'CHECK'             => '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this, '.$max.');">'.
                                   '<input type="hidden" name="bprid['.$max.']" id="bprid['.$max.']" value="0">'.
                                   '<input type=hidden name="doctor_id['.$max.']" id="doctor_id['.$max.']" value="'.$vvv['doctor_id'].'">'.
                                   '<input type=hidden name="bphid['.$max.']" id="bphid['.$max.']" value="'.$vvv['bphid'].'">'.
                                   '<input type="hidden" name="new_desc['.$max.']" id="new_desc['.$max.']" value="'.$vvv['desc'].'">'.
                                   '<input type="hidden" name="new_id['.$max.']" id="new_id['.$max.']" value="'.$vvv['bill_id'].'">'.
                                   '<input type="hidden" name="did['.$max.']" id="did['.$max.']" value="'.$vvv['did'].'">',
            'VNO'               => $max,
            'VKET'              => $vket,
            'VHARGA'            => ($vvv['amount']/$vvv['numcount']),
            'VSHARGA'           => round($vvv['amount'], -1),
            'VUNIT'             => round($vvv['numcount'],1),
            'TIPEISI'           => $tipeisi,
            'VPOT'              => round($vvv['potongan'], -1),
            'VHARGATOT'         => round($vvv['amount'] - $vvv['potongan'], 2),
            'BILL_TYPE_TEXT'    => '',
            'VPOT_READONLY'     => $this->isPatientFirm($base, $regpid) ? '' : 'readonly'
          ));

          $tothrg += $vvv['amount'] - $vvv['potongan'];
          //$tothrg += $vvv['harga'];
          $realtot += $vvv['amount'];
          $totpot += $vvv['potongan'];
          $tpl->parseConcatDynamic('row');
        }
      }
    }/*}}}*/

		//========biaya administrasi/*{{{*/
		$inap = $base->dbGetOne("select is_inpatient FROM regpatient WHERE regpid='".$regpid."'");
		$is_prsh = $base->dbGetOne("select 't' FROM regpatient WHERE regpid='".$regpid."' AND ifirm_id IS NOT NULL");
		if($inap == 't' && $baru && $bill_status == 2)
		{
			//$tothrg1 = round($tothrg*0.03,-2);

			//$tothrg1 = round($realtot*0.03,-2);
			//$tothrg2 = ($tothrg1>=200000)?200000:$tothrg1;
		  //$tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg);
		  #print "realtot=$realtot\n";
		
		
		  $tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg + $totpot,$is_prsh);
		  if($is_prsh && $ins_pay_type==0)
		  {
		  	$vpot = $tothrg1;
			$totpot += $vpot;
		  }
		  $tothrg2 = $tothrg1 - $vpot;

			$tpl->assignDynamic('row','TRTITLE',"<tr bgcolor=\"#FFFFEC\"><td colspan=\"8\">".$base->getLang('Biaya Administrasi Rawat Inap')."</td></tr>");
			$max++;
			$tpl->assignDynamic('row',array(
						'CHECK'     =>  '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this,'.$max.');">
														<input type="hidden" name="bprid['.$max.']" id="bprid['.$max.']" value="0">
														<input type="hidden" name="bphid['.$max.']" id="bphid['.$max.']" value="'.$this->GMTID_BIAYA_ADMINISTRASI_RAWIN.'">
														<input type="hidden" name="new_desc['.$max.']" id="new_desc['.$max.']" value="'.$base->getLang('Biaya Administrasi Rawat Inap').'">
														<input type="hidden" name="new_id['.$max.']" id="new_id['.$max.']" value="0">
														<input type="hidden" name="did['.$max.']" id="did['.$max.']" value="0">
														',
						'VNO'       => $max,
						'VKET'      => $sp . "".$base->getLang('Biaya Administrasi')."",
						'VHARGA'    => $tothrg1,
						'VSHARGA'    => $tothrg1,
						'VUNIT'     => '1',
						'VHARGATOT' => $tothrg2,
            	'VPOT' => $vpot,
                'TIPEISI' => $tipeisi,
                'VPOT_READONLY' => $this->isPatientFirm($base, $regpid) ? '' : 'readonly'
				));

			$tothrg += $tothrg2;
      		$realtot += $tothrg2;
			$tpl->parseConcatDynamic('row');
			
			// MATERAI
			/*
			if(($tothrg+$totpot) >= 250000)
			{
				if(($tothrg+$totpot) >= 250000 && ($tothrg+$totpot) < 1000000)
				{
					if($is_prsh && $ins_pay_type==0)$vpot = 3000;
					$tothrg1 = 3000;
					$totpot += $vpot;
				}
				if(($tothrg+$totpot) >= 1000000)
				{
					if($is_prsh && $ins_pay_type==0)$vpot = 6000;
					$tothrg1 = 6000;
					$totpot += $vpot;
				}
				$tothrg2 = $tothrg1 - $vpot;
				
				$max++;
				$tpl->assignDynamic('row','TRTITLE',"");			
				$tpl->assignDynamic('row',array(
						'CHECK'     	=>  '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this,'.$max.');">
														<input type="hidden" name="bprid['.$max.']" id="bprid['.$max.']" value="0">
														<input type="hidden" name="bphid['.$max.']" id="bphid['.$max.']" value="'.$this->GMTID_BIAYA_ADMINISTRASI_RAWIN.'">
														<input type="hidden" name="new_desc['.$max.']" id="new_desc['.$max.']" value="Biaya Materai">
														<input type="hidden" name="new_id['.$max.']" id="new_id['.$max.']" value="0">
														<input type="hidden" name="did['.$max.']" id="did['.$max.']" value="0">
														',
						'VNO'       	=> $max,
						'VKET'      	=> $sp . "Biaya Materai",
						'VHARGA'    	=> $tothrg1,
						'VSHARGA'   	=> $tothrg1,
						'VUNIT'     	=> '1',
						'VHARGATOT' 	=> $tothrg2,
						'VPOT' 			=> $vpot,
						'TIPEISI' 		=> $tipeisi,
						'VPOT_READONLY' => $this->isPatientFirm($base, $regpid) ? '' : 'readonly'
				));
				$tothrg 	+= $tothrg2;
				$realtot 	+= $tothrg2;
				
				$tpl->parseConcatDynamic('row');
			}
			*/
		}
		//======end addminstrasi/*}}}*/

    if ($max == 0) $tpl->assign('row','');

    #print "potongan=$totpot\n";
    #print "tothrg=$tothrg\n";
    //jaminan kelas/*{{{*/
    $sqlk = "SELECT class_name,hcid FROM hotel_class";
    $rsk = $base->dbquery($sqlk);
    //print "realtot=$realtot, tothrg=$tothrg";
	#$totpot = 100;
    $tpl->assign(array(
        #'STOT1'     => $realtot,
        #'STOT2'     => $realtot-floatval($tothrg),
        'STOT1'     => $tothrg + $totpot,
        'STOT2'     => $totpot,
        'JKELAS'    => $rsk->getMenu2('jkid',$this->get_var('jkid'),true,false,0,'onChange="window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&regpid='.$regpid.'&newk=0&jkid=\'+this.options[this.selectedIndex].value+\'&rnd='.rand(1,10000).'&referrer=' . $referrer . '&editmode=y&'.MYSID.'\');" class="textbox"'),
        'REFERRER'  => $referrer,
        'JML_LINE'  => $max,
        'MAX'       => $max,
        'KENAIKAN'  => $base->getlang('Penambahan Kenaikan Harga Khusus'),
        'TOTHRG'    => $tothrg,
    ));/*}}}*/
	
	if ($regpid == '') //belum admit
    {
      $tpl->assign('ADMIT','');
      //menu admit
      //cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
			$is_perj = $this->get_var('is_perj');
			if (!$dead)
			{
				$tpl_admit_menu = $this->_get_admit_menu($base,$pid,'f',$is_perj);
  	    $tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else
			{
				//$tpl_dead_menu = $this->Get_dead_block($base,$pid,$regpid);
				//$tpl->assign('TOADMIT', $tpl_dead_menu, 'template');
				$tpl_admit_menu = $this->get_dead_block($base,$pid,$regpid);
  	    $tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
    }
    else
    {
      $tpl->assign('TOADMIT','');
      //pasien yg sudah admit menu
      $tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
      $tpl->assign('ADMIT', $tpl_admitted, 'template');
    }

		//medis menu
		$tpl->assign('MED_MENU',$this->_get_med_menu($base,$regpid),'template');
		//ops menu
		//$tpl->assign('OPS_MENU',$this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']),'template');
		$tpl->assign('OPS_MENU','');

    //jenis parient
    $sql="SELECT is_inpatient,ifirm_id FROM regpatient WHERE regpid='{$regpid}'";
    $rs=$base->dbquery($sql);
    $tpl->Assign(array(
          'VISRAWIN'=>($rs->fields['is_inpatient']=='t')?'t':'f',
          'VISFIRM'=>($rs->fields['ifirm_id']=='')?'f':'t',
          'MOD'     => $mod
          ));
    //$this->_fill_tambahan_komponen_kasir($base,$tpl);
		
		$this->tpl = $tpl;
	}
	
	function sub_diagnosa_history($base)
	{
		#$base->db->debug = true;
		
		//$tpl = $base->_get_tpl('patient_diagnosa_history.html');
		
		$cd=$this->get_var('cd',0);
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		if($cd==0)
			$tpl = $base->_get_tpl('patient_diagnosa_history.html');
		else
			$tpl = $base->_get_tpl('patient_diagnosa_history_soap.html');
		
		$tpl->defineDynamicBlock('row');
		
		//sql utk. assign row
		$sql = "SELECT a.*,b.* FROM patient_icd a,icd10 b WHERE (a.regpid=$regpid AND a.icdid=b.icdid)";
		$rs = $base->dbquery($sql);
		
		if ($rs->EOF)
		{			
			$tpl->assign(array(
						'row'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');			
			while (!$rs->EOF)
			{
				$fungsi = '<a href="?mod=del_icd&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&'.SID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
				$tpl->assignDynamic('row',array(
							'VKODE_ICD'	=>	$rs->fields['kode'],
							'VNAMA_ICD'	=>	$rs->fields['nama'],
							'VKDI'		=>	$rs->fields['kode_lokal'],
							'VNDI'		=>	$rs->fields['nama_lokal'],
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':''.$base->getLang('Non Bedah').'',
							'VSTATUS'	=>	$rs->fields['status'],
							'VFUNGSI'	=>	$fungsi
							));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		#echo 'regpid : '.$rs->fields['regpid'];
		//$se=$this->get_sex($rs->fields['sex']);
		
		$tpl->assign(array(
				'TITLE'			=>	$base->getLang('DRG ICD-10'),
				'NO_REG'		=>	$base->getLang('No Registrasi'),
				'NO_RM'			=>	$base->getLang('No. RM'),
				'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
				'DOKTER'		=>	$base->getLang('Dokter'),
				'JNS_KEL'		=>	$base->getLang('Jenis Kelamin'),
				'UMUR'			=>	$base->getLang('Umur'),
				'VJNS_KEL'		=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
				'VUMUR'			=>	$umur,
				'KODE_ICD'	=>	$base->getLang('Kode ICD'),
				'NM_ICD'	=>	$base->getLang('Nama ICD'),
				'KDI'		=>	$base->getLang('Kode Diagnosa'),
				'NDI'		=>	$base->getLang('Nama Diagnosa'),
				'STATUS'	=>	$base->getLang('Status'),
				'ISB'		=>	$base->getLang('Bedah'),
				'FUNGSI'	=>	$base->getLang('Fungsi'),
				'FIND'			=>	$base->getLang('Cari'),
				'VKEY'			=>	$this->get_var('key'),
				'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
				'NOREG'			=>	$this->get_admit_id($regpid),
				'NAME_REAL'		=>	ucwords($rs->fields['name_real']),
				'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
				'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
				'VREGPID'		=>	$rs->fields['regpid'],
				'TUTUP'			=>	$base->getLang('Tutup'),
				'POLI'	=>	$base->getLang('Poliklinik'),
				'P'		=>	$rs->fields['name_formal'],
				'VDID'	=>	$vdid,
				'VPID'	=>	$rs->fields['pid']
			));
			
		if ($regpid == '') //belum admit
		{
		  $tpl->assign('ADMIT','');
		  //menu admit
		  //cek 'dead'
				$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
				$is_perj = $this->get_var('is_perj');
				if (!$dead)
				{
					$tpl_admit_menu = $this->_get_admit_menu($base,$pid,'f',$is_perj);
			$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
				}
				else
				{
					$tpl_admit_menu = $this->get_dead_block($base,$pid,$regpid);
			$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
				}
		}
		else
		{
		  $tpl->assign('TOADMIT','');
		  //pasien yg sudah admit menu
		  $tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
		  $tpl->assign('ADMIT', $tpl_admitted, 'template');
		}

		//medis menu
		$tpl->assign('MED_MENU',$this->_get_med_menu($base,$regpid),'template');
		$tpl->assign('OPS_MENU','');
		
		$this->tpl = $tpl;
	}
	// end : haekal
	
	function _fill_static_bill($base,&$tpl,&$regpid)/*{{{*/
  {
    $edit_mode = '';
    $mod = $this->get_var('mod');
    $regpid = $this->get_var('regpid', 0);
    $pid = $this->get_var('pid', 0);
    $referrer = $this->get_var('referrer', '');

    if ($mod == 'kasir_lihat_bill')
    {
      $title = $base->getLang('Informasi Tagihan Pasien');
      $res = $base->dbQuery('SELECT is_inpatient, bill_status FROM regpatient ' .
                            "WHERE regpid = $regpid LIMIT 1");
      if (!$res->EOF && $res->fields['is_inpatient'] == 't')
      {
          if ($res->fields['bill_status'] == 2)
          {
              $title = '<font color="#ff0000">' . $title . ' ('.$base->getLang('Sudah Dikonfirmasi').')</font>';
          } else {
              $title .= ' ('.$base->getLang('Belum Dikonfirmasi').')';
          }
      }
    }
    elseif ($mod == 'kasir_payment')
    {
      $title = $base->getLang('Informasi Pembayaran Pelayanan Rumah Sakit');
    }
    elseif ($mod == 'kasir_down_payment')
    {
      $title = $base->getLang('Informasi Pembayaran Uang Muka Pasien');
    }
    elseif ($mod == 'bill_add_dpayment')
    {
      $title = $base->getLang('Tambah Pembayaran Uang Muka Pasien');
    }
    elseif ($mod == 'kasir_repayment')
    {
      $title = $base->getLang('Pembatalan Registrasi Pasien');
    }
    elseif ($mod == 'kasir_do_regcancel')
    {
      $title = $base->getLang('Pengembalian Uang Pembatalan Registrasi Pasien');
    }

    if ($this->get_var('editmode') != 'y' && $referrer != 'keuangan')
    {
      $edit_mode = '&nbsp;&nbsp;&nbsp;<input class="buttons" type="button" value="EDIT BILL" onClick="NewWindow('."'?mod=kasir_auth&cmd=showAuth&pid={$pid}&regpid={$regpid}&" .
                   (!empty($referrer) ? 'referrer='. $referrer . '&' : '') .
                    MYSID  . "', 'kasir', 400, 200);".'">';
    }

    //$title .= $edit_mode;
    $edit_bill = $edit_mode;

		$sql = "select a.childpid,a.child_regpid,mompid from mom_child a where a.regpid='$regpid' ";
		$rs = $base->dbquery($sql);

		$paychild = '';

		$cek_child = $base->dbgetOne("select COUNT(regpid) from mom_child where regpid='$regpid'");
		if($cek_child > 0)
		{
			$paychild = "<td width=\"16%\" align=\"center\" bgcolor=\"#DADDD0\" class=\"linebuttom\"><a href=\"?mod=kasir_lihat_bill_child&pid=".$rs->fields['childpid']."&regpid=".$rs->fields['child_regpid']."&mom_regpid=".$regpid."&mompid=".$rs->fields['mompid']."&".MYSID."\">".$base->getLang('Pembayaran Bayi')."</a></td>";
		}

		$note_stat = 0;
		$rs_note  = $base->dbQuery("select is_closed from note_patient where regpid='$regpid'");
	 	while(!$rs_note->EOF)
	 	{
	 		if($rs_note->fields['is_closed']=='f')
			{
				$note_stat++;
        break;
			}
			$rs_note->movenext();
	 	}

		//assign static
		$tpl->assign(array(
					'TITLE'	=>	$title,
					'EDIT_BILL'	=>	$edit_bill,
					'TANGGAL'	=>	$base->getLang('Tanggal'),
					'TAGIHAN'	=>	$base->getLang('Tagihan Pasien'),
					'PEMBAYARAN'	=>	$base->getLang('Pembayaran Pasien'),
					'DPAYMENT'	=>	$base->getLang('Uang Muka Pasien'),
					'NOTES'		  => $base->getLang('Notes Pasien'),
				   'VIMGNOTES'	=> ($note_stat > 0) ? '<img src="images/icon/present.gif" width="16" height="16" align="absmiddle" border="0">' : '',
				   'NOTE_CONFIRM'	=> '',
//				   'NOTE_CONFIRM'	=> ($note_stat > 0) ? 'alert(\''.$base->getLang('Harap konfirmasi notes dahulu!').'\');return false;' : '',
					'DREPAYMENT'	=>	$base->getLang('Pembatalan Registrasi'),
					'NOREG'	=>	$base->getLang('No registrasi'),
					'NAMA'	=>	$base->getLang('Nama'),
					'ALMT'	=>	$base->getLang('Alamat'),
					'NORM'	=>	$base->getLang('No. RM'),
					'INFORMASI_TAGIHAN_PASIEN'=>$base->getLang('informasi tagihan pasien'),
					'KET'	=>	$base->getLang('Keterangan'),
					'HARGA'	=>	$base->getLang('Harga'),
					'THARGA'	=>	$base->getLang('Total'),
					'TPOTONGAN'	=>	$this->isPatientFirm($base, $regpid) ?
                                    $base->getLang('Jml Terjamin') :
                                    $base->getLang('Potongan'),
                    'VISPATIENTFIRM' => $this->isPatientFirm($base, $regpid) ?
                                        1 : 0,
					'TJUMLAH'	=>	$base->getLang('Wajib Bayar'),
					'UNIT'	=>	$base->getLang('Unit'),
					'POTONGAN'	=>	$base->getLang('Potongan'),
					'JUMLAH'	=>	$base->getLang('Jumlah'),
					'TOTAL'	=>	$base->getLang('TOTAL'),
					'TAMBAHK'	=>	$base->getLang('Tambah Komponen Biaya'),
					'JENISK'	=>	$base->getLang('Jenis Komponen'),
					'NAMAK'	=>	$base->getLang('Komponen'),
					'PILIHK'	=>	$base->getLang('Pilih'),
					'UNITK'	=>	$base->getLang('Jumlah Unit'),
					'DOKTER'	=>	$base->getLang('Nama Dokter'),
					'KELAS'	=>	$base->getLang('Kelas'),
					'BACK'	=>	$base->getLang('Kembali'),
					'SAVE'	=>	$base->getLang('Simpan'),
					'CETAK'	=>	$base->getLang('Cetak Kwitansi'),
					'PENJAMIN'	=>	$base->getLang('Penjamin'),
					'PAYCHILD'=>$paychild,
          'TAGIH_LKP' => $base->getLang('Tagihan'),
          'TAGIH_PERU' => $base->getLang('Tagihan Perusahaan'),
          'PERUSAHAAN' => $base->getLang('Perusahaan'),
          'PEGAWAI' => $base->getLang('Nama Pegawai'),
          'NOPEG' => $base->getLang('No Pegawai / No Polis'),
          'BAGIAN' => $base->getLang('Bagian'),
          'SUBGROUP' => $base->getLang('Group'),
          'HUBUNG' => $base->getLang('Hubungan Keluarga'),
		  'TIPE_JAMIN' => $base->getLang('Jaminan'),
          '' => $base->getLang(''),
					));
  }/*}}}*/

  function _fill_dynamic_bill($base,$regpid,$pid,&$id_doc,&$tpl)/*{{{*/
  {
      $referrer = $this->get_var('referrer', '');

		$sql = "SELECT deposit FROM person WHERE pid=$pid";
		$totum = intval($base->dbgetOne($sql));
		$payum = '';
		if ($totum > 0)
		{
			$payum = "<input type=\"button\" value=\"".$base->getLang('Kembalikan')." U.M\" onClick=\"NewWindow('?mod=kasir_payback_um&pid={$pid}&regpid={$regpid}&".MYSID."','pb_depo',600,400,'yes')\" class=\"buttons\">";
		}
		$totum = $this->format_money($base,$totum);

		//sql select identitas
		$sql = "SELECT a.name_real,a.name_marga,a.addr_str,b.* FROM person a LEFT JOIN regpatient b ON (a.pid=b.pid AND b.regpid=$regpid)
						WHERE (a.pid=$pid)";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
    {
        $rinap = "alert('".$base->getLang('Pembayaran Tidak Dapat Dilakukan')."');return false;";
			$tpl->assign(array(
	            'RINAP'     =>  $rinap,
				'VTANGGAL'	=>	date("d F Y"),
				'VNOREG'	=>	'-',
				'VNAMA'		=>	'-',
				'TOTUM'		=>	$totum,
				'PAYUM'		=>	$payum,
				'VALMT'		=>	'-',
				'VNORM'		=>	'-',
				'VPENJAMIN'	=>	'',
			));
    }
		else
    {
      $confirmmsg = ''.$base->getLang('Tambah tagihan, teruskan?').'';
      //$confirmPopup = 'if (confirm(\'Tambah tagihan, teruskan?\')) {frm.submit();}';
	  $confirmPopup = 'frm.submit();';
      if ($referrer == 'keuangan' && $rs->fields['bill_status'] != 2) {
      	  // Firman, 2005/04/18 16:43
          $tpl->defineDynamicBlock(array(
          	'block_tabmenu', 'block_keuangannote'
          ));
          $tpl->assign('block_tabmenu', '');
          if ($this->_is_note_exists($base, $regpid))
          {
          	$tpl->assignDynamic('block_keuangannote', array(
          		'REGPID' 	=> $regpid,
          		'PID'		=> $pid,
          		'SID'		=> MYSID,
          		'NOTES'	=> 'Notes Pasien',
          		'VIMGNOTES'	=> '<img src="images/icon/present.gif" width="16" height="16" align="absmiddle" border="0">'
          	));
          	
          	$tpl->parseConcatDynamic('block_keuangannote');
          }
          else
          {
          	$tpl->assign('block_keuangannote', '');
          }
          $confirmmsg = ''.$base->getLang('Konfirmasi tagihan, teruskan?').'';
          $confirmPopup = 'NewWindow('.
                          '\'?mod=keuangan_pasien_bill_status_confirm&' . MYSID .'\', '.
                          '\'bill_status\', 400, 200, true' .
                          ');';
      
      }
      
      if ($referrer != 'keuangan')
      {
      	$tpl->defineDynamicBlock('block_keuangannote');
       	$tpl->assign('block_keuangannote', '');
			$tpl->assign('EDIT_PENJAMIN' , '');
      }
	  else
	  {
	  		$tpl->assign(array(
				'EDIT_PENJAMIN' => '<input type="button" value="Edit '.$base->getLang('Penjamin').'" class="buttons" 
									onclick="NewWindow(\'?mod=auth_edit_penjamin&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">',
				'VDEFAULT_DISCOUNT'	=> 'Discount % ',
			));
		
	  }
      
      $rinap = '';
      $alink_out='';
        if ($referrer != 'keuangan' && $rs->fields['is_inpatient'] == 't' &&
            $rs->fields['bill_status'] != 2)
        {
            $rmsg = ''.$base->getLang('Tagihan pasien belum dikonfirmasi bagian keuangan').',\\n'.
                    ''.$base->getLang('tagihan pasien belum bisa diproses.').'';

            $rinap = 'alert(\'' . $base->getLang($rmsg) . '\'); return false;';
        } elseif ($referrer != 'keuangan' && (($rs->fields['is_inpatient'] == 't') && ($rs->fields['is_discharged'] == 'f')) ||
            (($rs->fields['is_inpatient'] == 'f') && ($rs->fields['is_discharged'] == 'f') 
			))
        {

			/* dadan @ 4 mar 05 */			
			$cur_bphid = $this->get_var('cb_bphid');
			if(!empty($cur_bphid))
			{
				$sql_cek = "select bprid from bill_patient_row where regpid=".$regpid." AND bphid<>".@intval($this->get_var('cb_bphid'))." AND bpid is null";
				$cek_exist = $base->dbGetOne($sql_cek);
				if($cek_exist=='')
				{
	            	$alink_out = "<input type=\"button\" class=\"buttons\" onClick=\"NewWindow('?mod=patient_discharge&act_ref=billing&pid=$pid&regpid=$regpid&".MYSID."','kamar','500','300','yes');return false;\" value=\"[ ".$base->getLang('Keluarkan Pasien')." ]\">";
					$rinap = "alert('".$base->getLang('Pembayaran Pasien')."\\n ".$base->getLang('Hanya Dapat Dilakukan')."\\n ".$base->getLang('Setelah Pasien Keluar')."');return false;";
				}
			}
			else
			{
            	$alink_out = "<input type=\"button\" class=\"buttons\" onClick=\"NewWindow('?mod=patient_discharge&act_ref=billing&pid=$pid&regpid=$regpid&".MYSID."','kamar','500','300','yes');return false;\" value=\"[ ".$base->getLang('Keluarkan Pasien')." ]\">";			
				if($rs->fields['is_inpatient']=='t')
				{
					$rinap = "alert('".$base->getLang('Pembayaran Pasien')."\\n ".$base->getLang('Hanya Dapat Dilakukan')."\\n ".$base->getLang('Setelah Pasien Keluar')."');return false;";
				}
			}
        }

	  if($rs->fields['is_inpatient']=='f')
	  {
	  	$alink_out = '';
	  }
	  else
	  {
	  	#$rinap = "alert('".$base->getLang('Pembayaran Pasien\\n Hanya Dapat Dilakukan\\n Setelah Pasien Keluar')."');return false;";
	  }
	  
      //penjamin
      $ifirm_id = intval($this->get_var('ifirm_id',0));
      if ($ifirm_id==0)
      {
        $ifirm_id = intval($rs->fields['ifirm_id']);
      }
      
      //perusahaan
      $firm_member = intval($this->get_var('firm_member',0));
      if ($firm_member == 0)
      {
        $firm_member = intval($rs->fields['firm_member']);
      }
      //$sqlpp = "SELECT ifirm_name,ifirm_id FROM insurance_firm a WHERE parent_firm='$ifirm_id' AND a.is_valid='t'";
      //$rspp = $base->dbquery($sqlpp);
	  //$childper = $rspp->getMenu2('firm_member',$firm_member,true,false,0,'class=textbox');
		
      // kalo bukan pasien perusahaan hilangkan pilihan penjamin dan tampilkan pilihan bill type.
      $cmb_billtype_dsb = '';
      if ($ifirm_id != '' && $ifirm_id != 0)
      {
	  	  //$sqlp = "SELECT ifirm_name,ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='f' AND a.is_valid='t' AND is_penjamin='t'";
          //$rsp = $base->dbquery($sqlp);
	      //$addper = $rsp->getMenu2('ifirm_id',$ifirm_id,false,false,0,'class="textbox" onChange="location.replace(\'' . $url . '&ifirm_id=\'+ifirm_id.value+\'&rnd='.rand(0,10000).'\');" style="width:300px" disabled');
		  $addper = $base->dbGetOne("SELECT ifirm_name,ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='f' AND a.is_valid='t' AND is_penjamin='t' AND ifirm_id=".$ifirm_id);
		  //SERTAKAN pula value dari ifirm_id ke template yang bersangkutan
		  $childper = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm a WHERE parent_firm='$ifirm_id' AND a.is_valid='t' AND ifirm_id=".$firm_member);
          $cmb_billtype_dsb = 'disabled';
          $hGet = $_GET;
          if (isset($hGet['ifirm_id'])) {
              unset($hGet['ifirm_id']);
          }

          if (isset($hGet['rnd'])) {
              unset($hGet['rnd']);
          }

          $qstring = array();
          foreach ($hGet as $var => $val) {
              $qstring[] = $var . '=' . $val;
          }


          $url = 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'] .
                 '?' . implode('&', $qstring);
      }

    $nama = ($pid!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
	
	$tipe_jamin[0]	= "".$base->getLang('Semua kecuali komponen layanan yang tidak dijamin')."";
	$tipe_jamin[1]	= "".$base->getLang('Jaminan dengan sejumlah uang')."";
    $tpl->assign(array(
       /*'CONFIRMMSG'   => $confirmmsg,*/
      'CONFIRMPOPUP'    => $confirmPopup,
      'RINAP'           => $rinap,
      'DISCHRG'         => $alink_out,
      'VTANGGAL'        => date("d F Y"),
      //'VNOREG'        => $this->get_admit_id($rs->fields['regpid']) . " &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; $alink_out",
      'VNOREG'          => $this->get_admit_id($rs->fields['regpid']),
      //'VNAMA'         => $rs->fields['name_real']." ".$rs->fields['name_marga'],
      'SHOWJK'          => $rs->fields['is_inpatient'] == 't' ? '' : 'none',
      'VNAMA'           => $nama,
      'TOTUM'           => $totum,
      'PAYUM'           => $payum,
      'VALMT'			=>	($rs->fields['pid']!=0)?$rs->fields['addr_str']:$this->_get_patient_bebas_addr($base,$regpid),
      'VNORM'           => $this->get_medical_record_id($rs->fields['pid']),
      'VPENJAMIN'       => $addper,
      'VPERUSAHAAN'     => $childper,
      'VPEGAWAI'        => isset($this->Q['nama_pegawai']) ? htmlentities($this->Q['nama_pegawai']) : $rs->fields['nama_pegawai'],
      'VNOPEG'          => isset($this->Q['nopeg']) ? htmlentities($this->Q['nopeg']) : $rs->fields['nopeg'],
      'VBAGIAN'         => isset($this->Q['bagian']) ? htmlentities($this->Q['bagian']) : $rs->fields['bagian'],
      'VSUBGROUP'       => isset($this->Q['subgroup']) ? htmlentities($this->Q['subgroup']) : $rs->fields['subgroup'],
      'VHUBUNG'         => isset($this->Q['hub_pegawai']) ? htmlentities($this->Q['hub_pegawai']) : $rs->fields['hub_pegawai'],
	  'VTIPE_JAMIN'		=> $tipe_jamin[$rs->fields['ins_pay_type']],
      'V_BILLTYPE_DSB'  => $cmb_billtype_dsb
    ));

		  $id_doc = $rs->fields['doctor_id'];

			if ($rs->fields['regpid'] == '')
			{
				@$tpl->defineDynamicBlock('singel');
				@$tpl->assign('singel','');
			}

      if ($ifirm_id=='' || $ifirm_id==0)
      {
				@$tpl->assign('pdetail','');
      }
    }

    $tpl->assign(array(
      'MSG' => $this->page_msg,
      'REGPID' => $regpid,
	  'VIFIRM_ID'	=> ($ifirm_id==0)?'':$ifirm_id,
	  'VFIRM_MEMBER'	=> ($firm_member==0)?'':$firm_member,
      'SID' => MYSID,
      'PID'    => $pid));

    $this->page_msg = '';
  }/*}}}*/
  
  function isPatientFirm($base, $regpid) {/*{{{*/
    $isPatientFirm = $base->dbGetOne('SELECT ifirm_id '.
                                       //"(CASE WHEN ifirm_id IS NOT NULL THEN 't' ELSE 'f' END) ".
                                       //'AS is_patientfirm '.
                                     'FROM regpatient ' .
                                     "WHERE regpid = $regpid " .
                                     'LIMIT 1');
    $isPatientFirm=($isPatientFirm!='')?true:false;
    return ((bool) $isPatientFirm);
  }/*}}}*/

	
	
	
	function get_admit_type_name($base,$regpid)/*{{{*/
	{
		$tipe = $this->get_admit_type($base,$regpid);
		
		return $this->_tipe_admit[$tipe];
	}/*}}}*/
	
	
	/* ----- Terdakwa : Haekal ----- */
	function sub_data_kelahiran_bayi($base)
	{
		$tpl = $base->_get_tpl('detail_bayi.html');
		$pid = @intval($this->get_var('pid'));
		$d = new DateParse;
		
		$this->_fill_static_detailbayi($base,$tpl);
		
		$sql = "SELECT b.name_real, b.name_marga, b.birth_place, b.date_birth, b.sex
										, (SELECT f.name_real FROM person f WHERE f.pid=a.mompid) as name_family
										, get_doctor_name(c.doctor_id) as doctor, b.blood_group, d.bed_prefix
										, e.room_prefix AS room,c.reg_status,d.hbid,a.*
				FROM mom_child a
					 JOIN person b ON b.pid=a.childpid
					 JOIN regpatient c ON c.regpid=a.child_regpid
					 JOIN hotel_bed d ON d.hbid=c.current_bed_nr
					 JOIN hotel_room e ON e.hrid=d.hrid
				WHERE a.childpid=$pid";
		$rs = $base->dbquery($sql);
		#echo '<pre>'.$sql.'</pre>';
		//assign others
		$tpl->assign(array(
					'VNAME_BAYI'	=>	$rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VNM_KELUARGA'	=>	$rs->fields['name_family'],
					'VTLAHIR'	=>	$rs->fields['birth_place'],
					'TGLLAHIR'	=>	$d->dbtstamp2string($rs->fields['date_birth']),
					'KEL'	=>	$base->getLang($this->get_sex($rs->fields['sex'])),
					'KEADAAN'	=>	($rs->fields['reg_status']=='dead')?'Meninggal':'Hidup',
					'ROOM'	=>	$rs->fields['room'],
					'BED'	=>	$rs->fields['hbid'],
					'VREGPID'	=>	$rs->fields['child_regpid'],
					'VPANJANG'	=>	$rs->fields['panjang'],
					'VBERAT'	=>	$rs->fields['berat'],
					'VLABEL'	=>	$rs->fields['peneng'],
					'VLK_KEPALA'	=>	$rs->fields['lk_kepala'],
					'VKEL_FISIK'	=> $rs->fields['kel_fisik'],
					'VAPGAR_SKOR'	=>	$rs->fields['apgar_skor'],
					
					/* ----- terdakwa : haekal ----- */
					'VDOKTER'		=>	$rs->fields['doctor'],
					'VDESC'			=>	$rs->fields['bed_prefix'],
					'VGOL_DARAH'	=>	$rs->fields['blood_group'],
					'VNO_P'			=>	$rs->fields['peneng'],
					'VDADA'			=>	$rs->fields['lk_dada'],
					'VAPGAR_SKOR_5'	=>	$rs->fields['apgar_skor_5'],
					'VGESTASI'		=>	$rs->fields['gestasi'],
					'VPREG_G'		=>	$rs->fields['preg_g'],
					'VPREG_P'		=>	$rs->fields['preg_p'],
					'VPREG_A'		=>	$rs->fields['preg_a'],
					'preg_complication'	=>	$rs->fields['pregnant_complication'],
					'vprecentace'	=>	$rs->fields['presentation'],
					'VPARTUS'		=>	$rs->fields['partus'],
					'VPRATUS_COMPLICATION'	=>	$rs->fields['partus_complication'],
					'VPLACENTAWEIGHT'		=>	$rs->fields['placenta_weight'],
					'VPLACENTAMEASURE'		=>	$rs->fields['placenta_measure'],
					'VPLACENTAANOMALY'		=>	$rs->fields['placenta_anomaly'],
					/* ----- terdakwa : haekal ----- */
					));
					
		$this->tpl = $tpl;
	}
	
	function _fill_static_detailbayi($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Detail Bayi'),
					'TITLE_P'	=>	$base->getLang('Data Kelahiran'),
					'NAME_BAYI'	=>	$base->getLang('Nama Bayi'),
					'NM_KELUARGA'	=>	$base->getLang('Nama Keluarga'),
					'TTL'	=>	$base->getLang('Tempat, Tanggal Lahir'),
					'JNS_KELAMIN'	=>	$base->getLang('Jenis Kelamin'),
					'KEADAAN2'	=>	$base->getLang('Bayi Terlahir Dalam Keadaan'),
					'KELAS'	=>	$base->getLang('Data Kondisi Tubuh'),
					'BUTTON1'	=>	$base->getLang('Tes Laboratorium'),
					'BUTTON2'	=>	$base->getLang('RRBBL'),
					'REGPID'	=>	$this->get_var('regpid'),
					'PID'	=>	$this->get_var('pid'),
					'PIDBAYI'	=>	$this->get_var('pidbayi'),
					//'OBOID'	=>	$base->dbGetOne("SELECT oboid FROM ob_order WHERE regpid=".$this->get_var('regpid')." AND is_born='t'"),
					'KAMAR_RUANG'	=>	$base->getLang('Kamar / Ruang'),
					'NO_TEMPAT_TIDUR'	=>	$base->getLang('No Tempat Tidur'),
					'SID'	=>	MYSID,
					'PANJANG'	=>	$base->getLang('Panjang Bayi'),
					'BERAT'	=>	$base->getLang('Berat Bayi'),
					'LABEL'	=>	$base->getLang('No. Label'),
					'LK_KEPALA'	=>	$base->getLang('Lingkar Kepala'),
					'KEL_FISIK'	=>	$base->getLang('Kelainan Fisik'),
					'APGAR_SKOR'=>	$base->getLang('Apgar Skor'),
					
					'NM_DOKTER'		=>	$base->getLang('Dokter'),
					'GOL_DARAH'		=>	$base->getLang('Golongan Darah'),
					'NO_P'			=>	$base->getLang('No. Label'),
					'none'			=>	'none',
					'MSG'			=>	'',
					'BAYI_DETAIL'	=>	$base->getLang('Detail Bayi'),
					));
	}/*}}}*/
	/* ----- Terdakwa : Haekal ----- */
	
	/*
	 * dadan : check double entry.
	 */
	function sub_check_double($base)
	{
		//die('test');
		$tpl = $base->_get_tpl('patient_check_double.html');
		$tpl->defineDynamicBlock('row');
		$name_real 	 = $this->get_var('name_real');
		$birth_place = $this->get_var('birth_place');
		$bdate = $this->get_var('bdate');
		$bmonth = $this->get_var('bmonth');
		$byear = $this->get_var('byear');
        
        
								
		if($bdate=='' || $bmonth == '' || $byear == '')
			die('<script language="JavaScript">alert("Isi tanggal lahir dengan benar.");window.close();</script>');
		
		$birth_date = $byear.'-'.$bmonth.'-'.$bdate;
						
		$tgl_lahir = $bdate;
		$bln_lahir = $bmonth;
		$thn_lahir = $byear;
		
		$tpl->assign(array(
				'VNAME_REAL'	=> $name_real,
				'NO_RM'			=> $base->getLang('MRN'),
				'NAMA' 			=> $base->getLang('Nama'),
				'TEMPAT_LAHIR'	=> $base->getLang('Tempat Lahir'),
				'TGL_LAHIR'		=> $base->getLang('Tanggal Lahir'),
			));
		$sql = "SELECT format_rm(pid) AS format_rm,* FROM person 
						WHERE UPPER(TRIM(name_real))=UPPER('".trim($name_real)."') 
									AND (UPPER(TRIM(birth_place))=UPPER('".trim($birth_place)."') OR birth_place IS NULL)
									AND DATE(date_birth)=date('".$birth_date."') AND pid > 0 
									";
		$rs  = $base->dbQuery($sql);
		//die($rs->EOF);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Matches</td></tr>');
			die("<script language='javascript'>window.opener.chkform_addform();window.close();</script>");
		}
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VRM'			=> $rs->fields['format_rm'],
				'VNAMA' 		=> $rs->fields['name_real'],
				'VNICK' 		=> $rs->fields['name_nick'],
				'VTEMPAT_LAHIR'	=> $rs->fields['birth_place'],
				'VTGL_LAHIR'	=> $rs->fields['date_birth'],
				'PILIH'			=> $base->getLang('Pilih'),
				'PID'			=> $rs->fields['pid'],
				'SID'			=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign('TITLE',$base->getLang('Cek Pasien'));
		
		$this->tpl = $tpl;
	}
    
    function sub_cek_double($base)
	{
		$name_real 	 = $this->get_var('name_real');
		$birth_place = $this->get_var('birth_place');
		$bdate = $this->get_var('bdate');
		$bmonth = $this->get_var('bmonth');
		$byear = $this->get_var('byear');
								
		if($bdate=='' || $bmonth == '' || $byear == '')
			die('<script language="JavaScript">alert("Isi tanggal lahir dengan benar.");window.close();</script>');
		
		$birth_date = $byear.'-'.$bmonth.'-'.$bdate;
			
		$sql = $base->dbGetOne("SELECT Count(pid) FROM person 
						WHERE UPPER(name_real)=UPPER('".$name_real."') 
									AND (UPPER(birth_place)=UPPER('".$birth_place."') OR birth_place IS NULL)
									AND DATE(date_birth)='".$birth_date."' AND pid > 0 
									");
		die($sql);
	}
	
	
    function sub_json_list($base)/*{{{*/
    {
      	$key      = strtolower($this->get_var('key'));
		$lokname  = strtolower($this->get_var('lokname'));
		
        if($lokname=='kabupaten')
        {
            $sql = "select * from kabupaten 
            where lower(kabupaten) like lower('%".$key."%') 
            limit 10 ";
            $rs = $base->dbquery($sql);
        	$res['results'] = array();
    		while(!$rs->EOF)
    		{
    			$res['results'][] = array(
    			'value' => $rs->fields['kabupaten'],
    			'info'  => '',
    			'id'    => $rs->fields['kab_id'],
    			);
    			$rs->moveNext();
    		}	
         }   
         
         if($lokname=='kecamatan')
         {
            $sql = "select * from kecamatan 
            where lower(kecamatan)like lower('%".$key."%') 
            limit 10 ";
            $rs = $base->dbquery($sql);
        	$res['results'] = array();
    		while(!$rs->EOF)
    		{
    			$res['results'][] = array(
    			'value' => $rs->fields['kecamatan'],
    			'info'  => '',
    			'id'    => $rs->fields['kec_id'],
    			);
    			$rs->moveNext();
    		}	
         }   
         
         if($lokname=='kelurahan')
         {
            $sql = "select * from kelurahan 
            where lower(kelurahan) like lower('%".$key."%') 
            limit 10 ";
            $rs = $base->dbquery($sql);
        	$res['results'] = array();
    		while(!$rs->EOF)
    		{
    			$res['results'][] = array(
    			'value' => $rs->fields['kelurahan'],
    			'info'  => '',
    			'id'    => $rs->fields['kel_id'],
    			);
    			$rs->moveNext();
    		}	
         }  
        /*$sql = "select a.kel_id, a.kelurahan, b.kecamatan, c.kabupaten
		        from kelurahan a , kecamatan b , kabupaten c 
				where a.kec_id = b.kec_id and b.kab_id = c.kab_id and lower(a.kelurahan) like '".$key."%' 
				order by c.kabupaten limit 10 ";
                    $rs = $base->dbquery($sql);
        	$res['results'] = array();
    		while(!$rs->EOF)
    		{
    			$res['results'][] = array(
    			'value' => $rs->fields['kel_id']."| ".$rs->fields['kelurahan'].", Kec. ".$rs->fields['kecamatan'].", ".$rs->fields['kabupaten'],
    			'info'  => '',
    			'id'    => $rs->fields['kel_id'],
    			);
    			$rs->moveNext();
    		}*/
					
		//print_r($res);			
        header("Content-Type: application/json");
        echo json_encode($res);exit;
	}/*}}}*/
	
	function cek_tarif_rad($base,$regpid,$rsid)/*{{{*/
	{
		$tipe = $this->cek_tarif_radiologi($base,$regpid,$rsid);	
		return $tipe;
	}/*}}}*/
	
	function sub_add_tes($base)/*{{{*/
	{	//require_once ('json.php');
		if(isset($_REQUEST['data_type']) && isset($_REQUEST['parent_id'])){
		$data_type = $_REQUEST['data_type'];
		$parent_id = $_REQUEST['parent_id'];
		}
		
		switch($data_type){
			case 'kode_pos': 
				$sql = "SELECT kode_pos , kab_id FROM $data_type WHERE kab_id = '$parent_id'";
				 break;
			case 'kecam':
			default: 
				 $sql = "SELECT kec_id,kecamatan, kab_id FROM kecamatan order by kecamatan";
		}
		$response = array(); // siapkan respon yang nanti akan di convert menjadi JSON
		$res = $base->dbquery($sql);
        
        while(!$res->EOF)
		{
		   // echo $data=$data_type;
			$response[] = $res;
			$response['error'] = mysql_error();
			$res->movenext();
        }
        
		die(json_encode($response)); // convert variable respon menjadi JSON, lalu tampilkan 
        
	}/*}}}*/
    
    /*
    * fungsi sub_cek_tarif_regis
    * digunakan untuk mengecek setup tarif administrasi, jika tarif belum ada maka akan muncul alert bahwa Setup Tarif Administrasi Belum Ada
    * @author : icep
    * 27-06-2012
    */
    function sub_cek_tarif_regis($base)/*{{{*/
	{
	   $ditemukan 	= 0;
       $tsid = $this->get_var('tsid', '');
       $cek_tarif = $base->dbGetOne("SELECT amount FROM tarif_statis WHERE lower(tsname) LIKE lower('%".$tsid."')");
       if($cek_tarif=='' || $cek_tarif <= 0){
            $ditemukan = 0;
       }else{
             $ditemukan = 1;
       }
       die("$ditemukan");
	}/*}}}*/	
    
    
		function json_encode($response) 
		{
				$json = new Services_JSON();
				return( $json->encode($data) );
	}/*}}}*/
	
	function sub_get_perujuk($base)
	{
		$id_luar = $this->get_var('id_luar',-1);
		$id_perujuk_luar = $this->get_var('id_perujuk_luar');

		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		// Sengaja membingungkan tapi ini permintaan resmi (sesuai permintaan kang fandi): kalau Asal Rujukan
		// yang dipilih PRIVATE_INSURANCE, field "Nama Agency" di sini JUSTRU menampilkan data perujuk_luar
		// bertipe AGENT (bukan PRIVATE_INSURANCE) - karena isi dari PRIVATE_INSURANCE sebenarnya adalah data
		// agent, dan yang dikirim ke Sales Force untuk kategori PRIVATE_INSURANCE itu data agent-nya, sedangkan
		// "Agency" yang dimaksud user justru merujuk ke AGENT. Nama institusi PRIVATE_INSURANCE yang sebenarnya
		// baru muncul belakangan sebagai child dari AGENT terpilih ini (lihat sub_get_info_perujuk).
		// Catatan: FASKES TIDAK disubstitusi di sini - field ini tetap menampilkan perujuk_luar sesuai
		// Sub Asal Rujukan FASKES yang dipilih apa adanya. Substitusi ke DOKTER utk FASKES ada di field
		// kedua saja (lihat sub_get_info_perujuk).
		$rdid_code = $this->get_referrer_dept_code($base, $id_luar);
		$filter_tipe_perujuk = $id_luar;
		if ($rdid_code == 'PRIVATE_INSURANCE')
		{
			$agent_rdid = $base->dbGetOne("SELECT rdid FROM referrer_dept WHERE code = 'AGENT'");
			if ($agent_rdid) $filter_tipe_perujuk = $agent_rdid;
		}
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] START
		// Asal Rujukan PERUSAHAAN / CORPORATE_INSURANCE (hanya jika halaman registrasi mengirim filter_corporate=t):
		// perujuk diambil dari mapping corporate (perujuk_luar_perusahaan_relasi) sesuai Corporate yang dipilih,
		// combo dikunci (disabled). Nilai yang disimpan ke regpatient tetap lewat hidden #plid (diisi get_perujuk di JS).
		// mcid kosong (tipe pasien bukan perusahaan/asuransi) -> combo tetap tampil tanpa pilihan.
		$filter_corporate = $this->get_var('filter_corporate', '', 'txt');
		if ($filter_corporate == 't' && ($rdid_code == 'PERUSAHAAN' || $rdid_code == 'CORPORATE_INSURANCE'))
		{
			$mcid = $this->get_var('mcid', '', 'int');

			$combo = '<select name="id_perujuk_luar" id="id_perujuk_luar" disabled="disabled">';
			$combo .= '<option value=""></option>';
			if ($mcid)
			{
				$rs_mapping = $base->dbQuery("SELECT p.plid, p.nama
					FROM perujuk_luar_perusahaan_relasi r
					JOIN perujuk_luar p ON p.plid = r.plid
					WHERE r.mcid = {$mcid} AND r.is_del IS NOT TRUE AND p.is_del IS NOT TRUE
					ORDER BY r.plprid DESC
					LIMIT 1");
				if (!$rs_mapping->EOF)
				{
					$combo .= '<option value="'.$rs_mapping->fields['plid'].'" selected="selected">'.htmlspecialchars($rs_mapping->fields['nama']).'</option>';
				}
			}
			$combo .= '</select>';

			die(json_encode(array(array('combo' => $combo))));
		}
		// FT-243838-TC104175-Ticket_SF_-_SF_-_Penyesuaian_id_refererral_untuk_segmentasi_rujukan_perusahaan_dan_corporate_insurance[AI] END

		$sql = "select * from perujuk_luar where is_del<>'t' and tipe_perujuk={$filter_tipe_perujuk} order by lower(nama)";
		$rs = $base->dbQuery($sql);
		
		$dtJSON = "";
		if(!$rs->EOF) 
		{
			$combo = '<select name="id_perujuk_luar" id="id_perujuk_luar" onchange="get_perujuk(this.value);">';
			$combo .= '<option value=""></option>'; 				
			while(!$rs->EOF)
			{
				if($id_perujuk_luar==$rs->fields['plid']) 
					$combo .= '<option value="'.$rs->fields['plid'].'" selected="selected" >'.$rs->fields['nama'].'</option>';
				else 
					$combo .= '<option value="'.$rs->fields['plid'].'">'.$rs->fields['nama'].'</option>'; 				
				$rs->moveNext();
			}
			$combo .= '</select>';
		} else
			$combo = "";
		
		$dtJSON[] = array('combo'=>$combo);
		die(json_encode($dtJSON));
	}
	
	function sub_get_info_perujuk($base)
	{
		$id_perujuk_luar = $this->get_var('id_perujuk_luar',-1);
		
		$sql = "select p.*, m.specialist_name from perujuk_luar p 
                        LEFT JOIN mst_specialist m
                        ON p.specialist_id = m.msid
                        where p.is_del<>'t' and p.plid={$id_perujuk_luar}";
		$rs = $base->dbQuery($sql);
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// Nama Perujuk (orang) yang sudah dimapping ke institusi ini, utk dropdown Nama Perujuk saat registrasi
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		// Khusus tipe DOKTER/AGENT/FASKES: field kedua (Nama Institusi/Nama Agen Asuransi/NAMA PERUJUK)
		// sekarang bersumber langsung dari perujuk_luar.plid (bukan lagi lewat mst_nama_perujuk), dikirim
		// tetap memakai key 'plnprid' supaya form/JS existing di semua halaman registrasi tidak perlu diubah:
		//   - DOKTER/AGENT: child dari institusi/agent terpilih (via perujuk_luar_relasi)
		//   - FASKES: flat SEMUA perujuk_luar bertipe DOKTER, tidak difilter ke institusi yang dipilih
		//   - tipe lain (KOMUNITAS/PERUSAHAAN/CORPORATE_INSURANCE): tetap mst_nama_perujuk seperti semula,
		//     tapi value yang dikirim sekarang mnpid langsung (bukan plnprid milik tabel mapping)
		// Catatan soal AGENT (bukan PRIVATE_INSURANCE) di sini: sesuai permintaan kang fandi, untuk Asal
		// Rujukan PRIVATE_INSURANCE, field pertama ("Nama Agency") sengaja diisi data perujuk_luar bertipe
		// AGENT (lihat sub_get_perujuk), karena isi dari PRIVATE_INSURANCE sebenarnya adalah data agent, dan
		// yang dikirim ke Sales Force untuk kategori PRIVATE_INSURANCE itu data agent-nya, sedangkan
		// "Agency" yang dimaksud user justru merujuk ke AGENT. Jadi $rs->fields['tipe_perujuk'] di bawah ini
		// akan resolve ke kode AGENT (bukan PRIVATE_INSURANCE) untuk alur Private Insurance.
		// get_effective_referrer_dept_code dipakai (bukan get_referrer_dept_code biasa) karena untuk FASKES,
		// field pertama TIDAK disubstitusi (lihat sub_get_perujuk) - jadi $rs->fields['tipe_perujuk'] di sini
		// berupa Sub Asal Rujukan (RUMAH SAKIT/PUSKESMAS/KLINIK/BIDAN) yang tidak punya code sendiri.
		$rdid_code = $this->get_effective_referrer_dept_code($base, $rs->fields['tipe_perujuk']);
		$nama_perujuk_list = array();
		if ($rdid_code == 'DOKTER' || $rdid_code == 'AGENT')
		{
			$rs_nama_perujuk = $base->dbQuery("SELECT c.plid, c.nama
				FROM perujuk_luar_relasi rel
				JOIN perujuk_luar c ON c.plid = rel.plid_child
				WHERE rel.plid_parent = ".intval($id_perujuk_luar)." AND rel.is_del IS NOT TRUE
				ORDER BY LOWER(c.nama)");
			while (!$rs_nama_perujuk->EOF)
			{
				$nama_perujuk_list[] = array(
					'plnprid' => $rs_nama_perujuk->fields['plid'],
					'nama'    => $rs_nama_perujuk->fields['nama'],
				);
				$rs_nama_perujuk->movenext();
			}
		}
		else if ($rdid_code == 'FASKES')
		{
			$rs_nama_perujuk = $base->dbQuery("SELECT plid, nama FROM perujuk_luar
				WHERE is_del <> 't' AND tipe_perujuk = (SELECT rdid FROM referrer_dept WHERE code = 'DOKTER')
				ORDER BY LOWER(nama)");
			while (!$rs_nama_perujuk->EOF)
			{
				$nama_perujuk_list[] = array(
					'plnprid' => $rs_nama_perujuk->fields['plid'],
					'nama'    => $rs_nama_perujuk->fields['nama'],
				);
				$rs_nama_perujuk->movenext();
			}
		}
		else
		{
			$rs_nama_perujuk = $base->dbQuery("SELECT m.mnpid, m.nama_perujuk
				FROM perujuk_luar_nama_perujuk_ref r
				JOIN mst_nama_perujuk m ON m.mnpid = r.mnpid
				WHERE r.plid = ".intval($id_perujuk_luar)."
				ORDER BY LOWER(m.nama_perujuk)");
			while (!$rs_nama_perujuk->EOF)
			{
				$nama_perujuk_list[] = array(
					'plnprid' => $rs_nama_perujuk->fields['mnpid'],
					'nama'    => $rs_nama_perujuk->fields['nama_perujuk'],
				);
				$rs_nama_perujuk->movenext();
			}
		}
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
		
		$dtJSON[] = array(
						'plid'=>$rs->fields['plid'],
						'nama_luar'=>$rs->fields['nama'],
						'telp_luar'=>$rs->fields['telp'],
						'alm_luar'=>$rs->fields['alamat'],
						'individu_perujuk'=>$rs->fields['individu_perujuk'],
						'spesialis'=>$rs->fields['specialist_name'],
                        'specialist_id' => $rs->fields['specialist_id'],
						// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
						'tipe_rs' => $rs->fields['tipe_rs'],
						'nama_perujuk_list' => $nama_perujuk_list,
						// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
					);
		die(json_encode($dtJSON));
	}
	
	function sub_searchWilayah($base)
    {
		$q = $this->get_var("q");
    $q = str_replace(array("'", '"'), '', str_replace('\\', '/', $q));

		$sql = "select kelurahan.kode_pos, provinsi.provinsi, kabupaten.kabupaten,
						kecamatan.kecamatan, kelurahan.kelurahan
				from kelurahan
					left join kecamatan on kecamatan.kec_id=kelurahan.kec_id and kelurahan.kab_id=kecamatan.kab_id and kelurahan.prov_id=kecamatan.prov_id and COALESCE(kecamatan.is_del, 'f') <> 't'
					left join kabupaten on kabupaten.kab_id=kelurahan.kab_id and kelurahan.prov_id=kabupaten.prov_id and COALESCE(kabupaten.is_del, 'f') <> 't'
					left join provinsi on provinsi.prov_id=kelurahan.prov_id and COALESCE(provinsi.is_del, 'f') <> 't'
				where COALESCE(kelurahan.is_del, 'f') <> 't' and lower(kelurahan.kode_pos) like lower('%{$q}%')";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF) while(!$rs->EOF) {
			echo "{$rs->fields['kode_pos']} - {$rs->fields['provinsi']} {$rs->fields['kabupaten']} {$rs->fields['kecamatan']} {$rs->fields['kelurahan']}|{$rs->fields['provinsi']}|{$rs->fields['kabupaten']}|{$rs->fields['kecamatan']}|{$rs->fields['kelurahan']}|{$rs->fields['kode_pos']}\n";
			$rs->moveNext();
		}
		
		die;
	}

	/**
     * sub_list_rm_tobackup
     * menampilkan list data person yang bisa di backup (tidak ada registrasi)
     * @author cv 24-10-2014
    */
	function sub_list_rm_tobackup($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('list_rm_tobackup.html');
        $tpl->defineDynamicBlock('row');
		
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $pid          = str_replace("-","",$this->get_var('k_pid', ''));
        $k_nama       = $this->get_var('k_nama','');
        $k_alamat     = $this->get_var('k_alamat','');
        $datebirth    = $this->get_var('datebirth','');
        $stat_backup  = $this->get_var('stat_backup','');
        $is_restore   = $this->get_var('is_restore','');
        
        
        $d = new dateparse;
        
        //XLS ATAU HTML ?
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','search'));
          $tpl->Assign('search','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=payment_kso.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd         = fopen ($filename, "r");
          $css        = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
          $this->no_format_money = true;
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        	
        $addSQL = '';
        
        if($pid=='' && $k_nama=='' && $k_alamat=='' && $datebirth==''){
            $addSQL_date = " AND DATE(a.create_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ";
        }else{
            if($pid!='')
                $addSQL .= " AND a.pid=".$pid." ";
            if($k_nama!='')
                $addSQL .= " AND LOWER(a.name_real) LIKE ('%".strtolower(trim($k_nama))."%') ";
            if($k_alamat!='')
                $addSQL .= " AND LOWER(a.addr_str1) LIKE ('%".strtolower(trim($k_alamat))."%') ";
            if($datebirth!='')
                $addSQL .= " AND to_char(a.date_birth, 'DD-MM-YYYY')='".$datebirth."' ";
        }
        
               
        $sql = "SELECT a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                      , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email,a.status_backup, a.is_backup,a.pbid
                FROM person a  LEFT JOIN regpatient b ON a.pid=b.pid
                WHERE a.merge_pid IS NULL AND a.pid >1 AND b.regpid IS NULL AND a.is_backup IS NOT TRUE AND a.status_backup IS NULL
                ".$addSQL_date." ".$addSQL."
                ORDER BY a.create_time
                ";
    	$rs = $base->dbQuery($sql);
        
        //halaman cp 19-09-2014
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
            if($k!='row' && $k!='mod')$add_link .= "&cmd=list_rm_tobackup&".$k."=".$v;
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel)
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

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        //phpinfo();
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
	    $no =  1;
        
        while(!$rs->EOF){
            
            if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
            }
            
            if($rs->fields['status_backup']!=''){
                $status_backup = ($rs->fields['status_backup']=='0')? '<strong style="color:red;">Not Used</strong>' : '<strong style="color:blue;">Be Used</strong>';
            }
            
            $phone = "";
            if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
                $phone .= "(".$rs->fields['ph_code'].")  "; 
            }
            if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
                $phone .= $rs->fields['ph_nr'];
            }
            if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
                $phone .= " / ".$rs->fields['mobile_nr1'];
            }
            
            $norm = $this->get_medical_record_id($rs->fields['pid']);
            $fungsi = '';
            $fungsi .= "<input type=\"button\" name=\"bRest\" id=\"bRest\" value=\"Process\" onclick=\"if (confirm('Backup data pasien ".$norm." ?')) {window.location.replace('?mod=backup_rm_adm&cmd=person_edit&from=rm_backup&pid=".$rs->fields['pid']."&".MYSID."');;return false;}\" />";
            /*
            if($rs->fields['is_restore'] == 't'){
                $fungsi .= "<input type=\"button\" value=\"Detail Pasien\" onclick=\"window.open('?mod=patient_select&pid=".$rs->fields['pid']."&cmd=view_detail','mywindow','toolbar=yes, location=yes,directories=yes,status=yes,menubar=yes,scrollbars=yes,copyhistory=yes,resizable=yes');\" />";
            }else{
                $fungsi .= "<input type=\"button\" name=\"bRest\" id=\"bRest\" value=\"Restore\" onclick=\"if (confirm('Restore data pasien ".$norm." ?')) {window.location.replace('?mod=patient_select&cmd=view_detail&is_janji=f&pid=".$rs->fields['pid']."&".MYSID."');;return false;}\" />";
            }
            */
            $tpl->assignDynamic('row',array(
                'vno'       => $no+$num,
                'vpid'		=> $rs->fields['pid'],
                'vnorm'		=> $norm,
                'vno_ktp'   => $rs->fields['nat_id_nr'],
                'vnama'     => $rs->fields['name_real'].", ".$rs->fields['title'],
                'vttl'      => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
                'vsex'      => $sex,
                'vstatus'   => $rs->fields['status'],
                'vagama'    => ucfirst($rs->fields['religion']),
                'vemail'    => $rs->fields['email'],
                'valamat'   => $rs->fields['addr_str1'],
                'vtelp'     => ($phone=='')? '-' : $phone,
                'vfungsi'   => $fungsi,
            )); 
            $no++;      
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }     
                   
		$tpl->assign(array(
			'TITLE'		    => $base->getLang('Data List Ready to Backup'),
            'note'          => $base->getLang('Jika Medical Record ID, Nama, Alamat, Tanggal lahir di isi maka filter periode tanggal tidak akan berfungsi.'),
            'Periode'	    => $base->getLang('Periode'),
            'sampai'	    => $base->getLang('Sampai'),
			'No. MR'	    => $base->getLang('Medical Record ID'),
			'Nama'		    => $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	    => $base->getLang('Alamat'),
			'No. Telp'	    => $base->getLang('No. Telp'),
			'NO_KTP'	    => $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
            'Tgl.Lahir'     => $base->getLang('Tanggal Lahir'),
            'Action'	    => $base->getLang('Action'),
			'sid'		    => MYSID,
            'tgl1'          => $tgl1,
            'tgl2'          => $tgl2,
            'vk_pid'        => $pid,
            'vk_nama'       => $k_nama,
            'vk_alamat'     => $k_alamat,
            'datebirth'     => $datebirth,
            
            'CB_SB'         => $cb_stat_b,
            'CB_SR'         => $cb_stat_r,
            'mod_action'    => '?mod=backup_rm_adm&cmd=list_rm_tobackup',
            'mod_restore_form'=> '?mod=patient_act_detail',
		));
        
		$this->tpl = $tpl;
	}/*}}}*/
    
    
    /**
     * sub_backup_rm_list
     * menampilkan list data person yang di backup ke tabel person_backup
     * @author cv 14-10-2014
    */
	function sub_backup_rm_list($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('backup_rm_list.html');
        $tpl->defineDynamicBlock('row');
		$pid  = str_replace("-","",$this->get_var('pid', ''));
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $stat_backup  = $this->get_var('stat_backup','');
        $is_restore   = $this->get_var('is_restore','');
        $d = new dateparse;
        
        //XLS ATAU HTML ?
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','search'));
          $tpl->Assign('search','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=payment_kso.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd         = fopen ($filename, "r");
          $css        = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
          $this->no_format_money = true;
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        	
        $addSQL = '';
        if($pid!=''){
            $addSQL .= " AND a.pid=".$pid;
        }else{
            $addSQL .= " AND DATE(a.backup_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ";
        }
        
        if($stat_backup!='')
            $addSQL .= " AND a.pid IN (SELECT x.pid FROM person x WHERE x.pid=a.pid AND x.status_backup='".$stat_backup."')";
            
        if($is_restore!='')
            $addSQL .= " AND a.is_restore ='".$is_restore."'";
            
        
        $sql = "SELECT a.pbid,a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                      , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email
                      ,get_name(a.backup_id) as user,date(a.backup_time) as tgl_backup,a.backup_time,b.description as ket_backup
                      , (SELECT bb.status_backup FROM person bb WHERE bb.pid = b.pid) status_backup, a.is_restore
                      ,get_name(r.create_id) as user_restore,date(r.create_time) as tgl_restore,r.create_time as time_restore,r.new_pid,r.description as ket_restore
                FROM person_backup a 
                LEFT JOIN person_backup_history b ON (a.pid = b.pid AND b.backup_type=0 AND b.status_backup=0)
                LEFT JOIN person_backup_history r ON (a.pid = r.pid AND r.backup_type=1 AND r.status_backup=2 AND a.is_restore IS TRUE)
                WHERE 1=1
                ".$addSQL."
                ORDER BY a.backup_time
                ";
    	$rs = $base->dbQuery($sql);
        
        //halaman cp 19-09-2014
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
            if($k!='row' && $k!='mod')$add_link .= "&cmd=backup_rm_list&".$k."=".$v;
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel)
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

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        //phpinfo();
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
	    $no =  1;
        
        while(!$rs->EOF){
            
            if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
            }
            
            if($rs->fields['status_backup']!=''){
                $status_backup = ($rs->fields['status_backup']=='0')? '<strong style="color:red;">Not Used</strong>' : '<strong style="color:blue;">Be Used</strong>';
            }
            
            $phone = "";
            if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
                $phone .= "(".$rs->fields['ph_code'].")  "; 
            }
            if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
                $phone .= $rs->fields['ph_nr'];
            }
            if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
                $phone .= " / ".$rs->fields['mobile_nr1'];
            }
            
            $norm = $this->get_medical_record_id($rs->fields['pid']);
            $fungsi = '';
            if($rs->fields['is_restore'] == 't'){
                $fungsi .= "<input type=\"button\" value=\"Detail Pasien\" onclick=\"window.open('?mod=patient_select&pid=".$rs->fields['pid']."&cmd=view_detail','mywindow','toolbar=yes, location=yes,directories=yes,status=yes,menubar=yes,scrollbars=yes,copyhistory=yes,resizable=yes');\" />";
            }else{
                $fungsi .= "<input type=\"button\" name=\"bRest\" id=\"bRest\" value=\"Restore\" onclick=\"if (confirm('Restore data pasien ".$norm." ?')) {otorisasi('restoretblperson_".$rs->fields['pid']."_".$rs->fields['pbid']."');return false;}\" />";
            }
            
            $tpl->assignDynamic('row',array(
                'vno'       => $no+$num,
                'vpid'		=> $rs->fields['pid'],
                'vnorm'		=> $norm,
                'vno_ktp'   => $rs->fields['nat_id_nr'],
                'vnama'     => $rs->fields['name_real'].", ".$rs->fields['title'],
                'vttl'      => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
                'vsex'      => $sex,
                'vstatus'   => $rs->fields['status'],
                'vagama'    => ucfirst($rs->fields['religion']),
                'vemail'    => $rs->fields['email'],
                'valamat'   => $rs->fields['addr_str1'],
                'vtelp'     => ($phone=='')? '-' : $phone,
                'vtgl_backup'   => $d->isodate2stringina($rs->fields['tgl_backup'])." / ".$d->dbtstamp2stringtime($rs->fields['backup_time']),
                'vuser_backup'  => $rs->fields['user'],
                'vstatus_backup'=> $status_backup,
                'vdesc_backup'  => $rs->fields['ket_backup'],
                'vtgl_restore'  => ($rs->fields['tgl_restore']=='')? '-' : $d->isodate2stringina($rs->fields['tgl_restore'])." / ".$d->dbtstamp2stringtime($rs->fields['time_restore']),
                'vuser_restore' => ($rs->fields['user_restore']=='')? '-' : $rs->fields['user_restore'],
                'vrm_new'       => ($rs->fields['new_pid']=='')? '-' : $rs->fields['new_pid'],
                'vdesc_restore' => ($rs->fields['ket_restore']=='')? '-' : $rs->fields['ket_restore'],
                'vfungsi'       => $fungsi,
            )); 
            $no++;      
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }     
        
        $keterangan = 'Proses Backup data pasien berhasil. Sekarang data pasien dapat di update/edit untuk digunakan oleh pasien baru.
                        Apabila data akan di restore/dikembalikan silahkan lakukan proses Restore Data Identitas, 
                        maka data pasien yang di backup akan di kembalikan dengan nomor Rekam Medis yang baru.';
        
        $sqlb = "SELECT 'ALL' as tipe, '' as id UNION ALL
                   SELECT 'Be used' as tipe, '1' as id UNION ALL
                   SELECT 'Not used' as tipe, '0' as id";
        $rs_b = $base->dbquery($sqlb);     
        $cb_stat_b = $rs_b->getmenu2('stat_backup',$stat_backup,false,false,0,'class="textbox" id="stat_backup"');
        
        $sqlr = "SELECT 'ALL' as tipe, '' as id UNION ALL
                   SELECT 'Restored' as tipe, 't' as id UNION ALL
                   SELECT 'Not Restored' as tipe, 'f' as id";
        $rs_r = $base->dbquery($sqlr);     
        $cb_stat_r = $rs_r->getmenu2('is_restore',$is_restore,false,false,0,'class="textbox" id="is_restore"');
                        
		$tpl->assign(array(
			'TITLE'		    => $base->getLang('Restore Data Identitas Pasien'),
            'Periode'	    => $base->getLang('Periode'),
            'sampai'	    => $base->getLang('Sampai'),
			'No. MR'	    => $base->getLang('No. MR'),
            'No. RM New'    => $base->getLang('No. MR New'),
			'Nama'		    => $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	    => $base->getLang('Alamat'),
			'No. Telp'	    => $base->getLang('No. Telp'),
			'NO_KTP'	    => $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
            'Ket Backup'    => $base->getLang('Keterangan Backup'),
            'Tgl.Backup'    => $base->getLang('Tgl. Backup'),
            'User Backup'   => $base->getLang('User Backup'),
            'Status Backup'	=> $base->getLang('Status Backup'),
            'Status Restore'=> $base->getLang('Status Restore'),
            'Ket Restore'   => $base->getLang('Keterangan Restore'),
            'Tgl.Restore'   => $base->getLang('Tgl. Restore'),
            'User Restore'  => $base->getLang('User Restore'),
            'New MR'	    => $base->getLang('New MR'),
            'Backup'	    => $base->getLang('Backup'),
            'Restore'	    => $base->getLang('Restore'),
            'Action'	    => $base->getLang('Action'),
			'sid'		    => MYSID,
            'tgl1'          => $tgl1,
            'tgl2'          => $tgl2,
            'key_pid'       => $pid,
            'CB_SB'         => $cb_stat_b,
            'CB_SR'         => $cb_stat_r,
            'mod_action'    => '?mod=backup_rm_adm&cmd=backup_rm_list',
            'mod_restore_form'=> '?mod=backup_rm_adm&cmd=restore_form_rm',
		));
        
		$this->tpl = $tpl;
	}/*}}}*/
    
    /**
     * sub_restore_form_rm
     * form isian untuk restore data dari person_backup
     * @author cv 14-10-2014
    */
    function sub_restore_form_rm($base)/*{{{*/
    {
        if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $pid    = $this->get_var('pid');
        $pbid   = $this->get_var('pbid');
        $tpl = $base->_get_tpl('restore_form_rm.html');
		$pid = $this->get_var('pid');	
        $d = new dateparse;
        
        $sql = "SELECT a.pbid,a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                    , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email,b.description
                    ,get_name(a.backup_id) as user,date(a.backup_time) as tgl_backup,a.backup_time,b.status_backup
                FROM person_backup a , person_backup_history b 
                WHERE a.pid = b.pid AND b.backup_type=0 AND b.status_backup=0
                AND a.pid=".$pid." ";
    	$rs = $base->dbQuery($sql);
        
        $keterangan = $base->getLang("Data identitas pasien akan dipulihkan, jika proses berhasil makan seluruh data pasien ".$rs->fields['name_real']."
                        akan dikembalikan dan pasien akan mendapatkan nomor Rekam Medis baru.");
        
        
        if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
        }
        
        if($rs->fields['status_backup']!=''){
            $status_backup = ($rs->fields['status_backup']=='0')? 'Not Used' : 'Used';
        }
        
        $phone = "";
        if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
            $phone .= "(".$rs->fields['ph_code'].")  "; 
        }
        if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
            $phone .= $rs->fields['ph_nr'];
        }
        if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
            $phone .= " / ".$rs->fields['mobile_nr1'];
        }
        
		$tpl->assign(array(
            'KETERANGAN'=> $base->getLang($keterangan),
            'Patient Information'   => $base->getLang('patient restore information'),
            'Backup Information'    => $base->getLang('Backup Information'),
			'TITLE'		=> $base->getLang('Restore Data Identitas Pasien'),
			'No. RM'	=> $base->getLang('No. RM'),
			'Nama'		=> $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	=> $base->getLang('Alamat'),
			'No. Telp'	=> $base->getLang('No. Telp'),
			'NO_KTP'	=> $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
			'Status'    => $base->getLang('Status'),
			'Agama'     => $base->getLang('Agama'),
			'Email'     => $base->getLang('Email'),
            'Ket Backup'    => $base->getLang('Keterangan Backup'),
            'Ket Restore'   => $base->getLang('Keterangan Restore'),
            'Tgl.Backup'    => $base->getLang('Tanggal/ Jam Backup'),
            'User Backup'   => $base->getLang('User Backup'),
			'sid'		    => MYSID,
			'CONFIRM'	    => $base->getLang('Edit data identitas pasien ini ?'),
            
            'vpbid'         => $rs->fields['pbid'],
            'vpid'		    => $rs->fields['pid'],
            'vnorm'		    => $this->get_medical_record_id($rs->fields['pid']),
            'vno_ktp'       => $rs->fields['nat_id_nr'],
            'vnama'         => $rs->fields['name_real'].", ".$rs->fields['title'],
            'vttl'          => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
            'vsex'          => $sex,
            'vstatus'       => $rs->fields['status'],
            'vagama'        => ucfirst($rs->fields['religion']),
            'vemail'        => $rs->fields['email'],
            'valamat'       => $rs->fields['addr_str1'],
            'vtelp'         => ($phone=='')? '-' : $phone,
            'vtgl_backup'   => $d->isodate2stringina($rs->fields['tgl_backup'])." / ".$d->dbtstamp2stringtime($rs->fields['backup_time']),
            'vuser'         => $rs->fields['user'],
            'vket_backup'   => $rs->fields['description'],
            'vdescription'  => $rs->fields['description'],
            'mod_action'    => '?mod=backup_rm_adm&cmd=restore_form_rm_act',
            'mod_cancel'    => '?mod=backup_rm_adm&cmd=backup_rm_list',
            'mod_selesai'   => '?mod=backup_rm_adm&cmd=restore_form_rm_act',
		));
		$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_restore_form_rm_act($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$pbid = $this->get_var('pbid');
        $pid = $this->get_var('pid');
		$description = $this->get_var('description');
		
        //cek dulu apakah sudah pernah di restore apa belum
        $cekPBID_restore = $base->dbgetone("SELECT is_restore FROM person_backup WHERE pbid =".$pbid." AND pid=".$pid." AND is_restore IS TRUE");
        if($cekPBID_restore) {
			$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' sudah ada di restore.');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>');
		}
        //echo 'pbid='.$pbid.' pid='.$pid.' desc='.$description;
        //die();
        // proses restore di simpan di fungsi terpisah supaya bisa digunakan di modul lain
        LoadClass("modules.rekam_medis.backup_rm"); // load file backup_rm.inc.php
        $backup_rm = new backup_rm($base,'_dummy');
        $ok = $backup_rm->_act_restore_rm($base,$pbid,$pid,$description);
        
		if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            $alert = $base->getLang('Proses GAGAL !!!');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm_adm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>'); 
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
            $alert = $base->getLang('Data berhasil di restore !!!');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm_adm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>');
		} 
    }/*}}}*/
    
    function _get_status_bill($base, $pid, $regpid = 0) /*{{{*/
    {
    	$sql = "SELECT (CASE WHEN (SELECT COUNT(bprid) FROM bill_patient_row WHERE regpid = a.regpid) = 0 AND a.is_discharged IS TRUE THEN
				    	't'
				    ELSE (CASE WHEN (SELECT COUNT(bprid) FROM bill_patient_row WHERE bpid IS NULL AND regpid = a.regpid) > 0 THEN
				    		'f'
						ELSE
				    		(CASE WHEN b.is_closed IS TRUE THEN 't' ELSE 'f' END)
				        END)
				    END)
				FROM regpatient a
				LEFT JOIN bill_patient b ON a.regpid = b.regpid
				WHERE a.pid = $pid AND a.pid <> 0 AND a.ifirm_id IS NULL
				LIMIT 1";
		$cek_status_bill = $base->dbGetOne($sql);

		$status_bill = ($cek_status_bill == 't') ? true : false;

		return $status_bill;
		}
		
		// start hendri 06-05-2019 #hak kelas bpjs
		function sub_cek_kelas_bpjs($base) {
			$pid 					= $this->get_var('pid');
			$kelas_pilih 	= $this->get_var('kelas_pilih');
			$hak_kelas 		= $this->get_var('hak_kelas');

			$result = $this->cek_kelas_tanggungan_bpjs($base, $pid, $hak_kelas, $kelas_pilih);
			die($result);
		}

		function sub_update_kelas_bpjs($base) {
			// if($this->S['userdata']->pid==1) $base->db->debug=true;

			$pid 					= $this->P['pid'];
			$hak_kelas 		= $this->P['hak_kelas'];

			$base->db->beginTrans();

			$record = array();
			$record['hak_kelas'] = $hak_kelas;

			$sql = "SELECT hak_kelas FROM person WHERE pid = {$pid}";
			$rs = $base->db->Execute($sql);
			$sql_u = $base->db->GetUpdateSQL($rs, $record);
			$ok = $base->dbQuery($sql_u);

			if($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			}

			if($ok) {
				$base->db->commitTrans();	
				die('SUCCESS');
			} else {
				$base->db->rollbackTrans();
				die('ERR');
			}
		}
		// end hendri 06-05-2019 #hak kelas bpjs

		function sub_ttd_pentablet_2 ($base) /*{{{*/
	  	{
	  		$tpl = $base->_get_tpl('ttd_pentablet_2.html');

	  		$jenis = $this->get_var('jenis');
	  		$tipe = $this->get_var('tipe');
			$varlain = $this->get_var('varlain');

	  		$tpl->assign(array(
	  			'VJENIS'	=> $jenis,
	  			'VTIPE'		=> $tipe,
	  			'VVARLAIN'	=> $varlain,
	  		));

	  		$this->tpl = $tpl;
	  	} /*}}}*/

		//B: teramobilev3
        function sub_cekpasienada($base){
            $tpl    = $base->_get_tpl('masuk_no_rm_perjanjian.html');
            $mod    = "person_add&name_real=".rawurlencode(ucwords($this->get_var('name_real')))."&birth_place=".rawurlencode($this->get_var('birth_place'))."&bdate=".$this->get_var('bdate')."&nat_idnr=".$this->get_var('nat_idnr')."&bmonth=".$this->get_var('bmonth')."&byear=".$this->get_var('byear')."&addr_str1=".rawurlencode($this->get_var('addr_str1'))."";
            $mod    .= "&sex=".$this->get_var('sex')."&ph_nr=".$this->get_var('ph_nr')."&mobile_nr=".$this->get_var('mobile_nr')."&peid=".$this->get_var('peid')."";

            $tpl->assign(array(
                'HREF'      => $mod,
                'peid'      => $this->get_var('peid'),
                'VNAMAP'    => $this->get_var('name_real'),
            ));

            $this->tpl = $tpl;
        }

        function sub_caripasienperjan($base){
            $nama   = $this->get_var('nama');
            $tpl    = $base->_get_tpl('cari_pasien_otc_perjanjian.html');
            $tpl->defineDynamicBlock('row');

            $sql    = "SELECT * FROM person WHERE upper(name_real) like upper('%".$nama."%') AND pid>1";
            $rs     = $base->dbQuery($sql);

            if($rs->EOF){
                $tpl->assign('row', '<tr align="center"><td colspan="10">No Data Matches</td></tr>');
            }
            while(!$rs->EOF){
                $tpl->assignDynamic('row',array(
                    'VRM'           => $this->get_medical_record_id($rs->fields['pid']),
                    'VNAMA'         => $rs->fields['name_real'],
                    'VNICK'         => $rs->fields['name_nick'],
                    'VTEMPAT_LAHIR' => $rs->fields['birth_place'],
                    'VTGL_LAHIR'    => date('d-M-Y',strtotime($rs->fields['date_birth'])),
                    'PILIH'         => $base->getLang('Pilih'),
                    'VPID'          => $rs->fields['pid'],
                    'PEID'          => $this->get_var("peid"),
                    'SID'           => MYSID,
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }

            $tpl->assign('TITLE',$base->getLang('Cek Pasien'));
            $this->tpl = $tpl;
        }

        function sub_update_norm_rajal_otc($base){
		  $ok = $base->dbQuery("UPDATE perjanjian SET pid = ".$this->get_var("pid")." WHERE peid = ".$this->get_var("peid"));
		 
		  if($ok){
			$url		= "/push/setPidUsers";
			$json_data 	= array(
				"rsid"  => $rsid,
				"peid"  => $this->get_var("peid"),
				"pid"   => $this->get_var("pid"),
				"patientotc"   => true
			);
			$base->dbQuery("UPDATE person SET mobile_sync_status = true WHERE pid = ".$this->get_var("pid"));
			$modRequest	= $this->mobileRequest($url, $json_data, true);

		    	die("<script>alert('Berhasil Simpan');window.close();');</script>");
		  }else{
		    	die("<script>alert('Gagal Simpan');window.close();');</script>");
		  }
		}
        //E: teramobilev3

        //B: mobile_jknv2_new
		function sub_cek_nik($base, $nik_regis='', $from_regis = 'f', $pid_regis = '') /*{{{*/
		{
			// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			$pid = $this->get_var('pid',$pid_regis);
			$nik = $this->get_var('nik',$nik_regis);

			if(trim($nik) != '' && trim($nik)!='9999999999999999'){
				if($pid != '' && $pid != '0') $addSql = " AND pid <> ".$pid." AND merge_pid IS NULL "; // mobile_jknv2_new
				$rs = $base->dbQuery("SELECT pid, name_real FROM person WHERE pid > 1 AND trim(LOWER(nat_id_nr)) = '".trim(strtolower($nik))."' {$addSql} ORDER BY pid ASC LIMIT 5");
				if($rs->EOF){
					$ret['code'] = 200;
					$ret['msg'] = '';
				}else{
					$msg = '';
					while(!$rs->EOF){
						if($from_regis == 't')
							$msg .= "- RM ".$rs->fields['pid']." [".$rs->fields['name_real']."]<br>";
						else
							$msg .= "- RM ".$rs->fields['pid']." [".$rs->fields['name_real']."]\n";
						$rs->moveNext();
					}
					$ret['code'] = 201;
	                        	$ret['msg'] = $msg;
				}
			}else{
				$ret['code'] = 201;
				$ret['msg'] = 'NIK Tidak Boleh Kosong';
			}

			if($from_regis == 't') return $ret;
			else die(json_encode($ret));

		} /*}}}*/
		//E: mobile_jknv2_new

		function sub_checkDataPerson($base)
		{
			$nik = $this->get_var('nik','','txt');
			$nama = $this->get_var('nama','','txt');
			$tgl_lahir = $this->get_var('tgl_lahir','','txt');
			if(trim($nik) != '' || trim($nama)!='' || trim($tgl_lahir)!=''){

				$addSql = '';
				if(trim($nik)){
					$addSql .= " AND trim(LOWER(nat_id_nr)) = '".trim(strtolower($nik))."'";
				}

				if(trim($nama)){
					$addSql .= " AND trim(LOWER(name_real)) like '%".trim(strtolower($nama))."%'";
				}

				if(trim($tgl_lahir)){
					$addSql .= " AND date(date_birth) = date('".date('Y-m-d',strtotime($tgl_lahir))."')";
				}

				$rs = $base->dbQuery("SELECT pid, name_real 
										FROM person 
										WHERE pid > 1 
										{$addSql}
										ORDER BY pid ASC LIMIT 1");
				if($rs->EOF){
					$ret['code'] = 200;
					$ret['msg'] = '';
				}else{
					$ret['code'] = 201;
					$ret['pid'] = $rs->fields['pid'];
	                $ret['msg'] = $msg;
				}
			}else{
				$ret['code'] = 201;
				$ret['msg'] = 'Data tidak sesuai';
			}

			die(json_encode($ret));
		}

		function sub_saveDataKonsol($base)
		{
			$pid = $this->get_var('pid','','txt');
			$rs = $base->dbQuery("SELECT * FROM person where pid = ".$pid);

			$fields = [
				"title", "sex", "nat_id_nr", "name_real", "birth_place", "mobile_nr1", "email",
				"addr_ktp", "zip_code_ktp", "kelurahan_ktp", "kecamatan_ktp", "kabupaten_ktp", "province_ktp",
				"addr_str1", "addr_zip", "kelurahan", "kecamatan", "kabupaten", "addr_province",
				"blood_group", "status", "religion", "kd_kerjaan", "citizenship", "kd_last_education",
				"contact_person", "contact_relation", "contact_mobile_nr",
				"ayah", "kerja_ayah", "ibu", "kerja_ibu",
				"sutri", "kerja_sutri", "sutri_nat_id_nr",
				"contact_addr", "contact_zip", "contact_kelurahan", "contact_kecamatan",
				"contact_kabupaten", "contact_province", "date_birth", "last_education", "job"
			];

			$payload = [];
			$ktp_fields = [
				'addr_ktp' => 'addr_str1',
				'zip_code_ktp' => 'addr_zip',
				'kelurahan_ktp' => 'kelurahan',
				'kecamatan_ktp' => 'kecamatan',
				'kabupaten_ktp' => 'kabupaten',
				'province_ktp' => 'addr_province'
			];
			foreach ($fields as $field) {
				if (isset($ktp_fields[$field])) {
					$primary = $rs->fields[$field];
					$fallback = isset($rs->fields[$ktp_fields[$field]]) ? $rs->fields[$ktp_fields[$field]] : null;
					$payload[$field] = !empty($primary) ? $primary : $fallback;
				} else {
					$payload[$field] = isset($rs->fields[$field]) ? $rs->fields[$field] : null;
				}
			}

			$real_zip_code_ktp = $payload['zip_code_ktp'];
			if($payload['zip_code_ktp'] && $payload['province_ktp'] && $payload['kabupaten_ktp'] && $payload['kelurahan_ktp']) {
				$id_province_ktp = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE lower(provinsi) = '".strtolower($payload['province_ktp'])."'");
				$id_kabupaten_ktp = $id_province_ktp ? $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE lower(kabupaten) = '".strtolower($payload['kabupaten_ktp'])."' AND prov_id = '".$id_province_ktp."'") : 0;
				$id_kelurahan_ktp = $id_kabupaten_ktp ? $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE lower(kelurahan) = '".strtolower($payload['kelurahan_ktp'])."' AND kab_id = '".$id_kabupaten_ktp."'") : 0;

				// kebutuhan data konsol di aplikasi v6 bentuk formatnya harus gini
				$payload['zip_code_ktp'] = $id_kelurahan_ktp."-".$real_zip_code_ktp."-".$id_kabupaten_ktp;
			}
			
			$real_contact_zip = $payload['contact_zip'];
			if($payload['contact_zip'] && $payload['contact_province'] && $payload['contact_kabupaten'] && $payload['contact_kelurahan']) {
				$id_contact_province = $base->dbGetOne("SELECT prov_id FROM provinsi WHERE provinsi = '".$payload['contact_province']."'");
				$id_contact_kabupaten = $base->dbGetOne("SELECT kab_id FROM kabupaten WHERE kabupaten = '".$payload['contact_kabupaten']."' AND prov_id = '".$id_contact_province."'");
				$id_contact_kelurahan = $base->dbGetOne("SELECT kel_id FROM kelurahan WHERE kelurahan = '".$payload['contact_kelurahan']."' AND kab_id = '".$id_contact_kabupaten."'");

				// kebutuhan data konsol di aplikasi v6 bentuk formatnya harus gini
				$payload['contact_zip'] = $id_contact_kelurahan."-".$real_contact_zip."-".$id_contact_kabupaten;
			}

			LoadClass('modules.konsolidasi');
			$console = new konsolidasi($base);
			$save_console_patient = $console->sub_saveDataPatient($base,'',$payload);
			$returnConsole = json_decode($save_console_patient, true);
			
			if($returnConsole['metadata']['code'] != 200) {
				$ret['code'] = 201;
				$ret['msg'] = 'Data gagal terdaftar ke pusat';
				die(json_encode($ret));
			}

			$primary_pid = $returnConsole['response']['pid'];
			$update = $base->dbQuery("UPDATE person SET primary_pid = $primary_pid WHERE pid = ".$pid);

			$use_single_rm  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_single_rm'");
			if($use_single_rm == 't' && @intval($primary_pid) > 0){
				$update = $base->dbQuery("UPDATE person SET pid = $primary_pid,local_pid = $pid WHERE pid = ".$pid);
			}
			
			if($update){
				$ret['pid'] = $use_single_rm == 't' ? $primary_pid : $pid;
				$ret['code'] = 200;
				$ret['msg'] = 'Data berhasil terdaftar ke pusat';
			}else{
				$ret['pid'] = '';
				$ret['code'] = 201;
				$ret['msg'] = 'Data gagal terdaftar ke pusat';
			}

			die(json_encode($ret));
		}

		function sub_edit_check_ihs($base)
		{
			$tpl = $base->_get_tpl('edit_check_ihs.html');
			$pid = $this->get_var('pid', '', 'int');

			$sql = "SELECT name_real, nat_id_nr, ihs_nakes, ihs_pasien FROM person a WHERE a.pid = ".$pid; // mobile_jknv2_new
			$rs  = $base->dbquery($sql);

			$tpl->assign(array(
				'VNAME_REAL' => $rs->fields['name_real'],
				'vpid' => $pid,
				'VNIK' => $rs->fields['nat_id_nr'],
				'VRM' => $pid > 1 ? $this->get_medical_record_id($pid) : '',
				'VIHS' => $pid > 1 ? $rs->fields['ihs_pasien'] : $rs->fields['ihs_nakes'],
				'API_CMD' => $pid > 1 ? 'check_ihs_patient' :  'check_ihs_practitioner',
			));

			$this->tpl = &$tpl;
		}

		function sub_act_edit_check_ihs($base){
			// $base->db->debug = true;
			$pid = $this->get_var('pid', '', 'int');
			$nat_idnr = $this->get_var('nat_idnr', '', 'txt');
			$ihs = $this->get_var('ihs', '', 'txt');

			$base->db->beginTrans();

			$rs = $base->dbquery("SELECT * FROM person WHERE pid = $pid");
			$updateData = ['nat_id_nr' => $nat_idnr];
			if ($pid > 1) $updateData['ihs_pasien'] = $ihs;
			else $updateData['ihs_nakes'] = $ihs;

			$sql_update = $base->db->getUpdateSql($rs, $updateData);
			$ok = $base->dbquery($sql_update);

			if($base->db->debug) {
				$base->db->rollbackTrans();
				$ret['code'] = 500;
				$ret['msg'] = 'DEBUG...';
			} else if(!$ok) {
				$base->db->rollBackTrans();
				$ret['code'] = 500;
				$ret['msg'] = 'Proses Gagal';
			} else {
				$base->db->commitTrans();
				$ret['code'] = 200;
				$ret['msg'] = 'Proses Berhasil';
			}
			die(json_encode($ret));
		}

		// FT-221882-TC90184-Penyesuaian_create_IHS[AI] START
		function sub_create_ihs_pasien($base)
		{
			$tpl = $base->_get_tpl('create_ihs_pasien.html');
			$pid = $this->get_var('pid', '', 'int');

			if (!$pid) {
				die('PID tidak valid');
			}

			$sql = "SELECT
						p.pid, p.nat_id_nr, p.name_real, p.sex,
						TO_CHAR(p.date_birth, 'YYYY-MM-DD') AS date_birth,
						COALESCE(p.is_dead, false) AS is_dead,
						COALESCE(p.mobile_nr1, '') AS mobile_nr1,
						COALESCE(p.email, '') AS email,
						COALESCE(p.addr_ktp, '') AS addr_ktp,
						COALESCE(p.kabupaten_ktp, '') AS kabupaten_ktp,
						COALESCE(p.zip_code_ktp, '') AS zip_code_ktp,
						COALESCE(p.province_ktp, '') AS province_ktp,
						COALESCE(p.kecamatan_ktp, '') AS kecamatan_ktp,
						COALESCE(p.kelurahan_ktp, '') AS kelurahan_ktp,
						COALESCE(p.rt_ktp, 0) AS rt,
						COALESCE(p.rw_ktp, 0) AS rw,
						COALESCE(p.status, '') AS civil_status,
						COALESCE(p.contact_person, '') AS contact_person,
						COALESCE(p.contact_mobile_nr, '') AS contact_mobile_nr,
						COALESCE(p.contact_relation, '') AS contact_relation,
						mc.mompid, mc.labor_que, mc.jml_kembar
					FROM person p
					LEFT JOIN mom_child mc ON mc.childpid = p.pid
					WHERE p.pid = '$pid'";

			$rs = $base->dbquery($sql);

			if ($rs->EOF) {
				die('Data pasien tidak ditemukan');
			}

			$d = $rs->fields;

			$jenis     = 'nik';
			$nik_value = $d['nat_id_nr'];

			if (!empty($d['mompid'])) {
				$jenis  = 'ibu';
				$rs_ibu = $base->dbquery("SELECT nat_id_nr FROM person WHERE pid = '{$d['mompid']}'");
				if (!$rs_ibu->EOF) {
					$nik_value = $rs_ibu->fields['nat_id_nr'];
				}
			}

			$multiple_birth = 0;
			if (!empty($d['jml_kembar']) && (int)$d['jml_kembar'] > 1 && !empty($d['labor_que'])) {
				$multiple_birth = (int)$d['labor_que'];
			}

			$kode_provinsi  = '';
			$kode_kabkota   = '';
			$kode_kecamatan = '';
			$kode_desa      = '';
			$nama_provinsi  = '';
			$nama_kabkota   = $d['kabupaten_ktp'];
			$nama_kecamatan = '';
			$nama_kelurahan = '';

			if (!empty($d['kelurahan_ktp']) && !empty($d['kecamatan_ktp'])) {
				$kel = str_replace("'", '', $d['kelurahan_ktp']);
				$kec = str_replace("'", '', $d['kecamatan_ktp']);
				$kab = str_replace("'", '', $d['kabupaten_ktp']);

				$sql_wil = "SELECT
								prov.kode_wil      AS kode_provinsi,
								prov.provinsi     AS nama_provinsi,
								kab.kode_wil        AS kode_kabkota,
								kab.kabupaten     AS nama_kabkota,
								kec.kode_wil        AS kode_kecamatan,
								kec.kecamatan     AS nama_kecamatan,
								kel.kode_wil        AS kode_desa,
								kel.kelurahan     AS nama_kelurahan
							FROM kelurahan kel
								LEFT JOIN kecamatan kec ON kec.kec_id = kel.kec_id AND kec.kab_id = kel.kab_id AND kec.prov_id = kel.prov_id AND COALESCE(kec.is_del, false) = false
								LEFT JOIN kabupaten kab ON kab.kab_id = kel.kab_id AND kab.prov_id = kel.prov_id AND COALESCE(kab.is_del, false) = false
								LEFT JOIN provinsi prov ON prov.prov_id = kel.prov_id AND COALESCE(prov.is_del, false) = false
							WHERE LOWER(kel.kelurahan) = LOWER('$kel')
								AND LOWER(kec.kecamatan) = LOWER('$kec')
								AND LOWER(kab.kabupaten) = LOWER('$kab')
								AND COALESCE(kel.is_del, false) = false";

				$rs_wil = $base->dbquery($sql_wil);
				if (!$rs_wil->EOF) {
					$kode_provinsi  = $rs_wil->fields['kode_provinsi'];
					$nama_provinsi  = $rs_wil->fields['nama_provinsi'];
					$kode_kabkota   = $rs_wil->fields['kode_kabkota'];
					$nama_kabkota   = $rs_wil->fields['nama_kabkota'];
					$kode_kecamatan = $rs_wil->fields['kode_kecamatan'];
					$nama_kecamatan = $rs_wil->fields['nama_kecamatan'];
					$kode_desa      = $rs_wil->fields['kode_desa'];
					$nama_kelurahan = $rs_wil->fields['nama_kelurahan'];
				}
			}

			$fmt = function($kode, $nama) {
				if (empty($kode)) return '';
				return $kode . (empty($nama) ? '' : ' - ' . $nama);
			};

			$civil = strtolower(trim($d['civil_status']));
			if (strpos($civil, 'janda') !== false) {
				$marital_raw     = 'Janda';
				$marital_code    = 'W';
				$marital_display = 'Widowed';
			} elseif (strpos($civil, 'duda') !== false) {
				$marital_raw     = 'Duda';
				$marital_code    = 'W';
				$marital_display = 'Widowed';
			} elseif (strpos($civil, 'belum nikah') !== false) {
				$marital_raw     = 'Belum Nikah';
				$marital_code    = 'S';
				$marital_display = 'Never Married';
			} elseif (strpos($civil, 'tidak menikah') !== false) {
				$marital_raw     = 'Tidak Menikah';
				$marital_code    = 'S';
				$marital_display = 'Never Married';
			} elseif (strpos($civil, 'menikah') !== false) {
				$marital_raw     = 'Menikah';
				$marital_code    = 'M';
				$marital_display = 'Married';
			} else {
				$marital_raw     = '';
				$marital_code    = '';
				$marital_display = '';
			}

			$gender  = ($d['sex'] === 'm') ? 'male' : 'female';
			$is_dead = ($d['is_dead'] === 't' || $d['is_dead'] === 'true' || $d['is_dead'] === true) ? 'true' : 'false';

			$tpl->assign(array(
				'VPID'             => $pid,
				'VJENIS_NIK'       => $jenis === 'nik' ? 'selected' : '',
				'VJENIS_IBU'       => $jenis === 'ibu' ? 'selected' : '',
				'VNIK'             => htmlspecialchars($nik_value),
				'VNAME'            => htmlspecialchars($d['name_real']),
				'VGENDER_MALE'     => $gender === 'male' ? 'selected' : '',
				'VGENDER_FEMALE'   => $gender === 'female' ? 'selected' : '',
				'VBIRTHDATE'       => $d['date_birth'],
				'VDECEASED'        => $is_dead,
				'VMULTIPLEBIRTH'   => $multiple_birth,
				'VPHONE'           => htmlspecialchars($d['mobile_nr1']),
				'VEMAIL'           => htmlspecialchars($d['email']),
				'VADDRESS'         => htmlspecialchars($d['addr_ktp']),
				'VADDRESS_CITY'    => htmlspecialchars($nama_kabkota),
				'VPOSTAL'          => htmlspecialchars($d['zip_code_ktp']),
				'VPROV'            => htmlspecialchars($kode_provinsi),
				'VPROV_DISPLAY'    => htmlspecialchars($fmt($kode_provinsi, $nama_provinsi)),
				'VCITY_CODE'       => htmlspecialchars($kode_kabkota),
				'VCITY_DISPLAY'    => htmlspecialchars($fmt($kode_kabkota, $nama_kabkota)),
				'VDISTRICT'        => htmlspecialchars($kode_kecamatan),
				'VDISTRICT_DISPLAY'=> htmlspecialchars($fmt($kode_kecamatan, $nama_kecamatan)),
				'VVILLAGE'         => htmlspecialchars($kode_desa),
				'VVILLAGE_DISPLAY' => htmlspecialchars($fmt($kode_desa, $nama_kelurahan)),
				'VRT'              => $d['rt'],
				'VRW'              => $d['rw'],
				'VMARITAL_TDK'     => $marital_raw === 'Tidak Menikah' ? 'selected' : '',
				'VMARITAL_BLM'     => $marital_raw === 'Belum Nikah'   ? 'selected' : '',
				'VMARITAL_NKH'     => $marital_raw === 'Menikah'       ? 'selected' : '',
				'VMARITAL_JND'     => $marital_raw === 'Janda'         ? 'selected' : '',
				'VMARITAL_DDA'     => $marital_raw === 'Duda'          ? 'selected' : '',
				'VMARITAL_CODE'    => $marital_code,
				'VMARITAL_DISPLAY' => $marital_display,
				'VCONTACT_NAME'    => htmlspecialchars($d['contact_person']),
				'VCONTACT_PHONE'   => htmlspecialchars($d['contact_mobile_nr']),
				'VCONTACT_REL'     => htmlspecialchars($d['contact_relation']),
			));

			$this->tpl = &$tpl;
		}

		function sub_act_create_ihs_pasien($base)
		{
			$payload = [
				'pid'                   => (int)$this->get_var('pid', '', 'int'),
				'jenis'                 => $this->get_var('jenis', '', 'txt'),
				'value'                 => $this->get_var('value', '', 'txt'),
				'name'                  => $this->get_var('name', '', 'txt'),
				'gender'                => $this->get_var('gender', '', 'txt'),
				'birthDate'             => $this->get_var('birthDate', '', 'txt'),
				'deceasedBoolean'       => $this->get_var('deceasedBoolean', 'false', 'txt') === 'true',
				'multipleBirthInteger'  => (int)$this->get_var('multipleBirthInteger', '0', 'int'),
				'phone_mobile'          => $this->get_var('phone_mobile', '', 'txt'),
				'email'                 => $this->get_var('email', '', 'txt'),
				'address'               => $this->get_var('address', '', 'txt'),
				'address_city'          => $this->get_var('address_city', '', 'txt'),
				'address_postal_code'   => $this->get_var('address_postal_code', '', 'txt'),
				'address_province'      => $this->get_var('address_province', '', 'txt'),
				'address_city_code'     => $this->get_var('address_city_code', '', 'txt'),
				'address_district'      => $this->get_var('address_district', '', 'txt'),
				'address_village'       => $this->get_var('address_village', '', 'txt'),
				'address_rw'            => $this->get_var('address_rw', '', 'txt'),
				'address_rt'            => $this->get_var('address_rt', '', 'txt'),
				'maritalStatus'         => $this->get_var('maritalStatus', '', 'txt'),
				'maritalStatus_display' => $this->get_var('maritalStatus_display', '', 'txt'),
				'contact_name'          => $this->get_var('contact_name', '', 'txt'),
				'contact_phone'         => $this->get_var('contact_phone', '', 'txt'),
				'contact_relationship'  => 'C',
			];

			$base_url = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satusehat_service_url'");

			if (empty($base_url)) {
				$ret = ['code' => 500, 'msg' => 'URL layanan SatuSehat tidak dikonfigurasi'];
				die(json_encode($ret));
			}

			if (substr($base_url, -1) !== '/') {
				$base_url .= '/';
			}

			$endpoint   = 'api/patientcreateihs';
			$token = Satusehat::generateToken($base, $_SESSION['userdata']->login_id, $base->kcfg['key']);

			$apiResponse = SatuSehat::sent_request($base, $endpoint, $payload, 'POST', $base_url, false, $token);

			if (!is_object($apiResponse)) {
				$ret = ['code' => 500, 'msg' => 'Respons API tidak valid'];
				die(json_encode($ret));
			}

			// Sukses: response memiliki field 'id'
			if (!empty($apiResponse->id)) {
				$ihs_id  = $apiResponse->id;
				$pid_upd = (int)$payload['pid'];

				$rs_upd     = $base->dbquery("SELECT ihs_pasien FROM person WHERE pid = $pid_upd");
				$sql_update = $base->db->getUpdateSql($rs_upd, ['ihs_pasien' => $ihs_id]);
				$base->dbquery($sql_update);

				$ret = ['code' => 200, 'msg' => 'IHS berhasil dibuat', 'ihs_id' => $ihs_id];
				die(json_encode($ret));
			}

			// Error: OperationOutcome
			if (isset($apiResponse->resourceType) && $apiResponse->resourceType === 'OperationOutcome') {
				$msg = 'Gagal membuat IHS';
				if (!empty($apiResponse->issue) && is_array($apiResponse->issue)) {
					$issue = $apiResponse->issue[0];
					if (!empty($issue->details->text)) {
						$msg = $issue->details->text;
					} elseif (!empty($issue->diagnostics)) {
						$msg = $issue->diagnostics;
					}
				}
				$ret = ['code' => 500, 'msg' => $msg];
				die(json_encode($ret));
			}

			$ret = ['code' => 500, 'msg' => 'Respons tidak dikenali dari server SatuSehat'];
			die(json_encode($ret));
		}
		// FT-221882-TC90184-Penyesuaian_create_IHS[AI] END
}

?>
