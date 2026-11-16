BEGIN;

-- FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
-- Resume Medis Rawat Inap (alid 880): auto isi Tindakan Selama Di RS (order type 5, dgn ICD9)
-- dan Terapi/Obat Selama Dirawat (order obat type 10, format durasi/signa, tanpa resep pulang) saat form baru
UPDATE public.askep_list
SET form_data = '<style type="text/css">
  .label {
    color: black !important;
  }

  table {
    width: 100%;
    margin-bottom: 10px;
    border-collapse: collapse;
  }

  .table2 td {
    padding: 5px;
  }

  ,
  .table2 th {
    text-align: center;
    font-weight: bold;
  }

  .table2 input:not(.btn),
  .table input:not(.btn) {
    border: 0;
    border-bottom: 1px dotted #333;
    text-align: center;
  }

  table th {
    text-align: center;
    vertical-align: middle;
    padding: 5px;
  }

  label.checkbox {
    margin-right: 12px;
  }

  .c-inline-block>* {
    display: inline-block !important;
  }

  .c-inline>* {
    display: inline !important;
  }

  .left {
    float: left !important;
  }

  .right {
    float: right !important;
  }

  .w-100 {
    width: 100% !important;
  }

  .w-95 {
    width: 95% !important;
  }

  .w-90 {
    width: 90% !important;
  }

  .w-85 {
    width: 85% !important;
  }

  .w-80 {
    width: 80% !important;
  }

  .w-75 {
    width: 75% !important;
  }

  .w-70 {
    width: 70% !important;
  }

  .w-65 {
    width: 65% !important;
  }

  .w-60 {
    width: 60% !important;
  }

  .w-55 {
    width: 55% !important;
  }

  .w-50 {
    width: 50% !important;
  }

  .w-45 {
    width: 45% !important;
  }

  .w-40 {
    width: 40% !important;
  }

  .w-35 {
    width: 35% !important;
  }

  .w-30 {
    width: 30% !important;
  }

  .w-25 {
    width: 25% !important;
  }

  .w-20 {
    width: 20% !important;
  }

  .w-15 {
    width: 15% !important;
  }

  .w-10 {
    width: 10% !important;
  }

  .w-5 {
    width: 5% !important;
  }

  .w-0 {
    width: 0px !important;
  }

  [hidden] {
    visibility: hidden;
  }

  .d-flex {
    display: flex !important;
  }

  .flex-row-between {
    justify-content: space-between;
    align-items: center;
  }

  .ttv_inputs input {
    width: 50%;
  }

  input:not(.btn) {
    text-align: left !important;
  }

  input.text-center {
    text-align: left;
  }

  .pemeriksaan-fisik>tbody>tr>td>table {
    margin-left: 24px;
  }

  /* B: LC CSS */
  #div_img_status_lokalis .lc-picker {
    width: 96px;
  }

  #div_img_status_lokalis .lc-options,
  #div_img_status_lokalis .lc-drawing {
    left: 96px;
  }

  #div_img_status_lokalis_rule_9 .lc-picker {
    width: 96px;
  }

  #div_img_status_lokalis_rule_9 .lc-options,
  #div_img_status_lokalis_rule_9 .lc-drawing {
    left: 96px;
  }

  /* E: LC CSS */
</style>

<!-- S: FT-219693-TC88979 -->
<style>
.loading-modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.4);
    justify-content: center;
    align-items: center;
    z-index: 9999;
    display: none;
}

.loading-content {
    background: white;
    padding: 20px 30px;
    border-radius: 10px;
    text-align: center;
    min-width: 200px;
}

