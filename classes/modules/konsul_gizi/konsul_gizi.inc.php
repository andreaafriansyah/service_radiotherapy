<?php
/**
 * @author ary
 * Updated: Firman Wandayandi <firman@php.net>, 2005/01/05 13:36:30
 * Update Iwan 
 * Update 02 10 2007 yuniar
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class konsul_gizi extends modules
{
	var $tpl = "";
	var $modname = "Konsultasi Gizi";
	var $pesan = "";

	var $_paket_items_cache = null;
	
	//parameter 'base' is a caller class that extends base class
    function konsul_gizi(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Kunsultasi Gizi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Kunsultasi Gizi: no submenu '$submenu' function");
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
    else return $this->sub_view_flow($base);
  }/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    	$tpl->assign('IMG','instalasi gizi');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_menu_konsul_gizi ($base) /*{{{*/
    {
		// 110681
		$tpl = $base->_get_tpl("top_menu.html");

		$tpl->defineDynamicBlock('lst');

		// 1. Hitung pasien yang belum punya data makanan (Pink)
		$tot_pink = $base->dbGetOne("
			SELECT COUNT(a.regpid)
			FROM regpatient a
			WHERE a.is_inpatient  = 't'
			AND a.is_discharged = 'f'
			AND NOT EXISTS (
				SELECT 1
				FROM makanan mk
				JOIN makanan_d mkd ON mk.idmak = mkd.idmak
				WHERE mk.regpid = a.regpid
			)
		");

		// 2. Hitung pasien yang orderannya berubah dari sebelumnya (Kuning)
		$tot_kuning = $base->dbGetOne("
            SELECT COUNT(a.regpid)
            FROM regpatient a
            INNER JOIN (
                SELECT r.regpid,
                    (r.prev_idmak IS NOT NULL AND (
                        COALESCE(r.diagnosa,'') <> COALESCE(r.prev_diagnosa,'') OR
                        COALESCE(r.diet,'') <> COALESCE(r.prev_diet,'') OR
                        COALESCE(r.keterangan_perawat,'') <> COALESCE(r.prev_keterangan_perawat,'') OR
                        COALESCE(r.bentuk_makanan,'') <> COALESCE(r.prev_bentuk_makanan,'')
                    )) AS is_changed
                FROM (
                    SELECT m.regpid,
                        m.diagnosa, m.diet, m.keterangan_perawat, m.bentuk_makanan,
                        LAG(m.idmak) OVER(PARTITION BY m.regpid ORDER BY m.idmak ASC) as prev_idmak,
                        LAG(m.diagnosa) OVER(PARTITION BY m.regpid ORDER BY m.idmak ASC) as prev_diagnosa,
                        LAG(m.diet) OVER(PARTITION BY m.regpid ORDER BY m.idmak ASC) as prev_diet,
                        LAG(m.keterangan_perawat) OVER(PARTITION BY m.regpid ORDER BY m.idmak ASC) as prev_keterangan_perawat,
                        LAG(m.bentuk_makanan) OVER(PARTITION BY m.regpid ORDER BY m.idmak ASC) as prev_bentuk_makanan,
                        ROW_NUMBER() OVER(PARTITION BY m.regpid ORDER BY m.idmak DESC) as rn
                    FROM makanan m
                    INNER JOIN regpatient rp ON m.regpid = rp.regpid
                    WHERE rp.is_inpatient = 't' AND rp.is_discharged = 'f'
                ) r
                WHERE r.rn = 1
            ) chg ON chg.regpid = a.regpid
            WHERE a.is_inpatient = 't'
            AND a.is_discharged = 'f'
            AND chg.is_changed = true
        ");

		$bell_item = '';
		$url_pink = '?mod=konsul_gizi&cmd=list_etiket_gizi_ranap&filter_warna=pink&' . MYSID;
        $url_kuning = '?mod=konsul_gizi&cmd=list_etiket_gizi_ranap&filter_warna=kuning&' . MYSID;
        
        if ($tot_pink > 0 || $tot_kuning > 0) {
            $bell_item .= '
                <style>
                @keyframes bell-shake {
                    0%, 100% { transform: rotate(0deg); }
                    20%      { transform: rotate(15deg); }
                    40%      { transform: rotate(-10deg); }
                    60%      { transform: rotate(10deg); }
                    80%      { transform: rotate(-10deg); }
                }
                
                /* UNTUK HANDLING CSS GLOBAL */
                ul.menu li.main-item.gizi-parent-override > a:hover,
                #menu li.main-item.hover.gizi-parent-override > a,
                .menu li.main-item.gizi-parent-override > a:hover,
                .menu li.main-item.gizi-parent-override > a:focus,
                a.gizi-parent-override:hover {
                    background: transparent !important;
                    color: inherit !important;
                }

                .gizi-bell-wrapper {
                    display: inline-flex;
                    gap: 12px;
                    align-items: center;
                    
                    margin-top: -8px; 
                    margin-bottom: -8px;
                    transform: translateY(-2px);
                }
                
                .gizi-bell-alert {
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    /* Padding dikecilkan sedikit agar tombol tidak terlalu bengkak */
                    padding: 4px 12px; 
                    border-radius: 30px;
                    cursor: pointer;
                    transition: all 0.2s ease-in-out;
                    text-decoration: none;
                    background-color: rgba(255, 255, 255, 0.1); 
                }
                
                .gizi-bell-alert:hover {
                    background-color: #ffffff !important;
                    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
                    transform: translateY(-1px);
                }
                .gizi-bell-alert:active {
                    transform: translateY(1px);
                }
                .gizi-bell-alert:hover .bell-icon svg {
                    animation: bell-shake 0.8s ease-in-out infinite;
                }
                
                /* ICON DAN BADGE */
                .bell-icon {
                    position: relative;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    width: 20px; /* Disesuaikan */
                    height: 20px; 
                    box-shadow: 0 1px 3px rgba(0,0,0,0.15);
                }
                .bell-icon-pink { background-color: #e74c3c; }
                .bell-icon-yellow { background-color: #f39c12; }
                
                .bell-icon svg {
                    fill: #ffffff;
                    width: 11px;
                    height: 11px;
                }
                .bell-badge {
                    position: absolute;
                    top: -5px;
                    right: -6px;
                    color: #333333;
                    border-radius: 10px;
                    font-size: 10px;
                    font-weight: bold;
                    min-width: 12px;
                    height: 12px;
                    line-height: 12px;
                    text-align: center;
                    padding: 0 4px;
                    border: 1px solid #ffffff;
                    box-shadow: 0 1px 2px rgba(0,0,0,0.2);
                }
                .badge-pink { background: #f1c40f; }
                .badge-yellow { background: #fff; color: #f39c12; }
                
                /* WARNA TEKS */
                .txt-pink { color: #ffcccc; font-weight: bold; font-size: 13px; font-family: "Helvetica Lt", Helvetica, sans-serif;}
                .txt-yellow { color: #f39c12; font-weight: bold; font-size: 13px; font-family: "Helvetica Lt", Helvetica, sans-serif;}
                
                .gizi-bell-alert:hover .txt-pink { color: #e74c3c; }
                .gizi-bell-alert:hover .txt-yellow { color: #d68910; }
                </style>
                
                <div class="gizi-bell-wrapper" id="gizi-bell-wrapper-nav">';

            // UI untuk Notif Pink (Belum Pesan)
            if ($tot_pink > 0) {
               	$bell_item .= '
                    <span class="gizi-bell-alert" onclick="event.stopPropagation(); window.location.href=\'' . $url_pink . '\'; return false;" title="' . $tot_pink . ' pasien belum memiliki pesanan makanan">
                        <span class="bell-icon bell-icon-pink">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                            <span class="bell-badge badge-pink">' . $tot_pink . '</span>
                        </span>
                        <span class="txt-pink">Belum Pesan</span>
                    </span>';
            }

            // UI untuk Notif Kuning (Ada Perubahan dan belum)
            if ($tot_kuning > 0) {
               	$bell_item .= '
                    <span class="gizi-bell-alert" onclick="event.stopPropagation(); window.location.href=\'' . $url_kuning . '\'; return false;" title="' . $tot_kuning . ' pasien mengalami perubahan order gizi">
                        <span class="bell-icon bell-icon-yellow">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6V11c0-3.07-1.64-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.63 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
                            <span class="bell-badge badge-yellow">' . $tot_kuning . '</span>
                        </span>
                        <span class="txt-yellow">Ada Perubahan</span>
                    </span>';
            }

            $bell_item .= '</div>
            
            <script>
            var giziInterval = setInterval(function() {
                var wrapper = document.getElementById("gizi-bell-wrapper-nav");
                if (wrapper) {
                    var parentLi = wrapper.closest("li");
                    var parentA = wrapper.closest("a");
                    
                    if (parentLi) {
                        parentLi.classList.add("gizi-parent-override");
                    }
                    if (parentA) {
                        parentA.classList.add("gizi-parent-override");
                    }
                    clearInterval(giziInterval);
                }
            }, 100);
            </script>';
        }

		$menus = array(
			$base->getLang('Daftar Pesanan Konsultasi')	=> array('daftar_pesanan_konsultasi.png', '?mod=konsul_gizi&cmd=list_pesan&' . MYSID),
			$base->getLang('Daftar Pesanan Diet Pasien')	=> array('daftar_pesanan_konsultasi.png', '?mod=konsul_gizi&cmd=list_etiket_gizi_ranap&' . MYSID),

      		$base->getLang('Menu Makanan')	=> array('menu_makanan.png', array( //'?mod=konsul_gizi_menu&cmd=manage_menu_list&' . MYSID),
				$base->getLang('Daftar Menu')             	=> '?mod=konsul_gizi_menu&cmd=manage_menu_list&' . MYSID,
				$base->getLang('Tambah Kategori Menu')	  	=> '?mod=konsul_gizi_menu&cmd=manage_kategori_act_add&' .MYSID,
            	$base->getLang('Tambah Menu')             	=> '?mod=konsul_gizi_menu&cmd=manage_menu_act_add&' .MYSID,
            	$base->getLang('Menu yang Telah Dihapus')	=> '?mod=konsul_gizi_menu&cmd=manage_menu_list_deleted&' . MYSID,
			)),

			$base->getLang('Daftar Pesanan Makanan')	=> array('pesanan.png', array( //'?mod=konsul_gizi_menu2&cmd=manage_patient_order&' . MYSID),
				$base->getLang('Daftar Pesanan Dokter/Karyawan')	=> '?mod=konsul_gizi_menu2&cmd=daftar_makan_dokper&' . MYSID,
	            $base->getLang('Billing Dokter')    				=> '?mod=konsul_gizi_menu2&cmd=billing&' . MYSID,
	            $base->getLang('Daftar Pesanan Pasien')    			=> '?mod=konsul_gizi_menu2&cmd=manage_patient_order&' . MYSID,
	            $base->getLang('Makanan Tambahan & Keluarga') 		=> '?mod=konsul_gizi_menu2&cmd=manage_patient_order&fam=1&' .MYSID,
			)),

			$base->getLang('Laporan')	=> array('laporan.png', array( //'?mod=konsul_gizi_menu3&cmd=report_patient_list&' . MYSID),
				//$base->getLang('Daftar Permintaan Makanan Pasien') => '?mod=konsul_gizi_menu3&cmd=report_dpmp&' . MYSID,
				//$base->getLang('Daftar Makanan Pasien Dan Keluarga') => '?mod=konsul_gizi_menu3&cmd=report_patient_list&' . MYSID,
            	// $base->getLang('Etiket Gizi Pasien Rawat Inap')    	=> '?mod=konsul_gizi&cmd=list_etiket_gizi_ranap&' . MYSID,
            	$base->getLang('Konsultasi Gizi')    				=> '?mod=konsul_gizi_menu3&cmd=report_konsultasi&' . MYSID,
            	$base->getLang('Laporan Pasien Aktif Rawat Inap')	=> '?mod=lap_pasien_aktif_rawat_inap_gizi&' . MYSID,
            	$base->getLang('Laporan Rekapitulasi Gizi')    		=> '?mod=konsul_gizi&cmd=laporan_rekapitulasi_gizi&' . MYSID,
            	//$base->getLang('Permintaan Dokter OK')    => '?mod=konsul_gizi_menu3&cmd=report_food_dokter_ok&' . MYSID,
			)),

			$base->getLang('Setup')	=> array('setup.png', array( 
            	$base->getLang('Setup Diet')    				=> '?mod=konsul_gizi&cmd=setup_diet&' . MYSID,
            	$base->getLang('Setup Bentuk Makanan')    		=> '?mod=konsul_gizi&cmd=setup_bentuk_makanan&' . MYSID,
				$base->getLang('Master Item Paket')				=> '?mod=konsul_gizi&cmd=setup_paket_item&' . MYSID,
            	$base->getLang('Migrasi Paket Item Menu')		=> '?mod=konsul_gizi&cmd=migrate_paket_item&' . MYSID,
            	$base->getLang('Mapping SNOWMED Gizi (Satu Sehat)')	=> '?mod=konsul_gizi_mapping_snowmed&cmd=mapping_snowmed_gizi&' . MYSID,
			)),

			$bell_item => array('', '?mod=konsul_gizi&cmd=list_etiket_gizi_ranap&' . MYSID),
			//$base->getLang('Report DPMP') => array('laporan.png','?mod=konsul_gizi_menu3&cmd=report_dpmp&' . MYSID),
			//$base->getLang('Normal Value / Formularium')	=>	array('template.png','?mod=dieticien_formula&cmd=formula_list&type=dieticien&' . MYSID),
		);

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus, $tpl);

		$this->tpl =& $tpl;
	} /*}}}*/

	function sub_report_konsultasi($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dept=$this->get_var('dept',0);
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{ //die ();
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_konsultasi_row'.$row.'.xls');
			$tpl = $base->_get_tpl('report_konsultasi_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_konsultasi.html');
		}
		
		$tpl->defineDynamicBlock('row');
	
		$v_ahli = $this->get_var('doctor_id');
		
		/*if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			//$link = "&mod=konsul_gizi_menu3&cmd=report_konsultasi";
			//$link_excel = "print2.php?mod=konsul_gizi_menu3&cmd=report_konsultasi";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			//$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;*/
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
		
		$d = $this->get_var('d',date('d'));
	    $m = $this->get_var('m',date('m'));
	    $y = $this->get_var('y',date('Y'));
	    $d2= $this->get_var('d2',date('d'));
	    $m2= $this->get_var('m2',date('m'));
	    $y2= $this->get_var('y2',date('Y'));

		$start=$d."-".$m."-".$y;
		$end=$d2."-".$m2."-".$y2;
		
		$start2=$y."-".$m."-".$d;
		$end2=$y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		
		$tpl->assign(array(
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
				'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,	      		      		
				'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),	      		
    		));		
			
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\'?mod=konsul_gizi_noheader&cmd=report_konsultasi&is_excel=1&doc_id='.$v_ahli.'&d='.$d.'&m='.$m.'&y='.$y.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));		
					
		
		
		
		$sql_doc = "SELECT 'Semua' as nama,0 as pid  UNION SELECT a.nama as nama,a.pid as pid
						FROM   list_dokter a,doctor_dept b,department c
						WHERE  a.is_dead='f' AND a.is_discharged='f' AND a.empid = b.empid AND b.did=c.did AND c.dept_code='gizi' ";
		$tester = $base->dbQuery($sql_doc);
		$vahli_gizi = $tester->getMenu2('doctor_id',$v_ahli,false,false,$size=0, ' class="textbox"');
			
					
		$tpl->assign(array(
			'VPILIHAN'=>$dept2,
			'Perioda_Tanggal'=>$base->getLang('Periode Tanggal'),
			'Pilihan'=>$base->getLang('Pilihan'),
			'Sampai'=>$base->getLang('s/d'),
			'Lihat'=>$base->getLang('Lihat'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'No.Rm'=>$base->getLang('No.Rm'),
			'Nama Pasien'=>$base->getLang('nama Pasien'),
			'Umur'=>$base->getLang('Umur'),
			'Doktor'=>$base->getLang('Doktor'),
			'REPORT_CONSULTATION'=>$base->getLang('Laporan Konsultasi Gizi'),
			'Visit Type'=>$base->getLang('Tipe Kunjungan'),
			'Result'=>$base->getLang('Hasil'),
			'Tanggal'=>$base->getLang('Tanggal'),
			'Ahli Gizi'=>$base->getLang('Ahli Gizi'),
			'VAHLI_GIZI' => $vahli_gizi,
			'ROOM_CLASS'	=> $base->getLang('Kelas / Ruangan'),
			'DATE_BIRTH'	=> $base->getLang('Tanggal Lahir'),
			));
		
			
			
			$sql="SELECT a.tgl_order, b.nama_bebas, c.name_real,AGE(c.date_birth) AS umur,
					(SELECT d.name_short
						FROM department d
						WHERE d.did = b.current_dept_nr) AS deptname,
					c.pid,
					b.dsid,
					b.regpid,b.current_bed_nr,
					a.hsl_pemeriksaan, a.tester_id,
					(CASE WHEN b.current_bed_nr IS NULL THEN
						''
					ELSE
						d.class_name || ' / ' || d.room_prefix || ' ' || d.bed_nr
					END) AS room_class, c.date_birth,
					(CASE WHEN e.jenis_diet = '' THEN e.jenis_diet ELSE f.jenis_diet END) AS jenis_diet
					FROM jangmed_order a
					LEFT JOIN regpatient b ON a.regpid=b.regpid
					LEFT JOIN person c ON b.pid=c.pid
					LEFT JOIN vhotel_allbed d ON (b.current_bed_nr = d.hbid)
					LEFT JOIN gizi_asuhan_gizi e ON (b.regpid = e.regpid)
					LEFT JOIN gizi_konseling_gizi f ON (b.regpid = f.regpid)
					WHERE (a.status='f' OR a.status IS NULL)
      						AND (c.is_dead='f' OR c.is_dead IS NULL)
					AND date(a.tgl_order) BETWEEN '".$start2."' AND '".$end2."'
					AND a.did=(SELECT d.did  
									FROM department d 
									WHERE lower(d.dept_code)='gizi'  AND d.is_del <> 't')
					";	
			if($v_ahli != 0)
			{
				$sql .= " AND tester_id={$v_ahli} ";
			}
			
			$sql .= "ORDER BY a.tgl_order DESC";
			#echo ("<pre> $sql </pre>");
		
			//$rs = $base->dbquery($sql);			
			
			//$rss= $base->db->Execute($sql);
			//$count_row= $rs->RecordCount();
			if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			$p = new TeraNavbar($base,'row');
            $p->show_page_num = true;
			if ($this->get_var('is_excel') == 1)
            {
              $rs = $base->dbquery($sql); //ngga ada paging buat excel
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
			
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}
			
			 $first = true;
			$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
			loadclass('dateparse');
			
			$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
									
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			$num =(@intval($this->Q['row']))*15;
			//$no=1;
			
			while(!$rs->EOF)
			{		
				$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);

				$pid=$rs->fields['pid'];
				$tpl->assignDynamic('row',array(
						'VNO'			=> ++$no,
						'VTGL'			=> $d->dbtstamp2string($rs->fields['tgl_order']), 
						'VRM'			=> $this->get_medical_record_id($pid),
						'VNAMA'			=> ($rs->fields['pid']==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
						'VUMUR'			=> $umur,
						'VVISIT'		=> $rs->fields['deptname'],
						#'VRESULT'		=> $rs->fields['hsl_pemeriksaan'],
						'VRESULT'		=> $rs->fields['jenis_diet'],
						'VDOCTOR'		=> $this->_get_doctor_name($base,$rs->fields['tester_id']),
						'VROOM_CLASS'	=> $rs->fields['room_class'],
						'VDATE_BIRTH'	=> $d->dbtstamp2stringina($rs->fields['tgl_order']),
				));
						
				$tpl->parseConcatDynamic('row');

				//$no++;
				$rs->MoveNext();		
			}

				
		$this->tpl =& $tpl;			
	
	}/*}}}*/
	
	function sub_report_patient_list($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dept=$this->get_var('dept',0);
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_patient_list_row'.$row.'.xls');
			$tpl = $base->_get_tpl('report_patient_list_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
			$tpl=$base->_get_tpl('report_patient_list.html');
		
		
		$tpl->defineDynamicBlock('row');
		
		
		//print 'DEPT : ' . $dept . '<br>';
				
		
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=konsul_gizi_menu4";
			$link_excel = "print2.php?mod=konsul_gizi_menu4";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));		
					
			
			
	    $d = $this->get_var('d',date('d'));
	    $m = $this->get_var('m',date('m'));
	    $y = $this->get_var('y',date('Y'));
	    $d2= $this->get_var('d2',date('d'));
	    $m2= $this->get_var('m2',date('m'));
	    $y2= $this->get_var('y2',date('Y'));
	    	
		$start=$d."-".$m."-".$y;
		$end=$d2."-".$m2."-".$y2;
		
		$start2=$y."-".$m."-".$d;
		$end2=$y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		
		$tpl->assign(array(
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
				'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,	      		      		
				'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),	      		
    		));
			
				
		$sql="SELECT 'All' AS jenis,0 AS pil_id UNION
			  SELECT 'MCU' AS jenis,1 AS pil_id UNION
			  SELECT 'Family' AS jenis,2 AS pil_id -- UNION SELECT 'Patient List' AS jenis,3 AS pil_id
			  ";
		$rs=$base->dbquery($sql);
		
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
		$tpl->assign(array(
			'VPILIHAN'=>$dept2,
			'Perioda_Tanggal'=>$base->getLang('Periode Tanggal'),
			'Pilihan'=>$base->getLang('Pilihan'),
			'Sampai'=>$base->getLang('Sampai'),
			'Lihat'=>$base->getLang('Lihat'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'No.Rm'=>$base->getLang('No.Rm'),
			'Nama Pasien'=>$base->getLang('nama Pasien'),
			'Umur'=>$base->getLang('Umur'),
			'Doktor'=>$base->getLang('Dokter'),
			'Diagnosa'=>$base->getLang('Diagnosa'),
			'Diet'=>$base->getLang('Diet'),
			'Menu'=>$base->getLang('Menu'),
			'REPORT_FOOD_ORDER_LIST'=>$base->getLang('Laporan Daftar Pemesanan Makanan'),
			));
		
			
		
		// ============ BEGIN PENCARIAN ============== //
			
			if($dept==0)
			{			
						
				$sql="SELECT distinct(A.regpid), A.is_family, A.hbid, A.doc_id, 
					  		 A.hbid, A.regpid, A.is_family 
					  FROM makanan A WHERE A.regpid IS NOT NULL AND date(A.tanggal) 
			  BETWEEN '".$start."' AND '".$end."'";		
			}
			else if($dept==1)
			{			
				$sql="SELECT distinct(A.regpid),A.is_family,A.hbid,A.doc_id,A.hbid,	A.regpid,
							A.is_family
					  FROM makanan A INNER JOIN regpatient B
                           ON A.regpid=B.regpid
                      WHERE A.regpid IS NOT NULL AND B.current_dept_nr='27' AND date(A.tanggal) 
			  BETWEEN '".$start."' AND '".$end."'";		
			
			}
			else if($dept==2)
			{
				$sql="SELECT distinct A.regpid,A.is_family,A.hbid,A.doc_id,
					  		A.hbid,A.is_family FROM makanan A, regpatient B 
					  WHERE A.regpid=B.regpid  
							AND B.is_inpatient=TRUE			
							AND A.regpid IS NOT NULL 
							AND date(A.tanggal) BETWEEN '".$start."' AND '".$end."'
					  GROUP BY A.regpid,A.is_family,A.hbid,A.doc_id,A.hbid,A.is_family";			
			}	
			
			/*else if($dept==3)
			{
				$sql="SELECT distinct(A.regpid), A.is_family, A.hbid, A.doc_id, 
					  		 A.hbid, A.regpid, A.is_family 
					  FROM makanan A WHERE A.regpid IS NOT NULL";				
			}
			*/
			
			//print $sql;
			
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}
			else
				$tpl->assign('PREVNEXT','');
    	
		
				
			if($rs->EOF)
				$tpl->assign('row','Data Tidak Ditemukan');
			
			$no=1;
			while(!$rs->EOF)
			{
				$regpid=$rs->fields['regpid'];
				
				// ================ BEGIN PENGECEKAN UMUR =================== //	
					
				if($rs->fields['is_family']!='t')
				{			
					$sql_p="SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umrp,TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,doctor_id FROM person INNER JOIN regpatient ON person.pid=regpatient.pid WHERE regpatient.regpid='$regpid'";
					$rs2=$base->dbquery($sql_p);				
					$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs2->fields['umrp']))));			
					$umur = str_replace('mon','bln.',$umur);		
								
				// ================ END PENGECEKAN UMUR ==================== //
				
				
				
				
				
				// ================ BEGIN CEK PID ==================== //	
								
					$sql_3="SELECT A.pid FROM regpatient A WHERE A.regpid='$regpid'";
					$pid=$base->dbGetOne($sql_3);					
				
				// ================ END CEK PID ====================== //
				
					
				// 
					$sql_3="SELECT * FROM makanan a WHERE a.regpid='$regpid' AND is_family IS NULL ORDER BY a.tanggal";
					$rs_menu=$base->dbQuery($sql_3);					
				
				//
					
				// ================ BEGIN PENGECEKAN NAMA DOKTER ============ //
									
					$sql_2="SELECT A.name_real,A.sex FROM person A INNER JOIN regpatient B ON A.pid=B.pid WHERE B.regpid='$regpid'";
					$record=$base->dbquery($sql_2);
					$nama_patient=$record->fields['name_real'];
					$sex=$record->fields['sex'];
						
					if($sex=='f')
						$gbr="<img src='images/female.gif' border='0' />";
					else
						$gbr="<img src='images/male.gif' border='0' />";	
												
				// ================ END PENGECEKAN NAMA DOKTER ==============//
			
			
			
					if($this->_get_bed_name($base,$rs->fields['hbid'])=="none")
					{
						$sql_4="SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid";
						$dept=$base->dbGetOne($sql_4);						
						switch($dept)
						{
							case '18' :	$ruang = "Pasien IGD";
										break;
							case '27' :	$ruang = "Pasien MCU";
										break;
						}
							
					}
					else
					{
						
						$sql_2="SELECT current_bed_nr FROM regpatient WHERE regpid='$regpid'";
						$hbid_4=$base->dbGetOne($sql_2);
						//print $sql_2;
							
						$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
							 FROM hotel_bed A 
								INNER JOIN hotel_room B ON A.hrid=B.hrid
								INNER JOIN hotel_class C ON B.hcid=C.hcid
							 WHERE A.hbid='$hbid_4'";
					
						$rg=$base->dbquery($sg);
					
						$ruang=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];				
							
					}
					
					
			
					$tpl->assignDynamic('row',array(
						'VNO'=>$no,
						'VROOM'=>$ruang,
						'VRM'=>$this->get_medical_record_id($pid),
						'VNAMA'=>$nama_patient,
						'VUMUR'=>$umur,
						'VDOCTOR'=>$this->_get_doctor_name($base,$rs->fields['doc_id']),
						'VDIAGNOSA'=>(empty($rs_menu->fields['diagnosa']))?'-':$rs_menu->fields['diagnosa'],
						'VDIET'=>(empty($rs_menu->fields['diet']))?'-':$rs_menu->fields['diet'],
						'VMENU'=>(empty($rs_menu->fields['keterangan']))?'-':$rs_menu->fields['keterangan'],
						));
						
					$tpl->parseConcatDynamic('row');
					
					$no+=1;
				}
				
				$rs->MoveNext();
			}
								
		// ============ END PENCARIAN =============== //
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	function sub_report_dpmp($base)
	{
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_dpmp'.$row.'.xls');
			$tpl = $base->_get_tpl('report_dpmp_excel.html');
		}
		else
		{
			$tpl=$base->_get_tpl('report_dpmp.html');
		}

		$tpl->defineDynamicBlock('row');
	
		$d = $this->get_var('d',date('d'));
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		#$start=$d."-".$m."-".$y;
		$date = $y."-".$m."-".$d;
		
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\'print_no_style.php?mod=konsul_gizi_noheader&cmd=report_dpmp&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&is_excel=1\');">';
			
		$tpl->assign(array(
					'TGL1' 		=> $dp->isodate2string($start),
					'D'      	=> $d,
					'M'      	=> $m,
					'Y'      	=> $y,
					'DAYS'   	=> $dp->get_combo_option_date($d),
					'MONTHS' 	=> $dp->get_combo_option_month_long($m),
					'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
					'HARI/TANGGAL'	=> $dp->dbtstamp2stringina($date),
			));
			
		$tpl->assign(array(
			'Tanggal_Permintaan'	=>	$base->getLang('Tanggal Permintaan'),
			'Lihat'						=>	$base->getLang('Lihat'),
			'Info Ruang Inap'	=>	$base->getLang('Info Ruang Inap'),
			'No.Rm'						=>	$base->getLang('No.Rm'),
			'Nama Pasien'			=>	$base->getLang('nama Pasien'),
			'Umur'						=>	$base->getLang('Umur'),
			'Doktor'					=>	$base->getLang('Dokter'),
			'Diagnosa'				=>	$base->getLang('Diagnosa'),
			'Diet'						=>	$base->getLang('Diet'),
			'Menu'						=>	$base->getLang('Menu'),
			'Hari'						=>	$base->getLang('Hari'),
			'Lama Rawat' 			=>	$base->getLang('Lama Rawat'),
			'Jumlah'					=>	$base->getLang('Jumlah'),
			'REPORT_PATIENT_FOOD_ORDER_LIST'	=>	$base->getLang('Laporan Daftar Pemesanan Makanan Pasien'),
			'SAVE_TO_EXCEL' 	=>	$save_to_excel,
			));
		
		/*-- SQL by dadan 2008-04-21 --*/
		$sql= "	SELECT * FROM (
						(SELECT  DISTINCT a.regpid,a.idmak,DATE(a.tanggal) AS tanggal,a.diagnosa,a.diet,a.doc_id,format_rm(c.pid) AS mrn
									 ,(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS patient_name
									 ,(CASE WHEN c.pid=0 THEN AGE(c.lahir_bebas) ELSE AGE(d.date_birth) END) AS patient_age
									 ,e.nama AS doctor_name, f.class_name||' '||f.room_prefix AS room
									 --,DATE(c.reg_date) AS reg_date
									 ,(DATE('".$date."')-DATE(c.reg_date)+1)::TEXT AS lama_rawat
									 ,'t' AS is_keluarga
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='1') OR (x.waktu_d IS NOT NULL AND x.waktu_d='1'))
																	 AND x.idmak=a.idmak),',','<br>') AS lunch
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='2') OR (x.waktu_d IS NOT NULL AND x.waktu_d='2'))
																	 AND x.idmak=a.idmak),',','<br>') AS dinner
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='3') OR (x.waktu_d IS NOT NULL AND x.waktu_d='3'))
																	 AND x.idmak=a.idmak),',','<br>') AS breakfast
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='4') OR (x.waktu_d IS NOT NULL AND x.waktu_d='4'))
																	 AND x.idmak=a.idmak),',','<br>') AS j10
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='5') OR (x.waktu_d IS NOT NULL AND x.waktu_d='5'))
																	 AND x.idmak=a.idmak),',','<br>') AS j15
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='6') OR (x.waktu_d IS NOT NULL AND x.waktu_d='6'))
																	 AND x.idmak=a.idmak),',','<br>') AS j21
						FROM   makanan a, regpatient c, person d, list_dokter e, vhotel_allbed f
						WHERE  a.regpid=c.regpid AND c.pid=d.pid AND a.doc_id=e.pid AND f.hbid=a.hbid
										AND COALESCE(a.is_family,'f')='f'
									 AND DATE(a.tanggal)='".$date."'
						ORDER BY a.idmak)
						UNION ALL
						(SELECT  DISTINCT a.regpid,a.idmak,DATE(a.tanggal) AS tanggal,a.diagnosa,a.diet,a.doc_id,format_rm(c.pid) AS mrn
									 ,'Kel. '||(CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS patient_name
									 ,(CASE WHEN c.pid=0 THEN AGE(c.lahir_bebas) ELSE AGE(d.date_birth) END) AS patient_age
									 ,'-' AS doctor_name
									 ,'-' AS room
									 --,DATE(c.reg_date) AS reg_date
									 ,'-' AS lama_rawat
									 ,'t' AS is_keluarga
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='1') OR (x.waktu_d IS NOT NULL AND x.waktu_d='1'))
																	 AND x.idmak=a.idmak),',','<br>') AS lunch
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='2') OR (x.waktu_d IS NOT NULL AND x.waktu_d='2'))
																	 AND x.idmak=a.idmak),',','<br>') AS dinner
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='3') OR (x.waktu_d IS NOT NULL AND x.waktu_d='3'))
																	 AND x.idmak=a.idmak),',','<br>') AS breakfast
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='4') OR (x.waktu_d IS NOT NULL AND x.waktu_d='4'))
																	 AND x.idmak=a.idmak),',','<br>') AS j10
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='5') OR (x.waktu_d IS NOT NULL AND x.waktu_d='5'))
																	 AND x.idmak=a.idmak),',','<br>') AS j15
									 ,replace((SELECT text_sum(z.name||' - '||y.nama) FROM makanan_d x, mst_menu y, mst_menu_cat z
														 WHERE y.mid=x.mid AND z.menu_cat_id=y.menu_cat_id
																	 AND ((x.waktu_d IS NULL AND y.waktu='6') OR (x.waktu_d IS NOT NULL AND x.waktu_d='6'))
																	 AND x.idmak=a.idmak),',','<br>') AS j21
						FROM   makanan a, regpatient c, person d
						WHERE  a.regpid=c.regpid AND c.pid=d.pid
									 AND COALESCE(a.is_family,'f')='t'
									 AND DATE(a.tanggal)='".$date."'
						ORDER BY a.idmak)
						)ax WHERE (ax.lunch<>'' OR ax.dinner<>'' OR ax.breakfast<>'' OR ax.j10<>'' OR ax.j15<>'' OR ax.j21<>'')
						ORDER BY ax.regpid,ax.idmak DESC";
		/*--------- customized SQL ---------*/
/*		$wherepat = "AND COALESCE(x.is_family,'f')='f'";
		$wherekel = "AND x.is_family='t'";
		$sql = sprintf($sql,"","f",$wherepat,$wherepat,$wherepat,$wherepat,$wherepat,$wherepat)
						."
						UNION ALL
						". sprintf($sql,"'Kel. '||","t",$wherekel,$wherekel,$wherekel,$wherekel,$wherekel,$wherekel);
						
		$sql = "SELECT * FROM (".$sql.")ax WHERE (ax.lunch<>'' OR ax.dinner<>'' OR ax.breakfast<>'' OR ax.j10<>'' OR ax.j15<>'' OR ax.j21<>'')
						ORDER BY ax.idmak DESC";
*/	  /*--------- END customized SQL ---------*/
		#echo $sql;
		$rs = $base->dbQuery($sql);
		/* TERA NAVBAR */
/*		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=konsul_gizi_menu3&cmd=report_dpmp".$add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'baris');
	  $maxnum = 20;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l 	= "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		$i=@intval($this->get_var('baris') * $maxnum);
*/	
		/* END TERA NAVBAR */
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));
		
		
		while(!$rs->EOF) 
		{	
			$arr_reg_date = explode("-",$rs->fields['reg_date']);
			#$umur = str_replace(array('days','day','mons','mon','years','year'),array('hari','hari','bulan','bulan','tahun','tahun'),$rs->fields['patient_age']);
			$tpl->assignDynamic('row',array(
						'VNO'				=>	++$no,
						'VROOM'			=>	$rs->fields['room'],
						'VNAMA'			=>	$rs->fields['patient_name'],
						#'VUMUR'			=>	$umur,
						'VUMUR'			=>	($rs->fields['is_keluarga']=='f')?$rs->fields['patient_age']:"-",
						'VDOCTOR'		=>	($rs->fields['is_keluarga']=='f')?$rs->fields['doctor_name']:"-",
						'VDIAGNOSA'	=>	($rs->fields['is_keluarga']=='f')?$rs->fields['diagnosa']:"-",
						'VDIET'			=>	($rs->fields['is_keluarga']=='f')?$rs->fields['diet']:"-",
						'VLAMA_R'			=>	($rs->fields['is_keluarga']=='f')?$rs->fields['lama_rawat']:"-",
						'VLUNCH'		=>	$rs->fields['lunch'],
						'VDINNER'		=>	$rs->fields['dinner'],
						'VBREAKFAST'=>	$rs->fields['breakfast'],
						'VJ10'			=>	$rs->fields['j10'],
						'VJ15'			=>	$rs->fields['j15'],
						'VJ21'				=>	$rs->fields['j21'],
			));
						
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}	
		$this->tpl=$tpl;
	}

	function sub_report_food_dokter_ok($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dept=$this->get_var('dept',0);
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_dokter_ok_row'.$row.'.xls');
			$tpl = $base->_get_tpl('report_food_dokter_ok_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
			$tpl=$base->_get_tpl('report_food_dokter_ok.html');
		
		
		$tpl->defineDynamicBlock('row');
	
	
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=konsul_gizi_menu6";
			$link_excel = "print2.php?mod=konsul_gizi_menu6";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));		
					
		
		
		$d = $this->get_var('d',date('d'));
	    $m = $this->get_var('m',date('m'));
	    $y = $this->get_var('y',date('Y'));
	    $d2= $this->get_var('d2',date('d'));
	    $m2= $this->get_var('m2',date('m'));
	    $y2= $this->get_var('y2',date('Y'));

		$start=$d."-".$m."-".$y;
		$end=$d2."-".$m2."-".$y2;
		
		$start2=$y."-".$m."-".$d;
		$end2=$y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		
		$tpl->assign(array(
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
				'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,	      		      		
				'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),	      		
    		));		
			
		
					
		$tpl->assign(array(
			'VPILIHAN'=>$dept2,
			'Perioda_Tanggal'=>$base->getLang('Periode Tanggal'),
			'Pilihan'=>$base->getLang('Pilihan'),
			'Sampai'=>$base->getLang('Sampai'),
			'Lihat'=>$base->getLang('Lihat'),
			'Makanan'=>$base->getLang('Makanan'),
			'Dokter'=>$base->getLang('dokter'),
			'REPORT_PERMINTAAN_DOKTER_OK'=>$base->getLang('Laporan Permintaan Dokter OK'),
			'Total'=>$base->getLang('Total'),
			'Tanggal'=>$base->getLang('Tanggal'),
			));
		
		
			
			$sql="SELECT a.tgl_order, c.name_real,AGE(c.date_birth) AS umur,
					(SELECT d.name_short
						FROM department d
						WHERE d.did = b.current_dept_nr) AS deptname,
					c.pid,
					b.dsid,
					b.regpid,b.current_bed_nr,
					a.hsl_pemeriksaan, a.tester_id
					FROM jangmed_order a
					LEFT JOIN regpatient b ON a.regpid=b.regpid
					LEFT JOIN person c ON b.pid=c.pid
					WHERE (b.is_discharged = 'f' OR b.is_discharged=NULL)
					AND (a.status='f' OR a.status=NULL)
					AND (c.is_dead='f' OR c.is_dead=NULL)
					AND (b.is_perjanjian='f' OR b.is_perjanjian=NULL)
					AND (b.is_discharged='f' OR b.is_discharged=NULL)
					AND date(a.tgl_order) BETWEEN '".$start2."' AND '".$end2."'
					AND a.did=(SELECT d.did  
									FROM department d 
									WHERE lower(d.dept_code)='gizi'  AND d.is_del <> 't')
					ORDER BY a.tgl_order DESC";	
					
			$sql = "SELECT a.idmak,
				a.tanggal,				
				a.idmak,
				a.is_served,
				a.is_billed,
				c.name_real,
				c.pid,
				e.nama,
				e.harga,
				d.jumlah,
				f.bdid,
				f.is_closed,
				mmc.name
			FROM makanan a
			LEFT join bill_doctor f on (f.idmak=a.idmak)
			LEFT join person c on (c.pid=a.doc_id)
			LEFT join makanan_d d on (d.idmak=a.idmak)
			LEFT join mst_menu e on (e.mid=d.mid)
			LEFT join mst_menu_cat mmc on (e.menu_cat_id=mmc.menu_cat_id)
			WHERE c.pid<0 and d.is_employee = 'TRUE'
			AND date(a.tanggal) BETWEEN '".$start2."' AND '".$end2."'
			ORDER BY c.name_real
		";
		
		//	echo ("<pre> $sql </pre>");
		
			$rs = $base->dbquery($sql);			
			
			//$rss= $base->db->Execute($sql);
			$count_row= $rs->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}
			
		
			$num =(@intval($this->Q['row']))*15;
			$no=1;
			
			while(!$rs->EOF)
			{		
				$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);

				$pid=$rs->fields['pid'];
				$tpl->assignDynamic('row',array(
						'VNO'			=>$no,
						'VTGL'		=>$d->dbtstamp2string($rs->fields['tanggal']), 
						'VNAMA'		=>$rs->fields['name_real'],
						'VDOCTOR'	=>$this->_get_doctor_name($base,$rs->fields['pid']),
						'VFOOD'		=>$rs->fields['name'] . ' - ' . $rs->fields['nama'],
						'VTOTAL'	=>$rs->fields['jumlah'],
				));
						
				$tpl->parseConcatDynamic('row');

				$no++;
				$rs->MoveNext();		
			}

				
		$this->tpl =& $tpl;			
	
	}/*}}}*/
	
	function sub_food_doctor_report($base){
		$tpl = &$base->_get_tpl("food_doctor_report.html");
		$tpl->defineDynamicBlock('row');
		
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	
		$start=$d."-".$m."-".$y;
		$end=$d2."-".$m2."-".$y2;
		
		$start2=$y."-".$m."-".$d;
		$end2=$y2."-".$m2."-".$d2;
        
		$this->info_rs($base, $tpl);
		$dp = new dateparse;
		$tpl->assign(array(
			'TITLE1'	=> 'LAPORAN ',
			//'TITLE2'  	=> 'BRAWIJAYA WOMEN AND CHILDREN HOSPITAL',
			'TITLE3'  	=> 'TANGGAL,'. $tgl,
			'Tampil'	=> $base->getLang('Tampil'),
			'BULAN'		=> $base->getLang('Bulan'),
		));
		$tpl->assign(array(
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
				'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,	      		      		
				'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),	      		
    		));
    		
    		$tpl->assign(array(
    			'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Sampai'=>$base->getLang('Sampai'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),			
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),			
			'Description'=>$base->getLang('Keterangan'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah Kartu'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),			
			'SID'=>MYSID,
		));
		
		$sql = "SELECT * FROM makanan";
		
		$this->tpl =& $tpl;
	}
	// ================== SUB MENU FOOD ORDER LIST ================ //
	
	function sub_manage_menu_sub_menu2(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        	$menus = array(
            	$base->getLang('Daftar Pesanan Dokter/Karyawan')    => '?mod=konsul_gizi_menu2&cmd=daftar_makan_dokper&' . MYSID,
            	$base->getLang('Billing Dokter')    => '?mod=konsul_gizi_menu2&cmd=billing&' . MYSID,
            	$base->getLang('Daftar Pesanan Pasien')    => '?mod=konsul_gizi_menu2&cmd=manage_patient_order&' . MYSID,
            	$base->getLang('Makanan Tambahan & Keluarga') => '?mod=konsul_gizi_menu2&cmd=manage_patient_order&fam=1&' .MYSID,
	    );

        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }
	
	function sub_manage_menu_sub_menu3(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        	$menus = array(
            	$base->getLang('Daftar Permintaan Makanan Pasien') => '?mod=konsul_gizi_menu3&cmd=report_dpmp&' . MYSID,
							$base->getLang('Daftar Makanan Pasien Dan Keluarga') => '?mod=konsul_gizi_menu3&cmd=report_patient_list&' . MYSID,
            	//$base->getLang('Daftar Makanan Tambahan Dan Keluarga Pasien')    => '?mod=konsul_gizi_menu2&cmd=billing&' . MYSID,
            	$base->getLang('Konsultasi Gizi')    => '?mod=konsul_gizi_menu3&cmd=report_konsultasi&' . MYSID,
            	$base->getLang('Permintaan Dokter OK')    => '?mod=konsul_gizi_menu3&cmd=report_food_dokter_ok&' . MYSID,
				//$base->getLang('Data Pasien MCU')    => '?mod=konsul_gizi_menu2&cmd=manage_patient_order&fam=1&' . MYSID,
			
	    );

        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }
	
	
	function _get_bed_name($base,$hcid)/*{{{*/
  	{	  		  		
  		if($hcid!=''){    			
      			$sql="SELECT (f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||','||h.bed_nr) as namabed 
            			FROM hotel_class f,hotel_room g,hotel_bed h 
            			WHERE f.hcid=g.hcid 
            			AND g.hrid=h.hrid 
            			AND h.hbid=$hcid";
            		$bed_name=$base->dbGetOne($sql);       			
    		}
    		else {
      			$bed_name='none';
    		}    
		return $bed_name;
  	}/*}}}*/
	
	function sub_manage_patient_order($base)/*{{{*///
	{		
		//$base->db->debug = true;
		
		$d = new dateparse;		
		$family 	= $this->get_var('fam');
		$tgl1   	= $this->get_var('tgl1',date('d-m-Y'));
     	$tgl2   	= $this->get_var('tgl2',date('d-m-Y'));	
		$pidx		= str_replace('-','',$this->get_var('rm'));
		$nma_pasien = $this->get_var('nma_pasien');
		$submit = $this->get_var('submit');
		//echo "$submit";
		$rm  = $pidx;
		
			$key_parse	= substr($rm,0,4);		
			if ($key_parse == "9000"){
				$rm	= substr($rm,4);	
			}
			
		$valid = array(
			"$rm",
		);
		if($family=='1'){
		 if ($pidx !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
					  die('<script language="javascript">
								alert(\''.$base->getLang('Pencarian berdasar RM tidak sesuai').'.\');
								window.location.replace(\'?mod=konsul_gizi_menu2&cmd=manage_patient_order&fam=1'.MYSID.'\');
							</script>');		  
				}
			}
		  }
		 }else {
		 	if ($pidx !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
					  die('<script language="javascript">
								alert(\''.$base->getLang('Pencarian berdasar RM tidak sesuai').'.\');
								window.location.replace(\'?mod=konsul_gizi_menu2&cmd=manage_patient_order&'.MYSID.'\');
							</script>');		  
				}
			}
		  }
		 }
		
		if($family==1)
		{	
			$tpl=$base->_get_tpl('family_food.html');
			if ($pidx!='')	{$sql_search .= "AND b.pid='$rm'";	}
			if ($nma_pasien!=''){	$sql_search.="AND (LOWER(a.name_real) LIKE '%%$nma_pasien%%') ";	}
			//if ($submit=='Search'){
				/*$sql = "SELECT 	distinct A.regpid,A.is_family,A.hbid,A.doc_id,A.hbid,A.is_family
								FROM 		makanan A, regpatient B 
								WHERE 	A.regpid=B.regpid  
												AND B.is_inpatient=TRUE			
												AND B.is_discharged='f' 
								GROUP BY A.regpid,A.is_family,A.hbid,A.doc_id,A.hbid,A.is_family order by a.regpid desc
								";
				$sql1= "SELECT	B.regpid,A.is_family,A.hbid,A.doc_id,A.hbid,A.is_family
								FROM 		regpatient B
												LEFT JOIN makanan A ON  A.regpid = B.regpid
								WHERE		B.is_inpatient=TRUE
												AND B.is_discharged='f'
								GROUP BY B.regpid,A.regpid, A.is_family,A.hbid,A.doc_id,A.hbid,A.is_family order by a.regpid desc
								";		*/
				$sql = "select b.regpid, a.name_real,b.no_reg from regpatient b, person a where a.pid = b.pid --and B.is_inpatient=TRUE 
				AND B.is_discharged='f' {$sql_search}";
			//}
		}
		else
		{			
			$tpl=$base->_get_tpl('patient_makanan_dok.html');
			if ($pidx!='')	{$sql_search .= "AND b.pid='$rm'";	}
			if ($nma_pasien!=''){	$sql_search.="AND (LOWER(c.name_real) LIKE '%%$nma_pasien%%') ";	}
/*			$sql="	SELECT 	distinct(A.regpid),A.is_family,A.hbid,A.doc_id,A.hbid,A.regpid,A.is_family,A.create_time,b.is_inpatient 
							FROM 		makanan A 
				 							INNER JOIN regpatient b ON b.regpid=A.regpid AND b.is_discharged='f' 
							WHERE 	A.regpid IS NOT NULL order by A.create_time desc";
*/	
		  $sql = "SELECT a.regpid, a.is_family, MAX(a.hbid) AS hbid, a.doc_id, b.is_inpatient, c.name_real, c.pid, b.no_reg
          FROM makanan a, regpatient b, person c
          WHERE 1 = 1 --DATE(a.tanggal) BETWEEN DATE('$tgl1') AND DATE ('$tgl2')
            AND b.regpid = a.regpid AND b.is_discharged = 'f' -- AND b.is_inpatient = 't'
            AND a.is_family IS NULL AND b.pid = c.pid $sql_search
          GROUP BY a.regpid, a.is_family, a.doc_id, b.is_inpatient, c.name_real, c.pid, b.no_reg
          ORDER BY a.regpid DESC";
		}		
		
		//print $sql;
		
		
		$tpl->assign('Sudah_Memesan' ,$base->getLAng('Sudah Memesan'));
		$tpl->defineDynamicBlock('row');
		
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
		$p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...		
		//$navbar = new TeraNavBar($base);
		
        	//$res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        	//$links = $navbar->getLinks('all', 'on');
        	$nav = '';
			$temp="";
		 if ($this->get_var('xls') == 'yes')
            {
              $res = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $res = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
			if ($res->EOF) 
       			$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
				$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
				loadclass('dateparse');
		
			$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
									
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			$noo =1;
			while(!$res->EOF)
			{			
				//print $noo . '<br>';												
				$regpid=$res->fields['regpid'];
				$pid=$res->fields['doc_id'];
				$hbid=$res->fields['hbid'];
				if($family==1)
				{	
					
					$sql_order2="SELECT a.mdid
							FROM makanan_d a, makanan b
							WHERE a.idmak=b.idmak
							AND b.regpid = ".$res->fields['regpid']."
							AND a.is_family=TRUE 
						";
						
						$rs_order2 = $base->dbGetOne($sql_order2);
						if($rs_order2!="")
							$ket_pasien="Sudah Pesan Makanan";
						else
							$ket_pasien="";
						
					
					
								
					#$family2="<a href='?mod=makanan&cmd=family_food_list&fam=1&doc_id=".$res->fields['doc_id']."&regpid=$regpid&pid=$pid&".MYSID."' onClick='popFullScreen(this.href);return false;'><img src='images/food_icon_large.jpg' border='0' height='25' width='25'></a>"."&nbsp;&nbsp;".$ket_pasien;				
					$family2="<a href='?mod=makanan&is_family=t&doc_id=".$res->fields['doc_id']."&regpid=$regpid&pid=$pid&".MYSID."' onClick='popFullScreen(this.href);return false;'><img src='images/icons/modules/gizi.png' align='middle'></a>"."&nbsp;&nbsp;".$ket_pasien;				
				}
				else
				{
					$family2="";			
				}				
				
				if($res->fields['is_family']!="t")
				{					
					// ================ BEGIN PENGECEKAN UMUR =================== //					
					$sql_p="SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umrp,TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,doctor_id FROM person INNER JOIN regpatient ON person.pid=regpatient.pid WHERE regpatient.regpid='$regpid'";
					$rs=$base->dbquery($sql_p);				
					$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umrp']))));			
					$umur = str_replace('mon','bln.',$umur);					
					// ================ END PENGECEKAN UMUR ==================== //
					
					
					// ================ BEGIN PENGECEKAN NAMA DOKTER ============ //					
					$sql_2="SELECT A.name_real,A.sex FROM person A INNER JOIN regpatient B ON A.pid=B.pid WHERE B.regpid='$regpid'";
					$record=$base->dbquery($sql_2);
					$nama_patient=$record->fields['name_real'];
					$sex=$record->fields['sex'];
						
					if($sex=='f')
						$gbr="<img src='images/female.gif' border='0' />";
					else
						$gbr="<img src='images/male.gif' border='0' />";	
												
					// ================ END PENGECEKAN NAMA DOKTER ==============//
					
					
					
					// ================ BEGIN CEK PID ==================== //					
					$sql_3="SELECT A.pid FROM regpatient A WHERE A.regpid='$regpid'";
					$pid=$base->dbGetOne($sql_3);					
					// ================ END CEK PID ====================== //
					
					
					// CEK WARD ROOM INFO
					if($this->_get_bed_name($base,$res->fields['hbid'])=="none")
					{
						$sql_4="SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid";
						$dept=$base->dbGetOne($sql_4);						
						switch($dept)
						{
							case '18' : 
									$ruang = "Pasien IGD";
									break;
							case '27' :
									$ruang = "Pasien MCU";
									break;
						}
						
					}
					else
					{
						//$base->db->debug=true;
						// =================== BEGIN RUANGAN SEKARANG =================== //
						$reg_pi=$res->fields['regpid'];
						$sql_2="SELECT current_bed_nr FROM regpatient WHERE regpid='$reg_pi'";
						$hbid_4=$base->dbGetOne($sql_2);
					
						
						$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid_4'";						
					$rg=$base->dbquery($sg);
				
					$ruang=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];				
					
					
						// BEFORE
						//$ruang = $this->_get_bed_name($base,$res->fields['hbid']);
					}
						
					
						$sqlr="SELECT    (SELECT f.class_name||', '||g.room_prefix||', '||h.bed_prefix FROM hotel_class f, hotel_room g, hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a, person c
            WHERE a.regpid='$regpid' AND a.pid=c.pid";
						$ward_name= $base->dbGetOne($sqlr);
										
					//	$ruang = $this->_get_bed_name($base,$res->fields['hbid']);
					
					
					// ====================== BEGIN PEWARNAAN ====================== //					
					if($family!=1)
					{
						$sql_5="SELECT A.id_mak FROM histori_food A WHERE A.regpid='$regpid'";
						$rs_=$base->dbGetOne($sql_5);
					
						$sql_6="SELECT max(A.idmak) FROM makanan A WHERE A.regpid='$regpid' AND (A.is_family IS NULL OR A.is_family='f')";
						$rs_2=$base->dbGetOne($sql_6);
						
						if($rs_<>$rs_2)
							$bg_color="punk";
						else
							$bg_color="";						
					}
					// ====================== END PEWARNAAN ======================= //
					
					// CEK FAMILY YANG UDA ORDER MAKANAN
					if($family==1)
					{									
						//$base->db->debug = true;	
						$sql_order="SELECT a.mdid
							FROM makanan_d a, makanan b
							WHERE a.idmak=b.idmak
							AND b.regpid = ".$res->fields['regpid']."
							AND a.is_family=TRUE
						";
						
						$rs_order = $base->dbGetOne($sql_order);
						if($rs_order!="")
							$bg_color="punk";
						else
							$bg_color="";
					}
					
					if($res->fields['is_inpatient']=='t') 
					{		
						// $soap = "<a href='print.php?mod=patient_ops&cmd=select_catper_bar&pid=".$res->fields['pid']."&regpid=".$res->fields['regpid']."&".MYSID."' title='SOAP' onClick='popFullScreen(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
						$soap = "<a href='index5.php#m/patient/patient_notes/?pid=".$res->fields['pid']."&regnum=".$res->fields['no_reg']."&regpid=".$res->fields['regpid']."&tab=tabSOAP&".MYSID."' title='SOAP' onClick='window.parent.location.replace(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
					}				
					elseif($res->fields['is_inpatient']=='f') 
					{
						// $soap = "<a href='print.php?mod=patient_ops&cmd=select_diagnosa&pid=".$res->fields['pid']."&dsid=".$res->fields['pid']."&regpid=".$res->fields['regpid']."&".MYSID."' title='SOAP' onClick='popFullScreen(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
						$soap = "<a href='index5.php#m/patient/patient_notes/?pid=".$res->fields['pid']."&regnum=".$res->fields['no_reg']."&regpid=".$res->fields['regpid']."&tab=tabSOAP&".MYSID."' title='SOAP' onClick='window.parent.location.replace(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
					} else
						$soap = '';
					
					$tpl->assignDynamic('row',array(
						'VNO'=>++$no,						
						'VIDMAK'=>$res->fields['idmak'],
						'DATE'=>$d->dbtstamp2string(substr($res->fields['tanggal'],0,10)),
						'JAM' =>substr($res->fields['tanggal'],11,5),
						'VNOMENU'=>'MKN'.str_pad((intval($rs->fields['idmak'])+1),6,'0',STR_PAD_LEFT),
						'VDOKTER'=>$this->_get_doctor_name($base,$res->fields['doc_id']),
						'VNOREG'=>$this->get_medical_record_id($pid),
						'VREGPID'=>$regpid,
						'VDOCID'=>$res->fields['doc_id'],
						'VPID'=>$pid,
						'VRUANG'=>(empty($ward_name))?'-':$ward_name,
						'VUMUR'=>$umur,
						'BGCOLOR'=>$bg_color,
						'VNAMA_PATIENT'=>$nama_patient,
						'VNAMA_PATIENT2' => ($family==1)?$nama_patient:"<a href='?mod=makanan&id_mak_var=".$rs_2."&doc_id=".$res->fields['doc_id']."&regpid=$regpid&pid=$pid&".MYSID."' onClick='popFullScreen(this.href);return false;' >".$gbr."&nbsp;&nbsp;".$nama_patient."</a>",
						//'VNAMA_PATIENT2'=>$nama_patient,
						'FAMILY' => $family2,
						'SOAP'	=> $soap,
						
						//'GBR_'=>$gbr,
						'SID'=>MYSID,
					));
					
					//$noo++;
					//$no++;
				}	
				
				//$no++;								
				$tpl->parseConcatDynamic('row');
				$temp = $res->fields['regpid'];				
				$ruang ="";
		        $res->moveNext();
			}
		/*}
		//}
		else {
			$tpl->assign('row',"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>");
			$tpl->assign('PREVNEXT',"");
		}	*/
		
		
			
		$tpl->assign(array(
				'NO'			=>$base->getLang('No'),
				'nm_pasien'		=>$base->getLang('Nama Pasien'),
				'tgl_akhir'		=>$base->getLang('Periode Akhir'),
				'tgl_awal'		=>$base->getLang('Periode Awal'),
				'VTGL_LHR'		=>$rs->fields['tgl_lhr'],
				'vtgl1'         => $tgl1,
            	'vtgl2'         => $tgl2,
				'RM'	        => $rm,	
				'NM_PASIEN'	    => $nma_pasien,	
				'SID'			=> MYSID,
				'No.Rekam_Medis'=>$base->getLang('No. Rekam Medis'),
				'Nama Pasien'	=>$base->getLang('Nama Pasien'),
				'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
				'List Makanan Pasien'=>$base->getLang('List Makanan Pasien'),
				'Family Order Food'=>$base->getLang('Pemesanan Makanan Untuk Keluarga'),
				
				'DOKTER'		=>$base->getLang('dokter'),
				'RUANGAN'		=>$base->getLang('ruangan'),
				'Menu Baru'		=>$base->getLang('menu baru'),
				'Keterangan'	=>$base->getLang('Keterangan'),
				'Pesan Makanan'	=>$base->getLang('Pesan Makanan'),	
				'Umur'			=>$base->getLang('Umur'),			
						));

		//$tpl->assign('PREVNEXT', $nav);
		$this->tpl=$tpl;
	
	}/*}}}*/

	// ================== SUB MENU FOOD ======================= //
	function sub_manage_menu_sub_menu(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        $menus = array(
            $base->getLang('Daftar Menu')             => '?mod=konsul_gizi_menu&cmd=manage_menu_list&' . MYSID,
						$base->getLang('Tambah Kategori Menu')	  => '?mod=konsul_gizi_menu&cmd=manage_kategori_act_add&' .MYSID,
            $base->getLang('Tambah Menu')             => '?mod=konsul_gizi_menu&cmd=manage_menu_act_add&' .MYSID,
            $base->getLang('Menu yang Telah Dihapus') => '?mod=konsul_gizi_menu&cmd=manage_menu_list_deleted&' . MYSID,
	    );

        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }
	
	
	function sub_manage_kategori_act_add($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('konsul_menu_kategori_add.html');
		$kategori=$this->get_var('kategori');
		$tpl ->defineDynamicBlock('row');
		$tmp=$this->get_var('tmp','');
		$tmp2=$this->get_var('tmp2','');
		$menu_cat_id=$this->get_var('menu_cat_id');
		//echo "$tmp";
		//die($kategori);
		if($base->db->debug){
			echo "<h1># DEBUG :: sub_manage_kategori_act_add # konsul_menu_kategori_add.html </h1>";
			print_r($tmp);
			print_r($tmp2);
		}	
			
		if($tmp2=='del')
		{
			$sq="UPDATE mst_menu_cat SET is_del='t' WHERE mst_menu_cat.menu_cat_id='$menu_cat_id'";
			$rs=$base->dbquery($sq);
			$tm='Tambah';
			$tpl->assign('VKATEGORI','');
		}
	
		if($tmp2=='edit')
		{
			if($base->db->debug) echo "# DEBUG :: EDIT ";	
			$tm='Edit';
			$tpl->assign(array(
				'add'=>'edit',
				'none'=>'none',
				'tmp'=>'edit',
				));
			
			$st="SELECT name FROM mst_menu_cat WHERE menu_cat_id='$menu_cat_id'";
			$nama_kat=$base->dbGetOne($st);
			if($base->db->debug) echo " name : ".$nama_kat;
			$tpl->assign(array(
				'VKATEGORI'	=>$nama_kat,
				'vedit'    	=>$menu_cat_id,
				'tmp2'		=>'',
				'temp_edit'	=>$menu_cat_id,
				));
		}
	
		if($tmp=='edit')
		{
			//$base->db->debug=true;
			$temp_edit=$this->get_var('temp_edit');
			
			
			$create_id=$_SESSION['userdata']->pid;
			$modify_id=$_SESSION['userdata']->pid;
						
			$sq="UPDATE mst_menu_cat SET name='$kategori',create_id='$create_id',modify_id='$modify_id',modify_time=now() WHERE menu_cat_id='$temp_edit'";
			$rs=$base->dbquery($sq);
			
			$tpl->assign('tmp','edit');	
			//die();
		}
		
		
		if($tmp2=='')
		{
			$tm='Tambah';
			$tpl->assign('add','add');	
			$tpl->assign('VKATEGORI','');	
		}
		
		
		// ----------- TAMBAH DATA	
		if($tmp=='add')
		{
			$record=array();
			$record['name']=$kategori;
			$record['create_id']=$_SESSION['userdata']->pid;
			
			$tm='Tambah';
			
			$sql	 = "SELECT * FROM mst_menu_cat WHERE menu_cat_id = -1";
			$rs		 = $base->dbquery($sql);
			$sql_reg = $base->db->getInsertSql($rs,$record);

			$ok = $base->dbquery($sql_reg);
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();

			if($ok)
				$base->db->commitTrans();	
			else	
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();
			}
			
			$tpl->assign('add','add');
			$tpl->assign('VKATEGORI','');
		}
		
		if ($tmp=='cari'){
			if ($kategori !='') $sql_search	.= " AND (LOWER(a.name) LIKE '%%{$kategori}%%')";	
		}
	
		$sql="SELECT A.name,A.menu_cat_id FROM mst_menu_cat A WHERE A.is_del='f' {$sql_search} ORDER BY A.menu_cat_id";
		//$rs=$base->dbquery($sql);
		//echo "<pre>$sql</pre>";
		
		// $tpl->assign(array(
		// 		'VKATEGORI'	=>$kategori,
		// ));
			
		//$rss= $base->db->Execute($sql);
		//$count_row= $rs->RecordCount();
			if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
			$p = new TeraNavbar($base,'row');
            $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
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
			
		$first = true;
		$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
		loadclass('dateparse');
		
		$no=1*$arr['row']*$base->kcfg['maxnum'];
		//$no=1;
		$idx=0;
		while(!$rs->EOF)
		{
		
			$ket="<a href=?mod=konsul_gizi_menu&cmd=manage_kategori_act_add&tmp2=del&menu_cat_id=".$rs->fields['menu_cat_id']."&{SID}>".$base->getLang('Hapus')."</a>";
			
			$ket2="<a href=?mod=konsul_gizi_menu&cmd=manage_kategori_act_add&tmp2=edit&menu_cat_id=".$rs->fields['menu_cat_id']."&{SID}>".$base->getLang('Edit')."</a>";
			
			$tpl->assignDynamic('row',array(
				'NO'=>++$no,
				'KATEGORI_MENU'=>$rs->fields['name'],
				'FUNGSI'=>$ket,	
				'FUNGSI2'=>$ket2,
				'idx'=>$idx,
				'v_cat_id'=>$rs->fields['menu_cat_id'],
					));
					
			
			$tpl->parseConcatDynamic('row');
			
			//$no+=1;
			$idx++;
			$rs->MoveNext();
		}
		
		
		$tpl->assign(array(
			'TAMBAH'=>$base->getLang($tm),
			'DATA_KATEGORI_MENU'=>$base->getLang('DATA KATEGORI MENU'),
			'DATA_KATEGORI'=>$base->getLang('Data Kategori'),
			'KATEGORI_MENU'=>$base->getLang('Nama Kategori Menu'),
			'Simpan'=>$base->getLang('Cari'),
			'Batal'=>$base->getLang('Batal'),
			'VKATEGORI_MENU'=>$kategori,
			'FUNGSI'=>$base->getLang('Fungsi'),
			'SID'=>MYSID,
			
			));
		
		$this->tpl=$tpl;
		
	}/*}}}*/

	function sub_ajax_update_katmenu($base)/*{{{*/
	{
			
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$success = false;
		$message = "Error Not defined!";
		$sname	    = $this->get_var('name');
		$smenu_cat_id	= $this->get_var('menu_cat_id');
		$create_id=$_SESSION['userdata']->pid;
		$modify_id=$_SESSION['userdata']->pid;
	
		
		if($base->db->debug){
			echo "<h1>sub_ajax_update_katmenu</h1>";
			echo "<pre>";
			print_r($sname);
			print_r($smenu_cat_id);
			echo "</pre>";
		}

		$base->db->beginTrans();
   		if($sname=='' &&$smenu_cat_id==''  ){
   			$ok = false;
   		}else{
   			$sql ="UPDATE mst_menu_cat SET name='$sname',create_id='$create_id',modify_id='$modify_id',modify_time=now() WHERE menu_cat_id='$smenu_cat_id' ";
			$ok = $base->db->Execute($sql);
   		}

		
		if($base->db->debug OR !$ok)
        {
            $base->db->rollBackTrans();
            $success = true;
            $message = "DEBUG :: mst_menu_cat ";
        }
        if(!$ok){
           $message = "Transaksi Gagal !";
           $success = false;
           $base->db->rollBackTrans(); 
        
        }else{
          $message = "Transaksi Berhasil";
          $success = true;
          $base->db->commitTrans();
        
        }
		$result = array(
			'success'=>$success,
			'message'=>$message,
			);
		echo json_encode($result);
		die();
	}/*}}}*/
	
    function sub_list_pesan($base)/*{{{*/
		{
			//$base->db->debug = true;
			$tpl = $base->_get_tpl('konsul_gizi_list.html');
			$no_reg = $this->get_var('no_reg');
			if($this->get_var('nm_rm') != '')
			{
				$no_id = substr($this->get_var('nm_rm'),0,-9);
				if($no_id == '9000')
				{
					$rm_pas = substr($this->get_var('nm_rm'),-9);
				}
				else
				{
					$rm_pas = $this->get_var('nm_rm');
				}
			}
			$pid = preg_replace("/\D/","",$rm_pas);			
			$name_real =strtolower(trim($this->get_var('name_real')));
			$stgl_order = $this->get_var('stanggal_order',date('d-m-Y'));
			$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
			$tpl ->defineDynamicBlock('row');
			
			$tpl->assign(array(
				'TITLE_LIST_ORDER' =>$base->getLang('List Order Konsultasi Gizi'),
				'NO'				=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.RM'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NM_PASIEN'	=>$base->getLang('Nama Pasien'),
				'NO'	=>$base->getLang('No.'),
				'JNS_PASIEN'	=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER' =>$base->getLang('Tgl.Order'),
				'Penjamin'=>$base->getLang('penjamin'),
				'REFER'		=>	$base->getLang('User'),
				'AHLIGIZI'		=>	$base->getLang('Ahli Gizi'),
				'STATUS'			=>  $base->getLang('Status'),
				'VCARI_RM'		=> $this->get_var('nm_rm'),
				'VCARI_NAMA'	=> $this->get_var('name_real'),
				'SCARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
				'ECARI_TANGGAL'		=> $base->getLang('s/d'),
				'CARI_RM'		=>$base->getLang('No.Rekam Medis'),
				'CARI_NAMA'		=>$base->getLang('Nama Pasien'),
				'FIND'			=>$base->getLang('Cari'),
				'VSCARI_TANGGAL'		=> $stgl_order,
				'VECARI_TANGGAL'		=> $etgl_order,
				//'EDIT'			=>$base->getLang('Isi Diagnosa'),
				'SID'					=>MYSID
				));

			//$base->db->debug = true;
			
			/* DITUTUP OLEH YADHILHO!
			$sql = "SELECT *, 
					(SELECT d.name_short 
						FROM department d 
						WHERE d.did = b.current_dept_nr) AS deptname, 
					c.ifirm_id,
					c.pid,
					b.dsid,
					b.regpid,b.current_bed_nr
				FROM jangmed_order a,regpatient b,person c 
               			WHERE a.regpid=b.regpid 
               			AND b.pid=c.pid 
               			AND b.is_discharged = 'f' OR b.is_discharged=NULL
               			AND a.status='f' OR a.status=NULL
               			AND c.is_dead='f' OR c.is_dead=NULL
               			AND b.is_perjanjian='f' OR b.is_perjanjian=NULL
               			AND b.is_discharged='f' OR b.is_discharged=NULL
               			AND a.did=(SELECT d.did  
                        		FROM department d 
                        		WHERE lower(d.dept_code)='gizi') 
              			 	ORDER BY a.tgl_order DESC";  
						
					
							
							
			$sql3="SELECT * FROM (SELECT a.tgl_order AS tgl_order,a.jmid AS jmid,
       a.regpid AS regpid,a.did AS did,
       b.is_inpatient AS is_inpatient,
       (SELECT d.name_short	FROM department d
       WHERE d.did = b.current_dept_nr) AS deptname,
       c.ifirm_id AS ifirm_id,c.pid AS pid,
       c.name_real AS name_real,
       c.name_marga AS name_marga,b.nama_bebas AS nama_bebas,
       b.dsid AS dsid,
	   b.current_bed_nr AS current_bed_nr,c.sex AS sex
FROM jangmed_order a,regpatient b,person c
             			WHERE a.regpid=b.regpid
               			AND b.pid=c.pid
               			AND b.is_discharged = 'f' OR b.is_discharged=NULL
               			AND a.status='f' OR a.status=NULL
               			AND c.is_dead='f' OR c.is_dead=NULL
               			AND b.is_perjanjian='f' OR b.is_perjanjian=NULL
               			AND b.is_discharged='f' OR b.is_discharged=NULL
               			AND a.did=(SELECT d.did
                        		FROM department d
                        		WHERE lower(d.dept_code)='gizi')              			 	
UNION ALL

SELECT  A.konsul_date AS tgl_order,0 AS jmid,A.regpid AS regpid,0 AS did,
        B.is_inpatient AS is_inpatient,
        'Konsul Gizi' AS deptname,C.ifirm_id AS ifirm_id,C.pid AS pid,
        C.name_real AS name_real,C.name_marga AS name_marga,
		B.nama_bebas AS nama_bebas,
        B.dsid AS dsid,B.current_bed_nr AS current_bed_nr,C.sex AS sex
        FROM  order_konsul A
          INNER JOIN regpatient B on A.regpid=B.regpid
          INNER JOIN person C ON B.pid=C.pid
          WHERE B.current_dept_nr='61'
          AND B.is_perjanjian='f' OR B.is_perjanjian=NULL
          AND B.is_discharged='f' OR B.is_discharged=NULL
          AND C.is_dead='f' OR C.is_dead=NULL) AS XY ORDER BY XY.tgl_order DESC";*/
				
			//diganti ama dibawah!!	
			$sql = "
			SELECT a.tester_id,b.nama_bebas, c.name_real, c.name_marga, a.jmid, b.is_inpatient, a.tgl_order, c.sex,
					(SELECT d.name_short
						FROM department d
						WHERE d.did = b.current_dept_nr) AS deptname,
					coalesce(c.ifirm_id,0) as ifirm_id,
					c.pid,
					b.dsid,
					b.regpid,b.current_bed_nr, a.create_id,a.is_finished
					,a.notes
				FROM jangmed_order a 
                LEFT JOIN regpatient b ON a.regpid=b.regpid
                LEFT JOIN person c ON b.pid=c.pid
               			WHERE 
               			(b.is_discharged = 'f' OR b.is_discharged IS NULL) AND 
						(a.status='f' OR a.status IS NULL)
               			AND (c.is_dead='f' OR c.is_dead IS NULL)
               			AND (b.is_perjanjian='f' OR b.is_perjanjian IS NULL)
               			--AND b.is_discharged='f' OR b.is_discharged=NULL
               			AND a.did=(SELECT d.did
                        		FROM department d
                        		WHERE lower(d.dept_code)='gizi' AND is_del <> 't')
              			 	";
		 
			$rs = $base->dbquery($sql);			
			
			if ($pid != '')$sql .= " AND c.pid = '{$pid}'";
			if ($name_real != '')$sql .= " AND (LOWER(c.name_real) LIKE '%%{$name_real}%%') ";
			if (($stgl_order != '') and ($etgl_order != '')) $sql.= " AND DATE(a.tgl_order) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
			
			$sql .= " ORDER BY a.tgl_order DESC";
			//echo ("<pre> $sql </pre>");
			//$rss= $base->db->Execute($sql);
			$count_row= $rs->RecordCount();
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}
			
		
			$num =(@intval($this->Q['row']))*15;
			$no=1;
				$bgcolor="#EEEEEE";
			while(!$rs->EOF)
			{
				if($rs->fields['is_finished'] == 't')
				{
					$status = '<i>'.$base->getLang('Selesai').'</i>';
				}
				else
				{
					$status = '<i>'.$base->getLang('Belum Selesai').'</i>';
				}
				
				$vnama_pasien = (@intval($rs->fields['pid'])==0) ? (empty($rs->fields['nama_bebas'])?$rs->fields['name_real']:$rs->fields['nama_bebas']) : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
				$img = "<a href=\"\" onClick=\"NewWindow('?mod=konsul_gizi1&cmd=discharged&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID."','keluar','500','300','yes');return false;\"><img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\"></a>";
					
				
		                $sql_diag = 'SELECT diagnosa, jmid ' .
		                            'FROM jangmed_order a '.
		                            "WHERE regpid = {$rs->fields['regpid']} AND ".
		                               'a.did=(SELECT c.did '.
		                                      'FROM department c '.
		                                      "WHERE c.dept_code='gizi'  AND c.is_del <> 't') " .
		                            'ORDER BY tgl_selesai';
		
		                $imgnotify = '';
		                $rs_diag = $base->dbQuery($sql_diag);
		      
					$pesan2 = $pesan = '&nbsp;';    
					
					//set default value adalah menampilkan tombol untuk mengisi formnya    
					$pesan2 = "<a href=\"#\" title='Insert Consultation Diagnose' onClick=\"NewWindow('?mod=nutrient_order&cmd=fill_diagnosa&jmid=".$rs->fields['jmid']."&tester_id=".$rs->fields['tester_id']."&mode=edit&".MYSID."','pop_reply',850,650,'yes');return false;\">
							<img src=\"images/icon/tindakan.gif\" alt=\"Lihat Catatan Pemesanan\" width='16' height='16' border='0' align='absmiddle'>
						</a>";
	
		      while ($row = $rs_diag->fetchRow()) 
					{
						if (trim($row['diagnosa']) != '') 
						{
								$pesan = '<a href="" ' .sprintf('onClick="NewWindow(\'?mod=konsul_gizi1&cmd=list_hasil&regpid=%d&%s\',\'kamar\',\'600\',\'400\',\'yes\');' .'return false;"', $rs->fields['regpid'], MYSID) .'>'.'<img src="images/icon/data_medis.gif" alt="Lihat Catatan Pemesanan" width="16" height="16" border="0" align="absmiddle"></a>&nbsp;&nbsp;&nbsp;';
								$pesan2 = "<a href=\"#\" title='Patient Consultation Diagnose' onClick=\"NewWindow('?mod=nutrient_order_nomenu&cmd=answer_diagnosa&jmid=".$rs->fields['jmid']."&tester_id=".$rs->fields['tester_id']."&mode=edit&".MYSID."','pop_reply',850,650,'yes');return false;\">
										<img src=\"images/icon/data_medis.gif\" alt=\"Lihat Catatan Pemesanan\" width='16' height='16' border='0' align='absmiddle'>
									</a>";

								// di omni, tombol ini di hidden
								// $pesan2 = "";
								break;
						}
					}
			
				if($rs->fields['is_inpatient']=='t' && $rs->fields['jmid'] != '') 
				{		
					// $soap = "<a href='print.php?mod=patient_ops&cmd=select_catper_bar&popup=t&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."' title='SOAP' onClick='popFullScreen(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
					$soap = "<a href='index5.php#m/patient/patient_notes/?pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&tab=tabSOAP&".MYSID."' title='SOAP' onClick='window.parent.location.replace(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
				}				
				elseif($rs->fields['is_inpatient']=='f' && $rs->fields['jmid'] != '') 
				{
					// $soap = "<a href='print.php?mod=soap_bar_outpatient&page=soap&popup=t&pid=".$rs->fields['pid']."&dsid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID."' title='SOAP' onClick='popFullScreen(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
					$soap = "<a href='index5.php#m/patient/patient_notes/?pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&tab=tabSOAP&".MYSID."' title='SOAP' onClick='window.parent.location.replace(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt=\"Progress Note\" border=0 align='absmiddle'></a>";
				} else
					$soap = '';
				
				
				if($rs->fields['is_inpatient']=='t')
				{
					$hbid=$rs->fields['current_bed_nr'];
				
					// =================== BEGIN RUANGAN SEKARANG =================== //
				
					$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid'";
				
					$rg=$base->dbquery($sg);
				
					$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			
					$end_1=$base->getlang('Rawat Inap'). " [".$vroom_now."] ";
					// ================== END RUANGAN SEKARANG ====================== //
				
				}
								
	/*									                        	$pesan2 = "<a href=\"#\" onClick=\"NewWindow('?mod=nutrient_order&cmd=answer_diagnosa&jmid=".$rs->fields['jmid']."&mode=edit&".MYSID."','pop_reply',850,650,'yes');return false;\">
		                        			<img src=\"images/icon/data_medis.gif\" alt=\"Lihat Catatan Pemesanan\" width='16' height='16' border='0' align='absmiddle'>
		                        		</a>";*/
						
					$name_user = $base->dbgetone("select name_real FROM person WHERE pid =".$rs->fields['create_id']);

         $tpl->assignDynamic('row',array(
	          			'VPEN'  	 => ($rs->fields['ifirm_id']=='0')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
						'VNO'		 => $no+$num,
						'VNO_RM' 	 =>$this->get_medical_record_id($rs->fields['pid']),
						'VNM_PASIEN' => "<a href=?mod=patient_select&cmd=view_detail&page=gizi&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID.">".$vnama_pasien."</a>",
						'VPID'		 => $rs->fields['pid'],
						'VTGL_ORDER' =>	$d->dbtstamp2string($rs->fields['tgl_order']),
						'VSEX' 		 =>	$this->get_sex_image($rs->fields['sex']),
						'VREGPID' 	 =>	$rs->fields['regpid'],
						'VJNS_PASIEN'=> $rs->fields['is_inpatient']=='t' ?$end_1 :$base->getlang('Rawat Jalan')." [{$rs->fields['deptname']}]",
						'BGCOLOR'	 =>$bgcolor,
						'PRINT'		 =>'<img border="0" align="absmiddle" alt="Print hasil konsul" src="images/print.gif" onclick="NewWindow(\'print.php?mod=nutrient_order_print&cmd=print_hasil&jmid='.$rs->fields['jmid'].'&'.MYSID.'\',\'print_konsul_gizi_pop\',800,600,\'yes\');return false();">',//$img,
						'IMGNOTIFY2' => $pesan2,
						'SOAP'		 => $soap,					
						'VREFER'	=> $name_user,//$this->_get_doctor_name($base,$rs->fields['create_id']),
						'VSTATUS'	=> 	$status,
						'VAHLIGIZI'	=>$this->_get_doctor_name($base,$rs->fields['tester_id']),
						'CAT_KLINIS'	=>$rs->fields['notes'],
							));
							
							
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
			
			$this->tpl =& $tpl;
			
		}/*}}}*/


function sub_list_hasil($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $regpid = @intval($regpid);
    $tpl = $base->_get_tpl('or_list_kg.html');
		$tpl->defineDynamicBlock('row');

		$nama=$base->dbGetOne("SELECT a.name_real FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'")." ".$base->dbGetOne("SELECT a.name_marga as name FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'");

		$tpl->assign(array(
				'LIST'		=>$base->getLang('List Konsultasi Gizi'),
				'NO'						=>$base->getLang('No'),
				'TGL'						=>$base->getLang('Tanggal'),
				'WAKTU'					=>$base->getLang('jam'),
				'No.Registrasi'	=>$base->getLang('no registrasi'),
				'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
				'Nama Pasien'	=>$base->getLang('nama pasien'),
				'DIAGNOSA'			=>$base->getLang('DIAGNOSA AWAL'),
				'LAP'						=>$base->getLang('Laporan'),
				'ADDNEW'				=>$base->getLang('Order Baru'),
				'CLOSE'					=>$base->getLang('Tutup'),
				'VRM'						=>$this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'")),
				'VREG'					=>$this->get_admit_id($regpid),
				'VNAME'					=>$nama,
				'REGPID'				=>$regpid,
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID
				));

			$sql="SELECT a.*,to_char(tgl_order,'HH24:MI') as jam,to_char(tgl_order,'YYYY-MM-dd') as tgl FROM jangmed_order a WHERE a.regpid='$regpid' AND a.did=(select did from department where dept_code='gizi' AND is_del <> 't') ORDER BY a.tgl_order ASC ";
			$rs = $base->dbquery($sql);

			//$rss= $base->db->Execute($sql);
			$count_row= $rs->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "".$base->getLang('Tidak ada data')." !";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KET' => $kosong
								));
			}
			else
			{
				$tpl->assign('KET','');
				$d = new DateParse;
			}
			$num =(@intval($this->Q['row']))*15;
			$no=1;

			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
							'VNO'				=> $no+$num,
							'VTGL'			=> $rs->fields['tgl'],
							'VWAKTU'		=> $rs->fields['jam'],
							'VDIAGNOSA'	=> $rs->fields['diagnosa'],
							'JMID'			=> $rs->fields['jmid'],
							'VLAP'			=> $rs->fields['status']=='t'?'Lihat Hasil':'Input',
							'CMD'				=> 'diagnosa',
							));
			$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
		 $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_gizi($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('real_order_kg.html');
    $d = new DateParse();
	 
	 $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
   // $regpid = @intval($regpid);
    
		$nama=$base->dbGetOne("SELECT a.name_real FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'")." ".$base->dbGetOne("SELECT a.name_marga as name FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'");

		$tpl->assign(array(
				'TITLE'					=>$base->getLang('Order Konsultasi Gizi'),
				'TITLE_P'				=>$base->getLang('Registrasi Konsultasi Gizi'),
				'VTGL'					=>$base->getLang(date("F d Y")),
				'VNORM'					=>$this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'")),
				'VREGPID'				=>$this->get_admit_id($regpid),
				'VNM'						=>$nama,
				'REGPID'				=>$regpid,
				'Diagnosa Klinik'		=>$base->getLang('Diagnosa Klinik'),
				'No.Rekam_Medis'		=>$base->getLang('no. rekam medis'),
				'Nama'					=>$base->getLang('nama'),
				'No.Registrasi'			=>$base->getLang('no registrasi'),
				'Tanggal'				=>$base->getLang('tanggal'),
				'Tutup'					=>$base->getLang('tutup'),
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID
				));
		
	$this->tpl = $tpl;
	}/*}}}*/
	
  function sub_act_add($base)//add rawat patient jalan/*{{{*/
  {
	  $d = new DateParse();
		$regpid = $this->get_var('regpid');
		$pid		= $this->get_var('pid');
	  $rec['regpid']					=$regpid;
		$rec['status']					='f';
		$rec['did']							=$base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'  AND is_del <> 't'");
		$rec['diagnosa']				=$this->get_var('cat');
		
			$sql			= "select * from jangmed_order where jmid = -1";
			$rs				= $base->dbquery($sql);
			$sql_reg	= $base->db->getInsertSql($rs,$rec);

		$ok = $base->dbquery($sql_reg);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		if($ok)
			{
				$base->db->commitTrans();
			}	else	{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=konsul_gizi1&tipe=6&cmd=add_gizi&regpid=".$regpid."&pid=".$pid."\");</script>");
			}
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi1&cmd=list_hasil&regpid=$regpid&pid=$pid&".MYSID."');</script>");
	}/*}}}*/


	function sub_diagnosa($base){/*{{{*/

		$regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		//die($pid);
		$tpl = $base->_get_tpl('gizi_laporan_entry.html');		
		$d = new DateParse();
		$tpl->defineDynamicBlock('row');
		
		// disable page form
    if(($regpid<$base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!='0'))
    {
      $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
    }
    else
    {
      $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
    }
    $sql = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.jmid,
                    d.name_real,d.name_marga,d.sex,a.tgl_order,a.tgl_selesai,a.diagnosa,c.is_inpatient,
                    c.doctor_id AS doctor_rain,c.current_bed_nr,c.referrer_dr,c.referrer_internal_dr,
                    c.referrer_name,a.hsl_pemeriksaan
                    FROM jangmed_order a,regpatient c,person d
                    WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.regpid='$regpid'";
    //$sql = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";

    $rs = $base->dbquery($sql);
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
        if($rs->fields['referrer_dr']=='Dokter BMC')
        {
          $dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
        }
        elseif($rs->fields['referrer_dr']=='Dari Luar')
        {
         $dr_peminta = $rs->fields['referrer_name'];
        }
        else
        {
         $dr_peminta = $rs->fields['referrer_dr'];
         $ruang = "Rawat Jalan";
        }
      }
		////$sql_dr = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
		////$rs_dr = $base->dbquery($sql_dr);

  $tpl->assign('TITLE', $base->getLang('CATATAN HASIL PEMERIKSAAN KONSULTASI GIZI') );
  $tpl->assign('NO_REG', $base->getLang('No. Registrasi') );
  $tpl->assign('NO_RM', $base->getLang('No. Rekam Medis') );
  $tpl->assign('INFO', $base->getLang('Info Ruang Inap') );
  $tpl->assign('NAME_PATIENT', $base->getLang('Nama Pasien') );
  $tpl->assign('TANGGAL', $base->getLang('Tanggal') );
  $tpl->assign('WAKTU', $base->getLang('Waktu') );
  $tpl->assign('CATATAN', $base->getLang('Catatan') );
  $tpl->assign('NAMA_OBAT', $base->getLang('Nama Obat') );
  $tpl->assign('DOKTER', $base->getLang('Dokter Peminta') );
  $tpl->assign('USE', $base->getLang('Gunakan Tanda Ini') );
  $tpl->assign('TUTUP', $base->getLang('Tutup') );
  $tpl->assign('SAVE', $base->getLang('Simpan') );
  $tpl->assign('RUANG_PEMINTA', $base->getLang('Ruang Peminta') );
  $tpl->assign('VRUANG', $ruang);
  $tpl->assign('NAME_DOKTER', $dr_peminta );
  $tpl->assign('DOC_ID', $_SESSION['userdata']->pid);
	$tpl->assign('SID',MYSID);
	$tpl->assign('JMID',$jmid);
  $tpl->assign('URL', $base->kcfg['url'] );

  //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rs->fields['current_dept_nr']}'";
  //$rsj = $base->dbquery($sqlj);

  //$tpl->Assign(array(
  //    'SID'    => MYSID,
  //    'DIMGID' => $rsj->fields['dimgid'],
  //    'SIMG' => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&{SID}&tipe=png.png\');"'),
  //));

  $sqldept = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
              a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,
              date_part('month',b.reg_date) as month,
              date_part('year',b.reg_date) as year,
              (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
              (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
              c.name_formal
            FROM person a,regpatient b, department c
            WHERE
              b.regpid='{$regpid}' AND
              a.pid=b.pid AND
              b.current_dept_nr = c.did
              ";
  $rsdept = $base->dbquery($sqldept);
  $tpl->assign(array(
                'VNOREG' => $this->get_medical_record_id($rs->fields('pid')),
                'NOREG' => $this->get_admit_id($rs->fields('regpid')),
                'NAME_REAL' => $rs->fields('name_real')." ".$rs->fields('name_marga'),
                'NAME_FAMILY' => $rs->fields['name_family'],
                'VNORM' => $rs->fields['pid'],
                'KELAS' => $rs->fields['roomprefix'],
                'RUANG' => $rs->fields['room_prefix'],
                'BED' => $rs->fields['bed_prefix'],
                'DATENOW' => date('d-m-Y',time()),
                'TIMENOW' => date('H:m',time()),
                'REGPID'	=> $rs->fields['regpid'],
                'PID'			=> $rs->fields['pid'],
                'VPOLIKLINIK'=>$rsdept->fields['name_formal']
                                ));
		

			//$dept=$base->dbGetOne("SELECT c.did FROM department c WHERE c.dept_code='gizi'");
			$sql2 = "SELECT 
			a.regpid, to_char(a.diag_date,'HH24:MI') as jam, to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, a.diagnosa, a.is_cat,a.img,a.odid
			FROM ops_diagnosa a
			WHERE a.regpid='$regpid'";
  //$sql2 = "SELECT
    //  regpid, to_char(tgl_selesai,'HH24:MI') as jam, to_char(tgl_selesai,'YYYY-MM-dd') as tanggal, tester_id,diagnosa,hsl_pemeriksaan
     // FROM jangmed_order WHERE tgl_selesai IS NOT NULL AND status <>'t' AND regpid='{$regpid}'";
  $rs2 = $base->dbquery($sql2);

    if ($rs2->EOF)
        {
      $tpl->Assign('row','');
    }

    $i = 0;
    while (!$rs2->EOF)
    {
      $i++;
      $tpl->assignDynamic('row', array(
            'DATE' => $d->dbtstamp2string($rs2->fields['tanggal']),
            'TIME' => $rs2->fields['jam'],
            'NOTE' => $rs2->fields['diagnosa'],
            //'NAME_DOK' => $rs2->fields['tester_id'],
            'CHECKED' => ($rs2->fields['is_cat']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'',
            //'IMG' => $img,

    ));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
  }

		$this->tpl = $tpl;
	}/*}}}*/

  function sub_act_diagnosa($base){ /*{{{*/
	
		$diagnosa = "<b>S : </b>".$this->P['diagnosa_s']."<br><b>O : </b>".$this->P['diagnosa_o']."<br><b>A : </b>".$this->P['diagnosa_a']."<br><b>P : </b>".$this->P['diagnosa_a'].'<br>';

    
		$datenow = date('Y-m-d H:m:s', time());
		$record = array();
		$record['regpid']			= $this->Q['regpid'];
		$record['doctor_id']	= $this->P['doctor_id'];
		$record['diagnosa']		= $diagnosa;
		$record['diag_date']	= $datenow;
		$record['referrer_diag_date'] = $datenow;
		$record['modify_id']	= $_SESSION['userdata']->pid;
		$record['create_id']	= $_SESSION['userdata']->pid;
		$record['is_cat']			= $this->P['is_cat'];
		//$record['img'] = $data;

		
		if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
		{
			die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=konsul_gizi1&cmd=diagnosa&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		}else{

				$base->kcfg['soft_error'] = true;
				$base->db->BeginTrans();

			$sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
			$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
			$ok =$base->dbquery($newsql);

			if($ok){
				$rec['tgl_selesai'] = $datenow;
				//$rec['status'] = 't';	
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['modify_time'] = $datenow;
					
				$sql1 = "SELECT * FROM jangmed_order WHERE jmid='".$this->Q['jmid']."'";
				$rs1 = $base->dbquery($sql1);
				$newsql1 = $base->db->getUpdateSQL($rs1,$rec);
				$ok1 =$base->dbquery($newsql1);
				
			}
				if(!$ok||!$ok1){
					$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
					$base->db->RollBackTrans();
				}else{
					$base->db->CommitTrans();
				}
		} 

		die("<script language=\"javascript\">alert('Data sudah disimpan'); window.location.replace('?mod=konsul_gizi1&cmd=diagnosa&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
	
		}/*}}}*/

  function sub_discharged($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$jmid		= $this->get_var('jmid');

    $tpl = $base->_get_tpl('patient_discharge_auth.html');
		//check pass
			$upass = md5($this->P['pass']);
			$sql = "SELECT login_id FROM web_users
							WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
			$cek = $base->dbGetOne($sql);
			if ($this->P['dologin'] != '') //proses
		{
			if ($cek != '') //okay
			{
				 $rs1=true;
				$base->kcfg['soft_error'] = true;
				$base->db->BeginTrans();
				
				if($base->dbgetOne("SELECT is_inpatient FROM regpatient WHERE regpid='$regpid'")=='f'){//pasien rawat jalan
					$sql1 = "UPDATE regpatient 
								 SET 
								 		is_discharged='t', 
										discharge_date=NOW(),
										modify_id = '{$_SESSION['userdata']->pid}',
										discharge_by = '{$_SESSION['userdata']->pid}',
										is_in_dept = 'f',
										reg_status = '{$this->P['reg_status']}'
								 WHERE 
								 		regpid='{$regpid}' OR parent_regpid='{$regpid}'";

					$rs1 = $base->dbquery($sql1);
				}
					$sql2="UPDATE jangmed_order SET status='t',modify_id='{$_SESSION['userdata']->pid}',modify_time=NOW()  where jmid=".$jmid;
					$rs2 = $base->dbquery($sql2);
					
						if($rs1&&$rs2){
							$base->db->CommitTrans();
							die("<script language='javascript'>window.close();window.opener.location.replace('?mod=konsul_gizi&cmd=list_pesan&".MYSID."');	</script>");
					
						}else{
								$this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
								$base->db->RollBackTrans();
						}
			}else{
				$this->errormsg = $base->getLang('Password salah.');
			}
		}
		$tpl->assign(array(
						'PID' => $this->Q['pid'],
						//'V_ROMID' => $romid,
                        'ALERTMSG'  => $base->getLang('Pasien Selesai Konsultasi Gizi'),
						'REGPID' => $this->Q['regpid'] . '&'. MYSID,
						'TITLE' => $base->getLang('Autorisasi'),
						'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
						'REASON' => $base->getLang('Alasan Keluar'),
						'ENTER' => $base->getLang('Password Autorisasi'),
						'CLOSE' => $base->getLang('Batal'),
						'Langsung Masuk Rawat Inap'	=> $base->getLang('Langsung Masuk Rawat Inap'),
						'VACT_REF' => $base->getLang('discharged'),
						'YA'	=> $base->getLang('YA'),
						'HREF' =>'konsul_gizi1&cmd=discharged&jmid='.$jmid,
						'ERRMSG' => $this->errormsg
					));
		$this->tpl = $tpl;
		}/*}}}*/

    // {{{ sub_manage_menu_sub_menu()

    /**
     * Build sub menu for menu management.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 12:14:02
     */
    

    // }}}
    // {{{ sub_manage_menu_act_list()
    
    /**
     * Display list of menu order by category.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Iwan Supratman <deon_tom@yahoo.com>
     * @since 2007/09/7
     */
    function sub_manage_menu_list(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_list_menu.html');
        $tpl -> defineDynamicBlock('legend_entry');
       
        $tpl1 = & $tpl->defineDynamicBlock('grp');
        $tpl2 = & $tpl1->defineDynamicBlock('row');
		$crm = $this->get_var('crm');
		$legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' => 'Edit Menu'
            ),
            array(
                'img'  => 'images/icon/cancel_admission.gif',
                'desc' => 'Delete Menu'
            )
        );

        $this->assignLegend($tpl, $legend);
        $tpl->assign(array(
                    'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
                    'MENU_NO'         => $base->getLang('No.'),
                    'MENU_NAMA'       => $base->getLang('Nama'),
                    'MENU_HARGA'      => $base->getLang('Harga Umum'),
                    'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                    'TIME'    		  => $base->getLang('Waktu'),
        			'ITEM_PAKET'	  => $base->getLang('Item Paket'),
                    'MENU_KET'        => $base->getLang('Keterangan'),
                    'MENU_STATUS'     => $base->getLang('Status makanan'),
        			'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu')
                )
            );

       
        //--ORDER BY mst_menu.menu_cat_id, mst_menu.mid

	$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat WHERE is_del='f' 
		ORDER BY menu_cat_id";
        
        
        // Build navigation page links.
        //$navbar = new TeraNavBar($base);
        //$res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        //$links = $navbar->getLinks('all', 'on');
        //$nav = '';
	$res = $base->dbQuery($sql);
        if (!$res->EOF) {
            	
	        //$base->db->debug = true;
		while(!$res->EOF) {		
			$tpl->assignDynamic('grp', array(
				'MENU_CAT_ID' => $res->fields['menu_cat_id'],
				'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
			));						
			
			$sql2 = "SELECT a.menu_cat_id, 
					a.mid, 
					a.nama,
		        		a.harga,
		        		a.harga_p,
		        		a.keterangan,
		        		a.status,
		        		a.waktu,
						a.paket_item       				        	
					FROM mst_menu a 
					WHERE a.menu_cat_id = '".$res->fields['menu_cat_id']."'
					AND a.is_del=FALSE
					ORDER BY a.mid
			";			
			$rs2 = $base->dbQuery($sql2);
			$no2=1;
			if($rs2->EOF){
				$tpl1->assignDynamic('row','');
				//$tpl2->parseConcat();
				$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => "",
			                        'VMENU_NO'          => "",
			                        'VMENU_NAMA'        => "",
			                        'VMENU_HARGA'       => "",
			                        'VMENU_HARGA_P'     => "",
									'VITEM_PAKET'		=> "",
			                        'VMENU_KET'         => "",
			                        'VTIME'             => "",
			                        'VMENU_STATUS'      => "",
			                        'VMENU_MID'         => "",
			                        'BEDIT' 	   		=> "",
			                        'BDELETE' 	    	=> "",
			                        
			                ));	
			}
			else{
				while(!$rs2->EOF){
					//echo"<pre>";
					//print_r($rs2->fields);
					//echo"</pre>";
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					if($rs2->fields['waktu']==1)
						$time = "Lunch";
					else if($rs2->fields['waktu']==2)
						$time = "Dinner";
					else if($rs2->fields['waktu']==3)
						$time = "Breakfast";
					else
						$time = "";
					
					
					// ------------- PAKET ITEM 110681
						/*
						$arr_=$rs2->fields['paket_item'];
						if($arr_!==NULL)
						{
							$paket=unserialize($arr_);
							
							$str_paket="";
							$no=0;
							while(list($key,$val)=each($paket))
							{
								//print $val;
								while(list($key2,$val2)=each($val))
								{
									$str_paket.= $val2 . ', ';					
								}
							}
								
						}
					
						*/
						
					$str_paket="";
					$items_paket = $this->_load_paket_items($base, $rs2->fields['mid']);
					foreach ($items_paket as $b) {
						$str_paket .= $b . "<br>";
					}

					if ($crm != 'yes'){
						//$editt = "<a href=\"#\" onClick=\"NewWindow('?mod=act_konsul_gizi_winpopup&cmd=manage_menu_act_show_edit&mid=".$rs2->fields['mid']."&".MYSID."','','700','515','yes');return false;\">EDIT</a>";
						$editt = "<input type = button name='edit' class='btn btn-default' value = 'EDIT' onClick=\"NewWindow('?mod=act_konsul_gizi_winpopup&cmd=manage_menu_act_show_edit&mid=".$rs2->fields['mid']."&".MYSID."','','700','515','yes');return false;\">";
						//$deletee = "<a href=\"?mod=konsul_gizi_menu&cmd=manage_menu_act_delete&mid=".$rs2->fields['mid']."&".MYSID."\" onClick=\"if(confirm('{Anda_yakin_akan_menghapus_data_menu} \'".$rs2->fields['nama']."\'?')) window.location.replace(this.href);return false;\">DELETE</a>";
						$deletee = "<input type = button name='edit' class='btn btn-default' value = 'DELETE' onClick=\"if(confirm('{Anda_yakin_akan_menghapus_data_menu} \'".$rs2->fields['nama']."\'?')) window.location.replace('?mod=konsul_gizi_menu&cmd=manage_menu_act_delete&mid=".$rs2->fields['mid']."&".MYSID."');return false;\">"; 
					}else {
						$editt = "";
						$deletee = "";
					}
						
					
					$tpl1->assignDynamic('row', array(
    	                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
    	                        'VMENU_NO'          => $no2,
    	                        'VMENU_NAMA'        => $rs2->fields['nama'],//"<a href='?mod=konsul_gizi&cmd=paket_detail&mid=".$rs2->fields['mid']."&".MYSID."'>".$rs2->fields['nama']."</a>",
    	                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
    	                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
    	                        'VMENU_KET'         => $rs2->fields['keterangan'],
    	                        'VITEM_PAKET'		=> (empty($str_paket))?'-':$str_paket,
    							'VTIME'             => $time,
    	                        'VMENU_STATUS'      => $rs2->fields['status'],
    	                        'VMENU_MID'         => $rs2->fields['mid'],
    	                        'SID'               => MYSID,
    	                        'BEDIT' 	    => $editt,
    	                        'BDELETE' 	    => $deletee,
			                ));	
			                
					$tpl1->parseConcatDynamic('row');					
					$rs2 -> movenext();				
					$no2++;                
				}	
			}
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $res->moveNext();                	                	             
		}
        } 
        else {
            	$tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);


		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			));
			
        $this->tpl = &$tpl;
    }
    /**
     * Display list detail of menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Iwan Supratman <deon_tom@yahoo.com>
     * @since 2007/09/7
     */
     
    	function sub_paket_detail($base)
    	{
    		$tpl = &$base->_get_tpl('konsul_gizi_list_menu_detail.html');
        	$tpl -> defineDynamicBlock('row');
        	$mid = $this->get_var('mid');
    		$sql="SELECT mst_menu.*, mst_menu_cat.name AS cat_name 
    			FROM mst_menu 
    			INNER JOIN mst_menu_cat ON mst_menu_cat.menu_cat_id = mst_menu.menu_cat_id
    			WHERE mid =".$mid
    		;
    		$rs = $base->dbQuery($sql);
    		if($rs->fields['time']=="t")
    			$time = "Lunch";
    		else
    			$time = "Dinner";
    			
    		if($rs->fields['is_tersedia']=="t")
    			$stok = "Tersedia";
    		else
    			$stok = "Tidak Tersedia";
    		$tpl->assign(array(    		
    			'MENU_CATEGORY' => $base->getLang('Kategori Menu'),
    			'VMENU_CATEGORY' => $rs->fields['cat_name'],
    			'PACKAGE_NAME' => $base->getLang('Nama Paket'),
    			'VPACKAGE_NAME' => $rs->fields['nama'],
    			'COMMON_PRICE' => $base->getLang('Harga Standar'),
    			'VCOMMON_PRICE' => $rs->fields['harga'],
    			'COMPANY_PRICE' => $base->getLang('Harga Perusahaan'),
    			'VCOMPANY_PRICE' => $rs->fields['harga_p'],
    			'TIME' => $base->getLang('Waktu'),
    			'VTIME' => $time,
    			'STATUS' => $base->getLang('Status'),
    			'VSTATUS' => $rs->fields['status'],
    			'IS_AVAILABLE' => $base->getLang('Stok'),
    			'VIS_AVAILABLE' => $stok,
    			'DESCRIPTION' => $base->getLang('Keterangan'),
    			'VDESCRIPTION' => $rs->fields['keterangan'],    			
    			
    			'PAKET_ITEM' => $base->getLang('Paket Item'),    			
    			'Kembali' => $base->getLang('Kembali'),    			
		));
		$items_detail = $this->_load_paket_items($base, $rs->fields['mid']);
		if (!empty($items_detail)) {
			$no = 1;
			foreach ($items_detail as $b) {
				$tpl->assignDynamic('row', array(
					'VNO'         => $no,
					'VPAKET_ITEM' => $b,
				));
				$tpl->parseconcatDynamic('row');
				$no++;
			}
		} else {
			$tpl->assign('row', "");
		}
    		
		$this->tpl = &$tpl;
	}
	
	function sub_tambah_kategori($base)
	{	
		//die('stop');
		$tpl = $base->_get_tpl('tambah_kategori.html');
		
		$tpl->assign(array(
                'TAMBAHKATEGORI'  => $base->getLang('Tambah Kategori'),
                'VKATEGORI'       => "",
                'KATEGORI_MENU'   => $base->getLang('Nama Kategori'),
                'Simpan'     	  => $base->getLang('Simpan'),
                'Batal'			  => $base->getLang('Batal'),
				'add'			  => $base->getLang('add'),
                'MENU_KET'        => $base->getLang('Keterangan'),
				'KATEGORI'        => $base->getLang('Asal Kategori'),
                'MENU_STATUS'     => $base->getLang('Status'),
				'Anda_yakin_akan_membatalkan_penghapusan_data_menu'=>$base->getLang('Anda yakin akan membatalkan penghapusan data menu')
            )
        );
		
		$this->tpl = &$tpl;
	}

    // }}}
    // {{{ sub_manage_menu_list_deleted()

    /**
     * Display list of deleted menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:09:12
     */
    function sub_manage_menu_list_deleted(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_list_menu_deleted.html');
        $tpl->defineDynamicBlock(array('row', 'rowActStatus'));

        $legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' =>$base->getLang('Batalkan Penghapusan')
            )
        );

        $this->assignLegend($tpl, $legend);

        $tpl->assign(array(
                'MENU_TITLE_LIST' => $base->getLang('Daftar Menu yang Telah Dihapus'),
                'MENU_NO'         => $base->getLang('No.'),
                'MENU_NAMA'       => $base->getLang('Nama'),
                'MENU_HARGA'      => $base->getLang('Harga Umum'),
                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                'MENU_KET'        => $base->getLang('Keterangan'),
				'KATEGORI'        => $base->getLang('Asal Kategori'),
                'MENU_STATUS'     => $base->getLang('Status'),
				'Anda_yakin_akan_membatalkan_penghapusan_data_menu'=>$base->getLang('Anda yakin akan membatalkan penghapusan data menu')
            )
        );

        $sql = "SELECT * FROM mst_menu WHERE is_del='t' ORDER BY mid, nama";

        // Build navigation page links.
        $navbar = new TeraNavBar($base);
        $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        $links = $navbar->getLinks('all', 'on');
        $nav = '';

        if (!$res->EOF) {
            foreach ($links as $link) {
                $nav .= $link . '&nbsp;&nbsp;';
            }
			
            $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));
            while (!$res->EOF) {
                $isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
				
				//asal kategori
				$sql_menu = $base->dbgetone("SELECT name AS menu_cat_name 
											 FROM mst_menu_cat WHERE menu_cat_id = ".$res->fields['menu_cat_id']."");

                $tpl->assignDynamic('row', array(
                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
                        'VMENU_NO'          => $no,
                        'VMENU_NAMA'        => $res->fields['nama'],
                        'VMENU_HARGA'       => $this->format_money($base, $res->fields['harga']),
                        'VMENU_HARGA_P'     => $this->format_money($base, $res->fields['harga_p']),
                        'VKATEGORI'         => $sql_menu,
						'VMENU_KET'         => $res->fields['keterangan'],
                        'VMENU_STATUS'      => $res->fields['status'],
                        'VMENU_MID'         => $res->fields['mid'],
						'BATAL'				=> $base->getlang('BATAL'),
                        'SID'               => MYSID
                    )
                );

                $tpl->parseConcatDynamic('row');
                $res->moveNext();
                $no++;
            }
        } else {
            $tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);
        $tpl->assign('rowActStatus', '');

		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			
			));
	
        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_manage_menu_act_add()

    /**
     * Handling add data menu procedure.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:09:21
     */
    function sub_manage_menu_act_add(&$base)
    {
		// 110681 yy
        $tpl = &$base->_get_tpl('konsul_gizi_menu_add.html');
		
		//$base->db->debug=true;
        $nama = $this->get_var('menuNama', '');
        $harga = $this->get_var('menuHarga', '');
        $harga_p = $this->get_var('menuHarga_p', '');
		$unit_cost = $this->get_var('unit_cost', '');
        $ket = $this->get_var('menuKet', '');
        $status = $this->get_var('menuStatus', '');
        $create_id = $_SESSION['userdata']->pid;
	
	$sq = "SELECT name,menu_cat_id FROM mst_menu_cat WHERE is_del='f' ORDER BY menu_cat_id";
	$ress = $base->dbQuery($sq);
	$menu_cat = $ress->getMenu2('menu_cat_id',$menu_cat_id,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&{SID}&tipe=png.png\');"');
	
        $tersediaYa = $tersediaTidak = '';
        if ($this->get_var('menuIsTersedia', 't') == 't') {
            $tersediaYa = ' checked';
            $tersedia = 't';
        } else {
            $tersediaTidak = ' checked';
            $tersedia = 'f';
        }

        $tpl->assign(array(
                'MENU_HEADER'         => $base->getLang('Edit Menu'),                
                'MENU_NAMA'           => $base->getLang('Nama'),
                'MENU_HARGA'          => $base->getLang('Harga Umum'),
                'MENU_HARGA_P'        => $base->getLang('Harga Perusahaan'),
                'MENU_KET'            => $base->getLang('Keterangan'),
                'MENU_STATUS'         => $base->getLang('Status'),
                //'LUNCH_DINNER'         => $base->getLang('untuk'),
                'MENU_ISTERSEDIA'     => $base->getLang('Tersedia'),
                'MENU_CATEGORY'       => $base->getLang('Kategori Menu'),
                'ROW_ID'       		=> 0,
                'VPAKET_ITEM'       		=> "",
                'VMENU_CATEGORY'       => $menu_cat,
				'TAMBAH_DATA_MENU'	  => $base->getlang('TAMBAH DATA MENU'),
                'DATA_MENU'			  => $base->getlang('DATA MENU'),
				'Simpan'			  => $base->getlang('Simpan'),
				'Batal'				  => $base->getlang('Batal'),
				'Ya'				  => $base->getlang('Ya'),
				'Tidak'				  => $base->getlang('Tidak'),
				'SID'                 => MYSID,
                'VMENU_NAMA'          => $nama,
                'VMENU_HARGA'         => $harga,
                'VMENU_HARGA_P'       => $harga_p,
				'VUNIT_COST'		  => $unit_cost,
                'VMENU_KET'           => $ket,
                'VMENU_STATUS'        => $status,
                'VMENU_TERSEDIA_YA'   => $tersediaYa,
                'VMENU_TERSEDIA_TDK'  => $tersediaTidak
            )
        );
	
	//$base->db->debug = true;	
	
		
		// ---------------- HARGA MAKANAN
		if($harga =='')
			$harga=0;
		else
		{
			if(is_numeric($harga)=='t')
				$harga=$harga;
			else
				$harga=0;
		}	
			
		
		if($harga_p == '')
			$harga_p=0;
		else
		{
			if(is_numeric($harga_p)=='t')
				$harga_p=$harga_p;
			else
				$harga_p=0;
		}
		// ------------------ HARGA MAKANAN
		
		
		
		 	
	  
        //if ($this->get_var('isSubmitted', null) !== null) {

	if ($this->get_var('act') == 1)
                {
                        $paket_item = ($this->get_var('name') != "")
                                ? serialize($this->get_var('name'))
                                : '';

                        $sql = 'INSERT INTO mst_menu('.
                                'menu_cat_id, nama, waktu, harga, harga_p, unit_cost, paket_item, keterangan, status, is_tersedia, create_id, modify_id'.')'.
                                'VALUES('.
                                sprintf("%d,'%s','%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', %d, %d",
                                        $this->get_var('menu_cat_id'), pg_escape_string($nama), $this->get_var('time',''), $harga, $harga_p, $unit_cost, $paket_item,
                                        pg_escape_string($ket), pg_escape_string($status),
                                        $tersedia, $_SESSION['userdata']->pid,
                                        $_SESSION['userdata']->pid).
                                        ')';

                        $base->dbQuery($sql);

                        if (!empty($base->db->debug)) {
                                die('SQL: ' . $sql . '<br>Error: ' . $base->db->ErrorMsg());
                        }

                        $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].'?mod=konsul_gizi_menu&cmd=manage_menu_list&'. MYSID;

                        if (!headers_sent()) {
                                echo '<script language="JavaScript">alert("Data menu berhasil disimpan"); window.location.href="' . $url . '";</script>';
                                exit;
                        } else {
                                echo '<meta http-equiv="refresh" content="0;url=' . $url . '">Data berhasil disimpan, mengalihkan...';
                                exit;
                        }
	}

        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_manage_menu_act_show_edit()

    /**
     * Display edit form for data menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:30
     */
    function sub_manage_menu_act_show_edit(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_menu_edit2.html');
		$tpl->defineDynamicBlock('row_food');
		
        $mid = $this->get_var('mid', null);
        
        $tpl->assign(array(
                'MENU_HEADER'     	=> $base->getLang('Edit Menu'),
                'MENU_NAMA'       	=> $base->getLang('Nama'),
                'MENU_HARGA'      	=> $base->getLang('Harga Umum'),
                'MENU_HARGA_P'    	=> $base->getLang('Harga Perusahaan'),
                'MENU_KET'        	=> $base->getLang('Keterangan'),
                'MENU_STATUS'     	=> $base->getLang('Status'),
				'VPAKET_ITEM'     	=> "",
                'MENU_ISTERSEDIA' 	=> $base->getLang('Tersedia'),
				'DATA_MENU'			=> $base->getLang('DATA MENU'),
				'EDIT_DATA_MENU'	=> $base->getLang('EDIT DATA MENU'),
				'Ya'				=> $base->getLang('Ya'),
				'Tidak'				=> $base->getLang('Tidak'),
				'Simpan'			=> $base->getLang('SIMPAN'),
				'Tutup'				=> $base->getLang('TUTUP'),
                'SID'             	=> MYSID
            )
        );

        $fields = array(
            'nama'        => '',
            'harga'       => '',
            'harga_p'     => '',
			'unit_cost'     => '',
            'keterangan'  => '',
            'status'      => '',
            'is_tersedia' => ''
        );

        if ($mid !== null) 
		{
            $sql = sprintf('SELECT nama, harga, harga_p, unit_cost, keterangan, status,paket_item, is_tersedia,menu_cat_id, waktu '.
                           'FROM mst_menu WHERE mid=%d', (int)$mid);
						   //echo "$sql";
            $res = $base->dbQuery($sql);
		
			
				
		$str_paket   = "";
		$items_edit  = $this->_load_paket_items_with_id($base, $mid);
		if (!empty($items_edit)) {
			$no = 1;
			foreach ($items_edit as $row) {
				$mpiid_v = (int)$row['mpiid'];
				$nama_v  = $row['nama_item'];
				$str_paket .= htmlspecialchars($nama_v) . "<br>";
				$nama_html = htmlspecialchars($nama_v, ENT_QUOTES);
				$tpl->assignDynamic('row_food', array(
					'ROW_MAKANAN' =>
						"&nbsp;<select class='kfa-item-select2' name='temp[$no]' id='temp$no' style='width:280px'>"
						. "<option value=\"$mpiid_v\" selected>$nama_html</option>"
						. "</select>"
						. "&nbsp;&nbsp;&nbsp;<input name=\"buah[$no]\" type=\"checkbox\" value=\"t\""
						. " onClick=\"var s = jQuery('select[name=\\'temp[$no]\\']');"
						. " s.prop('disabled', this.checked);"
						. " if (s.data('select2')) s.trigger('change.select2');\""
						. ">&nbsp;&nbsp;&nbsp;" . $base->getLang('Batal')
				));
				$tpl->parseConcatDynamic('row_food');
				$no += 1;
			}
		}
		else {
			$tpl->assign('row_food', array('ROW_MAKANAN' => ''));
		}
		
				
		$sq = "SELECT name,menu_cat_id FROM mst_menu_cat";
		$ress = $base->dbQuery($sq);
		$menu_cat = $ress->getMenu2('menu_cat_id',$res->fields['menu_cat_id'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&{SID}&tipe=png.png\');"');
		
            if ($res && !$res->EOF) 
			     $fields = $res->fetchRow();
            
        }

        $tersediaYa = $tersediaTidak = '';
        
		
		if ($fields['is_tersedia'] == 't') 
            $tersediaYa = ' checked';
        else 
            $tersediaTidak = ' checked';
        
		
        //$time1=$time2='';
        /*if ($fields['time'] == 't') 
            $time1 = 'checked';
        elseif($fields['time'] == 'f')  
            $time2 = 'checked';
        else
            $time3 = 'checked';	*/
				switch($fields['waktu']){
					case 1: 
						$time1 = 'checked'; 
						break;
					case 2:
						$time2 = 'checked';
						break;
					case 3:
						$time3 = 'checked';
						break;
				}

        $tpl->assign(array(
                    'VMENU_CMD'           => 'menu_act_edit',
                    'VMENU_MID'           => $mid,
                    'VMENU_NAMA'          => $fields['nama'],
                    'VMENU_HARGA'         => number_format($fields['harga'],0,',',''),
                    'VMENU_HARGA_P'       => number_format($fields['harga_p'],0,',',''),
					'VUNIT_COST'       => number_format($fields['unit_cost'],0,',',''),
                    'VMENU_KET'           => $fields['keterangan'],
                    'VMENU_STATUS'        => $fields['status'],
                    'VMENU_TERSEDIA_YA'   => $tersediaYa,
                    'VMENU_TERSEDIA_TDK'  => $tersediaTidak,
                    'VMENU_TIME1'   	  => $time1,
                    'VMENU_TIME2'  	  => $time2,
                    'VMENU_TIME3'  	  => $time3,
                    'MENU_CATEGORY'       => $base->getLang('Kategori Menu'),
                    'VMENU_CATEGORY'      => $menu_cat,
					'ROW_ID'			  => $no==0?0:$no, // SOTOYOSO
            )
        );

        $this->tpl = &$tpl;
        
    }

    // }}}
    // {{{ sub_manage_menu_act_edit()

    /**
     * Handling data menu editing.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi  <firman@php.net>
     * @since 2004/09/02 13:10:36
     */
    function sub_manage_menu_act_edit(&$base)
    {
		// 110681 EDIT
		
		// $base->db->debug=true;
        $this->sub_manage_menu_act_show_edit($base);
        $tpl = &$this->tpl;

        $mid = $this->get_var('menuMid', '');
        $nama = pg_escape_string($this->get_var('menuNama', ''));
        $harga = $this->get_var('menuHarga', '');
        $harga_p = $this->get_var('menuHarga_p', '');
		$unit_cost = $this->get_var('unit_cost', 0);
        $time = $this->get_var('time', 'NULL');
        $menu_cat_id = $this->get_var('menu_cat_id', '');
        $ket = pg_escape_string($this->get_var('menuKet', ''));
        $status = pg_escape_string($this->get_var('menuStatus', ''));
        $modify_id = $_SESSION['userdata']->pid;
		
		
		// Refactor: kumpulkan flat array nama item dari $_POST['temp'] (item lama yang
		// dipertahankan) + $_POST['name'] (item baru/edit dari form).
		$items_input = array();
		// use get_var instead of direct access to $_POST
		$temp_items = $this->get_var('temp', array(), 'array');
		if (is_array($temp_items)) {
			foreach ($temp_items as $v) {
				$items_input[] = $v;
			}
		}
		$new_items = $this->get_var('name', array(), 'array');
		if (is_array($new_items)) {
			foreach ($new_items as $v) {
				$items_input[] = $v;
			}
		}

        $tersediaYa = $tersediaTidak = '';
        if ($this->get_var('menuIsTersedia', 't', 'txt') == 't') {
            $tersediaYa = ' checked';
            $tersedia = 't';
        } else {
            $tersediaTidak = ' checked';
            $tersedia = 'f';
        }

        if ($mid != '') {
            // Simpan relasi sekaligus ambil nilai serialized untuk paket_item.
            $serialized = $this->_save_paket_items(
                $base,
                (int)$mid,
                $items_input,
                $modify_id
            );

            $sql = 'UPDATE mst_menu ' .
                   'SET ' .
                      "nama='$nama', harga=$harga,  keterangan='$ket', " .
                      "status='$status', is_tersedia='$tersedia', waktu=$time, menu_cat_id='$menu_cat_id', ".
                      "paket_item='$serialized', modify_id=$modify_id, modify_time=now()" .
                   "WHERE mid=$mid";

            $base->dbQuery($sql);
            $actStatusMsg = 'Data telah disimpan.';
        }

        $tpl->assign(array(
                    'VMENU_MID'           => $mid,
                    'VMENU_NAMA'          => $nama,
                    'VMENU_HARGA'         => $harga,
                    'VMENU_HARGA_P'       => $harga_p,
                    'VMENU_KET'           => $ket,
                    'VMENU_STATUS'        => $status,
                    'VMENU_TERSEDIA_YA'   => $tersediaYa,
                    'VMENU_TERSEDIA_TDK'  => $tersediaTidak
            )
        );
        die("<script language=\"javascript\">window.opener.location.replace('?mod=konsul_gizi_menu&cmd=manage_menu_list&".MYSID."');window.close();</script>");
    }

    
    /**
     * Handle data menu deleting (just update is_del = 't').
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:42
     */
	 
	 
    function sub_manage_menu_act_delete(&$base)
    {
    	//$base->db->debug = true;
        $mid = $this->get_var('mid', null);

        if ($mid != null) {
            $sql = sprintf("UPDATE mst_menu SET is_del='t', modify_id=%d WHERE mid=%d",
                           $_SESSION['userdata']->pid, $mid);
            $base->dbQuery($sql);
            $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].
                   '?mod=konsul_gizi_menu&cmd=manage_menu_list&'. MYSID;
            if (!headers_sent()) {
            	//die();
                @header('Location: ' . $url);
            }
        }
    }
		
		function sub_makanan_list_del_act($base)
		{
			$mdid = $this->get_var('mdid', null);
			
			if($mdid != null) {
				$sql = "DELETE FROM makanan_d WHERE mdid=".$mdid;
				
				$base->kcfg['soft_error'] = true;
				$base->db->beginTrans();

				$ok = $base->dbQuery($sql);
				if(!$ok) 
				{
					$base->db->rollBackTrans();
				}
				else if($ok)
				{
					$base->db->commitTrans();
				}

				die('<script language="javascript">
					window.opener.location.reload();window.close();
					</script>');
			}
		}

    // }}}
    // {{{ sub_manage_menu_act_cancel_delete()

    /**
     * Handling cancel deleting data menu (just update is_del = 'f').
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:47
     */
    function sub_manage_menu_act_cancel_delete(&$base)
    {
        $mid = $this->get_var('mid', null);

        if ($mid !== null) {
            $sql = sprintf("UPDATE mst_menu SET is_del='f', modify_id=%d WHERE mid=%d",
                           $_SESSION['userdata']->pid, $mid);
            $base->dbQuery($sql);
            $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].
                   '?mod=konsul_gizi_menu&cmd=manage_menu_list_deleted&'. MYSID;
            if (!headers_sent()) {
                @header('Location: ' . $url);
            }
        }
    }
	
	
	function sub_daftar_makan_dokper($base)
	{     
        //add icep
        $is_excel = $this->get_var('is_excel');
        if ($is_excel == 1) 
    	{
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=lap_daftar_makan_dokper.xls');
    		$tpl = $base->_get_tpl('daftar_makan_dokper_xls.html');
    		// CSS. dadan 2006-08-31
    		$filename 	= $base->kcfg['basedir']."/images/style.css";
    		$fd 		= fopen ($filename, "r");
    		$css 		= fread ($fd, filesize ($filename));
    		fclose ($fd);
    		$tpl->assign('STYLE.CSS'	, $css);
    	}elseif($is_excel==2){//modif icep
    	   $tpl = $base->_get_tpl('daftar_makan_dokper_print.html');
    	}
    	else
    	{
    		$tpl = $base->_get_tpl('daftar_makan_dokper.html');
    	}
        //end icep
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        //$tpl = $base->_get_tpl('daftar_makan_dokper.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d)	$d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m)	$m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y)	$y=date("Y");
		$tgl = $y.'-'.$m.'-'.$d;
		
		if($this->get_var('tgl')!=""){
			$tgl = $this->get_var('tgl');
		}
		/*else{
			$tgl = date('Y-m-d');
		}*/
		
		/*$sql = "select a.idmak, c.name_real, a.tanggal
				from makanan a
					 left join regpatient b on (a.regpid=b.regpid)
					 left join person c on (c.pid=b.pid)
				--where c.pid<0";
		*/
		// SQL OLD
		$sql = "SELECT a.idmak,
				a.tanggal,				
				a.idmak,
				a.is_served,
				a.is_billed,
				c.name_real,
				c.pid,
				e.nama,
				e.harga,
				d.jumlah,
				f.bdid,
				f.is_closed,
				mmc.name
			FROM makanan a
			LEFT join bill_doctor f on (f.idmak=a.idmak)
			LEFT join person c on (c.pid=a.doc_id)
			LEFT join makanan_d d on (d.idmak=a.idmak)
			LEFT join mst_menu e on (e.mid=d.mid)
			LEFT join mst_menu_cat mmc on (e.menu_cat_id=mmc.menu_cat_id)
			WHERE c.pid<0 and d.is_employee = 'TRUE' and date(a.tanggal) = '".$tgl."'
			ORDER BY c.name_real
		";
		
		//echo "<pre>$sql</pre>"	;
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
        if($is_excel==1 || $is_excel==2){
            $rs= $base->db->Execute($sql);
        }else{
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        }
		
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
		}else $tpl->assign('PREVNEXT','');
		
		if($rs->EOF) 
			$tpl->assign('row','');
		else {
			$no = ($base->kcfg['maxnum']*$this->get_var(row, 0));  
			$no = ($no==0)?$no=1:$no=$no;			
			while(!$rs->EOF){								
				//print_r($rs->fields);
				if($rs->fields['is_served']=="t"){
					$served = "<img src='images/icon/approved.gif' alt='Sudah dikirim'>";
					//$served = "<img src=\"images/icon/approved.gif\" 
					//		onClick=\"if(confirm('Apakah_Anda_Yakin ?')) {window.location.replace('?mod=konsul_gizi_menu2&cmd=edit_served&tgl=$tgl&srv=FALSE&idmak=".$rs->fields['idmak']."&".MYSID."'); } else { return false;}\" 
					//		alt=\"Belum dikirim\"/>&nbsp;";
                    $vket1 = $base->getLang('Sudah dikirim');//icep
				}
				else{
					 //window.location.replace('?mod=konsul_gizi&cmd=daftar_makan_dokper_delete&idmak={IDMAK}&{SID}');} else { return false;}
					$served = "<img src=\"images/warn.gif\" 
							onClick=\"if(confirm('Apakah_Anda_Yakin ?')) {window.location.replace('?mod=konsul_gizi_menu2&cmd=edit_served&tgl=$tgl&srv=TRUE&idmak=".$rs->fields['idmak']."&".MYSID."'); } else { return false;}\" 
							alt=\"Belum dikirim\"/>&nbsp;";
                    $vket1 = $base->getLang('Belum dikirim');//icep
				}
				
				if($rs->fields['is_billed']=="t"){
					//echo"BILLED<br>";										
					if($rs->fields['is_closed']=="t"){
						//echo"BILLED1<br>";
						$billing = "<img src='images/icon/ceklist.gif' alt='Sudah Bayar'>";
						$dok = $rs->fields['name_real'];
                        $vket2 = $base->getLang('Sudah bayar');//icep
					}
					else{
						$billing = "<img src='images/icon/warn2.gif' alt='Masih ada tunggakan'>";
                        $vket2 = $base->getLang('Masih ada tunggakan');//icep
						//echo"BILLED2<br>";
						//$billing = "<img src=\"images/icon/rp.gif\" onClick=\"window.location.replace('?mod=konsul_gizi_menu2&cmd=billing_doctor&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."');\" 
						//	alt=\"Payment\"/>&nbsp;";
						//$dok = "<a href='?mod=konsul_gizi_menu2&cmd=billing_doctor&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."'>".$rs->fields['name_real']."</a>";
					}										
				}
				else	{				
					
					$billing = "<img src='images/icon/rp.gif' alt='Belum Bayar'>";
                    $vket2 = $base->getLang('Belum bayar');//icep
					//$billing = "<img src=\"images/icon/rp.gif\" onClick=\"window.location.replace('?mod=konsul_gizi_menu2&cmd=billing_doctor&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."');\" 
					//		alt=\"Payment\"/>&nbsp;";
					//$dok = "<a href='?mod=konsul_gizi_menu2&cmd=billing_doctor&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."'>".$rs->fields['name_real']."</a>";
				}
														
				/*if($rs->fields['is_billed']=="t"){
					$billing = "<img src='images/icon/ceklist.gif' alt='Sudah Bayar'>";
				}
				else	{				
					$billing = "<img src='images/icon/rp.gif' alt='Belum Bayar'>";
					//$billing = "<img src=\"images/icon/rp.gif\" onClick=\"window.location.replace('?mod=konsul_gizi_menu2&cmd=billing_doctor&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."');\" 
					//		alt=\"Payment\"/>&nbsp;";
				}*/
				if($rs->fields['idmak']==$idmk_old){
                    $tpl->assignDynamic('row',array(
    					'VNO'			=>	'',
    					'VTANGGAL'		=>	'',
    					'VDOK'			=>	'',
    					'VITEMS'		=>	"{$rs->fields['name']} - {$rs->fields['nama']} ",
    					'VJUM'			=>	$rs->fields['jumlah'],
    					'VHRG'			=>	$this->format_money($base,$rs->fields['harga']),
    					'VSUB'			=>	$this->format_money($base,@intval($rs->fields['jumlah'] * $rs->fields['harga'])),
    					'IDMAK'			=>	$rs->fields['idmak'],
    					'SERVED'		=>	'',$served,
    					'BILLING'		=>	'',$billing,
    					'SID'			=>	MYSID,
                        'VKET1'         => $vket1,//add icep
                        'VKET2'         => $vket2,//add icep
                        'SHOWDEL'       => 'none',
    				));
				}else{
                    $tpl->assignDynamic('row',array(
    					'VNO'			=>	$no++,
    					'VTANGGAL'		=>	$dp->dbtstamp2string($rs->fields['tanggal']),
    					'VDOK'			=>	$rs->fields['name_real'],
    					'VITEMS'		=>	"{$rs->fields['name']} - {$rs->fields['nama']} ",
    					'VJUM'			=>	$rs->fields['jumlah'],
    					'VHRG'			=>	$this->format_money($base,$rs->fields['harga']),
    					'VSUB'			=>	$this->format_money($base,@intval($rs->fields['jumlah'] * $rs->fields['harga'])),
    					'IDMAK'			=>	$rs->fields['idmak'],
    					'SERVED'			=>	$served,
    					'BILLING'			=>	$billing,
    					'SID'			=>	MYSID,
                        'VKET1'          => $vket1,//add icep
                        'VKET2'          => $vket2,//add icep
                        'SHOWDEL'       => '',
    				));
				}
				
				$billing = "";	
                $idmk_old = $rs->fields['idmak'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tgls = "<select name=\"d\" id=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
				"</select>\r\n";
		
        $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=konsul_gizi_print&cmd=daftar_makan_dokper&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
        
		$tpl->assign(array(
			'Daftar Pesan Makanan Dokter / Perawat'	=>	$base->getLang('Daftar Pesan Makanan Dokter/Perawat'),
			'VTGLREG'	=>	$tgls,
			'NO'		=>	$base->getLang('No.'),
			'Tanggal'	=>	$base->getLang('Tanggal'),
			'Dokter'	=>	$base->getLang('Dokter'),
			'Makanan'	=>	$base->getLang('Makanan'),
			'Jumlah'	=>	$base->getLang('Jumlah'),
			'Harga Satuan'	=>	$base->getLang('Harga Satuan'),
			'Sub Total'	=>	$base->getLang('Sub Total'),
			'Fungsi'	=>	$base->getLang('Fungsi'),
			'TAMBAH'	=>	$base->getLang('Tambah'),
			'Pilih_tanggal'=>$base->getLang('Pilih tanggal'),
			'Pilih'=>$base->getLang('pilih'),
			'Delete_Pesan_Makanan'=>$base->getLang('Delete Pesan Makanan'),
			'Hapus_data_ini'=>$base->getLang('Hapus data ini'),
			'SID'		=>	MYSID,
            'EXCEL'		=> $save_to_excel,//add icep
            'Keterangan'=> $base->getLang('Keterangan'), //add icep
            'DATE'      => $base->getLang('Tanggal : ').$tgl,//add icep
		));
		
		$this->tpl = $tpl;
	}	
	
	function sub_billing($base)
	{	//$base->db->debug = true;
		$tpl = $base->_get_tpl('billing.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		// tgl search
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d)	$d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m)	$m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y)	$y=date("Y");
		$tgl = $y.'-'.$m.'-'.$d;
		
		if($this->get_var('tgl')!=""){
			$tgl = $this->get_var('tgl');
		}		
		
		/*$sql = "select a.idmak, c.name_real, a.tanggal
				from makanan a
					 left join regpatient b on (a.regpid=b.regpid)
					 left join person c on (c.pid=b.pid)
				--where c.pid<0";
		*/
		// SQL OLD
		$sql = "SELECT a.idmak,				
				a.is_billed,
				a.idmak,
				a.is_served,
				c.name_real,
				c.pid,	
				f.date,			
				f.total_amount,
				f.is_billed,
				f.is_closed,
				f.bdid,
				f.sisa_bayar
			FROM makanan a
			LEFT join bill_doctor f on (f.idmak=a.idmak)
			LEFT join person c on (c.pid=a.doc_id)			
			WHERE c.pid<0 and a.is_employee=TRUE and date(f.date) = '".$tgl."' 			
		";
		
			
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		$tpl->assign('KEMBALI',$base->getLang('Kembali'));
		if($count_row > 15)
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
		}else $tpl->assign('PREVNEXT','');
		
		if($rs->EOF) 
			$tpl->assign('row','');
		else {
			$no = ($base->kcfg['maxnum']*$this->get_var(row, 0));  
			$no = ($no==0)?$no=1:$no=$no;			
			while(!$rs->EOF){
				//print_r($rs->fields);				
				if($rs->fields['is_served']=="t"){
					$served = "<img src='images/icon/approved.gif' alt='Sudah dikirim'>";
					//$served = "<img src=\"images/icon/approved.gif\" 
					//		onClick=\"if(confirm('{Apakah_Anda_Yakin} ?')) {window.location.replace('?mod=konsul_gizi_menu2&cmd=edit_served&tgl=$tgl&srv=FALSE&idmak=".$rs->fields['idmak']."&".MYSID."'); } else { return false;}\" 
					//		alt=\"Belum dikirim\"/>&nbsp;";
				}
				else{
					 //window.location.replace('?mod=konsul_gizi&cmd=daftar_makan_dokper_delete&idmak={IDMAK}&{SID}');} else { return false;}
					$served = "<img src=\"images/warn.gif\" 
							onClick=\"if(confirm('{Apakah_Anda_Yakin} ?')) {window.location.replace('?mod=konsul_gizi_menu2&cmd=edit_served&tgl=$tgl&srv=TRUE&idmak=".$rs->fields['idmak']."&".MYSID."'); } else { return false;}\" 
							alt=\"Belum dikirim\"/>&nbsp;";
				}	
													
				if($rs->fields['is_billed']=="t"){
					if($rs->fields['is_closed']=="t"){
						$sisa="";
						$billing = "<img src='images/icon/ceklist.gif' alt='Sudah Bayar'>";
						$dok = $rs->fields['name_real'];
					}
					else{	
						$sisa=$this->format_money($base,$rs->fields['sisa_bayar']);			
						$billing = "<img src=\"images/icon/warn2.gif\" onClick=\"window.location.replace('?mod=konsul_gizi_menu2&cmd=billing_doctor&tgl=$tgl&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."');\" 
							alt=\"Payment\"/>&nbsp;";
						$dok = "<a href='?mod=konsul_gizi_menu2&cmd=billing_doctor&tgl=$tgl&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."'>".$rs->fields['name_real']."</a>";
					}										
				}
				else	{				
					$sisa="";
					//$billing = "<img src='images/icon/rp.gif' alt='Belum Bayar'>";					
					$billing = "<img src=\"images/icon/rp.gif\" onClick=\"window.location.replace('?mod=konsul_gizi_menu2&cmd=billing_doctor&tgl=$tgl&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."');\" 
							alt=\"Payment\"/>&nbsp;";
					$dok = "<a href='?mod=konsul_gizi_menu2&cmd=billing_doctor&tgl=$tgl&doc_id=".$rs->fields['pid']."&idmak=".$rs->fields['idmak']."&bdid=".$rs->fields['bdid']."&".MYSID."'>".$rs->fields['name_real']."</a>";
				}
				
				
				
				$tpl->assignDynamic('row',array(
					'VNO'			=>	$no++,
					'VTANGGAL'		=>	$dp->dbtstamp2string($rs->fields['date']),
					'VDOK'			=>	$dok,
					'VTOTAL'		=>	$this->format_money($base,$rs->fields['total_amount']),
					'VSISA'			=>	$sisa,
					'IDMAK'			=>	$rs->fields['idmak'],
					'SERVED'		=>	$served,
					'BILLING'		=>	$billing,
					'SID'			=>	MYSID,
				));
					
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
				"</select>\r\n";
		
		$tpl->assign(array(
			'Daftar Pesan Makanan Dokter / Perawat'	=>	$base->getLang('Daftar Pesan Makanan Dokter/Perawat'),
			'VTGLREG'	=>	$tgls,
			'NO'		=>	$base->getLang('No.'),
			'Tanggal'	=>	$base->getLang('Tanggal'),
			'Dokter'	=>	$base->getLang('Dokter'),
			'Makanan'	=>	$base->getLang('Makanan'),
			'Total Ammount'	=>	$base->getLang('Jumlah Dibayar'),
			'Sisa Bayar'=> $base->getlang('sisa belum dibayar'),
			'Jumlah'	=>	$base->getLang('Jumlah'),
			'Harga Satuan'	=>	$base->getLang('Harga Satuan'),
			'Sub Total'	=>	$base->getLang('Sub Total'),
			'Fungsi'	=>	$base->getLang('Fungsi'),
			'TAMBAH'	=>	$base->getLang('Tambah'),
			'Pilih_tanggal'=>$base->getLang('Pilih tanggal'),
			'Pilih'=>$base->getLang('pilih'),
			'Delete_Pesan_Makanan'=>$base->getLang('Delete Pesan Makanan'),
			'Hapus_data_ini'=>$base->getLang('Hapus data ini'),
			'SID'		=>	MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_edit_served($base)	 
	{			
		$idmak = $this->get_var('idmak');
		$srv = $this->get_var('srv');
		$tgl = $this->get_var('tgl');
		$sql = "UPDATE makanan SET is_served=$srv WHERE idmak=".$idmak;
		$base->dbQuery($sql);
		if($srv=="TRUE")
			die("<script language='JavaScript'>alert('Pesanan Sudah di antar');window.location.replace('?mod=konsul_gizi_menu2&cmd=daftar_makan_dokper&tgl=$tgl&".MYSID."');</script>");
		else
			die("<script language='JavaScript'>alert('Pesanan tidak jadi di antar');window.location.replace('?mod=konsul_gizi_menu2&cmd=daftar_makan_dokper&tgl=$tgl&".MYSID."');</script>");
		
		$this->tpl = $tpl;
	}
	
	function sub_billing_doctor($base)	 
	{			
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('billing_doctor.html');
		$tpl->defineDynamicBlock('row');
		$doc_id = $this->get_var('doc_id');
		$idmak = $this->get_var('idmak');
		$bdid = $this->get_var('bdid');
						
		/*$sql ="SELECT  bill_doctor.*, 
			mst_menu.nama,
			mst_menu.harga,
			makanan_d.jumlah
						
			FROM bill_doctor 
			INNER JOIN (makanan_d INNER JOIN mst_menu ON mst_menu.mid = makanan_d.mid)
				ON makanan_d.idmak = bill_doctor.idmak
			WHERE bill_doctor.bdid=$bdid";
		*/
		$sql ="SELECT  bill_doctor.*, 
			person.name_real,
			department.name_short						
			FROM bill_doctor 
			INNER JOIN (person INNER JOIN (emp INNER JOIN (doctor_dept INNER JOIN department ON department.did = doctor_dept.did)
				ON emp.empid = doctor_dept.empid)
				ON emp.pid = person.pid)
				ON person.pid = bill_doctor.doctor_id
			WHERE bill_doctor.bdid=$bdid";
		$rs = $base->dbQuery($sql);
				
		//$sql = "SELECT makanan.* FROM makanan_d INNER JOIN bill_doctor WHERE bdid=$bdid";
		$sql ="SELECT   mst_menu.nama,
				mst_menu.harga,
				makanan_d.jumlah,
				bill_doctor.is_billed,
				bill_doctor.is_closed,
				bill_doctor.sisa_bayar
				FROM makanan_d 
			INNER JOIN  mst_menu ON mst_menu.mid = makanan_d.mid				
			INNER JOIN  bill_doctor ON bill_doctor.idmak = makanan_d.idmak
			WHERE bill_doctor.bdid=$bdid";
		$rs2 = $base->dbQuery($sql);
		$no=1;
		$tot=0;
		$subtot=0;
		$tothrg=0;
		while(!$rs2->EOF){			
			$qty = $rs2->fields['jumlah'];
			$hrg = $rs2->fields['harga'];
			
			if ($rs2->fields['sisa_bayar']!=0 || $rs2->fields['sisa_bayar']!=""){
				//echo"ADA SISA";
				$sisa = $rs2->fields['sisa_bayar'];
				$tpl->assign(array(
					'VSISA' => $sisa,
					'SISA_BAYAR' => $base->getLang('Sisa Bayar'),
					'HIDDEN' => "",
				));
			}
			else{
				//echo"GAK ADA SISA";
				$sisa = "";
				$tpl->assign(array(
					'VSISA' => "",
					'SISA_BAYAR' => $base->getLang('Sisa Bayar'),
					'HIDDEN' => "none",
				));
			}
			
			$tot = $qty*$hrg;
			$subtot+=$tot;			
			$tpl->assignDynamic('row',array(				
				'VNO' => $no,
				'VKET' => $rs2->fields['nama'],
				'VUNIT' => $qty,
				'VSHARGA' => $hrg,				
				'VHARGATOT' => $tot,				
			));			
			$no++;
			$tpl->parseconcatDynamic('row');
			$rs2->movenext();			
		}
		$tothrg=$subtot;
		$tpl->assign(array(
			'TANGGAL' => $base->getLang('Tanggal'),
			'SAVE' => $base->getLang('Simpan'),
			'BACK' => $base->getLang('Kembali'),
			'TOTAL' => $base->getLang('Total Tagihan'),
			'NAMA' => $base->getLang('Nama'),
			'TGL' => $this->get_var('tgl'),
			'DEPT' => $base->getLang('Departemen'),
			'TITLE' => $base->getLang('Pembayaran Dokter'),
			'VTANGGAL' => $rs->fields['date'],
			'VNAMA' => $rs->fields['name_real'],
			'VDEPT' => $rs->fields['name_short'],
			'PAKET_NAME' => $base->getLang('Nama Paket'),
			'UNIT' => $base->getLang('Jumlah'),
			'THARGA' => $base->getLang('Harga'),
			'TPOTONGAN' => $base->getLang('Potongan'),
			'TJUMLAH' => $base->getLang('Total Charge'),
			'STOT1' => $subtot,
			'TOTHRG' => $tothrg,			
			'TOTAL UANG' => $base->getLang('Uang Muka'),			
			'KEMBALIAN' => $base->getLang('Kembalian'),			
			'BDID' => $bdid,			
			'IDMAK' => $idmak,			
			'DOC_ID' => $doc_id,						
			'SID' => MYSID,			
		));
		$this->tpl = $tpl;
	}
	
	function sub_billed($base)	 
	{			
		//$base->db->debug = true;
		$tgl = $this->get_var('tgl');
		$idmak = $this->get_var('idmak');
		$bdid = $this->get_var('bdid');
		$doc_id = $this->get_var('doc_id');
		$total_uang = $this->get_var('total_uang');
		$total = $this->get_var('total');
		$total_kembali = $this->get_var('total_kembali');
		$sisa_bayar = $this->get_var('sisa_bayar');
		$sisa = $this->get_var('sisa');
		$disc = $this->get_var('all_disc');
		//echo $sisa_bayar;				
		if($total_uang!=0 || $total_uang!=""){					
			$sq = "SELECT * FROM bill_doctor WHERE bdid=$bdid";
			$rs = $base->dbQuery($sq);			
			if($sisa_bayar>0){		
				//echo"SISA";			
				$rec['sisa_bayar']=$sisa_bayar;
				$rec['is_billed']="t";				
			}
			else{				
				//echo"GAK SISA";			
				$rec['is_closed']="t";
				$rec['sisa_bayar']=0;
			}			
			$rec['modify_id']=$_SESSION['userdata']->pid;
			$rec['modify_time']=date('Y-m-d H:i:s');
			$rec['discount']=$disc;
			$rec['is_billed']="TRUE";
						
			$sql2 = $base->db->getUpdateSQL($rs,$rec);
			//$base->kcfg['soft_error'] = true;
			//$base->db->beginTrans();
			$ok = $base->dbQuery($sql2);
			if($ok){
				$sqlu = "UPDATE makanan SET is_billed=TRUE WHERE idmak=".$idmak;
				$rs = $base->dbQuery($sqlu);				
			}
			//$base->db->commitTrans();
		}
		//die();				
		$url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].'?mod=konsul_gizi_menu&cmd=manage_menu_list&'. MYSID;
            	if (!headers_sent()) {
            		//die();
                	@header('Location: ' . $url);
                }
		$this->tpl = $tpl;
	}
	
	function sub_daftar_makan_dokper_edit_act($base)
	{
		//$base->db->debug = true;
		$dokper = $this->get_var('dokper');
		//echo $dokper;
		//die();
		
		//print($dokper);
		$mid = $this->get_var('mid');
		$jml = $this->get_var('jml');
		
		$idmak = $base->dbGetOne("SELECT nextval('makanan_idmak_seq')");
		$record['doc_id'] 	= $dokper;				
		$record['idmak'] 	= $idmak;
		$record['is_employee'] 	= 'TRUE';
		$record['doc_id'] 	= $dokper;
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "SELECT * FROM makanan WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record);
		
		
		$sql = "SELECT * FROM makanan_d WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$total=0;
		foreach($mid as $k => $v)
		{
			$rec['is_employee'] 	= 'TRUE';
			//$rec['is_billing'] 	= 'f';
			//$rec['is_family'] 	= '';
			$rec['idmak'] 	= $idmak;
			$rec['mid']		= $v;
			$rec['jumlah']	= $jml[$k];
			//ngitung total tagihan
			$hrg = $base->dbGetOne("SELECT harga FROM mst_menu WHERE mid=$v");
			$total = $total+$rec['jumlah']*$hrg;
			
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$sqli[] = $base->db->getInsertSql($rs, $rec); 
		}
		
		
		//echo $total;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			//echo"$v<br>";
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
				unset($_SESSION['makanan']);
			}
		}
		if($ok)
		{
			$sql2 = "SELECT * FROM bill_doctor WHERE 1=2";
			$rs = $base->dbQuery($sql2);
			$rec_d['doctor_id'] = $dokper;
			$rec_d['total_amount'] = $total;
			$rec_d['date'] = date('Y-m-d');
			$rec_d['idmak'] = $idmak;
			$rec_d['create_id'] = $_SESSION['userdata']->pid;
			$sqli = $base->db->getInsertSql($rs, $rec_d); 
			$ok = $base->dbQuery($sqli);
			$base->db->commitTrans();
			unset($_SESSION['makanan']);
		}
		//die();
		die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');
	}
	function sub_daftar_makan_dokper_edit($base)
	{		
		//unset($_SESSION['makanan']);
		$tpl = $base->_get_tpl('daftar_makan_dokper_edit.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$regpid = $this->get_var('regpid');		
		$keydok = $this->get_var('keydok');
		$dp = new dateparse;
		$tpl->assign('Tutup' , $base->getLang('Tutup'));
		// MENU sementara ------------------------------------------
		#unset($_SESSION['makanan']);
		#print_r($_SESSION['makanan']);
		$no = 1;
		if(empty($_SESSION['makanan']))
		{
			$tpl->assign('rew' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10">'.$base->getLang('Menu belum dipilih').'</td></tr>');
			$tpl->assign('SAVE' , '');			
		}
		if(!empty($_SESSION['makanan']))
		{
			foreach($_SESSION['makanan'] as $k => $v)
			{
				$sql = "SELECT mst_menu.*, mmc.name FROM mst_menu 
								LEFT join mst_menu_cat mmc on (mst_menu.menu_cat_id=mmc.menu_cat_id)
							 	WHERE mid=".$v['mid'];
								//echo "$sql";
				$rs = $base->dbQuery($sql);
				
				$tpl->assignDynamic('rew',array(
					'VNO'		=> $no,
					'VMID'		=> $v['mid'],
					'VMAK'		=> $rs->fields['name'] .' - ' . $rs->fields['nama'],
					'VJML'		=> $v['jml'],
					'VHARGA_S'	=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('rew');
				$no++;
			}
			$tpl->assign('SAVE' , '<input type="submit" name="Submit" value="'.$base->getLang('Simpan').'" class="buttons" onclick="return window.confirm(\''.$base->getLang('Simpan Pesanan Makanan').' ?\');">');
		}
		// ----------------------------------------------------------
				
		$tpl->assign(array(
			'KEYDOK'	=> $keydok,
			'REGPID'	=> $regpid,
			'Tambah_Menu/Makanan'=>$base->getLang('Tambah Menu'),
			'Dokter'=>$base->getLang('Dokter'),
			'Menu'=>$base->getLang('Menu'),
			'Makanan'=>$base->getLang('Makanan'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Harga_Satuan'=>$base->getLang('Harga Satuan'),
			'Tambah_ke_List'=>$base->getLang('Tambah ke List'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	function sub_family_food_add($base)
	{		
		//unset($_SESSION['makanan']);
		//echo"<pre>";
		//print_r($_SESSION['makanan']);
		//echo"</pre>";
		$tpl = $base->_get_tpl('family_food_add.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$regpid = $this->get_var('regpid');		
		$dp = new dateparse;
		//print($regpid);
						
		// MENU sementara ------------------------------------------
		#unset($_SESSION['makanan']);
		#print_r($_SESSION['makanan']);
		$no = 1;
		if(empty($_SESSION['makanan']))
		{
			$tpl->assign('rew' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10">'.$base->getLang('Menu belum dipilih').'</td></tr>');
			$tpl->assign('SAVE' , '');
		}
		if(!empty($_SESSION['makanan']))
		{
			foreach($_SESSION['makanan'] as $k => $v)
			{
				$sql = "SELECT a.*,b.name FROM mst_menu a,mst_menu_cat b WHERE a.menu_cat_id=b.menu_cat_id and a.mid=".$v['mid'];
				$rs = $base->dbQuery($sql);
				
				$tpl->assignDynamic('rew',array(
					'VNO'		=> $no,
					'VMID'		=> $v['mid'],
					'VMAK'		=> $rs->fields['name']." - ".$rs->fields['nama'],
					'VJML'		=> $v['jml'],
					'VHARGA_S'	=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('rew');
				$no++;
			}
			$tpl->assign('SAVE' , '<input type="submit" name="Submit" value="'.$base->getLang('Simpen').'" class="buttons" onclick="return window.confirm(\''.$base->getLang('Simpan Pesanan Makanan').' ?\');">');
		}
		// ----------------------------------------------------------
				
		$tpl->assign(array(
			'KEYDOK'	=> $keydok,
			'VREGPID'	=> $regpid,
			'Tambah_Menu/Makanan'=>$base->getLang('Tambah Menu'),
			'Dokter'=>$base->getLang('Dokter'),
			'Menu'=>$base->getLang('Menu'),
			'Makanan'=>$base->getLang('Makanan'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Harga_Satuan'=>$base->getLang('Harga Satuan'),
			'Tambah_ke_List'=>$base->getLang('Tambah ke List'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	function sub_patient_food_add($base)
	{
				
		//unset($_SESSION['makanan']);
		//echo"<pre>";
		//print_r($_SESSION['makanan']);
		//echo"</pre>";
		$tpl = $base->_get_tpl('patient_food_add.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$regpid = $this->get_var('regpid');		
		$dp = new dateparse;
		//print($regpid);
						
		// MENU sementara ------------------------------------------
		#unset($_SESSION['makanan']);
		#print_r($_SESSION['makanan']);
		$no = 1;
		if(empty($_SESSION['makanan']))
		{
			$tpl->assign('rew' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10">'.$base->getLang('Menu belum dipilih').'</td></tr>');
			$tpl->assign('SAVE' , '');
		}
		if(!empty($_SESSION['makanan']))
		{
			foreach($_SESSION['makanan'] as $k => $v)
			{
				$sql = "SELECT a.*,b.name FROM mst_menu a,mst_menu_cat b WHERE a.menu_cat_id=b.menu_cat_id and a.mid=".$v['mid'];
				$rs = $base->dbQuery($sql);
				
				$tpl->assignDynamic('rew',array(
					'VNO'		=> $no,
					'VMID'		=> $v['mid'],
					'VMAK'		=> $rs->fields['name']." - ".$rs->fields['nama'],
					'VJML'		=> $v['jml'],
					'VHARGA_S'	=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('rew');
				$no++;
			}
			$tpl->assign('SAVE' , '<input type="submit" name="Submit" value="'.$base->getLang('Simpen').'" class="buttons" onclick="return window.confirm(\''.$base->getLang('Simpan Pesanan Makanan').' ?\');">');
		}
		// ----------------------------------------------------------
				
		$tpl->assign(array(
			'KEYDOK'	=> $keydok,
			'VREGPID'	=> $regpid,
			'Tambah_Menu/Makanan'=>$base->getLang('Tambah Menu'),
			'Dokter'=>$base->getLang('Dokter'),
			'Menu'=>$base->getLang('Menu'),
			'Makanan'=>$base->getLang('Makanan'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Harga_Satuan'=>$base->getLang('Harga Satuan'),
			'Tambah_ke_List'=>$base->getLang('Tambah ke List'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}

	function sub_dokper_list ($base)
	{
		// $base->db->debug = true;
		$tpl = $base->_get_tpl('pr_select_dokper.html');

    	$tpl->defineDynamicBlock(array('row'));
		$keyw = strtolower($this->get_var('keydok', ''));

		$sql = "SELECT name_real, pid
				FROM person
				WHERE is_dead = 'f' AND LOWER(name_real) LIKE ('%%{$keyw}%%') AND (is_doctor = 't' OR is_nurse = 't')
				ORDER BY UPPER(name_real)";

		$p = new TeraNavbar($base);
		$maxnum = $base->kcfg['maxnum'];
    	$rs = $p->Execute($sql, $maxnum, $maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");

		if (!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] ."&nbsp;&nbsp;";

			$tpl->assign('PREVNEXT', $l);
		}
		else
			$tpl->assign('PREVNEXT', '');

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>Item Tidak Tersedia !</B></td></tr>');

		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VITEM' 	=> $rs->fields['name_real'],
				'VREGPID'  	=> $rs->fields['pid'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'VKEY'	=> $keydok,
			'Tutup'	=> $base->getLang('Tutup'),
			'SID'	=> MYSID,
		));

    	$this->tpl = $tpl;
	}

	function sub_makanan_act_add_tmp($base)
	{	
		$regpid = $this->get_var('regpid');
		$keydok = $this->get_var('keydok');
		$idmak = $this->get_var('idmak');		
		$mid = $this->get_var('tmp_mid');
		$jml = $this->get_var('tmp_jml');		
		$_SESSION['makanan'][] = array('mid'=>$mid,'jml'=>$jml);		
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi_noheader&cmd=daftar_makan_dokper_edit&regpid=".$regpid."&keydok=".$keydok."&".MYSID."');</script>");
	}
	
	function sub_act_family_food_add($base)
	{	
		$regpid = $this->get_var('regpid');		
		$idmak = $this->get_var('idmak');		
		$mid = $this->get_var('tmp_mid');
		$jml = $this->get_var('tmp_jml');		
		$_SESSION['makanan'][] = array('mid'=>$mid,'jml'=>$jml);		
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi_noheader&cmd=family_food_add&regpid=".$regpid."&".MYSID."');</script>");
	}		
	
		function sub_act_patient_food_add($base)
	{	
		$regpid = $this->get_var('regpid');		
		$idmak = $this->get_var('idmak');		
		$mid = $this->get_var('tmp_mid');
		$jml = $this->get_var('tmp_jml');		
		$_SESSION['makanan'][] = array('mid'=>$mid,'jml'=>$jml);		
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi_noheader&cmd=patient_food_add&regpid=".$regpid."&".MYSID."');</script>");
	}		

	
	function sub_makanan_list($base)
	{
		/*$tpl = $base->_get_tpl('pr_select_menu.html');
    		$tpl->defineDynamicBlock(array('row'));
		
		$keyw = strtolower($this->get_var('keyw',''));
		$sql = "SELECT * FROM mst_menu WHERE lower(nama) like '%%{$keyw}%%'";
		
		$p = new TeraNavbar($base);
    		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
	
		if(!$rs->EOF)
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
		{
		  $tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VITEM' 	=> $rs->fields['nama'] ,
				'VMID'  	=> $rs->fields['mid'],
				'VREGPID'	=> $this->get_var('regpid'),
				'VPID'  	=> $this->get_var('pid'),
				'VIDMAK'	=> $this->get_var('idmak'),
				'SID'   	=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'Nama_Item'=> $base->getLang('nama item'),
			'Tutup'=> $base->getLang('tutup'),
			'Pilih'	=> $base->getLang('Pilih'),
			));*/
			
		$tpl = $base->_get_tpl('pr_select_menu.html'); 		
		$tpl -> defineDynamicBlock('legend_entry');
		
		
		//$tpl -> defineDynamicBlock('legend_entry');
       
        $tpl1 = & $tpl->defineDynamicBlock('grp');
        $tpl2 = & $tpl1->defineDynamicBlock('row');
        
        $legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' => 'Edit Menu'
            ),
            array(
                'img'  => 'images/icon/cancel_admission.gif',
                'desc' => 'Delete Menu'
            )
        );

        $this->assignLegend($tpl, $legend);
	$tpl->assign(array(
	                'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
	                'MENU_NO'         => $base->getLang('No.'),
	                'MENU_NAMA'       => $base->getLang('Nama'),
	                'Pilih'       	  => $base->getLang('Pilih'),
	                'MENU_HARGA'      => $base->getLang('Harga Umum'),
	                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
	                'TIME'    	      => $base->getLang('Waktu'),
	                'MENU_PAKET_ITEM' => $base->getLang('Paket ITem'),
	                'MENU_STATUS'     => $base->getLang('Status makanan'),
					'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
					'Tutup'			  => $base->getLang('Tutup'),
	            )
	        );

       
        //--ORDER BY mst_menu.menu_cat_id, mst_menu.mid

	$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat
			WHERE is_del='f' 
		ORDER BY menu_cat_id";
        
        
       
	$res = $base->dbQuery($sql);
        if (!$res->EOF) {
            	
		while(!$res->EOF) {		
			$tpl->assignDynamic('grp', array(
				'MENU_CAT_ID' => $res->fields['menu_cat_id'],
				'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
			));						
			
			$sql2 = "SELECT a.menu_cat_id, 
					a.mid, 
					a.nama,
		        		a.harga,
		        		a.harga_p,
		        		a.keterangan,
						a.paket_item,
		        		a.status,
		        		a.waktu       				        	
					FROM mst_menu a 
					WHERE a.menu_cat_id = '".$res->fields['menu_cat_id']."'
					AND a.is_del='f'
					ORDER BY a.mid
			";			
			$rs2 = $base->dbQuery($sql2);
			$no2=1;
			
			$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
			if($rs2->EOF){
		
				$tpl1->assignDynamic('row','');
				//$tpl2->parseConcat();
				$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => "",
			                        'VMENU_NO'          => "",
			                        'VMENU_NAMA'        => "",
			                        'VMENU_HARGA'       => "",
			                        'VMENU_HARGA_P'     => "",
			                        'VMENU_KET'         => "",
			                        'VTIME'             => "",
			                        'VMENU_STATUS'      => "",
			                        'VMENU_MID'         => "",
			                        'BEDIT' 	    => "",
			                        'BDELETE' 	    => "",
									'none'			=>"none",
			                        
			                ));	
			}
			else{
				while(!$rs2->EOF){
					//echo"<pre>";
					//print_r($rs2->fields);
					//echo"</pre>";
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					
					/*if($rs2->fields['time']=="t")
						$time = "Lunch";
					elseif($rs2->fields['time']=="f")
						$time = "Dinner";
					else
						$time = "Others";*/
					
					switch($rs2->fields['waktu'])
					{
						case 1: 
							$time = "Lunch";
							break;
						case 2:
							$time = "Dinner";
							break;
						case 3:
							$time = "Breakfast";
							break;
						default:
							$time = "";
					}
					
					
					$paket = "";
					$items_pkt = $this->_load_paket_items($base, $rs2->fields['mid']);
					foreach ($items_pkt as $b) {
						$paket .= $b . "<br>";
					}
								                
							
					$tpl1->assignDynamic('row', array(
									'none'				=> '',
			                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
			                        'VMENU_NO'          => $no,
			                        'VMENU_NAMA'        => $rs2->fields['nama'],
			                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
			                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
			                        'VMENU_KET'         => (empty($paket))?'-':$paket,
			                        'VTIME'             => $time,
			                        'VMENU_STATUS'      => $rs2->fields['status'],
			                        'VMENU_MID'         => $rs2->fields['mid'],
			                        'VREGPID'	    	=> $this->get_var('regpid'),
									'VPID'              => $this->get_var('pidd'),
									'VIDMAK'            => $this->get_var('idmak'),
									'VMID'              => $rs2->fields['mid'],
									'SID'               => MYSID
			                ));										
					
					
					$tpl1->parseConcatDynamic('row');					
					$rs2 -> movenext();				
					$no2++;                
				}	
			}
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $res->moveNext();                	                	             
		}
        } 
        else {
            	$tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);


		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			));
		
		
		
		
		/*
		
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');		
		
		$legend = array(
	            array(
	                	'img'  => 'images/icon/waiting.gif',
	                	'desc' => 'Edit Menu'
	            ),
	            array(
	                	'img'  => 'images/icon/cancel_admission.gif',
	                	'desc' => 'Delete Menu'
	            )
	        );
	        
		$keyw = strtolower($this->get_var('keyw',''));
		$this->assignLegend($tpl, $legend);
		$tpl->assign(array(
	                'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
	                'MENU_NO'         => $base->getLang('No.'),
	                'MENU_NAMA'       => $base->getLang('Nama'),
	                'Pilih'       => $base->getLang('Pilih'),
	                'MENU_HARGA'      => $base->getLang('Harga Umum'),
	                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
	                'TIME'    	  => $base->getLang('Waktu'),
	                'MENU_PAKET_ITEM' => $base->getLang('Paket ITem'),
	                'MENU_STATUS'     => $base->getLang('Status makanan'),
					'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
					
	            )
	        );
		$keyw = strtolower($this->get_var('keyw',''));
		$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat 
		ORDER BY menu_cat_id";
		
		// Build navigation page links.
	        $navbar = new TeraNavBar($base);
	        $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
	        $links = $navbar->getLinks('all', 'on');
	        $nav = '';
	
	        if (!$res->EOF) {
	            	foreach ($links as $link) {
	                	$nav .= $link . '&nbsp;&nbsp;';
			}
	
		        $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));        		            		
	    		while (!$res->EOF)
	    		{
	    			$tpl->assignDynamic('grp', array(
					'MENU_CAT_ID' => $res->fields['menu_cat_id'],
					'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
				));						
				
	    			//$sql = "SELECT * FROM mst_menu WHERE lower(nama) like '%%{$keyw}%%'";    			
	    			$sql2 = "SELECT A.* 
						FROM mst_menu A
						WHERE A.menu_cat_id = ".$res->fields['menu_cat_id']."
						ORDER BY A.menu_cat_id
				";
				
					//--AND lower(mst_menu.nama) like '%%{$keyw}%%'
				//echo $sql2 . '<br>';
	      			$rs2 = $base->dbQuery($sql2);
				if($rs2->EOF)
				{
					$tpl1->assign('row','');
				}
				$no=1;
				while(!$rs2->EOF){
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					
					if($rs2->fields['time']=="t")
						$time = "Lunch";
					else
						$time = "Dinner";
					
					$paket = "";
					$items_pkt = $this->_load_paket_items($base, $rs2->fields['mid']);
					foreach ($items_pkt as $b) {
						$paket .= $b . "<br>";
					}
				    	
				    	
					$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
			                        'VMENU_NO'          => $no,
			                        'VMENU_NAMA'        => $rs2->fields['nama'],
			                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
			                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
			                        //'VMENU_KET'         => $rs2->fields['keterangan'],
			                        'VMENU_KET'         => $paket,
			                        'VTIME'             => $time,
			                        'VMENU_STATUS'      => $rs2->fields['status'],
			                        'VMENU_MID'         => $rs2->fields['mid'],
			                        'VREGPID'	    => $this->get_var('regpid'),
					        'VPID'              => $this->get_var('pidd'),
					        'VIDMAK'            => $this->get_var('idmak'),
					        'VMID'              => $rs2->fields['mid'],
			                        'SID'               => MYSID
			                ));										                
					$tpl1->parseConcatDynamic('row');	
					$rs2 -> movenext();
					$no++;                
				}	
				$tpl->parseConcatDynamic('grp');
				$tpl2->emptyparsedpage();
		                $res->moveNext();                	                	             
		  		
		  		$tpl->assign(array(
			  	'Nama Item'	=>$base->getLang('nama item'),
				'Tutup'		=>$base->getLang('tutup'),
			  	));
			}
		}
		
		*/
		
		
		$tpl->assign('PREVNEXT', $nav);
    	$this->tpl = $tpl;
	}
	
	function sub_makanan_list2($base)
	{		
		$base->db->debug=true;
		$tpl = $base->_get_tpl('patient_select_menu.html'); 		
		$tpl -> defineDynamicBlock('legend_entry');
		
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');
		$waktu = @intval($this->get_var('waktu'));
		$idmak = $this->get_var('idmak');
		$regpid = $this->get_var('regpid');
		$is_family = $this->get_var('is_family');
		
		
		$legend = array(
				array(
						'img'  => 'images/icon/waiting.gif',
						'desc' => 'Edit Menu'
				),
				array(
						'img'  => 'images/icon/cancel_admission.gif',
						'desc' => 'Delete Menu'
				)
		);

		$this->assignLegend($tpl, $legend);
		$tpl->assign(array(
					'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
					'MENU_NO'         => $base->getLang('No.'),
					'MENU_NAMA'       => $base->getLang('Nama'),
					'Pilih'       	  => $base->getLang('Pilih'),
					'MENU_HARGA'      => $base->getLang('Harga Umum'),
					'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
					'TIME'    	      => $base->getLang('Waktu'),
					'MENU_PAKET_ITEM' => $base->getLang('Paket ITem'),
					'MENU_STATUS'     => $base->getLang('Status makanan'),
					'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
					'Tutup'			  		=> $base->getLang('Tutup'),
					'JUMLAH'					=> $base->getLang('Jumlah'),
	        ));

        //--ORDER BY mst_menu.menu_cat_id, mst_menu.mid

		$sql = "SELECT 	DISTINCT(a.menu_cat_id) AS menu_cat_id, a.name AS menu_cat_name
						FROM mst_menu_cat a, mst_menu b
						WHERE a.is_del='f'
							AND a.menu_cat_id=b.menu_cat_id
							--AND b.waktu='$waktu' 
						ORDER BY a.menu_cat_id";
        
		$res = $base->dbQuery($sql);
		if (!$res->EOF) {
			while(!$res->EOF) {	
			$no = 1;	
				$tpl->assignDynamic('grp', array(
					'MENU_CAT_ID' => $res->fields['menu_cat_id'],
					'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
				));						
				
				$sql2 = "SELECT a.menu_cat_id,a.mid,a.nama,a.harga,
										a.harga_p,a.keterangan,a.paket_item,
										a.status,a.waktu
								FROM mst_menu a 
								WHERE a.menu_cat_id = '".$res->fields['menu_cat_id']."'
										AND a.is_del='f'
										--AND a.waktu='$waktu'
								ORDER BY a.mid";
											
				$rs2 = $base->dbQuery($sql2);
				$no2=1;
				
				$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
				if($rs2->EOF){
			
					$tpl1->assignDynamic('row','');
					//$tpl2->parseConcat();
					$tpl1->assignDynamic('row', array(
										'VMENU_ROW_BGCOLOR' => "",
										'VMENU_NO'          => "",
										'VMENU_NAMA'        => "",
										'VMENU_HARGA'       => "",
										'VMENU_HARGA_P'     => "",
										'VMENU_KET'         => "",
										'VTIME'             => "",
										'VMENU_STATUS'      => "",
										'VMENU_MID'         => "",
										'BEDIT' 	    	=> "",
										'BDELETE' 	    	=> "",
										'none'				=>"none",
																
												));	
				}
				else{
					while(!$rs2->EOF){
						$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
	 
						switch($rs2->fields['waktu'])
						{
							case 1:
								$time = "Lunch";
								break;
							case 2:
								$time = "Dinner";
								break;
							case 3:
								$time = "Breakfast";
								break;
							case 4:
                                $time = "Snack Pagi";
								break;
							case 5:
                                $time = "Snack Siang";
								break;
							case 6:
                                $time = "Snack Malam";
                                break;
							default:
								$time = "";
						}
						
						$paket = "";
						$items_pkt = $this->_load_paket_items($base, $rs2->fields['mid']);
						foreach ($items_pkt as $b) {
							$paket .= $b . "<br>";
						}

						$all = $this->get_var('all');
	
						if($this->get_var('act')=='add')
						{
							$nama_escaped = addslashes(htmlspecialchars($rs2->fields['nama']));
							$mid_val      = intval($rs2->fields['mid']);

							$select = "<input class='btn btn-default' type='button' value='Select'
										onclick=\"addToCart($mid_val, '$nama_escaped'); return false;\">";
						}
						else if($this->get_var('act')=='edit')
						{
							$select = "<input class=\"btn btn-default\" type=\"button\" class=\"buttons\" value=\"Select\"
														onClick=\"window.location.replace('?mod=konsul_gizi&cmd=patient_food_edit_act".
														"&is_family=".$is_family."".
														"&mid=".$rs2->fields['mid']."&jml='+GetObjectByName('jml').value+'&mdid=".$this->get_var('mdid').
														"&regpid=".$regpid."&waktu=".$waktu."&idmak=".$idmak."".
														"&MYSID');\" />";
						}
							
						$tpl1->assignDynamic('row', array(
								'none'							=> '',
								'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
								'VMENU_NO'          => $no++,
								'VMENU_NAMA'        => $rs2->fields['nama'],
								'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
								'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
								'VMENU_KET'         => (empty($paket))?'-':$paket,
								'VTIME'             => $time,
								'VMENU_STATUS'      => $rs2->fields['status'],
								'VMENU_MID'         => $rs2->fields['mid'],
								'VREGPID'	    	=> $this->get_var('regpid'),
								'VIDMAK'            => $idmak,
								'VMID'              => $rs2->fields['mid'],
								'SELECT'			=> $select,
								'VWAKTU_DATA'       => intval($rs2->fields['waktu']),
								'SID'               => MYSID
						));										
						
						$tpl1->parseConcatDynamic('row');					
						$rs2 -> movenext();				
						$no2++;                
					}	
				}
				$tpl->parseConcatDynamic('grp');
				$tpl2->emptyparsedpage();
				$res->moveNext();               	                	             
			}
			
		} 
		else {
			$tpl->assign('row', '');
			$tpl->assign('grp', $base->getLang('Data Tidak Ada'));
		}

		$tpl->assign('PREVNEXT', $nav);

		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			'VREGPID'           => $regpid,
			'VIDMAK'            => $idmak,
			'IS_FAMILY'         => $is_family,
			'VSID'              => MYSID,
			'VHIDE_WAKTU_FIELD' => ($this->get_var('act') == 'edit') ? 'display:none;' : '',
			));

		$tpl->assign('PREVNEXT', $nav);
    	$this->tpl = $tpl;
	}
	
	function sub_family_food_add_act($base)
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');		
		$mid = $this->get_var('mid');
		$jml = $this->get_var('jml');
		print($regpid);
		$idmak = $base->dbGetOne("SELECT nextval('makanan_idmak_seq')");
		$record['idmak'] 	= $idmak;
		$record['regpid'] 	= $regpid;		
		$record['is_family'] 	= "TRUE";
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "SELECT * FROM makanan WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record);		
		
		$sql = "SELECT * FROM makanan_d WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		foreach($mid as $k => $v)
		{
			$rec['is_employee'] 	= "";
			$rec['is_family'] 	= 'TRUE';
			$rec['is_billing'] 	= 'TRUE';
			$rec['idmak'] 		= $idmak;
			$rec['mid']		= $v;
			$rec['jumlah']		= $jml[$k];
			$rec['create_id'] 	= $_SESSION['userdata']->pid;
			$rec['modify_id'] 	= $_SESSION['userdata']->pid;
			$sqli[] 	= $base->db->getInsertSql($rs, $rec); 
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
				unset($_SESSION['makanan']);
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
			unset($_SESSION['makanan']);
		}
		//die();
		die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');
	}
	
	function sub_patient_food_add_act($base)
	{
	//	 if($this->S['userdata']->pid == 1)$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$mid = $this->get_var('mid');
		$jml = $this->get_var('jml');
		$idmak = $this->get_var('idmak');
		$waktu = $this->get_var('waktu');
		$is_family = $this->get_var('is_family');
		$all = $this->get_var('all');


		//NEW RHX GIZI
		if ($all=='t') {
			$arr_regpid = explode(',', $regpid);
			$arr_idmak = explode(',', $idmak);

			foreach ($arr_regpid as $key => $value) {
				$idmak = $base->dbGetOne("SELECT idmak FROM makanan WHERE regpid = ".$value);

				//cek pernah pesan makanan atau belum
				$mdid = $base->dbGetOne("SELECT mdid FROM makanan_d WHERE waktu_d = ".$waktu." AND idmak = ".$idmak);

				if ($mdid) {
					$sql = "SELECT * FROM makanan_d WHERE mdid = $mdid";
					$rs  = $base->db->Execute($sql);

					if ($is_family!=''){
						$rec['is_family'] 	= 't';
						$rec['is_billing'] 	= 't';
					}
					$rec['idmak'] 		= $idmak;
					$rec['mid']			= $mid;
					$rec['jumlah']		= $jml;
					$rec['waktu_d']		= $waktu;
					$rec['create_id'] 	= $_SESSION['userdata']->pid;
					$rec['modify_id'] 	= $_SESSION['userdata']->pid;
					$sqli 	= $base->db->getUpdateSQL($rs, $rec); 
					$base->kcfg['soft_error'] = true;
					$base->db->beginTrans();
					
					$ok = $base->dbquery($sqli);
				}else{
					$sql = "SELECT * FROM makanan_d WHERE 1=2";
					$rs  = $base->dbQuery($sql);

					if ($is_family!=''){
						$rec['is_family'] 	= 't';
						$rec['is_billing'] 	= 't';
					}
					$rec['idmak'] 		= $idmak;
					$rec['mid']			= $mid;
					$rec['jumlah']		= $jml;
					$rec['waktu_d']		= $waktu;
					$rec['create_id'] 	= $_SESSION['userdata']->pid;
					$rec['modify_id'] 	= $_SESSION['userdata']->pid;
					$sqli 	= $base->db->getInsertSql($rs, $rec); 

					$base->kcfg['soft_error'] = true;
					$base->db->beginTrans();
					
					$ok = $base->dbquery($sqli);
				}
			}
		}else{


			//NEW JIKA SUDAH ADA DIKONDISIKAN RUBAH SAJA JANGAN TAMBAH LAGI [12/01/2021]
			$findOrder = $base->dbGetone("SELECT COUNT(idmak) FROM makanan_d WHERE idmak = '$idmak' AND waktu_d = '$waktu' LIMIT 1");
			if($findOrder == 0) {


			$sql = "SELECT * FROM makanan_d WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			
			//$rec['is_employee'] 	= "";
			if ($is_family!=''){
				$rec['is_family'] 	= 't';
				$rec['is_billing'] 	= 't';
			}
			//$rec['is_family'] 	= ($is_family=='t')?'t':'';
			//$rec['is_billing'] 	= ($is_family=='t')?'t':'';
			$rec['idmak'] 		= $idmak;
			$rec['mid']			= $mid;
			$rec['jumlah']		= $jml;
			$rec['waktu_d']		= $waktu;
			$rec['create_id'] 	= $_SESSION['userdata']->pid;
			$rec['modify_id'] 	= $_SESSION['userdata']->pid;
			$sqli 	= $base->db->getInsertSql($rs, $rec); 

			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			$ok = $base->dbquery($sqli);

			} else {

				$rec['mid']     = $mid;
                		$rec['jumlah']  = $jml;
                		$rec['modify_id']       = $_SESSION['userdata']->pid;
				$rec['waktu_d'] = $waktu;	
                		$sql = "SELECT * FROM makanan_d WHERE idmak='$idmak'";
                		$rs  = $base->db->Execute($sql);

                		$updSql         = $base->db->GetUpdateSQL($rs, $rec);
				$base->db->beginTrans();
				$ok = $base->dbquery($updSql);

			}
		}
		//NEW RHX GIZI
			
		if($base->db->debug)	
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		//if error ...
		if (!$ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = false;	
		/*die("<script language='javascript'>window.opener.location.reload();window.close();</script>");*/
		$from_editmenu = $this->get_var('from_editmenu');

		if ($all == 't') {
			die('<script>alert("Menu Makanan Sudah Dipesan."); window.close();</script>');
		} elseif ($from_editmenu == '1') {
			die('<script>window.opener.location.reload(); window.close();</script>');
		} else {
			die('<script>window.location.replace(\'?mod=makanan&cmd=patient_food_list'
				. '&is_family=' . $is_family
				. '&regpid=' . $regpid
				. '&waktu=' . $waktu
				. '&idmak=' . $idmak
				. '&' . MYSID . '\');</script>');
		}
	}
	
	function sub_patient_food_edit_act($base)
	{
		#$base->db->debug = true;
		$mid = @intval($this->get_var('mid'));
		$jml = @intval($this->get_var('jml'));
		$mdid = @intval($this->get_var('mdid'));
		$regpid = @intval($this->get_var('regpid'));
		$idmak = @intval($this->get_var('idmak'));
		$waktu = @intval($this->get_var('waktu'));
		$is_family = $this->get_var('is_family');

		$rec['mid']	= $mid;
		$rec['jumlah']	= $jml;
		$rec['modify_id'] 	= $_SESSION['userdata']->pid;
		
		$sql = "SELECT * FROM makanan_d WHERE mdid=$mdid";
		$rs  = $base->db->Execute($sql);

		$updSql 	= $base->db->GetUpdateSQL($rs, $rec); 
		
		$base->db->beginTrans();
		$base->kcfg['soft_error'] = true;
		
		$rs = $base->dbquery($updSql);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if(!$rs)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
			
    $base->kcfg['soft_error'] = false;
		
		//if error ...
		if ($rs == FALSE)
		{
			 $this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		}
		
		/*die("<script language='javascript'>window.opener.location.reload();window.close();</script>");*/
		die('<script language="javascript">	window.location.replace(\'?mod=makanan&cmd=patient_food_list&is_family='.$is_family.'&regpid='.$regpid.'&waktu='.$waktu.'&idmak='.$idmak.'&'.MYSID.'\');</script>');

		
	}
	
	
	function sub_daftar_makan_dokper_delete($base)
	{
		$idmak = $this->get_var('idmak');	//die("idmak=".$idmak);
		$sqld[] = "DELETE FROM makanan_d WHERE idmak=".$idmak;
		$sqld[] = "DELETE FROM makanan WHERE idmak=".$idmak;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqld as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
		}
		die('<script language="javascript">
			window.location.replace(\'?mod=konsul_gizi&cmd=daftar_makan_dokper&'.MYSID.'\');
			</script>');
	}
  // }}}
	
	/*
	 *	author			: dadan
	 *	create_date	: 2008-04-17
	 */
	 
	function sub_patient_food_delete($base) /**/
	{
		#$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$mdid = $this->get_var('mdid');
		$idmak = $this->get_var('idmak');
		$waktu = $this->get_var('waktu');
		$is_family = $this->get_var('is_family');
		
		$sqld = "DELETE FROM makanan_d WHERE mdid='".$mdid."'";
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqld);
		
		if($base->db->debug)	
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if(!$ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		$base->kcfg['soft_error'] = true;
		die('<script language="javascript">	window.location.replace(\'?mod=konsul_gizi_noheader&cmd=edit_menu&regpid='.$regpid.'&idmak='.$idmak.'&'.MYSID.'\');</script>');
			
	} /*}}}*/



	function sub_list_etiket_gizi_ranap($base)
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$dt  = new dateparse;
		$tpl = $base->_get_tpl('list_etiket_gizi_ranap_new2.html');

		$is_print = $this->get_var('is_print', '', 'txt');
		$filter_warna = $this->get_var('filter_warna', '', 'txt');

		if ($is_print == 'yes')
			$tpl = $base->_get_tpl('list_etiket_gizi_ranap_prn.html');

		$is_excel = $this->get_var('is_excel');
		if ($is_excel) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=list_etiket_gizi_ranap.xls');
			$tpl      = $base->_get_tpl('list_etiket_gizi_ranap_xls.html');
			$filename = $base->kcfg['basedir'] . "/images/style.css";
			$fd       = fopen($filename, "r");
			$css      = fread($fd, filesize($filename));
			fclose($fd);
			$tpl->assign('STYLE.CSS', $css);
		}

		$tpl->defineDynamicBlock('row');
		$colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";

		$sql    = "SELECT class_name, hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas  = $base->dbquery($sql);

		$sql_ruangan = "SELECT TRIM(room_prefix), TRIM(room_prefix)
						FROM hotel_room
						GROUP BY TRIM(room_prefix)
						ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);

		$rs_waktu = $base->dbQuery("SELECT 'PAGI',3
			UNION ALL SELECT 'SIANG',1
			UNION ALL SELECT 'MALAM',2
			UNION ALL SELECT 'SNACK PAGI',4
			UNION ALL SELECT 'SNACK SIANG',5
			UNION ALL SELECT 'SNACK MALAM',6
			-- FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
			UNION ALL SELECT 'MINUM MALAM',7
			-- FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END
			");
		$cbwaktu = $rs_waktu->getMenu2('waktu', $this->get_var('waktu'), true, 0, true, 'class="textbox" id="waktu"');

		$rs_menu = $base->dbQuery("SELECT nama, mid FROM mst_menu WHERE is_del IS FALSE ORDER BY nama");
		$cbmenu  = $rs_menu->getMenu2('menu', $this->get_var('menu'), true, 0, true, 'class="textbox" id="menu"');

		$tpl->assign('waktu', $this->get_var('waktu', ''));
		$lantai   = $base->dbQuery("SELECT nurse_station_name, hnsid FROM hotel_nurse_station");
		$cblantai = $lantai->getMenu2('hnsid', $this->get_var('hnsid'), true, 0, true, 'class="textbox" id="hnsid"');
		$tpl->assign('CBLANTAI', $cblantai);

		$diet    = $this->get_var('diet');
		$rs_diet = $base->dbQuery("SELECT nama_diet, mdid FROM mst_diet WHERE is_aktif = 't' ORDER BY nama_diet");
		$cb_diet = $rs_diet->getMenu2('diet', $diet, true, 0, true, 'class="textbox" id="diet"');

		$bentuk_makanan = $this->get_var('bentuk_makanan');
		$rs_bm          = $base->dbQuery("SELECT bentuk_makanan FROM mst_bentuk_makanan ORDER BY bentuk_makanan");
		$cb_bm          = $rs_bm->getMenu2('bentuk_makanan', $bentuk_makanan, true, 0, true, 'class="textbox" id="bentuk_makanan"');

		$penjamin = $this->get_var('penjamin');
		$rs_firm  = $base->dbQuery("SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name");
		$cb_firm  = $rs_firm->getMenu2('penjamin', $penjamin, true, 0, true, 'class="textbox" id="penjamin"');

		$waktu_val = $this->get_var('waktu');
		// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
		$vis = ['pagi' => 'none', 'siang' => 'none', 'malam' => 'none',
				's_pagi' => 'none', 's_siang' => 'none', 's_malam' => 'none', 'minum' => 'none'];
		$waktu_key_map = [3 => 'pagi', 1 => 'siang', 2 => 'malam',
						4 => 's_pagi', 5 => 's_siang', 6 => 's_malam', 7 => 'minum'];
		// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END
		if ($waktu_val && isset($waktu_key_map[$waktu_val])) {
			$vis[$waktu_key_map[$waktu_val]] = '';
		} else {
			foreach ($vis as &$v) $v = '';
			unset($v);
		}

		#Ridwan - Optimalisasi 25 Agustus 2026
		$stgl_order = $this->get_var('stanggal_order',date('d-m-Y', strtotime('-2 month')));
                $etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));

		$this->_infors($base, $tpl);
		$tpl->assign([
			'CBWAKTU'           => $cbwaktu,
			'CBMENU'            => $cbmenu,
			'CB_DIET'           => $cb_diet,
			'CB_BENTUK_MAKANAN' => $cb_bm,
			'CB_FIRM'           => $cb_firm,
			'COL'               => $waktu_val ? '0' : '7', // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
			'pagi'              => $vis['pagi'],
			'siang'             => $vis['siang'],
			'malam'             => $vis['malam'],
			'snack_pagi'        => $vis['s_pagi'],
			'snack_siang'       => $vis['s_siang'],
			'snack_malam'       => $vis['s_malam'],
			'minum_malam'       => $vis['minum'], // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
			'TITLE'             => $base->getLang('LIST PESANAN GIZI PASIEN'),
			'KELAS'             => $base->getLang('Kelas'),
			'RUANG_/_KAMAR'     => $base->getLang('Ruang'),
			'NO._TEMPAT_TIDUR'  => $base->getLang('No Tempat Tidur'),
			'NAMA_PASIEN'       => $base->getLang('Nama Pasien'),
			'NO_PASIEN'         => $base->getLang('No.RM'),
			'KAMAR_MIN'         => $base->getLang('Kamar Diminta'),
			'TANGGAL_REG'       => $base->getLang('Tanggal Registrasi'),
			'PENJAMIN'          => $base->getLang('Penjamin'),
			'DOKTER'            => $base->getLang('Dokter'),
			'DIAGNOSA_AWAL'     => $base->getLang('Diagnosa Awal'),
			'FUNGSI'            => $base->getLang('Fungsi'),
			'RUANGAN'           => $base->getLang('Ruangan'),
			'VKELAS'            => $kelas->getMenu2('kelas', $this->get_var('kelas'), true, 0, true, 'class="textbox" id="kelas"'),
			'COMBORUANGAN'      => $ruangan->getMenu2('ruangan', $this->get_var('ruangan'), true, 0, true, 'class="textbox" id="ruangan"'),
			#Ridwan - Optimalisasi 25 Agustus 2026
			'SCARI_TANGGAL'     => $base->getLang('Periode Tanggal Registrasi'),
			'VSCARI_TANGGAL'                => $stgl_order,
			'VECARI_TANGGAL'                => $etgl_order,
			'ECARI_TANGGAL'         => $base->getLang('s/d'),

			'VPID'              => $this->get_var('pid'),
			'VNAMA'             => $this->get_var('nama'),
			'SID'               => MYSID,
			'DISP_ADMIN'        => ($this->S['userdata']->pid == 1) ? '' : 'style="display: none;"',
		]);

		$pid    = preg_replace("/\D/", "", $this->get_var('pid'));
		$regpid = $this->get_var('regpid');
		$nm     = strtolower($this->get_var('nama'));

		if (1 == 2) {
			$tpl->assign('row', '<tr><td colspan="9" align="center">Silakan klik tombol tampil untuk melihat data.</td></tr>');
			$tpl->assign('PREVNEXT', '');
			$tpl->assign('disp_print_all', 'display:none;');
		} else {
			$sql_search = '';
			$almt = strtolower($this->get_var('$alamat'));
			if ($pid && !$nm && !$almt)   $sql_search = "a.pid='$pid' AND ";
			if ($nm && !$pid && !$almt)   $sql_search = "LOWER(e.name_real) LIKE '%%$nm%%' AND ";
			if ($almt && !$pid && !$nm)   $sql_search = "LOWER(e.addr_str) LIKE '%%$almt%%' AND ";

			$addsql  = '';
			$addsql2 = '';

			if ($penjamin != '')   $addsql  .= " AND f.ifirm_id=$penjamin";

			$kelas_val   = $this->get_var('kelas');
			$ruangan_val = $this->get_var('ruangan');
			if ($kelas_val != '')   $addsql .= " AND b.hcid='" . $kelas_val . "'";
			if ($ruangan_val != '') $addsql .= " AND c.room_prefix = '$ruangan_val'";

			$tpl->assign('disp_print_all',
				(($kelas_val != '') || ($ruangan_val != '')) ? '' : 'display:none;');

			if ($regpid)            $addsql .= " AND a.regpid IN ($regpid)";
			if ($this->get_var('hnsid') != '') $addsql .= " AND c.hnsid = '" . $this->get_var('hnsid') . "'";

			if ($filter_warna === 'pink') {
				// Hanya pasien yang belum punya makanan sama sekali
				$addsql .= " AND NOT EXISTS (
					SELECT 1 FROM makanan mk
					JOIN makanan_d mkd ON mk.idmak = mkd.idmak
					WHERE mk.regpid = a.regpid
				)";
			} elseif ($filter_warna === 'kuning') {
				// Pasien yang ordernya berubah DAN order terbaru belum diisi menu
				$addsql .= " AND EXISTS (
					SELECT 1 FROM (
						SELECT r.regpid,
							(r.prev_idmak IS NOT NULL AND (
								COALESCE(r.diagnosa,'') <> COALESCE(r.prev_diagnosa,'') OR
								COALESCE(r.diet,'') <> COALESCE(r.prev_diet,'') OR
								COALESCE(r.keterangan_perawat,'') <> COALESCE(r.prev_keterangan_perawat,'') OR
								COALESCE(r.bentuk_makanan,'') <> COALESCE(r.prev_bentuk_makanan,'')
							)) AS is_changed
						FROM (
							SELECT regpid, diagnosa, diet, keterangan_perawat, bentuk_makanan,
								LAG(idmak) OVER(PARTITION BY regpid ORDER BY idmak ASC) as prev_idmak,
								LAG(diagnosa) OVER(PARTITION BY regpid ORDER BY idmak ASC) as prev_diagnosa,
								LAG(diet) OVER(PARTITION BY regpid ORDER BY idmak ASC) as prev_diet,
								LAG(keterangan_perawat) OVER(PARTITION BY regpid ORDER BY idmak ASC) as prev_keterangan_perawat,
								LAG(bentuk_makanan) OVER(PARTITION BY regpid ORDER BY idmak ASC) as prev_bentuk_makanan,
								ROW_NUMBER() OVER(PARTITION BY regpid ORDER BY idmak DESC) as rn
							FROM makanan
						) r
						WHERE r.rn = 1 AND r.regpid = a.regpid
					) chg WHERE chg.is_changed = true
				)";
			}

			$sql_last_idmak = "(SELECT regpid, MAX(idmak) AS max_idmak FROM makanan GROUP BY regpid)";

			// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
			if ($waktu_val == 7) {
				// Minum Malam bersumber dari makanan_extra.jenis_minuman (bukan makanan_d)
				$addsql2 = "a.regpid IN(SELECT mk.regpid FROM makanan mk
                                        JOIN makanan_extra me ON mk.idmak = me.idmak
                                        JOIN $sql_last_idmak lm ON lm.regpid = mk.regpid AND lm.max_idmak = mk.idmak
                                        WHERE COALESCE(me.jenis_minuman, '') <> '' GROUP BY mk.regpid) AND ";
			} elseif ($waktu_val) {
			// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END
				if ($this->get_var('menu')) {
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a
                                                JOIN makanan_d b ON a.idmak = b.idmak
                                                JOIN $sql_last_idmak lm ON lm.regpid = a.regpid AND lm.max_idmak = a.idmak
                                                WHERE b.waktu_d = " . $waktu_val . " AND b.mid = " . $this->get_var('menu') . " GROUP BY a.regpid) AND ";
				} else {
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a
                                                JOIN makanan_d b ON a.idmak = b.idmak
                                                JOIN $sql_last_idmak lm ON lm.regpid = a.regpid AND lm.max_idmak = a.idmak
                                                WHERE b.waktu_d = " . $waktu_val . " GROUP BY a.regpid) AND ";
				}
			} else {
				if ($this->get_var('menu')) {
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a
                                                JOIN makanan_d b ON a.idmak = b.idmak
                                                JOIN $sql_last_idmak lm ON lm.regpid = a.regpid AND lm.max_idmak = a.idmak
                                                WHERE b.mid = " . $this->get_var('menu') . " GROUP BY a.regpid) AND ";
				}
			}

			if ($diet != '')            $addsql2 .= " a.regpid IN (SELECT m.regpid FROM makanan m WHERE m.idmak = (SELECT MAX(idmak) FROM makanan WHERE regpid = m.regpid) AND m.mdid LIKE '%{$diet}%') AND ";
                        if ($bentuk_makanan != '')  $addsql2 .= " a.regpid IN (SELECT m.regpid FROM makanan m WHERE m.idmak = (SELECT MAX(idmak) FROM makanan WHERE regpid = m.regpid) AND m.bentuk_makanan = '{$bentuk_makanan}') AND ";

			$sql = "WITH base AS (SELECT * FROM (
					SELECT a.req_hcid, b.hcid, a.regpid, a.pid, e.name_real, e.name_marga,
						a.current_dept_nr, a.current_bed_nr, a.bill_status,
						b.is_temp_closed AS class_closed,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE b.class_name END) AS class_name,
						e.sex, a.is_in_dept, a.is_inpatient,
						c.is_temporary_closed AS room_closed,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE c.room_prefix END) AS room_prefix,
						c.hrid, c.room_nr,
						d.is_temporary_closed AS bed_closed, d.hbid, d.status, d.bed_nr,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE d.bed_prefix END) AS description,
						a.reg_date, d.start_booked, a.ifirm_id, f.ifirm_name,
						a.doctor_id, a.referrer_notes, a.reg_status,
						a.validator_date, a.discharge_date, a.konfirmasi_perawat,
						e.date_birth,
						get_age_tera(e.date_birth) AS age

						,CASE WHEN EXISTS (
							SELECT 1
							FROM makanan mk
							JOIN makanan_d mkd ON mk.idmak = mkd.idmak
							WHERE mk.regpid = a.regpid
						) THEN 1 ELSE 0 END AS has_food

						-- Cek apakah order TERBARU sudah ada menu makanan-nya
						,CASE WHEN EXISTS (
							SELECT 1
							FROM makanan mk
							JOIN makanan_d mkd ON mk.idmak = mkd.idmak
							WHERE mk.regpid = a.regpid
							AND mk.idmak = (SELECT MAX(idmak) FROM makanan WHERE regpid = a.regpid)
						) THEN 1 ELSE 0 END AS has_food_latest
						
						, COALESCE(chg.is_changed, false) AS is_changed

					FROM regpatient a
					LEFT JOIN hotel_bed d       ON a.current_bed_nr = d.hbid AND d.is_del <> 't'
					LEFT JOIN hotel_room c      ON d.hrid = c.hrid
					LEFT JOIN hotel_class b     ON c.hcid = b.hcid
					LEFT JOIN insurance_firm f  ON a.ifirm_id = f.ifirm_id
					INNER JOIN person e         ON a.pid = e.pid
					
					-- Pengecekan Perubahan Data Order Gizi
					LEFT JOIN (
						SELECT r.regpid,
							(r.prev_idmak IS NOT NULL AND (
								COALESCE(r.diagnosa,'') <> COALESCE(r.prev_diagnosa,'') OR
								COALESCE(r.diet,'') <> COALESCE(r.prev_diet,'') OR
								COALESCE(r.keterangan_perawat,'') <> COALESCE(r.prev_keterangan_perawat,'') OR
								COALESCE(r.bentuk_makanan,'') <> COALESCE(r.prev_bentuk_makanan,'')
							)) AS is_changed
						FROM (
							SELECT x.regpid,
								x.diagnosa, x.diet, x.keterangan_perawat, x.bentuk_makanan,
								LAG(x.idmak) OVER(PARTITION BY x.regpid ORDER BY x.idmak ASC) as prev_idmak,
								LAG(x.diagnosa) OVER(PARTITION BY x.regpid ORDER BY x.idmak ASC) as prev_diagnosa,
								LAG(x.diet) OVER(PARTITION BY x.regpid ORDER BY x.idmak ASC) as prev_diet,
								LAG(x.keterangan_perawat) OVER(PARTITION BY x.regpid ORDER BY x.idmak ASC) as prev_keterangan_perawat,
								LAG(x.bentuk_makanan) OVER(PARTITION BY x.regpid ORDER BY x.idmak ASC) as prev_bentuk_makanan,
								ROW_NUMBER() OVER(PARTITION BY x.regpid ORDER BY x.idmak DESC) as rn
							/*Ridwan - Optimalisasi 25 Agustus 2026*/
							FROM makanan x JOIN regpatient rp ON (x.regpid = rp.regpid)
							WHERE DATE(rp.reg_date) BETWEEN DATE('".$stgl_order."') AND date('".$etgl_order."')
						) r
						WHERE r.rn = 1
					) chg ON chg.regpid = a.regpid

					WHERE {$sql_search}
						(a.is_inpatient = 't') AND
						{$addsql2}
						a.is_discharged = 'f'
						{$addsql}
						/*Ridwan - Optimalisasi 25 Agustus 2026*/
						AND DATE(a.reg_date) BETWEEN DATE('".$stgl_order."') AND date('".$etgl_order."')
				) AS subquery
				)

				SELECT * FROM base
				-- PENGURUTAN: Pink (has_food=0) -> Kuning (is_changed=true) & putih (sesui urutan ruangan namun kuning didahulukan)
				ORDER BY
					CASE
						WHEN has_food = 0 THEN 0  -- Prioritas 0: Merah
						ELSE 1                    -- Prioritas 1: Kuning dan Putih digabung
					END ASC,

					CASE WHEN has_food = 0 THEN reg_date END DESC,

					CASE WHEN has_food != 0 THEN room_prefix END ASC,
					CASE WHEN has_food != 0 THEN room_nr END ASC,
					CASE 
						WHEN has_food != 0 AND is_changed = true AND has_food_latest = 0 THEN 1 
						ELSE 2 
					END ASC,
					reg_date DESC";

			$sql_hide = "SELECT a.req_hcid, b.hcid, a.regpid, a.pid, e.name_real, e.name_marga,
						a.current_dept_nr, a.current_bed_nr, a.bill_status,
						b.is_temp_closed AS class_closed,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE b.class_name END) AS class_name,
						e.sex, a.is_in_dept, a.is_inpatient,
						c.is_temporary_closed AS room_closed,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE c.room_prefix END) AS room_prefix,
						c.hrid, c.room_nr,
						d.is_temporary_closed AS bed_closed, d.hbid, d.status, d.bed_nr,
						(CASE WHEN a.current_dept_nr = 26 THEN 'ODC' ELSE d.bed_prefix END) AS description,
						a.reg_date, d.start_booked, a.ifirm_id, f.ifirm_name,
						a.doctor_id, a.referrer_notes, a.reg_status,
						a.validator_date, a.discharge_date, a.konfirmasi_perawat,
						e.date_birth,
						get_age_tera(e.date_birth) AS age

						,CASE WHEN EXISTS (
							SELECT 1
							FROM makanan mk
							JOIN makanan_d mkd ON mk.idmak = mkd.idmak
							WHERE mk.regpid = a.regpid
						) THEN 1 ELSE 0 END AS has_food

					FROM regpatient a
					LEFT JOIN hotel_bed d       ON a.current_bed_nr = d.hbid AND d.is_del <> 't'
					LEFT JOIN hotel_room c      ON d.hrid = c.hrid
					LEFT JOIN hotel_class b     ON c.hcid = b.hcid
					LEFT JOIN insurance_firm f  ON a.ifirm_id = f.ifirm_id
					INNER JOIN person e         ON a.pid = e.pid
					WHERE {$sql_search}
						(a.is_inpatient = 't') AND
						{$addsql2}
						a.is_discharged = 'f'
						{$addsql}
						
					ORDER BY
						has_food ASC,
						room_prefix ASC,
						room_nr ASC,
						a.reg_date DESC";

			// Pagination
			$p = new TeraNavbar($base);
			if ($is_excel || $is_print) {
				$rs = $base->dbQuery($sql);
			} else {
				$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			}

			$l     = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++) {
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}

			// Optimasi: Kumpulkan semua rows dulu, lalu batch-fetch data pendukung
			$rows_data = [];
			$regpids   = [];
			$pids      = [];

			while (!$rs->EOF) {
				$rows_data[] = $rs->fields;
				$regpids[]   = (int)$rs->fields['regpid'];
				$pids[]      = (int)$rs->fields['pid'];
				$rs->moveNext();
			}

			$tpl->assign('PREVNEXT', $l);

			if (empty($rows_data)) {
				$tpl->assign('row', '<tr><td colspan="9" align="center" style="color:red;">Data tidak ada.</td></tr>');
				$tpl->assign('VJML', 0);
				$this->tpl = $tpl;
				return;
			}

			$regpid_list = implode(',', array_unique($regpids));
			$pid_list    = implode(',', array_unique($pids));

			// last_idmak per regpid
			$last_idmak_map = [];
			$rs_lm = $base->dbQuery(
				"SELECT regpid, MAX(idmak) AS last_idmak
				FROM makanan
				WHERE regpid IN ($regpid_list)
				AND (is_family IS NULL OR is_family = 'f')
				GROUP BY regpid"
			);
			while (!$rs_lm->EOF) {
				$last_idmak_map[(int)$rs_lm->fields['regpid']] = (int)$rs_lm->fields['last_idmak'];
				$rs_lm->moveNext();
			}

			// Kumpulkan semua idmak yang relevan (last_idmak per regpid)
			$all_last_idmaks = array_filter(array_values($last_idmak_map));
			$idmak_list      = !empty($all_last_idmaks) ? implode(',', $all_last_idmaks) : '0';

			// Semua menu makanan dari last_idmak sekaligus
			// Format: [regpid][waktu_d][idmak] => [nama, ...]
			$makanan_map = [];
			$rs_mk = $base->dbQuery(
				"SELECT a.regpid, b.waktu_d, b.idmak, c.nama
				FROM makanan a
				JOIN makanan_d b ON a.idmak = b.idmak
				JOIN mst_menu c ON b.mid = c.mid
				WHERE a.regpid IN ($regpid_list)
				AND (a.is_family IS NULL OR a.is_family = 'f')"
			);
			while (!$rs_mk->EOF) {
				$r     = (int)$rs_mk->fields['regpid'];
				$w     = (int)$rs_mk->fields['waktu_d'];
				$im    = (int)$rs_mk->fields['idmak'];
				$makanan_map[$r][$w][$im][] = $rs_mk->fields['nama'];
				$rs_mk->moveNext();
			}

			// sudah_print per regpid
			$print_map = [];
			$rs_pr = $base->dbQuery(
				"SELECT regpid, COUNT(hpeg) AS cnt
				FROM history_print_etiket_gizi
				WHERE regpid IN ($regpid_list)
				GROUP BY regpid"
			);
			while (!$rs_pr->EOF) {
				$print_map[(int)$rs_pr->fields['regpid']] = (int)$rs_pr->fields['cnt'];
				$rs_pr->moveNext();
			}

			// detail makanan terakhir per regpid (non-family)
			$det_map = [];
			$rs_det = $base->dbQuery(
				"SELECT DISTINCT ON (regpid) regpid, idmak, diet, status,
						bentuk_makanan, diagnosa, keterangan, alergi
				FROM makanan
				WHERE regpid IN ($regpid_list)
				AND (is_family IS NULL OR is_family = 'f')
				ORDER BY regpid, idmak DESC"
			);
			while (!$rs_det->EOF) {
				$det_map[(int)$rs_det->fields['regpid']] = $rs_det->fields;
				$rs_det->moveNext();
			}

			// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
			// Minum Malam per last_idmak (dari makanan_extra.jenis_minuman)
			$minum_map = [];
			$rs_minum = $base->dbQuery(
				"SELECT idmak, jenis_minuman, jenis_minuman_lainnya
				FROM makanan_extra
				WHERE idmak IN ($idmak_list)"
			);
			while (!$rs_minum->EOF) {
				$im = (int)$rs_minum->fields['idmak'];
				$jm = $rs_minum->fields['jenis_minuman'];
				if ($jm == 'Lainnya' && $rs_minum->fields['jenis_minuman_lainnya'] != '') {
					$jm = $rs_minum->fields['jenis_minuman_lainnya'];
				}
				$minum_map[$im] = $jm;
				$rs_minum->moveNext();
			}
			// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END

			// skor gizi per regpid
			$skor_map = [];
			$rs_sk = $base->dbQuery(
				"SELECT DISTINCT ON (regpid) regpid,
						data_json::json->>'total_nilai' AS total_nilai
				FROM askep_data_list
				WHERE regpid IN ($regpid_list)
				AND alid IN (642, 475, 474)
				ORDER BY regpid, alid DESC"
			);
			while (!$rs_sk->EOF) {
				$skor_map[(int)$rs_sk->fields['regpid']] = $rs_sk->fields['total_nilai'];
				$rs_sk->moveNext();
			}

			// kamar titipan (req_hcid != hcid)
			$req_hcids = [];
			foreach ($rows_data as $row) {
				if (!empty($row['req_hcid']) && $row['req_hcid'] != 0
					&& $row['req_hcid'] != $row['hcid'] && $row['hcid'] != '') {
					$req_hcids[] = (int)$row['req_hcid'];
				}
			}
			$kamar_class_map = [];
			if (!empty($req_hcids)) {
				$hcid_list = implode(',', array_unique($req_hcids));
				$rs_hc = $base->dbQuery(
					"SELECT hcid, class_name FROM hotel_class WHERE hcid IN ($hcid_list)"
				);
				while (!$rs_hc->EOF) {
					$kamar_class_map[(int)$rs_hc->fields['hcid']] = $rs_hc->fields['class_name'];
					$rs_hc->moveNext();
				}
			}

			// doctor names (cache agar tidak duplikat)
			$doctor_ids = array_unique(array_column($rows_data, 'doctor_id'));
			$doctor_map = [];
			foreach ($doctor_ids as $did) {
				// _get_doctor_name biasanya 1 query per dokter, cache hasilnya
				$doctor_map[$did] = $this->_get_doctor_name($base, $did);
			}

			// Proses setiap row: bangun data, lalu sort di PHP
			$output_rows = [];

			foreach ($rows_data as $row) {
				$regpid    = (int)$row['regpid'];
				$pid       = (int)$row['pid'];
				$last_idmak = isset($last_idmak_map[$regpid]) ? $last_idmak_map[$regpid] : null;
				$is_changed = ($row['is_changed'] == 't'); 

				// Strict ke last_idmak saja (idmak sebelumnya dianggap order yang sudah digantikan) —
                               	// konsisten dengan has_food_latest dan sub_edit_menu yang juga strict per-idmak
				$get_menu_str = function($waktu_d) use ($makanan_map, $regpid, $last_idmak) {
					if (!$last_idmak || !isset($makanan_map[$regpid][$waktu_d][$last_idmak])) return '';
                                        $str = '';
                                        foreach ($makanan_map[$regpid][$waktu_d][$last_idmak] as $nama) {
                                                $str .= '- ' . $nama . '<br>';
                                        }
                                        return $str;
				};

				$makanan_pagi    = $get_menu_str(3);
				$makanan_siang   = $get_menu_str(1);
				$makanan_malam   = $get_menu_str(2);
				$makanan_s_pagi  = $get_menu_str(4);
				$makanan_s_siang = $get_menu_str(5);
				$makanan_s_malam = $get_menu_str(6);
				// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
				$minum_malam = ($last_idmak && isset($minum_map[$last_idmak])) ? $minum_map[$last_idmak] : '';
				// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END

				// Cek apakah ada makanan sama sekali (untuk pink) — dari kolom SQL
				$has_food = (bool)(int)$row['has_food'];

				// Cek apakah ORDER TERBARU sudah ada menu makanannya
				$has_food_for_latest = false;
				if ($last_idmak) {
					foreach ([1, 2, 3, 4, 5, 6] as $wkt) {
						if (!empty($makanan_map[$regpid][$wkt][$last_idmak])) {
							$has_food_for_latest = true;
							break;
						}
					}
				}

				if (!$has_food) {
					$bg = '#ffafb0'; // Pink : belum ada order makanan sama sekali
				} elseif ($is_changed) {
					$bg = '#FFFF99'; // Kuning: ada perubahan, belum input menu untuk order terbaru
				} else {
					$bg = '';        // Putih : perubahan sudah direspon (sudah input menu)
				}

				$is_complete = $has_food ? 1 : 0;

				$det      = isset($det_map[$regpid]) ? $det_map[$regpid] : [];
				$stat_val = isset($det['status']) ? (int)$det['status'] : 0;
				if ($stat_val === 1)     $stat = 'Pasien Baru';
				elseif ($stat_val === 2) $stat = 'Perubahan Diet';
				elseif ($stat_val === 3) $stat = 'Pasien Puasa';
				else                     $stat = '';

				$kamar_min = '';
				if (!empty($row['req_hcid']) && $row['req_hcid'] != 0
					&& $row['req_hcid'] != $row['hcid'] && $row['hcid'] != '') {
					$kamar_min = isset($kamar_class_map[(int)$row['req_hcid']])
						? $kamar_class_map[(int)$row['req_hcid']] : '';
				}

				// Tanggal & Jam Registrasi
				$tglreg  = $dt->dbtstamp2stringina($row['reg_date']);
				$exp_reg = explode(' ', $row['reg_date']);
				$hourreg = isset($exp_reg[1]) ? substr($exp_reg[1], 0, 8) : '';

				// Jam Konfirmasi Perawat
				$exp_dis = explode(' ', $row['konfirmasi_perawat']);
				$hourdis = isset($exp_dis[1]) ? substr($exp_dis[1], 0, 8) : '';

				// Tanggal & Jam Validator (Plan)
				$tglplan = $dt->dbtstamp2stringina($row['validator_date']);
				$exp_plan = explode(' ', $row['validator_date']);
				$hourplan = isset($exp_plan[1]) ? substr($exp_plan[1], 0, 8) : '';

				$exbed       = $this->_get_tipebed($row['status']);
				$sudah_print = isset($print_map[$regpid]) ? $print_map[$regpid] : 0;
				$img         = '<img src="images/icon/' . ($row['sex'] == 'f' ? 'female' : 'male') . '.gif"'
							. ' align="absmiddle" border="0" alt="'
							. $base->getLang($this->get_sex($row['sex'])) . '">';

				$output_rows[] = [
					// Untuk sorting
					'is_complete' => $is_complete,
					'room_prefix' => $row['room_prefix'],
					'room_nr'     => $row['room_nr'],
					'tpl' => [
						'VPAGI'           => $makanan_pagi,
						'VSIANG'          => $makanan_siang,
						'VMALAM'          => $makanan_malam,
						'VSPAGI'          => $makanan_s_pagi,
						'VSSIANG'         => $makanan_s_siang,
						'VSMALAM'         => $makanan_s_malam,
						'VMINUM'          => $minum_malam, // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
						'pagi'            => $vis['pagi'],
						'siang'           => $vis['siang'],
						'malam'           => $vis['malam'],
						'minum_malam'     => $vis['minum'], // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
						'bg'              => $bg,
						'idmak'           => isset($det['idmak']) ? $det['idmak'] : '',
						'VDIET'           => isset($det['diet']) ? $det['diet'] : '',
						'VBENTUK'         => isset($det['bentuk_makanan']) ? $det['bentuk_makanan'] : '',
						'VDIAG'           => isset($det['diagnosa']) ? $det['diagnosa'] : '',
						'VALERGI'         => isset($det['alergi']) ? $det['alergi'] : '',
						'VKET'            => isset($det['keterangan']) ? nl2br($det['keterangan']) : '',
						'VSTATUS'         => $stat,
						'VSKORGIZI'       => isset($skor_map[$regpid]) ? $skor_map[$regpid] : '',
						'VKELAS'          => $row['class_name'],
						'ROOMNO'          => "{$row['room_prefix']} {$row['room_nr']}",
						'BEDNO'           => $row['description'],
						'NOREG'           => $this->get_medical_record_id($row['pid']),
						'SEXIMG'          => $img,
						'NAMA'            => $row['name_real'] . ' ' . $row['name_marga'],
						'VPENJAMIN'       => $row['ifirm_name'],
						'VTANGGAL_REG'    => $tglreg . ' ' . $hourreg,
						'BGCOL'           => $colisi[1],
						'IDPASIEN'        => $row['pid'],
						'REGPID'          => $regpid,
						'VKAMAR_MIN'      => $kamar_min,
						'VDOK'            => isset($doctor_map[$row['doctor_id']]) ? $doctor_map[$row['doctor_id']] : '',
						'BEDTYPE'         => $exbed['text'],
						'CBEDTYPE'        => $exbed['color'],
						'VCLASS'          => ($sudah_print > 0) ? 'class="pink"' : '',
						'VDISCHARCE_PLAN' => ($row['konfirmasi_perawat'] == '') ? ' - ' : $tglplan . ' ' . $hourplan,
						'VDISCHARCE_STAT' => '<b>' . $row['reg_status'] . '</b><br> Jam Keluar :<br> ' . $hourdis,
						'BIRTHDATE'       => $row['date_birth'] ? date('d/m/Y', strtotime($row['date_birth'])) : '-',
						'AGE'             => $row['age'],
					],
				];
			}

			$vno = 1;
			foreach ($output_rows as $out) {
				$out['tpl']['VNO'] = $vno++;
				$tpl->assignDynamic('row', $out['tpl']);
				$tpl->parseConcatDynamic('row');
			}

			$tpl->assign('VJML', count($output_rows));
		}

		$this->tpl = $tpl;
	}

	function sub_list_etiket_gizi_ranap06012020($base) /*{{{*/
	{
		//die();
	//	if($this->S['userdata']->pid==1)$base->db->debug = true;
		$dt = new dateparse;
		$tpl = $base->_get_tpl('list_etiket_gizi_ranap_new.html');

		$is_print = $this->get_var('is_print');
		if ($is_print == 'yes')
			$tpl = $base->_get_tpl('list_etiket_gizi_ranap_prn.html');

		$is_excel = $this->get_var('is_excel');
		if ($is_excel) {
			header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=list_etiket_gizi_ranap.xls');
    		$tpl = $base->_get_tpl('list_etiket_gizi_ranap_xls.html');
    		// CSS. dadan 2006-08-31
    		$filename 	= $base->kcfg['basedir']."/images/style.css";
    		$fd 		= fopen ($filename, "r");
    		$css 		= fread ($fd, filesize ($filename));
    		fclose ($fd);
    		$tpl->assign('STYLE.CSS'	, $css);			
		}


		$tpl->defineDynamicBlock('row');
		$colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";			
		
        //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
		
		//menampilkan ruangan by rino 
		$sql_ruangan = "SELECT TRIM(room_prefix), TRIM(room_prefix) FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);

		//NEW RHX GIZI
		$rs_waktu = $base->dbQuery("SELECT 'PAGI',3 UNION ALL SELECT 'SIANG',1 UNION ALL SELECT 'MALAM',2");
		$cbwaktu = $rs_waktu->getMenu2('waktu',$this->get_var('waktu'),true,0,true,'class="textbox" id="waktu"');

		$rs_menu = $base->dbQuery("SELECT nama,mid FROM mst_menu WHERE is_del IS FALSE ORDER BY nama");
		$cbmenu = $rs_menu->getMenu2('menu',$this->get_var('menu'),true,0,true,'class="textbox" id="menu"');

		$lantai = $base->dbQuery("SELECT nurse_station_name,hnsid FROM hotel_nurse_station");
		$cblantai = $lantai->getMenu2('hnsid',$this->get_var('hnsid'),true,0,true,'class="textbox" id="menu"');
		$tpl->assign('CBLANTAI', $cblantai);

		if ($this->get_var('waktu')==3) {
			$pagi = '';
			$siang = 'none';
			$malam = 'none';
		}elseif($this->get_var('waktu')==1) {
			$pagi = 'none';
			$siang = '';
			$malam = 'none';
		}elseif($this->get_var('waktu')==2) {
			$pagi = 'none';
			$siang = 'none';
			$malam = '';
		}else{
			$pagi = '';
			$siang = '';
			$malam = '';
		}

		//NEW RHX GIZI
		




		//assign static
		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'CBWAKTU'	=> $cbwaktu,
			'CBMENU'	=> $cbmenu,
			'COL'		=> $this->get_var('waktu') ? '0' : '3',
			'pagi'		=> $pagi,
			'siang'		=> $siang,
			'malam'		=> $malam,
			'waktu'		=> $this->get_var('waktu'),

			'TITLE'	=>	$base->getLang('LIST PESANAN GIZI PASIEN'),
			'KELAS'	=>	$base->getLang('Kelas'),
			'RUANG_/_KAMAR'	=>	$base->getLang('Ruang'),
			'NO._TEMPAT_TIDUR'	=>	$base->getLang('No Tempat Tidur'),
			'NAMA_PASIEN'	=>	$base->getLang('Nama Pasien'),
			'NO_PASIEN'	=>	$base->getLang('No.RM'),
			'KAMAR_MIN'	=>	$base->getLang('Kamar Diminta'),
			'TANGGAL_REG'	=>	$base->getLang('Tanggal Registrasi'),
			'PENJAMIN' => $base->getLang('Penjamin'),
			'DOKTER'	=>	$base->getLang('Dokter'),
			'DIAGNOSA_AWAL' => $base->getLang('Diagnosa Awal'),
			'FUNGSI'	=>	$base->getLang('Fungsi'),
			'KELAS'	=>	$base->getLang('Kelas'),
			'VKELAS'=>	$kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
			'RUANGAN'=> $base->getLang('Ruangan'),
			'COMBORUANGAN' => $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
			'VPID'	=>	$this->get_var('pid'),
			'VNAMA'	=>	$this->get_var('nama'),
			'SID'	    => MYSID
		));
		//$pid=$this->get_var('pid');
    	$pid = preg_replace("/\D/","",$this->get_var('pid'));
    	
    	$penjamin = $this->get_var('penjamin');
    	$regpid = $this->get_var('regpid');
    	
		$nm=strtolower($this->get_var('nama'));
		
		#if ($this->get_var('Submit') =='') {
    if (1 == 2) {
			$tpl->assign('row','<tr><td colspan="9" align="center">Silakan klik tombol tampil untuk melihat data.</td></tr>');
			$tpl->assign('PREVNEXT','');
			$tpl->assign('disp_print_all','display:none;');
		} else {			
			//luthfi try
			$almt= strtolower($this->get_var('$alamat'));
			if ($pid&&!$nm&&!$almt){$sql_search = "a.pid='$pid' AND ";}				
			if ($nm&&!$pid&&!$almt){$sql_search ="LOWER(e.name_real) LIKE '%%$nm%%' AND ";}
			if ($almt&&!$pid&&!$nm){$sql_search ="LOWER(e.addr_str) LIKE '%%$almt%%' AND";}
			if ($this->get_var('order_only') != "") { $tpl->assign('CHECKEDORDERONLY', 'checked'); $sql_statusorder = " AND m.regpid IS NOT NULL"; } else $sql_statusorder = ""; 
			$addsql = '';
			if($penjamin!="")
			{
				$addsql = " AND f.ifirm_id=$penjamin";
			}
			//add icep 010612
			$kelas = $this->get_var('kelas');
			if($kelas!=""){
				$addsql .= " AND b.hcid='".$kelas."'";
			}
			$ruangan = $this->get_var('ruangan');
			if ($ruangan!=""){
				#$addsql .= " AND c.hrid=$ruangan";
				$addsql .= " AND c.room_prefix = '$ruangan'";
			}			
			
			if (($kelas!="") || ($ruangan!="")) {
				$tpl->assign('disp_print_all','');
			} else {
				$tpl->assign('disp_print_all','display:none;');
			}

			if ($regpid)
				$addsql .= " AND a.regpid IN ($regpid)";

			if ($this->get_var('waktu')){
				if ($this->get_var('menu')) {
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a,makanan_d b WHERE a.idmak = b.idmak AND b.waktu_d = ".$this->get_var('waktu')." AND b.mid = ".$this->get_var('menu')." GROUP BY a.regpid) AND";
				}else{
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a,makanan_d b WHERE a.idmak = b.idmak AND b.waktu_d = ".$this->get_var('waktu')." GROUP BY a.regpid) AND";
				}
			}else{
				if ($this->get_var('menu')) {
					$addsql2 = "a.regpid IN(SELECT a.regpid FROM makanan a,makanan_d b WHERE a.idmak = b.idmak AND b.mid = ".$this->get_var('menu')." GROUP BY a.regpid) AND";
				}else{
					$addsql2 = "";
				}
			}
		if($this->get_var('hnsid') != "") $addsql .= " AND c.hnsid = '{$this->get_var('hnsid')}'";	
			$sql = "SELECT distinct on (a.regpid) a.req_hcid,b.hcid,a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr, a.bill_status, a.current_dept_nr,
								 b.is_temp_closed AS class_closed,
								 (case when a.current_dept_nr = 26 then 'ODC'
								 else b.class_name
								 end) as class_name
								 ,e.sex,a.is_in_dept,a.is_inpatient,
									c.is_temporary_closed AS room_closed,
								 (case when a.current_dept_nr = 26 then 'ODC'
								 else c.room_prefix
								 end) as room_prefix,
								 c.hrid,
									c.room_nr,
									d.is_temporary_closed AS bed_closed,d.hbid,d.status,
									d.bed_nr,
								 (case when a.current_dept_nr = 26 then 'ODC'
								 else d.bed_prefix
								 end) as description,
								 a.reg_date,d.start_booked,a.ifirm_id, f.ifirm_name,a.doctor_id, a.referrer_notes, m.create_time as tgl_order 
						FROM regpatient a
						LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
						LEFT JOIN hotel_room c ON d.hrid=c.hrid
						LEFT JOIN hotel_class b ON c.hcid=b.hcid
						LEFT JOIN makanan m ON m.regpid = a.regpid
						LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id), person e
						WHERE ".$sql_search." a.pid=e.pid AND  
							(a.is_inpatient='t' ) AND 
							$addsql2
							a.is_discharged='f' $addsql $sql_statusorder
						ORDER BY a.regpid, a.reg_date DESC";
			// echo '<pre>';
			// echo $sql;				
			// echo '</pre>';
			$p = new TeraNavbar($base);
			if ($is_excel || $is_print) {
				$rs = $base->dbQuery($sql);	
			}else{
				$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			}
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++) 
			{
			  $l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$rs_count=$base->dbquery($sql);
			if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
			else $tpl->assign('PREVNEXT','');

			$vno = 1;
			if ($rs->EOF)
			{
				$tpl->assign('row','<tr><td colspan="9" align="center" style="color:red;">Data tidak ada.</td></tr>');
			}		
			while (!$rs->EOF)
			{
				// $img 	= '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.
				$img 	= '<img src="images/icon/'.($rs->fields['sex']=='f' ? 'female' : 'male').'.gif" align="absmiddle" border="0" alt="'.
				$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$tglreg = $dt->dbtstamp2stringina($rs->fields['reg_date']);
				$hourreg = explode(' ', $rs->fields['reg_date']);
				$hourreg = substr($hourreg[1],0,8);
				$style 	= ' style="border: outset #eeeeee 1px;" align="center" valign="middle" ';
				$icon 	= array("","star","ceklist");
				$title  = array("","Pasien siap pilang","Tagihan sudah dikonfirmasikan");
				$star 	= '';

				$exbed = $this->_get_tipebed($rs->fields['status']);
				
				//buat pasien titipan by rino
				if (($rs->fields['req_hcid']!='') && ($rs->fields['req_hcid'] != 0) && ($rs->fields['req_hcid']!=$rs->fields['hcid']) && ($rs->fields['hcid'] != '')) {
					$sql_cek = "SELECT class_name FROM hotel_class WHERE hcid =".$rs->fields['req_hcid'];
					$sql_get = $base->dbgetOne($sql_cek);
					$kamar_min = $sql_get;
				}else {
					$kamar_min = '';
				}

				$sudah_print = @intval($base->dbGetOne("SELECT COUNT(hpeg) FROM history_print_etiket_gizi WHERE regpid = ".$rs->fields['regpid']));

				//NEW RHX GIZI
				$last_idmak = $base->dbGetOne("SELECT idmak FROM makanan WHERE regpid = ".$rs->fields['regpid']." ORDER BY idmak DESC limit 1");

				$makanan_pagi = $makanan_siang = $makanan_malam = '';

				if ($last_idmak) {
					$rs_pagi = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 3 AND b.idmak = ".$last_idmak);
					if ($rs_pagi->EOF) { //masih sama dengan sebelumnya
						$rs_pagi = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 3 AND a.regpid = ".$rs->fields['regpid']);
						while (!$rs_pagi->EOF) {
							$makanan_pagi .= '- '.$rs_pagi->fields['nama']."<br>";
							$rs_pagi->movenext();
						}
					}else{
						while (!$rs_pagi->EOF) {
							$makanan_pagi .= '- '.$rs_pagi->fields['nama']."<br>";
							$rs_pagi->movenext();
						}
					}
					$rs_siang = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 1 AND b.idmak = ".$last_idmak);
					if ($rs_siang->EOF) { //masih sama dengan sebelumnya
						$rs_siang = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 1 AND a.regpid = ".$rs->fields['regpid']);
						while (!$rs_siang->EOF) {
							$makanan_siang .= '- '.$rs_siang->fields['nama']."<br>";
							$rs_siang->movenext();
						}
					}else{
						while (!$rs_siang->EOF) {
							$makanan_siang .= '- '.$rs_siang->fields['nama']."<br>";
							$rs_siang->movenext();
						}
					}
					$rs_malam = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 2 AND b.idmak = ".$last_idmak);
					if ($rs_malam->EOF) { //masih sama dengan sebelumnya
						$rs_malam = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 2 AND a.regpid = ".$rs->fields['regpid']);
						while (!$rs_malam->EOF) {
							$makanan_malam .= '- '.$rs_malam->fields['nama']."<br>";
							$rs_malam->movenext();
						}
					}else{
						while (!$rs_malam->EOF) {
							$makanan_malam .= '- '.$rs_malam->fields['nama']."<br>";
							$rs_malam->movenext();
						}
					}
				}else{
					$rs_pagi = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 3 AND a.regpid = ".$rs->fields['regpid']);
					while (!$rs_pagi->EOF) {
						$makanan_pagi .= '- '.$rs_pagi->fields['nama']."<br>";
						$rs_pagi->movenext();
					}
					$rs_siang = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 1 AND a.regpid = ".$rs->fields['regpid']);
					while (!$rs_siang->EOF) {
						$makanan_siang .= '- '.$rs_siang->fields['nama']."<br>";
						$rs_siang->movenext();
					}
					$rs_malam = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 2 AND a.regpid = ".$rs->fields['regpid']);
					while (!$rs_malam->EOF) {
						$makanan_malam .= '- '.$rs_malam->fields['nama']."<br>";
						$rs_malam->movenext();
					}
				}


				if ($makanan_pagi || $makanan_siang || $makanan_malam) {
					$bg = "";
				}else{
					$bg = "#ffafb0";
				}

				$det_makanan = $base->dbQuery("SELECT idmak,diet,status,bentuk_makanan,diagnosa FROM makanan WHERE regpid = ".$rs->fields['regpid']." ORDER BY idmak DESC LIMIT 1");
				//AMBIL ORDERAN TERAKHIR INPUT

				if ($det_makanan->fields['status']==1) {
					$stat = 'Pasien Baru';
				}elseif ($det_makanan->fields['status']==2) {
					$stat = 'Perubahan Diet';
				}elseif ($det_makanan->fields['status']==3) {
					$stat = 'Pasien Puasa';
				}else{
					$stat = '';
				}

				//NEW RHX GIZI
				$tglorder = $dt->dbtstamp2stringina($rs->fields['tgl_order']);
                                $hourorder = explode(' ', $rs->fields['tgl_order']);
                                $hourorder = substr($hourorder[1],0,8);
	
				$tpl->assignDynamic('row',array(
					'VPAGI'	=> $makanan_pagi,
					'VSIANG'	=> $makanan_siang,
					'VMALAM'	=> $makanan_malam,
					'pagi'		=> $pagi,
					'siang'		=> $siang,
					'malam'		=> $malam,
					'bg'		=> $bg,

					'idmak' => $det_makanan->fields['idmak'],
					'VDIET' => $det_makanan->fields['diet'],
					'VBENTUK' => $det_makanan->fields['bentuk_makanan'],
					'VDIAG'     	=> $det_makanan->fields['diagnosa'],
					'VSTATUS' => $stat,

					'VNO'			=> $vno++,
					'VKELAS'    	=> $rs->fields['class_name'],
					'ROOMNO'		=> "{$rs->fields['room_prefix']} {$rs->fields['room_nr']}",
					'BEDNO'     	=> $rs->fields['description'],
					'NOREG'     	=> $this->get_medical_record_id($rs->fields['pid']),
					'SEXIMG'    	=> $img,					
					'NAMA'      	=> $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VPENJAMIN' 	=> $rs->fields['ifirm_name'],
					'VTANGGAL_REG'	=> $tglreg . ' ' . $hourreg,
					'BGCOL'     	=> $colisi[1],
					'IDPASIEN'  	=> $rs->fields['pid'],
					'REGPID'  		=> $rs->fields['regpid'],
					'VKAMAR_MIN'	=> $kamar_min,
					'VDOK'      	=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
					'BEDTYPE'   	=> $exbed['text'],
					'CBEDTYPE'  	=> $exbed['color'],
					'VCLASS'  		=> ($sudah_print > 0) ? 'class="pink"' : '',
					'VTANGGAL_ORDER'=> $tglorder . ' ' . $hourorder
				));

				++$noo;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$tpl->assign(array(
			'VJML'	=> $noo
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
  
    function _get_tipebed($status)
    {
        $arrtype['text']  = '';
        $arrtype['color'] = '';
            if($status=='2')
            {
                $arrtype['text']  = ' +';
                $arrtype['color'] = '#FCF2E2';    
            }
        return $arrtype;
    } 

	function sub_printout_etiket_gizi_ukm ($base) /*{{{*/
  {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl("printout_etiket_gizi_baru.html");

      $dp = New DateParse;
      $tpl->defineDynamicBlock(array('row', 'row_h', 'row_h2'));
      $regpasien = $this->get_var('regpasien', 0);
      $jml_etiket = $this->get_var('jml_etiket', 1);
      $pid = preg_replace("/\D/", "", $this->get_var('pid'));
      $nm = $this->get_var('nama');
      $kelas = $this->get_var('kelas');
      $ruangan = $this->get_var('ruangan');
      $idmak = $this->get_var('idmak', array());
      $mdid = $this->get_var('mdid', array());
      $print = $this->get_var('print');
      $submit = $this->get_var('submit');
      $waktu=$this->get_var('waktu');

      if ($print == 'yes')
      {
        $base->db->beginTrans();

          $newregpid = explode(',', $regpasien);
          foreach ($newregpid as $k => $v)
          {
            $print_no = @intval($base->dbgetone('SELECT MAX(print_no) FROM history_print_etiket_gizi WHERE regpid = '.$v)) + 1;

            $sql = "INSERT INTO history_print_etiket_gizi (regpid, print_no, print_id, create_id, modify_id)
                  VALUES (".$v.", ".$print_no.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.")";
            $ok = $base->dbQuery($sql);
          }

          if ($base->db->debug)
          {
            $base->db->rollbackTrans();
              die('ERROR DEBUG');
          }

          if ($ok)
          {
              $base->db->commitTrans();
              $tpl->assign('VONLOAD', 'window.print();');
          }
          else
          {
              $base->db->rollbackTrans();
              $tpl->assign('VONLOAD', "");
          }
      }
      else $tpl->assign('VONLOAD', "");

      $addSql = $regpasien != '' ? " AND a.regpid IN ($regpasien)" : "";
      $addSql .= $pid != '' ? " AND a.pid = ".$pid : "";
      $addSql .= $nm != '' ? " AND a.name_real ILIKE '%%$nm%%'" : "";
      $addSql .= $kelas != "" ? " AND a.hcid = ".$kelas : "";
      $addSql .= $ruangan != "" ? " AND a.hrid = ".$ruangan : "";

      $sql = "SELECT a.pid, DATE(a.reg_date) AS reg_date, a.name_real,
            DATE(a.date_birth) AS date_birth, AGE(a.date_birth) AS umur,
            a.room_prefix, a.bed_prefix, a.title, a.hcid, a.no_reg,
            a.class_name, a.bed_nr, a.room_nr, a.regpid
            FROM vregpatient a
            WHERE a.is_discharged = 'f' $addSql
            ORDER BY a.reg_date DESC";
      $rs = $base->dbQuery($sql);

      // array printout untuk kelas 1 dan VIP aja ceunah
      $arr_hcid = array(1, 2, 3, 55);

      if ($rs->EOF) $tpl->assign('row', 'Data tidak ada.');
      else
      {
          $no = 1;
          while (!$rs->EOF)
          {
            $regpid = $rs->fields['regpid'];
            $umur = $rs->fields['umur'];

            // klo Kelas 1 n VIP && div ke (kelipatan) 6, maka pakein page_  break
            $page_break = in_array($rs->fields['hcid'], $arr_hcid) && fmod($no, 6) == 0 ? '<div style="page-break-after: always;"></div>' : '';

            $usia = intval($base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '$umur')"));
            if ($usia == 0)
            {
                $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '$umur')");
                if ($usia == 0)
                {
                  $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '$umur')");
                  $usia .= ' hari';
                }
                else $usia .= ' bln';
            }
            else $usia .= ' Th';

            $sqlm = "SELECT (TO_CHAR(tanggal, 'DD-MM-YYYY HH24:MI') || ' - Diet : ' || COALESCE(diet, '')) AS tgl_diet,
                      idmak, tanggal, diet, bentuk_makanan, keterangan
                  FROM makanan
                  WHERE regpid = $regpid
                  ORDER BY tanggal";
            $rsm = $base->dbQuery($sqlm);

            $data_etiket = array();
            if ($rsm->EOF) $tpl->assign('row_h', '');
            else
            {
                $row_diet = array();
                while (!$rsm->EOF)
                {
                  $def_idmak = $rsm->fields['idmak'];
                  $row_diet[] = $rsm->fields;

                  $rsm->MoveNext();
                }

                $rsm->MoveFirst();
                $idmak[$regpid] = !isset($idmak[$regpid]) ? $def_idmak : $idmak[$regpid];
                $combo_diet = $rsm->GetMenu2('idmak['.$regpid.']', $idmak[$regpid], false, false, 0, "class='form-control' id='idmak[".$regpid."]'");

                $tpl->assignDynamic('row_h', array(
                  'PID'         => $this->get_medical_record_id($rs->fields['pid']),
                  'NAMA'        => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
                  'COMBO_DIET'  => $combo_diet,
                ));

                $tpl->parseConcatDynamic('row_h');

                $chk_food_patient = '';
                foreach ($row_diet as $k => $row)
                {
			$show_food = $idmak[$regpid] == $row['idmak'] ? true : false;
			if($waktu!=''){
				$addsql ="c.waktu_d=$waktu AND";
			}

                  $qr = "SELECT b.name || ' - ' || a.nama AS nama, c.mid,a.paket_item,c.waktu_d,c.modify_time
                        FROM makanan_d c
                        LEFT JOIN mst_menu a ON c.mid = a.mid
                        LEFT JOIN mst_menu_cat b ON a.menu_cat_id = b.menu_cat_id
                        WHERE $addsql c.idmak = ".$idmak[$regpid];
                    $rsq = $base->dbQuery($qr);

                    if ($rsq->EOF) $makanan = "-";
                    else
                    {
                      if ($show_food) $makanan = '<ul>';

                      $br = '';
                      $mulai = false;
                      while (!$rsq->EOF)
                      {
                        $mid = $rsq->fields['mid'];

                          if ($show_food)
                          {
                            if ($mulai) $br = '<br />';

                            $def_mdid = !$submit ? $mid : '';
                            $mdid[$idmak[$regpid]][$mid] = !isset($mdid[$idmak[$regpid]][$mid]) ? $def_mdid : $mdid[$idmak[$regpid]][$mid];
                            if ($mdid[$idmak[$regpid]][$mid] == $mid)
                            {
                              $makanan .= '<li>'.$rsq->fields['nama'].'</li>';
                              $chk_food = 'checked=""';
                            }
                            else $chk_food = '';

                            $chk_food_patient .= $br.'<input type="checkbox" name="mdid['.$idmak[$regpid].']['.$mid.']" id="mdid['.$idmak[$regpid].']['.$mid.']" value="'.$mid.'" '.$chk_food.' /> '.$rsq->fields['nama'];
                            $mulai = true;
                          }

                          	$str_paket="";
							if($rsq->fields['paket_item']!=""){
							$data = unserialize($rsq->fields['paket_item']);
					    		foreach($data AS $k => $v){
					    			foreach($v AS $a => $b){
					    				$str_paket .= $b;
						    			$str_paket .= "<br>";
						    		}
					    		}
					    	}

					    	// $pack_time = date('H:i',strtotime($rsq->fields['modify_time']));
					    	if ($rsq->fields['waktu_d']=='3') {
					    		$exp_time = '08:30';
					    		$pack_time = '07:00';
					    	}elseif ($rsq->fields['waktu_d']=='1') {
					    		$exp_time = '13:00';
					    		$pack_time = '11:30';
					    	}elseif ($rsq->fields['waktu_d']=='2') {
					    		$exp_time = '18:30';
					    		$pack_time = '17:00';
						}
			  	/*		if ($waktu=='3') {
                                                        $exp_time = '08:30';
                                                        $pack_time = '07:00';
                                                }elseif ($waktu=='1') {
                                                        $exp_time = '13:00';
                                                        $pack_time = '11:30';
                                                }elseif ($waktu=='2') {
                                                        $exp_time = '18:30';
                                                        $pack_time = '17:00';
						}
						else{
							if ($rsq->fields['waktu_d']=='3') {
                                                        $exp_time = '08:30';
                                                        $pack_time = '07:00';
                                                }elseif ($rsq->fields['waktu_d']=='1') {
                                                        $exp_time = '13:00';
                                                        $pack_time = '11:30';
                                                }elseif ($rsq->fields['waktu_d']=='2') {
                                                        $exp_time = '18:30';
                                                        $pack_time = '17:00';
                                                }
						}*/

                          $rsq->MoveNext();
                      }

                      if ($show_food) $makanan .= '</ul>';
                    }

                    if ($show_food)
                  {
                      $data_etiket[$regpid] = array(
                        'diet'            => strtoupper($row['diet']),
                        'bentuk_makanan'  => $row['bentuk_makanan'],
                        'keterangan'      => $row['keterangan'],
                        'makanan'         => $makanan,
                      );
            }
                }

                $tpl->assignDynamic('row_h2', array(
                  'PID2'          => $this->get_medical_record_id($rs->fields['pid']),
                  'NAMA2'         => $rs->fields['title'].'  '.$rs->fields['name_real'],
                  'CHK_FOOD_PATIENT'  => $chk_food_patient,
                ));

                $tpl->parseConcatDynamic('row_h2');
            }

            $tpl->assignDynamic('row', array(
                'PID'           => $this->get_medical_record_id($rs->fields['pid']),
                'REG_DATE'        => $dp->dbtstamp2string($rs->fields['reg_date']),
                'NAMA'            => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
                'TGL_LAHIR'       => $dp->dbtstamp2string($rs->fields['date_birth']) . " ($usia)",
                // 'RUANG'           => $rs->fields['room_prefix'].' / '.$rs->fields['class_name'].' / '.$rs->fields['bed_prefix'],
                'RUANG'           => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].' - '.$rs->fields['bed_prefix'],
                'DISP_KELAS'      => in_array($rs->fields['hcid'], $arr_hcid) ? "" : "display: none;",
                'NOREG'           => $rs->fields['no_reg'],
                'DIET'            => $data_etiket[$regpid]['diet'],
                'VBENTUK_MAKANAN' => $data_etiket[$regpid]['bentuk_makanan'],
                'VKETERANGAN'     => $data_etiket[$regpid]['keterangan'],
                'DIV_PAGE_BREAK'    => $page_break,
                // 'VMAKANAN'        => $data_etiket[$regpid]['makanan'],
                'VMAKANAN'        => $str_paket,
                'pack_time'			=> $pack_time,
                'exp_time'			=> $exp_time,
            ));

            $no++;

            for ($i = 1; $i <= $jml_etiket; $i++) $tpl->parseConcatDynamic('row');

            $rs->MoveNext();
          }
      }

      $this->info_rs($base, $tpl);

      $tpl->assign(array(
        'JML_ETIKET'  => $jml_etiket,
        'REGPASIEN'   => $regpasien,
        'VMOD'      => $_SERVER['REQUEST_URI'].'&print=yes',
        'SID'         => MYSID,
      ));

      $this->tpl = $tpl;
  } /*}}}*/

  function sub_printout_etiket_gizi ($base) /*{{{*/
  {
			 #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl("printout_etiket_gizi_baru.html");

      $dp = New DateParse;
      $tpl->defineDynamicBlock(array('row', 'row_h', 'row_h2'));
      $regpasien = $this->get_var('regpasien', 0);
      $jml_etiket = $this->get_var('jml_etiket', 1);
      $pid = preg_replace("/\D/", "", $this->get_var('pid'));
      $nm = $this->get_var('nama');
      $kelas = $this->get_var('kelas');
      $ruangan = $this->get_var('ruangan');
      $idmak = $this->get_var('idmak', array());
      $mdid = $this->get_var('mdid', array());
      $print = $this->get_var('print');
      $submit = $this->get_var('submit');
      $waktu=$this->get_var('waktu');

      // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
      // Waktu pengemasan di dapur & jam kadaluarsa per waktu makan
      $pack_exp_map = array(
          3 => array('pack' => '05.15-06.45', 'exp' => '09.00'), // Sarapan Pagi
          4 => array('pack' => '08.00-08.55', 'exp' => '12.00'), // Snack Pagi
          1 => array('pack' => '10.00-11.25', 'exp' => '15.00'), // Makan Siang
          5 => array('pack' => '13.30-14.30', 'exp' => '18.00'), // Snack Sore
          2 => array('pack' => '15.00-16.45', 'exp' => '20.00'), // Makan Malam
          6 => array('pack' => '18.30-19.00', 'exp' => '21.00'), // Snack Malam
          7 => array('pack' => '18.30-19.00', 'exp' => '21.00'), // Minum Malam
      );
      $pack_time = isset($pack_exp_map[$waktu]) ? $pack_exp_map[$waktu]['pack'] : '';
      $exp_time  = isset($pack_exp_map[$waktu]) ? $pack_exp_map[$waktu]['exp'] : '';
      // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END

			$rs_name_long = $base->dbGetOne("select data from configs where confname='company_name'");
			$rs_name_long = str_replace('Rumah Sakit', 'RS', $rs_name_long);
			$tpl->assign(array(
				'WAKTU'	=> $waktu,
						'RS_NAME_BARU' => str_replace('Rumah Sakit', 'RS', $rs_name_long),
			));

      if($waktu==''){
      	 die('<script language="javascript">window.alert(\'Harap Filter Waktu Terlebih Dahulu !\');window.close();</script>');
      }

      if ($print == 'yes')
      {
        $base->db->beginTrans();

          $newregpid = explode(',', $regpasien);
          foreach ($newregpid as $k => $v)
          {
            $print_no = @intval($base->dbgetone('SELECT MAX(print_no) FROM history_print_etiket_gizi WHERE regpid = '.$v)) + 1;

            $sql = "INSERT INTO history_print_etiket_gizi (regpid, print_no, print_id, create_id, modify_id)
                  VALUES (".$v.", ".$print_no.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.")";
            $ok = $base->dbQuery($sql);
          }

          if ($base->db->debug)
          {
            $base->db->rollbackTrans();
              die('ERROR DEBUG');
          }

          if ($ok)
          {
              $base->db->commitTrans();
              $tpl->assign('VONLOAD', 'window.print();');
          }
          else
          {
              $base->db->rollbackTrans();
              $tpl->assign('VONLOAD', "");
          }
      }
      else $tpl->assign('VONLOAD', "");

      $addSql = $regpasien != '' ? " AND a.regpid IN ($regpasien)" : "";
      $addSql .= $pid != '' ? " AND a.pid = ".$pid : "";
      $addSql .= $nm != '' ? " AND a.name_real ILIKE '%%$nm%%'" : "";
      $addSql .= $kelas != "" ? " AND a.hcid = ".$kelas : "";
      $addSql .= $ruangan != "" ? " AND a.hrid = ".$ruangan : "";

      $sql = "SELECT a.pid, DATE(a.reg_date) AS reg_date, a.name_real,
            DATE(a.date_birth) AS date_birth, AGE(a.date_birth) AS umur,
            a.room_prefix, a.bed_prefix, a.title, a.hcid, a.no_reg,
            a.class_name, a.bed_nr, a.room_nr, a.regpid,a.nat_id_nr,a.ifirm_id
            FROM vregpatient a
            WHERE a.is_discharged = 'f' $addSql
						ORDER BY room_prefix, room_nr, a.reg_date DESC";
      $rs = $base->dbQuery($sql);

      // array printout untuk kelas 1 dan VIP aja ceunah
      $arr_hcid = array(1, 2, 3, 55);

      if ($rs->EOF) $tpl->assign('row', 'Data tidak ada.');
      else
      {
          $no = 1;
          while (!$rs->EOF)
          {
            $regpid = $rs->fields['regpid'];
            $umur = $rs->fields['umur'];

            // klo Kelas 1 n VIP && div ke (kelipatan) 6, maka pakein page_  break
            $page_break = in_array($rs->fields['hcid'], $arr_hcid) && fmod($no, 6) == 0 ? '<div style="page-break-after: always;"></div>' : '';

            $usia = intval($base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '$umur')"));
            if ($usia == 0)
            {
                $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '$umur')");
                if ($usia == 0)
                {
                  $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '$umur')");
                  $usia .= ' hari';
                }
                else $usia .= ' bln';
            }
	    else $usia .= ' Th';

	    /*if($waktu==3){
	    	$add_limit ="";
	    }
	    else{*/
		$add_limit ="LIMIT 1";
	    //}

            /*$sqlm = "SELECT (TO_CHAR(tanggal, 'DD-MM-YYYY HH24:MI') || ' - Diet : ' || COALESCE(diet, '')) AS tgl_diet,
                      makanan.idmak, tanggal, (SELECT diet FROM makanan WHERE regpid = '$regpid' ORDER BY tanggal DESC LIMIT 1) as diet, (SELECT bentuk_makanan FROM makanan WHERE regpid = '$regpid' ORDER BY tanggal DESC LIMIT 1) AS bentuk_makanan,(SELECT keterangan FROM makanan WHERE regpid = '$regpid' ORDER BY tanggal DESC LIMIT 1) as keterangan, (SELECT alergi FROM makanan WHERE regpid = '$regpid' ORDER BY tanggal DESC LIMIT 1) as alergi
		  FROM makanan
		  INNER JOIN makanan_d ON makanan.idmak = makanan_d.idmak
                  WHERE regpid = $regpid
                  ORDER BY tanggal DESC $add_limit";
            $rsm = $base->dbQuery($sqlm);*/

			$sqlm = "SELECT 
						(TO_CHAR(m.tanggal, 'DD-MM-YYYY HH24:MI') || ' - Diet : ' || COALESCE(m.diet, '')) AS tgl_diet,
						m.idmak, 
						m.tanggal, 
						m.diet, 
						m.bentuk_makanan,
						m.keterangan, 
						m.alergi,
						me.jam_pemberian_cair AS jam_pemberian,
						me.type_diet,
						me.jenis_minuman, /* FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] */
						me.jenis_minuman_lainnya /* FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] */
					FROM makanan m
					LEFT JOIN makanan_d md ON m.idmak = md.idmak
					LEFT JOIN makanan_extra me ON m.idmak = me.idmak
					WHERE m.regpid = $regpid
					ORDER BY m.tanggal DESC $add_limit";

			$rsm = $base->dbQuery($sqlm);

            $data_etiket = array();
            if ($rsm->EOF) $tpl->assign('row_h', '');
            else
            {
                $row_diet = array();
                while (!$rsm->EOF)
                {
                  $def_idmak = $rsm->fields['idmak'];
                  $row_diet[] = $rsm->fields;

                  $rsm->MoveNext();
                }

                $rsm->MoveFirst();
                $idmak[$regpid] = !isset($idmak[$regpid]) ? $def_idmak : $idmak[$regpid];
                $combo_diet = $rsm->GetMenu2('idmak['.$regpid.']', $idmak[$regpid], false, false, 0, "class='form-control' id='idmak[".$regpid."]'");

                $tpl->assignDynamic('row_h', array(
                  'PID'         => $this->get_medical_record_id($rs->fields['pid']),
                  'NAMA'        => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
                  'COMBO_DIET'  => $combo_diet,
                ));

                $tpl->parseConcatDynamic('row_h');

                $chk_food_patient = '';
                foreach ($row_diet as $k => $row)
                {
			$show_food = $idmak[$regpid] == $row['idmak'] ? true : false;
			if($waktu!=''){
				$addsql ="c.waktu_d=$waktu AND";
			}

                  $qr = "SELECT b.name || ' - ' || a.nama AS nama, c.mid,a.paket_item,c.waktu_d,c.modify_time
                        FROM makanan_d c
                        LEFT JOIN mst_menu a ON c.mid = a.mid
                        LEFT JOIN mst_menu_cat b ON a.menu_cat_id = b.menu_cat_id
                        WHERE $addsql c.idmak = ".$idmak[$regpid];
                    $rsq = $base->dbQuery($qr);

                    if ($rsq->EOF) $makanan = "-";
                    else
                    {
                      if ($show_food) $makanan = '<ul>';

                      $br = '';
                      $mulai = false;
                      while (!$rsq->EOF)
                      {
                        $mid = $rsq->fields['mid'];

                          if ($show_food)
                          {
                            if ($mulai) $br = '<br />';

                            $def_mdid = !$submit ? $mid : '';
                            $mdid[$idmak[$regpid]][$mid] = !isset($mdid[$idmak[$regpid]][$mid]) ? $def_mdid : $mdid[$idmak[$regpid]][$mid];
                            if ($mdid[$idmak[$regpid]][$mid] == $mid)
                            {
                              $makanan .= '<li>'.$rsq->fields['nama'].'</li>';
                              $chk_food = 'checked=""';
                            }
                            else $chk_food = '';

                            $chk_food_patient .= $br.'<input type="checkbox" name="mdid['.$idmak[$regpid].']['.$mid.']" id="mdid['.$idmak[$regpid].']['.$mid.']" value="'.$mid.'" '.$chk_food.' /> '.$rsq->fields['nama'];
                            $mulai = true;
                          }

                          	$str_paket="";
							if($rsq->fields['paket_item']!=""){		      				
							$data = unserialize($rsq->fields['paket_item']);			
					    		foreach($data AS $k => $v){				    			
					    			foreach($v AS $a => $b){	    								    				
					    				$str_paket .= $b;					    			
						    			$str_paket .= "<br>";			
						    		}
					    		}
					    	}

					    	// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] pack_time & exp_time dihitung dari $waktu ($pack_exp_map di atas)
				$foodPackage = $rsq->fields['nama'];
                          $rsq->MoveNext();
                      }

                      if ($show_food) $makanan .= '</ul>';
                    }

                    if ($show_food)
                  {
                      $data_etiket[$regpid] = array(
                        'diet'            => strtoupper($row['diet']),
                        'bentuk_makanan'  => $row['bentuk_makanan'],
                        'keterangan'      => $row['keterangan'],
						'alergi'		  => $row['alergi'],
                        'makanan'         => $makanan,
						'jam_pemberian'   => $row['jam_pemberian'],
                        'type_diet'       => $row['type_diet'],
						'jenis_minuman'         => $row['jenis_minuman'],         // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
						'jenis_minuman_lainnya' => $row['jenis_minuman_lainnya'], // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
                      );
            }
                }

                $tpl->assignDynamic('row_h2', array(
                  'PID2'          => $this->get_medical_record_id($rs->fields['pid']),
                  'NAMA2'         => $rs->fields['title'].'  '.$rs->fields['name_real'],
                  'CHK_FOOD_PATIENT'  => $chk_food_patient,
                ));

                $tpl->parseConcatDynamic('row_h2');
            }

					  if($rs->fields['ifirm_id']){
								if($rs->fields['ifirm_id'] == 1000){
									$vjp = "BPJS";
								}else{
									$vjp = "Asuransi";
								}
						}else{
								$vjp = "Umum";
						}

			$pid_norm = $this->get_medical_record_id($rs->fields['pid']);
            $nik_rm = $pid_norm;
            
            $jam = $data_etiket[$regpid]['jam_pemberian'];
            $bentuk_jam = $data_etiket[$regpid]['bentuk_makanan'];
            if (!empty($jam)) {
                $bentuk_jam .= " / " . $jam;
            }

            $type = $data_etiket[$regpid]['type_diet'];
            $jp_type = $vjp;
            if (!empty($type)) {
                $jp_type .= " / " . $type;
            }

			$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
            $no_sertif = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'no_sertifikasi_gizi' ");

            // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
            // Minum Malam: makanan diambil dari jenis minuman (makanan_extra), bukan makanan_d
            $vmakanan = $foodPackage;
            if ($waktu == 7) {
                $jm = $data_etiket[$regpid]['jenis_minuman'];
                if ($jm == 'Lainnya' && $data_etiket[$regpid]['jenis_minuman_lainnya'] != '') {
                    $jm = $data_etiket[$regpid]['jenis_minuman_lainnya'];
                }
                $vmakanan = 'Minum Malam - ' . $jm;
            }
            // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END

            $tpl->assignDynamic('row', array(
                'PID'           => $this->get_medical_record_id($rs->fields['pid']),
                'REG_DATE'        => $dp->dbtstamp2string($rs->fields['reg_date']),
                'NAMA'            => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
				'NIK'				=> $nik_rm,
				'VJP'             => $jp_type,
                'TGL_LAHIR'       => $dp->dbtstamp2string($rs->fields['date_birth']) . " ($usia)",
                // 'RUANG'           => $rs->fields['room_prefix'].' / '.$rs->fields['class_name'].' / '.$rs->fields['bed_prefix'],
                'RUANG'           => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].' - '.$rs->fields['bed_prefix'].' / '.$rs->fields['class_name'],
                'DISP_KELAS'      => in_array($rs->fields['hcid'], $arr_hcid) ? "" : "display: none;",
                'NOREG'           => $rs->fields['no_reg'],
                'DIET'            => $data_etiket[$regpid]['diet'],
                'VBENTUK_MAKANAN' => $bentuk_jam,
                'VKETERANGAN'     => $data_etiket[$regpid]['keterangan'],
				'VALERGI'					=> $data_etiket[$regpid]['alergi'],				
                'DIV_PAGE_BREAK'    => $page_break,
                // 'VMAKANAN'        => $data_etiket[$regpid]['makanan'],
                //'VMAKANAN'        => $str_paket,
				'VMAKANAN'	=> $vmakanan, // FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI]
				'pack_time'			=> $pack_time,
                'exp_time'			=> $exp_time,
				'VCOMPANY'			=> $vcompanyname,
                'SERTIF'            => $no_sertif,
            ));

            $no++;

            for ($i = 1; $i <= $jml_etiket; $i++) $tpl->parseConcatDynamic('row');

            $rs->MoveNext();
          }
      }

      $this->info_rs($base, $tpl);

      $tpl->assign(array(
        'JML_ETIKET'  => $jml_etiket,
        'REGPASIEN'   => $regpasien,
        'VMOD'      => $_SERVER['REQUEST_URI'].'&print=yes',
        'SID'         => MYSID,
      ));

      $this->tpl = $tpl;
  } /*}}}*/

	function sub_printout_etiket_gizi_27122018 ($base) /*{{{*/
	{
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    // $tpl = $base->_get_tpl("printout_etiket_gizi_new.html");
    $tpl = $base->_get_tpl("printout_etiket_gizi_baru.html");

    $dp = New DateParse;
    $tpl->defineDynamicBlock(array('row', 'row_h'));
    $regpasien = $this->get_var('regpasien', 0);
    $jml_etiket = $this->get_var('jml_etiket', 1);
      $pid = preg_replace("/\D/", "", $this->get_var('pid'));
    $nm = $this->get_var('nama');
    $kelas = $this->get_var('kelas');
    $ruangan = $this->get_var('ruangan');
    $idmak = $this->get_var('idmak', array());
    $print = $this->get_var('print');

    if ($print == 'yes')
    {
      $base->db->beginTrans();

      $newregpid = explode(',', $regpasien);
      foreach ($newregpid as $k => $v)
      {
        $print_no = @intval($base->dbgetone('SELECT MAX(print_no) FROM history_print_etiket_gizi WHERE regpid = '.$v)) + 1;

        $sql = "INSERT INTO history_print_etiket_gizi (regpid, print_no, print_id, create_id, modify_id)
            VALUES (".$v.", ".$print_no.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.")";
        $ok = $base->dbQuery($sql);
      }

          if ($base->db->debug)
          {
            $base->db->rollbackTrans();
            die('ERROR DEBUG');
          }

        if ($ok)
        {
          $base->db->commitTrans();
          $tpl->assign('VONLOAD', 'window.print();');
        }
        else
        {
          $base->db->rollbackTrans();
          $tpl->assign('VONLOAD', "");
        }
    }
    else $tpl->assign('VONLOAD', "");

    $addSql = $regpasien != '' ? " AND a.regpid IN ($regpasien)" : "";
    $addSql .= $pid != '' ? " AND a.pid = ".$pid : "";
    $addSql .= $nm != '' ? " AND a.name_real ILIKE '%%$nm%%'" : "";
    $addSql .= $kelas != "" ? " AND a.hcid = ".$kelas : "";
    $addSql .= $ruangan != "" ? " AND a.hrid = ".$ruangan : "";

    $sql = "SELECT a.pid, DATE(a.reg_date) AS reg_date, a.name_real,
          DATE(a.date_birth) AS date_birth, AGE(a.date_birth) AS umur,
          a.room_prefix, a.bed_prefix, a.title, a.hcid, a.no_reg,
          a.class_name, a.bed_nr, a.regpid, a.room_nr
        FROM vregpatient a
        WHERE a.is_discharged = 'f' $addSql
        ORDER BY a.reg_date DESC";
    $rs = $base->dbQuery($sql);

    // array printout untuk kelas 1 dan VIP aja ceunah
    $arr_hcid = array(1, 2, 3, 55);

    if ($rs->EOF) $tpl->assign('row','Data tidak ada.');
    else
    {
      $no = 1;
      while (!$rs->EOF)
      {
        $regpid = $rs->fields['regpid'];
        $umur = $rs->fields['umur'];

        // klo Kelas 1 n VIP && div ke (kelipatan) 6, maka pakein page_  break
        $page_break = in_array($rs->fields['hcid'], $arr_hcid) && fmod($no, 6) == 0 ? '<div style="page-break-after: always;"></div>' : '';

        $usia = intval($base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '$umur')"));
        if ($usia == 0)
        {
          $usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '$umur')");
          if ($usia == 0)
          {
            $usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '$umur')");
            $usia .= ' hari';
          }
          else $usia .= ' bln';
        }
        else $usia .= ' Th';

        $sqlm = "SELECT (TO_CHAR(tanggal, 'DD-MM-YYYY HH24:MI') || ' - Diet : ' || COALESCE(diet, '')) AS tgl_diet,
              idmak, tanggal, diet, bentuk_makanan, keterangan
            FROM makanan
            WHERE regpid = $regpid
            ORDER BY tanggal";
        $rsm = $base->dbQuery($sqlm);

        $data_etiket = array();
        if ($rsm->EOF) $tpl->assign('row_h', '');
        else
        {
          $row_diet = array();
          while (!$rsm->EOF)
          {
            $def_idmak = $rsm->fields['idmak'];
            $row_diet[] = $rsm->fields;

            $rsm->MoveNext();
          }

          $rsm->MoveFirst();
          $idmak[$regpid] = !isset($idmak[$regpid]) ? $def_idmak : $idmak[$regpid];
          $combo_diet = $rsm->GetMenu2('idmak['.$regpid.']', $idmak[$regpid], false, false, 0, "class='form-control' id='idmak[]'");

          $tpl->assignDynamic('row_h', array(
            'PID'     => $this->get_medical_record_id($rs->fields['pid']),
            'NAMA'      => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
            'COMBO_DIET'  => $combo_diet,
          ));

          $tpl->parseConcatDynamic('row_h');

          foreach ($row_diet as $k => $row)
          {
            if ($idmak[$regpid] == $row['idmak'])
            {
              $qr = "SELECT b.name || ' - ' || a.nama AS nama
                FROM makanan_d c
                LEFT JOIN mst_menu a ON c.mid = a.mid
                LEFT JOIN mst_menu_cat b ON a.menu_cat_id = b.menu_cat_id
                WHERE c.idmak = ".$idmak[$regpid];
              $rsq = $base->dbQuery($qr);

              if ($rsq->EOF) $makanan = "-";
              else
              {
                $makanan = '<ul>';
                while (!$rsq->EOF)
                {
                  $makanan .= '<li>'.$rsq->fields['nama'].'</li>';

                  $rsq->MoveNext();
                }

                $makanan .= '</ul>';
              }

              $data_etiket[$regpid] = array(
                'diet'        => strtoupper($row['diet']),
                'bentuk_makanan'  => $row['bentuk_makanan'],
                'keterangan'    => $row['keterangan'],
                'makanan'       => $makanan,
              );
            }
          }
        }

        $tpl->assignDynamic('row', array(
          'PID'       => $this->get_medical_record_id($rs->fields['pid']),
          'REG_DATE'      => $dp->dbtstamp2string($rs->fields['reg_date']),
          'NAMA'        => $rs->fields['title'] . '  ' . $rs->fields['name_real'],
          'TGL_LAHIR'     => $dp->dbtstamp2string($rs->fields['date_birth']) . " ($usia)",
          // 'RUANG'       => $rs->fields['room_prefix'].' / '.$rs->fields['class_name'].' / '.$rs->fields['bed_prefix'],
          'RUANG'       => $rs->fields['class_name'].' - '.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].' - '.$rs->fields['bed_nr'],
          'DISP_KELAS'    => in_array($rs->fields['hcid'], $arr_hcid) ? "" : "display: none;",
          'NOREG'       => $rs->fields['no_reg'],
          'DIET'        => $data_etiket[$regpid]['diet'],
          'VBENTUK_MAKANAN' => $data_etiket[$regpid]['bentuk_makanan'],
          'VKETERANGAN'   => $data_etiket[$regpid]['keterangan'],
          'DIV_PAGE_BREAK'  => $page_break,
          'VMAKANAN'      => $data_etiket[$regpid]['makanan'],
        ));

        $no++;

        for ($i = 1; $i <= $jml_etiket; $i++) $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }
    }

    $this->info_rs($base, $tpl);

    $tpl->assign(array(
      'JML_ETIKET'  => $jml_etiket,
      'REGPASIEN'   => $regpasien,
      'VMOD'      => $_SERVER['REQUEST_URI'].'&print=yes',
      'SID'     => MYSID,
    ));

    $this->tpl = $tpl;
	}
	/*}}}*/	

	function sub_printout_etiket_gizi_old($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$dp = new dateparse;
		$tpl = $base->_get_tpl("printout_etiket_gizi.html");
		$tpl->defineDynamicBlock('row');
		
		$regpid = $this->get_var('regpid',0);
		$regpasien = $this->get_var('regpasien',0);
		$jml_etiket = $this->get_var('jml_etiket',1);
    	$pid = preg_replace("/\D/","",$this->get_var('pid'));
		$nm=$this->get_var('nama');
		$kelas = $this->get_var('kelas');
		$ruangan = $this->get_var('ruangan');
		$print = $this->get_var('print');

		if ($print == 'yes') {
			$base->db->beginTrans();

			if ($regpid != 0) {
				$rec = array();
				$rec['regpid'] = $regpid;
				$rec['print_no'] = @intval($base->dbgetone('SELECT MAX(print_no) FROM history_print_etiket_gizi WHERE regpid = '.$regpid)) + 1;
				$rec['print_id'] = $rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;

				$sql_insert = "SELECT * FROM history_print_etiket_gizi WHERE 1 = 2";
		        $rs = $base->dbQuery($sql_insert);
		        $newsql = $base->db->getInsertSql($rs, $rec);
		        $ok = $base->dbQuery($newsql);
			} else {
				$newregpid = explode(',', $regpasien);

				foreach ($newregpid as $k => $v) {
					$print_no = @intval($base->dbgetone('SELECT MAX(print_no) FROM history_print_etiket_gizi WHERE regpid = '.$v)) + 1;
					$sql = "INSERT INTO history_print_etiket_gizi (regpid, print_no, print_id, create_id, modify_id)
							VALUES (".$v.", ".$print_no.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.")";
					$ok = $base->dbQuery($sql);
				}
			}

	        if ($base->db->debug) {
	        	$base->db->rollbackTrans();
	        	die('ERROR DEBUG');
	        }

		    if ($ok){
		    	$base->db->commitTrans();
		    	$tpl->assign('VONLOAD', 'window.print();');
		    } else {
		    	$base->db->rollbackTrans();
		    	$tpl->assign('VONLOAD', "");
		    }
		} else
			$tpl->assign('VONLOAD', "");
		
		$addSql = ($regpid != 0) ? " and a.regpid=$regpid " : " and a.regpid IN ($regpasien) ";
		$addSql .= ($pid != '') ? " and a.pid=$pid " : "" ;
		$addSql .= ($nm != '') ? " and a.name_real ilike '%%$nm%%' " : "" ;
		$addSql .= ($kelas!="") ? " and a.hcid= $kelas ": "";
		$addSql .= ($ruangan!="") ? " and a.hrid=$ruangan ": "";
		
		$sql =  "select a.pid, date(a.reg_date) reg_date, a.name_real,
						date(a.date_birth) date_birth, age(a.date_birth) umur,
						a.room_prefix, a.bed_prefix, a.title,a.hcid,a.no_reg,a.class_name,a.bed_nr,a.regpid
					from vregpatient a 
					where 1=1 --and a.is_discharged='f' 
						$addSql";
		$rs = $base->dbQuery($sql);
		
		$usia = $base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '{$rs->fields['umur']}')");
		if  ( @intval($usia) == 0 ) {
			$usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '{$rs->fields['umur']}')");
			if  ( @intval($usia) == 0 ) {
				$usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '{$rs->fields['umur']}')");		
				$usia .= ' hari';
			} else {
				$usia .= ' bln';		
			}
		} else {
			$usia .= ' Th';
		}
		
		$arr_hcid = array(1,2,3,55); //array printout untuk kelas 1 dan VIP aja ceunah
		
		if ($regpid != 0) { //SATU PASIEN SAJA
		
			//klo Kelas 1 n VIP && div ke (kelipatan)6, maka pakein page_break
			if ((in_array($rs->fields['hcid'],$arr_hcid)) && (fmod($jml_etiket,6) == 0)) {
			$page_break = '<div style="page-break-after: always;"> </div>';		
	     		
			} else {
				$page_break = '';
			}
		
			$tpl->assign(array(
				'PID'				=> $this->get_medical_record_id($rs->fields['pid']),
				'REG_DATE'	=> $dp->dbtstamp2string($rs->fields['reg_date']),
				'NAMA'			=> $rs->fields['title'] . '  ' . $rs->fields['name_real'],
				'TGL_LAHIR_AGE'	=> $dp->dbtstamp2string($rs->fields['date_birth']) . " ($usia)",
				'TGL_LAHIR' => $dp->dbtstamp2string($rs->fields['date_birth']),
				//'RUANG'		=> $rs->fields['room_prefix'] . ' - ' . $rs->fields['bed_prefix'],
			    'RUANG'		=>$rs->fields['room_prefix']." ".$rs->fields['bed_nr'] ." / ".$rs->fields['class_name'],
				'REGPID'		=> $regpid,
				'JML_ETIKET'=> $jml_etiket,
				'DISP_KELAS'=> (in_array($rs->fields['hcid'],$arr_hcid)) ? "" : "display:none;",
				'NOREG'		=> $rs->fields['no_reg'],
				'DIET'		=> strtoupper($base->dbGetOne("SELECT diet FROM makanan WHERE regpid={$regpid} oRDER BY idmak desc limit 1")),
				'DIV_PAGE_BREAK'	=>  $page_break,
			));
			
			
			for($i=1;$i<=$jml_etiket;$i++) {
				$tpl->parseConcatDynamic('row');
			}
		} else { //ALL PASIEN
		
			if ($rs->EOF) {
				$tpl->assign('row','Data tidak ada.');
			} else {
				$no = 1;
				while(!$rs->EOF) {
					
					//klo Kelas 1 n VIP && div ke (kelipatan)6, maka pakein page_  break
					if ((in_array($rs->fields['hcid'],$arr_hcid)) && (fmod($no,6) == 0)) {
						$page_break = '<div style="page-break-after: always;"> </div>';					
					} else {
						$page_break = '';
					}
					
					$no++;
					
					$tpl->assignDynamic('row',array(
						'PID'				=> $this->get_medical_record_id($rs->fields['pid']),
						'REG_DATE'	=> $dp->dbtstamp2string($rs->fields['reg_date']),
						'NAMA'			=> $rs->fields['title'] . '  ' . $rs->fields['name_real'],
						'TGL_LAHIR'	=> $dp->dbtstamp2string($rs->fields['date_birth']) . " ($usia)",
						//'RUANG'		=> $rs->fields['room_prefix'] . ' - ' . $rs->fields['bed_prefix'],
						'RUANG'		=>$rs->fields['room_prefix']." ".$rs->fields['bed_nr'] ." / ".$rs->fields['class_name'],
						'REGPID'		=> $regpid,	
						'DISP_KELAS'=> (in_array($rs->fields['hcid'],$arr_hcid)) ? "" : "display:none;",
						'NOREG'		=> $rs->fields['no_reg'],
						'DIV_PAGE_BREAK'	=>  $page_break,
						'DIET'		=>$base->dbGetOne("SELECT diet FROM makanan WHERE regpid={$rs->fields['regpid']} oRDER BY idmak desc limit 1")
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}
		}
		
		#echo $_SERVER['REQUEST_URI'].'&print=yes';
		$tpl->assign(array(
			'DISP_JML'	=> ($regpid == 0) ? "display:none;" : "",
			'VMOD'		=> $_SERVER['REQUEST_URI'].'&print=yes',
			'SID'		=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	/*}}}*/

	function sub_edit_diagnosa_diet ($base) /*{{{*/
	{
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("edit_diagnosa_diet.html");

		$dp = new dateparse;
		$regpid = @intval($this->get_var("regpid"));
    $from = $this->get_var("from");
		$act = $this->get_var("act");
		$userid = $_SESSION['userdata']->pid;

		if ($act) {
            $base->db->BeginTrans();
            // $base->db->debug=true;
            
            $diet = $this->get_var("nama_diet");

            $isi_diet = "";
            foreach ($diet as $key => $value) {
            	$isi_diet .= $value.",";
            }
            $isi_diet = substr($isi_diet, 0,-1);

            $id_diet = $this->get_var("id_diet");
            $isi_id_diet = "";
            foreach ($id_diet as $key => $value) {
            	$isi_id_diet .= $value.":";
            }
            $isi_id_diet = substr($isi_id_diet, 0,-1);

			$exclude_food_modifier_ids = $this->_nutrition_order_post_array('exclude_food_modifier_ids', 'int');
			$normalized_exclude_ids = array();
			foreach ($exclude_food_modifier_ids as $exclude_food_modifier_id) {
				$exclude_food_modifier_id = (int)$exclude_food_modifier_id;
				if ($exclude_food_modifier_id > 0) {
					$normalized_exclude_ids[$exclude_food_modifier_id] = $exclude_food_modifier_id;
				}
			}
			$exclude_food_modifier_ids = array_values($normalized_exclude_ids);
			if (count($exclude_food_modifier_ids) > 0) {
				$valid_exclude_ids = array();
				$valid_exclude_rs = $base->dbQuery("SELECT id
				                                      FROM satusehat_exclude_food_modifier_mapping
				                                     WHERE is_active = TRUE
				                                       AND id IN (" . implode(',', $exclude_food_modifier_ids) . ")");
				while ($valid_exclude_rs && !$valid_exclude_rs->EOF) {
					$valid_exclude_ids[] = (int)$valid_exclude_rs->fields['id'];
					$valid_exclude_rs->moveNext();
				}
				if (count($valid_exclude_ids) != count($exclude_food_modifier_ids)) {
					$base->db->RollBackTrans();
					die('<script language="javascript">window.alert(\'Exclude Food Modifier tidak valid.\');window.history.back();</script>');
				}
			}
            
            $record = $this->P;
			unset($record['exclude_food_modifier_ids']);
			$idmak = $base->dbGetOne("SELECT nextval('makanan_idmak_seq')");
			$record['idmak']		= $idmak;
			$record['regpid']		= $regpid;
			$record['diet']		= $isi_diet;
			$record['mdid']		= $isi_id_diet;
			$record['doc_id']		= $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
			$record['hbid']			= $base->dbGetOne("SELECT current_bed_nr FROM regpatient WHERE regpid = ".$regpid);
			$record['create_id']	= $record['modify_id'] = $userid;
			unset($record['keterangan_perawat']);

            if ($from == 'makanan')
      {
        $tgl_diet = $this->get_var("tgl_diet", date('d-m-Y'));
        $jam_diet = $this->get_var("h", date('H'));
        $menit_diet = $this->get_var("i", date('i'));
        $detik_diet = $this->get_var("s", date('s'));

        $record['tanggal'] = $tgl_diet.' '.$jam_diet.':'.$menit_diet.':'.$detik_diet;
      }
	    $prev_idmak = $base->dbGetOne("SELECT MAX(idmak) FROM makanan WHERE regpid = $regpid AND COALESCE(is_family,'f') = 'f'");

            $sql = "SELECT * FROM makanan WHERE 1 = 2";
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $record);
	    $ok = $base->dbQuery($newsql);

	     // Copy menu & extra dari idmak sebelumnya supaya user tidak perlu input ulang dari nol.
            if ($ok && $prev_idmak) {
                $new_idmak = $base->dbGetOne("SELECT currval('makanan_idmak_seq')");

                $sql_copy_d = "INSERT INTO makanan_d
                        (idmak, mid, jumlah, create_id, create_time, modify_id, modify_time, is_billing, is_employee, is_family, waktu_d)
                    SELECT $new_idmak, mid, jumlah, $userid, now(), $userid, now(), is_billing, is_employee, is_family, waktu_d
                    FROM makanan_d WHERE idmak = $prev_idmak";
                $ok = $ok && $base->dbQuery($sql_copy_d);

                $sql_copy_extra = "INSERT INTO makanan_extra
                        (idmak, extra_snack_1, extra_snack_2, extra_snack_3, extra_snack_4, extra_snack_5, extra_snack_6, extra_snack_7, extra_snack_8,
                        jenis_minuman, jenis_minuman_lainnya, jam_pemberian_cair, kelompok_diet, rute_pemberian, type_diet, modify_id, modify_time)
                    SELECT $new_idmak, extra_snack_1, extra_snack_2, extra_snack_3, extra_snack_4, extra_snack_5, extra_snack_6, extra_snack_7, extra_snack_8,
                        jenis_minuman, jenis_minuman_lainnya, jam_pemberian_cair, kelompok_diet, rute_pemberian, type_diet, $userid, now()
                    FROM makanan_extra WHERE idmak = $prev_idmak";
                $ok = $ok && $base->dbQuery($sql_copy_extra);
            }

			if ($ok && count($exclude_food_modifier_ids) > 0) {
				$exclude_values = array();
				foreach ($exclude_food_modifier_ids as $exclude_food_modifier_id) {
					$exclude_values[] = '(' . $idmak . ', ' . (int)$exclude_food_modifier_id . ', ' . (int)$userid . ', ' . (int)$userid . ')';
				}
				$ok = $base->dbQuery("INSERT INTO makanan_exclude_food_modifier
				                         (idmak, exclude_food_modifier_id, create_id, modify_id)
				                  VALUES " . implode(',', $exclude_values));
			}

            if ($base->db->debug) {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ok) {
                $base->db->CommitTrans();

                if ($from == 'makanan') $addjs = 'window.opener.location.reload();';

								die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();'.$addjs.'</script>');
            } else {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
            }
        }

		$sql = "SELECT b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien,
					d.class_name || ' / ' || d.room_prefix || ' - ' || d.bed_nr AS ruangan, b.no_reg,
					a.diagnosa, a.diet, a.keterangan, a.status, a.bentuk_makanan,a.idmak, a.alergi, a.keterangan_perawat
				FROM makanan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
				WHERE COALESCE(a.is_family, 'f') IS FALSE AND b.regpid = $regpid
				ORDER BY a.tanggal DESC LIMIT 1";
		$rs = $base->dbQuery($sql);

		$current_idmak = 0;

		if ($rs->EOF) {
			$norm = $nama_pasien = $noreg = $ruangan = $diagnosa = $diet = $keterangan = $alergi = $status = $bentuk_makanan = $keterangan_perawat = '';
			$status = 0;
		} else {
			$current_idmak = (int)$rs->fields['idmak'];
			$norm = $this->get_medical_record_id($rs->fields['pid']);
			$nama_pasien = $rs->fields['nama_pasien'];
			$noreg = $rs->fields['no_reg'];
			$ruangan = $rs->fields['ruangan'];
			$diagnosa = $rs->fields['diagnosa'];
			$diet = $rs->fields['diet'];
			$keterangan = $rs->fields['keterangan'];
			$alergi = $rs->fields['alergi'];
			$status = $rs->fields['status'];
      		$bentuk_makanan = $rs->fields['bentuk_makanan'];
			$keterangan_perawat = $rs->fields['keterangan_perawat'];
		}

		$selected_exclude_ids = array();
		if ($current_idmak > 0) {
			$selected_exclude_rs = $base->dbQuery("SELECT exclude_food_modifier_id
			                                           FROM makanan_exclude_food_modifier
			                                          WHERE idmak = $current_idmak
			                                          ORDER BY id");
			while ($selected_exclude_rs && !$selected_exclude_rs->EOF) {
				$selected_exclude_ids[] = $selected_exclude_rs->fields['exclude_food_modifier_id'];
				$selected_exclude_rs->moveNext();
			}
		}
		$exclude_options = $base->dbQuery("SELECT code || ' — ' || display AS name, id
		                                    FROM satusehat_exclude_food_modifier_mapping
		                                   WHERE is_active = TRUE
		                                   ORDER BY display");
		$combo_exclude_food = $exclude_options->getMenu2(
			'exclude_food_modifier_ids',
			$selected_exclude_ids,
			true,
			true,
			0,
			'class="textbox nutrition-select2" id="exclude_food_modifier_ids"'
		);

		$sqls = "SELECT '' AS name, 0 AS id UNION
				SELECT 'Pasien Baru' AS name, 1 AS id UNION
				SELECT 'Perubahan Diet' AS name, 2 AS id UNION
				SELECT 'Pasien Puasa' AS name, 3 AS id UNION
				SELECT 'Buka Puasa' AS name, 4 AS id 
				ORDER BY id";
		$rss = $base->dbQuery($sqls);

			$sqlal = "SELECT 'Tidak ada' AS name, 'Tidak ada' AS id, 0 as no UNION
        SELECT 'Susu' AS name, 'Susu' AS id, 1 as no UNION
        SELECT 'Susu dan Olahan' AS name, 'Susu dan Olahan' AS id, 2 as no UNION
        SELECT 'Telur' AS name, 'Telur' AS id, 3 as no UNION
        SELECT 'Telur dan Olahan' AS name, 'Telur dan Olahan' AS id, 4 as no UNION
        SELECT 'Ikan' AS name, 'Ikan' AS id, 5 as no UNION
        SELECT 'Seafood' AS name, 'Seafood' AS id, 6 as no UNION
        SELECT 'Kacang-kacangan' AS name, 'Kacang-kacangan' AS id, 7 as no
        ORDER BY no";
	
		$rsal = $base->dbQuery($sqlal);


		$sql_b = "SELECT bentuk_makanan as nama, bentuk_makanan as id FROM mst_bentuk_makanan ";
		$rb    = $base->dbquery($sql_b);
		$combo_bentuk = $rb->getMenu2('bentuk_makanan',$bentuk_makanan,true,false,0,"class='form-control' id='bentuk_makanan'");

		//NEW RHX GIZI
		$vbreakfast = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=3&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vlunch = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=1&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vdinner = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=2&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";

		if ($diet) {
			$x_diet = explode(',', $diet);
			$add_diet = "";
			if (count($x_diet)>0){
	          // echo "xx";
	          foreach ($x_diet as $key => $value) {
	            $add_diet .= "addItem(".$base->dbGetOne("SELECT mdid FROM mst_diet WHERE LOWER(nama_diet) LIKE LOWER('%$value%')").",'".$value."');";
	          }
	        }	
		}

		//NEW RHX GIZI

		// START: History order perawat

		$tpl->defineDynamicBlock('tblDiagnosDiet');
        
        $sql_history = "SELECT a.idmak, a.tanggal, a.diagnosa, a.diet, a.bentuk_makanan, a.keterangan_perawat as keterangan, a.keterangan as keterangan_gizi, get_name(a.modify_id) AS usere , 
                        CASE WHEN a.status='1' THEN 'Pasien Baru' 
                             WHEN a.status='2' THEN 'Perubahan Diet' 
                             WHEN a.status='3' THEN 'Pasien Puasa' 
                             ELSE '' END AS vstatus, alergi
                        FROM makanan a, regpatient b 
                        WHERE COALESCE(a.is_family,'f')='f' AND a.regpid = b.regpid AND b.regpid = $regpid 
                        ORDER BY a.tanggal DESC";
        
        $rs_hist = $base->dbQuery($sql_history);
        
        if ($rs_hist->EOF) {
            $tpl->assignDynamic('tblDiagnosDiet', array(
                'VNO'             => '-',
                'VDATE'           => '-',
                'VDIAG'           => '<div align="center">Data Masih Kosong</div>',
                'VDIET'           => '',
                'VBENTUK_MAKANAN' => '',
                'VALERGI'         => '',
                'VKET_PERAWAT'    => '',
				'VKET_GIZI'       => '',
                'VSTATUS'         => '',
                'VUSERE'          => ''
            ));
            $tpl->parseConcatDynamic('tblDiagnosDiet');
        } else {
            $i = 1;
            while (!$rs_hist->EOF) {
                $date_arr = explode(' ', $rs_hist->fields['tanggal']);
                
                $tpl->assignDynamic('tblDiagnosDiet', array(
                    'VNO'             => $i++,
                    'VDATE'           => $dp->dbtstamp2string($rs_hist->fields['tanggal']) . ' ' . (isset($date_arr[1]) ? substr($date_arr[1], 0, 5) : ''),
                    'VDIAG'           => nl2br($rs_hist->fields['diagnosa']),
                    'VDIET'           => nl2br($rs_hist->fields['diet']),
                    'VBENTUK_MAKANAN' => $rs_hist->fields['bentuk_makanan'],
                    'VALERGI'         => nl2br($rs_hist->fields['alergi']),
                    'VKET_PERAWAT'    => nl2br($rs_hist->fields['keterangan']),
					'VKET_GIZI'    => nl2br($rs_hist->fields['keterangan_gizi']),
                    'VSTATUS'         => $rs_hist->fields['vstatus'],
                    'VUSERE'          => $rs_hist->fields['usere']
                ));
                $tpl->parseConcatDynamic('tblDiagnosDiet');
                $rs_hist->movenext();
            }
        }
        // END: Proses History Order Perawat

		$tpl->assign(array(
			'VBREAKFAST' => $vbreakfast,
			'VLUNCH' => $vlunch,
			'VDINNER' => $vdinner,

			'add_diet' => $add_diet,

			'TITLE'		=> $base->getLang('Edit Diagnosa Diet'),
			'CBBENTUKMAKANAN'=> $combo_bentuk,
			'EXCLUDE_FOOD_MODIFIER' => $base->getLang('Exclude Food Modifier (Makanan yang Tidak Boleh Diberikan)'),
			'CBEXCLUDEFOOD' => $combo_exclude_food,
			'VREGPID'	=> $regpid,
	      	'VFROM'   => $from,
	      	'VCLASS'  => $from == 'makanan' ? 'thd' : 'hlf',
	      	'VDISP'   => $from == 'makanan' ? '' : 'none',
			'RM'		=> $base->getLang('No. RM'),
			'VRM'		=> $norm,
			'NAMA'		=> $base->getLang('Nama Pasien'),
			'VNAMA'		=> $nama_pasien,
			'REG'		=> $base->getLang('No. Registrasi'),
			'VREG'		=> $noreg,
			'ROOM'		=> $base->getLang('Ruangan'),
			'VROOM'		=> $ruangan,
	      	'TGL'   => $base->getLang('Tanggal Diet'),
	      	'VTGL'    => date('d-m-Y'),
	      	'VHOUR'     => '<select name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
	      	'VMINUTE' => '<select name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
	      	'VSECOND' => '<select name="s" id="s">'.$dp->get_combo_option_minute(date('s')).'</select>',
			'DIAG'		=> $base->getLang('Diagnosa'),
			'VDIAG'		=> $diagnosa,
			'DIET'		=> $base->getLang('Diet'),
			'VDIET'		=> $diet,
			'KET'		=> $base->getLang('Keterangan (Ahli Gizi)'),
			'VKET'		=> $keterangan,
			'VALERGI' => $alergi,
			'STAT'		=> $base->getLang('Status'),
			'CBSTAT'	=> $rss->getMenu2('status', $status, false, false, 0, 'class="textbox" id="status"'),
			'CBALERGI'  => $rsal->getMenu2('alergi', $alergi, false, false, 0, 'class="textbox" id="alergi"'),
			'SAVE'		=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'KET_P'		=> $base->getLang('Keterangan (Perawat)'),
			'VKETP'		=> $keterangan_perawat,
			'SID'		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	
	function sub_edit_menu ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("edit_menu.html");

		$dp = new dateparse;
		$regpid = @intval($this->get_var("regpid"));
		$idmak = $this->get_var("idmak");
		
		if ($idmak == 'undefined') {
			die("<script>alert('Pasien belum order diet, pesan menu ditolak! Harap order diet terlebih dahulu.');window.close();</script>");
		}
		$userid = $_SESSION['userdata']->pid;

		$sql = "SELECT b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien,
				d.class_name || ' / ' || d.room_prefix || ' - ' || d.bed_nr AS ruangan, b.no_reg,
				a.diagnosa, a.diet, a.keterangan, a.status, a.bentuk_makanan, a.idmak
				FROM makanan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
				WHERE COALESCE(a.is_family, 'f') IS FALSE AND b.regpid = $regpid AND a.idmak = $idmak";
				
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
			$norm = $nama_pasien = $noreg = $ruangan = $diagnosa = $diet = $keterangan = $status = $bentuk_makanan = '';
			$status = 0;
		} else {
			$norm = $this->get_medical_record_id($rs->fields['pid']);
			$nama_pasien = $rs->fields['nama_pasien'];
			$noreg = $rs->fields['no_reg'];
			$ruangan = $rs->fields['ruangan'];
			$diagnosa = $rs->fields['diagnosa'];
			$diet = $rs->fields['diet'];
			$keterangan = $rs->fields['keterangan'];
			$status = $rs->fields['status'];
			$bentuk_makanan = $rs->fields['bentuk_makanan'];
		}

		$sqls = "SELECT '' AS name, 0 AS id UNION
				SELECT 'Pasien Baru' AS name, 1 AS id UNION
				SELECT 'Perubahan Diet' AS name, 2 AS id UNION
				SELECT 'Pasien Puasa' AS name, 3 AS id
				ORDER BY id";
		$rss = $base->dbQuery($sqls);

		$sql_b = "SELECT bentuk_makanan as nama, bentuk_makanan as id FROM mst_bentuk_makanan";
		$rb    = $base->dbquery($sql_b);
		$combo_bentuk = $rb->getMenu2('bentuk_makanan', $bentuk_makanan, true, false, 0, "class='form-control' id='bentuk_makanan'");

		// Generate list item makanan per kolom waktu
		$idmak_val = $rs->fields['idmak'];
		$vlist     = []; 

		$all_waktu = [1, 2, 3, 4, 5, 6, 7, 8];

		foreach ($all_waktu as $wk) {
			$sql_items = "SELECT f.name || '-' || e.nama AS nama, d.jumlah, d.mdid
						FROM makanan a
						LEFT JOIN makanan_d d ON d.idmak = a.idmak
						LEFT JOIN mst_menu e  ON e.mid = d.mid
						LEFT JOIN mst_menu_cat f ON e.menu_cat_id = f.menu_cat_id
						WHERE a.regpid = $regpid
							AND a.idmak  = $idmak_val
							AND d.waktu_d = '$wk'";

			$sql_items .= ($is_family == 't') ? " AND d.is_family = 't'" : " AND d.is_family IS NULL";
			$sql_items .= " ORDER BY d.create_time";

			$rs_items = $base->dbQuery($sql_items);
			$html_items = '';

			if ($rs_items->EOF) {
				$html_items = '<span style="color:#aaa;font-size:0.82em;">-</span>';
			} else {
				while (!$rs_items->EOF) {
					$nama   = htmlspecialchars($rs_items->fields['nama']);
					$jumlah = htmlspecialchars($rs_items->fields['jumlah']);
					$mdid   = intval($rs_items->fields['mdid']);

					$url_edit = "?mod=konsul_gizi_noheader&cmd=makanan_list2&act=edit&is_family=$is_family&regpid=$regpid&waktu=$wk&idmak=$idmak_val&mdid=$mdid&" . MYSID;
					$url_del  = "?mod=konsul_gizi&cmd=patient_food_delete&is_family=$is_family&regpid=$regpid&waktu=$wk&idmak=$idmak_val&mdid=$mdid&from_editmenu=1&" . MYSID;
					
					$html_items .= "
                    <div class='col-item'>
                        <span>$nama ($jumlah)</span>
                        <div class='col-item-actions'>
                            <button type='button' class='btn btn-default btn-xs' onclick=\"NewWindow('$url_edit','editmenu','820','650','yes');return false;\">Edit</button>
                            <button type='button' class='btn btn-danger btn-xs' onclick=\"if(!confirm('Hapus: $nama?')) return false; window.location.href='$url_del';\">&#x2715;</button>
                        </div>
                    </div>";

					$rs_items->MoveNext();
				}
			}
			$vlist[$wk] = $html_items;
		}

		$rs_extra_query = $base->dbquery("SELECT * FROM makanan_extra WHERE idmak = $idmak_val LIMIT 1");
		if ($rs_extra_query && !$rs_extra_query->EOF) {
			$rs_extra = $rs_extra_query->fields;
		} else {
			$rs_extra = [];
		}

		$sql_kel_diet = "SELECT 'Diet' AS name, 'Diet' AS id, 1 AS urut UNION 
						SELECT 'Non Diet' AS name, 'Non Diet' AS id, 2 AS urut ORDER BY urut";
		$rs_kel_diet = $base->dbQuery($sql_kel_diet);
		$val_kel_diet = isset($rs_extra['kelompok_diet']) ? $rs_extra['kelompok_diet'] : '';
		$combo_kel_diet = $rs_kel_diet ? $rs_kel_diet->getMenu2('kelompok_diet', $val_kel_diet, true, false, 0, 'class="form-control"') : '<select name="kelompok_diet" class="form-control"></select>';

		$sql_rute = "SELECT 'Oral' AS name, 'Oral' AS id, 1 AS urut UNION 
					SELECT 'NGT' AS name, 'NGT' AS id, 2 AS urut ORDER BY urut";
		$rs_rute = $base->dbQuery($sql_rute);
		$val_rute = isset($rs_extra['rute_pemberian']) ? $rs_extra['rute_pemberian'] : '';
		$combo_rute = $rs_rute ? $rs_rute->getMenu2('rute_pemberian', $val_rute, true, false, 0, 'class="form-control"') : '<select name="rute_pemberian" class="form-control"></select>';

		$sql_type = "SELECT 'VIP' AS name, 'VIP' AS id, 1 AS urut UNION 
					SELECT 'Utama' AS name, 'Utama' AS id, 2 AS urut UNION 
					SELECT '1' AS name, '1' AS id, 3 AS urut UNION 
					SELECT '2' AS name, '2' AS id, 4 AS urut UNION 
					SELECT '3' AS name, '3' AS id, 5 AS urut ORDER BY urut";
		$rs_type = $base->dbQuery($sql_type);
		$val_type = isset($rs_extra['type_diet']) ? $rs_extra['type_diet'] : '';
		$combo_type = $rs_type ? $rs_type->getMenu2('type_diet', $val_type, true, false, 0, 'class="form-control"') : '<select name="type_diet" class="form-control"></select>';

		$sql_minum = "SELECT 'Susu Putih' AS name, 'Susu putih' AS id, 1 AS urut UNION 
					SELECT 'Susu Coklat' AS name, 'susu coklat' AS id, 2 AS urut UNION 
					SELECT 'Teh Manis' AS name, 'teh manis' AS id, 3 AS urut UNION 
					SELECT 'Skim' AS name, 'skim' AS id, 4 AS urut UNION 
					SELECT 'Skim DM' AS name, 'Skim DM' AS id, 5 AS urut UNION 
					SELECT 'LLM' AS name, 'LLM' AS id, 6 AS urut UNION 
					SELECT 'Teh DM' AS name, 'Teh DM' AS id, 7 AS urut UNION 
					SELECT 'Lainnya' AS name, 'Lainnya' AS id, 9 AS urut ORDER BY urut";
		$rs_minum = $base->dbQuery($sql_minum);
		$val_minum = isset($rs_extra['jenis_minuman']) ? $rs_extra['jenis_minuman'] : '';
		$val_minum_lainnya = isset($rs_extra['jenis_minuman_lainnya']) ? $rs_extra['jenis_minuman_lainnya'] : '';

		$combo_minuman = $rs_minum ? $rs_minum->getMenu2('jenis_minuman', $val_minum, true, false, 0, 'class="form-control" id="jenis_minuman"') : '<select name="jenis_minuman" id="jenis_minuman" class="form-control"></select>';

		$sql_jam = "SELECT '6 Kali (06,09,12,15,18,21)' AS name, '6 Kali (06,09,12,15,18,21)' AS id, 1 AS urut UNION 
					SELECT '6 Kali (08,12,16,20,24,04)' AS name, '6 Kali (08,12,16,20,24,04)' AS id, 2 AS urut UNION 
					SELECT '8 Kali (03,06,09,12,15,18,21,24)' AS name, '8 Kali (03,06,09,12,15,18,21,24)' AS id, 3 AS urut ORDER BY urut";
		$rs_jam = $base->dbQuery($sql_jam);
		$val_jam = isset($rs_extra['jam_pemberian_cair']) ? $rs_extra['jam_pemberian_cair'] : '';
		$combo_jam = $rs_jam ? $rs_jam->getMenu2('jam_pemberian_cair', $val_jam, true, false, 0, 'class="form-control"') : '<select name="jam_pemberian_cair" class="form-control"></select>';

		if ($diet) {
			$x_diet = explode(',', $diet);
			$add_diet = "";
			if (count($x_diet) > 0){
				foreach ($x_diet as $key => $value) {
					$add_diet .= "addItem(".$base->dbGetOne("SELECT mdid FROM mst_diet WHERE LOWER(nama_diet) LIKE LOWER('%$value%')").",'".$value."');";
				}
			}   
		}

		if ($rs->fields['status'] == 1) {
			$stat = 'Pasien Baru';
		} elseif ($rs->fields['status'] == 2) {
			$stat = 'Perubahan Diet';
		} elseif ($rs->fields['status'] == 3) {
			$stat = 'Pasien Puasa';
		} else {
			$stat = '';
		}

		$tpl->assign(array(
			'bentuk_makanan' => $bentuk_makanan,
			'status'         => $stat,
			'add_diet'       => $add_diet,
			'TITLE'          => $base->getLang('Edit Diagnosa Diet'),
			'CBBENTUKMAKANAN'=> $combo_bentuk,
			'VREGPID'        => $regpid,
			'VFROM'          => $from,
			'VCLASS'         => $from == 'makanan' ? 'thd' : 'hlf',
			'VDISP'          => $from == 'makanan' ? '' : 'none',
			'RM'             => $base->getLang('No. RM'),
			'VRM'            => $norm,
			'NAMA'           => $base->getLang('Nama Pasien'),
			'VNAMA'          => $nama_pasien,
			'REG'            => $base->getLang('No. Registrasi'),
			'VREG'           => $noreg,
			'ROOM'           => $base->getLang('Ruangan'),
			'VROOM'          => $ruangan,
			'TGL'            => $base->getLang('Tanggal Diet'),
			'VTGL'           => date('d-m-Y'),
			'VHOUR'          => '<select name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
			'VMINUTE'        => '<select name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
			'VSECOND'        => '<select name="s" id="s">'.$dp->get_combo_option_minute(date('s')).'</select>',
			'DIAG'           => $base->getLang('Diagnosa'),
			'VDIAG'          => $diagnosa,
			'DIET'           => $base->getLang('Diet'),
			'VDIET'          => $diet,
			'KET'            => $base->getLang('Keterangan'),
			'VKET'           => $keterangan,
			'STAT'           => $base->getLang('Status'),
			'CBSTAT'         => $rss->getMenu2('status', $status, false, false, 0, 'class="textbox" id="status"'),
			'SAVE'           => $base->getLang('Simpan'),
			'CLOSE'          => $base->getLang('Tutup'),

			'VLIST_1' => $vlist[1],
			'VLIST_2' => $vlist[2],
			'VLIST_3' => $vlist[3],
			'VLIST_4' => $vlist[4],
			'VLIST_5' => $vlist[5],
			'VLIST_6' => $vlist[6],
			'VLIST_7' => $vlist[7],
			'VLIST_8' => $vlist[8],

			'COMBO_KELOMPOK_DIET'  => $combo_kel_diet,
			'COMBO_RUTE_PEMBERIAN' => $combo_rute,
			'COMBO_TYPE'           => $combo_type,
			'COMBO_MINUMAN'        => $combo_minuman,
			'COMBO_JAM'            => $combo_jam,
			'MINUMAN_LAINNYA'      => htmlspecialchars($val_minum_lainnya),

			'EXTRA_SNACK_4' => htmlspecialchars($rs_extra['extra_snack_4']),
			'EXTRA_SNACK_5' => htmlspecialchars($rs_extra['extra_snack_5']),
			'EXTRA_SNACK_6' => htmlspecialchars($rs_extra['extra_snack_6']),
			'EXTRA_SNACK_3' => htmlspecialchars($rs_extra['extra_snack_3']),
			'EXTRA_SNACK_1' => htmlspecialchars($rs_extra['extra_snack_1']),
			'EXTRA_SNACK_2' => htmlspecialchars($rs_extra['extra_snack_2']),
			'EXTRA_SNACK_7' => htmlspecialchars($rs_extra['extra_snack_7']),
			'EXTRA_SNACK_8' => htmlspecialchars($rs_extra['extra_snack_8']),

			'VIDMAK'    => $idmak_val,
			'IS_FAMILY' => $is_family,
			'SID'       => MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/


	function sub_edit_menu_old ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("edit_menu.html");

		$dp = new dateparse;
		$regpid = @intval($this->get_var("regpid"));
	    	$idmak = $this->get_var("idmak");
		if ($idmak=='undefined') {
			die("<script>alert('Pasien belum order diet , pesan menu di tolak ! Harap order diet terlebih dahulu.');window.close();</script>");
		}
		$userid = $_SESSION['userdata']->pid;

		$sql = "SELECT b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien,
					d.class_name || ' / ' || d.room_prefix || ' - ' || d.bed_nr AS ruangan, b.no_reg,
					a.diagnosa, a.diet, a.keterangan, a.status, a.bentuk_makanan,a.idmak
				FROM makanan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
				WHERE COALESCE(a.is_family, 'f') IS FALSE AND b.regpid = $regpid AND a.idmak = $idmak";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
			$norm = $nama_pasien = $noreg = $ruangan = $diagnosa = $diet = $keterangan = $status = $bentuk_makanan = '';
			$status = 0;
		} else {
			$norm = $this->get_medical_record_id($rs->fields['pid']);
			$nama_pasien = $rs->fields['nama_pasien'];
			$noreg = $rs->fields['no_reg'];
			$ruangan = $rs->fields['ruangan'];
			$diagnosa = $rs->fields['diagnosa'];
			$diet = $rs->fields['diet'];
			$keterangan = $rs->fields['keterangan'];
			$status = $rs->fields['status'];
      		$bentuk_makanan = $rs->fields['bentuk_makanan'];
		}

		$sqls = "SELECT '' AS name, 0 AS id UNION
				SELECT 'Pasien Baru' AS name, 1 AS id UNION
				SELECT 'Perubahan Diet' AS name, 2 AS id UNION
				SELECT 'Pasien Puasa' AS name, 3 AS id
				ORDER BY id";
		$rss = $base->dbQuery($sqls);


		$sql_b = "SELECT bentuk_makanan as nama, bentuk_makanan as id FROM mst_bentuk_makanan ";
		$rb    = $base->dbquery($sql_b);
		$combo_bentuk = $rb->getMenu2('bentuk_makanan',$bentuk_makanan,true,false,0,"class='form-control' id='bentuk_makanan'");

		//NEW RHX GIZI
		$vbreakfast = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=3&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vlunch = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=1&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vdinner = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=2&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";

		//[TID: 59077] JPR: NEW BUAT SNACK
			$vmorningsnack = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=4&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
			$vdaysnack = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=5&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
			$vnightsnack = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid)."&pid=".$rs->fields['pid']."&waktu=6&idmak=".$rs->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";

		if ($diet) {
			$x_diet = explode(',', $diet);
			$add_diet = "";
			if (count($x_diet)>0){
	          // echo "xx";
	          foreach ($x_diet as $key => $value) {
	            $add_diet .= "addItem(".$base->dbGetOne("SELECT mdid FROM mst_diet WHERE LOWER(nama_diet) LIKE LOWER('%$value%')").",'".$value."');";
	          }
	        }	
		}

		if ($rs->fields['status']==1) {
				$stat = 'Pasien Baru';
			}elseif ($rs->fields['status']==2) {
				$stat = 'Perubahan Diet';
			}elseif ($rs->fields['status']==3) {
				$stat = 'Pasien Puasa';
			}else{
				$stat = '';
			}

		//NEW RHX GIZI

		$tpl->assign(array(
			'VBREAKFAST' => $vbreakfast,
			'VMORNINGSNACK' => $vmorningsnack,
			'VDAYSNACK'	=> $vdaysnack,
			'VNIGHTSNACK' => $vnightsnack,


			'VBREAKFAST' => $vbreakfast,
			'VLUNCH' => $vlunch,
			'VDINNER' => $vdinner,
			'bentuk_makanan' => $bentuk_makanan,
			'status' => $stat,

			'add_diet' => $add_diet,

			'TITLE'		=> $base->getLang('Edit Diagnosa Diet'),
			'CBBENTUKMAKANAN'=> $combo_bentuk,
			'VREGPID'	=> $regpid,
	      	'VFROM'   => $from,
	      	'VCLASS'  => $from == 'makanan' ? 'thd' : 'hlf',
	      	'VDISP'   => $from == 'makanan' ? '' : 'none',
			'RM'		=> $base->getLang('No. RM'),
			'VRM'		=> $norm,
			'NAMA'		=> $base->getLang('Nama Pasien'),
			'VNAMA'		=> $nama_pasien,
			'REG'		=> $base->getLang('No. Registrasi'),
			'VREG'		=> $noreg,
			'ROOM'		=> $base->getLang('Ruangan'),
			'VROOM'		=> $ruangan,
	      	'TGL'   => $base->getLang('Tanggal Diet'),
	      	'VTGL'    => date('d-m-Y'),
	      	'VHOUR'     => '<select name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
	      	'VMINUTE' => '<select name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
	      	'VSECOND' => '<select name="s" id="s">'.$dp->get_combo_option_minute(date('s')).'</select>',
			'DIAG'		=> $base->getLang('Diagnosa'),
			'VDIAG'		=> $diagnosa,
			'DIET'		=> $base->getLang('Diet'),
			'VDIET'		=> $diet,
			'KET'		=> $base->getLang('Keterangan'),
			'VKET'		=> $keterangan,
			'STAT'		=> $base->getLang('Status'),
			'CBSTAT'	=> $rss->getMenu2('status', $status, false, false, 0, 'class="textbox" id="status"'),
			'SAVE'		=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SID'		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_laporan_rekapitulasi_gizi($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('laporan_rekapitulasi_gizi.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_rekapitulasi_gizi.xls');
            $tpl = $base->_get_tpl('laporan_rekapitulasi_gizi_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('laporan_rekapitulasi_gizi_prn.html');

		$dp = New DateParse;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$room_id = $this->get_var('room_id');
		$jenis_laporan = $this->get_var('jenis_laporan', '1');

		$addSQL = "";
		if ($room_id)
			$addSQL .= " AND TRIM(d.room_prefix) = '$room_id'";

		$sql = "SELECT a.regpid, d.room_prefix, b.pid, c.name_real, a.diet
				FROM makanan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN person c ON c.pid = b.pid
				INNER JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
				WHERE DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2'
					AND b.is_inpatient = 't' $addSQL
				ORDER BY b.reg_date DESC, a.idmak DESC";
		$rs = $base->dbQuery($sql);

		$old_regpid = "";
        while (!$rs->EOF) {
        	if ($old_regpid != $rs->fields['regpid']) {
        		// Untuk Record Detail
	            $record['detail'][$rs->fields['regpid']] = $rs->fields;

	        	// Untuk Record Rekap
	            $record['rekap'][$rs->fields['room_prefix']] += 1;
        	}

        	$old_regpid = $rs->fields['regpid'];

            $rs->MoveNext();
        }

        $no = 1;
		if ($jenis_laporan == '1') {
            $tpl->defineDynamicBlock('rekap');
            $tpl->assign('rekap', '');

            $tpl1 =& $tpl->defineDynamicBlock('detail');
            $tpl2 =& $tpl1->defineDynamicBlock('row_detail');

            if (is_array($record)) {
                foreach ($record['detail'] as $regpid => $data) {
                    $tpl1->assignDynamic('row_detail', array(
                        'VNO'			=> $no++,
                        'VROOM2'		=> $data['room_prefix'],
                        'VNO_RM'		=> $this->get_medical_record_id($data['pid']),
                        'VNAMA_PASIEN'	=> $data['name_real'],
                        'VJENIS_DIET'	=> $data['diet'],
                    ));

                    $tpl1->parseConcatDynamic('row_detail');
                }
            } else
                $tpl1->assign('row_detail', '<tr><td align="center" colspan="5">Data Tidak Ditemukan</td></tr>');
        } else {
            $tpl->defineDynamicBlock('detail');
            $tpl->assign('detail', '');

            $tpl1 =& $tpl->defineDynamicBlock('rekap');
            $tpl2 =& $tpl1->defineDynamicBlock('row_rekap');

            if (is_array($record)) {
            	ksort($record['rekap']);

                foreach ($record['rekap'] as $room_prefix => $jml) {
                    $tpl1->assignDynamic('row_rekap', array(
                        'VROOM3'		=> $room_prefix,
                        'VJML_PAS_DIET'	=> $jml,
                    ));

                    $tpl1->parseConcatDynamic('row_rekap');
                }
            } else
                $tpl1->assign('row_rekap', '<tr><td align="center" colspan="2">Data Tidak Ditemukan</td></tr>');
        }

		$sqlr = "(SELECT 'ALL' AS room_prefix, '' AS room_id) UNION
				(SELECT TRIM(room_prefix) AS room_prefix, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix))
				ORDER BY room_id";
		$rsr = $base->dbQuery($sqlr);

		$sqlj = "SELECT 'Detail' AS name, '1' AS id UNION
				SELECT 'Rekap' AS name, '2' AS id
				ORDER BY id";
		$rsj = $base->dbQuery($sqlj);

		$jenis_rep = array();
		$jenis_rep['1'] = 'Detail';
		$jenis_rep['2'] = 'Rekap';

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Laporan Rekapitulasi Gizi'),
			'TGL'			=> $base->getLang('Tanggal'),
			'VTGL1'			=> $tgl1,
			'VTG1'			=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
			'VTGL2'			=> $tgl2,
			'VTG2'			=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
			'ROOM'			=> $base->getLang('Ruang'),
			'CMBROOM' 		=> $rsr->getMenu2('room_id', $room_id, false, false, 0, 'class="textbox" id="room_id"'),
			'VROOM' 		=> $room_id == '' ? 'ALL' : $base->dbGetOne("SELECT TRIM(room_prefix) FROM hotel_room WHERE is_aktif = 't' AND TRIM(room_prefix) = '$room_id'"),
			'JENIS'			=> $base->getLang('Jenis Laporan'),
			'CMBJENIS' 		=> $rsj->getMenu2('jenis_laporan', $jenis_laporan, false, false, 0, 'class="textbox" id="jenis_laporan"'),
			'VJENIS' 		=> $jenis_rep[$jenis_laporan],
			'NO_RM'			=> $base->getLang('No. RM'),
			'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
			'JENIS_DIET'	=> $base->getLang('Jenis Diet'),
			'JML_PAS_DIET'	=> $base->getLang('Jumlah Pasien Diet'),
			'SID'	    	=> MYSID
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	//NEW RHX GIZI
	function sub_edit_menu_pasien_all($base)
	{
		$tpl = $base->_get_tpl('edit_menu_pasien_all.html');
		$regpid = $this->get_var('regpid');

		$arr_regpid = explode(',', $regpid);

		foreach ($arr_regpid as $key => $value) {
			$idmak = $base->dbGetOne("SELECT idmak FROM makanan WHERE regpid = ".$value);
			if (!$idmak) {
				$nama = $base->dbGetOne("SELECT name_real FROM regpatient a,person b WHERE a.pid = b.pid AND a.regpid = ".$value);
				die("<script>alert('Pasien ".$nama." tidak bisa melakukan edit menu , karena belum pernah memesan menu sebelumnya !');window.close();window.opener.location.reload();</script>");
			}
			$mdid_pagi = $base->dbGetOne("SELECT COUNT(mdid) FROM makanan_d WHERE waktu_d = 3 AND idmak = ".$idmak);
			$mdid_malam = $base->dbGetOne("SELECT COUNT(mdid) FROM makanan_d WHERE waktu_d = 2 AND idmak = ".$idmak);
			$mdid_siang = $base->dbGetOne("SELECT COUNT(mdid) FROM makanan_d WHERE waktu_d = 1 AND idmak = ".$idmak);
			$nama = $base->dbGetOne("SELECT name_real FROM regpatient a,person b WHERE a.pid = b.pid AND a.regpid = ".$value);
			if ($mdid_siang>1 || $mdid_pagi>1 || $mdid_malam>1) {
				die("<script>alert('Pasien ".$nama." tidak bisa melakukan edit semua menu , karena ada lebih dari 1 menu dalam satu waktu');window.close();window.opener.location.reload();</script>");
			}else{
				//NOACT
			}
		}
		
		$tpl->defineDynamicBlock('row');

		$rs = $base->dbQuery("SELECT a.regpid,a.no_reg,b.name_real,a.pid FROM regpatient a, person b WHERE a.pid = b.pid AND regpid IN ($regpid)");
		$no = 1;
		while (!$rs->EOF) {

			$tpl->assignDynamic('row',array(
				'vno'	=> $no++,
				'nama'	=> $rs->fields['name_real'],
				'noreg'	=> $rs->fields['no_reg'],
				'norm'	=> $rs->fields['pid'],
			));
					
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$idmak = "";
		$rs_mak = $base->dbQuery("SELECT idmak FROM makanan WHERE regpid IN ($regpid)");
		while (!$rs_mak->EOF) {
			$idmak .= $rs_mak->fields['idmak'].",";
			$rs_mak->movenext();
		}

		$idmak = substr($idmak, 0,-1);

		$vbreakfast = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=3&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vlunch = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=1&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vdinner = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=2&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		
		$vsmorning = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=4&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vsday = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=5&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";
		$vsnight = "<a href='?mod=konsul_gizi_noheader&cmd=makanan_list2&act=add&regpid=".$regpid."&waktu=6&all=t&idmak=".$idmak."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png' style='width:30px;'></a>";


		$tpl->assign(array(
			'VBREAKFAST' => $vbreakfast,
			'VLUNCH' => $vlunch,
			'VDINNER' => $vdinner,
			'VSMORNING' => $vsmorning,
			'VSDAY' => $vsday,
			'VSNIGHT' => $vsnight
		));

		$this->tpl = $tpl;
	}

	function sub_setup_diet($base)
	{
		$tpl = $base->_get_tpl('setup_diet.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$sql = "SELECT * 
				FROM mst_diet  
				WHERE is_aktif = 't'
				ORDER BY nama_diet";
		// $rs = $base->dbQuery($sql);

		$p = new TeraNavbar($base,'row');
        $p->show_page_num = true;
		$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    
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

		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="3">Tidak ada data</td></tr>');
		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
				'VNO'	 	=> $no,
				'VNAMA'  	=> $rs->fields['nama_diet'],
				'mdid' 		=> $rs->fields['mdid'],
				'SID'		=> MYSID,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}

	function sub_diet_add($base)
	{
		$tpl = $base->_get_tpl('setup_diet_add.html');
		$mdid = $this->get_var('mdid');
		if($mdid!=="")
		{
			$act = '2';
			$sql = "SELECT * FROM mst_diet WHERE mdid = ".intval($mdid);
			$rs = $base->dbQuery($sql);
			$nama_diet = $rs->fields['nama_diet'];
		}
		else
		{
			$act = '1';
			$nama_diet = '';
		}
		$tpl->assign(array(
		'mdid' 	 => $mdid,
		'nama_diet' => $nama_diet,
		'act'	 => $act,
		));
		$this->tpl = $tpl;	
	}

	function sub_diet_act($base)/*{{{*/
	{
		$mdid = $this->get_var('mdid');
		$nama_diet = $this->get_var('nama_diet');
		$act  = $this->get_var('act');
		$userid = $this->S['userdata']->pid;
		if($act==1)
		{
			$aksi = "Tambah";
			$close = "window.close();window.opener.location.reload();";
			// $mdid = $base->dbGetOne("SELECT max(mdid)+1 FROM ant_kios");
			$mdid = $base->dbGetOne("SELECT nextval('mst_diet_mdid_seq')");
			$sql = "INSERT INTO mst_diet(mdid,nama_diet,create_id,create_time,is_aktif) VALUES ($mdid, '".$nama_diet."',$userid,now(),'t')";
			$ok = $base->dbQuery($sql);
		}
		else if($act==2)
		{
			$aksi = "Edit";
			$close = "window.close();window.opener.location.reload();";
			$sql = "UPDATE mst_diet SET
					nama_diet = '".$nama_diet."',
					modify_id = $userid,
					modify_time = now()  
					WHERE mdid = ".intval($mdid);
			$ok = $base->dbQuery($sql);
		}
		else if($act==3)
		{
			$aksi = "Hapus";
			$close = "window.location.replace('?mod=konsul_gizi&cmd=setup_diet');";
			$sql = "UPDATE mst_diet SET is_aktif='f' WHERE mdid = ".intval($mdid);
			$ok = $base->dbQuery($sql);
		}
		
		if($ok)
		{
			die("<script>alert('$aksi Berhasil'); $close</script>");
		}
		else
		{
			die("<script>alert('$aksi Gagal'); $close</script>");
		}
	}

	function sub_setup_bentuk_makanan($base)
	{
		$tpl = $base->_get_tpl('setup_bentuk_makanan.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$sql = "SELECT * 
				FROM mst_bentuk_makanan  
				ORDER BY bentuk_makanan";
		// $rs = $base->dbQuery($sql);

		$p = new TeraNavbar($base,'row');
        $p->show_page_num = true;
		$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    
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

		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="3">Tidak ada data</td></tr>');
		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
				'VNO'	 	=> $no,
				'VNAMA'  	=> $rs->fields['bentuk_makanan'],
				'mbmid' 		=> $rs->fields['mbmid'],
				'SID'		=> MYSID,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}

	function sub_bentuk_makanan_add($base)
	{
		$tpl = $base->_get_tpl('setup_bentuk_makanan_add.html');
		$mbmid = $this->get_var('mbmid');
		if($mbmid!=="")
		{
			$act = '2';
			$sql = "SELECT * FROM mst_bentuk_makanan WHERE mbmid = ".intval($mbmid);
			$rs = $base->dbQuery($sql);
			$bentuk_makanan = $rs->fields['bentuk_makanan'];
		}
		else
		{
			$act = '1';
			$bentuk_makanan = '';
		}
		$tpl->assign(array(
		'mbmid' 	 => $mbmid,
		'bentuk_makanan' => $bentuk_makanan,
		'act'	 => $act,
		));
		$this->tpl = $tpl;	
	}

	function sub_bentuk_makanan_act($base)/*{{{*/
	{
		$mbmid = $this->get_var('mbmid');
		$bentuk_makanan = $this->get_var('bentuk_makanan');
		$act  = $this->get_var('act');
		$userid = $this->S['userdata']->pid;
		if($act==1)
		{
			$aksi = "Tambah";
			$close = "window.close();window.opener.location.reload();";
			// $mbmid = $base->dbGetOne("SELECT max(mbmid)+1 FROM ant_kios");
			$mbmid = $base->dbGetOne("SELECT nextval('mst_bentuk_makanan_mbmid_seq')");
			$sql = "INSERT INTO mst_bentuk_makanan(mbmid,bentuk_makanan) VALUES ($mbmid, '".$bentuk_makanan."')";
			$ok = $base->dbQuery($sql);
		}
		else if($act==2)
		{
			$aksi = "Edit";
			$close = "window.close();window.opener.location.reload();";
			$sql = "UPDATE mst_bentuk_makanan SET
					bentuk_makanan = '".$bentuk_makanan."'
					WHERE mbmid = ".intval($mbmid);
			$ok = $base->dbQuery($sql);
		}
		else if($act==3)
		{
			$aksi = "Hapus";
			$close = "window.location.replace('?mod=konsul_gizi&cmd=setup_bentuk_makanan');";
			$sql = "DELETE FROM mst_bentuk_makanan WHERE mbmid = ".intval($mbmid);
			$ok = $base->dbQuery($sql);
		}
		
		if($ok)
		{
			die("<script>alert('$aksi Berhasil'); $close</script>");
		}
		else
		{
			die("<script>alert('$aksi Gagal'); $close</script>");
		}
	}

	function sub_searchDiet($base) /*{{{*/
        {
            $q   = $this->get_var('q');
			
    		$sql = "SELECT a.nama_diet AS nama_diet, a.mdid AS id_diet FROM mst_diet a WHERE a.is_aktif = 't'
		            AND LOWER(a.nama_diet) LIKE LOWER('%$q%')
		            ORDER BY nama_diet";
            $rs  = $base->dbQuery($sql);
    		while(!$rs->EOF)
    		{    
   		     //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
    			//if ($pos!== false) {
  				  echo $rs->fields['nama_diet'].'|'.$rs->fields['id_diet']."\n";				
		   	 //}
    			$rs->moveNext();
    		}
            
            die();
    		
        }/*}}}*/

  function sub_getItem($base)/*{{{*/
        {
	    // if($this->S['userdata']->pid==1)$base->db->debug = true;
            $id_diet = $this->get_var('id_diet');
            $regpid = $this->get_var('regpid');
   
            $sql = "SELECT a.nama_diet AS nama_diet, a.mdid AS id_diet FROM mst_diet a WHERE a.is_aktif = 't'
		            AND a.mdid = $id_diet";
            $rs  = $base->dbQuery($sql);
            
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON[] = array('status'=>'0','is_fornas'=>'null');
            }
            else
            {   
                $dtJSON[] = array('status'=>'1');
                while(!$rs->EOF)
                {
                    $dtJSON[] = $rs->fields;
                    $rs->movenext();
                }
            }
             #  print_r($dtJSON); 
            die(json_encode($dtJSON));
        }/*}}}*/

    function sub_history_diet($base)
    {
			if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    	$dt = new dateparse;
		$tpl = $base->_get_tpl('history_diet.html');

    	$regpid = $this->get_var("regpid");
    	$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);

    	$tpl->defineDynamicBlock('row');

    	$rs = $base->dbQuery("SELECT *, get_name(modify_id) AS user_name FROM makanan WHERE regpid IN (SELECT regpid FROM regpatient WHERE pid = ".$pid.")");

    	if($rs->EOF)
		{
			$tpl->assign(array(
							'row' => '<tr><td colspan="6" align="center">Belum Ada Data Sebelumnya</td></tr>',
							));
		}

    	while (!$rs->EOF)
    	{
    		$makanan_pagi = $makanan_siang = $makanan_malam = '';

			$rs_pagi = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 3 AND B.idmak = ".$rs->fields['idmak']);
			while (!$rs_pagi->EOF) {
				$makanan_pagi .= '- '.$rs_pagi->fields['nama']."<br>";
				$rs_pagi->movenext();
			}
			$rs_siang = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 1 AND B.idmak = ".$rs->fields['idmak']);
			while (!$rs_siang->EOF) {
				$makanan_siang .= '- '.$rs_siang->fields['nama']."<br>";
				$rs_siang->movenext();
			}
			$rs_malam = $base->dbQuery("SELECT c.nama FROM makanan a,makanan_d b,mst_menu c WHERE a.idmak = b.idmak AND b.mid = c.mid AND waktu_d = 2 AND B.idmak = ".$rs->fields['idmak']);
			while (!$rs_malam->EOF) {
				$makanan_malam .= '- '.$rs_malam->fields['nama']."<br>";
				$rs_malam->movenext();
			}


			$cek = $base->dbGetOne("SELECT idmak FROM makanan_d WHERE idmak IN (SELECT idmak FROM makanan WHERE regpid = ".$regpid.")");
			// if ($makanan_pagi || $makanan_siang || $makanan_malam) {
			if ($cek) {
				$bg = "";
			}else{
				$bg = "#ffafb0";
			}

			if ($rs->fields['status']==1) {
				$stat = 'Pasien Baru';
			}elseif ($rs->fields['status']==2) {
				$stat = 'Perubahan Diet';
			}elseif ($rs->fields['status']==3) {
				$stat = 'Pasien Puasa';
			}else{
				$stat = '';
			}

			$tpl->assignDynamic('row',array(
				'VPAGI'	=> $cek ? ($makanan_pagi == '' ? '<p style="font-size:10px; color:grey"><i>Tidak ada perubahan menu</i></p>' : $makanan_pagi) : $makanan_pagi,
				'VSIANG'	=> $cek ? ($makanan_siang == '' ? '<p style="font-size:10px; color:grey"><i>Tidak ada perubahan menu</i></p>' : $makanan_siang) : $makanan_siang,
				'VMALAM'	=> $cek ? ($makanan_malam == '' ? '<p style="font-size:10px; color:grey"><i>Tidak ada perubahan menu</i></p>' : $makanan_malam) : $makanan_malam,
				'pagi'		=> $pagi,
				'siang'		=> $siang,
				'malam'		=> $malam,
				'bg'		=> $bg,
				'VTGL' => date('d-m-Y H:i',strtotime($rs->fields['tanggal'])),
				'VDIET' => $rs->fields['diet'],
				'VBENTUK' => $rs->fields['bentuk_makanan'],
				'VSTATUS' => $stat,
				'VDIAG'     	=> $rs->fields['referrer_notes'],
				'VUSER'     	=> $rs->fields['user_name'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
    	}

    	$this->tpl = $tpl;

    }
	//NEW RHX GIZI

   /* JAPAR: INI BUAT HAPUS ORDERAN DIAGNOSA DIET */
	function sub_deleteGiziOrder($base) {
			$q = $base->dbQuery("DELETE FROM makanan WHERE idmak = '".$this->get_var('idmak')."' AND regpid = '".$this->get_var('regpid')."'");
			if($q) {
				$j['error'] = 0;
				$j['msg'] = "Hapus Order Diagnosa Diet Berhasil";
			} else {
				$j['error'] = 1;
				$j['msg'] = "Hapus Order Diagnosa Diet Gagal";
			}
			die(json_encode($j));
	}

	function sub_save_extra_snack($base)
	{
		$idmak   = intval($this->get_var('idmak'));
		$regpid  = intval($this->get_var('regpid'));

		$data = [
			'idmak'              => $idmak,
			'extra_snack_4'      => $this->get_var('extra_snack_4'),
			'extra_snack_5'      => $this->get_var('extra_snack_5'),
			'extra_snack_6'      => $this->get_var('extra_snack_6'),
			'extra_snack_3'      => $this->get_var('extra_snack_3'),
			'extra_snack_1'      => $this->get_var('extra_snack_1'),
			'extra_snack_2'      => $this->get_var('extra_snack_2'),
			'extra_snack_7'      => $this->get_var('extra_snack_7'),
			'extra_snack_8'      => $this->get_var('extra_snack_8'),
			'kelompok_diet'      => $this->get_var('kelompok_diet'),
			'rute_pemberian'     => $this->get_var('rute_pemberian'),
			'type_diet'          => $this->get_var('type_diet'),
			'jenis_minuman'      => $this->get_var('jenis_minuman'),
			'jam_pemberian_cair' => $this->get_var('jam_pemberian_cair'),
			'jenis_minuman_lainnya' => $this->get_var('jenis_minuman_lainnya'),
			'modify_id'          => $_SESSION['userdata']->pid,
			'modify_time'        => date('Y-m-d H:i:s'),
		];

		$count = $base->dbGetOne(
			"SELECT COUNT(*) FROM makanan_extra WHERE idmak = $idmak"
		);

		if ($count > 0) {
			$rs  = $base->db->Execute("SELECT * FROM makanan_extra WHERE idmak = $idmak");
			$sql = $base->db->GetUpdateSQL($rs, $data);
		} else {
			$rs  = $base->db->Execute("SELECT * FROM makanan_extra WHERE 1=2");
			$sql = $base->db->GetInsertSQL($rs, $data);
		}

		$ok = $base->dbQuery($sql);
		header('Content-Type: application/json');
		echo json_encode(['success' => (bool)$ok]);
		die();
	}

	// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] START
	// Auto-isi menu sesuai kelompok diet ("Diet" / "Non Diet") yang dipilih.
	// Tiap slot makanan yang memiliki menu bernama sama ("DIET" / "NON DIET") akan ditimpa dengan menu tersebut.
	function sub_apply_kelompok_diet_menu($base)
	{
		$idmak         = $this->get_var('idmak', '', 'int');
		$regpid        = $this->get_var('regpid', '', 'int');
		$is_family     = $this->get_var('is_family', '', 'string');
		$kelompok_diet = $this->get_var('kelompok_diet', '', 'string');
		$userid        = $_SESSION['userdata']->pid;

		// Nama menu target berdasarkan kelompok diet yang dipilih
		$target_menu = '';
		if (strtoupper(trim($kelompok_diet)) == 'DIET')          $target_menu = 'DIET';
		elseif (strtoupper(trim($kelompok_diet)) == 'NON DIET')  $target_menu = 'NON DIET';

		if (!$idmak || $target_menu == '') {
			header('Content-Type: application/json');
			echo json_encode(['success' => false, 'message' => 'Parameter tidak valid.']);
			die();
		}

		// Pemetaan nama kategori menu -> waktu_d (slot pada halaman edit_menu)
		$cat_waktu_map = [
			'MAKAN PAGI'  => 3,
			'MAKAN SIANG' => 1,
			'MAKAN MALAM' => 2,
			'SNACK PAGI'  => 4,
			'SNACK SORE'  => 5,
			'SNACK MALAM' => 6,
		];

		// Ambil semua menu bernama "$target_menu" beserta kategorinya (1 query, mid tidak di-hardcode)
		$rs_nd = $base->dbQuery(
			"SELECT a.mid, TRIM(c.name) AS cat_name
			FROM mst_menu a
			JOIN mst_menu_cat c ON a.menu_cat_id = c.menu_cat_id
			WHERE a.is_del = 'f' AND c.is_del = 'f'
				AND UPPER(TRIM(a.nama)) = '$target_menu'"
		);

		$items = [];
		while (!$rs_nd->EOF) {
			$cat = $rs_nd->fields['cat_name'];
			if (isset($cat_waktu_map[$cat])) {
				$items[] = ['mid' => (int)$rs_nd->fields['mid'], 'waktu_d' => $cat_waktu_map[$cat]];
			}
			$rs_nd->moveNext();
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;

		$rs_struct = $base->dbQuery("SELECT * FROM makanan_d WHERE 1 = 2");

		foreach ($items as $it) {
			// REPLACE: hapus menu pada slot waktu ini lalu isi dengan menu NON DIET
			$del = "DELETE FROM makanan_d WHERE idmak = $idmak AND waktu_d = " . $it['waktu_d'];
			$del .= ($is_family != '') ? " AND is_family = 't'" : " AND (is_family IS NULL OR is_family = 'f')";
			$ok = $base->dbQuery($del);
			if (!$ok) break;

			$rec = [];
			$rec['idmak']     = $idmak;
			$rec['mid']       = $it['mid'];
			$rec['jumlah']    = 1;
			$rec['waktu_d']   = $it['waktu_d'];
			$rec['create_id'] = $userid;
			$rec['modify_id'] = $userid;
			if ($is_family != '') {
				$rec['is_family']  = 't';
				$rec['is_billing'] = 't';
			}
			$sqli = $base->db->GetInsertSQL($rs_struct, $rec);
			$ok   = $base->dbQuery($sqli);
			if (!$ok) break;
		}

		if (!$ok) {
			$base->db->rollBackTrans();
		} else {
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;

		header('Content-Type: application/json');
		echo json_encode(['success' => (bool)$ok]);
		die();
	}
	// FT-224490-TC91644-Perbaikan_Kelompok_Diet[AI] END

	function sub_patient_food_add_bulk($base)
	{
		$raw_input = file_get_contents('php://input');
		$payload   = json_decode($raw_input, true);

		if (!$payload || !isset($payload['cart']) || !is_array($payload['cart'])) {
			header('Content-Type: application/json');
			echo json_encode([
				'success' => false,
				'message' => 'Format data tidak valid.'
			]);
			die();
		}

		$cart      = $payload['cart'];
		$regpid    = intval($payload['regpid']);
		$idmak     = intval($payload['idmak']);
		$is_family = $payload['is_family'];
		$userid    = $_SESSION['userdata']->pid;

		if (count($cart) === 0) {
			header('Content-Type: application/json');
			echo json_encode([
				'success' => false,
				'message' => 'Keranjang kosong.'
			]);
			die();
		}

		$base->db->beginTrans();
		$all_ok = true;

		foreach ($cart as $item) {

			$mid   = intval($item['mid']);
			$waktu = intval($item['waktu']);
			$jml   = intval($item['jml']);

			if ($mid <= 0 || $waktu <= 0 || $jml <= 0) {
				continue;
			}

			//  Cek apakah kombinasi idmak + waktu sudah ada di makanan_d
			//  Jika sudah ada → UPDATE, jika belum → INSERT
			/*$existing_count = $base->dbGetOne(
				"SELECT COUNT(*) FROM makanan_d
				WHERE idmak = $idmak AND waktu_d = '$waktu' LIMIT 1"
			);

			if ($existing_count > 0) {
				// UPDATE: record sudah ada untuk waktu ini
				$rs_upd = $base->db->Execute(
					"SELECT * FROM makanan_d WHERE idmak = $idmak AND waktu_d = '$waktu' LIMIT 1"
				);

				$rec_upd = [];
				if ($is_family != '') {
					$rec_upd['is_family']  = 't';
					$rec_upd['is_billing'] = 't';
				}
				$rec_upd['mid']       = $mid;
				$rec_upd['jumlah']    = $jml;
				$rec_upd['waktu_d']   = $waktu;
				$rec_upd['modify_id'] = $userid;

				$sql_upd = $base->db->GetUpdateSQL($rs_upd, $rec_upd);
				$ok      = $base->dbQuery($sql_upd);

			} else {
				// INSERT: belum ada record untuk waktu ini
				$rs_ins = $base->db->Execute("SELECT * FROM makanan_d WHERE 1=2");

				$rec_ins = [];
				if ($is_family != '') {
					$rec_ins['is_family']  = 't';
					$rec_ins['is_billing'] = 't';
				}
				$rec_ins['idmak']     = $idmak;
				$rec_ins['mid']       = $mid;
				$rec_ins['jumlah']    = $jml;
				$rec_ins['waktu_d']   = $waktu;
				$rec_ins['create_id'] = $userid;
				$rec_ins['modify_id'] = $userid;

				$sql_ins = $base->db->GetInsertSQL($rs_ins, $rec_ins);
				$ok      = $base->dbQuery($sql_ins);
			}*/

			$rs_ins = $base->db->Execute("SELECT * FROM makanan_d WHERE 1=2");

			$rec_ins = [];
			if ($is_family != '') {
				$rec_ins['is_family']  = 't';
				$rec_ins['is_billing'] = 't';
			}
			$rec_ins['idmak']     = $idmak;
			$rec_ins['mid']       = $mid;
			$rec_ins['jumlah']    = $jml;
			$rec_ins['waktu_d']   = $waktu;
			$rec_ins['create_id'] = $userid;
			$rec_ins['modify_id'] = $userid;

			$sql_ins = $base->db->GetInsertSQL($rs_ins, $rec_ins);
			$ok      = $base->dbQuery($sql_ins);

			if (!$ok) {
				$all_ok = false;
				break;
			}
		}

		if ($all_ok) {
			$base->db->commitTrans();
			$response = ['success' => true];
		} else {
			$base->db->rollBackTrans();
			$response = [
				'success' => false,
				'message' => 'Gagal menyimpan satu atau lebih item. Semua perubahan dibatalkan.'
			];
		}

		header('Content-Type: application/json');
		echo json_encode($response);
		die();
	}

	function _preload_paket_items(&$base)
	{
		if ($this->_paket_items_cache !== null) return;

		$this->_paket_items_cache = array();
		$rs = $base->dbquery("SELECT mmi.mid, mmi.mpiid, pi.nama_item
		                        FROM mst_menu_item mmi
		                        JOIN mst_paket_item pi ON pi.mpiid = mmi.mpiid
		                       ORDER BY mmi.mid, mmi.item_idx");
		while ($rs && !$rs->EOF) {
			$m = (int)$rs->fields['mid'];
			if (!isset($this->_paket_items_cache[$m])) {
				$this->_paket_items_cache[$m] = array();
			}
			$this->_paket_items_cache[$m][] = array(
				'mpiid'     => (int)$rs->fields['mpiid'],
				'nama_item' => $rs->fields['nama_item'],
			);
			$rs->moveNext();
		}
	}

	/** Buang cache — wajib dipanggil setelah mst_menu_item ditulis ulang. */
	function _reset_paket_items_cache()
	{
		$this->_paket_items_cache = null;
	}

	/**
	 * Ambil daftar nama item paket untuk satu menu.
	 * Lookup dari cache hasil _preload_paket_items() — tidak query per pemanggilan.
	 * @return string[]  array flat berisi nama item, urut sesuai item_idx.
	 */
	function _load_paket_items(&$base, $mid)
	{
		$items = array();
		foreach ($this->_load_paket_items_with_id($base, $mid) as $row) {
			$items[] = $row['nama_item'];
		}
		return $items;
	}

	/**
	 * Versi yang return [mpiid, nama_item] — untuk form edit yang butuh value=mpiid.
	 * @return array[]  array of ['mpiid' => int, 'nama_item' => string]
	 */
	function _load_paket_items_with_id(&$base, $mid)
	{
		$mid = (int)$mid;
		if ($mid <= 0) return array();

		$this->_preload_paket_items($base);

		return isset($this->_paket_items_cache[$mid])
		     ? $this->_paket_items_cache[$mid]
		     : array();
	}

	/**
	 * Replace-all daftar item untuk satu menu di mst_menu_item.
	 * Input bisa berupa mpiid (integer) atau nama (string). Helper auto-resolve
	 * via mst_paket_item: kalau nama belum ada di master, di-INSERT baru.
	 *
	 * @param array  $items  flat array; tiap elemen string nama / integer mpiid.
	 */
	function _save_paket_items(&$base, $mid, $items, $userId)
	{
		$mid    = (int)$mid;
		$userId = (int)$userId;
		if (!is_array($items)) $items = array();

		// Resolve tiap elemen jadi [mpiid, nama_item]. Dedup berurutan.
		$resolved = array();
		$seen_id  = array();
		foreach ($items as $it) {
			if (is_array($it)) $it = isset($it[0]) ? $it[0] : '';
			$it = trim((string)$it);
			if ($it === '') continue;

			$mpiid = 0;
			$nama  = '';

			// Kalau pure integer → langsung sebagai mpiid
			if (ctype_digit($it)) {
				$mpiid = (int)$it;
				if ($mpiid > 0) {
					$nama = $base->dbGetOne("SELECT nama_item FROM mst_paket_item WHERE mpiid = $mpiid");
				}
				if ($mpiid <= 0 || $nama === false || $nama === null || $nama === '') {
					// mpiid invalid — skip
					continue;
				}
			}
			// Kalau string nama → lookup mpiid di master, insert kalau belum ada
			else {
				$nama     = $it;
				$nama_sql = pg_escape_string($nama);
				$mpiid    = (int)$base->dbGetOne("SELECT mpiid FROM mst_paket_item WHERE LOWER(nama_item) = LOWER('$nama_sql')");
				if ($mpiid <= 0) {
					$ok = $base->dbquery("INSERT INTO mst_paket_item (nama_item, create_id, modify_id)
					                      VALUES ('$nama_sql', $userId, $userId)
					                      ON CONFLICT (nama_item) DO NOTHING");
					$mpiid = (int)$base->dbGetOne("SELECT mpiid FROM mst_paket_item WHERE LOWER(nama_item) = LOWER('$nama_sql')");
					if ($mpiid <= 0) continue; // fallback safety
				}
			}

			if (isset($seen_id[$mpiid])) continue;
			$seen_id[$mpiid] = true;
			$resolved[]      = array('mpiid' => $mpiid, 'nama' => $nama);
		}

		if ($mid > 0) {
			$base->db->beginTrans();
			$base->dbquery("DELETE FROM mst_menu_item WHERE mid = $mid");
			foreach ($resolved as $idx => $r) {
				$base->dbquery("INSERT INTO mst_menu_item (mid, item_idx, mpiid, create_id)
				                VALUES ($mid, $idx, " . (int)$r['mpiid'] . ", $userId)");
			}
			$base->db->commitTrans();
			$this->_reset_paket_items_cache();
		}

		// Pertahankan format legacy: [[nama], [nama], ...].
		$legacy = array();
		foreach ($resolved as $idx => $r) {
			$legacy[$idx] = array(0 => $r['nama']);
		}
		$serialized = pg_escape_string(serialize($legacy));

		return $serialized;
	}

	/**
	 * UI migrasi paket_item -> mst_menu_item.
	 * URL: ?mod=konsul_gizi&cmd=migrate_paket_item
	 */
	function sub_migrate_paket_item(&$base)
	{
		$tpl = $base->_get_tpl('konsul_gizi_migrate_paket.html');

		$total_menu      = (int)$base->dbGetOne("SELECT COUNT(*) FROM mst_menu WHERE is_del = FALSE");
		$menu_with_paket = (int)$base->dbGetOne("SELECT COUNT(*) FROM mst_menu WHERE is_del = FALSE AND paket_item IS NOT NULL AND paket_item <> ''");
		$menu_migrated   = (int)$base->dbGetOne("SELECT COUNT(DISTINCT mid) FROM mst_menu_item");
		$total_items     = (int)$base->dbGetOne("SELECT COUNT(*) FROM mst_menu_item");
		// kolom mst_menu_item.nama_item sudah diganti ke mpiid — pakai DISTINCT mpiid
		$distinct_items  = (int)$base->dbGetOne("SELECT COUNT(DISTINCT mpiid) FROM mst_menu_item");

		$last_msg = $this->get_var('msg', '', 'string');

		$tpl->assign(array(
			'TOTAL_MENU'      => $total_menu,
			'MENU_WITH_PAKET' => $menu_with_paket,
			'MENU_MIGRATED'   => $menu_migrated,
			'TOTAL_ITEMS'     => $total_items,
			'DISTINCT_ITEMS'  => $distinct_items,
			'MSG'             => htmlspecialchars($last_msg),
			'SID'             => MYSID,
		));

		$this->tpl = $tpl;
	}

	/**
	 * Handler migrasi: unserialize paket_item lalu UPSERT ke mst_menu_item.
	 * URL: ?mod=konsul_gizi&cmd=act_migrate_paket_item (POST)
	 */
	function sub_act_migrate_paket_item(&$base)
	{
		$userid    = (int)$_SESSION['userdata']->pid;
		$processed = 0;
		$inserted  = 0;
		$updated   = 0;
		$deleted   = 0;
		$skipped   = 0;
		$errors    = array();

		$rs = $base->dbquery("SELECT mid, paket_item
		                        FROM mst_menu
		                       WHERE is_del = FALSE
		                       ORDER BY mid");

		$base->db->beginTrans();

		while ($rs && !$rs->EOF) {
			$mid     = (int)$rs->fields['mid'];
			$serial  = $rs->fields['paket_item'];
			$processed++;

			if ($serial === '' || $serial === null) {
				// Tidak ada item: bersihkan mst_menu_item untuk mid ini
				$d = $base->dbquery("DELETE FROM mst_menu_item WHERE mid = $mid");
				$rs->moveNext();
				continue;
			}

			$data = @unserialize($serial);
			if ($data === false || !is_array($data)) {
				$errors[] = "mid=$mid: paket_item tidak bisa di-unserialize";
				$skipped++;
				$rs->moveNext();
				continue;
			}

			// Flatten format legacy [[nama], [nama], ...] -> [nama, nama, ...]
			$flat = array();
			foreach ($data as $v) {
				if (is_array($v)) {
					foreach ($v as $val) {
						$val = trim((string)$val);
						if ($val !== '') $flat[] = $val;
					}
				} else {
					$val = trim((string)$v);
					if ($val !== '') $flat[] = $val;
				}
			}

			// Full-sync mode: DELETE old + INSERT new (idempotent).
			// Tiap nama_item: lookup mpiid di mst_paket_item, INSERT kalau belum ada.
			$base->dbquery("DELETE FROM mst_menu_item WHERE mid = $mid");
			foreach ($flat as $idx => $nama) {
				$nama_sql = pg_escape_string($nama);
				$mpiid    = (int)$base->dbGetOne("SELECT mpiid FROM mst_paket_item WHERE LOWER(nama_item) = LOWER('$nama_sql')");
				if ($mpiid <= 0) {
					$base->dbquery("INSERT INTO mst_paket_item (nama_item, create_id, modify_id)
					                VALUES ('$nama_sql', $userid, $userid)
					                ON CONFLICT (nama_item) DO NOTHING");
					$mpiid = (int)$base->dbGetOne("SELECT mpiid FROM mst_paket_item WHERE LOWER(nama_item) = LOWER('$nama_sql')");
				}
				if ($mpiid <= 0) {
					$errors[] = "mid=$mid item=$nama: gagal create mst_paket_item";
					continue;
				}

				$ok = $base->dbquery("INSERT INTO mst_menu_item (mid, item_idx, mpiid, create_id)
				                      VALUES ($mid, $idx, $mpiid, $userid)");
				if ($ok) {
					$inserted++;
				} else {
					$errors[] = "mid=$mid item=$nama: insert mst_menu_item gagal — " . $base->db->errormsg();
				}
			}

			$rs->moveNext();
		}

		$base->db->commitTrans();
		$this->_reset_paket_items_cache();

		$msg = "Migrasi selesai. Menu diproses: $processed. Item disimpan: $inserted.";
		if (!empty($errors)) {
			$msg .= " Error: " . implode(' | ', array_slice($errors, 0, 5));
			if (count($errors) > 5) $msg .= " (+" . (count($errors) - 5) . " lainnya)";
		}

		die("<script>
		        alert('" . addslashes($msg) . "');
		        window.location.replace('?mod=konsul_gizi&cmd=migrate_paket_item&" . MYSID . "');
		     </script>");
	}

	// =====================================================================
	// Mapping SNOWMED Gizi Satu Sehat — UI list 2 tab (Makanan & Diet) + popup edit
	// =====================================================================

	/**
	 * List page: 2 tab — Mapping makanan (nama_item) & Mapping diet (mst_diet).
	 * URL: ?mod=konsul_gizi_mapping_snowmed&cmd=mapping_snowmed_gizi
	 */
	public function sub_mapping_snowmed_gizi(&$base)
	{
		$tab = $this->get_var('tab', 'diet', 'txt');
		$f_status = $this->get_var('f_status', '', 'txt');
		$f_search = $this->get_var('f_search', '', 'txt');
		if (!in_array($tab, array('diet', 'texture'))) {
			$tab = 'diet';
		}

		$tpl = $base->_get_tpl('konsul_gizi_mapping_snowmed.html');
		$tpl->defineDynamicBlock(array('row_diet', 'row_texture'));
		$status_options = $base->dbquery("SELECT '-- Semua --' AS label, ''::varchar AS id
		                                  UNION ALL SELECT 'Sudah Dimapping', 'mapped'
		                                  UNION ALL SELECT 'Belum Dimapping', 'unmapped'");
		$status_combo = $status_options->getMenu2(
			'f_status',
			$f_status,
			false,
			false,
			0,
			'class="textbox mapping-select2" id="f_status"'
		);

		$total_data = 0;
		$search_sql = pg_escape_string($f_search);

		if ($tab === 'diet') {
			$where_parts = array("d.is_aktif = 't'");
			if ($f_search !== '') {
				$where_parts[] = "d.nama_diet ILIKE '%" . $search_sql . "%'";
			}
			if ($f_status === 'mapped') {
				$where_parts[] = "dm.diet_type_id IS NOT NULL";
			} elseif ($f_status === 'unmapped') {
				$where_parts[] = "dm.diet_type_id IS NULL";
			}
			$where = "WHERE " . implode(' AND ', $where_parts);

			$sql = "SELECT d.mdid, d.nama_diet, dm.diet_type_id,
			               dt.code AS mapping_code, dt.display AS mapping_display
			          FROM mst_diet d
			          LEFT JOIN satusehat_diet_map dm ON dm.mdid = d.mdid
			          LEFT JOIN satusehat_diet_type_mapping dt ON dt.id = dm.diet_type_id
			         WHERE " . implode(' AND ', $where_parts) . "
			         ORDER BY d.nama_diet
			         LIMIT 1000";

			$rs = $base->dbquery($sql);
			while ($rs && !$rs->EOF) {
				$total_data++;
				$is_mapped = ($rs->fields['diet_type_id'] !== null && $rs->fields['diet_type_id'] !== '');
				$tpl->assignDynamic('row_diet', array(
					'NO' => $total_data,
					'MDID' => $rs->fields['mdid'],
					'NAMA_DIET' => htmlspecialchars($rs->fields['nama_diet'], ENT_QUOTES),
					'DIET_TYPE' => htmlspecialchars($is_mapped ? $rs->fields['mapping_code'] . ' — ' . $rs->fields['mapping_display'] : '—', ENT_QUOTES),
					'STATUS_LABEL' => $is_mapped ? 'Mapped' : '—',
					'STATUS_CLASS' => $is_mapped ? 'mapped' : 'unmapped',
					'EDIT_URL' => '?mod=konsul_gizi_mapping_snowmed_edit&cmd=mapping_snowmed_edit_diet&mdid=' . urlencode($rs->fields['mdid']) . '&' . MYSID,
				));
				$tpl->parseConcatDynamic('row_diet');
				$rs->moveNext();
			}
		}elseif ($tab == 'texture') {
			$where_parts = array('1=1');
			if ($f_search !== '') {
				$where_parts[] = "bm.bentuk_makanan ILIKE '%" . $search_sql . "%'";
			}
			if ($f_status === 'mapped') {
				$where_parts[] = "(bmm.texture_modifier_id IS NOT NULL OR bmm.texture_food_type_id IS NOT NULL OR bmm.fluid_consistency_id IS NOT NULL)";
			} elseif ($f_status === 'unmapped') {
				$where_parts[] = "(bmm.id IS NULL OR (bmm.texture_modifier_id IS NULL AND bmm.texture_food_type_id IS NULL AND bmm.fluid_consistency_id IS NULL))";
			}

			$sql = "SELECT bm.mbmid, bm.bentuk_makanan, bmm.texture_modifier_id,
			               bmm.texture_food_type_id, bmm.fluid_consistency_id,
			               tm.code AS modifier_code, tm.display AS modifier_display,
			               food_type.code AS food_type_code, food_type.display AS food_type_display,
			               fluid.code AS fluid_code, fluid.display AS fluid_display
			          FROM mst_bentuk_makanan bm
			          LEFT JOIN satusehat_bentuk_makanan_map bmm ON bmm.mbmid = bm.mbmid
			          LEFT JOIN satusehat_texture_modifier_mapping tm ON tm.id = bmm.texture_modifier_id
			          LEFT JOIN satusehat_texture_food_type_mapping food_type ON food_type.id = bmm.texture_food_type_id
			          LEFT JOIN satusehat_fluid_consistency_mapping fluid ON fluid.id = bmm.fluid_consistency_id
			         WHERE " . implode(' AND ', $where_parts) . "
			         ORDER BY bm.bentuk_makanan
			         LIMIT 1000";

			$rs = $base->dbquery($sql);
			while ($rs && !$rs->EOF) {
				$total_data++;
				$is_mapped = ($rs->fields['texture_modifier_id'] !== null && $rs->fields['texture_modifier_id'] !== '') ||
					($rs->fields['texture_food_type_id'] !== null && $rs->fields['texture_food_type_id'] !== '') ||
					($rs->fields['fluid_consistency_id'] !== null && $rs->fields['fluid_consistency_id'] !== '');

				$tpl->assignDynamic('row_texture', array(
					'TEXTURE_NO' => $total_data,
					'MBMID' => $rs->fields['mbmid'],
					'NAMA_BENTUK' => htmlspecialchars($rs->fields['bentuk_makanan'], ENT_QUOTES),
					'TEXTURE_TYPE' => htmlspecialchars($rs->fields['texture_modifier_id'] ? $rs->fields['modifier_code'] . ' — ' . $rs->fields['modifier_display'] : '—', ENT_QUOTES),
					'TEXTURE_FOOD_TYPE' => htmlspecialchars($rs->fields['texture_food_type_id'] ? $rs->fields['food_type_code'] . ' — ' . $rs->fields['food_type_display'] : '—', ENT_QUOTES),
					'FLUID_CONSISTENCY' => htmlspecialchars($rs->fields['fluid_consistency_id'] ? $rs->fields['fluid_code'] . ' — ' . $rs->fields['fluid_display'] : '—', ENT_QUOTES),
					'TEXTURE_STATUS_LABEL' => $is_mapped ? 'Mapped' : '—',
					'TEXTURE_STATUS_CLASS' => $is_mapped ? 'mapped' : 'unmapped',
					'TEXTURE_EDIT_URL' => '?mod=konsul_gizi_mapping_snowmed_edit&cmd=mapping_snowmed_edit_texture&mbmid=' . urlencode($rs->fields['mbmid']) . '&' . MYSID,
				));
				$tpl->parseConcatDynamic('row_texture');
				$rs->moveNext();
			}
		}

		$tpl->assign(array(
			'V_TAB' => htmlspecialchars($tab, ENT_QUOTES),
			'V_F_SEARCH'  => htmlspecialchars($f_search, ENT_QUOTES),
			'COMBO_STATUS' => $status_combo,
			'TAB_DIET_CURRENT' => $tab == 'diet' ? 'snowmed-tab-active' : '',
			'TAB_TEXTURE_CURRENT' => $tab == 'texture' ? 'snowmed-tab-active' : '',
			'DISPLAY_DIET' => $tab == 'diet' ? '' : 'none',
			'DISPLAY_TEXTURE' => $tab == 'texture' ? '' : 'none',
			'TOTAL_DATA'  => $total_data,
			'SID'         => MYSID,
		));

		$this->tpl = $tpl;
	}

	/**
	 * Popup edit mapping diet (diet_type) untuk satu mdid.
	 * URL: ?mod=konsul_gizi_mapping_snowmed_edit&cmd=mapping_snowmed_edit_diet&mdid=X
	 */
	public function sub_mapping_snowmed_edit_diet(&$base)
	{
		$mdid = (int)$this->get_var('mdid', 0, 'int');
		if ($mdid <= 0) {
			die("<script>alert('Diet ID tidak valid.');window.close();</script>");
		}

		$rs_d = $base->dbquery("SELECT nama_diet FROM mst_diet WHERE mdid = $mdid");
		if (!$rs_d || $rs_d->EOF) {
			die("<script>alert('Diet tidak ditemukan.');window.close();</script>");
		}
		$nama_diet = $rs_d->fields['nama_diet'];

		$rs = $base->dbquery("SELECT diet_type_id FROM satusehat_diet_map WHERE mdid = $mdid");
		$cur_diet = '';
		if ($rs && !$rs->EOF) {
			$cur_diet = $rs->fields['diet_type_id'];
		}

		$diet_options = $base->dbquery("SELECT code || ' — ' || display ||
		                                         CASE WHEN COALESCE(local_name, '') <> ''
		                                              THEN ' (' || local_name || ')'
		                                              ELSE '' END AS label,
		                                         id
		                                    FROM satusehat_diet_type_mapping
		                                   WHERE is_active = TRUE
		                                   ORDER BY local_category NULLS LAST, display");
		$diet_combo = $diet_options->getMenu2(
			'diet_type_id',
			$cur_diet,
			true,
			false,
			0,
			'class="textbox" id="diet_type_select"'
		);

		$tpl = $base->_get_tpl('konsul_gizi_mapping_snowmed_edit_diet.html');
		$tpl->assign(array(
			'MDID'      => $mdid,
			'NAMA_DIET' => htmlspecialchars($nama_diet),
			'COMBO_DIET' => $diet_combo,
			'SID'       => MYSID,
		));

		$this->tpl = $tpl;
	}

	/** Save mapping makanan — UPSERT satusehat_paket_item_map. */
	public function sub_act_save_diet_snowmed(&$base)
	{
		$mdid    = (int)$this->get_var('mdid',         0, 'int');
		$diet_id = (int)$this->get_var('diet_type_id', 0, 'int');
		$uid     = (int)$_SESSION['userdata']->pid;

		if ($mdid <= 0) {
			die("<script>alert('Diet ID tidak valid.');history.back();</script>");
		}
		if ($diet_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_diet_type_mapping WHERE id = $diet_id AND is_active = TRUE")) {
			die("<script>alert('Diet Type tidak valid.');history.back();</script>");
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$record = array(
			'diet_type_id' => $diet_id > 0 ? $diet_id : null,
			'modify_id' => $uid,
			'modify_time' => date('Y-m-d H:i:s'),
		);
		$current = $base->dbquery("SELECT * FROM satusehat_diet_map WHERE mdid = $mdid");
		if ($current && !$current->EOF) {
			$save_sql = $base->db->GetUpdateSQL($current, $record);
		} else {
			$record['mdid'] = $mdid;
			$record['create_id'] = $uid;
			$record['create_time'] = date('Y-m-d H:i:s');
			$structure = $base->dbquery("SELECT * FROM satusehat_diet_map WHERE 1=2");
			$save_sql = $base->db->GetInsertSQL($structure, $record);
		}
		$ok = $save_sql ? $base->dbquery($save_sql) : true;
		if (!$ok) {
			$base->db->rollBackTrans();
			$base->kcfg['soft_error'] = false;
			die("<script>alert('Mapping diet gagal disimpan.');history.back();</script>");
		}
		$base->db->commitTrans();
		$base->kcfg['soft_error'] = false;

		die("<script>
		        if (window.opener && !window.opener.closed) window.opener.location.reload();
		        window.close();
		     </script>");
	}

	/** Popup edit mapping mst_bentuk_makanan ke texture modifier. */
	public function sub_mapping_snowmed_edit_texture(&$base)
	{
		$mbmid = (int)$this->get_var('mbmid', 0, 'int');
		if ($mbmid <= 0) {
			die("<script>alert('ID bentuk makanan tidak valid.');window.close();</script>");
		}

		$local = $base->dbquery("SELECT bentuk_makanan FROM mst_bentuk_makanan WHERE mbmid = $mbmid");
		if (!$local || $local->EOF) {
			die("<script>alert('Bentuk makanan tidak ditemukan.');window.close();</script>");
		}

		$current = $base->dbquery("SELECT texture_modifier_id, texture_food_type_id, fluid_consistency_id
		                             FROM satusehat_bentuk_makanan_map
		                            WHERE mbmid = $mbmid");
		$current_data = ($current && !$current->EOF) ? $current->fields : array();
		$options = $base->dbquery("SELECT code || ' — ' || display AS label, id
		                             FROM satusehat_texture_modifier_mapping
		                            WHERE is_active = TRUE
		                            ORDER BY display");
		$combo = $options->getMenu2('texture_modifier_id', $this->_array_value($current_data, 'texture_modifier_id'), true, false, 0, 'class="textbox mapping-select2" id="texture_modifier_id"');
		$food_options = $base->dbquery("SELECT code || ' — ' || display AS label, id
		                                  FROM satusehat_texture_food_type_mapping
		                                 WHERE is_active = TRUE
		                                 ORDER BY display");
		$food_combo = $food_options->getMenu2('texture_food_type_id', $this->_array_value($current_data, 'texture_food_type_id'), true, false, 0, 'class="textbox mapping-select2" id="texture_food_type_id"');
		$fluid_options = $base->dbquery("SELECT code || ' — ' || display AS label, id
		                                   FROM satusehat_fluid_consistency_mapping
		                                  WHERE is_active = TRUE
		                                  ORDER BY display");
		$fluid_combo = $fluid_options->getMenu2('fluid_consistency_id', $this->_array_value($current_data, 'fluid_consistency_id'), true, false, 0, 'class="textbox mapping-select2" id="fluid_consistency_id"');

		$tpl = $base->_get_tpl('konsul_gizi_mapping_snowmed_edit_texture.html');
		$tpl->assign(array(
			'MBMID' => $mbmid,
			'NAMA_BENTUK' => htmlspecialchars($local->fields['bentuk_makanan'], ENT_QUOTES),
			'COMBO_TEXTURE' => $combo,
			'COMBO_FOOD_TYPE' => $food_combo,
			'COMBO_FLUID' => $fluid_combo,
			'SID' => MYSID,
		));
		$this->tpl = $tpl;
	}

	/** Save mapping mst_bentuk_makanan ke texture modifier. */
	public function sub_act_save_texture_snowmed(&$base)
	{
		$mbmid = (int)$this->get_var('mbmid', 0, 'int');
		$texture_id = (int)$this->get_var('texture_modifier_id', 0, 'int');
		$food_type_id = (int)$this->get_var('texture_food_type_id', 0, 'int');
		$fluid_id = (int)$this->get_var('fluid_consistency_id', 0, 'int');
		$user_id = (int)$_SESSION['userdata']->pid;
		if ($mbmid <= 0 || !(int)$base->dbGetOne("SELECT mbmid FROM mst_bentuk_makanan WHERE mbmid = $mbmid")) {
			die("<script>alert('Bentuk makanan tidak valid.');history.back();</script>");
		}
		if ($texture_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_texture_modifier_mapping WHERE id = $texture_id AND is_active = TRUE")) {
			die("<script>alert('Texture Modifier tidak valid.');history.back();</script>");
		}
		if ($food_type_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_texture_food_type_mapping WHERE id = $food_type_id AND is_active = TRUE")) {
			die("<script>alert('Texture Modified Food Type tidak valid.');history.back();</script>");
		}
		if ($fluid_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_fluid_consistency_mapping WHERE id = $fluid_id AND is_active = TRUE")) {
			die("<script>alert('Fluid Consistency Type tidak valid.');history.back();</script>");
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$record = array(
			'texture_modifier_id' => $texture_id > 0 ? $texture_id : null,
			'texture_food_type_id' => $food_type_id > 0 ? $food_type_id : null,
			'fluid_consistency_id' => $fluid_id > 0 ? $fluid_id : null,
			'modify_id' => $user_id,
			'modify_time' => date('Y-m-d H:i:s'),
		);
		$current = $base->dbquery("SELECT * FROM satusehat_bentuk_makanan_map WHERE mbmid = $mbmid");
		if ($current && !$current->EOF) {
			$save_sql = $base->db->GetUpdateSQL($current, $record);
		} else {
			$record['mbmid'] = $mbmid;
			$record['create_id'] = $user_id;
			$record['create_time'] = date('Y-m-d H:i:s');
			$structure = $base->dbquery("SELECT * FROM satusehat_bentuk_makanan_map WHERE 1=2");
			$save_sql = $base->db->GetInsertSQL($structure, $record);
		}
		$ok = $save_sql ? $base->dbquery($save_sql) : true;
		if (!$ok) {
			$base->db->rollBackTrans();
			$base->kcfg['soft_error'] = false;
			die("<script>alert('Mapping bentuk makanan gagal disimpan.');history.back();</script>");
		}
		$base->db->commitTrans();
		$base->kcfg['soft_error'] = false;
		die("<script>if (window.opener && !window.opener.closed) window.opener.location.reload();window.close();</script>");
	}

	/** Form data sumber NutritionOrder.enteralFormula untuk satu registrasi. */
	public function sub_nutrition_order_enteral_input(&$base)
	{
		$regpid = (int)$this->get_var('regpid', 0, 'int');
		if ($regpid <= 0) {
			die("<script>alert('Registrasi pasien tidak valid.');window.close();</script>");
		}

		$patient = $base->dbquery("SELECT reg.regpid, reg.pid, format_rm(reg.pid) AS medical_record_no,
		                                      TRIM(COALESCE(person.name_real, '') || ' ' || COALESCE(person.name_marga, '')) AS patient_name
		                                 FROM regpatient reg
		                                 JOIN person ON person.pid = reg.pid
		                                WHERE reg.regpid = $regpid");
		if (!$patient || $patient->EOF) {
			die("<script>alert('Registrasi pasien tidak ditemukan.');window.close();</script>");
		}

		$formula_options = $this->_nutrition_order_options(
			$base->dbquery("SELECT id, code || ' — ' || display AS label
			                  FROM satusehat_nutrition_product_type_mapping
			                 WHERE usage_type = 'enteral' AND is_active = TRUE
			                 ORDER BY display")
		);
		$route_options = $this->_nutrition_order_options(
			$base->dbquery("SELECT id, code || ' — ' || display AS label
			                  FROM satusehat_enteral_route_mapping
			                 WHERE is_active = TRUE
			                 ORDER BY display")
		);
		$additive_options = $this->_nutrition_order_options(
			$base->dbquery("SELECT id, code || ' — ' || display AS label
			                  FROM satusehat_enteral_additive_type_mapping
			                 WHERE is_active = TRUE
			                 ORDER BY display")
		);
		$rate_options = array(
			array('id' => 'quantity', 'label' => 'Quantity'),
			array('id' => 'ratio', 'label' => 'Ratio'),
		);

		$enteral = $base->dbquery("SELECT *
		                              FROM gizi_nutrition_order_enteral
		                             WHERE regpid = $regpid");
		$enteral_data = ($enteral && !$enteral->EOF) ? $enteral->fields : array();

		$tpl = $base->_get_tpl('konsul_gizi_nutrition_order_enteral_input.html');
		$tpl->defineDynamicBlock(array('row_administration', 'row_additive'));
		$tpl->assign(array(
			'REGPID' => $regpid,
			'MEDICAL_RECORD_NO' => htmlspecialchars($patient->fields['medical_record_no'], ENT_QUOTES),
			'PATIENT_NAME' => htmlspecialchars($patient->fields['patient_name'], ENT_QUOTES),
			'FORMULA_TYPE_COMBO' => $this->_nutrition_order_select('formula_type_id', $formula_options, $this->_array_value($enteral_data, 'formula_type_id'), 'Pilih jenis formula'),
			'PRODUCT_NAME' => htmlspecialchars($this->_array_value($enteral_data, 'product_name'), ENT_QUOTES),
			'CALORIC_DENSITY_VALUE' => htmlspecialchars($this->_array_value($enteral_data, 'caloric_density_value'), ENT_QUOTES),
			'ROUTE_COMBO' => $this->_nutrition_order_select('route_id', $route_options, $this->_array_value($enteral_data, 'route_id'), 'Pilih rute pemberian'),
			'MAX_VOLUME_VALUE' => htmlspecialchars($this->_array_value($enteral_data, 'max_volume_value'), ENT_QUOTES),
			'MAX_VOLUME_CODE' => htmlspecialchars($this->_array_value($enteral_data, 'max_volume_code'), ENT_QUOTES),
			'MAX_VOLUME_UNIT' => htmlspecialchars($this->_array_value($enteral_data, 'max_volume_unit'), ENT_QUOTES),
			'ADMINISTRATION_INSTRUCTION' => htmlspecialchars($this->_array_value($enteral_data, 'administration_instruction'), ENT_QUOTES),
			'SID' => MYSID,
		));

		$administrations = false;
		if (!empty($enteral_data['gnoeid'])) {
			$gnoeid = (int)$enteral_data['gnoeid'];
			$administrations = $base->dbquery("SELECT *
			                                      FROM gizi_nutrition_order_enteral_administration
			                                     WHERE gnoeid = $gnoeid
			                                     ORDER BY gnoeaid");
		}

		$row_number = 0;
		while ($administrations && !$administrations->EOF) {
			$row_number++;
			$this->_assign_enteral_administration_row($tpl, $administrations->fields, $rate_options, $row_number);
			$administrations->moveNext();
		}
		if ($row_number == 0) {
			$this->_assign_enteral_administration_row($tpl, array(), $rate_options, 1);
		}

		$additives = false;
		if (!empty($enteral_data['gnoeid'])) {
			$gnoeid = (int)$enteral_data['gnoeid'];
			$additives = $base->dbquery("SELECT *
			                              FROM gizi_nutrition_order_enteral_additive
			                             WHERE gnoeid = $gnoeid
			                             ORDER BY gnoeaddid");
		}
		$additive_number = 0;
		while ($additives && !$additives->EOF) {
			$additive_number++;
			$this->_assign_enteral_additive_row($tpl, $additives->fields, $additive_options, $additive_number);
			$additives->moveNext();
		}
		if ($additive_number == 0) {
			$this->_assign_enteral_additive_row($tpl, array(), $additive_options, 1);
		}

		$this->tpl = $tpl;
	}

	/** Simpan data sumber enteralFormula; tidak melakukan pengiriman FHIR. */
	public function sub_act_save_nutrition_order_enteral(&$base)
	{
		$regpid = (int)$this->get_var('regpid', 0, 'int');
		$formula_type_id = (int)$this->get_var('formula_type_id', 0, 'int');
		$product_name = trim($this->get_var('product_name', '', 'txt'));
		$caloric_density_value = $this->_nutrition_order_decimal($this->get_var('caloric_density_value', null, ''));
		$route_id = (int)$this->get_var('route_id', 0, 'int');
		$max_volume_value = $this->_nutrition_order_decimal($this->get_var('max_volume_value', null, ''));
		$max_volume_code = trim($this->get_var('max_volume_code', '', 'txt'));
		$max_volume_unit = trim($this->get_var('max_volume_unit', '', 'txt'));
		$administration_instruction = trim($this->get_var('administration_instruction', '', 'txt'));
		$delete_enteral = $this->get_var('delete_enteral', '', 'txt') == 't';
		$user_id = (int)$_SESSION['userdata']->pid;

		$quantity_values = $this->_nutrition_order_post_array('quantity_value');
		$quantity_codes = $this->_nutrition_order_post_array('quantity_code', 'txt');
		$quantity_units = $this->_nutrition_order_post_array('quantity_unit', 'txt');
		$rate_types = $this->_nutrition_order_post_array('rate_type', 'txt');
		$rate_quantity_values = $this->_nutrition_order_post_array('rate_quantity_value');
		$rate_quantity_codes = $this->_nutrition_order_post_array('rate_quantity_code', 'txt');
		$rate_quantity_units = $this->_nutrition_order_post_array('rate_quantity_unit', 'txt');
		$rate_numerator_values = $this->_nutrition_order_post_array('rate_numerator_value');
		$rate_numerator_codes = $this->_nutrition_order_post_array('rate_numerator_code', 'txt');
		$rate_numerator_units = $this->_nutrition_order_post_array('rate_numerator_unit', 'txt');
		$rate_denominator_values = $this->_nutrition_order_post_array('rate_denominator_value');
		$rate_denominator_codes = $this->_nutrition_order_post_array('rate_denominator_code', 'txt');
		$rate_denominator_units = $this->_nutrition_order_post_array('rate_denominator_unit', 'txt');
		$additive_type_ids = $this->_nutrition_order_post_array('additive_type_id', 'int');
		$additive_product_names = $this->_nutrition_order_post_array('additive_product_name', 'txt');

		if ($regpid <= 0 || !(int)$base->dbGetOne("SELECT regpid FROM regpatient WHERE regpid = $regpid")) {
			die("<script>alert('Registrasi pasien tidak valid.');history.back();</script>");
		}
		if ($formula_type_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_nutrition_product_type_mapping WHERE id = $formula_type_id AND usage_type = 'enteral' AND is_active = TRUE")) {
			die("<script>alert('Jenis formula enteral tidak valid.');history.back();</script>");
		}
		if ($route_id > 0 && !(int)$base->dbGetOne("SELECT id FROM satusehat_enteral_route_mapping WHERE id = $route_id AND is_active = TRUE")) {
			die("<script>alert('Rute pemberian tidak valid.');history.back();</script>");
		}
		$allowed_additive_ids = array();
		$allowed_additives = $base->dbquery("SELECT id FROM satusehat_enteral_additive_type_mapping WHERE is_active = TRUE");
		while ($allowed_additives && !$allowed_additives->EOF) {
			$allowed_additive_ids[(int)$allowed_additives->fields['id']] = true;
			$allowed_additives->moveNext();
		}

		$current = $base->dbquery("SELECT * FROM gizi_nutrition_order_enteral WHERE regpid = $regpid");
		$has_current = ($current && !$current->EOF);
		$has_enteral_data = $formula_type_id > 0 || $product_name !== '' || $caloric_density_value !== null ||
			$route_id > 0 || $max_volume_value !== null || $max_volume_code !== '' ||
			$max_volume_unit !== '' || $administration_instruction !== '';

		$administration_rows = array();
		$row_count = max(
			count($quantity_values), count($quantity_codes), count($quantity_units), count($rate_types),
			count($rate_quantity_values), count($rate_quantity_codes), count($rate_quantity_units),
			count($rate_numerator_values), count($rate_numerator_codes), count($rate_numerator_units),
			count($rate_denominator_values), count($rate_denominator_codes), count($rate_denominator_units)
		);
		for ($i = 0; $i < $row_count; $i++) {
			$rate_type = $this->_array_value($rate_types, $i);
			if (!in_array($rate_type, array('quantity', 'ratio'))) {
				$rate_type = null;
			}
			$row = array(
				'quantity_value' => $this->_nutrition_order_decimal($this->_array_value($quantity_values, $i)),
				'quantity_code' => trim($this->_array_value($quantity_codes, $i)),
				'quantity_unit' => trim($this->_array_value($quantity_units, $i)),
				'rate_type' => $rate_type,
				'rate_quantity_value' => null,
				'rate_quantity_code' => null,
				'rate_quantity_unit' => null,
				'rate_numerator_value' => null,
				'rate_numerator_code' => null,
				'rate_numerator_unit' => null,
				'rate_denominator_value' => null,
				'rate_denominator_code' => null,
				'rate_denominator_unit' => null,
			);
			if ($rate_type == 'quantity') {
				$row['rate_quantity_value'] = $this->_nutrition_order_decimal($this->_array_value($rate_quantity_values, $i));
				$row['rate_quantity_code'] = trim($this->_array_value($rate_quantity_codes, $i));
				$row['rate_quantity_unit'] = trim($this->_array_value($rate_quantity_units, $i));
			} elseif ($rate_type == 'ratio') {
				$row['rate_numerator_value'] = $this->_nutrition_order_decimal($this->_array_value($rate_numerator_values, $i));
				$row['rate_numerator_code'] = trim($this->_array_value($rate_numerator_codes, $i));
				$row['rate_numerator_unit'] = trim($this->_array_value($rate_numerator_units, $i));
				$row['rate_denominator_value'] = $this->_nutrition_order_decimal($this->_array_value($rate_denominator_values, $i));
				$row['rate_denominator_code'] = trim($this->_array_value($rate_denominator_codes, $i));
				$row['rate_denominator_unit'] = trim($this->_array_value($rate_denominator_units, $i));
			}
			$row_has_data = $row['quantity_value'] !== null || $row['quantity_code'] !== '' || $row['quantity_unit'] !== '' ||
				$row['rate_type'] !== null || $row['rate_quantity_value'] !== null || $row['rate_quantity_code'] !== null ||
				$row['rate_quantity_unit'] !== null || $row['rate_numerator_value'] !== null || $row['rate_numerator_code'] !== null ||
				$row['rate_numerator_unit'] !== null || $row['rate_denominator_value'] !== null ||
				$row['rate_denominator_code'] !== null || $row['rate_denominator_unit'] !== null;
			if ($row_has_data) {
				$administration_rows[] = $row;
			}
		}

		$additive_rows = array();
		$additive_count = max(count($additive_type_ids), count($additive_product_names));
		for ($i = 0; $i < $additive_count; $i++) {
			$additive_type_id = (int)$this->_array_value($additive_type_ids, $i);
			$additive_product_name = trim($this->_array_value($additive_product_names, $i));
			if ($additive_type_id <= 0 && $additive_product_name === '') {
				continue;
			}
			if ($additive_type_id > 0 && !isset($allowed_additive_ids[$additive_type_id])) {
				die("<script>alert('Jenis additive enteral tidak valid.');history.back();</script>");
			}
			$additive_rows[] = array(
				'additive_type_id' => $additive_type_id > 0 ? $additive_type_id : null,
				'product_name' => $additive_product_name !== '' ? $additive_product_name : null,
			);
		}

		if (!$delete_enteral && !$has_enteral_data && count($administration_rows) == 0 && count($additive_rows) == 0) {
			die("<script>alert('Isi minimal satu data enteral atau pilih Hapus Data Enteral.');history.back();</script>");
		}

		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
		if ($delete_enteral) {
			$ok = $base->dbquery("DELETE FROM gizi_nutrition_order_enteral WHERE regpid = $regpid");
		} else {
			$record = array(
				'formula_type_id' => $formula_type_id > 0 ? $formula_type_id : null,
				'product_name' => $product_name !== '' ? $product_name : null,
				'caloric_density_value' => $caloric_density_value,
				'route_id' => $route_id > 0 ? $route_id : null,
				'max_volume_value' => $max_volume_value,
				'max_volume_code' => $max_volume_code !== '' ? $max_volume_code : null,
				'max_volume_unit' => $max_volume_unit !== '' ? $max_volume_unit : null,
				'administration_instruction' => $administration_instruction !== '' ? $administration_instruction : null,
				'modify_id' => $user_id,
				'modify_time' => date('Y-m-d H:i:s'),
			);
			if ($has_current) {
				$save_sql = $base->db->GetUpdateSQL($current, $record);
			} else {
				$record['regpid'] = $regpid;
				$record['create_id'] = $user_id;
				$record['create_time'] = date('Y-m-d H:i:s');
				$parent_structure = $base->dbquery("SELECT * FROM gizi_nutrition_order_enteral WHERE 1=2");
				$save_sql = $base->db->GetInsertSQL($parent_structure, $record);
			}
			if ($save_sql) {
				$ok = $base->dbquery($save_sql);
			} elseif (!$has_current) {
				$ok = false;
			}

			if ($ok) {
				$gnoeid = (int)$base->dbGetOne("SELECT gnoeid FROM gizi_nutrition_order_enteral WHERE regpid = $regpid");
				$ok = $gnoeid > 0;
			}
			if ($ok) {
				$ok = $base->dbquery("DELETE FROM gizi_nutrition_order_enteral_administration WHERE gnoeid = $gnoeid");
				$administration_structure = $base->dbquery("SELECT * FROM gizi_nutrition_order_enteral_administration WHERE 1=2");
				foreach ($administration_rows as $row) {
					$row['gnoeid'] = $gnoeid;
					$row['create_id'] = $user_id;
					$row['create_time'] = date('Y-m-d H:i:s');
					$row['modify_id'] = $user_id;
					$row['modify_time'] = date('Y-m-d H:i:s');
					$administration_sql = $base->db->GetInsertSQL($administration_structure, $row);
					if (!$administration_sql || !$base->dbquery($administration_sql)) {
						$ok = false;
						break;
					}
				}
			}
			if ($ok) {
				$ok = $base->dbquery("DELETE FROM gizi_nutrition_order_enteral_additive WHERE gnoeid = $gnoeid");
				$additive_structure = $base->dbquery("SELECT * FROM gizi_nutrition_order_enteral_additive WHERE 1=2");
				foreach ($additive_rows as $row) {
					$row['gnoeid'] = $gnoeid;
					$row['create_id'] = $user_id;
					$row['create_time'] = date('Y-m-d H:i:s');
					$row['modify_id'] = $user_id;
					$row['modify_time'] = date('Y-m-d H:i:s');
					$additive_sql = $base->db->GetInsertSQL($additive_structure, $row);
					if (!$additive_sql || !$base->dbquery($additive_sql)) {
						$ok = false;
						break;
					}
				}
			}
		}

		if (!$ok) {
			$base->db->rollBackTrans();
			$base->kcfg['soft_error'] = false;
			die("<script>alert('Data enteral gagal disimpan.');history.back();</script>");
		}
		$base->db->commitTrans();
		$base->kcfg['soft_error'] = false;
		die("<script>if (window.opener && !window.opener.closed) window.opener.location.reload();window.close();</script>");
	}

	/** Ubah recordset id/label menjadi array agar tidak ada query di dalam loop form. */
	protected function _nutrition_order_options($recordset)
	{
		$options = array();
		while ($recordset && !$recordset->EOF) {
			$options[] = array(
				'id' => $recordset->fields['id'],
				'label' => $recordset->fields['label'],
			);
			$recordset->moveNext();
		}
		return $options;
	}

	/** Bangun select dari opsi yang telah dimuat ke memori. */
	protected function _nutrition_order_select($name, $options, $selected, $placeholder)
	{
		$html = '<select name="' . htmlspecialchars($name, ENT_QUOTES) . '" class="textbox">';
		$html .= '<option value="">— ' . htmlspecialchars($placeholder, ENT_QUOTES) . ' —</option>';
		foreach ($options as $option) {
			$is_selected = (string)$option['id'] === (string)$selected ? ' selected' : '';
			$html .= '<option value="' . htmlspecialchars($option['id'], ENT_QUOTES) . '"' . $is_selected . '>'
				. htmlspecialchars($option['label'], ENT_QUOTES) . '</option>';
		}
		$html .= '</select>';
		return $html;
	}

	/** Assign satu baris administration enteral. */
	protected function _assign_enteral_administration_row(&$tpl, $data, $rate_options, $row_number)
	{
		$tpl->assignDynamic('row_administration', array(
			'ADMIN_NO' => $row_number,
			'QUANTITY_VALUE' => htmlspecialchars($this->_array_value($data, 'quantity_value'), ENT_QUOTES),
			'QUANTITY_CODE' => htmlspecialchars($this->_array_value($data, 'quantity_code'), ENT_QUOTES),
			'QUANTITY_UNIT' => htmlspecialchars($this->_array_value($data, 'quantity_unit'), ENT_QUOTES),
			'RATE_TYPE_COMBO' => $this->_nutrition_order_select('rate_type[]', $rate_options, $this->_array_value($data, 'rate_type'), 'Pilih tipe rate'),
			'RATE_QUANTITY_VALUE' => htmlspecialchars($this->_array_value($data, 'rate_quantity_value'), ENT_QUOTES),
			'RATE_QUANTITY_CODE' => htmlspecialchars($this->_array_value($data, 'rate_quantity_code'), ENT_QUOTES),
			'RATE_QUANTITY_UNIT' => htmlspecialchars($this->_array_value($data, 'rate_quantity_unit'), ENT_QUOTES),
			'RATE_NUMERATOR_VALUE' => htmlspecialchars($this->_array_value($data, 'rate_numerator_value'), ENT_QUOTES),
			'RATE_NUMERATOR_CODE' => htmlspecialchars($this->_array_value($data, 'rate_numerator_code'), ENT_QUOTES),
			'RATE_NUMERATOR_UNIT' => htmlspecialchars($this->_array_value($data, 'rate_numerator_unit'), ENT_QUOTES),
			'RATE_DENOMINATOR_VALUE' => htmlspecialchars($this->_array_value($data, 'rate_denominator_value'), ENT_QUOTES),
			'RATE_DENOMINATOR_CODE' => htmlspecialchars($this->_array_value($data, 'rate_denominator_code'), ENT_QUOTES),
			'RATE_DENOMINATOR_UNIT' => htmlspecialchars($this->_array_value($data, 'rate_denominator_unit'), ENT_QUOTES),
		));
		$tpl->parseConcatDynamic('row_administration');
	}

	/** Assign satu baris additive formula enteral. */
	protected function _assign_enteral_additive_row(&$tpl, $data, $additive_options, $row_number)
	{
		$tpl->assignDynamic('row_additive', array(
			'ADDITIVE_NO' => $row_number,
			'ADDITIVE_TYPE_COMBO' => $this->_nutrition_order_select('additive_type_id[]', $additive_options, $this->_array_value($data, 'additive_type_id'), 'Pilih jenis additive'),
			'ADDITIVE_PRODUCT_NAME' => htmlspecialchars($this->_array_value($data, 'product_name'), ENT_QUOTES),
		));
		$tpl->parseConcatDynamic('row_additive');
	}

	/** Ambil nilai array dengan fallback string kosong. */
	protected function _array_value($data, $key)
	{
		return is_array($data) && isset($data[$key]) ? $data[$key] : '';
	}

	/** Normalisasi decimal dari form; mendukung koma sebagai pemisah desimal. */
	protected function _nutrition_order_decimal($value)
	{
		if ($value === null || trim((string)$value) === '') {
			return null;
		}
		$value = str_replace(',', '.', trim((string)$value));
		if (!is_numeric($value) || (float)$value < 0) {
			die("<script>alert('Nilai quantity harus berupa angka nol atau lebih.');history.back();</script>");
		}
		return (float)$value;
	}

	/** Ambil POST array secara defensif dan sanitasi setiap elemen. */
	protected function _nutrition_order_post_array($key, $type = '')
	{
		$values = $this->get_var($key, array(), '');
		if (!is_array($values)) {
			return array();
		}
		return $type !== '' ? $this->safe_sql($values, $type, true) : $values;
	}


	/**
	 * AJAX: search master mst_paket_item untuk Select2.
	 * URL: ?mod=konsul_gizi&cmd=act_search_paket_item&q=<kata>
	 * Return JSON Select2 format — id = mpiid, text = nama_item (+ kategori).
	 */
	function sub_act_search_paket_item(&$base)
	{
		$q = trim($this->get_var('q', '', 'string'));
		$q_sql = pg_escape_string($q);

		$where = "WHERE is_aktif = TRUE";
		if ($q !== '') {
			$where .= " AND nama_item ILIKE '%$q_sql%'";
		}

		$rs = $base->dbquery("SELECT mpiid, nama_item, kategori
		                        FROM mst_paket_item
		                        $where
		                        ORDER BY kategori NULLS LAST, nama_item
		                        LIMIT 200");

		$results = array();
		while ($rs && !$rs->EOF) {
			$mpi = (int)$rs->fields['mpiid'];
			$n   = $rs->fields['nama_item'];
			$kat = $rs->fields['kategori'];
			$txt = $kat ? ($n . ' (' . $kat . ')') : $n;
			$results[] = array('id' => $mpi, 'text' => $txt);
			$rs->moveNext();
		}

		header('Content-Type: application/json');
		exit(json_encode(array(
			'results'    => $results,
			'pagination' => array('more' => false),
		)));
	}

	// =====================================================================
	// CRUD Master mst_paket_item
	// =====================================================================

	/**
	 * List master paket item + filter + add link.
	 * URL: ?mod=konsul_gizi&cmd=setup_paket_item
	 */
	function sub_setup_paket_item(&$base)
	{
		$tpl = $base->_get_tpl('setup_paket_item.html');
		$tpl->defineDynamicBlock('row');

		$f_search = $this->get_var('f_search', '', 'string');
		$f_aktif  = $this->get_var('f_aktif',  '',  'string');

		$where = "WHERE 1=1";
		if ($f_search !== '') {
			$where .= " AND nama_item ILIKE '%" . pg_escape_string($f_search) . "%'";
		}
		if ($f_aktif === 't') $where .= " AND is_aktif = TRUE";
		if ($f_aktif === 'f') $where .= " AND is_aktif = FALSE";

		$rs = $base->dbquery("SELECT mpiid, nama_item, kategori, is_aktif
		                        FROM mst_paket_item
		                        $where
		                        ORDER BY kategori NULLS LAST, nama_item
		                        LIMIT 1000");

		$no = 0;
		while ($rs && !$rs->EOF) {
			$no++;
			$mpiid = (int)$rs->fields['mpiid'];
			$tpl->assignDynamic('row', array(
				'NO'         => $no,
				'MPIID'      => $mpiid,
				'NAMA_ITEM'  => htmlspecialchars($rs->fields['nama_item']),
				'KATEGORI'   => htmlspecialchars($rs->fields['kategori']),
				'IS_AKTIF'   => $rs->fields['is_aktif'] === 't' ? 'Aktif' : 'Non Aktif',
				'STAT_CLASS' => $rs->fields['is_aktif'] === 't' ? 'pi-aktif' : 'pi-nonaktif',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$tpl->assign(array(
			'V_F_SEARCH'  => htmlspecialchars($f_search, ENT_QUOTES),
			'AKTIF_SEL_A' => $f_aktif === ''  ? 'selected' : '',
			'AKTIF_SEL_T' => $f_aktif === 't' ? 'selected' : '',
			'AKTIF_SEL_F' => $f_aktif === 'f' ? 'selected' : '',
			'TOTAL_ROW'   => $no,
			'SID'         => MYSID,
		));

		$this->tpl = $tpl;
	}

	/** Form add/edit master paket item (popup). */
	function sub_paket_item_add(&$base)
	{
		$mpiid = (int)$this->get_var('mpiid', 0, 'int');
		$nama  = '';
		$kat   = '';
		$aktif = 't';
		$act   = '1'; // 1 = add, 2 = edit
		if ($mpiid > 0) {
			$rs = $base->dbquery("SELECT nama_item, kategori, is_aktif FROM mst_paket_item WHERE mpiid = $mpiid");
			if ($rs && !$rs->EOF) {
				$nama  = $rs->fields['nama_item'];
				$kat   = $rs->fields['kategori'];
				$aktif = $rs->fields['is_aktif'] === 't' ? 't' : 'f';
				$act   = '2';
			}
		}

		$tpl = $base->_get_tpl('setup_paket_item_add.html');
		$tpl->assign(array(
			'MPIID'      => $mpiid,
			'VNAMA'      => htmlspecialchars($nama, ENT_QUOTES),
			'VKATEGORI'  => htmlspecialchars($kat,  ENT_QUOTES),
			'CHK_AKTIF_T'=> $aktif === 't' ? 'checked' : '',
			'CHK_AKTIF_F'=> $aktif === 'f' ? 'checked' : '',
			'ACT'        => $act,
			'TITLE'      => $act === '2' ? 'Edit Item Paket' : 'Tambah Item Paket',
			'SID'        => MYSID,
		));
		$this->tpl = $tpl;
	}

	/** Save handler add/edit/delete master paket item. */
	function sub_paket_item_act(&$base)
	{
		$mpiid = (int)$this->get_var('mpiid',     0, 'int');
		$nama  = trim($this->get_var('nama_item', '', 'string'));
		$kat   = trim($this->get_var('kategori',  '', 'string'));
		$aktif = $this->get_var('is_aktif', 't', 'string') === 'f' ? 'f' : 't';
		$act   = $this->get_var('act', '', 'string');
		$uid   = (int)$_SESSION['userdata']->pid;

		$nama_sql = pg_escape_string($nama);
		$kat_sql  = pg_escape_string($kat);
		$kat_val  = $kat === '' ? 'NULL' : "'$kat_sql'";

		$msg = '';
		$close = "if(window.opener && !window.opener.closed) window.opener.location.reload(); window.close();";

		if ($act === '1') {
			if ($nama === '') {
				die("<script>alert('Nama item wajib diisi.');history.back();</script>");
			}
			$ok = $base->dbquery("INSERT INTO mst_paket_item (nama_item, kategori, is_aktif, create_id, modify_id)
			                      VALUES ('$nama_sql', $kat_val, " . ($aktif==='t'?'TRUE':'FALSE') . ", $uid, $uid)
			                      ON CONFLICT (nama_item) DO NOTHING");
			$msg = $ok ? 'Tambah Berhasil' : 'Tambah Gagal (mungkin nama_item sudah ada)';
		}
		elseif ($act === '2') {
			if ($mpiid <= 0 || $nama === '') {
				die("<script>alert('Data tidak valid.');history.back();</script>");
			}
			$ok = $base->dbquery("UPDATE mst_paket_item
			                         SET nama_item = '$nama_sql',
			                             kategori  = $kat_val,
			                             is_aktif  = " . ($aktif==='t'?'TRUE':'FALSE') . ",
			                             modify_id = $uid,
			                             modify_time = NOW()
			                       WHERE mpiid = $mpiid");
			$msg = $ok ? 'Edit Berhasil' : 'Edit Gagal';
		}
		elseif ($act === '3') {
			if ($mpiid <= 0) {
				die("<script>alert('ID tidak valid.');history.back();</script>");
			}
			$ok = $base->dbquery("UPDATE mst_paket_item
			                         SET is_aktif = FALSE,
			                             modify_id = $uid,
			                             modify_time = NOW()
			                       WHERE mpiid = $mpiid");
			$msg = $ok ? 'Non-aktifkan Berhasil' : 'Non-aktifkan Gagal';
			$close = "window.location.replace('?mod=konsul_gizi&cmd=setup_paket_item&" . MYSID . "');";
		}

		die("<script>alert('" . addslashes($msg) . "'); $close</script>");
	}


}
