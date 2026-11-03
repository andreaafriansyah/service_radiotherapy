<?php

# load class inventory
require_once(dirname(__FILE__).'/../inventory.php');

class inventory_transaction extends inventory
{
  var $errmsg = '';

  function __construct(&$base)
  {
    parent::__construct($base);
  }

  function run(&$base)
  {
    check_login($base);
    $submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
      {
        $func = "sub_{$submenu}";
        $this->$func($base);
      }
      else
        $this->index($base);
  }

  function index(&$base)
  {
  }

  //======tobe exec from other functions

  function echo_and_die ($errmsg, $errtype)/*{{{*/
  {
    if ($errtype == 'text') die($errmsg);
    elseif ($errtype == 'json') die(json_encode(array('error_message'=>$errmsg)));
  }/*}}}*/

  function echo_and_return ($errmsg, $errtype)/*{{{*/
  {
    $this->errmsg = $errmsg;
    if ($errtype == 'text') die($errmsg);
    elseif ($errtype == 'boolean') return false;
    elseif ($errtype == 'json') die(json_encode(array('error_message'=>$errmsg)));
  }/*}}}*/


  function rollback_echo_and_return (&$base, $errmsg, $errtype)/*{{{*/
  {
    $base->kcfg['soft_error'] = true;
    $base->db->rollbackTrans();
    return $this->echo_and_return($errmsg, $errtype);
  }/*}}}*/

  function get_lock_inventory_sql ($kode_gk)/*{{{*/
  {
    # return "SELECT kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=$kode_gk FOR UPDATE";
    return "SELECT kode_otoritas_d FROM mst_otoritas_d_lock WHERE kode_otoritas_d=$kode_gk FOR UPDATE";
  }/*}}}*/

  function lock_inventory (&$base, $kode_gk)/*{{{*/
  {
    $base->dbquery($this->get_lock_inventory_sql($kode_gk));
  }/*}}}*/

  //sales
  function _gl_gttid10 ($data)/*{{{*/
  {
      $rec_gl = array();
      $rec_gl['gttid'] = 10;
      $rec_gl['description'] = 'GS PID#'.$data['nama_pasien']." ".$data['pid'];
      $rec_gl['modify_id']   = $_SESSION['userdata']->pid;
      $rec_gl['create_id']   = $_SESSION['userdata']->pid;
      $rec_gl['trans_date']  = 'now()';//$real_trans_date;
      $rec_gl['gcid']        = 1;
      $rec_gl['is_posted']   = 'f';
      $rec_gl['kode_gk']     = $data['kode_gk'];
      $rec_gl['other_id']    = $pid;
      $rec_gl['reff_id']     = $this->get_var('dr_id');
      $rec_gl['regpid']      = $regpid;
      $rec_gl['reff_name']   = $nama_pasien;
      $rec_gl['reff_code']   = $data['no_resep'];
      return $rec_gl;
  }/*}}}*/


