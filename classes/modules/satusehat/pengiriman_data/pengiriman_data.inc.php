<?php

require_once __DIR__ . "/../satusehat.inc.php";

/**
 * Class pengiriman_data
 * 
 * Handles data transmission operations for SatuSehat integration.
 * Provides comprehensive API endpoints for retrieving healthcare data
 * and managing terminology records.
 * 
 * @package SatuSehat
 * @author azhari@teramedik.com
 * @version 1.0.0
 */
class pengiriman_data extends Modules 
{
    /**
     * @var string Template variable for view rendering
     */
    public $tpl = "";

    /**
     * @var object Database base instance
     */
    private $base;

    /**
     * @var string Base URL API
     */
    private $baseUrl = '';

    /**
     * Constructor method
     * 
     * Initializes the pengiriman_data module and handles submenu routing.
     * 
     * @param object $base Database base instance
     * @param string $submenu Submenu identifier for routing
     * @return self
     * @throws Exception When base class is not loaded
     */
    public function pengiriman_data(&$base, $submenu = "")
    {
        if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        }

        $this->modules();
        $this->base = $base;
        $base->dbsetMode(ADODB_FETCH_ASSOC);

        // Retrieve base URL from system configuration
        // Make sure to append a backslash (/) at the end :)
        $this->baseUrl = 'http://192.168.4.105:27711/';

