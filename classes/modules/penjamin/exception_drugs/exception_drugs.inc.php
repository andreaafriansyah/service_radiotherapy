<?php
/**
* @author Erik
* @Last update by Jaya On April 14th 2010
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class exception_drugs extends penjamin
{
    var $modname = 'exception_drugs';
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
        else
        {
			die("controller : no submenu '".$submenu."'");
   	    }
	} /*}}}*/
    
   	function sub_exception_drugs($base)/*{{{*/
	{
        $tpl      = $base->_get_tpl('insurance_exception_drugs.html');
        $btncari  = $this->get_var('submit');
        $key_name = $this->get_var('key_name');
        $gol      = $this->get_var('gol');
        
        $sql_go   = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan ORDER BY golongan";
		$rs_go    = $base->dbQuery($sql_go); 
        $comb_go  = $rs_go->getMenu2('gol',$gol,true,0,true,'class="textbox"');
        
        $tpl->assign(array(
        'SID'                  => MYSID,
	    'Data Obat dan Barang' => $base->getLang('Data Obat dan Barang'),
        'Nama'                 => $base->getLang('Key Search'),
        'VKEY'                 => $key_name,
        'Golongan Barang'      => $base->getLang('Golongan'),
        'VGOL'                 => $comb_go,
        'CARI'		           => $base->getLang('  Cari  '),
        'Tutup'		           => $base->getLang('  Tutup  '),
        'Kode'                 => $base->getLang('Kode'),
        'Nama Obat/Alkes'      => $base->getLang('Nama Obat/Alkes'),
        ));
        
        //listnya
        $tpl->defineDynamicBlock('row');
        if(empty($btncari)){
            $tpl->assign('VDISPLAY_LIST','none'); 
            $tpl->assign('row','<tr><td align="left" colspan="3"></td></tr>');
            $tpl->assign('PREVNEXT','&nbsp;');            
        }else{           
            $tpl->assign('VDISPLAY_LIST',''); 
            $sql_add  = "";
    		$sql_add2 = "";
            if($gol!="") $sql_add=" AND a.kode_golbrg='".$gol."'";
            if($key_name!="") $sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(a.kode_brg) LIKE upper('%".$key_name."%') )";
            
            $sql = "SELECT a.mbid,a.kode_brg,a.nama_brg,b.golongan FROM mst_barang a
                    INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
    			    WHERE 1=1 $sql_add2 $sql_add 
    			    ORDER BY a.nama_brg";
            if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
            global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
    	    $maxnum = 30;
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
    			$tpl->assign('row','<tr><td align="left" colspan="3">Tidak ada data</td></tr>');
            }
            else
            { 
        	    while(!$rs->EOF)
        		{
        		    $tpl->assignDynamic('row',array(
                    'VCEK'  => "<input type='checkbox' id='cek[]' name='cek[]' class='buttons'>",
                    'VMBID' => $rs->fields['mbid'],
                    'VKODE' => $rs->fields['kode_brg'],
                    'VNAME' => $rs->fields['nama_brg'],
                    ));
                    $tpl->parseConcatDynamic('row');
        			$rs->movenext();
                }
            }
        }
        $this->tpl = $tpl;
    }
}