  //update inventory gl_transdetail dan inventory_daily
  //untuk mengurangi stok saja, gunakan hanya satuan terkecil
  //yg dibutuhkan: 
  //$data: pid,regpid,gttid, begin_trans(true/false), lock_trans(true/false), commit_trans(true/false), reff_code, other_reff_code, gltid, post_gl(true/false)
  //       insert_cogs (true (default), false) --buat row cogs insert, kode_gk, description, tipe=out_sales, out_transfer
  //data['items']: kode_brg, avg (optional), kode_satuan, kode_gk, qty, kode_trans_d, log_data, nama_brg, 
  //bila tipe=out_transfer maka otomatis akan buat line untuk in_transfer nya ke gudang tujuan "reff_kode_gk"
  function inventory_min (&$base, $data, $errtype='text')/*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $gltid = ($data['gltid'] != '') ? $data['gltid'] : null;

    if ($data['check_pid'] != false)
    {
      //re-check: pastikan regpid dan pid match
      $sql = "SELECT pid,is_inpatient,current_dept_nr FROM regpatient WHERE pid=".intval($data['pid'])." AND regpid=".intval($data['regpid']);
      $rs = $base->dbquery($sql);
      $pid = $rs->fields['pid'];
      $rawat_inap = $rs->fields['is_inpatient'];
			$mydept = $rs->fields['current_dept_nr'];
      if ($pid != $data['pid'] && $pid!= 0 && $data['pid'] != 0)
      {
        return $this->rollback_echo_and_return($base,'PID NOT MATCH REGPID', $errtype);
      }
    }
    //re-check: group data by kode_brg and fix vol
    foreach ($data['items'] as $k=>$v)
    {
      //secure kode_brg
      $v['kode_brg'] = str_replace("'","",$v['kode_brg']);
      $data['items'][$k]['kode_brg'] = $v['kode_brg'];

      //bila hargarata2 0 maka akan dicari lagi
      if (floatval($v['avg']) == 0)
      {
        $v['avg'] = $base->dbGetOne("select get_avg_value_new('{$v['kode_brg']}','{$v['kode_satuan']}')");
      }
      $data['items'][$k]['avg'] = $v['avg'];

      //check, hrs satuan terkecil
      $kode_satuan = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='{$v['kode_brg']}'");
      if ($v['kode_satuan'] != $kode_satuan)
      {
        return $this->rollback_echo_and_return($base,"{$v['nama_brg']} ({$v['kode_satuan']}) Harus menggunakan satuan terkecil {$kode_satuan}", $errtype);
      }

      //semuanya positif biar serupa
      $v['qty'] = abs($v['qty']);
      $data['items'][$k]['qty'] = $v['qty'];
    }

    if($data['begin_trans'] == true)
    {
      $base->db->beginTrans();
    }

    if ($data['lock_trans'] == true)
    {
      $this->lock_inventory($base, $v['kode_gk']);
    }

    if ($gltid == null) //insert gl_trans
    {
      //isi gl_trans bisa berbeda2 tergantung gttid ....
      if ($data['gttid'] == 10) //sales item
      {
        $rec_gl   = $this->_gl_gttid10($data);        
      }
      
      $rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $sql_insert = $base->db->getInsertSQL($rec_gl, $rs_gl);
      $ok  = $base->dbquery($sql_insert);
      if (!$ok) return $this->rollback_echo_and_return($base,$base->db->errormsg(),$errtype);

      $gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
      $rec_gl['gltid'] = $gltid_curr;

    }
    else
    {
      //check
      $rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE gltid=" . intval($gltid));
      if ($rs_gl->EOF)
      {
        return $this->rollback_echo_and_return($base,$base->db->errormsg(),$errtype);
      }

      $rec_gl = $rs_gl->fields;
      $gltid_curr  = $rs_gl->fields['gltid'];
    }

    //===========================================
    //loopbarang
    $rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
    $fields_change = ($rawat_inap=='t' || $mydept == 18)?'coa_cogs_inpatient':'coa_cogs';
    $ok = true;

    foreach ($data['items'] as $k=>$v)
    {
      $kd_brg = $v['kode_brg'];
      $jum_pesan = $v['qty'];
      $kode_satuan = $v['kode_satuan'];
      $hargaratarata = $v['avg'];

      $filter_exp = ($data['gttid']=='59')?"":" AND a.reff_date > DATE(NOW())";

      $sql = "SELECT a.kode_brg,c.coa_inv,c.{$fields_change},a.kode_satuan, a.reff_date,SUM(a.vol) AS volume_sisa
            ,b.nama_brg, c.kel_brg
          FROM inventory_daily a ,mst_kel_brg c, mst_barang b 
          WHERE a.kode_brg=b.kode_brg  {$filter_exp} AND b.kel_brg = c.kel_brg
            AND a.kode_brg = '{$kd_brg}' AND a.kode_gk={$v['kode_gk']}
            AND date(a.trans_date) <= date(now()) 
          GROUP BY a.kode_brg,c.coa_inv,c.{$fields_change},a.kode_satuan, a.reff_date,b.nama_brg, c.kel_brg
          HAVING SUM(a.vol) > 0
          ORDER BY a.kode_brg, a.reff_date";
      $rs_gl_d = $base->dbquery($sql);

      if ($rs_gl_d->EOF)
      {
        return $this->rollback_echo_and_return($base,'Qty of '.$v['nama_brg'].' is not sufficient', $errtype);
      }

      $NewJml = 0;
      $pIsi = 0;
      $pSelisih = 0;
      $pKurangi = 0;

      while (!$rs_gl_d->EOF)
      {
          if (!$ok) break;

          $pIsi = $rs_gl_d->fields['volume_sisa'];

          if($NewJml < 0)
              $pSelisih = $pIsi - (-1 * $NewJml);
          else
              $pSelisih = $pIsi - $jum_pesan;

          if($pSelisih >= 0)
          {
              if($NewJml < 0)
                  $pKurangi = -1 * ($NewJml);
              else
                  $pKurangi = $jum_pesan;
          }
          else
              $pKurangi = $pIsi;

	  # PF-210729-TC84355
	  # kalo konsinyasi ambil ke PO terakhir
	  if($rs_gl_d->fields['kel_brg'] === 'KONSINYASI'){
	  	$harga_last_po = $base->dbGetOne("SELECT b.harga_satuan
			FROM spb_gudang_besar a
			JOIN spb_gudang_besar_d b ON b.po_id = a.po_id
			WHERE b.kode_brg = '$kd_brg' AND b.kode_satuan = '".$rs_gl_d->fields['kode_satuan']."'
			ORDER BY a.create_time DESC LIMIT 1");
		if($harga_last_po && $harga_last_po > 0){
			$hargaratarata = $harga_last_po;
		}
	  }

          //inv         
          $rec_gl_d                    = array();
          $rec_gl_d['gltid']           = $gltid_curr;
          $rec_gl_d['gttid']           = $data['gttid'];
          $rec_gl_d['coaid']           = $rs_gl_d->fields['coa_inv'];
          $rec_gl_d['vol']             = $pKurangi * -1;
          $rec_gl_d['kode_satuan']     = $rs_gl_d->fields['kode_satuan'];
          $rec_gl_d['credit']          = $pKurangi * $hargaratarata;
          $rec_gl_d['credit_curr']     = $pKurangi * $hargaratarata;
          if ($v['detailnote'] == '')
          {
            $rec_gl_d['detailnote']      = 'GS BRG#'.$kd_brg.' '.$rs_gl_d->fields['nama_brg'];
          }
          else
          {
            $rec_gl_d['detailnote']      = $v['detailnote'];
          }

          if ( $v['gttid_sub_type'] == 'temp_transfer' ) {
            $rec_gl_d['gttid_sub_type'] = $v['gttid_sub_type'];
          }

          $rec_gl_d['modify_id']       = $_SESSION['userdata']->pid;
          $rec_gl_d['create_id']       = $_SESSION['userdata']->pid;
          $rec_gl_d['trans_date']      = 'now()';//$real_trans_date;
          $rec_gl_d['gcid']            = 1;
          $rec_gl_d['gttid_type']      = $v['gttid_type'];
          $rec_gl_d['kode_brg']        = $kd_brg;
          $rec_gl_d['kode_gk']         = $v['kode_gk'];
          $rec_gl_d['reff_kode_gk']    = $v['reff_kode_gk'];

          $rec_gl_d['dccid']    = $v['dccid'];

          $rec_gl_d['reff_id']         = $rs_gl_d->fields['stock_id'];
          $rec_gl_d['regpid']          = $data['regpid'];
          $rec_gl_d['reff_code']       = $data['reff_code'];//$data['no_resep'];
          $rec_gl_d['other_reff_code'] = $v['other_reff_code'];
          $rec_gl_d['reff_date']       = $rs_gl_d->fields['reff_date'];
          $rec_gl_d['other_id']        = $data['pid'];
          $rec_gl_d['coid']            = $v['coid'];
          if ($v['log_data'] != '')
            $rec_gl_d['log_data']        = $v['log_data'];

          //special utk inventory line
          $rec_gl_d['other_code']      = $v['other_code']; // cygna
          $rec_gl_d['other_value']     = $v['other_value']; // tuslah
          $rec_gl_d['other_subtotal']  = $v['other_subtotal']; // harga jual sesuai qty
          # $rec_gl_d['gttid_type']      = $v['gttid_type']; // harga jual sesuai qty atau kode_trans_d_p (puyer)
          $rec_gl_d['subid']           = $v['subid']; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)

          //create gl_transdetail & update inventory_daily
          $sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
          if($ok)
            $ok  = $base->dbquery($sql_insert);

          $gltdid_inv = $base->dbgetone("Select currval('gl_transdetail_gltdid_seq')");

          if ($data['tipe'] == 'out_transfer')
          {
            if ($v['reff_kode_gk'] == '')
            {
              return $this->rollback_echo_and_return($base,"Must provide target  warehouse", $errtype);
            }

            $data2 = $data;
            $items2 = $rec_gl_d;
            $items2['avg']          = $hargaratarata;
            $items2['qty']          = abs($rec_gl_d['vol']);
            $items2['kode_gk']      = $rec_gl_d['reff_kode_gk'];
            $items2['reff_kode_gk'] = $rec_gl_d['kode_gk'];
            $items2['debet']        = $rec_gl_d['credit'];
            $items2['debet_curr']   = $rec_gl_d['credit_curr'];
            $items2['credit']       = 0;
            $items2['credit_curr']  = 0;
            if ($items2['kode_gk'] < 1)
            {
          //$items2['subid'] = null; // original
          //unset($items2['subid']); // original
              $items2['subid'] = $v['frompage']=='transfer' ? $v['subid'] : null;
              if($v['frompage']!='transfer') unset($items2['subid']);
            }
            $data2['items'] = null;
            $data2['items'] = array();            
            $data2['items'][] = $items2;
            $data2['tipe'] = 'in_transfer';

        

            $ok = $this->inventory_plus($base, $data2, $errtype);
          }
          elseif ($data['tipe'] == 'out_ciu')
          {
            $data2 = $data;
            $items2 = $rec_gl_d;
            $items2['avg']          = $hargaratarata;
            $items2['qty']          = abs($rec_gl_d['vol']);
            $items2['kode_gk']      = $rec_gl_d['reff_kode_gk'];
            $items2['reff_kode_gk'] = $rec_gl_d['kode_gk'];
            $items2['debet']        = $rec_gl_d['credit'];
            $items2['debet_curr']   = $rec_gl_d['credit_curr'];
            $items2['credit']       = 0;
            $items2['credit_curr']  = 0;
            $items2['coaid']  = $v['coaid_cost'];
            $items2['reff_date']  = null;

            $data2['items'] = null;
            $data2['items'] = array();            
            $data2['items'][] = $items2;
            
            $ok = $this->inventory_plus($base, $data2, $errtype);
          }
          elseif ((!isset($data['insert_cogs'])) || ($data['insert_cogs'] == '') || ($data['insert_cogs'] == true))
          {
            if (intval($rs_gl_d->fields[$fields_change]) == 0)
              return $this->rollback_echo_and_return($base, '<h3><font color="red">ERROR: COA COGS BELUM DI SETTING</font></h3>', 'text');

            // cogs   
            $rec_gl_d = array();
            $rec_gl_d['gltid']       = $gltid_curr;
            $rec_gl_d['gttid']       = $data['gttid'];
            $rec_gl_d['coaid']       = $rs_gl_d->fields[$fields_change];
            $rec_gl_d['vol']         = $pKurangi;
            $rec_gl_d['kode_satuan'] = $rs_gl_d->fields['kode_satuan'];
            $rec_gl_d['debet']       = $pKurangi * $hargaratarata;
            $rec_gl_d['debet_curr']  = $pKurangi * $hargaratarata;
            $rec_gl_d['detailnote']  = 'GS BRG#'.$kd_brg.' '.$rs_gl_d->fields['nama_brg'];
            $rec_gl_d['modify_id']   = $_SESSION['userdata']->pid;
            $rec_gl_d['create_id']   = $_SESSION['userdata']->pid;
            $rec_gl_d['trans_date']  = 'now()';//$real_trans_date;
            $rec_gl_d['gcid']        = 1;
            # $rec_gl_d['gttid_type']  = $data['gttid_type'];
            $rec_gl_d['gttid_type']  = $v['gttid_type'];
            $rec_gl_d['kode_brg']    = $kd_brg;
            $rec_gl_d['kode_gk']     = $v['kode_gk'];
            $rec_gl_d['reff_id']     = $gltdid_inv;
            $rec_gl_d['regpid']      = $data['regpid'];
            $rec_gl_d['reff_code']   = $v['reff_code']; //$record['no_resep'];
            $rec_gl_d['coid']        = $rs_gl_d->fields['coid'];
            if($ok)
            {
              $sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
              $ok  = $base->dbquery($sql_insert);
            }
          }

          if ($ok)
          {
            $rec = array();
            $rec['kode_brg'] = $v['kode_brg'];
            $rec['kode_satuan'] = $v['kode_satuan'];
            $rec['kode_gk'] = $v['kode_gk'];
            $rec['reff_date'] = $rs_gl_d->fields['reff_date'];
            $rec['coa_inv'] = $rs_gl_d->fields['coa_inv'];
            $rec['avg'] = $hargaratarata;
            $rec['vol'] = $pKurangi * -1;

            $rec['tipe'] = $data['tipe'];
            if ($rec['tipe'] == '')
              $rec['tipe'] = 'out_sales';
            $ok = $this->update_inventory_daily($base, $rec, 'boolean');
          }



          if($pSelisih >= 0)
          {
            break;
          }
          else
              $NewJml = $pSelisih;


          $rs_gl_d->movenext();
      }//END WHILE          
    }//end foreach

    if ($ok)
    {
      if ($data['post_gl'] == true)
      {
        $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
        $ok = $base->dbquery($sql);
      }
    } 
    else
    {
      return $this->rollback_echo_and_return($base,'ERROR:'.$this->errmsg, $errtype);
    }

    if (($data['commit_trans'] == true))
    {
      $base->db->commitTrans();
    }

    if ($errtype == 'text') return $gltid_curr;
    elseif ($errtype == 'boolean') return true;
    elseif ($errtype == 'json') return json_encode(array('gltid'=>$gltid_curr));

  }/*}}}*/

