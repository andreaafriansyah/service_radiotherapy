<?php
/**
	* class bantu / helper untuk jadwal dokter
	* author Luki R (luki@terakorp.com)
	*/

class doctorservice extends modules
{
	var $tpl = "";
	var $modname = "Doctor Service";
	
	//parameter 'base' is a caller class that extends base class
	function doctorservice(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("doctorservice: base class not loaded");

    //run parent's constructor
    $this->Modules();
		//no auto function call here.

	}/*}}}*/

	/** @return array(array(
		*		'pid'   => personid,
		*		'val'   => nama dokter,
		*		'sel'   => auto select / tdk (khusus utk combobox),
		*		'dsid'  => id jadwal,
		*		'jml'   => jumlah antrian pada id jadwal,
		*		'start' => jam mulai praktek,
		*		'end'   => jam akhir praktek,
		* 	'status'=> full/penuh atau ''))
	*/
	function get_available_doctor($base,$did,$phptimestamp)/*{{{*/
	{
		$mydate = getdate($phptimestamp);
		$wday = $mydate['wday'];
		$hour = $mydate['hours'];

		$ret = array();
		
		$sql = "SELECT
							b.pid,b.name_real,c.ir_code,c.short_id,
							(SELECT 
							 	MIN(a.dsid || ':' || a.start_hour || '.00-' || a.end_hour || '.00')
							 FROM doctor_schedule a
							 WHERE 
							 	a.pid=b.pid AND a.weekday='$wday' AND a.did='$did' AND
								a.start_hour <= $hour AND a.end_hour >= $hour
							) as skedul,
							(SELECT 
							 	MIN(v.dsid || ':' || v.start_hour || '.00-' || v.end_hour || '.00' || ':' || v.start_hour || ':' || v.end_hour)
							 FROM doctor_schedule v
							 WHERE 
							 	v.pid=b.pid AND v.weekday='$wday' AND v.did='$did'
							) as skedul_lain
						FROM 
							person b,emp c
						WHERE 
							b.is_doctor='t' AND b.pid=c.pid AND
							c.is_discharged='f' AND b.is_dead='f'";

		$rs = $base->dbquery($sql);
		if ($rs->EOF) return $ret;
		
		$i = 0;
		$found = 0;
		while (!$rs->EOF)
		{
			$sel        = "";
			$dsid       = "";
			$antrian    = "?";
			$start_hour = "";
			$end_hour   = "";
			$status     = "";
			
			$v = "{$rs->fields['short_id']} {$rs->fields['name_real']} {$rs->fields['ir_code']}";
			if ($rs->fields['skedul_lain'] != '')
			{
				//parse utk lihat dsid / ket. jam praktek
				$tmps1      = explode(':',$rs->fields['skedul_lain']);
				$dsid       = $tmps1[0];
				$jadwal     = $tmps1[1];
				$start_hour = $tmps1[2];
				$end_hour   = $tmps1[3];

				$v .= " -- [ jam {$jadwal} ] ";
				if (($rs->fields['skedul'] != '') && ($found == 0))
				{
					$sel = 'selected';
					$found++; //spy tdk ada multiple select :)
				}
				//lihat antrian
				$antrian = $this->get_jumlah_antrian($base,$dsid);
				//lihat status
				$max_antri = ($end_hour - $start_hour) * 60 / 10;
				if (($antrian != 0) && ($antrian >= $max_antri)) $status = "(".$base->getLang('penuh').")";

			}
			$k = $rs->fields['pid'];
			$ret[$i]['pid'] = $k;
			$ret[$i]['val'] = $v;
			$ret[$i]['sel'] = $sel; //untuk combobox only
			$ret[$i]['dsid']   = $dsid;
			$ret[$i]['jml']    = $antrian;
			$ret[$i]['start']  = $start_hour;
			$ret[$i]['end']    = $end_hour;
			$ret[$i]['status'] = $status;
			
			$rs->moveNext();
			$i++;
		}
		return $ret;
	}/*}}}*/

	/** jumlah antrian dari id jadwal dokter */
	function get_jumlah_antrian($base,$dsid)/*{{{*/
	{
		$sql = "SELECT COUNT(a.regpid)
						FROM regpatient a, doctor_schedule b
						WHERE
							a.current_dept_nr=b.did AND a.doctor_id=b.pid AND
							b.dsid = '$dsid' AND date(a.reg_date)=date(now()) AND
							date_part('dow',a.reg_date)=b.weekday AND
							date_part('hour',a.reg_date) >= b.start_hour AND
							date_part('hour',a.reg_date) <= b.end_hour";

		//echo "$sql\r\n<br>\r\n";
		return $base->dbGetOne($sql);
	}/*}}}*/

  /** @return array(array(
    * 'start_hour'=>jam mulai,
    * 'jadwal'=>jadwal praktek,
    * 'selected'=>selected atau tdk,
    * 'doctor_id'=>pid,
		*	'jml'   => jumlah antrian pada id jadwal,
    * 'dsid'=>dsid)) 
   */
  function get_available_session($base,$did,$phptimestamp)/*{{{*/
  {
		#$base->db->debug=true;
		$mydate = getdate($phptimestamp);
		$wday   = $mydate['wday'];
		$hour   = $mydate['hours'];
		$minute = $mydate['minutes'];

    $sql = "SELECT
              distinct (v.weekday||':'||v.start_hour||':'||v.end_hour||':'||v.did) AS skedul,
              v.dsid,v.did,v.pid,v.start_hour,v.start_minute,v.end_hour,v.end_minute
            FROM doctor_schedule v
            WHERE
              v.weekday = $wday AND v.did='$did'
            ORDER BY v.start_hour";

    $rs = $base->dbquery($sql);
    $ret = array();
    if ($rs->EOF) return $ret;

    $i = 0;
    while (!$rs->EOF)
    {
			//PAU 2007_02_20: ngga dipakai, lama sekali querynya ...
			//$antrian = $this->get_jumlah_antrian($base,$rs->fields['dsid']);
			$antrian = 0;
			//lihat status
			$max_antri = ($rs->fields['end_hour'] - $rs->fields['start_hour']) * 60 / 10;
			if (($antrian != 0) && ($antrian >= $max_antri)) $status = "(".$base->getLang('penuh').")";
			
			if(strlen($rs->fields['start_minute']) < 2)
			{
				$start_minute = '0'.$rs->fields['start_minute'];
			}
			else
			{
				$start_minute = $rs->fields['start_minute'];
			}
			
			if(strlen($rs->fields['end_minute']) < 2)
			{
				$end_minute = '0'.$rs->fields['end_minute'];
			}
			else
			{
				$end_minute = $rs->fields['end_minute'];
			}
			
			$end_hour = $rs->fields['end_hour'];
			$ret[$i]['jml']        = $antrian;
      $ret[$i]['dsid']       = $rs->fields['dsid'];
      $ret[$i]['doctor_id']  = $rs->fields['pid'];
			$ret[$i]['status']     = $status;
      $ret[$i]['jadwal']     = "{$rs->fields['start_hour']}.{$start_minute} - {$end_hour}.{$end_minute}"; // edited
      $ret[$i]['start_hour'] = $rs->fields['start_hour'];

      if (($rs->fields['start_hour'] <= $hour) && ($rs->fields['end_hour'] >= $hour))
      {
        $ret[$i]['selected'] = "selected";
      }
      $rs->moveNext();
      $i++;
    }
    return $ret;
  }/*}}}*/
}

?>
