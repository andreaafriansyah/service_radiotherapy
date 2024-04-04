<?php

# function untuk testing api (webservice) sim rs ayani

class api_tes extends Modules
{

    var $modname = "api_tes";

        function api_tes ( &$base, $submenu="" ) {
                if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        };

            $this->modules();

            if (method_exists($this,"sub_$submenu")) {
                $func = "sub_$submenu";
                $this->$func($base);
            }

            return $this;
        }

        function sub_api_tes($base){
                $tpl = $base->_get_tpl('api_tes.html');

				$dokter = $base->dbQuery("SELECT name_real, UPPER(name_real) FROM person WHERE is_doctor is true ORDER BY name_real");
                $cbdokter = $dokter->getMenu2('dokter', $this->get_var('dokter'), true, false, 0, 'class="form-control"');

                $dokter2 = $base->dbQuery("SELECT name_real, pid FROM person WHERE is_doctor is true ORDER BY name_real");
                $cbdokter2 = $dokter2->getMenu2('doc_id', $this->get_var('doc_id'), true, false, 0, 'class="form-control"');

                $dokter3 = $base->dbQuery("SELECT name_real, pid FROM person WHERE is_doctor is true ORDER BY name_real");
                $cbdokter3 = $dokter3->getMenu2('id_dokter', $this->get_var('id_dokter'), true, false, 0, 'class="form-control"');	

                $poli = $base->dbQuery("SELECT name_short,UPPER(name_short) FROM department WHERE is_dept_list = '2' GROUP BY name_short,did ORDER BY name_short");
                $cbpoli = $poli->getMenu2('klinik', $this->get_var('klinik'), true, false, 0, 'class="form-control"');

                $poli2 = $base->dbQuery("SELECT name_short,UPPER(name_short) FROM department WHERE is_dept_list = '2' GROUP BY name_short,did ORDER BY name_short");
                $cbpoli2 = $poli2->getMenu2('did', $this->get_var('did'), true, false, 0, 'class="form-control"');

                $hari = $base->dbQuery("SELECT 'SENIN' as hari , '1' as id UNION ALL
                                                                SELECT 'SELASA' as hari, '2' as id UNION ALL
                                                                SELECT 'RABU' as hari, '3' as id UNION ALL
                                                                SELECT 'KAMIS' as hari , '4' as id UNION ALL
                                                                SELECT 'JUMAT' as hari, '5' as id UNION ALL
                                                                SELECT 'SABTU' as hari, '6' as id UNION ALL
                                                                SELECT 'MINGGU' as hari, '0' as id ");
                $cbhari = $hari->getMenu2('hari', $this->get_var('hari'), true, false, 0, 'class="form-control"');

                $firm = $base->dbQuery("SELECT ifirm_name , ifirm_id FROM insurance_firm ORDER BY ifirm_id");
                $cbfirm = $firm->getMenu2('asuransi',$this->get_var('asuransi'),true,false,0,'class="form-control"');

                $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND hcid > 0 ORDER BY hcid";
                $rs2 = $base->dbquery($sql);
                $cb_class = $rs2->getMenu2('kelas',$this->get_var('kelas'),true,false,0,'class="form-control" id="kelas"');

                $tpl->assign(array(
                        'cbdokter' => $cbdokter,
                        'cbdokter2' => $cbdokter2,
                        'cbdokter3' => $cbdokter3,
                        'cbpoli' => $cbpoli,
                        'cbpoli2' => $cbpoli2,
                        'cbfirm' => $cbfirm,
                        'cbhari' => $cbhari,
                        'cbclass'  => $cb_class,
                ));

                $this->tpl = $tpl;
        }

}

?>