  //update inventory gl_transdetail dan inventory_daily
  //untuk menambah stok saja, tidak akan menambah gl_trans
  //yg dibutuhkan: 
  //$data: pid,regpid,gttid, reff_code, other_reff_code
  //data['items']: kode_brg, avg (optional), kode_satuan, kode_gk, qty, kode_trans_d, log_data, nama_brg, tipe
  function inventory_plus (&$base, $data, $errtype='text')/*{{{*/
  {
    $gltid = ($data['gltid'] != '') ? $data['gltid'] : null;

    //re-check: group data by kode_brg and fix vol
    foreach ($data['items'] as $k=>$v)
    {
      //secure kode_brg
      $v['kode_brg'] = str_replace("'","",$v['kode_brg']);
      $data['items'][$k]['kode_brg'] = $v['kode_brg'];

      //bila hargarata2 0 maka akan dicari lagi
      if (floatval($v['avg']) == 0)
      {
        $v['avg'] = $base->dbGetOne("select get_avg_value_new('{$v['kode_brg']}','{$v['kode_satuan']}')");
      }
      $data['items'][$k]['avg'] = $v['avg'];

      //semuanya positif biar serupa
      $v['qty'] = abs($v['qty']);
      $data['items'][$k]['qty'] = $v['qty'];
    }

    if($data['begin_trans'] == true)
    {
      $base->db->beginTrans();
    }

    //plus ga perlu lock
    /*
    if ($data['lock_trans'] == true)
    {
      $this->lock_inventory($base, $v['kode_gk']);
    }
    */

    //===========================================
    //loopbarang
    $rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail where gltid=$gltid");
    $ok = true;
    foreach ($data['items'] as $k=>$v)
    {

      $kd_brg = $v['kode_brg'];
      $jum_pesan = $v['qty'];
      $kode_satuan = $v['kode_satuan'];
      $hargaratarata = $v['avg'];

      $sql = "SELECT b.*
        FROM mst_barang a, mst_kel_brg b WHERE a.kel_brg=b.kel_brg AND a.kode_brg='$kd_brg'";
      $rsb = $base->dbquery($sql);

            $rec_gl_d = array();
            $rec_gl_d['gltid']       = $gltid;
            $rec_gl_d['gttid']       = $data['gttid'];
            if ($v['coaid'] != '' && $data['tipe'] == 'out_ciu')
            {
              $rec_gl_d['coaid']       = $v['coaid'];
            }
            else
            {
              $rec_gl_d['coaid']       = $rsb->fields['coa_inv'];
            }
            $rec_gl_d['vol']         = $jum_pesan;
            $rec_gl_d['kode_satuan'] = $kode_satuan;
            $rec_gl_d['debet']       = $jum_pesan * $hargaratarata;
            $rec_gl_d['debet_curr']  = $jum_pesan * $hargaratarata;
            if ($v['detailnote'] == '')
            {
              $rec_gl_d['detailnote']      = $kd_brg.' '.$rsb->fields['nama_brg'];
            }
            else
            {
              $rec_gl_d['detailnote']      = $v['detailnote'];
            }

            if ( $v['gttid_sub_type'] == 'temp_transfer' ) {
              $rec_gl_d['gttid_sub_type'] = $v['gttid_sub_type'];
            }

            $rec_gl_d['modify_id']   = $_SESSION['userdata']->pid;
            $rec_gl_d['create_id']   = $_SESSION['userdata']->pid;
            $rec_gl_d['trans_date']  = 'now()';//$real_trans_date;
            $rec_gl_d['gcid']        = 1;
            $rec_gl_d['gttid_type']  = $data['gttid_type'];
            $rec_gl_d['kode_brg']    = $kd_brg;
            $rec_gl_d['kode_gk']     = $v['kode_gk'];
            $rec_gl_d['reff_kode_gk'] = $v['reff_kode_gk'];

            $rec_gl_d['dccid'] = $v['dccid'];

            $rec_gl_d['reff_date']   = $v['reff_date'];
            $rec_gl_d['reff_id']     = $v['reff_id'];
            $rec_gl_d['reff_code']   = $v['reff_code']; //$record['no_resep'];
            $rec_gl_d['coid']        = $v['coid'];
            //special utk inventory line

            $rec_gl_d['other_reff_code'] = $v['other_reff_code'];
            
            $rec_gl_d['other_code']      = $v['other_code']; // cygna
            $rec_gl_d['other_value']     = $v['other_value']; // tuslah
            $rec_gl_d['other_subtotal']  = $v['other_subtotal']; // harga jual sesuai qty
            $rec_gl_d['gttid_type']      = $v['gttid_type']; // harga jual sesuai qty atau kode_trans_d_p (puyer)
            $rec_gl_d['subid']           = $v['subid']; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)
            if ($v['log_data'] != '')
              $rec_gl_d['log_data'] = $v['log_data'];

            if ( (($rec_gl_d['reff_date'] == '') && ($rec_gl_d['coaid'] == $rsb->fields['coa_inv']) ) || ($rec_gl_d['kode_gk'] == '') || ($rec_gl_d['kode_brg'] == '')
                || ($rec_gl_d['kode_satuan'] == '') || ($rec_gl_d['vol'] == ''))
            {
              $ok = false;
              print_r($rec_gl_d);print_r($v);
              return $this->rollback_echo_and_return($base,'ERROR: Inventory Data not complete', $errtype);        
            }


            if($ok)
            {
              $sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
              $ok  = $base->dbquery($sql_insert);
            }

          if ($ok && $rec_gl_d['coaid'] == $rsb->fields['coa_inv'])
          {
            $rec = array();
            $rec['kode_brg'] = $v['kode_brg'];
            $rec['kode_satuan'] = $v['kode_satuan'];
            $rec['kode_gk'] = $v['kode_gk'];
            $rec['reff_date'] = $v['reff_date'];
            $rec['coa_inv'] = $rec_gl_d['coaid'];
            $rec['avg'] = $hargaratarata;
            $rec['vol'] = $jum_pesan;
            $rec['tipe'] = $data['tipe'];
            $ok = $this->update_inventory_daily($base, $rec, 'boolean');
          }

    }//end foreach