        if (method_exists($this, "sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        }

        return $this;
    }

    /**
     * Controller method for handling submenu routing
     * 
     * Routes requests to appropriate sub-methods based on cmd parameter.
     * Falls back to index if no valid method is found.
     * 
     * @param object $base Database base instance
     * @return mixed Result of called sub-method
     */
    public function sub_controller($base)
    {
        $submenu = $this->get_var("cmd");

        if (method_exists($this, "sub_$submenu") && $submenu != "controller") {
            $func = "sub_$submenu";
            return $this->$func($base);
        }

        return $this->sub_index($base);
    }

    /**
     * Index method for displaying main data grid
     * 
     * Retrieves and displays paginated patient registration data
     * with comprehensive filtering options and SatuSehat resource status.
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response and terminates
     */
    public function sub_index($base, $returnData = false)
    {
        $base->db->debug = true;
        $base->dbsetMode(ADODB_FETCH_ASSOC);

        // Pagination parameters
        $offset = $this->get_var('start', 0, 'int');
        $limit = $this->get_var('length', 10, 'int');

        // Filter parameters
        $rm = $this->get_var('rm', '', 'txt');
        $nama_pasien = $this->get_var('nama_pasien', '', 'txt');
        $no_reg = $this->get_var('no_reg', '', 'txt');
        $tgl_reg = $this->get_var('tgl_reg', '', 'txt');
        $nik = $this->get_var('nik', '', 'txt');
        $ihs_pasien = $this->get_var('ihs_pasien', '', 'txt');
        $dept_id = $this->get_var('dept_id', '', 'txt');
        $doctor_id = $this->get_var('doctor_id', '', 'txt');
        $status_pulang = $this->get_var('status_pulang', '', 'txt');
        $tgl_pulang = $this->get_var('tgl_pulang', '', 'txt');
        $status_pengiriman = $this->get_var('status_pengiriman', '', 'txt');

        // Build WHERE clause dynamically
        $sql_where = "WHERE 1=1";

        if ($rm)
            $sql_where .= " AND (format_rm(reg.pid) ILIKE '%$rm%' OR reg.pid::text ILIKE '%$rm%')";
        if ($nama_pasien)
            $sql_where .= " AND (pat.satusehat_nama ILIKE '%$nama_pasien%' OR pat.name_real ILIKE '%$nama_pasien%')";
        if ($no_reg)
            $sql_where .= " AND reg.no_reg::text ILIKE '%$no_reg%'";
        if ($tgl_reg)
            $sql_where .= " AND reg.reg_date::date = '$tgl_reg'::date";
        if ($nik)
            $sql_where .= " AND pat.nat_id_nr ILIKE '%$nik%'";
        if ($dept_id)
            $sql_where .= " AND reg.current_dept_nr = $dept_id";
        if ($doctor_id)
            $sql_where .= " AND doc.pid = $doctor_id";
        if ($status_pulang !== '') {
            if ($status_pulang === 'discharged') {
                $sql_where .= " AND reg.is_discharged = TRUE";
            } elseif ($status_pulang === 'not_discharged') {
                $sql_where .= " AND reg.is_discharged = FALSE";
            } elseif ($status_pulang === 'inpatient') {
                $sql_where .= " AND reg.is_inpatient = TRUE";
            }
        }
        if ($tgl_pulang)
            $sql_where .= " AND reg.discharge_date::date = '$tgl_pulang'";
        if ($status_pengiriman !== '') {
            if ($status_pengiriman === 'sent') {
                $sql_where .= " AND reg.satusehat = TRUE";
            } elseif ($status_pengiriman === 'pending') {
                $sql_where .= " AND (reg.satusehat IS NULL OR reg.satusehat = FALSE)";
            } elseif ($status_pengiriman === 'failed') {
                $sql_where .= " AND (log.resp_error IS NOT NULL)";
            }
        }

        // DEV ONLY
        // $sql_where .= " AND reg.no_reg = '2507230014'";
        // $sql_where .= " OR reg.regpid = '34506'";
        // $sql_where .= " OR reg.pid = '101380'";
        // DEV ONLY

        // SQL for checking SatuSehat resource types
        $sql_resources = 
    <<<SQL
        CASE
            WHEN satusehat_resp::text LIKE '%"resourceType":"Encounter"%' THEN TRUE
            ELSE FALSE
        END AS encounter,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"Composition"%'
            AND satusehat_resp::text LIKE '%"code":"42344-2"%' THEN TRUE
            ELSE FALSE
        END AS diet,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"Condition"%'
            AND satusehat_resp::text LIKE '%"code":"encounter-diagnosis"%' THEN TRUE
            ELSE FALSE
        END AS condition,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"AllergyIntolerance"%' THEN TRUE
            ELSE FALSE
        END AS allergy_intolerance,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"Procedure"%'
            AND (
                satusehat_resp::text LIKE '%"system":"http://hl7.org/fhir/sid/icd-9-cm"%'
                OR satusehat_resp::text LIKE '%"system":"http://snomed.info/sct"%'
            ) THEN TRUE
            ELSE FALSE
        END AS procedure,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"Observation"%'
            AND satusehat_resp::text LIKE '%"code":"vital-signs"%' THEN TRUE
            ELSE FALSE
        END AS observation,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"ClinicalImpression"%' THEN TRUE
            ELSE FALSE
        END AS clinical_impression,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"CarePlan"%'
            AND satusehat_resp::text LIKE '%"code":"736271009"%'
            AND satusehat_resp::text LIKE '%"resourceType":"ServiceRequest"%'
            AND satusehat_resp::text LIKE '%"code":"185389009"%' THEN TRUE
            ELSE FALSE
        END AS care_plan_outgoing,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"MedicationRequest"%'
            AND satusehat_resp::text LIKE '%"resourceType":"MedicationDispense"%' THEN TRUE
            ELSE FALSE
        END AS medication,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"QuestionnaireResponse"%'
            AND satusehat_resp::text LIKE '%"questionnaire":"https://fhir.kemkes.go.id/Questionnaire/Q0007"%' THEN TRUE
            ELSE FALSE
        END AS questionnaire,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"ServiceRequest"%'
            AND satusehat_resp::text LIKE '%"code":"108252007"%'
            AND satusehat_resp::text LIKE '%"resourceType":"Specimen"%'
            AND satusehat_resp::text LIKE '%"resourceType":"Observation"%'
            AND satusehat_resp::text LIKE '%"code":"laboratory"%'
            AND satusehat_resp::text LIKE '%"resourceType":"DiagnosticReport"%'
            AND satusehat_resp::text LIKE '%"code":"MB"%'
            THEN TRUE
            ELSE FALSE
        END AS laboratory_microbiology,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"ServiceRequest"%'
            AND satusehat_resp::text LIKE '%"code":"363679005"%'
            AND satusehat_resp::text LIKE '%"resourceType":"DiagnosticReport"%'
            AND satusehat_resp::text LIKE '%"code":"RAD"%'
            AND satusehat_resp::text LIKE '%"resourceType":"Observation"%'
            AND satusehat_resp::text LIKE '%"code":"imaging"%'
            THEN TRUE
            ELSE FALSE
        END AS laboratory_radiology,
        CASE 
            WHEN satusehat_resp::text LIKE '%"resourceType":"MedicationStatement"%' THEN TRUE
            ELSE FALSE
        END AS medication_statement
SQL;

        // Main query
        $sql = "WITH DistinctRecords AS (
                    SELECT DISTINCT ON (reg.regpid)
                        coalesce(nullif(reg.regpid::text, ''), '') AS id,
                        coalesce(nullif(format_rm(reg.pid), ''), '-') AS rm,
                        coalesce(nullif(reg.no_reg, ''), '-') AS no_reg,
                        coalesce(nullif(reg.reg_date::text, ''), '') AS tgl_reg,
                        reg.is_discharged::text AS status_pulang,
                        coalesce(nullif(reg.discharge_date::text, ''), '')  AS tgl_pulang,
                        coalesce(pat.satusehat_nama, '') AS nama_pasien,
                        coalesce(pat.ihs_pasien, '') AS ihs_pasien,
                        coalesce(nullif(pat.name_real, ''), '-') AS nama_pasien_his,
                        coalesce(nullif(pat.nat_id_nr, ''), '-') as nik,
                        pat.pid,
                        doc.pid AS doctor_id,
                        coalesce(doc.satusehat_nama, '') AS nama_dokter,
                        coalesce(doc.ihs_nakes, '') AS ihs_dokter,
                        coalesce(nullif(doc.name_real, ''), '-') AS nama_dokter_his,
                        coalesce(nullif(doc.nat_id_nr, ''), '-') as nik_dokter,
                        coalesce(nullif(dep.name_formal, ''), '-') AS dept,
                        reg.satusehat AS status_pengiriman,
                        log.resp_error::text AS error_pengiriman,
                        log.created_at AS waktu_pengiriman,
                        log.updated_at AS updated_waktu_pengiriman,
                        log.status_kirim AS status_terkirim,
                        $sql_resources
                        FROM regpatient reg
                    LEFT JOIN person pat ON pat.pid = reg.pid
                    LEFT JOIN person doc ON doc.pid = reg.doctor_id
                    LEFT JOIN department dep ON dep.did = reg.current_dept_nr
                    LEFT JOIN logsatusehat log ON log.regpid = reg.regpid::text
                    $sql_where
                    ORDER BY 
                        reg.regpid DESC
                ) SELECT * 
                    FROM DistinctRecords
                    ORDER BY tgl_reg DESC";

        $rs = $base->db->selectLimit($sql, $limit, $offset);
        $rc = $base->db->execute("SELECT COUNT(*) FROM ($sql) AS sub");

        $json = json_encode([
            "draw" => $this->get_var('draw', 0, 'int'),
            "recordsTotal" => $rc->fields['count'],
            "recordsFiltered" => $rc->fields['count'],
            "data" => $rs->getAll()
        ]);

        if ($returnData) return $json;
        die($json);
    }