.spinner-loading-gan {
    width: 40px;
    height: 40px;
    margin: 0 auto 10px;
    border: 4px solid #ddd;
    border-top: 4px solid #3498db;
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}
</style>
<!-- E: FT-219693-TC88979 -->
<form class="smart-form" data-ttd="yes">
  <div class="smart-style-7" style="margin:20px auto; width:95%">
    <div class="row padding-10">
      <div class="listing">
        <input myid="check_cara" type="hidden" name="mode" value="{mode}">
        <table id="table-mother" class="table2" width="100%" border="1">
          <tbody>
            <tr>
              <th>
                <h2>RESUME MEDIS</h2>
              </th>
            </tr>
            <tr>
              <td>
                <table class="w-100">
                  <tbody>
                    <tr>
                      <td class="w-15">Tanggal Masuk</td>
                      <td class="w-0">:</td>
                      <td class="w-15">
                        <label class="input">
                          <i class="icon-append fa fa-calendar no-print"></i>
                          <input type="text" name="tanggal_masuk" data-dateformat="dd-mm-yy" class="w-100 datepicker" myid="check_cara" value="{VTGL_MASUK2}" readonly="">
                        </label>
                      </td>
                      <td class="w-15">Tanggal Keluar</td>
                      <td class="w-0">:</td>
                      <td class="w-15">
                        <label class="input">
                          <i class="icon-append fa fa-calendar no-print"></i>
                          <input type="text" name="tanggal_pulang" data-dateformat="dd-mm-yy" class="w-100 datepicker" myid="check_cara" value="{VTGL_DOKUMEN}" readonly="">
                        </label>
                      </td>
                      <td class="w-40"></td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr>
              <td>
                <b>KELUHAN UTAMA MASUK RS</b>
                <a class="SelectSOAP btn btn-default btn-sm no-print right" data-handler="keluhanUtamaHandler" data-show="DataSubjective.cc_hpi.data_cc_hpi|DataSubjective.alergi.data_alergi">
                  <i class="fa fa-edit"></i> Pilih SOAP </a>
              </td>
            </tr>
            <tr>
              <td>
                <label class="textarea">
                  <textarea name="indikasi_pasien_dirawat" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                </label>
              </td>
            </tr>
            <tr>
              <td>
                <b>PEMERIKSAAN PENUNJANG</b>
                <a class="SelectOrder btn btn-default btn-sm no-print right" data-type="6" data-handler="penunjangHandler">
                  <i class="fa fa-edit"></i> Pilih Order </a>
              </td>
            </tr>
            <tr>
              <td>
                <label class="textarea">
                  <textarea name="pemeriksaan_penunjang" type="textarea" myid="check_cara" rows="4" class="custom-scroll">Terlampir</textarea>
                </label>
              </td>
            </tr>
            <tr>
              <td>
                <table class="w-100" border="1">
                  <tbody>
                    <tr>
                      <td class="w-50">
                        <b>PEMERIKSAAN FISIK MASUK</b>
                        <a class="SelectSOAP btn btn-default btn-sm no-print right" data-handler="fisikSOAPHandler" data-show="DataObjective.pexam.data_pexam|DataObjective.other.data_other|DataObjective.sexam.data_sexam|DataObjective.O_LAINNYA.o_lainnya|DataObjective.obser.data_obser">
                          <i class="fa fa-edit"></i> Pilih SOAP </a>
                        <a class="SelectTTV btn btn-default btn-sm no-print right" data-type="6" data-handler="fisikTTVHandler">
                          <i class="fa fa-edit"></i> Pilih TTV </a>
                      </td>
                      <td class="w-50">
                        <b>PEMERIKSAAN FISIK KELUAR</b>
                        <a class="SelectSOAP btn btn-default btn-sm no-print right" data-handler="fisikSOAP2Handler" data-show="DataObjective.pexam.data_pexam|DataObjective.other.data_other|DataObjective.sexam.data_sexam|DataObjective.O_LAINNYA.o_lainnya|DataObjective.obser.data_obser">
                          <i class="fa fa-edit"></i> Pilih SOAP </a>
                        <a class="SelectTTV btn btn-default btn-sm no-print right" data-type="6" data-handler="fisikTTV2Handler">
                          <i class="fa fa-edit"></i> Pilih TTV </a>
                      </td>
                    </tr>
                    <tr>
                      <td>
                        <table width="100%" border="1" id="pemeriksaan-fisik">
                          <tbody>
                            <tr style="vertical-align: top;">
                              <td>Tekanan Darah</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="bp/bp_diastolik" data-idx="fisikTTVHandler" name="tekanan_darah" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td>Nadi</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="pr" data-idx="fisikTTVHandler" name="nadi" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Suhu</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="temperature" data-idx="fisikTTVHandler" name="suhu" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td>Frekuensi Nafas</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="rr" data-idx="fisikTTVHandler" name="frekuensi_nafas" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td class="w-15">Keadaan Umum</td>
                              <td class="w-0">:</td>
                              <td class="w-35">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.pexam.data_pexam" name="keadaan_umum" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td class="w-15">Status Lokalis</td>
                              <td class="w-0">:</td>
                              <td class="w-35">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.other.data_other" name="status_lokalis" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Kesadaran</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.sexam.data_sexam" name="kesadaran" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td rowspan="2">lainnya</td>
                              <td rowspan="2">:</td>
                              <td rowspan="2">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.O_LAINNYA.o_lainnya" name="lainnya" type="textarea" myid="check_cara" rows="5" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Pemeriksaan Fisik</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.obser.data_obser" name="pemeriksaan_fisik" id="pemeriksaan_fisik" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                      <td>
                        <table width="100%" border="1" id="pemeriksaan-fisik-2">
                          <tbody>
                            <tr style="vertical-align: top;">
                              <td>Tekanan Darah</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="bp/bp_diastolik" data-idx="fisikTTV2Handler" name="tekanan_darah2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td>Nadi</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="pr" data-idx="fisikTTV2Handler" name="nadi2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Suhu</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="temperature" data-idx="fisikTTV2Handler" name="suhu2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td>Frekuensi Nafas</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-ttv="rr" data-idx="fisikTTV2Handler" name="frekuensi_nafas2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td class="w-15">Keadaan Umum</td>
                              <td class="w-0">:</td>
                              <td class="w-35">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.pexam.data_pexam" name="keadaan_umum2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td class="w-15">Status Lokalis</td>
                              <td class="w-0">:</td>
                              <td class="w-35">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.other.data_other" name="status_lokalis2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Kesadaran</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.sexam.data_sexam" name="kesadaran2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                              <td rowspan="2">lainnya</td>
                              <td rowspan="2">:</td>
                              <td rowspan="2">
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.O_LAINNYA.o_lainnya" name="lainnya2" type="textarea" myid="check_cara" rows="5" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Pemeriksaan Fisik</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataObjective.obser.data_obser" name="pemeriksaan_fisik2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr style="vertical-align: top;">
              <td>Catatan Penting</td>
            </tr>
            <tr style="vertical-align: top;">
              <td>
                <label class="textarea">
                  <textarea name="catatan_penting" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                </label>
              </td>
            </tr>
            <tr>
              <td>
                <table class="w-100" border="1">
                  <tbody>
                    <tr>
                      <td class="w-50">
                        <b>DIAGNOSA MASUK</b>
                        <a class="SelectSOAP btn btn-default btn-sm no-print right" data-handler="diagnosaMasukHandler" data-show="DataAssesment.problem.data_problem|DataAssesment.diagnosis.data_diagnosis|DataAssesment.pnote.data_pnote">
                          <i class="fa fa-edit"></i> Pilih SOAP </a>
                      </td>
                      <td class="w-50">
                        <b>DIAGNOSA KELUAR</b>
                        <!-- S: FT-219693-TC88979 -->
                        <a class="SelectICD9 btn btn-default btn-sm no-print right" data-type="icd10" data-handler="diagnosaICD10Handler">
                          <i class="fa fa-edit"></i>
                          Pilih ICD 10
                        </a>
                        <!-- E: FT-219693-TC88979 -->
                        <a class="SelectSOAP btn btn-default btn-sm no-print right" data-handler="diagnosaKeluarHandler" data-show="DataAssesment.problem.data_problem|DataAssesment.diagnosis.data_diagnosis|DataAssesment.pnote.data_pnote">
                          <i class="fa fa-edit"></i> Pilih SOAP </a>
                      </td>
                    </tr>
                    <tr>
                      <td>
                        <table class="w-100" id="diagnosa-masuk">
                          <tbody>
                            <tr style="vertical-align: top;">
                              <td rowspan="2" class="w-20">Diagnosa</td>
                              <td rowspan="2" class="w-0">:</td>
                              <td class="w-80">
                                <label class="textarea">
                                  <textarea data-soap="DataAssesment.diagnosis.data_diagnosis" name="icd1" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataAssesment.diagnosis_freetext.diagnosis_freetext" name="diagnosa1" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Diagnosa Banding</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataAssesment.pnote.data_pnote" name="diagnosa_banding1" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                      <td>
                        <table class="w-100" id="diagnosa-keluar">
                          <tbody>
                            <tr style="vertical-align: top;">
                              <td class="w-20">ICD 10</td>
                              <td class="w-0">:</td>
                              <!-- S: FT-219693-TC88979 -->
                              <td class="w-80" id="icd10-wrapper">
                                @foreach($icd10 as $idx => $data)
                                  <div style="display: flex; gap:0.5rem; align-items: center;">
                                    <label class="input" style="flex:1;">
                                      <input type="hidden" name="icd10_icdid[]" value="{{$icd10_icdid[$idx]}}" />
                                      <input type="text" name="icd10[]" data-dateformat="dd-mm-yy" class="w-100" myid="check_cara" value="{{$data}}" readonly />
                                    </label>
                                    <img src="images/mark1.gif" style="cursor:pointer;" onclick="hapusIni(event);">
                                  </div>
                                @endforeach
                              </td>
                              <!-- E: FT-219693-TC88979 -->
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Diagnosa</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataAssesment.diagnosis_freetext.diagnosis_freetext" name="diagnosa2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                            <tr style="vertical-align: top;">
                              <td>Diagnosa Banding</td>
                              <td>:</td>
                              <td>
                                <label class="textarea">
                                  <textarea data-soap="DataAssesment.pnote.data_pnote" name="diagnosa_banding2" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                                </label>
                              </td>
                            </tr>
                          </tbody>
                        </table>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <tr>
              <td>
                <table class="w-100">
                  <tbody>
                    <tr>
                      <td class="w-50">
                        <b>TINDAKAN SELAMA DI RUMAH SAKIT</b>
                        <a class="SelectOrder btn btn-default btn-sm no-print right" data-type="5" data-handler="tindakanDirawatHandler">
                          <i class="fa fa-edit"></i> Pilih Order </a>
                      </td>
                      <td class="w-50">
                        <b>TERAPI / OBAT YANG DIBERIKAN SELAMA DIRAWAT</b>
                        <a class="SelectOrder btn btn-default btn-sm no-print right" data-type="10" data-jns_resep="!3" data-handler="obatDirawatHandler">
                          <i class="fa fa-edit"></i> Pilih Order </a>
                      </td>
                    </tr>
                    <tr>
                      <td>
                        <label class="textarea">
                          <textarea id="tindakan_selama_di_rs" name="tindakan_selama_di_rs" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                        </label>
                      </td>
                      <td>
                        <label class="textarea">
                          <textarea name="terapi_obat_selama_dirawat" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                        </label>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
            <!-- S: FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA -->
            <tr>
              <td>
                <b>TINDAKAN PEMBEDAHAN</b>
                <a class="SelectLaporanOperasi btn btn-default btn-sm no-print right" data-type="4" data-handler="laporanOperasiHandler">
                  <i class="fa fa-edit"></i>
                  Pilih Dari Laporan Operasi
                </a>
              </td>
            </tr>
            <tr>
              <td>
                <label class="textarea">
                  <textarea name="tindakan_kamar_bedah" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                </label>
              </td>
            </tr>
            <!-- E: FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA -->
            <!-- S: FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA -->
            <tr style="vertical-align: top;">
              <td>
                <b>PROCEDURE ICD 9</b>
                <a class="SelectICD9 btn btn-default btn-sm no-print right" data-type="icd9" data-handler="diagnosaICD9Handler">
                  <i class="fa fa-edit"></i>
                  Pilih ICD 9
                </a>
              </td>
            </tr>
            <tr style="vertical-align: top;">
              <td>
                <label class="textarea">
                  <textarea name="diagnosa_icd9" type="textarea" myid="check_cara" rows="2" class="custom-scroll"></textarea>
                </label>
              </td>
            </tr>
            <!-- E: FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA -->
            <tr>
              <td>
                <b>ALASAN PULANG</b>
              </td>
            </tr>
            <tr>
              <td>
                <div style="display: grid; grid-template-columns: auto auto;">
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Sembuh/Membaik">
                    <i></i> Sembuh/Membaik </label>
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Pindah Rumah Sakit Lain">
                    <i></i> Pindah Rumah Sakit Lain </label>
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Dapat Berobat Jalan">
                    <i></i> Dapat Berobat Jalan </label>
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Atas Permintaan Sendiri">
                    <i></i> Atas Permintaan Sendiri </label>
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Meninggal">
                    <i></i> Meninggal </label>
                  <label class="checkbox">
                    <input type="radio" name="alasan_pulang" myid="check_cara" value="Lain-Lain">
                    <i></i> Lain-Lain </label>
                </div>
              </td>
            </tr>
            <tr>
              <td>
                <table class="w-100" border="1">
                  <tbody>
                    <tr>
                      <td class="w-50">
                        <b>INSTRUKSI TINDAK LANJUT</b>
                        <a class="SelectPerjanjian btn btn-default btn-sm no-print right" data-handler="intruksiHandler">
                          <i class="fa fa-edit"></i> Perjanjian </a>
                      </td>
                      <td class="w-50">
                        <b>TERAPI / OBAT YANG DIBAWA PULANG</b>
                        <a class="SelectOrder btn btn-default btn-sm no-print right" data-type="10" data-handler="obatPulangHandler" data-jns_resep="3">
                          <i class="fa fa-edit"></i> Pilih Order </a>
                      </td>
                    </tr>
                    <tr>
                      <td>
                        <label class="textarea">
                          <textarea name="intruksi_tindak_lanjut" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                        </label>
                      </td>
                      <td>
                        <label class="textarea">
                          <textarea name="terapi_obat_dibawa_pulang" type="textarea" myid="check_cara" rows="4" class="custom-scroll"></textarea>
                        </label>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </td>
            </tr>
          </tbody>
        </table>
        <div class="d-flex text-center">
          <table class="w-50">
            <tbody>
              <tr>
                <td width="100%" align="center"> Dokter DPJP, </td>
              </tr>
              <tr>
                <td>
                  <table>
                    <tbody>
                      <tr>
                        <td align="center"> Tanggal: <input type="text" name="tanggal_ttd" data-dateformat="dd-mm-yy" class="datepicker" myid="check_cara" style="width:30%" value="{VDATE_NOW}"> &nbsp;&nbsp; Pukul <input type="text" name="pukul_ttd" class="timepicker" readonly="" myid="check_cara" style="width:10%" value="{VTIME_NOW}"> WIB </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td class="w-50">
                  <table class="w-100">
                    <tbody>
                      <tr>
                        <td>
                          <div style="width: 100%; height: 200px; display: flex; justify-content: center; align-items: center;">
                            <div style="display: inline-block;" class="teraesign-placeholder-1" data-name="DPJP" data-signature-name="DPJP" data-reference="dok_dpjp" data-person-type="doctor">[[TTD:{ADLID}:DPJP]]</div>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </tbody>
          </table>
          <table class="w-50">
            <tbody>
              <tr>
                <td width="100%" align="center"> Pasien/Keluarga, </td>
              </tr>
              <tr>
                <td>
                  <table>
                    <tbody>
                      <tr>
                        <td align="center"> Tanggal: <input type="text" name="tanggal_ttd_2" data-dateformat="dd-mm-yy" class="datepicker" myid="check_cara" style="width:30%" value="{VDATE_NOW}"> &nbsp;&nbsp; Pukul <input type="text" name="pukul_ttd_2" class="timepicker" readonly="" myid="check_cara" style="width:10%" value="{VTIME_NOW}"> WIB </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <div style="width: 100%; height: 200px; display: flex; justify-content: center; align-items: center;">
                    <div style="display: inline-block;" class="teraesign-placeholder-2" data-name="Pasien" data-signature-name="PASIEN" data-person-type="patient">[[TTD:{ADLID}:PASIEN]]</div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</form>