    if ($ok)
    {
      if ($data['post_gl'] == true)
      {
        $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
        $ok = $base->dbquery($sql);
      }
    } 
    else
    {
      return $this->rollback_echo_and_return($base,'ERROR:'.$this->errmsg, $errtype);
    }

    if (($data['commit_trans'] == true))
    {
      $base->db->commitTrans();
    }

    if ($errtype == 'text') return $gltid_curr;
    elseif ($errtype == 'boolean') return true;
    elseif ($errtype == 'json') return json_encode(array('gltid'=>$gltid_curr));

  }/*}}}*/

  //$reason: d=delete, u=update resep
  function delete_resep (&$base, $regpid, $transid, $delete_by, $errtype='text',$reason='d', $is_reuse='f', $cancel_reason='')/*{{{*/
  {
    //$base->db->debug = false; # DEBUG

    $sql = "SELECT kode_gk FROM transaksi WHERE kode_trans=".$transid;
    $rs  = $base->dbQuery($sql);
    $kode_gk = $rs->fields['kode_gk'];

    $rsc = $base->dbQuery("select no_resep,noreg from transaksi where kode_trans = '".$transid."'");
    $kode_resep = $rsc->fields['no_resep'];
    //cek
    if ($rsc->fields['noreg'] != $regpid)
    {
      return $this->echo_and_return("RegPID not match!", $errtype);
    }

    //cek PR konsinyasi sudah diproses atau belum
    $cek_pr = $base->dbGetOne("SELECT status FROM spb_gudang_kecil WHERE kode_trans=".$transid." LIMIT 1");

    if($cek_pr=='0'){
      return $this->echo_and_return('PR otomatis telah diproses !', $errtype);
    }

    $base->kcfg['soft_error'] = true;
    if($reason=='d')$base->db->beginTrans();
    $ok = true;
    $kode = $transid;

     //#######
      //## Backup dulu
      //######
      //die('masuk');
    $timestamp = $base->dbGetOne("select current_timestamp;");
      //if($ok) $ok = $base->dbQuery("INSERT INTO transaksi_backup SELECT *,(select nextval('transaksi_backup_transid_seq')) as transid,'now()' as transtime FROM transaksi WHERE kode_trans=$kode");
        //edit icep, urutan field gak sama jadi harus di tulis satu2
    if($ok) $ok = $base->dbQuery("INSERT INTO transaksi_backup 
                                        SELECT nama_pasien, tanggal, total,kode_dr,dr_luar,noreg,kode_trans,kode_gk,no_resep, nama_user,is_paid, is_paketrawat,
                                               is_perusahaan,is_validate,jml_lbr_resep,total_potongan, create_id, modify_id, modify_time, create_time,
                                               tgl_resep, kode_ruang,total_nett, status_pasien,asal_pasien,norm,total_dijamin,biaya_lain,shift,no_kwitansi1,no_kwitansi2,
                                               id_otc,noreg_new,notlp,keterangan,kode_trans_daily,not_billed,odid, 
                                               (select nextval('transaksi_backup_transid_seq')) as transid,'now()' as transtime, estimasi_waktu, 
                                               waktu_penyerahan, no_antrian, pid_penyerah, telah_diserahkan, waktu_pemrosesan, pid_pemroses, waktu_selesai_proses,
                 pid_selesai_proses,plasmoid, plasmocur, isshow_antrian 
                                               
                                        FROM transaksi 
                                        WHERE kode_trans=$kode");

    if($ok) $ok = $base->dbQuery("UPDATE transaksi_backup SET modify_id=$delete_by, modify_time='now()' WHERE kode_trans=$kode");
    if($ok) $ok = $base->dbQuery("UPDATE transaksi_backup SET du='$reason' WHERE kode_trans=$kode");//penanda kalo ini delete, icep 200613

    if($ok && $cancel_reason !== '') $ok = $base->dbQuery("UPDATE transaksi_backup SET cancel_reason=".$base->db->qstr($cancel_reason)." WHERE kode_trans=$kode");

    if($ok) $ok = $base->dbQuery("INSERT INTO transaksi_d_backup 
                                    SELECT kode_brg,banyak,jumlah,harga_satuan,embalase,kode_trans,kode_satuan,signa,signa_tambahan,kode_trans_d,
                                    nama_barang,kode_supp,exp_date,tuslah,is_apotik,is_dijamin,potongan,bphid,id_stock,puyer,harga_jaminan,biaya_pasien,
                                    dosis,duration,peringatan,hargaratarata,selisih_edit,kode_gk_obat,not_billed,is_order,is_closed,
                                    (select nextval('transaksi_d_backup_transdid_seq')) as transdid,(select current_timestamp) as transdtime,
                                    satuan_dosis, isi_dosis,periode_id AS periode,kode_trans_d_daily,waktu_minum,waktu_minum_tambahan,lama_penggunaan,exp_date_etiket,satuan_pakai, dccid
                                    FROM transaksi_d WHERE kode_trans=$kode;");


    if($ok) $ok = $base->dbQuery("INSERT INTO transaksi_puyer_d_backup SELECT *,(select nextval('transaksi_puyer_d_backup_transpuyerid_seq')) as transpuyerid,(select current_timestamp) as transpuyertime FROM transaksi_puyer_d WHERE kode_trans=$kode");

      //=======================
    
    if($is_reuse == 't'){
      $rs_d = $base->dbQuery("SELECT kode_trans_d, kode_reuse FROM transaksi_d WHERE kode_trans =".$transid);
  
      while(!$rs_d->EOF){
        $sqlu[] = "UPDATE reuse_order SET status = '5' WHERE regpid = $regpid AND kode_reuse = '".$rs_d->fields['kode_reuse']."'";

        $sqlu[] = "UPDATE reuse_brg SET status = '1' WHERE kode_reuse = '".$rs_d->fields['kode_reuse']."'"; 
  
        $rs_d->moveNext();
      }
    }

    $sqlu[] = "DELETE FROM transaksi_d WHERE kode_trans=".$transid;
    $sqlu[] = "DELETE FROM transaksi WHERE kode_trans=".$transid;
    $sqlu[] = "DELETE FROM spb_gudang_kecil_d WHERE kode_po = (select kode_po from spb_gudang_kecil where kode_trans=".$transid.")";
    $sqlu[] = "DELETE FROM spb_gudang_kecil WHERE kode_trans=".$transid;
    $sqlu[] = "DELETE FROM esign_document WHERE regpid = $regpid";
    //delete gl_transaksi
    //$gltid =  $base->dbgetone("select gltid from gl_trans where gttid = 10 and reff_code = '".$kode_resep."'");
    $rs_gltid =  $base->dbquery("select gltid,date(trans_date) AS tgl from gl_trans where gttid = 10 and reff_code = '".$kode_resep."' AND regpid=$regpid");

    $gltid = $rs_gltid->fields['gltid'];
    $mytgl = $rs_gltid->fields['tgl'];

    if($gltid != '')
    {
      $sqlu[] = ("UPDATE gl_trans SET modify_id=$delete_by,  modify_time=now() WHERE gltid = ".$gltid." ");
      $sqlu[] = ("UPDATE gl_transdetail SET modify_id=$delete_by,  modify_time=now() WHERE gltid = ".$gltid." ");
      $sqlu[] = ("SELECT reverse_journal_by_gltid(".$gltid.")");
      //lock and update iventory_daily
      $sql = "SELECT a.kode_brg,c.kode_satuan,a.kode_gk,a.coaid,a.reff_date
        ,(a.vol*b.isikecil) AS myvol , a.debet-a.credit AS mycredit
        FROM gl_transdetail a
        INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
        INNER JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
        WHERE a.gltid=$gltid AND a.vol<0 AND a.reff_date IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL";
      $rs = $base->dbquery($sql);
      $locks = array();
      if ((!$rs->EOF) && ($locks[$rs->fields['kode_gk']]==''))
      {
        $this->lock_inventory($base, $rs->fields['kode_gk']);
        $locks[$rs->fields['kode_gk']] = $rs->fields['kode_gk'];
      }

      while (!$rs->EOF)
      {
        if (!$ok) break;
        $rec = array();
        $rec['kode_brg'] = $rs->fields['kode_brg'];
        $rec['kode_satuan'] = $rs->fields['kode_satuan'];
        $rec['kode_gk'] = $rs->fields['kode_gk'];
        $rec['reff_date'] = $rs->fields['reff_date'];
        $rec['coa_inv'] = $rs->fields['coaid'];
        $rec['vol'] = $rs->fields['myvol'];
        $rec['tipe'] = 'cancel_out_sales';
        $rec['avg'] = $rs->fields['mycredit']/$rs->fields['myvol'];
        $rec['trans_date'] = $mytgl;
        $ok = $this->update_inventory_daily($base, $rec, 'boolean');

        $rs->moveNext();
      }

      //baru hapus trans nya
      foreach($sqlu as $k => $v)
      {
        if(!$ok)
        {
          if($reason=='d') $base->db->rollBackTrans();
          $alert = "Hapus Gagal kode resep: ".$kode_resep;
          return $this->echo_and_return($alert, $errtype);
       }
       $ok = $base->dbQuery($v);
      }
    }
    else
    {
      $ok = false;
      if($reason=='d') $base->db->rollBackTrans();
      $alert = "Hapus Resep Gagal, gltid not found, kode resep: ".$kode_resep;
      return $this->echo_and_return($alert, $errtype);
    }

    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('END OF DEBUG');
    }
    $base->kcfg['soft_error'] = false;

    if($ok)
    {
      if($reason=='d') $base->db->commitTrans();
      return true;
    }
    else
    {
      if($reason=='d') $base->db->rollBackTrans();
      $alert = "Hapus Gagal kode resep: ". $kode_resep;
      return $this->echo_and_return($alert, $errtype);
    }

    
  }/*}}}*/


  //vol sesuaikan saja , bila tambah maka plus, bila kurang maka minus
  //harus sudah dalam transaction dan lock krn lsg execute utk update inventory_daily
  //data array() yg ditbutuhkan:
          //$rec['kode_brg'] = $v['kode_brg'];
          //$rec['kode_satuan'] = $v['kode_satuan'];
          //$rec['kode_gk'] = $v['kode_gk'];
          //$rec['reff_date'] = $rs_gl_d->fields['reff_date'];
          //$rec['coa_inv'] = $rs_gl_d->fields['coa_inv'];
          //$rec['vol'] = $pKurangi * -1;
          //$rec['avg'] = wac
          //$rec['trans_date'] = tgl trans (default now())
          //$rec['tipe'] = 'out_sales';//cancel_out_sales
  //
  function update_inventory_daily (&$base, $val, $errtype)/*{{{*/
  {
    //$base->db->debug = true;
    $ok = true;

    if ($val['trans_date'] != '')
    {
      $mytrans_date = "DATE('{$val['trans_date']}')";
    }
    else
    {
      $mytrans_date = 'DATE(now())';
    }

    //check
    if (($val['avg'] == 0) && ($val['tipe'] == 'in_pembelian'))
    {
        return $this->rollback_echo_and_return($base,"{$val['kode_brg']} : Items Value is 0 ", $errtype);
    }

    $sql = "SELECT * FROM inventory_daily WHERE kode_brg='{$val['kode_brg']}' AND reff_date='{$val['reff_date']}' 
      AND trans_date=$mytrans_date AND kode_gk={$val['kode_gk']} AND coaid={$val['coa_inv']}";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $rec = array();
      $rec['trans_date'] = $base->dbGetOne("SELECT " . $mytrans_date);
      $rec['kode_brg'] = $val['kode_brg'];
      $rec['kode_satuan'] = $val['kode_satuan'];
      $rec['kode_gk'] = $val['kode_gk'];
      $rec['reff_date'] = $val['reff_date'];
      $rec['coaid'] = $val['coa_inv'];
      //set default value 0
      $rec['gttid'] = intval($val['gttid']);
      $rec['modify_id'] = $_SESSION['userdata']->pid;$rec['modify_time'] = 'NOW()';

      //set
      if ($val['tipe'] == 'out_sales')//vol minus
      {
        $rec['out_sales_qty'] = $val['vol'];
        $rec['out_sales_amo'] = $val['vol'] * $val['avg'] ;
        $rec['keluar'] = $val['vol'];
        $rec['keluar_amount'] = $val['vol'] * -1 * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['credit'] = $val['vol'] * -1 * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      elseif ($val['tipe'] == 'cancel_out_sales') //aneh ?? ada sales tp ga ada record nya??
      {
        $rec['out_sales_qty'] = $val['vol'] * -1;
        $rec['out_sales_amo'] = $val['vol'] * $val['avg'] * -1;
        $rec['keluar'] = $val['vol'] * -1;
        $rec['keluar_amount'] = $val['vol'] * -1 * $val['avg'];
        $rec['vol'] = $val['vol'] * -1;
        $rec['credit'] = $val['vol'] * -1 * $val['avg'] * -1;
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'] * -1;
      }
      elseif ($val['tipe'] == 'in_retur_patient') 
      {
        $rec['in_patient_qty'] = $val['vol'];
        $rec['in_patient_amo'] = $val['vol'] * $val['avg'];
        $rec['masuk'] = $val['vol'];
        $rec['masuk_amount'] = $val['vol'] * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['debet'] = $val['vol'] * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      elseif ($val['tipe'] == 'cancel_retur_patient') 
      {
        $rec['in_patient_qty'] = $val['vol'] * -1;
        $rec['in_patient_amo'] = $val['vol'] * $val['avg'] * -1;
        $rec['masuk'] = $val['vol'] * -1;
        $rec['masuk_amount'] = $val['vol'] * -1 * $val['avg'];
        $rec['vol'] = $val['vol'] * -1;
        $rec['debet'] = $val['vol'] * -1 * $val['avg'] * -1;
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'] * -1;
      }
      elseif ($val['tipe'] == 'out_transfer')//vol minus
      {
        $rec['transfer_qty'] = $val['vol'];
        $rec['transfer_amo'] = $val['vol'] * $val['avg'] ;
        $rec['keluar'] = $val['vol'];
        $rec['keluar_amount'] = $val['vol'] * -1 * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['credit'] = $val['vol'] * -1 * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      elseif ($val['tipe'] == 'in_transfer') 
      {
        $rec['transfer_qty'] = $val['vol'];
        $rec['transfer_amo'] = $val['vol'] * $val['avg'];
        $rec['masuk'] = $val['vol'];
        $rec['masuk_amount'] = $val['vol'] * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['debet'] = $val['vol'] * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      elseif ($val['tipe'] == 'out_ciu')//vol minus
      {
        $rec['out_ciu_qty'] = $val['vol'];
        $rec['out_ciu_amo'] = $val['vol'] * $val['avg'] ;
        $rec['keluar'] = $val['vol'];
        $rec['keluar_amount'] = $val['vol'] * -1 * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['credit'] = $val['vol'] * -1 * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      elseif ($val['tipe'] == 'in_pembelian') 
      {
        $rec['in_pembelian_qty'] = $val['vol'];
        $rec['in_pembelian_amo'] = $val['vol'] * $val['avg'];
        $rec['masuk'] = $val['vol'];
        $rec['masuk_amount'] = $val['vol'] * $val['avg'];
        $rec['vol'] = $val['vol'];
        $rec['debet'] = $val['vol'] * $val['avg'];
        $rec['debcre_aneh'] = $val['vol'] * $val['avg'];
      }
      else //belum dibuat .. errorkan
      {
        return $this->rollback_echo_and_return($base,"Error inventory_daily: no functions", $errtype);
      }


      $sql = $base->db->getInsertSQL($rs, $rec);
    }
    else //sudah ada
    {
      $rec = array();
      $rec['modify_id'] = $_SESSION['userdata']->pid;$rec['modify_time'] = 'NOW()';
      if ($val['tipe'] == 'out_sales')//vol minus
      {
        $rec['out_sales_qty'] = $rs->fields['out_sales_qty'] + $val['vol'] ;
        $rec['out_sales_amo'] = $rs->fields['out_sales_amo'] + ($val['vol'] * $val['avg']);
        $rec['keluar'] = $rs->fields['keluar'] + $val['vol'];
        $rec['keluar_amount'] = $rs->fields['keluar_amount'] + ($val['vol'] * -1 * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['credit'] = $rs->fields['credit'] + ($val['vol'] * -1 * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'cancel_out_sales') 
      {
        $rec['out_sales_qty'] = $rs->fields['out_sales_qty'] - $val['vol'] ;
        $rec['out_sales_amo'] = $rs->fields['out_sales_amo'] - ($val['vol'] * $val['avg']);
        $rec['keluar'] = $rs->fields['keluar'] - $val['vol'];
        $rec['keluar_amount'] = $rs->fields['keluar_amount'] - ($val['vol'] * -1 * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] - $val['vol'];
        $rec['credit'] = $rs->fields['credit'] - ($val['vol'] * -1 * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] - ($val['vol'] * $val['avg']);
        //check
        if ($rec['out_sales_qty'] == 0) 
          $rec['out_sales_amo'] = 0;
        if ($rec['vol'] == 0)
        {
          $rec['debet'] = 0;
          $rec['credit'] = 0;
          $rec['debcre_aneh'] = 0;
        }

      }
      elseif ($val['tipe'] == 'in_retur_patient') 
      {
        $rec['in_patient_qty'] = $rs->fields['in_patient_qty'] + $val['vol'];
        $rec['in_patient_amo'] = $rs->fields['in_patient_amo'] + ($val['vol'] * $val['avg']);
        $rec['masuk'] = $rs->fields['masuk'] + $val['vol'];
        $rec['masuk_amount'] = $rs->fields['masuk_amount'] + ($val['vol'] * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['debet'] = $rs->fields['debet'] + ($val['vol'] * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'cancel_retur_patient') //volnya min
      {
        $rec['in_patient_qty'] = $rs->fields['in_patient_qty'] + $val['vol'];
        $rec['in_patient_amo'] = $rs->fields['in_patient_amo'] + ($val['vol'] * $val['avg']);
        $rec['masuk'] = $rs->fields['masuk'] + $val['vol'];
        $rec['masuk_amount'] = $rs->fields['masuk_amount'] + ($val['vol'] * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['debet'] = $rs->fields['debet'] + ($val['vol'] * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'out_transfer')//vol minus
      {
        $rec['transfer_qty'] = $rs->fields['transfer_qty'] + $val['vol'] ;
        $rec['transfer_amo'] = $rs->fields['transfer_amo'] + ($val['vol'] * $val['avg']);
        $rec['keluar'] = $rs->fields['keluar'] + $val['vol'];
        $rec['keluar_amount'] = $rs->fields['keluar_amount'] + ($val['vol'] * -1 * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['credit'] = $rs->fields['credit'] + ($val['vol'] * -1 * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'in_transfer') 
      {
        $rec['transfer_qty'] = $rs->fields['transfer_qty'] + $val['vol'];
        $rec['transfer_amo'] = $rs->fields['transfer_amo'] + ($val['vol'] * $val['avg']);
        $rec['masuk'] = $rs->fields['masuk'] + $val['vol'];
        $rec['masuk_amount'] = $rs->fields['masuk_amount'] + ($val['vol'] * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['debet'] = $rs->fields['debet'] + ($val['vol'] * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'out_ciu')//vol minus
      {
        $rec['out_ciu_qty'] = $rs->fields['out_ciu_qty'] + $val['vol'];
        $rec['out_ciu_amo'] = $rs->fields['out_ciu_amo'] + ($val['vol'] * $val['avg']) ;
        $rec['keluar'] = $rs->fields['keluar'] + $val['vol'];
        $rec['keluar_amount'] = $rs->fields['keluar_amount'] + ($val['vol'] * -1 * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['credit'] = $rs->fields['credit'] + ($val['vol'] * -1 * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      elseif ($val['tipe'] == 'in_pembelian') 
      {
        $rec['in_pembelian_qty'] = $rs->fields['in_pembelian_qty'] + $val['vol'];
        $rec['in_pembelian_amo'] = $rs->fields['in_pembelian_amo'] + ($val['vol'] * $val['avg']);
        $rec['masuk'] = $rs->fields['vol'] + $val['vol'];
        $rec['masuk_amount'] = $rs->fields['masuk_amount'] + ($val['vol'] * $val['avg']);
        $rec['vol'] = $rs->fields['vol'] + $val['vol'];
        $rec['debet'] = $rs->fields['debet'] + ($val['vol'] * $val['avg']);
        $rec['debcre_aneh'] = $rs->fields['debcre_aneh'] + ($val['vol'] * $val['avg']);
      }
      else //belum dibuat .. errorkan
      {
        return $this->rollback_echo_and_return($base,"Error inventory_daily: no functions", $errtype);
      }


      $sql = $base->db->getUpdateSQL($rs, $rec);
    }

    $ok = $base->dbquery($sql);

    if (!$ok)
      return $this->rollback_echo_and_return($base,"Error update inventory_daily", $errtype);

    if ($errtype == 'text') return '';
    elseif ($errtype == 'boolean') return true;
    elseif ($errtype == 'json') return json_encode(array('result'=>'ok'));

  }/*}}}*/

}

auto_exec(__FILE__);