    public function sub_export($base) {
        $result = json_decode(self::sub_index($base, true), true);

        // Template
        $tpl = $base->_get_tpl("satusehat_pengiriman_data_ekspor.html");
        $tpl->defineDynamicBlock(array('row'));

        // Export
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=satusehat_pengirman_data.xls');

        $filename   = $base->kcfg['basedir']."/images/style.css";
        $fd         = fopen ($filename, "r");
        $css        = fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
        $fd         = fopen ($filename, "r");
        $css       .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
        $fd         = fopen ($filename, "r");
        $css       .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $newtpl     = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
        $newtpl->parseConcat();
        $this->no_format_money = true;

        // Data Assignment
        $data = $result['data'];

        $resources = [
            'encounter' => 0,
            'diet' => 0,
            'condition' => 0,
            'allergy_intolerance' => 0,
            'procedure' => 0,
            'observation' => 0,
            'clinical_impression' => 0,
            'care_plan_outgoing' => 0,
            'medication' => 0,
            'medication_statement' => 0,
            'laboratory_microbiology' => 0,
            'laboratory_radiology' => 0,
            'questionnaire' => 0,
        ];

        $dataKeys = array_keys($data);
        $resourceKeys = array_keys($resources);

        $total = [
            'sent' => 0,
            'failed' => 0,
            'not_sent' => 0,
            'rows' => count($data),
            'columns' => count($dataKeys),
            'resources' => count($resources),
        ];

        foreach ($data as $index => $row) {
            $status_pulang_text = '';
            $status_pengiriman_text = '';

            if ($row['status_pulang'] == 'true') {
                $status_pulang_text = 'Sudah Pulang';
            } elseif ($row['status_pulang'] == 'false') {
                $status_pulang_text = 'Belum Pulang';
            }

            $status_pengiriman_text = '';
            if ($row['row_pengiriman']) {
                $status_pengiriman_text = 'Gagal Kirim';
            } elseif($row['status_pengiriman'] == 't') {
                $status_pengiriman_text = 'Sudah Kirim';
            } elseif ($row['status_pengiriman'] == 'f') {
                $status_pengiriman_text = 'Belum Kirim';
            }

            $tpl->assignDynamic('row', array_merge([
                'no' => $index + 1, 
                'status_pulang_text' => $status_pulang_text,
                'status_pengiriman_text' => $status_pengiriman_text,
            ], $row));

            // Count delivery status
            if (!empty($row['error_pengiriman'])) {
                $total['failed']++;
            } elseif ($row['status_pengiriman'] == 't') {
                $total['sent']++;
            } elseif ($row['status_pengiriman'] == 'f') {
                $total['not_sent']++;
            }

            // Count resources
            foreach ($resourceKeys as $resource) {
                if ($row[$resource] == 't') {
                    $resources[$resource]++;
                }
            }

            $tpl->parseConcatDynamic('row');
        }

        $tpl->assign(array_merge($total, $resources));

        $this->tpl =& $tpl;
    }