<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModal" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content padding-15">
      <div class="modal-body"></div>
    </div>
  </div>
</div>

<!-- S: FT-219693-TC88979 -->
<!-- Loading Modal -->
<div id="loadingModal" class="loading-modal" style="display:none;">
    <div class="loading-content">
        <div class="spinner-loading-gan"></div>
        <p>Loading...</p>
    </div>
</div>
<!-- E: FT-219693-TC88979 -->

<script type="text/javascript">
  var cmd = new URLSearchParams(location.search).get(''cmd'');
  if (cmd !== ''printAskepForm'') {
    $(document).ready(function() {
      getKhusus();
      getPemeriksaanPenunjang();
      getPerjanjianCu();
      getTindakanDiRumahSakit();
      // getObatRawat();
      getObatRawat2();
      if (''{VCEK_PROCEDURE_PATIENT}'' == ''Unit Rawat Inap'') {
        getSOAPUnitRawatInap();
        getSOAPUnitRawatInapAkhir();
      } else if (''{VCEK_PROCEDURE_PATIENT}'' == ''Unit Rawat Jalan'') {
        getSOAPUnitRawatJal();
        getSOAPUnitRawatInapAkhir();
      } else if (''{VCEK_PROCEDURE_PATIENT}'' == ''Unit darurat'') {
        getSOAPUnitRawatDaruatIGD();
        getSOAPByRegpidByIGD(''f'');
        getSOAPUnitRawatInapAkhir();
      } else {
        getSOAPUnitRawatInap();
        getSOAPUnitRawatInapAkhir();

      }
    });
  }
  $(document).ready(function() {
    $(document).off(''click'', ''#CreateTTD'').on(''click'', ''#CreateTTD'', function() {
      var id = $(this).attr(''data-id'');
      ttd_paraf(id);
    });
    $(document).off(''click'', ''.SelectOrder'').on(''click'', ''.SelectOrder'', function() {
      var type = $(this).attr(''data-type'');
      var idx = $(this).attr(''data-handler'');
      var bypass = type == 9 ? ''t'' : ''f'';
      var jns_resep = $(this).attr(''data-jns_resep'') || '''';
      var type_data = $(this).attr(''data-type_data'') || '''';
      // alert(idx);
      $("#myModal").modal({
        remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_list_order_form&idx='' + idx + ''&type='' + type + ''&bypass='' + bypass + ''&jns_resep='' + jns_resep + ''&type_data='' + type_data + ''&regpid={REGPID}''
      });
    });
    $(document).off(''click'', ''.SelectTTV'').on(''click'', ''.SelectTTV'', function() {
      let idx = $(this).attr(''data-handler'');
      $("#myModal").modal({
        remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=new_dokumen&regpid={REGPID}&is_gabung=t&for=document_smhg&idx='' + idx
      });
    });
    /* FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA */
    /* FT-219693-TC88979 */
    $(document)
      .off("click", ".SelectICD9")
      .on("click", ".SelectICD9", function () {
        let idx = $(this).attr("data-handler");
        let type = $(this).attr("data-type");
        $("#myModal").modal({
          remote:
            _PATH +
            "/modules/patient/?cmd=apiGetTpl&filename=modal_icd9&regpid={REGPID}&idx=" +
            idx +
            "&type=" +
            type,
        });
      });

    /* FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA */
    $(document)
      .off("click", ".SelectLaporanOperasi")
      .on("click", ".SelectLaporanOperasi", function () {
        var idx = $(this).attr("data-handler");
        // alert(idx);
        $("#myModal").modal({
          remote:
            _PATH +
            "/modules/patient/?cmd=apiGetTpl&filename=prosedure_icd9_laporan_operasi&idx=" +
            idx +
            "&regpid={REGPID}"
            + "&alid=479",
        });
      });
      
    $(document).off(''click'', ''.SelectPerjanjian'').on(''click'', ''.SelectPerjanjian'', function() {
      let idx = $(this).attr(''data-handler'');
      $("#myModal").modal({
        remote: _PATH + ''/modules/patient/patient_notes/?cmd=patientCreateAppointment&regpid={REGPID}&pid={PID}&idx='' + idx
      });
    });

    $(document).off(''click'', ''.SelectSOAP'').on(''click'', ''.SelectSOAP'', function(e){
      if (typeof AskepForm?.loadSelectSOAP === ''function'') {
        AskepForm.loadSelectSOAP.call(this, e);
      } else {
        console.error(''loadSelectSOAP tidak tersedia'');
      }
    });
    const mydata = JSON.parse(myjson) || null;
    if (!mydata && ''{VCEK_PROCEDURE_PATIENT}'' != ''Unit darurat'') {
        setupGetInitialSOAPByRegpid();
    }
    if (!mydata && ''{VCEK_PROCEDURE_PATIENT}'' != ''Unit darurat'') {
        setupGetSOAPByRegpid();
    }
    if (!mydata) setupGetTTVLatest();
    // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
    if (!mydata) setupGetTindakanDirawatLatest();
    if (!mydata) setupGetMedsLatest();
    // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END
    if (!mydata) setupGetHomeMedsLatest();
  });

  function setupGetInitialSOAPByRegpid() {
    let soap = getSOAPByRegpid(''t'');
    if (''{VCEK_IGD}'' > 0) {
      if (''{VDIDNYA}'' == 5) {}
    } else {
      keluhanUtamaHandler(soap[0]);
    }
  }

  function setupGetSOAPByRegpid() {
    let soap = getSOAPByRegpid(''f'');
    fisikSOAP2Handler(soap[0]);
    //diagnosaKeluarHandler(soap[0]);
    if ($(''[name="icd2"]'').val() == '''') {
      $(''[name="icd2"]'').val(soap[0].DataAssesment.diagnosis_freetext.diagnosis_freetext);
      $(''[name="diagnosa2"]'').val("");
    }
  }

  function getSOAPByRegpid(ascending) {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: _PATH + ''/modules/patient/patient_medical_document'',
      data: {
        cmd: ''apiGetDataSoapByRegpid'',
        regpid: $(''[name="regpid"]'').val(),
        ascending,
        limit: 1
      },
      dataType: ''json'',
      success: function(res) {
        data = JSON.parse(res.data);
        result = data.DataSOAP;
      },
      error: function(response) {},
    });
    return result;
  }
  // Parser sederhana untuk teks vital ? object ttv
  function parseVitalText(vitalText = '''') {
    const kv = {};
    vitalText.replace(/\n/g, '' '').split('','').map(s => s.trim()).filter(Boolean).forEach(pair => {
      const m = pair.match(/^(.+?)\s*=\s*(.+)$/);
      if (m) kv[m[1].trim().toLowerCase()] = m[2].trim();
    });
    // Normalisasi nama yang dipakai di data-ttv
    return {
      pr: kv[''hr''] ?? '''', // pulse rate (HR)
      bp: kv[''bp systolic''] ?? '''', // sistolik
      bp_diastolik: kv[''bp diastolic''] ?? '''',
      rr: kv[''rr''] ?? '''',
      temp: kv[''temp''] ?? '''',
      spo2: kv[''spo2''] ?? '''',
      temp: kv[''temp'']
    };
  }

  function getSOAPByRegpidByIGD(ascending) {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: _PATH + ''/modules/patient/patient_medical_document'',
      data: {
        cmd: ''apiGetDataSoapByRegpid'',
        regpid: ''{VIGD_ROW}'',
        ascending,
        limit: 1
      },
      dataType: ''json'',
      success: function(res) {
        console.log(res);
        console.log(''ini man getSOAPByRegpidByIGD'');
        data = JSON.parse(res.data);
        result = data.DataSOAP;
        const item = result?.[0] ?? {};
        // const keadaan_umum     = item?.DataObjective?.pexam?.data_pexam ?? '''';
        // const kesadaran        = item?.DataObjective?.sexam?.data_sexam ?? '''';   // mungkin kosong karena tidak ada di data
        // const pemeriksaan_fisik= item?.DataObjective?.obser?.data_obser ?? '''';
        // const status_lokalis   = item?.DataObjective?.other?.data_other ?? '''';   // mungkin kosong
        // const lainnya          = item?.DataObjective?.O_LAINNYA?.o_lainnya ?? ''''; // mungkin kosong
        // $(''[name="keadaan_umum"]'').val(keadaan_umum).trigger(''input'');
        // $(''[name="kesadaran"]'').val(kesadaran).trigger(''input'');
        // $(''#pemeriksaan_fisik'').val(pemeriksaan_fisik).trigger(''input'');
        // $(''[name="status_lokalis"]'').val(status_lokalis).trigger(''input'');
        // $(''[name="lainnya"]'').val(lainnya).trigger(''input'');
        // Parse vital ? ttv untuk pengisian otomatis
        const vitalText = item?.DataObjective?.vital?.data_vital ?? '''';
        const ttv = parseVitalText(vitalText);
        // Pastikan flag IGD valid. Jika templating server mengisi ''0''/''1'' sebagai string:
        const vcekIgd = ''{VCEK_IGD}''; // ? akan terganti server-side
        if (parseInt(vcekIgd) > 0) {
          $("#pemeriksaan-fisik [data-ttv]").each(function() {
            const field = $(this).data(''ttv''); // contoh: ''pr'' atau ''bp/bp_diastolik''
            
            // Skip kalau field sudah terisi (dari getKhusus)
            if ($(this).val().trim() !== '''') return;

            if (field === ''pr'') {
              let unit = AskepForm.mstSatuanTTV?.pr;
              if (unit) unit = ` ${unit}`;
              $(this).val((ttv.pr || '''') + (unit || ''''));
            } else if (field === ''bp/bp_diastolik'') {
              let unit = AskepForm.mstSatuanTTV?.bp_diastolik;
              if (unit) unit = ` ${unit}`;
              $(this).val(`${ttv.bp || ''''} / ${ttv.bp_diastolik || ''''}${unit || ''''}`);
            } else if (ttv[field] !== undefined) {
              $(this).val(ttv[field]);
            }
          });
          // ----- DataSubjective -----
          const subjective_cc_hpi = item?.DataSubjective?.cc_hpi?.data_cc_hpi ?? '''';
          const subjective_label = item?.DataSubjective?.sub_text ?? ''''; // "SUBJECTIVE"
          // Contoh set ke form (opsional, sesuaikan name/id di form kamu)
          if ($(''[name="indikasi_pasien_dirawat"]'').val() == '''') {
              $(''[name="indikasi_pasien_dirawat"]'').val(subjective_cc_hpi).trigger(''input'');
          }
          $(''[name="indikasi_pasien_dirawat2"]'').val(subjective_label).trigger(''input'');
          // ----- DataAssesment (ejaan di payload memang "Assesment") -----
          const assesment_dx_free = item?.DataAssesment?.diagnosis_freetext?.diagnosis_freetext ?? '''';
          const assesment_problem = item?.DataAssesment?.problem?.data_problem ?? '''';
          const assesment_label = item?.DataAssesment?.ass_text ?? ''''; // "ASSESMENT"
          // Contoh set ke form (opsional)
          $(''[name="icd1"]'').val(assesment_dx_free).trigger(''input'');
          $(''[name="problem"]'').val(assesment_problem).trigger(''input'');
          // $(''[name="assesment_label"]'').val(assesment_label).trigger(''input'');
        }
        console.log({
          keadaan_umum: item?.DataObjective?.pexam?.data_pexam ?? '''',
          kesadaran: item?.DataObjective?.sexam?.data_sexam ?? '''',
          pemeriksaan_fisik: item?.DataObjective?.obser?.data_obser ?? '''',
          status_lokalis: item?.DataObjective?.other?.data_other ?? '''',
          lainnya: item?.DataObjective?.O_LAINNYA?.o_lainnya ?? '''',
          ttv
        });
      },
      error: function(response) {},
    });
    return result;
  }

  function getSOAPUnitRawatDaruatIGD() {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: ''index.php?mod=konsol_nh&cmd=getCPPT&pid_primary=0&page=1&limit=5&all=f&sdate=&edate=&tipe_user=1'',
      data: {
        regpid: ''{VIGD_ROW}'',
        pid: $(''[name="pid"]'').val()
      },
      dataType: ''json'',
      success: function(response) {
        console.log(response); // debug semua respons
        console.log(''ini man soap IGD SAJA'');
        if (response.metadata.code == ''200'' && response.metadata.message == ''Ok'') {
          var dataSoap = response.response.data.DataSOAP;
          if (dataSoap && dataSoap.length > 0) {
            // Ambil data terakhir
            var lastData = response.response.data.DataSOAP[dataSoap.length - 1];
            var subjective_cc_hpi1 = lastData?.DataSubjective?.cc_hpi?.data_cc_hpi ?? '''';
            var riwayat_alergi = lastData?.DataSubjective?.alergi?.data_alergi ?? '''';
            var diagnosa_kerja = lastData?.DataAssesment?.diagnosis_freetext?.diagnosis_freetext ?? '''';
            var keadaan_umum = lastData?.DataObjective?.pexam?.data_pexam ?? '''';
            var kesadaran = lastData?.DataObjective?.sexam?.data_sexam ?? '''';
            var fisik = lastData?.DataObjective?.obser?.data_obser ?? '''';
            var status_lokalis = lastData?.DataObjective?.other?.data_other ?? '''';
            var lainnya = lastData?.DataObjective?.O_LAINNYA?.o_lainnya ?? '''';
            $(''[name="keadaan_umum"]'').val(keadaan_umum);
            $(''[name="kesadaran"]'').val(kesadaran);
            $(''[name="pemeriksaan_fisik"]'').val(fisik);
            $(''[name="status_lokalis"]'').val(status_lokalis);
            $(''[name="lainnya"]'').val(lainnya);

             const vitalText = lastData?.DataObjective?.vital?.data_vital ?? '''';
              const ttv = parseVitalText(vitalText) || {};

              $("#pemeriksaan-fisik [data-ttv]").each(function() {
                  const field = $(this).data(''ttv'');
                  let value = '''';
                  switch (field) {
                      case ''pr'':
                          value = ttv.pr ?? '''';
                          break;
                      case ''bp/bp_diastolik'':
                          const systolic = ttv.bp ?? '''';
                          const diastolic = ttv.bp_diastolik ?? '''';
                          const unit = AskepForm?.mstSatuanTTV?.bp_diastolik || ''mmHg'';
                          value = `${systolic} / ${diastolic} ${unit}`;
                          break;
                      case ''rr'':
                          value = ttv.rr ?? '''';
                          break;
                      case ''temperature'':
                          value = ttv.temp ?? '''';
                          break;
                      case ''spo2'':
                          value = ttv.spo2 ?? '''';
                          break;
                  }
                  if (value && value.trim() !== '''' && value.trim() !== ''/ mmHg'') {
                      $(this).val(value);
                  }
              });

            result = lastData;
          } else {
            console.warn(''Data SOAP kosong'');
            result = null;
          }
        }

      },
      error: function(response) {
        console.error(''Error mengambil data:'', response);
        result = null;
      },
    });
    return result;
  }

  function getSOAPUnitRawatJal() {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: ''index.php?mod=konsol_nh&cmd=getCPPT&pid_primary=0&page=1&limit=5&all=f&sdate=&edate=&tipe_user=1'',
      data: {
        regpid: $(''[name="regpid"]'').val(),
        pid: $(''[name="pid"]'').val()
      },
      dataType: ''json'',
      success: function(response) {
        console.log(response); // debug semua respons
        console.log(''ini man soap getSOAPUnitRawatJal'');
        if (response.metadata.code == ''200'' && response.metadata.message == ''Ok'') {
          var dataSoap = response.response.data.DataSOAP;
          if (dataSoap && dataSoap.length > 0) {
            // Ambil data terakhir
            var lastData = response.response.data.DataSOAP[dataSoap.length - 1];
            var subjective_cc_hpi1 = lastData?.DataSubjective?.cc_hpi?.data_cc_hpi ?? '''';
            var riwayat_alergi = lastData?.DataSubjective?.alergi?.data_alergi ?? '''';
            var diagnosa_kerja = lastData?.DataAssesment?.diagnosis_freetext?.diagnosis_freetext ?? '''';
            var keadaan_umum = lastData?.DataObjective?.pexam?.data_pexam ?? '''';
            var kesadaran = lastData?.DataObjective?.sexam?.data_sexam ?? '''';
            var fisik = lastData?.DataObjective?.obser?.data_obser ?? '''';
            var status_lokalis = lastData?.DataObjective?.other?.data_other ?? '''';
            var lainnya = lastData?.DataObjective?.O_LAINNYA?.o_lainnya ?? '''';
            $(''[name="keadaan_umum"]'').val(keadaan_umum);
            $(''[name="kesadaran"]'').val(kesadaran);
            $(''[name="pemeriksaan_fisik"]'').val(fisik);
            $(''[name="status_lokalis"]'').val(status_lokalis);
            $(''[name="lainnya"]'').val(lainnya);
            $(''[name="indikasi_pasien_dirawat"]'').val(`Keluhan Utama: ${subjective_cc_hpi1 || ''''}\nRiwayat Alergi: ${riwayat_alergi || ''''}`);
            if ($(''[name="icd1"]'').val() == '''') {
              $(''[name="icd1"]'').val(diagnosa_kerja);
            } else {
              $(''[name="diagnosa1"]'').val(diagnosa_kerja);
            }
            // Ambil data vital dari lastData
            const vitalText = lastData?.DataObjective?.vital?.data_vital ?? '''';
            // Parsing ke objek ttv
            const ttv = parseVitalText(vitalText) || {};
            // Debug (opsional)
            console.log(''Data vital hasil parsing:'', ttv);
            // Loop semua input yang punya atribut data-ttv
            $("#pemeriksaan-fisik [data-ttv]").each(function() {
              const field = $(this).data(''ttv''); // contoh: ''pr'', ''bp/bp_diastolik'', ''suhu'', dll
              let value = '''';
              let unit = '''';
              // Ambil satuan dari konfigurasi (jika ada)
              if (AskepForm?.mstSatuanTTV && field in AskepForm.mstSatuanTTV) {
                unit = ` ${AskepForm.mstSatuanTTV[field] || ''''}`;
              }
              switch (field) {
                case ''pr'': // Pulse rate
                  value = ttv.pr ?? '''';
                  break;
                case ''bp/bp_diastolik'': // Tekanan darah sistolik / diastolik
                  const systolic = ttv.bp_sistolik ?? ttv.bp ?? '''';
                  const diastolic = ttv.bp_diastolik ?? '''';
                  unit = ` ${AskepForm?.mstSatuanTTV?.bp_diastolik || ''mmHg''}`;
                  value = `${systolic} / ${diastolic}${unit}`;
                  break;
                case ''rr'': // Respiratory rate
                  value = ttv.rr ?? '''';
                  break;
                case ''temperature'': // Suhu tubuh
                  value = ttv.temp ?? '''';
                  break;
                case ''spo2'': // Saturasi oksigen
                  value = ttv.spo2 ?? '''';
                  break;
                default:
                  // Fallback ke field lain yang mungkin ada
                  if (ttv[field] !== undefined) {
                    value = ttv[field];
                  }
                  break;
              }
              // Set nilai ke input
              $(this).val(value);
            });
            result = lastData;
          } else {
            console.warn(''Data SOAP kosong'');
            result = null;
          }
        }
      },
      error: function(response) {
        console.error(''Error mengambil data:'', response);
        result = null;
      },
    });
    return result;
  }

  function getSOAPUnitRawatInap() {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: ''index.php?mod=konsol_nh&cmd=getCPPT&pid_primary=0&page=1&limit=5&all=f&sdate=&edate=&tipe_user=1'',
      data: {
        regpid: $(''[name="regpid"]'').val(),
        pid: $(''[name="pid"]'').val()
      },
      dataType: ''json'',
      success: function(response) {
        console.log(response); // debug semua respons
        console.log(''ini man soap'');
        if (response.metadata.code == ''200'' && response.metadata.message == ''Ok'') {
          var dataSoap = response.response.data.DataSOAP;
          if (dataSoap && dataSoap.length > 0) {
            // Ambil data terakhir
            var lastData = response?.response?.data?.DataSOAP?.[dataSoap.length - 1] ?? {};
            var subjective_cc_hpi1 = lastData?.DataSubjective?.cc_hpi?.data_cc_hpi ?? '''';
            var riwayat_alergi = lastData?.DataSubjective?.alergi?.data_alergi ?? '''';
            var diagnosa_kerja = lastData?.DataAssesment?.diagnosis_freetext?.diagnosis_freetext ?? '''';
            var keadaan_umum = lastData?.DataObjective?.pexam?.data_pexam ?? '''';
            var kesadaran = lastData?.DataObjective?.sexam?.data_sexam ?? '''';
            var fisik = lastData?.DataObjective?.obser?.data_obser ?? '''';
            var status_lokalis = lastData?.DataObjective?.other?.data_other ?? '''';
            var lainnya = lastData?.DataObjective?.O_LAINNYA?.o_lainnya ?? '''';

            $(''[name="keadaan_umum"]'').val(keadaan_umum);
            $(''[name="kesadaran"]'').val(kesadaran);
            $(''[name="pemeriksaan_fisik"]'').val(fisik);
            $(''[name="status_lokalis"]'').val(status_lokalis);
            $(''[name="lainnya"]'').val(lainnya);
            $(''[name="indikasi_pasien_dirawat"]'').val(`Keluhan Utama: ${subjective_cc_hpi1 || ''''}\nRiwayat Alergi: ${riwayat_alergi || ''''}`);
            if ($(''[name="icd1"]'').val() == '''') {
              $(''[name="icd1"]'').val(diagnosa_kerja);
            } else {
              $(''[name="diagnosa1"]'').val(diagnosa_kerja);
            }
            // Ambil data vital dari lastData
            const vitalText = lastData?.DataObjective?.vital?.data_vital ?? '''';
            // Parsing ke objek ttv
            const ttv = parseVitalText(vitalText) || {};
            // Debug (opsional)
            console.log(''Data vital hasil parsing:'', ttv);
            // Loop semua input yang punya atribut data-ttv
            $("#pemeriksaan-fisik [data-ttv]").each(function() {
              const field = $(this).data(''ttv''); // contoh: ''pr'', ''bp/bp_diastolik'', ''suhu'', dll
              let value = '''';
              let unit = '''';
              // Ambil satuan dari konfigurasi (jika ada)
              if (AskepForm?.mstSatuanTTV && field in AskepForm.mstSatuanTTV) {
                const satuanVal = AskepForm.mstSatuanTTV[field];
                unit = (satuanVal && satuanVal !== ''undefined'') ? ` ${satuanVal}` : '''';
              }
              
              switch (field) {
                case ''pr'': // Pulse rate
                  value = ttv.pr ?? '''';
                  break;
                case ''bp/bp_diastolik'': // Tekanan darah sistolik / diastolik
                  const systolic = ttv.bp_sistolik ?? ttv.bp ?? '''';
                  const diastolic = ttv.bp_diastolik ?? '''';
                  unit = ` ${AskepForm?.mstSatuanTTV?.bp_diastolik || ''mmHg''}`;
                  value = `${systolic} / ${diastolic}${unit}`;
                  break;
                case ''rr'': // Respiratory rate
                  value = ttv.rr ?? '''';
                  break;
                case ''temperature'': // Suhu tubuh
                  value = ttv.temp ?? '''';
                  break;
                case ''spo2'': // Saturasi oksigen
                  value = ttv.spo2 ?? '''';
                  break;
                default:
                  // Fallback ke field lain yang mungkin ada
                  if (ttv[field] !== undefined) {
                    value = ttv[field];
                  }
                  break;
              }
              // Set nilai ke input
              $(this).val(value);
            });
            result = lastData;
          } else {
            console.warn(''Data SOAP kosong'');
            result = null;
          }
        }
      },
      error: function(response) {
        console.error(''Error mengambil data:'', response);
        result = null;
      },
    });
    return result;
  }

  function getSOAPUnitRawatInapAkhir() {
    let result;
    $.ajax({
      type: ''get'',
      async: false,
      url: ''index.php?mod=konsol_nh&cmd=getCPPT&pid_primary=0&page=1&limit=5&all=f&sdate=&edate=&tipe_user=1'',
      data: {
        regpid: $(''[name="regpid"]'').val(),
        pid: $(''[name="pid"]'').val()
      },
      dataType: ''json'',
      success: function(response) {
        console.log(response); // debug semua respons
        console.log(''ini man soap'');
        if (response.metadata.code == ''200'' && response.metadata.message == ''Ok'') {
          var dataSoap = response.response.data.DataSOAP;
          if (dataSoap && dataSoap.length > 0) {
            // Ambil data terakhir
            var lastData = response.response.data.DataSOAP[0];
            var subjective_cc_hpi1 = lastData?.DataSubjective?.cc_hpi?.data_cc_hpi ?? '''';
            var riwayat_alergi = lastData?.DataSubjective?.alergi?.data_alergi ?? '''';
            var diagnosa_kerja = lastData?.DataAssesment?.diagnosis_freetext?.diagnosis_freetext ?? '''';
            var keadaan_umum = lastData?.DataObjective?.pexam?.data_pexam ?? '''';
            var kesadaran = lastData?.DataObjective?.sexam?.data_sexam ?? '''';
            var fisik = lastData?.DataObjective?.obser?.data_obser ?? '''';
            var status_lokalis = lastData?.DataObjective?.other?.data_other ?? '''';
            var lainnya = lastData?.DataObjective?.O_LAINNYA?.o_lainnya ?? '''';
            $(''[name="keadaan_umum2"]'').val(keadaan_umum);
            $(''[name="kesadaran2"]'').val(kesadaran);
            $(''[name="pemeriksaan_fisik2"]'').val(fisik);
            $(''[name="status_lokalis2"]'').val(status_lokalis);
            $(''[name="lainnya2"]'').val(lainnya);
            if ($(''[name="icd2"]'').val() == '''') {
              $(''[name="icd2"]'').val(diagnosa_kerja);
            } else {
              $(''[name="diagnosa2"]'').val(diagnosa_kerja);
            }
            // Ambil data vital dari lastData
            const vitalText = lastData?.DataObjective?.vital?.data_vital ?? '''';
            // Parsing ke objek ttv
            const ttv = parseVitalText(vitalText) || {};
            // Debug (opsional)
            console.log(''Data vital hasil parsing:'', ttv);
            // Loop semua input yang punya atribut data-ttv
            $("#pemeriksaan-fisik-2 [data-ttv]").each(function() {
              const field = $(this).data(''ttv''); // contoh: ''pr'', ''bp/bp_diastolik'', ''suhu'', dll
              let value = '''';
              let unit = '''';
              // Ambil satuan dari konfigurasi (jika ada)
              if (AskepForm?.mstSatuanTTV && field in AskepForm.mstSatuanTTV) {
                const satuanVal = AskepForm.mstSatuanTTV[field];
                unit = (satuanVal && satuanVal !== ''undefined'') ? ` ${satuanVal}` : '''';
              }
              switch (field) {
                case ''pr'': // Pulse rate
                  value = ttv.pr ?? '''';
                  break;
                case ''bp/bp_diastolik'': // Tekanan darah sistolik / diastolik
                  const systolic = ttv.bp_sistolik ?? ttv.bp ?? '''';
                  const diastolic = ttv.bp_diastolik ?? '''';
                  unit = ` ${AskepForm?.mstSatuanTTV?.bp_diastolik || ''mmHg''}`;
                  value = `${systolic} / ${diastolic}${unit}`;
                  break;
                case ''rr'': // Respiratory rate
                  value = ttv.rr ?? '''';
                  break;
                case ''temperature'': // Suhu tubuh
                  value = ttv.temp ?? '''';
                  break;
                case ''spo2'': // Saturasi oksigen
                  value = ttv.spo2 ?? '''';
                  break;
                default:
                  // Fallback ke field lain yang mungkin ada
                  if (ttv[field] !== undefined) {
                    value = ttv[field];
                  }
                  break;
              }
              // Set nilai ke input
              $(this).val(value);
            });
            result = lastData;
          } else {
            console.warn(''Data SOAP kosong'');
            result = null;
          }
        }
      },
      error: function(response) {
        console.error(''Error mengambil data:'', response);
        result = null;
      },
    });
    return result;
  }

  function getSOAPKhususIGD() {}

  function setupGetTTVLatest() {
    let ttv = getTTVLatest();
    $("#pemeriksaan-fisik-2 [data-ttv]").each(function() {
      let field = $(this).data(''ttv'');
      if (ttv[field]) {
        let unit = AskepForm.mstSatuanTTV?.[field];
        unit = (unit && unit !== ''undefined'') ? ` ${unit}` : '''';
        $(this).val(ttv[field] + unit);
      } else if (field == ''bp/bp_diastolik'') {
        let unit = AskepForm.mstSatuanTTV?.bp_diastolik;
        if (unit) unit = ` ${unit}`;
        else unit = '''';
        $(this).val(ttv[''bp''] + '' / '' + ttv[''bp_diastolik''] + unit);
      }
    });
  }

  function getTTVLatest() {
    let result = {};
    $.ajax({
      type: ''get'',
      async: false,
      url: ''index.php?mod=patient_noheader&cmd=get_ttv_latest'',
      data: {
        regpid: $(''[name="regpid"]'').val()
      },
      dataType: ''json'',
      success: function(res) {
        result = res.data;
      },
      error: function(response) {},
    });
    return result;
  }

  function setupGetMedsLatest() {
    let result = getMedsLatest();
    $.each(result, function(i, data) {
      data.idx = ''obatDirawatHandler'';
      obatDirawatHandler(data);
    });
  }

  function setupGetHomeMedsLatest() {
    let result = getHomeMedsLatest();
    $.each(result, function(i, data) {
      data.idx = ''obatPulangHandler'';
      obatPulangHandler(data);
    });
  }

  function getMedsLatest() {
    let result = {};
    $.ajax({
      type: ''get'',
      async: false,
      url: _PATH + ''/modules/patient'',
      data: {
        cmd: ''apiGetListOrder'',
        regpid: $(''[name="regpid"]'').val(),
        type: 10,
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
        jns_resep: ''!3''
        // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END
      },
      dataType: ''json'',
      success: function(res) {
        result = res;
      },
      error: function(response) {},
    });
    return result;
  }

  // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] START
  function setupGetTindakanDirawatLatest() {
    let result = getTindakanDirawatLatest();
    $.each(result, function(i, data) {
      data.idx = ''tindakanDirawatHandler'';
      tindakanDirawatHandler(data);
    });
  }

  function getTindakanDirawatLatest() {
    let result = {};
    $.ajax({
      type: ''get'',
      async: false,
      url: _PATH + ''/modules/patient'',
      data: {
        cmd: ''apiGetListOrder'',
        regpid: $(''[name="regpid"]'').val(),
        type: 5
      },
      dataType: ''json'',
      success: function(res) {
        result = res;
      },
      error: function(response) {},
    });
    return result;
  }
  // FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END

  function getPemeriksaanPenunjang() {
    let result;
    $.ajax({
      type: "get",
      async: false,
      url: _PATH + "/modules/patient/patient_medical_document",
      data: {
        cmd: "apiGetDataPenunjangByRegpid",
        regpid: $(''[name="regpid"]'').val(),
      },
      dataType: "json",
      success: function(res) {
        let hasilText = "";
        let totalData = 0;
        if (res.lab && res.lab.length > 0) {
          hasilText += "# Lab :\n";
          res.lab.forEach(item => {
            hasilText += item.nama.padEnd(20) + "- " + item.st_hs_ord + "\n";
          });
          hasilText += "\n";
          totalData += res.lab.length;
        }
        if (res.rad && res.rad.length > 0) {
          hasilText += "# Rad :\n";
          res.rad.forEach(item => {
            hasilText += item.nama.padEnd(20) + "- " + item.st_hs_ord + "\n";
          });
          hasilText += "\n";
          totalData += res.rad.length;
        }
        // Tambahkan kategori lain sesuai kebutuhan...
        if (totalData === 0) {
          hasilText = "Belum ada pemerikasaan penunjang";
        }
        $("[name=pemeriksaan_penunjang]").val(hasilText.trim());
      },
      error: function(response) {
        console.log("AJAX error", response);
      },
    });
    return result;
  }

  function getTindakanDiRumahSakit() {
    let result;
    $.ajax({
      type: "get",
      async: false,
      url: _PATH + "/modules/patient/patient_medical_document",
      data: {
        cmd: "apiGetDataTindakanDiRumahSakitByRegpid",
        regpid: $(''[name="regpid"]'').val(),
      },
      dataType: "json",
      success: function(res) {
        let hasilText = "";
        let totalData = 0;
        if (res.pop && res.pop.length > 0) {
          hasilText += "# TINDAKAN SELAMA DI RUMAH SAKIT :\n";
          res.pop.forEach(item => {
            hasilText += item.nama + "\n";
          });
          hasilText += "\n";
          totalData += res.pop.length;
        }
        //$("#tindakan_selama_di_rs").val(hasilText.trim());
      },
      error: function(response) {},
    });
    return result;
  }

  function getObatRawat() {
    let result;
    $.ajax({
      type: "get",
      async: false,
      url: _PATH + "/modules/patient/patient_medical_document",
      data: {
        cmd: "apiGetDataObatRawatByRegpid",
        regpid: $(''[name="regpid"]'').val(),
      },
      dataType: "json",
      success: function(res) {
        let hasilText = "";
        res.forEach(item => {
          hasilText += item.nama + "\n";
        });
        //$("[name=terapi_obat_selama_dirawat]").val(hasilText.trim());      
      },
      error: function(response) {},
    });
    return result;
  }

  function getObatRawat2() {
    let result;
    $.ajax({
      type: "get",
      async: false,
      url: _PATH + "/modules/patient/patient_medical_document",
      data: {
        cmd: "apiGetDataObatRawatByRegpid",
        regpid: $(''[name="regpid"]'').val(),
        in : 3
      },
      dataType: "json",
      success: function(res) {
        let hasilText = "";
        res.forEach(item => {
          hasilText += item.nama + "\n";
        });
        $("[name=terapi_obat_dibawa_pulang]").val(hasilText.trim());
      },
      error: function(response) {},
    });
    return result;
  }

  function getPerjanjianCu() {
    let result;
    $.ajax({
      type: "get",
      async: false,
      url: _PATH + "/modules/patient/patient_medical_document",
      data: {
        cmd: "apiGetDataPerjanjianByRegpid",
        pid: $(''[name="pid"]'').val(),
      },
      dataType: "json",
      success: function(res) {
        let hasilText = "";
        res.forEach(item => {
          hasilText += item.tgl_janji + ''-'' + item.dept_name + "\n";
        });
        $("[name=intruksi_tindak_lanjut]").val(hasilText.trim());
      },
      error: function(response) {},
    });
    return result;
  }

  function getHomeMedsLatest() {
    let result = {};
    $.ajax({
      type: ''get'',
      async: false,
      url: _PATH + ''/modules/patient'',
      data: {
        cmd: ''apiGetListOrder'',
        regpid: $(''[name="regpid"]'').val(),
        type: 10,
        jns_resep: 3
      },
      dataType: ''json'',
      success: function(res) {
        console.log(''success'');
        result = res;
      },
      error: function(response) {
        console.log(''error'');
      },
    });
    return result;
  }

  function SetOrder(nama, utama, idx, id, id_order) {
    if (typeof window[idx] === ''function'') {
      window[idx]({
        nama,
        utama,
        idx,
        id,
        id_order
      });
    }
  }

  /* FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA */
  /* FT-219693-TC88979 */
  function ModalSetICD(nama, idx, inputname, rawdata) {
    console.log(nama, idx, inputname, rawdata);
    if (typeof window[idx] === "function") {
      window[idx]({ nama, rawdata });
    }
  }

  /* FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA */
  function diagnosaICD9Handler(data) {
    let target = $(''[name="diagnosa_icd9"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      val += "\n" + data.nama;
    }
    target.val(val.replace(/^\n/, ""));
  }

  /* FT-216940-TC87366-CR_2376_-_ICD_9_ADMEDIKA */
  function laporanOperasiHandler(data) {
    let target = $(''[name="tindakan_kamar_bedah"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      val += "\n" + data.nama;
    }
    target.val(val.replace(/^\n/, ""));
  }

  /* FT-219693-TC88979 */
  function diagnosaICD10Handler(data){
    showLoading();
    const rawdata = data.rawdata;

    // check udah di insert belum
    var is_exist = false;
    $(''#icd10-wrapper input[name="icd10_icdid[]"]'').each(function(){
      if(this.value == data.rawdata.id){
        hideLoading();
        is_exist = true;
      }
    })

    if(is_exist) return false;

    insertIcdPatient(rawdata.id, function(success, message){
      if(success){
        const template = `<div style="display: flex; gap:0.5rem; align-items: center;">
                          <label class="input" style="flex:1;">
                            <input type="hidden" name="icd10_icdid[]" value="${rawdata.id}" />
                            <input type="text" name="icd10[]" data-dateformat="dd-mm-yy" class="w-100" myid="check_cara" value="${data.nama}" readonly />
                          </label>
                          <img src="images/mark1.gif" style="cursor:pointer;" onclick="hapusIni(event);">
                        </div>`;

        $(''#icd10-wrapper'').append(template);
        hideLoading();
      } else {
        hideLoading();
        alert(message);
      }
    });
  }

  /* FT-219693-TC88979 */
  function insertIcdPatient(id, callback){
    var regpid = ''{REGPID}'';
    $.ajax({
      type: ''POST'',
      async: false,
      url: _PATH + ''/modules/patient/patient_medical_document/?cmd=apiInsertIcdPatient'',
      data: {
        id: id,
        regpid: regpid,
      },
      dataType: ''json'',
      success: function(res) {
        callback(res.success, res.message);
      },
      error: function(response) {
        callback(false, ''Server internal error'');
      },
    });
  }

  /* FT-219693-TC88979 */
  function hapusIni(ev){
    showLoading();
    const parentEl = ev.target.parentElement;
    const icd10_icdid = parentEl.querySelector(''input[name="icd10_icdid[]"]'').value;
    hapusIcdPatient(icd10_icdid, function(success, message){
      if(success){
        parentEl.remove();
        hideLoading();
      } else {
        hideLoading();
        alert(message);
      }
    });
  }

  /* FT-219693-TC88979 */
  function hapusIcdPatient(id, callback){
    var regpid = ''{REGPID}'';
    $.ajax({
      type: ''POST'',
      async: false,
      url: _PATH + ''/modules/patient/patient_medical_document/?cmd=apiHapusIcdPatient'',
      data: {
        id: id,
        regpid: regpid,
      },
      dataType: ''json'',
      success: function(res) {
        callback(res.success, res.message);
      },
      error: function(response) {
        callback(false, ''Server internal error'');
      },
    });
  }

  function setTTV(data, idx) {
    if (typeof window[idx] === ''function'') {
      window[idx]({
        idx,
        ...data
      });
    }
  }

  function keluhanUtamaHandler(data) {
    let keluhan_utama = _.get(data, ''DataSubjective.cc_hpi.data_cc_hpi'');
    let riwayat_alergi = _.get(data, ''DataSubjective.alergi.data_alergi'')?.replaceAll(''\n'', ''; '');
    $(''[name="indikasi_pasien_dirawat"]'').val(`Keluhan Utama: ${keluhan_utama || ''''}\nRiwayat Alergi: ${riwayat_alergi || ''''}`);
  }

  function penunjangHandler(data) {
    let target = $(''[name="pemeriksaan_penunjang"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      let label = (data.id == 1) ? ''# Lab :'' : ''# Rad :'';
      let arr = val.split("\n");
      if (arr[0] == "Terlampir") arr.splice(0, 1);
      let idx = arr.findIndex(line => line.trim() === label);
      if (idx == -1) {
        arr.splice(0, 0, label);
        idx++;
      }
      arr.splice(idx + 1, 0, data.nama);
      val = arr.join("\n");
    }
    target.val(val);
  }

  function fisikSOAPHandler(data) {
    $(''#pemeriksaan-fisik [data-soap]'').each(function() {
      let field = $(this).data(''soap'');
      $(this).val(_.get(data, field));
    });
  }

  function fisikTTVHandler(data) {
    $("#pemeriksaan-fisik [data-ttv]").filter(function() {
      var idx = $(this).attr(''data-idx'').split('','');
      return idx.includes(''fisikTTVHandler'');
    }).each(function() {
      let field = $(this).data(''ttv'');
      let unit = AskepForm.mstSatuanTTV?.[field];
      unit = unit ? ` ${unit}` : '''';
      $(this).val(data[field] + unit);
      if (field == ''bp/bp_diastolik'') {
        let unit = AskepForm.mstSatuanTTV?.bp_diastolik;
        unit = unit ? ` ${unit}` : '''';
        $(this).val(data[''bp''] + '' / '' + data[''bp_diastolik''] + unit);
      }
    });
  }

  function fisikSOAP2Handler(data) {
    $(''#pemeriksaan-fisik-2 [data-soap]'').each(function() {
      let field = $(this).data(''soap'');
      $(this).val(_.get(data, field) || ''-'');
    });
  }

  function fisikTTV2Handler(data) {
    $("#pemeriksaan-fisik-2 [data-ttv]").filter(function() {
      var idx = $(this).attr(''data-idx'').split('','');
      return idx.includes(''fisikTTV2Handler'');
    }).each(function() {
      let field = $(this).data(''ttv'');
      let unit = AskepForm.mstSatuanTTV?.[field];
      unit = (unit && unit !== ''undefined'') ? ` ${unit}` : '''';
      $(this).val(data[field] + unit);
      if (field == ''bp/bp_diastolik'') {
        let unit = AskepForm.mstSatuanTTV?.bp_diastolik;
        if (unit) unit = ` ${unit}`;
        $(this).val(data[''bp''] + '' / '' + data[''bp_diastolik''] + unit);
      }
    });
  }

  function diagnosaMasukHandler(data) {
    console.log(''ini datanya nya man'');
    console.log(data);
    $(''#diagnosa-masuk [data-soap]'').each(function() {
      let field = $(this).data(''soap'');
      $(this).val(_.get(data, field));
    });
  }

  function diagnosaKeluarHandler(data) {
    $(''#diagnosa-keluar [data-soap]'').each(function() {
      let field = $(this).data(''soap'');
      $(this).val(_.get(data, field));
    });
  }

  function tindakanDirawatHandler(data) {
    let target = $(''[name="tindakan_selama_di_rs"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      val += ''\n'' + data.nama;
    }
    target.val(val.replace(/^\n/, ''''));
  }

  function obatDirawatHandler(data) {
    let target = $(''[name="terapi_obat_selama_dirawat"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      val += ''\n'' + data.nama;
    }
    target.val(val.replace(/^\n/, ''''));
  }

  function intruksiHandler(data) {
    let target = $(''[name="intruksi_tindak_lanjut"]'');
    let val = target.val();
    if (!val.includes(data.txt)) {
      val += ''\n'' + data.txt;
    }
    target.val(val.replace(/^\n/, ''''));
  }

  function obatPulangHandler(data) {
    let target = $(''[name="terapi_obat_dibawa_pulang"]'');
    let val = target.val();
    if (!val.includes(data.nama)) {
      val += ''\n'' + data.nama;
    }
    target.val(val.replace(/^\n/, ''''));
  }

  function ttd_paraf(id) {
    var pid = ''{PID}'';
    var regpid = ''{REGPID}'';
    PopupCenter(''index.php?mod=ttd_pentablet_2&cmd=ttd_pentablet_2&jenis='' + id + ''&pid='' + pid + ''&regpid='' + regpid, ''pop'', 800, 400);
  }

  function getKhusus() {
        console.log(''=== getKhusus() START ==='');
    console.log(''VCEK_IGD:'', ''{VCEK_IGD}'');
    console.log(''VCEK_PROCEDURE_PATIENT:'', ''{VCEK_PROCEDURE_PATIENT}'');
    console.log(''here'');
    if (''{VCEK_IGD}'' > 0) {
      if (''{VCEK_PROCEDURE_PATIENT}'' == ''Unit darurat'') {

            let rawKeluhan = `{VTXT_KELUHAN_IGD}`;
            console.log(''RAW VTXT_KELUHAN_IGD:'', rawKeluhan);

            let bersih = rawKeluhan
                .replace(/^"(.*)"$/, ''$1'')
                .replace(/\\n/g, ''\n'')
                .replace(/^"|"$/g, '''');
            
            console.log(''Setelah clean:'', bersih); 

            $(''[name="indikasi_pasien_dirawat"]'').val(bersih);

            console.log(''Nilai field setelah diset:'', $(''[name="indikasi_pasien_dirawat"]'').val());

        $(''[name="indikasi_pasien_dirawat"]'').val(`{VTXT_KELUHAN_IGD}`.replace(/^"(.*)"$/, ''$1'') // hapus tanda kutip di awal & akhir
          .replace(/\\n/g, ''\n'') // ubah literal \n jadi baris baru
          .replace(/^"|"$/g, '''') // jaga-jaga kalau masih ada sisa kutip
        );

    $(''[name="indikasi_pasien_dirawat"]'').on(''change input'', function() {
        console.trace(''?? indikasi_pasien_dirawat BERUBAH menjadi:'', $(this).val());
    });
      }
    } else {}

    if (''{VCEK_PROCEDURE_PATIENT}'' == ''Unit darurat'') {
      // ambil data dinamis dari server
      let dataText = `{VDATA_KHUSUS}`;
      // pastikan tidak kosong
      if (dataText && dataText.trim() !== ''{}'' && dataText.trim() !== '''') {
        try {
          // ?? langkah 1: bersihkan karakter rusak
          dataText = dataText.replace(/\\(?!["\\/bfnrtu])/g, ''\\\\'') // escape backslash liar
            .replace(/\r/g, ''\\r'') // ubah carriage return jadi escape
            .replace(/\n/g, ''\\n''); // ubah newline jadi escape
          // ?? langkah 2: parse JSON
          const json_khusus = JSON.parse(dataText);
          // ?? langkah 3: ambil nilai penting
          let tekanan_darahnya = ((json_khusus.Inputan17 && json_khusus.Inputan17 !== '''') ? json_khusus.Inputan17 : (json_khusus.ttv_td && json_khusus.ttv_td !== '''' ? json_khusus.ttv_td : ''0'')) + ''/'' + ((json_khusus.ttv_td1 && json_khusus.ttv_td1 !== '''') ? json_khusus.ttv_td1 : ''0'') + '' mmHg'';
          let suhunya = json_khusus.ttv_suhu || '''';
          let nadinyo = json_khusus.ttv_nadi || '''';
          let nafasyo = json_khusus.ttv_nafas || '''';
          let diagnosis_kerja = json_khusus.DiagnosisKerja || '''';
          // ?? langkah 4: isi ke form
          $(''[name="suhu"]'').val(suhunya);
          $(''[name="tekanan_darah"]'').val(tekanan_darahnya);
          $(''[name="nadi"]'').val(nadinyo);
          $(''[name="frekuensi_nafas"]'').val(nafasyo);
          if ($(''[name="icd1"]'').val() == '''') {
            $(''[name="icd1"]'').val(diagnosis_kerja);
            $(''[name="diagnosa1"]'').val("");
          } else {
            $(''[name="diagnosa1"]'').val(diagnosis_kerja);
          }
          console.log(''? JSON parsed successfully:'', json_khusus);
        } catch (err) {
          console.error(''? JSON.parse error:'', err.message);
          console.log(''dataText:'', dataText);
        }
      } else {
        console.warn(''?? dataText kosong'');
      }

    }
    console.log(''=== getKhusus() END ==='');
  }

  function tampil_ttd_2(x, y) {
    $(''#back_img_'' + x).text('''');
    $(''#back_img_'' + x).css(''display'', (y ? ''none'' : ''''));
    $("#paraf_" + x).val(y);
    $("#image_paraf_" + x).css("display", (y ? '''' : ''none''));
    $("#image_paraf_" + x).attr("src", "" + y + "");
  }

  function SetTTD() {
    $(''input[data-name="paraf"]'').each(function() {
      var id = $(this).attr(''data-id'');
      var ttd = $(this).val();
      var def = ''paraf'';
      if (ttd == '''') {
        $(''#back_img_'' + id).text(def);
        $(''#back_img_'' + id).css({
          "display": "",
          "font-style": "italic",
          "width": 200,
          "height": 100,
          "text-align": "center"
        });
        $(''#image_paraf_'' + id).css(''display'', ''none'');
      } else {
        $(''#back_img_'' + id).text('''');
        $(''#back_img_'' + id).css(''display'', ''none'');
        $(''#image_paraf_'' + id).css(''display'', '''');
        $(''#image_paraf_'' + id).attr("src", "" + ttd + "");
      }
    });
  }

  function PopupCenter(url, title, w, h) {
    var dualScreenLeft = window.screenLeft != undefined ? window.screenLeft : screen.left;
    var dualScreenTop = window.screenTop != undefined ? window.screenTop : screen.top;
    var width = window.innerWidth ? window.innerWidth : document.documentElement.clientWidth ? document.documentElement.clientWidth : screen.width;
    var height = window.innerHeight ? window.innerHeight : document.documentElement.clientHeight ? document.documentElement.clientHeight : screen.height;
    var left = ((width / 2) - (w / 2)) + dualScreenLeft + 100;
    var top = ((height / 2) - (h / 2)) + dualScreenTop + 100;
    var newWindow = window.open(url, title, ''scrollbars=yes, width='' + w + '', height='' + h + '', top='' + top + '', left='' + left);
    if (window.focus) newWindow.focus();
  }

  // FT-219693-TC88979
  function showLoading(text = ''Please wait...'') {
    document.querySelector(''#loadingModal p'').textContent = text;
    document.getElementById(''loadingModal'').style.display = ''flex'';
  }

  // FT-219693-TC88979
  function hideLoading() {
    document.getElementById(''loadingModal'').style.display = ''none'';
  }
</script>',
    modify_time = now()
WHERE alid = 880;
-- FT-251883-TC109512-CR_2496_-_Automasi_pengisian_resume_medis_pada_kolom_tindakan_dan_terapi[AI] END

END;
