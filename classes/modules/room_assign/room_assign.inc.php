<?php
/**
 * @author by Adit (a_d_i_t@yahoo.com)
 * @author Firman Wandayandi <firman@php.net>
 * Updated: Firman Wandayandi <firman@php.net>, 2004/12/08 14:06:08
 *   TODO : assign room for pasien inap
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('modules.person');
class Room_assign extends Modules
{
	var $tpl = "";
	var $modname = "Pemesanan Kamar";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function room_assign(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Room_assign: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Room_assign: no submenu '$submenu' function");
    return $this;
	}/*}}}*/
  
	/*----------------------Setup Pemesanan kelas----------------------*/
	function sub_room_assign($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_form_assign_room.html');
		$pid = @intval($this->get_var('pid'));
		$hwid = @intval($this->get_var('hwid'));

		if($hwid !='')
		{
			$tpl->assign(array(
								'ACT'=>'edit',
								'HWID'=>$hwid
									));
		}else{
			$tpl->assign(array(
								'ACT'=>'',
								'HWID'=>''
									));
		}

		$this->_fill_static_assign_room($base,$tpl);
		$this->_fill_dynamic_assign_room($base,$tpl,$pid);
		
		 //admit menu
    $tpl->Assign('ADMIT', person::_get_admit_menu($base,$pid), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', person::_get_med_menu($base,null), 'template');
		//assign static
		$tpl->assign(array(
					'TITLE'		=>	$base->getLang('Setup Jenis Pemeriksaan'),
					'ADD'			=>	$base->getLang('Tambah'),
					'NO'			=>	$base->getLang('No'),
					'JENIS'		=>	$base->getLang('Jenis'),
					'JML_FILM'=>	$base->getLang('Jml. Film'),
					'TARIF_STD'=>	$base->getLang('Tarif Std.'),
					'FUNGSI'		=>	$base->getLang('Fungsi'),
					'EDIT'			=>	$base->getLang('Edit Jenis Pemeriksaan'),
					'DELETE'		=>	$base->getLang('Delete Jenis Pemeriksaan'),
					'TRF_KHS'		=>	$base->getLang('Lihat Tarif Khusus'),
					'SID'				=>	MYSID
					));		
		//sql select
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_patient_assign_room_do_admit($base)/*{{{*/
	{
		$pid = @intval($this->get_var('pid'));
		$act = $this->get_var('act');
		$peid=@intval($this->get_var('peid'));
		
		if($act == 'del' && $peid!='')
		{	
			$base->dbquery("delete from perjanjian where peid='$peid'");
			die("<script language=javascript>window.location.replace('?mod=patient_assign_room_list&".MYSID."');</script>");
		}

		$int_date = $this->get_var('exp_date');
		$date_exp = date('Y-m-d',mktime(0,0,0,date('m'),date('d')+$int_date,date('Y'))) ;

		$record = array();
		$record['pid']=$pid;
		$record['hcid']=$this->get_var('hcid');
		$record['input_date']='now()';
		$record['exp_date']=	$date_exp;
		$record['contact']=$this->get_var('catatan');
		$record['cperson']=$this->get_var('contact_name');
		$record['cphone']=$this->get_var('contact_phone');

		if($pid !='' && $this->get_var('hcid') !='' && $this->get_var('exp_date') !='' && $act=='')
		{
			$sql= "select * from hotel_waiting where hwid = -1";
			$rs = $base->dbquery($sql);
			$sql_add = $base->db->getInsertSql($rs,$record);
			$rs = $base->dbquery($sql_add);
		}

		if ($act=='edit' && $hwid !='')
		{
			$sql= "select * from hotel_waiting where hwid ='$hwid'";
			$rs = $base->dbquery($sql);
			$sql_edit = $base->db->getUpdatesql($rs,$record);
			$rs = $base->dbquery($sql_edit);
		}

		if(!$rs){
			$this->page_msg="Ada Kesalahan Mengisi form";
			return $this->sub_room_assign($base);
		}else{
			die("<script language=javascript>window.location.replace('?mod=patient_assign_room_list&".SID."');</script>");
		}
	
	}/*}}}*/
function sub_cari_janji_inap($base)/*{{{*/
  {
    
    $tpl = $base->_get_tpl('search_janji.html');

    $tpl->assign(array(
          'AHREF'   => '?' . MYSID,
			'SID'	=>MYSID,
          'NAMA'    => 'Nama',
          'ALAMAT'  => 'Alamat',
          'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
          'HIDDEN'  => "<input type=hidden name=mod value='patient_assign_room_list'>",
          'TITLE'   => $base->getLang('Cari Pasien Perjanjian')));

    $this->tpl = $tpl;
  }/*}}}*/

	function sub_room_assign_list($base)/*{{{*/
	{
		$d = new dateparse;
		$tpl = $base->_get_tpl('patient_room_assign_list.html');
		$tpl->defineDynamicBlock('row');
		
		$pid=@intval($this->get_var('pid'));	
		$key1=strtolower($this->get_var('key1'));	
		$key2=strtolower($this->get_var('key2'));
		$sqlwhere = '';
		
        if ($pid != '') {
            $sqlwhere .= "(pid = $pid)";
        }else{
            if ($key1 != '' && $key2 != ''){
                $sqlwhere .= "(LOWER(nama) LIKE '%%{$key1}%%') AND " .
                             "(LOWER(alamat) LIKE '%%{$key2}%%')";
            } elseif ($key1 != '') {
                $sqlwhere .= "(LOWER(nama) LIKE '%%{$key1}%%')";
            } elseif ($key2 != ''){
                $sqlwhere .= "(LOWER(alamat) LIKE '%%{$key2}%%')";
            }
        }

        if (trim($sqlwhere) != '') {
            $sqlwhere = " WHERE $sqlwhere";
        }

        $sql = 'SELECT * FROM list_pasien_rawat_dini' . $sqlwhere . ' ORDER BY create_time DESC, assign_time DESC';

		#$sql="SELECT a.* FROM perjanjian a WHERE a.hcid is not NULL AND a.did='5' $sqltam ORDER BY a.tgl_janji,a.hcid";
		#$sql=("select a.*,b.* from hotel_waiting a,person b where a.pid=b.pid order by hwid");
		$rs = $base->dbquery($sql);
		$tpl->assign('TITLE',$base->getlang('LIST PEMESANAN PASIEN RAWAT INAP'));	
		$kosong = "<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"8\"><font color =\"maroon\"><em>Tidak ada Pemesanan Kamar Rawat Inap</em></font></td></tr>";
		if($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}else{
			$tpl->assign('KOSONG','');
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
		
		while(!$rs->EOF)
		{
			#$strkls=$base->dbquery("select class_name from hotel_class where hcid=".$rs->fields['hcid']."");
			#$spasi=($rs->fields['cphone'] !='')?'<br>Telp :&nbsp;':'';
			#$contact = ($rs->fields['contact']!='')?'<br>'.$rs->fields['contact']:'';
			$pid = $rs->fields['pid'];//
			$peid = @intval($rs->fields['peid']);
            $phone = preg_split("/\s+/", $rs->fields['telp']);
            if (count($phone) > 1) {
                $phone_code = $phone[0];
                $phone_no = $phone[1];
            } else {
                $phone_no = $phone[0];
            }

            $functions = '';
            if ($rs->fields['patient_janji'] == 't') {
				$dtb = explode(" ",$rs->fields['date_birth']);
				$dt_birth = explode("-",$dtb[0]);
                if ($pid === null){
                    $mod = sprintf("?mod=person_add&name_real=%s&addr_str=%s&sex=%s&".
                                   "ph_nr=%s&ph_code=%s&ph_nr=%s&peid=%d&byear=%s&bmonth=%s&bdate=%s",
                                   urlencode(ucwords($rs->fields['nama'])),
                                   urlencode($rs->fields['alamat']),
                                   $rs->fields['sex'],
                                   $rs->fields['telp_kantor'],
                                   $phone_code, $phone_no,
                                   $rs->fields['peid'],$dt_birth[0],$dt_birth[1],$dt_birth[2]);

                    $cancel = 'if(confirm(\'Pemesanan tempat akan dihapus ? \'))'.
                              'window.location.replace(\''.
                                '?mod=patient_assign_room_do_admit&act=del&'.
                                "pid=$pid&peid=$peid&".MYSID.'\');' .
                                'return false;';

                    $functions = '<img src="images/icon/cancel_admission.gif" '.
                                    'alt="Cancel" width="16" height="16" border="0" '.
                                    'style="cursor:hand" onClick="' . $cancel .'">';
                } else {
                    $mod = sprintf('?mod=patient_admit&tipe=0&pid=%d&peid=%d',
                                   $rs->fields['pid'], $rs->fields['peid']);
                }
            } else {
                $mod = sprintf('?mod=patient_view_admit&pid=%d&regpid=%s',
                               $rs->fields['pid'], $rs->fields['regpid']);
            }

            $bg = $rs->fields['patient_janji'] == 't' ? "#FFFFFF" :"#F4BBB5" ;

            $tpl->assigndynamic('row',array(
                'BG'            => $bg,
                #'ONCLICK_ADMIT'=> "onclick='if(confirm(\"Pasien akan Diregistrasi ? \"))window.location.replace(\"?mod=patient_admit&tipe=0&pid=$pid&".MYSID."\");return false;'",
                'FUNCTIONS'     => $functions,
                'PID'           => $pid,
                'HREF'          => $mod,
                #'HWID'        => $hwid,
                'SID'           => MYSID,
                'VNORM'         => $this->get_medical_record_id($pid),
                'VNAMA'         => ucwords($rs->fields['nama']),
                'VALAMAT'       => $rs->fields['alamat'],
                'VCLASS'        => $rs->fields['class'],
                'VSEXX'         => $this->get_sex($rs->fields['sex']),
                'VSEX'          => $this->get_sex_image($rs->fields['sex']),
                'VDATE_IN'      => $d->isodate2string(substr($rs->fields['create_time'],0,10)),
                'VDATE_WAIT'    => $d->isodate2string(substr($rs->fields['assign_time'],0,10)),
                'VCONTACT'      => $rs->fields['cperson'].$spasi.$rs->fields['cphone'].$contact
            ));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

	
	/*----- private function --------*/
function _fill_static_assign_room($base,&$tpl)/*{{{*/
  {
    $sql = "SELECT * FROM department WHERE dept_code='lab'";
    $rs = $base->dbquery($sql);

				$tpl->assign(array(
					'PID'  => $this->get_var('pid'),
					'REGISTRASI'  => $base->getLang('REGISTRASI KAMAR RAWAT INAP'),
					'NORM'						=>   $base->getLang('No. Rekam medis'),
					'NAMA_PASIEN'				=>   $base->getLang('Nama Pasien'),
					'NAMA_KELUARGA'   =>   $base->getLang('Nama Keluarga '),
					'BIRTH'						=>   $base->getLang('Tgl. Lahir'),
					'JK'									=>   $base->getLang('Jenis Kelamin'),
					'ALAMAT_RUMAH'			=>   $base->getLang('Alamat Rumah'),
					'KELAS'						=> $base->getLang('Kelas'),
					'ALERT'						=>($this->page_msg !='')? "onload=\"return alert_msg('".$this->page_msg."');\"":"",
					'KLINIK_/_DEPARTMENT' => $base->getLang('Klinik / Unit Tujuan'),
					'KAMAR_/_RUANG'					=> $base->getLang('Kamar / Ruang'),
					'NO._TEMPAT_TIDUR'			=> $base->getLang('No. Tempat Tidur'),
					'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('[Pesan kamar]'),
					'CONTACT_NAME'						=> $base->getLang('Nama Kontak yang Dihubungi'),
					'CONTACT_PHONE'					=> $base->getLang('No. Telepon kontak'),
					'SELECT_KELAS'							 => '',
					'EXP_DATE'=>$base->getlang('Waktu Validasi Pemesanan'),
					'HARI'=>$base->getlang('Hari'),
					'TGL_PESAN'=> $base->getLang('Tanggal Sekarang'),
					'ETC'   => $base->getLang('Informasi Lain'),
					'ERR_MSG'=>$this->page_msg,
					'SAVE'  => $base->getLang('Tambah'),
					'BATAL'   => $base->getLang('Batal'),
					'SID'   => SID,
				));
  }/*}}}*/

	function _fill_dynamic_assign_room($base,&$tpl,&$pid)/*{{{*/
  {
		$d = new dateparse;
    $rs = $base->dbquery("SELECT a.*,b.*,(date(b.exp_date)-date(b.input_date))as selisih FROM person a LEFT JOIN hotel_waiting b ON a.pid=b.pid and b.pid='$pid' where a.pid='$pid' ");
		$rs_kelas=$base->dbquery("SELECT class_name,hcid from hotel_class order by hcid ");
		$hcid=@intval($rs->fields['hcid']);

				$tpl->assign(array(
					'VWAKTU'=>date('d-M-Y H:i:s'),
					'NOREKMED'     => $this->get_medical_record_id($pid),
					'VKELAS'=>$rs_kelas->getmenu2('hcid',$hcid,true,false,0,'class="textbox"'),
					'VNAMA_PASIEN'    => ucwords($rs->fields['name_real']) . ($rs->fields['name_marga'] ? " , {$rs->fields['name_marga']}" : ""),
					'VNAMA_KELUARGA'    => $rs->fields['name_family'],
					'VBIRTH'    => $d->isodate2string($rs->fields['date_birth']),
					'VJK'    => $this->get_sex($rs->fields['sex']),
					'CLNAME' =>$this->get_var('clname'),
					'VROOM_NR'=>$this->get_var('room_nr'),
					'VBED_NR'=>$this->get_var('bed_nr'),
					'VALAMAT_RUMAH'=> $rs->fields['addr_str'],
					'VCONTACT_NAME'=> $rs->fields['cperson'],
					'VEXP_DATE'=>($rs->fields['exp_date']!='')? $rs->fields['selisih']:'',
					'VCONTACT_PHONE'=> $rs->fields['cphone'],
					'VETC'=> $rs->fields['contact']
				));

  }/*}}}*/

	function sub_calender($base)
	{
	$kal = new calender_jl;
	$tpl->_get_tpl('calender.html');



	$this->tpl=$tpl;
	}
	
}
?>