    // API Endpoint Methods - Single Responsibility Principle

    public function sub_get_documents($base) {
        $regpid = $this->get_var('regpid', '', 'txt');
        
        try {
            $doc = $base->dbQuery("SELECT 
                    adl.adlid, 
                    adl.modify_time 
                FROM askep_data_list adl 
                JOIN askep_list al on al.alid = adl.alid
                WHERE
                    al.kode_askep_satusehat = 'FSMIX00028'
                    AND adl.regpid = $regpid");

            die(static::response_success('Successfully retrieving documents', $doc->getAll()));

        } catch (Exception $th) {
            die(static::response_error($th));
        }
    }

    /**
     * Retrieve encounter data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_encounter($base) { 
        $this->base = $base;
        $this->get('encounter'); 
    }

    /**
     * Retrieve condition data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_condition($base) { 
        $this->base = $base;
        $this->get('condition'); 
    }

    /**
     * Retrieve observation data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_observation($base) { 
        $this->base = $base;
        $this->get('observation'); 
    }

    /**
     * Retrieve procedure data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_procedure($base) { 
        $this->base = $base;
        $this->get('procedure'); 
    }

    /**
     * Retrieve medication data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_medications($base) { 
        $this->base = $base;
        $this->get('medications'); 
    }

    /**
     * Retrieve medication statement data
     *
     * @param object $base Database base instance
     * @return void JSON response
     */
    public function sub_get_medicationstatement($base) { 
        $this->base = $base;
        $this->get('medication-statement'); 
    }

    /**
     * Retrieve questionnaire data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_questionnaire($base) { 
        $this->base = $base;
        $this->get('questionnaire'); 
    }

    /**
     * Retrieve laboratory data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_lab($base) { 
        $this->base = $base;
        $this->get('lab'); 
    }

    /**
     * Retrieve clinical impression data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_clinicalimpression($base) { 
        $this->base = $base;
        $this->get('clinical-impression'); 
    }

    /**
     * Retrieve allergy intolerance data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_allergyintolerance($base) { 
        $this->base = $base;
        $this->get('allergy-intolerance'); 
    }

    /**
     * Retrieve diet composition data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_diet($base) { 
        $this->base = $base;
        $this->get('diet'); 
    }

    /**
     * Retrieve care plan data
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response
     */
    public function sub_get_careplan($base) { 
        $this->base = $base;
        $this->get('careplan'); 
    }

    public function sub_update_ihs($base) {
        $nik = $this->get_var('nik', '', 'txt');
        $type = $this->get_var('type', '', 'txt');

        switch ($type) {
            case 'patient':
                $type = 'Patient';
                $col = 'ihs_pasien';
                break;

            case 'practitioner':
                $type = 'Practitioner';
                $col = 'ihs_nakes';
                break;
            
            default:
                $type = '';
                $col = '';
                break;
        }

        $encoded = SatuSehat::get_ihs($base, $type, ['identifier' => "https://fhir.kemkes.go.id/id/nik|$nik"]);
        $decoded = json_decode($encoded, true);

        try {
            $data = $decoded['data'];
            $ihs = $data['entry'][0]['resource']['id'];

            if (empty($ihs)) {
                $encoded = json_encode([
                    'status' => 'error',
                    'code' => 404,
                    'error' => 'unavailable',
                    'message' => 'NIK tidak valid atau NIK tidak terdaftar di SATUSEHAT',
                    'timestamp' => date('Y-m-d H:i:s')
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            } else {
                if ($col && $nik) {
                    $base->dbQuery("UPDATE person SET $col = '$ihs' WHERE nat_id_nr = '$nik'");
                }

                $encoded = json_encode([
                    'status' => 'success',
                    'code' => 200,
                    'data' => [
                        'id' => $ihs,
                        'type' => $type,
                    ],
                    'timestamp' => date('Y-m-d H:i:s')
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

        } catch (Exception $e) {
            $encoded = json_encode([
                'status' => 'error',
                'code' => 500,
                'message' => "Error",
                'timestamp' => date('Y-m-d H:i:s')
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }

       die($encoded);   

    }


    public function sub_send_resource($base) {
        $regpid = $this->get_var('regpid', '', 'txt');

        $res = $this->request('api/send-bundle', $regpid, 'POST', [
            'regpid' => $regpid
        ]);

        die($this->response_success('Successfully send resource', $res, 201));
    }

    public function sub_get_resource($base) {
        $regpid = $this->get_var('regpid', '', 'txt');

        $resources = $base->dbQuery("SELECT * FROM logsatusehat WHERE regpid = '$regpid' ORDER BY updated_at DESC");
        die($this->response_success('Successfully retrieving resource', $resources->getAll(), 200));
    }

    // Existing terminology management methods

    /**
     * Edit terminology record
     * 
     * Displays form for editing SNOMED/HL7 terminology records.
     * 
     * @param object $base Database base instance
     * @return void Sets template for rendering
     */
    public function sub_edit($base)
    {
        $tpl = $base->_get_tpl('satusehat_terminologi_edit.html');
        $mshid = $this->get_var('mshid', 0, 'int');

        $terminologi = $base->dbQuery("SELECT * FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");

        if ($terminologi->EOF) {
            die($this->response_error("Terminology record not found"));
        }

        $tpl->assign(array(
            'msh_type' => $base->dbquery("SELECT val, val FROM unnest(ARRAY['HL7', 'SNOMED-CT']) AS val;")->getMenu2('tipe', $terminologi->fields['msh_type'], true, false, 0, 'required'),
            'msh_module' => $terminologi->fields['msh_module'],
            'msh_code' => $terminologi->fields['msh_code'],
            'msh_code_system' => $terminologi->fields['msh_code_system'],
            'msh_display' => $terminologi->fields['msh_display'],
            'msh_desc' => $terminologi->fields['msh_desc'],
            'is_aktif' => $terminologi->fields['is_aktif'] == 't' ? 'checked' : '',
            'mshid' => $mshid,
        ));

        $this->tpl = &$tpl;
    }

    /**
     * Create new terminology record
     * 
     * Displays form for creating new SNOMED/HL7 terminology records.
     * 
     * @param object $base Database base instance
     * @return void Sets template for rendering
     */
    public function sub_create($base)
    {
        $tpl = $base->_get_tpl('satusehat_terminologi_create.html');
        $this->tpl = &$tpl;
    }

    /**
     * Update terminology record
     * 
     * Updates existing SNOMED/HL7 terminology record with new data.
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response and terminates
     */
    public function sub_update($base)
    {
        $mshid = $this->get_var('mshid', 0, 'int');
        $msh_type = $this->get_var('tipe', '', 'txt');
        $msh_module = $this->get_var('modul', '', 'txt');
        $msh_code = $this->get_var('kode', '', 'txt');
        $msh_code_system = $this->get_var('kode_sistem', '', 'txt');
        $msh_display = $this->get_var('display', '', 'txt');
        $msh_desc = $this->get_var('deskripsi', '', 'txt');
        $is_aktif = $this->get_var('status_aktif', false, 'bool');

        $terminologi = $base->dbQuery("SELECT * FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");
        if ($terminologi->EOF) {
            die($this->response_error("Terminology record not found"));
        }

        $updateData = array(
            'msh_type' => $msh_type,
            'msh_module' => $msh_module,
            'msh_code' => $msh_code,
            'msh_code_system' => $msh_code_system,
            'msh_display' => $msh_display,
            'msh_desc' => $msh_desc,
            'is_aktif' => $is_aktif ? 't' : 'f',
        );

        try {
            $updateQuery = $base->db->getUpdateSQL($terminologi, $updateData);
            if ($updateQuery) {
                $base->dbQuery($updateQuery);
                die($this->response_success("Terminology record updated successfully"));
            } else {
                die($this->response_error("Failed to update terminology record"));
            }
        } catch (Exception $e) {
            die($this->response_error("Database error: " . $e->getMessage()));
        }
    }

    /**
     * Store new terminology record
     * 
     * Creates and stores new SNOMED/HL7 terminology record in database.
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response and terminates
     */
    public function sub_store($base)
    {
        $msh_type = $this->get_var('tipe', '', 'txt');
        $msh_module = $this->get_var('modul', '', 'txt');
        $msh_code = $this->get_var('kode', '', 'txt');
        $msh_code_system = $this->get_var('kode_sistem', '', 'txt');
        $msh_display = $this->get_var('display', '', 'txt');
        $msh_desc = $this->get_var('deskripsi', '', 'txt');
        $is_aktif = $this->get_var('status_aktif', false, 'bool');

        try {
            $base->dbQuery("INSERT INTO mst_snomed_hl7_global (msh_type, msh_module, msh_code, msh_code_system, msh_display, msh_desc, is_aktif) 
                            VALUES ('$msh_type', '$msh_module', '$msh_code', '$msh_code_system', '$msh_display', '$msh_desc', " . ($is_aktif ? 'TRUE' : 'FALSE') . ")");
            die($this->response_success("Terminology record created successfully"));
        } catch (Exception $e) {
            die($this->response_error("Database error: " . $e->getMessage()));
        }
    }

    /**
     * Delete terminology record
     * 
     * Removes SNOMED/HL7 terminology record from database.
     * 
     * @param object $base Database base instance
     * @return void Outputs JSON response and terminates
     */
    public function sub_destroy($base)
    {
        $mshid = $this->get_var('mshid', 0, 'int');

        try {
            $base->dbQuery("DELETE FROM mst_snomed_hl7_global WHERE mshid = {$mshid}");
            die($this->response_success("Terminology record deleted successfully"));
        } catch (Exception $e) {
            die($this->response_error("Database error: " . $e->getMessage()));
        }
    }

    private function response($response, $endpoint = "") {
        try {
            if (is_string($response)) {
                json_decode($response, true);
            }

            if ($endpoint) {
                $response->message .= " $endpoint";
            }

            switch ($response->status) {
                case 'success':
                    return static::response_success(
                        $response->message,
                        $response->data,
                        $response->code
                    );
                    break;
                case 'error':
                    return static::response_error(
                        $response->message,
                        $response->code
                    );
                    break;
                
                default:
                    if (empty($response->data)) {
                        return static::response_error(
                            $response,
                            404
                        );
                    } else {
                        return static::response_success(
                            "success",
                            $response->data,
                            200
                        );
                    }
                    break;
            }
        } catch (Exception $th) {
            return static::response_error("Failed to process response", 500);
        }
    }

    /**
     * Core API request handler
     * 
     * Handles all API requests with proper authentication and error handling.
     * Implements single responsibility principle for API communication.
     * 
     * @param string $endpoint API endpoint path
     * @param int|null $regpid Registration patient ID
     * @param string $method HTTP method (GET, POST, PUT, DELETE)
     * @param array $data Request payload data
     * @return mixed API response data
     * @throws Exception When regpid is invalid or API request fails
     */
    private function request($endpoint, $regpid = null, $method = 'GET', $data = [])
    {
        // Validate regpid parameter
        if ($regpid === null) {
            $regpid = $this->get_var('regpid', 0, 'int');
        }
        
        if (!$regpid) {
            throw new Exception("Registration patient ID (regpid) is required");
        }

        // Generate authentication token
        $token = Satusehat::generateToken(
            $this->base, 
            $_SESSION['userdata']->login_id, 
            $this->base->kcfg['key']
        );
        
        // Execute API request
        return SatuSehat::sent_request(
            $this->base, 
            $endpoint, 
            $data, 
            $method, 
            $this->baseUrl, 
            false, 
            $token
        );
    }

    /**
     * Generic single endpoint request handler
     * 
     * Processes single API endpoint requests with standardized error handling.
     * Implements DRY principle for repetitive endpoint operations.
     * 
     * @param string $endpointType Type of endpoint (encounter, condition, etc.)
     * @param string $successMessage Success response message
     * @return void Outputs JSON response and terminates
     */
    private function get($endpointType)
    {
        $regpid = $this->get_var('regpid', 0, 'int');
        
        try {
            $endpoint = "api/$endpointType/$regpid";
            $response = $this->request($endpoint, $regpid);

            die($this->response($response, $endpointType));
        } catch (Exception $e) {
            die($this->response_error("Failed to retrieve $endpointType data: " . $e->getMessage()));
        }
    }

    /**
     * Generate standardized success response
     * 
     * Creates consistent JSON success response format across all endpoints.
     * 
     * @param string $message Success message
     * @param mixed $data Optional response data
     * @param int $code HTTP status code (default: 200)
     * @return string JSON encoded response
     */
    private static function response_success($message, $data = null, $code = 200)
    {  
        http_response_code($code);

        $response = [
            'status' => 'success',
            'code' => $code,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        return json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Generate standardized error response
     * 
     * Creates consistent JSON error response format across all endpoints.
     * 
     * @param string $message Error message
     * @param mixed $errors Optional error details
     * @param int $code HTTP status code (default: 400)
     * @return string JSON encoded response
     */
    private static function response_error($message, $code = 400, $errors = null)
    {
        $response = [
            'status' => 'error',
            'code' => $code,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s')
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        return json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}