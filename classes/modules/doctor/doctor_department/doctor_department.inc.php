<?php
/**
  * @author Luki Rustianto [luki@terakorp.com)
  * last: Mon Jan  5 13:22:54 WIT 2004
*/
loadclass('dateparse');
class doctor_department extends Doctor
{

	/**--------- List Dokter add dept -----------**/
	function sub_doctor_add_dept($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_add_dept.html');
		$pid = @intval($this->get_var('pid'));
		$empid = @intval($this->get_var('empid'));

		$sql = "select b.short_id,a.name_real,ir_code from person a,emp b WHERE a.pid=b.pid and a.is_doctor='t' and a.pid='$pid'";
		$rsa  = $base->dbquery($sql);

		$cek_doctor = $this->_get_doctor_is_true($base,$pid);

		if ($cek_doctor)
		{
			$tpl->defineDynamicBlock('dept');

			$sql_dept = "select a.did,a.name_short,a.dept_code,b.did as isi from department a,doctor_dept b WHERE a.did=b.did AND 
									 b.empid='$empid' order by a.did";
			$rs				= $base->dbQuery($sql_dept);
			
			while(!$rs->EOF)
				{	
						for($a=0;$a<4;$a++)
						{	
							($rs->fields['isi'] != '')? $field .= "<td width=\"25%\" bgcolor=\"#EAEAEA\"> - ".$rs->fields['name_short']."</td>" : $field .= "<td bgcolor=\"#EAEAEA\">&nbsp;</td>" ;
							
							$tpl->assignDynamic('dept',array(
														'VDEPT_TARGET' =>$field
														));
							$rs->moveNext();
						}
							$tpl->parseConcatDynamic('dept');
							$field = '';
				}
				$tpl->assign('SUBMIT' ,$base->getLang('Add / Edit'));
				$tpl->assign('HREF' ,"?mod=doctor_add_dept_add");
		}else{
		die("<script language='javascript'>window.location.replace('?mod=doctor_add_dept_add&pid=".$pid."&empid=".$empid."&".SID."');</script>");
		}

		$tpl->assign(array(
						'VEMPID' => $empid,
						'VPID' => $pid,
						'SID' => SID,
						'TITLE'  =>$base->getLang('Departemen Dokter'),
						'NAMA_DOKTER'=>$base->getLang('Nama Dokter'),
						'VNAMA_DOKTER' =>$rsa->fields['short_id']." ".$rsa->fields['name_real']." ".$rsa->fields['ir_code'],
						'DEPT_TUJUAN' =>$base->getLang('List Departemen'),
						'Tutup'			=>$base->getLang('tutup'),
						));
				
		$this->tpl = $tpl;
	}/*}}}*/


function sub_doctor_add_dept_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_add_dept_add.html');
		$pid = @intval($this->get_var('pid'));
		$empid = @intval($this->get_var('empid'));
		$tpl->defineDynamicBlock('dept');

		$sql = "SELECT a.did,a.name_short,b.ddid
            FROM department a
            LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid='{$empid}'
            WHERE dept_type IS NOT NULL OR a.did IN (16)
            ORDER BY a.name_formal
            ";
    $rs = $base->dbquery($sql);

		if($rs->EOF) $tpl->assign('dept','');
		$no=0;
		while(!$rs->EOF)
		{	
			
			for($a=0;$a<4;$a++)
			{	
				($rs->fields['ddid'] != '')? $check ="CHECKED" :$check = "";
				($a == 0 )?$tr = "<tr>": $tr = "";
				($a == 3 )?$tre = "</tr>": $tre = "";
				$tpl->assignDynamic('dept',array(
										'TR' =>$tr,
										'TRE' =>$tre,
										'VNO' => $no,
										'VDID'	=>$rs->fields['did'],
										'VDDID'	=>$rs->fields['ddid'],
										'VNAME_DEPT' =>$rs->fields['name_short'],
										'CHECK'=>$check
										));
				if($rs->fields['did'] != '')$tpl->parseConcatDynamic('dept');
				$rs->moveNext();
				$no++;
			}
		}

		$tpl->assign('SUBMIT' ,$base->getLang('Submit'));
		
		$tpl->assign(array(
						'VEMPID' => $empid,
						'VPID' => $pid,
						'TITLE'  =>$base->getLang('Departemen Dokter'),
						'NAMA_DOKTER'=>$base->getLang('Nama Dokter'),
						'VNAMA_DOKTER' =>$this->_get_doctor_name($base,@intval($pid)),
						'DEPT_TUJUAN' =>$base->getLang('List Departemen'),
						'Tutup'			=>$base->getLang('tutup'),
						));
				
		$this->tpl = $tpl;
	}/*}}}*/


	function sub_doctor_add_dept_act($base)
	{
		$pid = $this->get_var('pid');
		$empid = $this->get_var('empid');
		$record_dept['empid'] = $empid;

		foreach($this->P['did'] as $k =>$v)
		{
				if($this->P['num_row'][$k] != '' && $this->P['ddid'][$k] == '') // add
				{
					$record_dept['did'] = $this->P['check'][$k];
					$sql1 = "INSERT INTO doctor_dept (empid,did) VALUES ($empid,".$this->P['did'][$k].")";
					$base->dbquery($sql1);
				}
				if($this->P['num_row'][$k] == '' && $this->P['ddid'][$k] != '')// delete
				{
					$sql3 = "DELETE FROM doctor_dept WHERE ddid='".$this->P['ddid'][$k]."'";
					$base->dbquery($sql3);
				} 
		 }

		die("<script language='javascript'>window.location.replace('?mod=doctor_add_dept&pid=".$pid."&empid=".$empid."&".SID."');</script>");

	}

 

}
?>
