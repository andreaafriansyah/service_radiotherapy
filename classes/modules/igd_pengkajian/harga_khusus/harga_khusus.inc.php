<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class harga_khusus extends ugd
{
		
	function sub_ugd_harga_khusus($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('ugd_harga_khusus.html');
			$ptiid = $this->get_var('ptiid');
			$tpl->defineDynamicBlock('row');

			$sql= "SELECT pttid from poly_tdk_tarif WHERE ptiid='$ptiid' GROUP BY pttid ";
			$rs = $base->dbquery($sql);
			
			if(!$rs->EOF){
				$action = 'edit' ;
			}else{
				$action = 'add'  ;
			}

			$tpl->assign(array(
									'TITLE'				=>$base->getLang('List Harga Khusus IGD'),
									'NAMA_CLASS'  =>$base->getLang('Nama Class'),
									'HARGA'       =>$base->getLang('Harga Umum')." (Rp)",
									'HARGA_P'       =>$base->getLang('Harga Perusahaan')." (Rp)",
									'VPTIID'	 =>$ptiid,
									'VACTION' =>$action,
									 'Tutup'	=>$base->getLang('tutup'),	
									'SID'=>SID
									));
		$rs = $base->dbquery("SELECT a.hcid,a.class_name,b.tarif_tdk,b.tarif_tdk_p,b.pttid FROM hotel_class a LEFT JOIN poly_tdk_tarif b ON b.hcid=a.hcid AND b.ptiid='$ptiid'");
		
		While(!$rs->EOF)
		{
			if($rs->fields['tarif_tdk'] == '' ||  $rs->fields['tarif_tdk'] == '0.00')
      {
        $tarif = "";
        $delete = '';
        $tarif_p='';
			}
      else
      {
        $delete = "[<a href=\"?mod=ugd_harga_khusus_act&pttid=".$rs->fields['pttid']."&ptiid=$ptiid&action=delete\">delete</a>]";
        $tarif = substr($rs->fields['tarif_tdk'],0,strlen($rs->fields['tarif_tdk'])-3);
        $tarif_p=(($rs->fields['tarif_tdk_p']=='')||($rs->fields['tarif_tdk_p']=='0.00'))?" ":
                    //number_format(substr($rs->fields['tarif_tdk_p'],0,strlen($rs->fields['tarif_tdk_p'])-3),0,'','.');
					substr($rs->fields['tarif_tdk_p'],0,strlen($rs->fields['tarif_tdk_p'])-3);
        
      }

			$tpl->assignDynamic('row',array(
												'VNAMA_CLASS'=>$rs->fields['class_name'],
												'VHARGA'=>$this->format_money($base,$tarif),
												'VHARGA_P'=>$this->format_money($base,$tarif_p),
												'VDELETE'=>$delete
														));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();

		}
				$this->tpl = $tpl;
		}/*}}}*/


	function sub_ugd_harga_khusus_add($base)/*{{{*/
	{
		$tpl= $base->_get_tpl('ugd_harga_khusus_add.html');

		$pttid =@intval($this->get_var('pttid'));
		$ptiid =@intval($this->get_var('ptiid'));
		$action = $this->get_var('action');
		
		
		$tpl->defineDynamicBlock('class');
		$tpl->assign(array(
									'TITLE_ADD'		=>$base->getLang('Edit Harga Khusus IGD'),
							  	'NAMA_CLASS'  =>$base->getLang('Nama kelas'),
									'HARGA'       =>$base->getLang('Harga Umum'),
									'HARGA_P'     =>$base->getLang('Harga Perusahaan'),
									'Tutup'		=>$base->getLang('tutup'),
									'Simpan'	=>$base->getLang('simpan'),
									'Batal'		=>$base->getLang('batal'),
									'VPTIID'			=>$ptiid,
									'VPTTID'			=>$pttid,
									'VACTION'			=>$action
											));

		$sql_hcid="SELECT hcid,class_name FROM hotel_class order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM poly_tdk_tarif WHERE ptiid='$ptiid' AND hcid='%d' ";

		if($rs->EOF)
		{
		$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif_tdk'] == '0.00' || $rs2->EOF )? $harga = '' : $harga = $rs2->fields['tarif_tdk'];
			($rs2->fields['tarif_tdk_p'] == '0.00' || $rs2->EOF )? $harga_p = '' : $harga_p = $rs2->fields['tarif_tdk_p'];

			$tpl->assignDynamic('class',array(
							'VNAMA_CLASS' => $rs->fields['class_name'],
							'VPTIID' =>$rs2->fields['ptiid'],
							'VHCID' => $rs->fields['hcid'],
							'VHARGA' => number_format($harga,0,',',''),
							'VHARGA_P' => number_format($harga_p,0,',',''), 
							));
			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}
		
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}	else	{
				$tpl->assign('ERRORMSG', '');
			}

		$this->tpl = $tpl;
	}/*}}}*/
		
function sub_ugd_harga_khusus_act($base)/*{{{*/
	{
		$pttid =@intval($this->get_var('pttid'));
		$ptiid =@intval($this->get_var('ptiid'));
		$action = $this->get_var('action');
		
		$record['ptiid']= $ptiid ;
			
		if($action == 'add') // data baru
		{			
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['modify_id']= $_SESSION['userdata']->pid ;
					$record['modify_time']= 'now()';
				
					for($d=0;$d<count($this->P['hcid']);$d++)
					{
						$record['hcid']= $this->P['hcid'][$d];
						$record['tarif_tdk']= $this->P['tarif_tdk'][$d];
						$record['tarif_tdk_p']= $this->P['tarif_tdk_p'][$d];

						$sql_tarif="SELECT * FROM poly_tdk_tarif";
						$rs = $base->dbquery($sql_tarif);
						$sql_add = $base->db->getInsertSQL($rs,$record);
						$base ->dbQuery($sql_add);
					}
		}
		
		if($action == 'edit')  // edit data 
		{

			for($d=0;$d<count($this->P['hcid']);$d++)
			{	
				$sql_check = "select pttid,hcid from poly_tdk_tarif WHERE ptiid='$ptiid' and hcid ='".$this->P['hcid'][$d]."'";
				$check = $base->dbquery($sql_check);

				$record['hcid']= $this->P['hcid'][$d];
				$record['modify_id']= $_SESSION['userdata']->pid ;
				$record['modify_time']= 'now()';

				if(!$check->EOF)
        {
					$record['tarif_tdk']= $this->P['tarif_tdk'][$d] ;
					$record['tarif_tdk_p']= $this->P['tarif_tdk_p'][$d] ;
					$sql ="SELECT * FROM poly_tdk_tarif WHERE pttid='".$check->fields['pttid']."'";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->GetUpdateSQL($rs,$record);
				}
        else
        {
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['tarif_tdk']= $this->P['tarif_tdk'][$d];
					$record['tarif_tdk_p']= $this->P['tarif_tdk_p'][$d];
					$sql ="SELECT * FROM poly_tdk_tarif";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->getInsertSQL($rs,$record);
				}
				$base ->dbQuery($sql_edit);
			}
		}

		if($action == 'delete')  // delete data 
		{
			$sql = "DELETE FROM poly_tdk_tarif where pttid='$pttid'";
			$base->dbquery($sql);
		}
		 
		die("<script language=\"javascript\">window.location.replace('?mod=ugd_harga_khusus&ptiid=".$ptiid."&".SID."');</script>");

		}/*}}}*/


}
?>
