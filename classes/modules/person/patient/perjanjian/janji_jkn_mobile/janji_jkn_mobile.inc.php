<?php
/**
 * @author cyo
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class janji_jkn_mobile extends patient
{
        function janji_jkn_mobile(&$base,$submenu="")/*{{{*/
        {
                if (!defined("BASE_LOADED")) die("janji_jkn_mobile: base class not loaded");
                $this->Modules();
                if (method_exists($this,"sub_$submenu"))
                {
                        $func = "sub_$submenu";
                        $this->$func($base);
                }
                else htmldie("janji_jkn_mobile: no submenu '$submenu' function");
                return $this;
        }/*}}}*/

        function sub_controller($base) /*{{{*/
        {
                $submenu = $this->Q['cmd'];
                if (method_exists($this,"sub_$submenu"))
                {
                        $func = "sub_$submenu";
                        $this->$func($base);
                }else{
                        $this->sub_data_janji_jkn_mobile($base);
                }
                return $this;
        } /*}}}*/

 function sub_data_janji_jkn_mobile($base)
        {
               //$base->db->debug=true;
                $is_excel = $this->get_var('is_excel');
                if ($is_excel == 1)
                {
                        header('content-type: application/vnd.ms-excel');
                        header('Content-Disposition: attachment; filename=search_janji_jkn_mobile.xls');
                        $tpl = $base->_get_tpl('data_janji_jkn_mobile_xls.html');
                        $filename       = $base->kcfg['basedir']."/images/style.css";
                        $fd             = fopen ($filename, "r");
                        $css            = fread ($fd, filesize ($filename));
                        fclose ($fd);
                        $tpl->assign('STYLE.CSS'        , $css);
                }else if ($is_excel == 2)
                {
                        $tpl = $base->_get_tpl('data_janji_jkn_mobile_print.html');
                }
                else
                {
                        $tpl = $base->_get_tpl('data_janji_jkn.html');
                }
                $tpl->defineDynamicBlock(array('row'));
                $d = new dateparse;

                $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
                $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
                $norm = $this->get_var('norm');
                $nama = $this->get_var('nama');
                $noka = $this->get_var('noka');
                $alamat = $this->get_var('alamat');
                $nobooking =$this->get_var('nobooking');
                $orrid = $this->get_var('orrid');
                $from_ok = $this->get_var('cp');
                                                   
   $mod = $this->get_var('mod');
                $nama = $this->get_var('nama');

                $rs_room =$base->dbquery("SELECT room_name,orrid FROM or_room");
                $sqlstar= "SELECT 'All',0 as stdid UNION ALL
                           SELECT 'Sudah registrasi',1 as stdid UNION ALL
                                   SELECT 'Belum registrasi',2 as stdid 
                          ";
            $rs_stat=$base->dbquery($sqlstar);
                $sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
                $rs_dok  = $base->dbquery($sql_dok);
                $cbdokter = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
                $cbroom = $rs_room->getMenu2('orrid',$orrid,true,false,0,'class="textbox"');

                //excel
                if(!empty($this->P))
                {
                        $arr = $this->P;
                        $link_excel = "print2.php?mod=janji_jkn_mobile_nh&cmd=data_janji_jkn_mobile";
                }
                else
                {
                        $arr = $this->Q;
                        $link_excel = "print2.php?mod=janji_jkn_mobile_nh&cmd=data_janji_jkn_mobile";
                }

                $add_linkx = "";
                foreach($arr as $k => $v)
                {
                        if(($k=='mod')||($k=='cmd')){ }else{ $add_linkx .= "&".$k."=".$v; }
                }

                $link_print = "print.php?is_excel=2&mod=janji_jkn_mobile_nh&cmd=data_janji_jkn_mobile".$add_linkx;
                $link_excel .= $add_linkx.'&is_excel=1';
   $disp_add = ($from_ok =='yes') ? '' : "display:none;";

                $tpl->assign(array(
                        'tgl1'          => $tgl1,
                        'tgl2'          => $tgl2,
                        'ALAMAT'        => $alamat,
                        'NORM'          => $norm,
                        'NAMA'          => $nama,
                        'NOKA'          => $noka,
                        'SID'           => MYSID,
                        'urlprint'  => $link_print,
                        'urlexcel'      => $link_excel,
                        'NOBOOKING'             =>$no_booking,
                        'DISP_ADD'              =>$disp_add,
                        'mod'           =>$mod,
                        'from_ok'               =>$from_ok,
                ));
                $pid = trim(str_replace("-","",$norm));

                $addsql = "";
                if($nama!='') $addsql .= " AND LOWER(b.name_real) LIKE '%".strtolower($nama)."%' ";
                if($alamat!='') $addsql .= " AND LOWER(b.addr_str1) LIKE '%".strtolower($alamat)."%' ";
                if($noka!='') $addsql .= " AND LOWER(b.nopeg) LIKE '%".strtolower($noka)."%' ";
                if($nobooking!='') $addsql .= " AND LOWER(a.kode_booking_jkn) LIKE '%".strtolower($nobooking)."%' ";

                $sql = "SELECT b.pid, b.name_real, a.no_kartu, a.kode_booking_jkn, a.kode || ' ' || a.count as no_antrian, a.did, date(a.create_time) as create_time
                                , (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = b.pid and date(x.reg_date) < date(a.create_time)) as keterangan_pasien_lama_baru
                                , b.mobile_nr
                                , c.regpid
                                , d.name_formal as poli
				, a.is_checkin -- mobile_jknv2
				, a.dsid, e.pid as doctor_id
                                FROM ant_klik_kiostombol a 
                                LEFT JOIN person b ON (a.no_kartu=b.nopeg )
                                LEFT JOIN regpatient c ON (b.pid = c.pid AND DATE(a.create_time) = date(c.reg_date))
				left join department d on (a.did = d.did)
				left join doctor_schedule e ON (e.dsid = a.dsid)
                                WHERE date(a.create_time) BETWEEN date('$tgl1') AND date('$tgl2') 
				--AND a.is_cancel = 'f' -- mobile_jknv2
                                ORDER BY b.pid";

                $rss            = $base->db->Execute($sql);

                $count_row      = $base->dbGetOne("SELECT count(*) FROM ($sql) A");//$rss->RecordCount();
                $p = new TeraNavbar($base);
                if ($is_excel != '') {
                $rs = $base->dbquery($sql);
                } else {
                        $maxnum = $base->kcfg['maxnum'];
                        $rs = $p->Execute($sql,$maxnum,$maxnum);
                }

                if ($rs->EOF) {
                        $tpl->assign(array(
            'row'               => '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
                } else {
                        $link = "&mod=perjanjian_jkn&cmd=data_janji_jkn_mobile";
                        if(!empty($this->P))    $arr=$this->P;
                        else if(!empty($this->Q))       $arr=$this->Q;
                        foreach($arr as $k => $v)
                        {
                                if(($k!='mod')||($k!='cmd')) $link .= "&".$k."=".$v;
                        }
                        global $QUERY_STRING;
                        $QUERY_STRING = $link;
                        $l = "";
                        $links = $p->getlinks("all", "on");
                        for ($y = 0; $y < count($links); $y++)
      {
                                $l .= $links[$y] . "&nbsp;&nbsp;";
                        }
                        if ($is_excel == 1)
                        {
                                $tpl->assign('PREVNEXT',"");
                        }
                        else
                        {
                                $tpl->assign('PREVNEXT',$l);
                        }

                        $skarang = date('Y-m-d');
                        $no = 1+$arr['row']*$maxnum;

                        while (!$rs->EOF)
                        {
                                $tipe = $rs->fields['did'] == 5 ? 0 : 1;
                $alert_admit =(date('Y-m-d') <= substr($rs->fields['tgl_janji'],0,10))? "".$base->getLang('Pasien Tidak dijadwalkan registrasi untuk hari ini').",\\n".$base->getLang('Apakah Pasien akan diregistrasi untuk hari ini')." ?" :"".$base->getLang('Pasien akan diregistrasi')." ? ";
                                //$end_hour= ($rs->fields['dsid'] !='')?$base->dbgetOne("select end_hour from doctor_schedule where dsid='".$rs->fields['dsid']."'").":00:00":"23:59:59";
                                $bg = (date('Y-m-d') >= $rs->fields['tgl_janji'])? "background-color:rgb(255,215,215);" :"" ;
                                //$bg = (date('Y-m-d') == $d->dbtstamp2string($rs->fields['tgl_janji']))?"#000000" :$bg ;
                                if($rs->fields['pid'])
                                {
                                        $tgl_janji = explode(" ",$rs->fields['create_time']);
                                        $tgl_create = explode(" ",$rs->fields['create_time']);
                                        $date_janji = explode("-",$tgl_janji[0]);
                                        $wkt_janji = explode(":",$tgl_janji[1]);

                                        if($rs->fields['regpid']=='')
					{
						/*
 $mod="patient_select_admit&tipe=".$tipe."&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&did2=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
 ."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."&from=jkn";
						 */
						$mod="patient_admit&tipe=".$tipe."&pid=".$rs->fields['pid']."&dsid=".$rs->fields['dsid']."&did=".$rs->fields['did']."&doctor_id=".$rs->fields['doctor_id']
                                                        ."&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rs->fields['peid']."&from=jkn";
// echo $mod;
                                        }
                                        else
                                        {
                                                $mod="patient_select&pid=".$rs->fields['pid']."&cmd=view_detail&".MYSID;
                                        }
                                }
                                else
                                {
                                        $tgl = $rs->fields['date_birth'];
                                        $hariday  = $this->date_part_day($tgl);
                                        $bln = $this->date_part_month($tgl);
                                        $thn = $this->date_part_year($tgl);

                                        $mod="person_add&name_real=".rawurlencode(ucwords($rs->fields['name_real']))."&birth_place=".rawurlencode($rs->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($rs->fields['alamat'])."";
                                        $mod.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['telp_kantor']."&mobile_nr=".$rs->fields['telp']."&peid=".$rs->fields['peid']."&dsid=".$rs->fields['dsid']."";
                                        if($rs->fields['tipe_janji']==2)
                                        {
                                                $mod.="&odc=yes";
                                        }
                                }

                                $nottoday = (date('Y-m-d') == $rs->fields['hari'])?" ":" onClick=\"return bukan();\"";
                                $mod .="&hcid=".$rs->fields['hcid']."&hrid=".$rs->fields['hrid']."&hbid=".$rs->fields['hbid']."";    
                                $create_time = explode(" ",$rs->fields['create_time']);
                                $keterangan_hadir = '';
                                if(date('Y-m-d') > $rs->fields['create_time'])
  {
                                        $nama = ucwords($rs->fields['name_real']).'
                                        ';
                                        $keterangan_hadir = 'Tidak Hadir';
                                }
                                /*elseif(date('Y-m-d') < substr($rs->fields['create_time'],0,10))
                                {
                                        $nama = '<a href="#" onClick="alert(\''.$base->getLang('Tidak boleh registrasi sebelum hari ini').'\'); return false;">'.ucwords($rs->fields['name_real']).'
                                                                         </a>';
                                        $keterangan_hadir = 'Belum Diregistrasikan';
                                }*/
                                else
                                {
                                        $nama = '<a href="?mod='.$mod.'&kode_booking_jkn='.$rs->fields['kode_booking_jkn'].'&'.MYSID.'">'.ucwords($rs->fields['name_real']).'
                                                                         </a>';
                                        $keterangan_hadir = 'Belum Diregistrasikan';
                                }

				$on_cancel = "onclick='	if(confirm(\"".$base->getLang('Yain akan dihapus')." ? \"))
									window.location.replace(\"?mod=webservice_jkn_v2&cmd=cancel_antrian&kodebooking=".$rs->fields['kode_booking_jkn']."&".MYSID."\");
									return false;'";


                                $tpl->AssignDynamic('row', array(
                                        'VNO'                   => $no,
                                        'VRM'                   => $this->get_medical_record_id($rs->fields['pid']),
                                        'VNAMA'                 =>  $rs->fields['is_checkin'] != 't' ? ucwords($rs->fields['name_real']) : $nama,
                                        'VNO_PESERTA'           => $rs->fields['no_kartu'],
                                        'VKODEBOOK'             => $rs->fields['kode_booking_jkn'],
                                        'VNOANTRIAN'            => $rs->fields['no_antrian'],
                                        'VNO_TELEPON'            => $rs->fields['mobile_nr'],
                                        'VKETERANGAN_PASIEN_LAMA_BARI'            => (intval($rs->fields['keterangan_pasien_lama_baru']) > 0)?'Pasien Lama':'Pasien Baru',
                                        'VSTATUS_KEHADIRAN'     => ($rs->fields['regpid']!='')?'Hadir':$keterangan_hadir,            
                                        'VPOLI'                 => $rs->fields['poli'],
					'vis_checkin'		=> $rs->fields['is_checkin'] == 't' ? '' : 'pink', #mobile_jknv2 
					'ON_CANCEL'		=> $on_cancel,
                                ));
                                $tpl->parseConcatDynamic('row');
     $no++;
                                $rs->moveNext();
                        }

                }
                $this->tpl = $tpl;
        }
}
?>

