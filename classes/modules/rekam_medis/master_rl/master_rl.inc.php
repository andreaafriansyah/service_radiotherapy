<?php

/**
 * @author RIDWAN MAULANA
 * @copyright 2014
 */

loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class Master_rl extends Modules
{
    var $tpl = "";
	var $modname = "Master RL";
	var $page_msg = "";
    
    function master_rl(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Master RL: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("nurse: no submenu '$submenu' function");
    return $this;
	}/*}}}*/
    
    
    function sub_controller($base)/*{{{*/
    {
      $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
      {
      	$func = "sub_$submenu";
      	$this->$func($base);
      }
      else return $this->sub_mapping_rl_list($base);
    }/*}}}*/
    
    function sub_setting_rl_list($base)/*{{{*/
    {
        $page = $this->get_var('nama_rl');
        $tpl = &$base->_get_tpl('master_rl_frame.html');
        $tpl->defineDynamicBlock('row');
        $tpl->assign('V_LEFTMENU','?mod=master_rl_noheader&cmd=setting_rl_list_left&page='.$page.'&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
        
        if($page=='rl_1_1'){
            $tpl->assign('V_MAINFRAME','?mod=master_rl_noheader2&cmd=mapping_rl_1_1&SID='.MYSID.'');
        }
        $tpl->assign('V_MAINFRAME','?mod=master_rl_noheader2&cmd=mapping_rl_list&page='.$page.'&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
        $this->tpl = $tpl; 
    }/*}}}*/
    
    function sub_setting_rl_list_left($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('setting_rl_list_left.html');
        $tpl->defineDynamicBlock('lst');
        $menus[$base->getLang('Data Dasar Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_1_1&'. MYSID);
        $menus[$base->getLang('Kelas Pelayanan Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_kelas&'. MYSID);
        $menus[$base->getLang('Spesialis Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=18&'. MYSID);
        $menus[$base->getLang('Ketenagaan Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_2&'. MYSID);
        $menus[$base->getLang('Jenis Pelayanan Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=3&'. MYSID);
        $menus[$base->getLang('Jenis Kegiatan Gigi Mulut')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=7&'. MYSID);
        $menus[$base->getLang('Kebidanan Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=8&'. MYSID);
        $menus[$base->getLang('Pembedahan Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_operasi_param&lrl_id=1&rl_id=10&'. MYSID);
        $menus[$base->getLang('Radiologi Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_radiologi_param&lrl_id=1&rl_id=11&'. MYSID);
        $menus[$base->getLang('Laboratorium Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_laboratorium_param&lrl_id=1&rl_id=12&'. MYSID);
        $menus[$base->getLang('Rehabmedik Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=13&'. MYSID);
        $menus[$base->getLang('Pelayanan Khusus Rumah Sakit')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=14&'. MYSID);
        $menus[$base->getLang('Kesehatan Jiwa')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_3_11&cmd=mapping_rl_jenis_layanan_param&lrl_id=1&rl_id=15&'. MYSID);
        //$menus[$base->getLang('RL 3.12 Keluarga Berencana')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_3_12&'. MYSID);
        //$menus[$base->getLang('RL 5.2 Kunjungan Rawat Jalan')] = array('identity.png','?mod=master_rl_noheader2&cmd=mapping_rl_5_2&'. MYSID);
        
        $this->set_topmenu($menus,$tpl);
        $this->tpl = $tpl; 
    }    
    
    function sub_mapping_rl_jenis_layanan_param_act($base)/*{{{*/
    {
         //$base->db->debug=true;
         $lrl_id  = $this->get_var('lrl_id');
         $rl_id  = $this->get_var('rl_id');
         $rl_id2  = $this->get_var('rl_id2');
         $ptiid  = $this->get_var('ptiid');
         
         $base->db->beginTrans();
         $ok = true;
         
         foreach($ptiid as $id => $value)
         {
            if($rl_id[$id]=='3'){
                $sql="UPDATE poly_tdk_list
                SET jenis_layanan_rl='".$lrl_id[$id]."',
                rl_id='".$rl_id2."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]!='3' && $rl_id[$id]!='8' && $rl_id[$id]!='14' && $rl_id[$id]!='15' && $rl_id[$id]!='10' && $rl_id[$id]!='11' && $rl_id[$id]!='12'&& $rl_id[$id]!='13'){
                $sql="UPDATE poly_tdk_list
                SET jenis_kegiatan='".$lrl_id[$id]."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='13'){
                $sql="UPDATE poly_tdk_list
                SET mrmdid='".$lrl_id[$id]."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='8'){
                $sql="UPDATE poly_tdk_list
                SET jenis_kegiatan_kebidanan='".$lrl_id[$id]."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='14'){
                $sql="UPDATE poly_tdk_list
                SET jenis_kegiatan_pelayanan_khusus='".$lrl_id[$id]."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='15'){
                $sql="UPDATE poly_tdk_list
                SET jenis_kegiatan_kesehatan_jiwa='".$lrl_id[$id]."'
                WHERE ptiid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='18'){
                $sql="UPDATE department
                SET spesialist_id='".$lrl_id[$id]."'
                WHERE did=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='10'){
                $sql="UPDATE or_tindakan
                SET jenis_kegiatan='".$lrl_id[$id]."'
                WHERE otdkid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='11'){
                $sql="UPDATE radiologi_setup
                SET rkdid='".$lrl_id[$id]."'
                WHERE rsid=".$ptiid[$id]."";   
            }
            
            if($rl_id[$id]=='12'){
                $sql="UPDATE laboratory_param
                SET labid='".$lrl_id[$id]."'
                WHERE lpid=".$ptiid[$id]."";   
            }            

            $ok=$base->dbQuery($sql);
         }

         if($base->db->debug==true) die("DEBUG");
         if($ok)
         {
            $base->db->commitTrans();
            
            if($rl_id2=='10'){
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_operasi_param&lrl_id=".$lrl_id."&rl_id=".$rl_id2."');
                                                         
                  </script>";
            }elseif ($rl_id2=='11'){
                 echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_radiologi_param&lrl_id=".$lrl_id."&rl_id=".$rl_id2."');
                                                         
                  </script>"; 
                
            }elseif ($rl_id2=='12'){
                 echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_laboratorium_param&lrl_id=".$lrl_id."&rl_id=".$rl_id2."');
                                                         
                  </script>"; 
                
            }else{
                
                  echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_jenis_layanan_param&lrl_id=".$lrl_id."&rl_id=".$rl_id2."');
                                                         
                  </script>";
            }      
            
         }else{
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.close();window.opener.location.reload();

                  </script>";
         }   
    }
    
    function sub_mapping_rl_jenis_layanan_laboratorium_param($base)/*{{{*/
    {
        $lrl_id  = $this->get_var('lrl_id');
        $rl_id  = $this->get_var('rl_id');
        $tpl = $base->_get_tpl('mapping_rl_jenis_layanan_param.html');
        $tpl->defineDynamicBlock('row');
        $did  = $this->get_var('did','597');

        $sql1 = "SELECT lpgrname as name_short,lpgid as did FROM lab_paramgroup  ORDER BY lab_paramgroup";

        $rs1  = $base->dbQuery($sql1);
	    $lnd =  $rs1->getMenu2('did',$did,false,false,0, ' class="textbox"');
        
        $tpl->assign('rl_id',$rl_id);
        
        
        //query memunculkan tindakan
        $addsql='';
        if($did!=''){
           $addsql = " WHERE did =".$did.""; 
        }
        
        $sql = "SELECT a.lpid, b.lpgid, a.lpname, b.lpgrname, a.labid
                FROM
                laboratory_param a JOIN lab_paramgroup b ON (a.lpgid = b.lpgid)
                WHERE a.lpgid = ".$did."
                ORDER BY a.lpname ";
		$rst = $base->dbQuery($sql);
        
        //$ptiid = str_replace("{","",$base->dbgetone("SELECT ptiid FROM master_layanan_rl WHERE lrl_id IN(".$lrl_id.")"));
        //$ptiid = str_replace("}","",$ptiid);
        
        //$tpl->assign('Value',$ptiid);
        
        if ($rst->EOF)
		{
		  $tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }  
        $no=1;
        
        while(!$rst->EOF)
		{

            $sql_kelas = "SELECT b.lkd_name  ||' - '||c.parameter as lkd_name,c.labid FROM  lab_kegiatan_detail b LEFT JOIN lab_rl38 c ON (b.lkdid=c.lkdid) order by b.lkd_name ASC";
        	$kelas = $base->dbquery($sql_kelas);  

                 $jenis_layanan_rl = $rst->fields['labid'];
                
            
            $rkelas = '<select name="lrl_id[]" id="kelas" '.$style.' >';
    		while (!$kelas->EOF)
    		{ 
    		  $sel='';
              $i = $kelas->fields['labid'];
              if ($i == $jenis_layanan_rl) $sel = 'selected';
    		  $rkelas .= "<option value='".$kelas->fields['labid']."' $sel >".$kelas->fields['lkd_name']."</option>";
    		  $kelas->moveNext();
    		}
    		$rkelas .= "</select>";
            
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'Vptiid' 	    => $rst->fields['lpid'],
    				'Vnama_poly' 	=> $rst->fields['lpname'].' - '.$rst->fields['lpgrname'],
                    'Vrl_id' 	=> '12',
                    'Value' 	=> $rkelas,
                    
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rst->moveNext();
        
        }
        $tpl->assign(array(
            //'VNAMA_LAYANAN'	=> $base->dbGetOne("SELECT nama_layanan FROM master_layanan_rl WHERE lrl_id IN ('".$lrl_id."')"),
            'LND'	=> $lnd,
            'lrl_id'=>$lrl_id,
            'HREF'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_laboratorium_param&lrl_id='.$lrl_id.'&rl_id='.$rl_id.'',
            'HREF_ACT'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_param_act&'
        ));
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;
    }
    
    function sub_mapping_rl_jenis_layanan_radiologi_param($base)/*{{{*/
    {
        $lrl_id  = $this->get_var('lrl_id');
        $rl_id  = $this->get_var('rl_id');
        $tpl = $base->_get_tpl('mapping_rl_jenis_layanan_param.html');
        $tpl->defineDynamicBlock('row');
        $did  = $this->get_var('did','91');

        $sql1 = "SELECT rad_group_name as name_short,rgrid as did FROM radiologi_group  ORDER BY rad_group_name";

        $rs1  = $base->dbQuery($sql1);
	    $lnd =  $rs1->getMenu2('did',$did,false,false,0, ' class="textbox"');
        
        $tpl->assign('rl_id',$rl_id);
        
        
        //query memunculkan tindakan
        $addsql='';
        if($did!=''){
           $addsql = " WHERE did =".$did.""; 
        }
        
        $sql = "SELECT a.rsid, b.rgrid, a.rkdid, a.jenis_periksa, b.rad_group_name
                FROM
                radiologi_setup a JOIN radiologi_group b ON (a.rgrid) = b.rgrid
                WHERE b.rgrid = ".$did."
                ORDER BY a.jenis_periksa";
		$rst = $base->dbQuery($sql);
        
        //$ptiid = str_replace("{","",$base->dbgetone("SELECT ptiid FROM master_layanan_rl WHERE lrl_id IN(".$lrl_id.")"));
        //$ptiid = str_replace("}","",$ptiid);
        
        //$tpl->assign('Value',$ptiid);
        
        if ($rst->EOF)
		{
		  $tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }  
        $no=1;
        
        while(!$rst->EOF)
		{

            $sql_kelas = "SELECT a.rkdid, b.rkh_name ||' - '|| a.rkd_name as rkd_name
                            FROM
                            rad_kegiatan_detail a JOIN rad_kegiatan_header b ON (a.rkhid = b.rkhid)";
        	$kelas = $base->dbquery($sql_kelas);  

                 $jenis_layanan_rl = $rst->fields['rkdid'];
                
            
            $rkelas = '<select name="lrl_id[]" id="kelas" '.$style.' >';
    		while (!$kelas->EOF)
    		{ 
    		  $sel='';
              $i = $kelas->fields['rkdid'];
              if ($i == $jenis_layanan_rl) $sel = 'selected';
    		  $rkelas .= "<option value='".$kelas->fields['rkdid']."' $sel >".$kelas->fields['rkd_name']."</option>";
    		  $kelas->moveNext();
    		}
    		$rkelas .= "</select>";
            
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'Vptiid' 	    => $rst->fields['rsid'],
    				'Vnama_poly' 	=> $rst->fields['jenis_periksa'].' - '.$rst->fields['rad_group_name'],
                    'Vrl_id' 	=> '11',
                    'Value' 	=> $rkelas,
                    
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rst->moveNext();
        
        }
        $tpl->assign(array(
            //'VNAMA_LAYANAN'	=> $base->dbGetOne("SELECT nama_layanan FROM master_layanan_rl WHERE lrl_id IN ('".$lrl_id."')"),
            'LND'	=> $lnd,
            'lrl_id'=>$lrl_id,
            'HREF'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_radiologi_param&lrl_id='.$lrl_id.'&rl_id='.$rl_id.'',
            'HREF_ACT'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_param_act&'
        ));
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;
    }
    
    
    function sub_mapping_rl_jenis_layanan_operasi_param($base)/*{{{*/
    {
        //$base->db->debug=true;
        $lrl_id  = $this->get_var('lrl_id');
        $rl_id  = $this->get_var('rl_id');
        $tpl = $base->_get_tpl('mapping_rl_jenis_layanan_param.html');
        $tpl->defineDynamicBlock('row');
        $did  = $this->get_var('did','52');

        $sql1 = "SELECT nama as name_short,orjid as did FROM or_jenis  ORDER BY nama";

        $rs1  = $base->dbQuery($sql1);
	    $lnd =  $rs1->getMenu2('did',$did,false,false,0, ' class="textbox"');
        
        $tpl->assign('rl_id',$rl_id);
        
        
        //query memunculkan tindakan
        $addsql='';
        if($did!=''){
           $addsql = " WHERE did =".$did.""; 
        }
        
        $sql = "SELECT a.otdkid as ptiid, a.orjid, a.tdkname, b.nama, a.jenis_kegiatan
                FROM
                or_tindakan a JOIN or_jenis b ON (a.orjid = b.orjid)
                WHERE b.orjid = ".$did."";
		$rst = $base->dbQuery($sql);
        
        //$ptiid = str_replace("{","",$base->dbgetone("SELECT ptiid FROM master_layanan_rl WHERE lrl_id IN(".$lrl_id.")"));
        //$ptiid = str_replace("}","",$ptiid);
        
        //$tpl->assign('Value',$ptiid);
        
        if ($rst->EOF)
		{
		  $tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }  
        $no=1;
        
        while(!$rst->EOF)
		{

            $sql_kelas = "SELECT lrl_id, rl_id, nama_layanan FROM master_layanan_rl WHERE rl_id IN ('".$rl_id."') ORDER BY nama_layanan desc";
        	$kelas = $base->dbquery($sql_kelas);  

                 $jenis_layanan_rl = $rst->fields['jenis_kegiatan'];
                
            
            $rkelas = '<select name="lrl_id[]" id="kelas" '.$style.' >';
    		while (!$kelas->EOF)
    		{ 
    		  $sel='';
              $i = $kelas->fields['lrl_id'];
              if ($i == $jenis_layanan_rl) $sel = 'selected';
    		  $rkelas .= "<option value='".$kelas->fields['lrl_id']."' $sel >".$kelas->fields['nama_layanan']."</option>";
    		  $kelas->moveNext();
    		}
    		$rkelas .= "</select>";
            
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'Vptiid' 	    => $rst->fields['ptiid'],
    				'Vnama_poly' 	=> $rst->fields['tdkname'].' - '.$rst->fields['nama'],
                    'Vrl_id' 	=> '10',
                    'Value' 	=> $rkelas,
                    
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rst->moveNext();
        
        }
        

            
        $tpl->assign(array(
            //'VNAMA_LAYANAN'	=> $base->dbGetOne("SELECT nama_layanan FROM master_layanan_rl WHERE lrl_id IN ('".$lrl_id."')"),
            'LND'	=> $lnd,
            'lrl_id'=>$lrl_id,
            'HREF'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_operasi_param&lrl_id='.$lrl_id.'&rl_id='.$rl_id.'',
            'HREF_ACT'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_param_act&',
            // 'Nama Poly_Tindakan'       => $nama,
        ));
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;
    }
    function sub_mapping_rl_jenis_layanan_param($base)/*{{{*/
    {
        //$base->db->debug = true;
        $lrl_id  = $this->get_var('lrl_id');
        $rl_id  = $this->get_var('rl_id');
        $tpl = $base->_get_tpl('mapping_rl_jenis_layanan_param.html');
        $tpl->defineDynamicBlock('row');
        if($rl_id=='13'){
            $did  = $this->get_var('did','23');
        }elseif($rl_id=='18'){
            $did  = $this->get_var('did');
        }else{
            $did  = $this->get_var('did','29');
        }
        if($rl_id=='13'){
            $sql1 = "SELECT name_short,did FROM poly_list WHERE dept_type='0' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' AND did='23' ORDER BY name_short";
	    }elseif($rl_id=='18'){
            $sql1 = "SELECT name_short,did FROM poly_list WHERE dept_type='0' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' 
                     UNION ALL SELECT name_short,did FROM poly_list WHERE dept_type='1' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' ORDER BY name_short";
	    }else{
            $sql1 = "SELECT name_short,did FROM poly_list WHERE dept_type='0' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' ORDER BY name_short";
	    }
        $rs1  = $base->dbQuery($sql1);
	    //$lnd =  $rs1->getMenu2('did',$did,false,false,0, ' class="textbox"');
        
        if($rl_id=='18'){
            $lnd =  $rs1->getMenu2('did',$did,true,false,0, ' class="textbox"');
	    }else{
            $lnd =  $rs1->getMenu2('did',$did,false,false,0, ' class="textbox"');
	    }
        
        $tpl->assign('rl_id',$rl_id);
        
        
        //query memunculkan tindakan
        $addsql='';
        if($did!=''){
            if($rl_id=='18'){
                $addsql = " AND did =".$did."";
            }else{ 
                $addsql = " WHERE did =".$did."";
           } 
        }
        if($rl_id=='18'){
        $sql = "SELECT name_short as tdkname ,did as ptiid, spesialist_id as jenis_kegiatan FROM poly_list WHERE dept_type='0' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' ".$addsql." 
                     UNION ALL SELECT name_short as tdkname,did as ptiid,spesialist_id as jenis_kegiatan FROM poly_list WHERE dept_type='1' AND is_del IS NOT TRUE AND is_inactive IS NOT TRUE AND dept_code <> 'Finance' ".$addsql." ";
        }else{
        $sql = "SELECT a.tdkname, a.ptiid,jenis_layanan_rl, jenis_kegiatan, rl_id, mrmdid,jenis_kegiatan_kebidanan, jenis_kegiatan_pelayanan_khusus,jenis_kegiatan_kesehatan_jiwa FROM
                poly_tdk_list a
                WHERE a.ptiid IN (SELECT a.ptiid FROM poly_tdk_list_sub a, poly_tdk_sub b WHERE a.ptsid = b.ptsid AND b.did =".$did." )";
		}
        $rst = $base->dbQuery($sql);
        
        //$ptiid = str_replace("{","",$base->dbgetone("SELECT ptiid FROM master_layanan_rl WHERE lrl_id IN(".$lrl_id.")"));
        //$ptiid = str_replace("}","",$ptiid);
        
        //$tpl->assign('Value',$ptiid);
        
        if ($rst->EOF)
		{
		  $tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }  
        $no=1;
        
        while(!$rst->EOF)
		{
		   if($rl_id=='13'){
            $sql_kelas = "SELECT a.mrmdid as lrl_id, b.name_header ||' - ' || a.name_detail as nama_layanan
                        FROM 
                        master_rl_rehab_medik_detail a JOIN
                        master_rl_rehab_medik_header b ON (a.mrmid = b.mrmid)";
            }else{
            $sql_kelas = "SELECT lrl_id, rl_id, nama_layanan FROM master_layanan_rl WHERE rl_id IN ('".$rl_id."') ORDER BY nama_layanan desc";
        	}
            $kelas = $base->dbquery($sql_kelas);  
            if($rl_id=='3'){
                
                $jenis_layanan_rl = $rst->fields['jenis_layanan_rl'];
            
            }elseif($rl_id=='13'){
                
                 $jenis_layanan_rl = $rst->fields['mrmdid'];
                
            }elseif($rl_id=='8'){
                
                 $jenis_layanan_rl = $rst->fields['jenis_kegiatan_kebidanan'];
                
            }elseif($rl_id=='14'){
                
                 $jenis_layanan_rl = $rst->fields['jenis_kegiatan_pelayanan_khusus'];
                
            }elseif($rl_id=='15'){
                
                 $jenis_layanan_rl = $rst->fields['jenis_kegiatan_kesehatan_jiwa'];
                
            }else{
                
                 $jenis_layanan_rl = $rst->fields['jenis_kegiatan'];
                
            }
            $rkelas = '<select name="lrl_id[]" id="kelas" '.$style.' >';
    		while (!$kelas->EOF)
    		{ 
    		  $sel='';
              $i = $kelas->fields['lrl_id'];
              if ($i == $jenis_layanan_rl) $sel = 'selected';
    		  $rkelas .= "<option value='".$kelas->fields['lrl_id']."' $sel >".$kelas->fields['nama_layanan']."</option>";
    		  $kelas->moveNext();
    		}
    		$rkelas .= "</select>";
            
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'Vptiid' 	    => $rst->fields['ptiid'],
    				'Vnama_poly' 	=> $rst->fields['tdkname'],
                    'Vrl_id' 	=> $rst->fields['rl_id'],
                    'Value' 	=> $rkelas,
                    
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rst->moveNext();

        }
        
        /*
            This logic for name
            
            */ 
 


        $tpl->assign(array(
            //'VNAMA_LAYANAN'	=> $base->dbGetOne("SELECT nama_layanan FROM master_layanan_rl WHERE lrl_id IN ('".$lrl_id."')"),
            'LND'	=> $lnd,
            'lrl_id'=>$lrl_id,
            'HREF'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_param&lrl_id='.$lrl_id.'&rl_id='.$rl_id.'',
            'HREF_ACT'=> '?mod=master_rl_noheader&cmd=mapping_rl_jenis_layanan_param_act&',
          //  'Nama Poly_Tindakan'       => $nama,
        ));
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;

 
    }    
    
    
    function sub_mapping_rl_jenis_layanan($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('mapping_rl_jenis_layanan.html');
        
        $tpl->defineDynamicBlock('row');
        
        $sql="SELECT lrl_id, rl_id, nama_layanan FROM master_layanan_rl WHERE rl_id IN ('3')";
        $rs = $base->dbquery($sql);
        
        if($rs->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        $no=1;
        while(!$rs->EOF) {
        
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'Vlrl_id' 	=> $rs->fields['lrl_id'],
    				'Vnama_layanan' 	=> $rs->fields['nama_layanan'],
                    'Vrl_id' 	=> $rs->fields['rl_id'],
                    
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rs->moveNext();
        
        }
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;
    }
    function sub_mapping_rl_kelas($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('mapping_rl_kelas.html');
        $tpl->defineDynamicBlock('row');
        
        $sql="SELECT hcid, class_name, mkid FROM hotel_class WHERE hcid NOT IN ('0','13') ORDER BY hcid ASC";
        $rs = $base->dbquery($sql);
        

        
        if($rs->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        
        
        $no=1;
        while(!$rs->EOF) {
            
            
            $sql_kelas = "SELECT nama_long,mkid FROM master_kelas_rl";
        	$kelas = $base->dbquery($sql_kelas);  
            
            $mkid = $rs->fields['mkid'];
            
            $rkelas = '<select name="kelas[]" id="kelas" '.$style.' >';
    		while (!$kelas->EOF)
    		{ 
    		  $sel='text';
              $i = $kelas->fields['mkid'];
              if ($i == $mkid) $sel = 'selected';
    		  $rkelas .= "<option value='".$kelas->fields['mkid']."' $sel >".$kelas->fields['nama_long']."</option>";
    		  $kelas->moveNext();
    		}
    		$rkelas .= "</select>";
            
            $tpl->assignDynamic('row', array(
                    'VNO' 	=> $no++,
    				'VHCID' 	=> $rs->fields['hcid'],
    				'VCLASS' 	=> $rs->fields['class_name'],
                    'VMKID' 	=> $rs->fields['mkid'],
                    'CKELAS'    => $rkelas,
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rs->moveNext();
        }
        
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;  
    }/*}}}*/
    
    
    function sub_mapping_rl_kelas_act($base)/*{{{*/
    {
        //$base->db->debug==true;
         $hcid  = $this->get_var('hcid');
         $mkid  = $this->get_var('kelas');
         
         $base->db->beginTrans();
         $ok = true;
         
         foreach($hcid as $id => $value)
         {
                
                $sql="UPDATE hotel_class 
                      SET mkid=".$mkid[$id]."
                      WHERE hcid=".$hcid[$id].""; 
                $ok=$base->dbQuery($sql); 
         }
         
         if($base->db->debug==true) die("DEBUG");
         if($ok)
         {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_kelas');                               
                  </script>";
            
         }else{
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.close();window.opener.location.reload();

                  </script>";
         }   
        
    }/*}}}*/
    function sub_mapping_rl_list($base)/*{{{*/
    {
    
        $tpl = $base->_get_tpl('mapping_rl_list.html');
        $this->_fill_tpl_static_vars($base,$d,$tpl,$rl_id);
        $this->tpl = $tpl;   
    
    }/*}}}*/
    
    function _fill_tpl_static_vars(&$base,&$d,&$tpl,&$rl_id) /*{{{*/
	{
                if($rl_id==18){
                    $nama = 'Spesialis Rumah Sakit';    
                }elseif($rl_id==3){
                    $nama = 'Jenis Pelayanan Rumah Sakit';
                }
                elseif ($rl_id==7) {
                    $nama = 'Jenis Kegiatan Gigi Mulut';
                }
                elseif ($rl_id==8) {
                    $nama = 'Kebidanan Rumah Sakit';
                }
                elseif ($rl_id==10) {
                    $nama = 'Pembedahan Rumah Sakit';
                }
                elseif ($rl_id==11){
                    $nama = 'Radiologi Rumah Sakit';
                }
                elseif ($rl_id==12) {
                    $nama = 'Laboratorium Rumah Sakit';
                }
                elseif ($rl_id==13) {
                    $nama = 'Rehabmedik Rumah Sakit';
                }
                elseif ($rl_id==14) {
                    $nama = 'Pelayanan Khusus Rumah Sakit';
                }
                else{
                    $nama = 'Kesehatan Jiwa';
                }
                

	   
        $tpl->assign(array(
        	'Nama Operasi' => $base->getLang('Nama Operasi'),
            'Nama Tindakan Operasi' => $base->getLang('Nama Tindakan Operasi'),
            'Nama Pemeriksaan Radiologi' => $base->getLang('Nama Pemeriksaan Radiologi'),
            'Kategori Pemeriksaan' => $base->getLang('Kategori Pemeriksaan'),
            'Konfigurasi Laporan RL' => $base->getLang('Konfigurasi Laporan RL'),
            'Setup Mapping Kelas' => $base->getLang('Setup Mapping Kelas'),
            'No.' => $base->getLang('No.'),
            'Nama_kelas' => $base->getLang('Nama kelas'),
            'Jumlah_ruang' => $base->getLang('Jumlah ruang'),
            'Mapping ke kelas' => $base->getLang('Mapping ke kelas'),
            'Nama_Layanan' => $base->getLang('Nama Layanan'),
            'Fungsi' => $base->getLang('Fungsi'),
            'Setup Mapping Layanan' => $base->getLang('Setup Mapping Layanan'),
            'Setup Laporan RL'       => $base->getLang('Setup Laporan RL'),
            'Mapping Layanan'       => $base->getLang('Mapping Layanan Rumah Sakit'),
            'Nama Poly'       => $base->getLang('Nama Poliklinik'),
            'Nama Poly_Tindakan'       => $nama,
            'CARI'       => $base->getLang('Cari'),
			'SID'=>SID
		));    
    }
    
    function sub_mapping_target($base)/*{{{*/
    {
    
        $target = $this->get_var('nama_rl');
    
        // HardCode ya kalo ada penambahan RL baru.. 
    	switch($target)
    	  {
    	  	case 'rl_1_1':
    			return $this->sub_mapping_rl_1_1($base);
    			break;    
            case 'rl_2':
    			return $this->sub_mapping_rl_2($base);
    			break;    
    		default:
    			die('<script>alert("Data RL Tidak Ditemukan");window.close();</script>');
    	  }
    }
    
    function sub_mapping_rl_1_1($base)/*{{{*/
    {
    
        $is_excel = $this->get_var('is_excel');
    	if ($is_excel == "1") 
    	{
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=rl53penyakitranap_xls.xls');
    		$tpl = $base->_get_tpl('rl_datadasar_baru.html');
    		// CSS. dadan 2006-08-31
    		$filename 	= $base->kcfg['basedir']."/images/style.css";
    		$fd 		= fopen ($filename, "r");
    		$css 		= fread ($fd, filesize ($filename));
    		fclose ($fd);
    		$tpl->assign('STYLE.CSS'	, $css);
    	}
    	else
    	{
    		$tpl = $base->_get_tpl('rl_datadasar_baru_form.html');
    	}
        
    	$tpl->defineDynamicBlock(array('row', 'row1'));
    	
    	//hitung tempat tidur
    	$sql_row = "SELECT * FROM hotel_class WHERE hcid not in (0,1,4,8,9,10,11,12,13,14) ORDER BY hcid";
    	$rs_row = $base->dbquery($sql_row);
        if($rs_row->EOF) $tpl->assign(array('row'=> ''));//add icep
    	$no = 1;
    	while(!$rs_row->EOF) {
    		
    		$vjum_bed = $base->dbgetone("SELECT count(a.hbid) FROM vhotel_allbed a,hotel_bed b WHERE a.hbid=b.hbid AND b.is_del='f' and a.hcid=".$rs_row->fields['hcid']);
    		$tpl->assignDynamic('row', array(
    				'TTNO' 		=> '13.'.$no++,
    				'VCLASS' 	=> $rs_row->fields['class_name'],
    				'vjum_bed'	=> $vjum_bed,
    			));
    			
    		$tpl->parseConcatDynamic('row');
    		$rs_row->moveNext();	
    	}
    	//tenaga medis
    	$sql_row1 = "SELECT a.id_tenaga, b.title, b.description, b.status FROM master_ketenagaan a JOIN tenaga_medis b
                     ON (b.tmid = a.id_tenaga)
                     GROUP BY a.id_tenaga,b.title, b.description,b.status";
    	$rs_row1 = $base->dbquery($sql_row1);
        if($rs_row1->EOF) $tpl->assign(array('row1'=> ''));//add icep
    	$no = 1;
    	while(!$rs_row1->EOF) {
    		
            $title = '';
            if($rs_row1->fields['status']==1){
                
                $title = 'Dokter '.$rs_row1->fields['title'];
                
            }else{
                
                $title = $rs_row1->fields['description'];
            }
            
    		$vjum = $base->dbgetone("SELECT count(pid) FROM person WHERE tmid=".$rs_row1->fields['id_tenaga']);
    		$tpl->assignDynamic('row1', array(
    				'TNO' 		=> ($rs_row1->fields['status']!=6)?'14.'.$no++:'',
    				'TNO1' 		=> ($rs_row1->fields['status']==6)?'15':'',
    				'TITLE' 	=> $title,
    				'vjum'		=> $vjum,
    			));
    			
    			$tpl->parseConcatDynamic('row1');
    			$rs_row1->moveNext();	
    	}
        $save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';
    
    
    
    		$logo =  $base->dbGetOne("select data from configs where confname='logo_print'");
    		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
    		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
    		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    		$fax   =  $base->dbGetOne("select data from configs where confname='company_fax'");
    		$city    =  $base->dbGetOne("select data from configs where confname='city'");
    		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
    	
    	    $sql = "SELECT data FROM configs_rs WHERE confname='ar_company_rek'";
    		$scomp_rek = $base->dbGetOne($sql);
    		$sql = "SELECT data FROM configs_rs WHERE confname='ar_phone'";
    		$iniphone = $base->dbGetOne($sql);
    		$sql = "SELECT data FROM configs_rs WHERE confname='ar_fax'";
    		$inifax = $base->dbGetOne($sql);
    		$sql = "SELECT data FROM configs_rs WHERE confname='ar_jabatan_finance'";
    		$jabfin = $base->dbGetOne($sql);
    		$kode_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_rs'");
    		$registrasi_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'registrasi_rs'");
    		$jenis_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'jenis_rs'");
    		$kelas_rs = $base->dbgetone("SELECT array(SELECT class_name FROM hotel_class WHERE hcid not in (0,1,4,8,9,10,11,12,13,14) ORDER BY hcid)");
    		$kelas_rs = str_replace('{','',$kelas_rs);
    		$kelas_rs = str_replace('}','',$kelas_rs);
    		$kelas_rs = str_replace("\"",'',$kelas_rs);
    		$direktur = $base->dbgetone("SELECT data FROM configs WHERE confname = 'nama_direktur'");
    		$penyelenggara = $base->dbgetone("SELECT data FROM configs WHERE confname = 'nama_penyelenggara'");
    		$kode_pos = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_pos'");
    		$no_humas = $base->dbgetone("SELECT data FROM configs WHERE confname = 'no_humas'");
    		$website = $base->dbgetone("SELECT data FROM configs WHERE confname = 'website'");
    		$luas_tanah = $base->dbgetone("SELECT data FROM configs WHERE confname = 'luas_tanah'");
    		$luas_bangunan = $base->dbgetone("SELECT data FROM configs WHERE confname = 'luas_bangunan'");
    		$no_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'no_izin'");
    		$tgl_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'tgl_izin'");
    		$oleh_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'oleh_izin'");
    		$sifat_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'sifat_izin'");
    		$masa_berlaku_izin = $base->dbgetone("SELECT data FROM configs WHERE confname = 'masa_berlaku_izin'");
    		$status_penyelenggara = $base->dbgetone("SELECT data FROM configs WHERE confname = 'status_penyelenggara'");
    		$akreditasi_pertahapan = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_pertahapan'");
    		$akreditasi_status = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_status'");
    		$akreditasi_tgl = $base->dbgetone("SELECT data FROM configs WHERE confname = 'akreditasi_tgl'");
		$kode_prov = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_prov'");
    		
    		$tpl->assign(array(
    		  'VTAHUN'                     => date('Y'),
              'EXCEL'                      => $save_to_excel,
    		  'VLOGO'                      => $base->getLang($logo),
    		  'VCOMPANY'                   => $base->getLang($company),
    		  'VADDRESS'                   => $base->getLang($address),
    		  'PHONEFAX'                   => $base->getLang('Phone/Fax'),
    		  'VPHONE'                     => $phone,
    		  'VFAX'                       => $fax,
    		  'VCITY'                      => $city,
    		  'VPROV'                      => $base->getLang($provinsi),
    		  'COMPANY_REK'                => $scomp_rek,
    		  'COMPANY_PHONE'              => $iniphone,
    		  'COMPANY_FAX'                => $inifax,
    		  'JABFIN'                     => $jabfin,
              'VMAIL'                      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_email'") ,
    		  'VKODERS'					   => $kode_rs,
    		  'VREGISTRASI_RS'				=> $registrasi_rs,
    		  'VJENIS_RS'					=> $jenis_rs,
    		  'VKELAS'						=> $kelas_rs,
    		  'VDIREKTUR'					=> $direktur,
    		  'VPENYELENGGARA'				=> $penyelenggara,
    		  'VKODE_POS'					=> $kode_pos,
    		  'VNO_HUMAS'					=> $no_humas,
    		  'VWEBSITE'					=> $website,
    		  'VLUAS_TANAH'					=> $luas_tanah,
    		  'VLUAS_BANGUNAN'				=> $luas_bangunan,
    		  'VNO_IZIN'					=> $no_izin,
    		  'VTGL_IZIN'					=> $tgl_izin,
    		  'VOLEH_IZIN'					=> $oleh_izin,
    		  'SIFAT_IZIN'					=> $sifat_izin,
    		  'VMASA_BERLAKU_IZIN'			=> $masa_berlaku_izin,
    		  'VSTATUS_PENYELENGGARA'		=> $status_penyelenggara,
    		  'VAKREDITASI_PERTAHAPAN'		=> $akreditasi_pertahapan,
    		  'VAKREDITASI_STATUS'			=> $akreditasi_status,
    		  'VAKREDITASI_TGL'				=> $akreditasi_tgl,
		  'VKODE_PROV'                  => $kode_prov,
    		  'VSHOW'						=> ($is_excel==1)?'none':'',
              'SID'						=> MYSID,
    		));
    		$this->tpl = $tpl;
        
    }
    
    function sub_mapping_rl_1_1_act($base)/*{{{*/
    {
        $kode_rs = $this->get_var('kode_rs');
        $tgl_registrasi = $this->get_var('tgl_registrasi');
        $nama_rs = $this->get_var('nama_rs');
        $jenis_rs = $this->get_var('jenis_rs');
        $direktur_rs = $this->get_var('direktur_rs');
        $penyelenggara_rs = $this->get_var('penyelenggara_rs');
        $alamat_rs = $this->get_var('alamat_rs');
        $kota_rs = $this->get_var('kota_rs');
        $kode_pos_rs = $this->get_var('kode_pos_rs');
        $phone_rs = $this->get_var('phone_rs');
        $fax_rs = $this->get_var('fax_rs');
        $email_rs = $this->get_var('email_rs');
        $no_humas_rs = $this->get_var('no_humas_rs');
        $website_rs = $this->get_var('website_rs');
        $luas_tanah_rs = $this->get_var('luas_tanah_rs');
        $luas_bangunan_rs = $this->get_var('luas_bangunan_rs');
        $no_izin_rs = $this->get_var('no_izin_rs');
        $tgl_izin = $this->get_var('tgl_izin');
        $oleh_izin_rs = $this->get_var('oleh_izin_rs');
        $sifat_izin_rs = $this->get_var('sifat_izin_rs');
        $status_penyelenggara_rs = $this->get_var('status_penyelenggara_rs');
        $akreditasi_pertahapan_rs = $this->get_var('akreditasi_pertahapan_rs');
        $akreditasi_status_rs = $this->get_var('akreditasi_status_rs');
        $tgl_akreditasi = $this->get_var('tgl_akreditasi');
        $masa_berlaku_izin_rs = $this->get_var('masa_berlaku_izin_rs');
	$kode_prov = $this->get_var('kode_prov');
        
        //Update Data RL.1 Satu2 euy... T_T
        
        $sql = "UPDATE configs SET data='".$nama_rs."' WHERE confname = 'company_name' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$kode_rs."' WHERE confname = 'kode_rs' ";
		$base->db->Execute($sql);
		
        $sql = "UPDATE configs SET data='".$tgl_registrasi."' WHERE confname = 'registrasi_rs' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$jenis_rs."' WHERE confname = 'jenis_rs' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$direktur_rs."' WHERE confname = 'nama_direktur' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$penyelenggara_rs."' WHERE confname = 'nama_penyelenggara' ";
		$base->db->Execute($sql);
            
        $sql = "UPDATE configs SET data='".$alamat_rs."' WHERE confname = 'company_address' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$kota_rs."' WHERE confname = 'city' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$kode_pos_rs."' WHERE confname = 'kode_pos' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$phone_rs."' WHERE confname = 'company_phone' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$fax_rs."' WHERE confname = 'company_fax' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$email_rs."' WHERE confname = 'company_email' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$no_humas_rs."' WHERE confname = 'no_humas' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$website_rs."' WHERE confname = 'website' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$luas_tanah_rs."' WHERE confname = 'luas_tanah' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$luas_bangunan_rs."' WHERE confname = 'luas_bangunan' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$no_izin_rs."' WHERE confname = 'no_izin' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$tgl_izin."' WHERE confname = 'tgl_izin' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$oleh_izin_rs."' WHERE confname = 'oleh_izin' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$sifat_izin_rs."' WHERE confname = 'sifat_izin' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$masa_berlaku_izin_rs."' WHERE confname = 'masa_berlaku_izin' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$status_penyelenggara_rs."' WHERE confname = 'status_penyelenggara' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$akreditasi_pertahapan_rs."' WHERE confname = 'akreditasi_pertahapan' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$akreditasi_status_rs."' WHERE confname = 'akreditasi_status' ";
		$base->db->Execute($sql);
        
        $sql = "UPDATE configs SET data='".$tgl_akreditasi."' WHERE confname = 'akreditasi_tgl' ";
		$base->db->Execute($sql);
	
	$sql = "UPDATE configs SET data='".$kode_prov."' WHERE confname = 'kode_prov' ";
        $base->db->Execute($sql);
        
        die("<script language='javascript'>window.close();window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_1_1');</script>");

    } 
    
    
    function sub_mapping_rl_2($base)/*{{{*/
    {
        if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_ketenagaan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.'_'.'ketenagaan'.'.xls');
        } else $tpl=$base->_get_tpl('ketenagaan_form.html');
         
       $tpl->defineDynamicBlock(array('row','row2','row3','row4','row5'));
		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = true;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear_ori" >';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='kode_rs'"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
        
        
        //=========================== Begin Header 1 =============================
        
        
        $sql_header1 = "SELECT 
                        a.id_kategori_ketenagaan, b.nama_kategori
                        FROM master_ketenagaan a 
                        JOIN master_kategori_ketenagaan b ON (a.id_kategori_ketenagaan = b.id_kategori_ketenagaan)
                        JOIN master_jenis_ketenagaan c ON (b.id_jenis_ketenagaan = c.id_jenis_ketenagaan)
                        WHERE b.id_kategori_ketenagaan < 7 AND id_ketenagaan NOT IN (165)
                        GROUP BY a.id_kategori_ketenagaan, b.nama_kategori
                        ORDER BY a.id_kategori_ketenagaan";
        $rs_sql_header1         = $base->dbQuery($sql_header1);
        if($rs_sql_header1->EOF){
			$tpl->assign('row','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        while(!$rs_sql_header1->EOF){
             $id_kategori_ketenagaansearch        = $rs_sql_header1->fields['id_kategori_ketenagaan'];
             
             $isi1 = "SELECT * FROM get_table_master_rl2_ketenagaan(".$ynow.",".$id_kategori_ketenagaansearch.") WHERE id_ketenagaan IS NOT NULL";
                        
                        
              $resisi1            = $base->dbquery($isi1);
              $isi    = '';
              $no =1;
              while (!$resisi1->EOF){
                   $kebutuhan_laki=''; 
                   $kebutuhan_perempuan=''; 
                   if($resisi1->fields['kebutuhan_laki_laki']!=''){
                    $kebutuhan_laki=$resisi1->fields['kebutuhan_laki_laki'];
                   }else{
                    $kebutuhan_laki=0;
                   }
                   
                   if($resisi1->fields['kebutuhan_perempuan']!=''){
                    $kebutuhan_perempuan=$resisi1->fields['kebutuhan_perempuan'];
                   }else{
                    $kebutuhan_perempuan=0;
                   }
                    
                   $isi    .= "<tr style='font-size:12px;'>
                               <td style='padding:4px' width=2 >".$rs_sql_header1->fields['id_kategori_ketenagaan'].".".$no++."</td>
                               <td style='padding:4px' width=2 >".$resisi1->fields['name_long']."</td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"keadaan_laki_laki[".$resisi1->fields['id_ketenagaan']."]\" name=\"keadaan_laki_laki[]\" value=\"".$resisi1->fields['keadaan_laki_laki']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"> <input type=\"hidden\" id=\"id_ketenagaan[".$resisi1->fields['id_ketenagaan']."]\" name=\"id_ketenagaan[]\" value=\"".$resisi1->fields['id_ketenagaan']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\" ></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"keadaan_perempuan[".$resisi1->fields['id_ketenagaan']."]\" name=\"keadaan_perempuan[]\" value=\"".$resisi1->fields['keadaan_perempuan']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               <td style='padding:4px' width=2 class='green'><input type=\"text\" id=\"kebutuhan_laki_laki[".$resisi1->fields['id_ketenagaan']."]\" name=\"kebutuhan_laki_laki[]\" value=\"".$kebutuhan_laki."\" maxlength=\"10\" size=\"10\" onkeyup=\"hitung(".$resisi1->fields['id_ketenagaan'].")\"></td>
                               <td style='padding:4px' width=2 class='green'><input type=\"text\" id=\"kebutuhan_perempuan[".$resisi1->fields['id_ketenagaan']."]\" name=\"kebutuhan_perempuan[]\" value=\"".$kebutuhan_perempuan."\" maxlength=\"10\" size=\"10\" onkeyup=\"hitung(".$resisi1->fields['id_ketenagaan'].")\" ></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"kekurangan_laki_laki[".$resisi1->fields['id_ketenagaan']."]\" name=\"kekurangan_laki_laki[]\" value=\"".(intval($resisi1->fields['kebutuhan_laki_laki']) - intval($resisi1->fields['keadaan_laki_laki']))."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"kekurangan_perempuan[".$resisi1->fields['id_ketenagaan']."]\" name=\"kekurangan_perempuan[]\" value=\"".(intval($resisi1->fields['kebutuhan_perempuan']) - intval($resisi1->fields['keadaan_perempuan']))."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               </tr>";
                   $resisi1->moveNext();  
              }
            $header = "<tr>
                        <td  style=background-color:#B7B7B7 height=30px align=center><strong>".$rs_sql_header1->fields['id_kategori_ketenagaan']."</strong></td>
                        <td colspan=12 style=background-color:#B7B7B7 height=30px><strong>".$rs_sql_header1->fields['nama_kategori']."</strong></td>
                        </tr>";
                       
            $tpl->assignDynamic('row',array(
                'VNO'              => $no++,
                'DID'              => ($rs_sql_header1->fields['id_kategori_ketenagaan'] != $id_kategori_ketenagaan)?$header:'',
                'ISI'              => $isi,

            ));
            $id_kategori_ketenagaan = $rs_sql_header1->fields['id_kategori_ketenagaan']; 
            $tpl->parseConcatDynamic('row');                
            $rs_sql_header1->movenext();
            }
            
        //=========================== End Header 1 =============================
		
        //=========================== Begin Header 2 =============================
        
        
        $sql_header2 = "SELECT 
                        a.id_kategori_ketenagaan, b.nama_kategori
                        FROM master_ketenagaan a 
                        JOIN master_kategori_ketenagaan b ON (a.id_kategori_ketenagaan = b.id_kategori_ketenagaan)
                        JOIN master_jenis_ketenagaan c ON (b.id_jenis_ketenagaan = c.id_jenis_ketenagaan)
                        WHERE b.id_kategori_ketenagaan > 7 AND id_ketenagaan NOT IN (165)
                        GROUP BY a.id_kategori_ketenagaan, b.nama_kategori
                        ORDER BY a.id_kategori_ketenagaan";
        $rs_sql_header2         = $base->dbQuery($sql_header2);
        if($rs_sql_header2->EOF){
			$tpl->assign('row2','<tr><td colspan=9 align=center>Data Tidak Ditemukan</td></tr>');
        }
        
        while(!$rs_sql_header2->EOF){
             $id_kategori_ketenagaansearch2        = $rs_sql_header2->fields['id_kategori_ketenagaan'];
             
             $isi2 = "SELECT * FROM get_table_master_rl2_ketenagaan(".$ynow.",".$id_kategori_ketenagaansearch2.") WHERE id_ketenagaan IS NOT NULL";      
              $resisi2            = $base->dbquery($isi2);
              
               $isi2    = '';
              $no2 =1;
              while (!$resisi2->EOF){
              
              
                   $kebutuhan_laki2=''; 
                   $kebutuhan_perempuan2=''; 
                   if($resisi2->fields['kebutuhan_laki_laki']!=''){
                    $kebutuhan_laki2=$resisi2->fields['kebutuhan_laki_laki'];
                   }else{
                    $kebutuhan_laki2=0;
                   }
                   
                   if($resisi2->fields['kebutuhan_perempuan']!=''){
                    $kebutuhan_perempuan2=$resisi2->fields['kebutuhan_perempuan'];
                   }else{
                    $kebutuhan_perempuan2=0;
                   }
                   $isi2    .= "<tr style='font-size:12px;'>
                               <td style='padding:4px' width=2 >".$rs_sql_header2->fields['id_kategori_ketenagaan'].".".$no2++."</td>
                               <td style='padding:4px' width=2 >".$resisi2->fields['name_long']."</td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"keadaan_laki_laki[".$resisi2->fields['id_ketenagaan']."]\" name=\"keadaan_laki_laki\" value=\"".$resisi2->fields['keadaan_laki_laki']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"> <input type=\"hidden\" id=\"id_ketenagaan[".$resisi2->fields['id_ketenagaan']."]\" name=\"id_ketenagaan[]\" value=\"".$resisi2->fields['id_ketenagaan']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\" ></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"keadaan_perempuan[".$resisi2->fields['id_ketenagaan']."]\" name=\"keadaan_perempuan\" value=\"".$resisi2->fields['keadaan_perempuan']."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               <td style='padding:4px' width=2 class='green'><input type=\"text\" id=\"kebutuhan_laki_laki[".$resisi2->fields['id_ketenagaan']."]\" name=\"kebutuhan_laki_laki[]\" value=\"".$kebutuhan_laki2."\" maxlength=\"10\" size=\"10\" onkeyup=\"hitung(".$resisi2->fields['id_ketenagaan'].")\"></td>
                               <td style='padding:4px' width=2 class='green'><input type=\"text\" id=\"kebutuhan_perempuan[".$resisi2->fields['id_ketenagaan']."]\" name=\"kebutuhan_perempuan[]\" value=\"".$kebutuhan_perempuan2."\" maxlength=\"10\" size=\"10\" onkeyup=\"hitung(".$resisi2->fields['id_ketenagaan'].")\" ></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"kekurangan_laki_laki[".$resisi2->fields['id_ketenagaan']."]\" name=\"kekurangan_laki_laki\" value=\"".(intval($resisi2->fields['kebutuhan_laki_laki']) - intval($resisi2->fields['keadaan_laki_laki']))."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               <td style='padding:4px' width=2 ><input type=\"text\" id=\"kekurangan_perempuan[".$resisi2->fields['id_ketenagaan']."]\" name=\"kekurangan_perempuan\" value=\"".(intval($resisi2->fields['kebutuhan_perempuan']) - intval($resisi2->fields['keadaan_perempuan']))."\" maxlength=\"10\" size=\"10\" readonly=\"readonly\"></td>
                               </tr>";
                   $resisi2->moveNext();  
              }
            $header2 = "<tr>
                        <td  style=background-color:#B7B7B7 height=30px align=center><strong>".$rs_sql_header2->fields['id_kategori_ketenagaan']."</strong></td>
                        <td colspan=12 style=background-color:#B7B7B7 height=30px><strong>".$rs_sql_header2->fields['nama_kategori']."</strong></td>
                        </tr>";
                $tpl->assignDynamic('row2' ,array(
                    'VNO'              => $no++,
                    'DID2'              => ($rs_sql_header2->fields['id_kategori_ketenagaan'] != $id_kategori_ketenagaan2)?$header2:'',
                    'ISI2'              => $isi2,
    
                ));
                $id_kategori_ketenagaan2 = $rs_sql_header2->fields['id_kategori_ketenagaan']; 
                $tpl->parseConcatDynamic('row2');                
                $rs_sql_header2->movenext();
            }
           
            
        //=========================== End Header 2 =============================
        $tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
    }
    function sub_mapping_rl_2_act($base)/*{{{*/
    {
        //$base->db->debug = true;
        $kebutuhan_laki_laki     = $this->get_var('kebutuhan_laki_laki');
        $kebutuhan_perempuan     = $this->get_var('kebutuhan_perempuan');
        $id_ketenagaan           = $this->get_var('id_ketenagaan');
        $ynow = $this->get_var('ryear');
        $base->db->beginTrans();
         $ok = true;
        foreach($id_ketenagaan as $id => $value)
        {
                $cek_data = "SELECT * FROM master_kebutuhan_ketenagaan WHERE id_ketenagaan =".$id_ketenagaan[$id]." AND tahun = '".$ynow."'";
                $rs_cek_data = $base->dbQuery($cek_data);
                //echo  ($rs_cek_data->fields['id_kebutuhan']!=null)?'kosong':$rs_cek_data->fields['id_kebutuhan'];
                if($rs_cek_data->EOF){
                    $sql="INSERT INTO master_kebutuhan_ketenagaan( id_ketenagaan, create_time, modify_time, create_id, modify_id, kebutuhan_laki_laki, kebutuhan_perempuan, tahun)
                          VALUES ('".$id_ketenagaan[$id]."', 'now()', 'now()', '".$_SESSION['userdata']->pid."', '".$_SESSION['userdata']->pid."', '".$kebutuhan_laki_laki[$id]."', '".$kebutuhan_perempuan[$id]."', '".$ynow."');";
                }
                if(!$rs_cek_data->EOF){
                $sql="UPDATE master_kebutuhan_ketenagaan 
                      SET modify_id= ".$_SESSION['userdata']->pid.",
                          kebutuhan_laki_laki=".$kebutuhan_laki_laki[$id].",
                          kebutuhan_perempuan=".$kebutuhan_perempuan[$id].", 
                          modify_time='now()'
                      WHERE id_ketenagaan=".$id_ketenagaan[$id]." AND tahun = ".$ynow.""; 
	            }
                $ok=$base->dbQuery($sql);    
        }
        if($base->db->debug==true) die("DEBUG");
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');
                          window.location.replace('?mod=master_rl_noheader2&cmd=mapping_rl_2');                               
                  </script>";
            
        }else{
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.close();window.opener.location.reload();

                  </script>";
        }
    }
            
}

?>
