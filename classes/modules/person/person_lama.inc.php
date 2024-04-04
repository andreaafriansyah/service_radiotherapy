<?php
/**
#:set foldmethod=marker
 * @author: Luki R <luki@terakorp.com>
 * Edited by: Firman Wandayandi <firman@php.net>, 2005/02/17 14:18:17
 * Edited by: antio <antio_7@yahoo.com>, 2008/02/27 11:47:17
*/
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
                                        true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!=''){
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              				FROM insurance_firm a,firm_type b
              				WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              				AND a.parent_firm='".$this->get_var('ifirm_id')."'ORDER BY a.ifirm_name");
          				$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              				true, false, 0, 'class="textbox"');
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
		    	select '".$base->getLang('wiraswasta/Pengusaha')."' as job, 'K04' as kd_kerjaan				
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
        $key     = $this->get_var('key');
        $tipe = $this->get_var('tipe');
        $kec = $this->get_var('kec');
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
		$mydefprovinsi = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"));
		$mydefprovinsi = $base->dbgetone("SELECT prov_id FROM tprovinsi WHERE UPPER(provinsi) LIKE '%".$mydefprovinsi."%'");
				
		$mydefkabupaten = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='company_kabupaten_kota'"));
		$mydefkabupaten = strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='company_kabupaten_kota'"));
		
		
		$provinsi = $this->get_var('province',$mydefprovinsi);
		//pengecekan kab  biar gx nempel terus di query (default ke bandung kab_id = 04)
		$sql_cek_kab = $base->dbgetone("SELECT kabupaten FROM tkabupaten WHERE prov_id ='$provinsi' AND UPPER(kabupaten) LIKE '%".$mydefkabupaten."%'");
		
			if (!empty($sql_cek_kab)){
				//echo "masuk";
				$mydefkabupaten = $base->dbgetone("SELECT kab_id FROM tkabupaten WHERE UPPER(kabupaten) LIKE '%".$mydefkabupaten."%'");
			}else $mydefkabupaten = '';
		$kabupaten = $this->get_var('kabupaten',$mydefkabupaten);
		
        $sql_prov = "(SELECT '[Semua]' as provinsi,'-1' as prov_id)
					UNION ALL 
					(SELECT provinsi,prov_id FROM tprovinsi ORDER BY prov_id asc)";
		$rs_prov  = $base->dbquery($sql_prov);
        $cbprov = $rs_prov->getmenu2('province',$provinsi,false,false,0,'class="textbox" onChange="_reload()"');
		
        //*
        if($tipe=='1' || $tipe=='2')
		{
			$addSQLKAB = ($provinsi=='-1' || $provinsi == '')?" WHERE prov_id IS NOT NULL " : " WHERE prov_id='".$provinsi."' ";
			
			$sql_kab = "(SELECT '[Semua]' as kabupaten,'-1' as kab_id)
						UNION ALL 
						(SELECT kabupaten,kab_id FROM tkabupaten ".$addSQLKAB." ORDER BY kabupaten asc)";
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
             'VCBKAB'         => $cbkab,
        ));
				
		$addSQL = ($provinsi=='-1' || $provinsi == '')?" WHERE a.prov_id IS NOT NULL " : " WHERE a.prov_id='".$provinsi."' ";
		$addSQL .= ($kabupaten=='-1' || $kabupaten == '')?" AND b.kab_id IS NOT NULL " : " AND b.kab_id='".$kabupaten."' ";
		
        if($tipe=='1'){
            $addSQL .= ($key=='')?"":" AND LOWER(d.kelurahan) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id,c.kecamatan,c.kec_id, d.kelurahan,d.kel_id
                    FROM tprovinsi a
                    	LEFT JOIN tkabupaten b ON a.prov_id=b.prov_id
                        LEFT JOIN tkecamatan c ON b.kab_id=c.kab_id AND a.prov_id=c.prov_id
                        LEFT JOIN tkelurahan d ON c.kec_id=d.kec_id AND a.prov_id=d.prov_id AND b.kab_id=d.kab_id
                        ".$addSQL." ORDER BY d.kelurahan ASC ";
        }   
        if($tipe=='2'){
            $addSQL .= ($key=='')?"":" AND LOWER(c.kecamatan) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id,c.kecamatan,c.kec_id
                    FROM tprovinsi a
                    	LEFT JOIN tkabupaten b ON a.prov_id=b.prov_id
                        LEFT JOIN tkecamatan c ON b.kab_id=c.kab_id AND a.prov_id=c.prov_id
                        ".$addSQL." ORDER BY c.kecamatan ASC ";
        }  
        if($tipe=='3'){
            $addSQL .= ($key=='')?"":" AND LOWER(b.kabupaten) LIKE LOWER('%$key%')";
            
            $sql = "SELECT a.provinsi,a.prov_id,b.kabupaten,b.kab_id
                    FROM tprovinsi a
                    	LEFT JOIN tkabupaten b ON a.prov_id=b.prov_id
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
                 
                 'VUSER'        => $rs->fields['petugas_peminta']
           ));
           
           $tpl->parseConcatDynamic('row');
           $rs->movenext();
        }
        
        $this->tpl = $tpl;
     }/*}}}*/
    /******************************************* SEND CODING ICEP DATA PROV,KAB,KEC,KEL ********************************************/
    
  	function sub_add_person($base)/*{{{*/
  	{
		$d = new DateParse();
	    $tpl = $base->_get_tpl("person_add_simple2.html");
	    //static
	    $this->_fill_tpl_static_vars($base,$d,$tpl);
	    //dynamic
	    if($this->get_var('peid')!==''){
		 	$disb= "disabled=\"disabled\"";
		}
		else{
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
			
				if ($kecamatan =='Dalam Negeri' || $kecamatan =='Luar Negeri')
				{
					$tpl->assign(array(
					'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
					));				
				
				}
			
			else
				{
			
			
				$sql_kab = "select p.kode_pos, p.kode_pos from kode_pos p
							left join kecamatan k ON (k.kab_id=p.kab_id)
							where k.kecamatan='$kecamatan'";
				
				$rs_sql_kab = $base->dbquery($sql_kab);
				$kodepos = $rs_sql_kab->getmenu2('addr_zip',$this->get_var('addr_zip',$kodepos),true,false,0,'class="textbox"');
		
		$tpl->assign(array(
			'VADDR_ZIPP' =>  $kodepos,
			
		));		}
		
		
			}
		else
		{

					$tpl->assign(array(
					'VADDR_ZIPP' =>  '<input name="addr_zip" type="text"  id="addr_zip2" value="{VADDR_ZIP}" maxlength="7"> ',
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
            if($data==$this->get_var('contact_relation')){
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
										WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  
                                        AND a.ftid=b.ftid  
                                        AND a.end_date >= now() 
                                        ORDER BY LOWER(a.ifirm_name) 
										");
			/*
			$res_firm = $base->dbQuery("
										SELECT * FROM (
											   SELECT 'Non Penjamin' AS ifirm_name, 0 AS ifirm_id
											   UNION ALL
											   (SELECT a.ifirm_name, a.ifirm_id
											   FROM insurance_firm a, firm_type b
											   WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'
													 AND a.ftid=b.ftid
											   ORDER BY a.ifirm_name)
										) z
										");
			*/							
            	$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
				//print_r($on_ch);						
		if($this->get_var('ifirm_id')!=''){
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              				FROM insurance_firm a,firm_type b
              				WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
                            AND a.end_date >= now() 
              				AND a.parent_firm='".$this->get_var('ifirm_id')."'ORDER BY a.ifirm_name");
          				$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              				true, false, 0, 'class="textbox"');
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
		    	select '".$base->getLang('wiraswasta/Pengusaha')."' as job, 'K04' as kd_kerjaan				
		    	ORDER BY job";
    		$rp = $base->dbQuery($sqp);
    		$vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan'),true,false,0,'class="textbox"');
			

    
		$ol = $this->get_var('ol','no');
        
        if ($this->get_var("odc")=="yes")
        {
            $odc = "yes";
        }
				
		$tpl->assign(array(
            'SID'=>MYSID,
			'OL'					=>	$ol,
            'ODC' => $odc,
			'Person registration'  => $base->getLang('Form Identitas Pasien Baru'),
			'DATENOW'	=> date('d M Y',time()),
			'TIMENOW' => date('H:m',time()),					
			'VTITLE' => $this->P['title2'],
            //icep
            'CHKTIT1'	=> ($this->P['title2']=='Tn.') ? 'checked="checked"' : '',
			'CHKTIT2'	=> ($this->P['title2']=='Ny.') ? 'checked="checked"' : '',
			'CHKTIT3'	=> ($this->P['title2']=='Nn.') ? 'checked="checked"' : '',
			'CHKTIT4'	=> ($this->P['title2']=='An.') ? 'checked="checked"' : '',
			'CHKTIT5'	=> ($this->P['title2']=='By.') ? 'checked="checked"' : '',
            //end icep
            
			'VDISB' => $disb,
			'VNAME_FAMILY' => $this->P['name_family'],
			'VNAME_REAL' => $this->get_var('name_real'),
			'VNAME_MARGA'  => $this->P['name_marga'],
			'VWORKPLACE' => $this->P['workplace'],
			
			'MALE_CHECKED' => ($this->get_var('sex')=='m') ? 'checked':'',
			'FEMALE_CHECKED' => ($this->get_var('sex')=='f') ? 'checked':'',
			
			'CHK_RELIGION_1'	=> ($this->get_var('religion')=='islam') ? 'checked':'',
			'CHK_RELIGION_2'	=> ($this->get_var('religion')=='kristen') ? 'checked':'',
			'CHK_RELIGION_3'	=> ($this->get_var('religion')=='katholik') ? 'checked':'',
			'CHK_RELIGION_4'	=> ($this->get_var('religion')=='budha') ? 'checked':'',
			'CHK_RELIGION_5'	=> ($this->get_var('religion')=='hindu') ? 'checked':'',
			'CHK_RELIGION_6'	=> ($this->get_var('religion')=='kepercayaan') ? 'checked':'',
			'CHK_RELIGION_7'	=> ($this->get_var('religion')=='lain2') ? 'checked':'',
			//'VBIRTH_PLACE' => $this->get_var('birth_place'),
			//'VBIRTH_PLACE' => $this->get_var('birth_place', $base->dbgetone("SELECT data FROM configs WHERE confname='city' ")),
            'VBIRTH_PLACE' => $this->get_var('birth_place',''),
			'VDATE_BIRTH' => $this->P['date_birth'],					
		  	
            'BYEAR'     => $this->get_var('byear'),
		  	#'OPT_DATE'  => $d->get_combo_option_date($this->get_var('bdate')),
		  	#'OPT_MONTH'  => $d->get_combo_option_month($this->get_var('bmonth')),
			'BDATE'  => $this->get_var('bdate'),
		  	'BMONTH'  => $this->get_var('bmonth'),
            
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
			'VALMT_KANTOR' => $this->P['off_addr'],
			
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
			'VPH_CODE2' => $this->get_var('ph_code2'),
			'VPH_NR2' => $this->get_var('ph_nr2'),
			'VPH_CODE3' => $this->get_var('ph_code3'),
			'VPH_NR3' => $this->get_var('ph_nr3'),						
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
//ADD 3-1-2012
            'Cari'            => $base->getLang('Cari'),
            'VPROVINSI'      => $this->get_var('province',strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"))),
            'VKABUPATEN'      => $this->get_var('kabupaten'),
            'VKECAMATAN'      => $this->get_var('kecamatan'),
            'VKELURAHAN'      => $this->get_var('kelurahan'),
            'VPOSCODE'      => $this->get_var('addr_zip'), 
            'VOLD_RM' => $this->get_var('old_rm'), //add icep
		));
		
		if ($this->page_msg != ""){
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else{
			$tpl->assign('ERRORMSG', '');
		}		
    		$this->tpl =& $tpl;
  	}/*}}}*/

  /** act insert / update person */
	function sub_person_register($base)/*{{{*/
	{		
		//$base->db->debug = true;
    	//die($_FILES['photo']['name']);
		//check
	
		//akomodir block name edit (antio antio_7@yahoo.com)
		//if ((!$this->P['name_real']) || (!$this->P['sex'])){
		//$base->db->query = true;
        $photoo=$this->get_var('photo_capture');
		
		//echo"1$photoo";
		//die();
		$ss = $this->P['sex'];
		//echo "$ss";
		if ((!$this->P['sex'])){
			$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
			$this->sub_add_person($base);
			return;
		}
		
		$base->db->beginTrans();
		$base->dbquery("SELECT pid FROM person FOR UPDATE");
		
		$record = $this->_fill_record_from_db();
						
		$pid = $this->P['pid'];	
		if ($pid == '')
		{		
			$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
			/*$seqpid1 = @intval($base->dbgetone('SELECT MAX(pid) FROM person'));
			$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person where pid < 4444'));
			
			if ($seqpid == 4443)
			{
				$seqpid = $seqpid + 335;
			}
			else
			{
				$seqpid = $seqpid + 1;
			}
			
			if($seqpid == $seqpid1)
				$seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;*/

				//die($seqpid."yahya");
						
			//insert
			$record['pid'] = $seqpid;
			//unset($record['pid']);
			$record["create_id"] = $_SESSION['userdata']->pid;
			//$record['photo']  = $_FILES['photo']['name'];
			$record['photo'] = $this->get_var('photo_capture');
			$sql = "SELECT * FROM person WHERE pid = -1";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetInsertSQL($rs, $record);
			//die($newsql);
			
		}
		else
		{
			//update		
			$is_edit = true;
			
			$record['contact_person'] = $this->get_var('contact_person');
			$record['contact_addr'] = $this->get_var('contact_addr');
			$record['contact_zip'] = $this->get_var('contact_zip');
			$record['contact_kabupaten'] = $this->get_var('contact_kabupaten');
			$record['contact_province'] = $this->get_var('contact_prov');
			$record['contact_ph_nr'] = $this->get_var('contact_phnr');
			$record['contact_mobile_nr'] = $this->get_var('contact_mobilenr');
			$record['ayah'] = $this->get_var('ayah');
			$record['kerja_ayah'] = $this->get_var('kerja_ayah');
			$record['ibu'] = $this->get_var('ibu');
			$record['kerja_ibu'] = $this->get_var('kerja_ibu');
			$record['sutri'] = $this->get_var('sutri');
			$record['kerja_sutri'] = $this->get_var('kerja_sutri');
					
			#$base->db->debug = true;
			/*if($_FILES['photo']['name']!='')
			{
				$record['photo']  = $_FILES['photo']['name'];
			}*/
			if($this->get_var('photo_capture') != '')
     		 {
        	$record['photo'] = $this->get_var('photo_capture');  
      		 }
             //die('cek');
			$sql = "SELECT * FROM person WHERE pid = $pid";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);
			#die($newsql);			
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
			$base->db->commitTrans();	
		}
		
		if ($pid == '')
		{
		//lihat person pid baru
			//$sql = "select currval('person_pid_seq')";
			$newpid = $seqpid; //$base->dbGetOne($sql);
			$this->Q['pid'] = $newpid;
			$go_poli=$this->get_var('goto_poli');
			if ($go_poli=='yes'){
				  die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=patient_select_admit&tipe=1&pid=".$newpid."&pop_jadwal=yes&".MYSID."');</SCRIPT>");
			}
		}
		else
		{
			$this->Q['pid'] = $pid;
			$newpid=$pid;
		}
				
        //Upload photo by rio
        $files = $base->get_uploaded_files('photo',array("jpg","gif","png","bmp"),false);
								
        if (count($files) > 0)
        {
          $namafile = $newpid.'.'.$files[0]['name'];
          $fp = fopen($base->kcfg['dir_photo'].$namafile,'w');
          fwrite($fp,$files[0]['content']);
          fclose($fp);
        }
		if($this->get_var('photo_capture') != '')
        {
          $file_src = $base->kcfg['basedir'].'assets/jwebcam/uploads/'.$this->get_var('photo_capture');
          $file_dest = $base->kcfg['basedir'].'photo/'.$newpid.'.'.$this->get_var('photo_capture');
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
		//utk janji
		$peid=$this->get_var('peid');
        $pid_j = $this->Q['pid'];
		if($peid!='')
        {	
			
			$sql_u="UPDATE perjanjian SET pid='".$pid_j."' WHERE peid='".$peid."'";
			$base->dbquery($sql_u);
			$sql_c="SELECT * FROM perjanjian WHERE peid='".$peid."'";
			/*
			$sql_c = "SELECT	a.*,b.*
					FROM 	perjanjian a, doctor_schedule b
					WHERE 	a.peid=".$peid."
						AND b.dsid=a.dsid";
			*/
			$re_c=$base->dbquery($sql_c);
		
			$tgl_janji = explode(" ",$re_c->fields['tgl_janji']);
			$date_janji = explode("-",$tgl_janji[0]);
			$wkt_janji = explode(":",$tgl_janji[1]);
			/*
			die("'?mod=patient_admit&tipe=1&pid=".$pid_j."&dsid=".$re_c->fields['dsid']."&did=".$re_c->fields['did']."&doctor_id=".$re_c->fields['doctor_id']."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$date_janji[1]."&peid=".$peid."&".MYSID."'");
			*/
			/**/
            $odc = $this->get_var("odc");
            
			if ($re_c->fields['did']=='5')
            {
			    if ($odc)
                {                    
                    $link = "?mod=patient_admit_odc&tipe=7&cmd=hal_odc&is_perj=yes&pid={$pid_j}&peid={$peid}&".MYSID;    
				    die("<SCRIPT LANGUAGE='JavaScript'>window.location.replace('{$link}');</SCRIPT>");
                } 
                else
                {
				    die("<SCRIPT LANGUAGE='JavaScript'>window.location.replace('?mod=patient_select_admit&tipe=0&pid=".$pid_j."&peid=".$peid."&".MYSID."');</SCRIPT>");
                }
			}
            /*else if ($re_c->fields['did']=='26')
            {
                $link = "?mod=patient_admit_odc&tipe=7&cmd=admit_odc&is_perj=yes&pid={$pid_j}&peid={$peid}&".MYSID;    
				die("<SCRIPT LANGUAGE='JavaScript'>window.location.replace('?mod=patient_select_admit&tipe=0&pid=".$pid_j."&peid=".$peid."&".MYSID."');</SCRIPT>");
			}*/
        	else
            {
	  			/*lamun goto_poli==yes maka luncat ka registrasi poliklinik*/
				die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=patient_select_admit&tipe=1&pid=".$pid_j."&dsid=".$re_c->fields['dsid']."&did=".$re_c->fields['did']."&doctor_id=".$re_c->fields['doctor_id']."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$peid."&".MYSID."');</SCRIPT>");
			}
		}
        else
        {
			if($is_edit == true)
            	die("<SCRIPT LANGUAGE=\"JavaScript\">window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&is_janji=f&".MYSID."');</SCRIPT>");
			else
				die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=patient_ops_select_diagnosa&pid={$pid_j}&page=identity&is_janji=f&".MYSID."');</SCRIPT>");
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

  function sub_person_detail_soap($base)/*{{{*/
  {  	  
  		//---------------------------- untuk invisible some content
		if(!$this->check_spesial_content($base))
		{
			$dis = 'none';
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
				$tpl = $base->_get_tpl('patient_detail_soap.html');		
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
	    #if ($_SESSION['userdata']->pid=='1') var_dump($sql);
    	if ($rs->EOF){
    		$this->tpl = $base->getMessagePage($base->getLang("Data #{$this->Q['pid']} ".$base->getLang('tidak ditemukan').""));
      		return;
    	}
      		//menu admit
											
			//cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$upid AND reg_status='dead'");			
			if (!$dead){				
				$blocked = $this->check_is_blocked($base, $upid);
				//$blocked = false;
				
				$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid);
				$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}
			else{
				$tpl_admit_menu = $this->get_dead_block($base,$upid,$regpid);
				$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}		
			
    	if ($rs->fields['is_admitted'] == 'f' || $rs->fields['pid']=='0') {//belum admit pasien rawat inap				
			# Cek RM masih aktif kah ?			
			$cekRMAktif = $this->_cekRMAktif($base, $upid);	
			if($cekRMAktif==false) $tpl->assign('ADMIT','');			
			else {			
				# RM ini sudah tidak aktif
				$tpl_message = $this->get_messageDoubleRM($base,$upid, $rc);
				$tpl->assign('ADMIT', $tpl_message, 'template');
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
				$reg="";//RIOOOOOO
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
			//	$tpl->assign('TOADMIT','');      
    	}
		
		//menu admit
		$cekRMAktif = $this->_cekRMAktif($base, $upid);		
		if($cekRMAktif) {			
			$tpl->assign('TOADMIT', '');
		} else {			
			//cek 'dead'
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$upid AND reg_status='dead'");
			if (!$dead)
			{
					$blocked = $this->check_is_blocked($base, $upid);
						$tpl_admit_menu = $this->_get_admit_menu($base,$upid,$blocked,$is_janji,$regpid);
						$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			} else {
					$tpl_admit_menu = $this->get_dead_block($base,$upid,$regpid);
					$tpl->assign('TOADMIT', $tpl_admit_menu, 'template');
			}	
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
	      	'JLN_RUMAH'      => $base->getLang('Alamat'),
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
	      	'goldar'      => $base->getLang('Golongan Darah'),
	      	'alergi'      => $base->getLang('Alergi'),
	      	'KETERANGAN RUMAH'      => $base->getLang('ket. Rumah'),
		    'Cetak_Kartu_ID_Perusahaan'=>$base->getLang('Cetak Label'),
            'Cetak_Label_RM'=>$base->getLang('Label RM'),
		    'Pendaftaran_Pasien_Bebas'=>$base->getLang('Pendaftaran Pasien Luar'),
		    'Silahkan_Memilih_Layanan'=>$base->getLang('Silahkan Memilih Pasien'),
			'CETAK2' 				=> $member,
			'MEMBER_ID'	=>	$base->getLang('No. ID Member'),
            //add icep
            'NICK'      	=>	$base->getLang('Nama Panggilan'),
            'FAMILY_NAME'	=>	$base->getLang('Nama Keluarga'),
            'SUKU'	        =>	$base->getLang('Suku'),
            'Cari'          => $base->getLang('Cari'),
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
      	'VJLN_RUMAH'    => "{$rs->fields['addr_str1']} &nbsp;",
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
      	'VGOLDAR'       => "{$rs->fields['blood_group']} &nbsp;",
      	'VALERGI'       => "{$rs->fields['alergy']} &nbsp;",
      	'VVISIT'       => $nilai_2,
      	'SID'           => MYSID,
	    'VPID'          => $rs->fields['pid'],
	    'VREGPID'		=> $rs->fields['regpid'],
		'DISP'		=> $dis,
		'VMEMBER_ID'	=>	($member_id>0)?'BMC'.$this->resize_string_width($member_id,5,"0"):'-',
        //add icep
        'VNICK'          => $rs->fields['name_nick'],
        'VFAMILY_NAME'   => $rs->fields['name_family'],
        'VSUKU'          => $rs->fields['ethnic_orig'],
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

  function sub_person_edit($base)/*{{{*/
  {
	//die('test');
	#$base->db->debug = true;
	$pid = $this->P['pid'];
		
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
    	
    	//statics
    	$this->_fill_tpl_static_vars($base,$d,$tpl);
    	//dynamic
		$edu = array('Tidak sekolah'=>$base->getLang('Tidak sekolah'),'Belum / Tidak tamat SD'=>$base->getLang('Belum / Tidak tamat SD'),'Tamat SD'=>$base->getLang('Tamat SD'),'Tamat SMTP'=>$base->getLang('Tamat SMTP'),'Tamat SLTA'=>$base->getLang('Tamat SLTA'),'Tamat PT'=>$base->getLang('Tamat PT'));
		
		$last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
		$last_edu .= "<option></option>\r\n";

		foreach($edu as $id => $name)
		{
			$sel = ($name == $rs->fields['last_education'])?  "SELECTED" :"";
			$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
		}
			$last_edu .="</select>\r\n";

		$st_name = array ('Belum Kawin '=>$base->getLang('Belum Kawin'),'Kawin      '=>$base->getLang('Kawin'),'Janda           '=>$base->getLang('Janda'),'Duda           '=>$base->getLang('Duda'));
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
                                true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!=''){
          		$res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              		FROM insurance_firm a,firm_type b
              		WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              		AND a.parent_firm='".$this->get_var('ifirm_id')."'
					ORDER BY LOWER(a.ifirm_name)
					");
          		$cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              		true, false, 0, 'class="textbox"');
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
		    	select '".$base->getLang('wiraswasta/Pengusaha')."' as job, 'K04' as kd_kerjaan				
		    	ORDER BY job";
    		$rp = $base->dbQuery($sqp);
    		$rp = $base->dbQuery($sqp);
    		$vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan', $rs->fields['kd_kerjaan']),true,false,0,'class="textbox"');	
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
			'VBIRTH_PLACE' => $this->get_var('birth_place', $rs->fields['birth_place']),
			'VDATE_BIRTH' => $rs->fields['date_birth'],					
			'BYEAR'     => $this->get_var('byear', $rs->fields['byear']),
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
			'VETHNIC_ORIG' => $rs->fields['ethnic_orig'],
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
			'VETHNIC' => $rs->fields['ethnic'],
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
  function sub_patient_list_kunjungan_2($base)/*{{{*/
  {
    //$base->db->debug = true;
  	$d = new dateparse;
    $tpl = $base->_get_tpl('patient_list_kunjungan_2.html');
    $pid = @intval($this->get_var('pid'));

    $tpl->defineDynamicBlock('row');

    $sql = "SELECT
              a.regpid,a.pid,a.discharge_date,a.reg_date,is_discharged,
              (SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) AS dept,
              (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
			  , a.create_id as pid_user, a.referrer_notes as diag_awal, a.v_counter 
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
      $tpl->assignDynamic('row', array(
        'VNOREG' => $s1.$this->get_admit_id($rs->fields['regpid']).$s2,
        'VTGL'   => $s1.$d->dbtstamp2stringlong($rs->fields['reg_date']).$s2,
				'VTGLKELUAR'   => $s1.$d->dbtstamp2stringlong($rs->fields['discharge_date']).$s2,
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
		'Tgl.Keluar'		=>	$base->getLang('Tgl. Keluar'),
		'Tipe_Kunjungan'	=>	$base->getLang('Tipe Kunjungan'),
		'Unit_Layanan'		=>	$base->getLang('Unit Layanan'),
		'Dokter'		=>	$base->getLang('Dokter'),
		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
		'Diagnosa Akhir'=>	$base->getLang('Diagnosa Akhir'),
		'User'			=>	$base->getLang('User'),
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
		$sql = "SELECT a.regpid,a.pid,(date(a.reg_date))as tgl_periksa,a.is_perjanjian,b.did,b.dept_code,b.name_short,is_inpatient,reg_type,v_counter,a_counter FROM regpatient a,department b WHERE a.regpid=$regpid AND b.did=a.current_dept_nr";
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
					$psn = " ".$base->getLang('Sedang Menjalani Perawatan di Ruang Inap')."";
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
						'BATAL_REG'	=>	'',
						'Perkembangan Ra-In'	=> $base->getLang('Perkembangan Ra-In'),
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
			'TITLE_P' 			=> $base->getLang('KETERANGAN TENTANG PASIEN'),
			'TITLE' 			=> $base->getLang('Title'),
			'NAME_PATIENT'		=> $base->getLang('nama sendiri'),
			'NAME_F'      		=> $base->getLang('nama keluarga'),
			'NAME_FAMILY' 		=> $base->getLang('Nama Keluarga'),
			'NAME_REAL' 		=> $base->getLang('Nama Asli'),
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
			'NAT_IDNR' 			=> $base->getLang('Nomor KTP / Passport'),
			'Isi_tgl/bln/thn_dengan_angka'=>$base->getLang('Isi tgl/bln/thn dengan angka'),
			'RELIGION' 			=> $base->getLang('Agama'),
			'GUARANTOR' 		=> $base->getLang('Penanggung Biaya'),
			'ALERGY' 			=> $base->getLang('Alergi'),
			'CONTACT_PERSON' 	=> $base->getLang('Keluarga Terdekat yang dapat di hubungi'),
			'CONTACT_RELATION' 	=> $base->getLang('Hubungan Keluarga'),
			'KETERANGAN KELUARGA' 	=> $base->getLang('KETERANGAN KELUARGA'),
			'KETERANGAN KESEHATAN' 	=> $base->getLang('KETERANGAN KESEHATAN'),
			'CONTACT_ADDR_DESC' 	=> $base->getLang('Informasi domisili'),
			'CONTACT_ADDR' 			=> $base->getLang('Alamat'),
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
			'CANCEL' => $base->getLang('Batal')
		));
  	}/*}}}*/

  //mengisi record dari hasil POST add / edit person
  function _fill_record_from_db()/*{{{*/
  {
		$record = array();
		$record['kd_kerjaan'] = $this->P['kd_kerjaan'];
		if($record['kd_kerjaan'] == 'K01') $record['job'] = 'Pelajar/Mahasiswa';
		elseif($record['kd_kerjaan'] == 'K02') $record['job'] = 'Akademik/Pengajar';
		elseif($record['kd_kerjaan'] == 'K11') $record['job'] = 'Ibu Rumah Tangga';
		elseif($record['kd_kerjaan'] == 'K03') $record['job'] = 'Karyawan Swasta';
		elseif($record['kd_kerjaan'] == 'K09') $record['job'] = 'Tidak Bekerja';
		elseif($record['kd_kerjaan'] == 'K10') $record['job'] = 'Lain-Lain';
		elseif($record['kd_kerjaan'] == 'K05') $record['job'] = 'Pemerintahan/Militer';
		elseif($record['kd_kerjaan'] == 'K08') $record['job'] = 'Karyawan BUMN';
		elseif($record['kd_kerjaan'] == 'K07') $record['job'] = 'Profesional(dokter, pengacara, dll)';
		elseif($record['kd_kerjaan'] == 'K06') $record['job'] = 'Pensiunan';
		elseif($record['kd_kerjaan'] == 'K04') $record['job'] = 'Wiraswasta/Pengusaha';
				
		$record["title"] = $this->P['title2'];
		$record["name_family"] = $this->P['name_family'];
		$record["name_marga"] = $this->P['name_marga'];
		$record["name_real"] = strtoupper($this->P['name_real']);
		$record["workplace"] = $this->P['workplace'];
		$record["birth_place"] = $this->P['birth_place'];
   		$date_birth = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";//$this->P['tgl1'];//
		$record["date_birth"] = $date_birth;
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
		
		$record["mobile_nr"] = $this->P['mobile_nr'];
		$record["mobile_nr1"] = $this->P['mobile_nr1'];
		$record["office_ph_code"] = $this->P['oph_code'];
		$record["office_ph_nr"] = $this->P['oph_nr'];
		$record["office_addr"] = $this->P['off_addr'];
		$record["fax_code"] = $this->P['fax_code'];
		$record["fax_nr"] = $this->P['fax_nr'];
		$record["email"] = $this->P['email'];
		$record["civil_status"] = $this->P['civil_status'];					
		$record["last_education"] = $this->P['last_edu'];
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
			elseif ($rs->fields['dept_code']=='ugd') //igd
			{
				$tpl_jln->assign(array(
					'odc'=>'',
					'gizi'=>'',
					'URL_HTTP' => str_replace('https:','http:',$base->kcfg['url'] ),
					'rehab' =>'',
					'rad' => '',
					'lab' => '',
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
					'igd' 	=> '',							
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
        'BATALREG' 				=> $base->getLang('Batal Registrasi Pasien'),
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
	function _get_admit_menu($base,$pid,$blocked = false, $is_perj = false, $regpid=0)/*{{{*/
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

        $this->_fill_static_bill($base,$tpl,&$regpid);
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
		
		$this->_fill_static_detailbayi($base,&$tpl);
		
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
						WHERE UPPER(name_real)=UPPER('".$name_real."') 
									AND (UPPER(birth_place)=UPPER('".$birth_place."') OR birth_place IS NULL)
									AND DATE(date_birth)='".$birth_date."' AND pid > 0 
									";
		$rs  = $base->dbQuery($sql);
		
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
		
		$sql = "select * from perujuk_luar where is_del<>'t' and tipe_perujuk={$id_luar} order by lower(nama)";
		$rs = $base->dbQuery($sql);
		
		$dtJSON = "";
		if(!$rs->EOF) 
		{
			$combo = '<select name="id_perujuk_luar" id="id_perujuk_luar" onchange="get_perujuk(this.value);">';
			$combo .= '<option value=""></option>'; 				
			while(!$rs->EOF)
			{
				if($id_perujuk_luar==$rs->fields['plid']) $combo .= '<option value="'.$rs->fields['plid'].'" selected>'.$rs->fields['nama'].'</option>';
				else $combo .= '<option value="'.$rs->fields['plid'].'">'.$rs->fields['nama'].'</option>'; 				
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
		
		$sql = "select * from perujuk_luar where is_del<>'t' and plid={$id_perujuk_luar}";
		$rs = $base->dbQuery($sql);
		
		$dtJSON[] = array(
						'plid'=>$rs->fields['plid'],
						'nama_luar'=>$rs->fields['nama'],
						'telp_luar'=>$rs->fields['telp'],
						'alm_luar'=>$rs->fields['alamat'],
					);
		die(json_encode($dtJSON));
	}
    
    
}

?>
