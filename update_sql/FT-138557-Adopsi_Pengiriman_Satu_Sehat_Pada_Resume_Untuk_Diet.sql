--FIELD UNTUK MENAMPUNG INTRUKSI DIET RESUME MEDIS SATU SEHAT
ALTER TABLE public.regpatient ADD instruksi_pulang varchar NULL;

--UPDATE FORM BUILDER RESUME MEDIS
UPDATE public.askep_list
SET akid=1, apid=0, listcode='RM000005', listname='Ringkasan Pasien Pulang', is_scan=false, link_askep='#m/patient/patient_medical_document/?cmd=askep_form', link_askep_new=NULL, link_scan=NULL, link_print=NULL, is_inpatient=false, is_old_templates=false, tblname=NULL, urutan=NULL, is_active=true, create_id=1, create_time='2018-05-10 14:27:38.000', modify_id=1, modify_time='2021-09-30 14:17:14.000', is_form_builder=true, form_data='<script type="text/javascript">
  $(document).ready(function () {
    showText(1, $(''input[name=alasan_pulang]''));
  });

  function showText(idx, obj) {
        if (idx == 1) {
            if (obj.value == ''lain'')
                $(''#alasan_pulang_lain_txt'').show();
            else
                $(''#alasan_pulang_lain_txt'').hide();

            if (obj.value == ''diet_kontrol'')
                $("#intruksi_tindak_lanjut").val(''Rekomendasi diet rendah lemak, rendah kalori'')
        }
    }

  function SetOrder(nama, is_utama, idx, id) {
    var penun = $(''textarea[id=pemeriksaan_penunjang]'').val();
    var diag_utama = $(''textarea[id=diagnosa_utama]'').val();
    var diag_sekunder = $(''textarea[id=diagnosa_skunder]'').val();
    var terapi_rawat = $(''textarea[id=terapi_obat_selama_dirawat]'').val();
    var terapi_pulang = $(''textarea[id=terapi_obat_dibawa_pulang]'').val();
    var tindakan_rs = $(''textarea[id=tindakan_selama_di_rs]'').val();
    var lineEnter = '''';


    if (id == 1) // LAB
    {
      if (penun != '''') {
        lineEnter = "\n";
      }


      if (!penun.includes(nama)) {
        $(''textarea[id=pemeriksaan_penunjang]'').val(penun + lineEnter + nama);
      }
      else {

        $.bigBox({
          title: "Pemeriksaan Laboratorium",
          content: "Sudah ada Pemeriksaan Lab yang sama di list",
          color: "#E43C3A",
          icon: "fa fa-warning shake animated"
        });
        return false;
      }
    }
    else if (id == 2) // RAD
    {
      if (penun != '''') {
        lineEnter = "\n";
      }


      if (!penun.includes(nama)) {
        $(''textarea[id=pemeriksaan_penunjang]'').val(penun + lineEnter + nama);
      }
      else {

        $.bigBox({
          title: "Pemeriksaan Radiologi",
          content: "Sudah ada Pemeriksaan Rad yang sama di list",
          color: "#E43C3A",
          icon: "fa fa-warning shake animated"
        });
        return false;
      }
    }
    else if (id == 3) {
      if (is_utama == ''t'') {

        if (diag_utama != '''') {
          lineEnter = "\n";
        }


        if (!diag_utama.includes(nama)) {
          $(''textarea[id=diagnosa_utama]'').val(diag_utama + lineEnter + nama);
        }
        else {
          //alert(''Sudah ada diagnosa utama yang sama di list'');
          $.bigBox({
            title: "Diagnosa Utama",
            content: "Sudah ada diagnosa utama yang sama di list",
            color: "#E43C3A",
            icon: "fa fa-warning shake animated"
          });

          return false;
        }
      }
      else {
        if (diag_sekunder != '''') {
          lineEnter = "\n";
        }


        if (!diag_sekunder.includes(nama)) {
          $(''textarea[id=diagnosa_skunder]'').val(diag_sekunder + lineEnter + nama);
        }
        else {

          $.bigBox({
            title: "Diagnosa Sekunder",
            content: "Sudah ada diagnosa sekunder yang sama di list",
            color: "#E43C3A",
            icon: "fa fa-warning shake animated"
          });
          return false;
        }
      }

    }
    else if (id == 4 || id == 9) {
      if (idx == 1) {
        if (terapi_rawat != '''') {
          lineEnter = "\n";
        }


        if (!terapi_rawat.includes(nama)) {
          $(''textarea[id=terapi_obat_selama_dirawat]'').val(terapi_rawat + lineEnter + nama);
        }
        else {

          $.bigBox({
            title: "Resep Rawat",
            content: "Sudah ada obat yang sama di list",
            color: "#E43C3A",
            icon: "fa fa-warning shake animated"
          });
          return false;
        }
      }
      else {
        if (terapi_pulang != '''') {
          lineEnter = "\n";
        }


        if (!terapi_pulang.includes(nama)) {
          $(''textarea[id=terapi_obat_dibawa_pulang]'').val(terapi_pulang + lineEnter + nama);
        }
        else {

          $.bigBox({
            title: "Resep Pulang",
            content: "Sudah ada obat yang sama di list",
            color: "#E43C3A",
            icon: "fa fa-warning shake animated"
          });
          return false;
        }
      }
    }
    else if (id == 5 || id == 6 || id == 7) {
      if (tindakan_rs != '''') lineEnter = "\n";

      if (!tindakan_rs.includes(nama))
        $(''textarea[id=tindakan_selama_di_rs]'').val(tindakan_rs + lineEnter + nama);
      else {
        $.bigBox({
          title: "Tindakan Selama Di RS",
          content: "Sudah Ada Tindakan Yang Sama Di List",
          color: "#E43C3A",
          icon: "fa fa-warning shake animated"
        });

        return false;
      }
    }
    else if (id == 9) {
      if (tindakan_rs != '''') lineEnter = "\n";

      if (!tindakan_rs.includes(nama))
        $(''textarea[id=tindakan_selama_di_rs]'').val(tindakan_rs + lineEnter + nama);
      else {
        $.bigBox({
          title: "Tindakan Selama Di RS",
          content: "Sudah Ada Tindakan Yang Sama Di List",
          color: "#E43C3A",
          icon: "fa fa-warning shake animated"
        });

        return false;
      }
    }
  }

  $(document).off(''click'', ''#SelectTTV'').on(''click'', ''#SelectTTV'', function () {
    $("#myModal").modal({
      remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=new_dokumen&regpid={REGPID}&is_gabung=t''
    });
  });

  $(document).off(''click'', ''#SelectTTV2'').on(''click'', ''#SelectTTV2'', function () {
    $("#myModal").modal({
      remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=new_dokumen2&regpid={REGPID}&is_gabung=t''
    });
  });

  $(document).off(''click'', ''#SelectOrder'').on(''click'', ''#SelectOrder'', function () {
    var type = $(this).attr(''data-type'');
    var idx = $(this).attr(''data-index'');
    var bypass = type == 9 ? ''t'' : ''f'';
    // alert(idx);
    $("#myModal").modal({
      remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_list_order_form&idx='' + idx + ''&type='' + type + ''&bypass='' + bypass + ''&regpid={REGPID}''
    });
  });

  $(document).off(''click'', ''#inputTtv'').on(''click'', ''#inputTtv'', function () {
    insertToPatientVitalSigns($(''input[id=tekanan_darah]''), true);
  });

  function setTTV(bp, pr, rr, temperature, bmi, weight, height) {
    $(''input[id=tekanan_darah]'').val(bp);
    $(''input[id=nadi]'').val(pr);
    $(''input[id=suhu]'').val(temperature);
    $(''input[id=napas]'').val(rr);
  }

  $(document).off(''click'', ''#SelectDiag'').on(''click'', ''#SelectDiag'', function () {
    $("#myModal").modal({
      remote: _PATH + ''/modules/patient/?cmd=apiGetTpl&filename=patient_icd_form&from=new_dokumen&regpid={REGPID}''
    });
  });

  $(document).off(''click'', ''#inputICD'').on(''click'', ''#inputICD'', function () {
    insertToPatientIcd($(''textarea[id=diagnosa_utama]''), true);
  });

  function setDiag(utama, tambahan) {
    var diagold = $.trim($(''textarea[id=diagnosa_utama]'').val()),
      enterdata = diagold ? ''\n'' : '''';

    txt_utama = diagold + enterdata + utama;
    $(''textarea[id=diagnosa_utama]'').val(txt_utama);

    var diagold = $.trim($(''textarea[id=diagnosa_skunder]'').val()),
      enterdata = diagold ? ''\n'' : '''';

    txt_tambahan = diagold + enterdata + tambahan;
    $(''textarea[id=diagnosa_skunder]'').val(txt_tambahan);
  }

  function ImageToText(img_id, img_val) {
    def = ''paraf'';

    if (typeof img_val === "undefined" || img_val == '''') {
      $(''#def_img_'' + img_id).text(def);
      $(''#def_img_'' + img_id).css({ "display": "", "font-style": "italic", "margin-left": "80px", "width": "100px", "height": "100px" });
      $("#image_paraf_" + img_id).css("display", "none");
    }
    else {
      $(''#def_img_'' + img_id).text('''');
      $(''#def_img_'' + img_id).css(''display'', ''none'');
      $("#image_paraf_" + img_id).attr("src", "" + img_val + "");
      $(''#image_paraf_'' + img_id).css({ "display": "", "margin-left": "50px", "width": "100px", "height": "100px" });
      $("#paraf_" + img_id).val(img_val);
    }
  }

  function ttd_paraf(id) {
    PopupCenter(''index.php?mod=ttd_pentablet_2&cmd=ttd_pentablet_2&jenis='' + id, ''pop'', 800, 400);
  }

  function tampil_ttd_2(x, y) {
    ImageToText(x, y);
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

  function SetTTD() {
    $(''input[data-name="paraf"]'').each(function () {
      var id = $(this).attr(''data-id''),
        ttd = $(this).val();

      ImageToText(id, ttd);
    });
  }

  $(document).off(''change'', ''select[data-var="set_name_sel"]'').on(''change'', ''select[data-var="set_name_sel"]'', function () {
    var name = $(this).attr(''name''),
      name_txt = $(this).find(''option:selected'').text(),
      name_img = $(this).find(''option:selected'').attr(''data-ttd''),
      id = $(this).attr(''data-id'');

    $("#" + name + ''_txt'').val(name_txt);

    ImageToText(id, name_img);
  });

  $(document).off(''click'', ''#CreateTTD'').on(''click'', ''#CreateTTD'', function () {
    var id = $(this).attr(''data-id'');

    ttd_paraf(id);
  });
</script>

<style type="text/css">
  fieldset {
    border-top: none !important;
  }

  table tr td {
    border-top: none !important;
  }

  #content-table td {
    vertical-align: top;
  }

  @media print {
    #content-table td {
      border: 2px solid #ddd !important;
    }
  }
</style>

<div class="row padding-10">

  <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0" data-widget-editbutton="false">
    <div class="widget-body">
      <form class="smart-form" data-ttd="yes">
        <fieldset id="dokumen_page_1">
          <section>

            <table class="table table-hover table-bordered">
              <thead>
                <tr>
                  <th>
                    <h2>
                      RINGKASAN PASIEN PULANG<br>
                      <i>( DICSHARGE SUMMARY )</i>
                    </h2>
                  </th>
                </tr>
                <tr>
                  <th class="text-center">DIISI OLEH DOKTER</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>
                    <div class="row">
                      <div class="col col-4">
                        <label class="input">Tanggal Masuk</label>
                        <label class="input">
                          <i class="icon-append fa fa-calendar no-print"></i>
                          <input name="tanggal_masuk" id="tanggal_masuk" myval="otomatis" myid="check_cara" class="datepicker input-sm" data-dateformat="dd-mm-yy" value="{VTGL_MASUK2}" type="text">
                        </label>
                      </div>

                      <div class="col col-4">
                        <label class="input">Tanggal Pulang</label>
                        <label class="input">
                          <i class="icon-append fa fa-calendar no-print"></i>
                          <input name="tanggal_pulang" id="tanggal_pulang" myval="otomatis" myid="check_cara" class="datepicker input-sm" data-dateformat="dd-mm-yy" type="text" value="{VTGL_PULANG2}">
                        </label>
                      </div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </section>

          <table id="content-table" class="table">
            <tbody>
              <tr>
                <td width="50%">
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">KELUHAN UTAMA MASUK RS</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="indikasi_pasien_dirawat" id="indikasi_pasien_dirawat" rows="3" class="custom-scroll">-</textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
                <td width="50%">
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">PEMERIKSAAN PENUNJANG ( LAB, RONTGEN, DLL )
                          <a id="SelectOrder" class="btn btn-default btn-sm no-print" data-type="6">
                            <i class="fa fa-edit"></i>
                            Pilih Order
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="pemeriksaan_penunjang" id="pemeriksaan_penunjang" rows="3" class="custom-scroll">Terlampir</textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center" colspan="3">
                          PEMERIKSAAN FISIK

                          <a id="SelectTTV" class="btn btn-default btn-sm no-print">
                            <i class="fa fa-edit"></i>
                            Pilih TTV
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td colspan="3">
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="peemriksaan_fisik" id="peemriksaan_fisik" rows="10" class="custom-scroll">{VPEMFISIK}</textarea>
                          </label>
                        </td>
                      </tr>
                      <tr>
                        <td width="45%">Tekanan Darah</td>
                        <td width="30%">
                          <label class="input">
                            <input name="tekanan_darah" id="tekanan_darah" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td width="25%">mmHg</td>
                      </tr>
                      <tr>
                        <td>Nadi</td>
                        <td>
                          <label class="input">
                            <input name="nadi" id="nadi" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>X / menit</td>
                      </tr>
                      <tr>
                        <td>Suhu</td>
                        <td>
                          <label class="input">
                            <input name="suhu" id="suhu" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>°C</td>
                      </tr>
                      <tr>
                        <td>Frekuensi Nafas</td>
                        <td>
                          <label class="input">
                            <input name="napas" id="napas" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>X / menit</td>
                      </tr>
                    </tbody>
                  </table>
                </td>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center" colspan="3">
                          KONDISI SAAT PULANG

                          <a id="SelectTTV2" class="btn btn-default btn-sm no-print">
                            <i class="fa fa-edit"></i>
                            Pilih TTV
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td colspan="3">
                          <div class="row">
                            <div class="col col-3">
                              Keadaan Umum
                            </div>

                            <div class="col col-9">
                              <label class="input">
                                <input name="keadaan_umum" id="keadaan_umum" myid="check_cara" type="text">
                              </label>
                            </div>
                          </div>
                        </td>
                      </tr>
                      <tr>
                        <td colspan="3">
                          <div class="row">
                            <div class="col col-3">
                              Kesadaran
                            </div>

                            <div class="col col-9">
                              <label class="input">
                                <input name="kesadaran" id="kesadaran" myid="check_cara" type="text">
                              </label>
                            </div>
                          </div>
                        </td>
                      </tr>
                      <tr>
                        <td width="45%">Tekanan Darah</td>
                        <td width="30%">
                          <label class="input">
                            <input name="tekanan_darah2" id="tekanan_darah2" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td width="25%">mmHg</td>
                      </tr>
                      <tr>
                        <td>Nadi</td>
                        <td>
                          <label class="input">
                            <input name="nadi2" id="nadi2" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>X / menit</td>
                      </tr>
                      <tr>
                        <td>Suhu</td>
                        <td>
                          <label class="input">
                            <input name="suhu2" id="suhu2" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>°C</td>
                      </tr>
                      <tr>
                        <td>Frekuensi Nafas</td>
                        <td>
                          <label class="input">
                            <input name="napas2" id="napas2" myid="check_cara" type="text">
                          </label>
                        </td>
                        <td>X / menit</td>
                      </tr>
                      <tr>
                        <td colspan="3">
                          <label class="input">Catatan Penting ( Kondisi Saat Ini )</label>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="catata_penting" id="catata_penting" rows="3" class="custom-scroll"></textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">DIAGNOSA MASUK</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="diagnosa_masuk" id="diagnosa_masuk" rows="12" class="custom-scroll">{VDIAG_AWAL}</textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">
                          DIAGNOSA KELUAR

                          <!--<a id="SelectDiag" class="btn btn-default btn-sm">
                                                  <i class="fa fa-edit"></i>
                                                  Pilih Diagnosa
                                              </a>-->
                          <a id="SelectOrder" class="btn btn-default btn-sm no-print" data-type="3">
                            <i class="fa fa-edit"></i>
                            Pilih Order
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="input">Diagnosa Utama</label>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="diagnosa_utama" id="diagnosa_utama" rows="3" class="custom-scroll">{VDIAG_U}</textarea>
                          </label>
                        </td>
                      </tr>
                      <tr>
                        <td>
                          <label class="input">Diagnosa Skunder</label>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="diagnosa_skunder" id="diagnosa_skunder" rows="3" class="custom-scroll">{VDIAG_T}</textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">TINDAKAN SELAMA DI RUMAH SAKIT
                          <a id="SelectOrder" class="btn btn-default btn-sm no-print" data-type="5" data-index="1">
                            <i class="fa fa-edit"></i>
                            Pilih Tindakan
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="tindakan_selama_di_rs" id="tindakan_selama_di_rs" rows="3" class="custom-scroll"></textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">TERAPI / OBAT YANG DIBERIKAN SELAMA DIRAWAT

                          <a id="SelectOrder" class="btn btn-default btn-sm no-print" data-type="9" data-index="1">
                            <i class="fa fa-edit"></i>
                            Pilih Order
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="terapi_obat_selama_dirawat" id="terapi_obat_selama_dirawat" rows="3" class="custom-scroll"></textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td colspan="2">
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">ALASAN PULANG</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <div class="row">
                            <div class="col col-6">
                              <label class="radio">
                                <input myid="check_cara" name="alasan_pulang" value="sembuh" onchange="showText(1, this);" type="radio">
                                <i></i>Sembuh/Membaik
                              </label>

                              <label class="radio">
                                <input myid="check_cara" name="alasan_pulang" value="berobat_jalan" onchange="showText(1, this);" type="radio">
                                <i></i>Dapat Berobat Jalan
                              </label>

                              <label class="radio">
                                <input myid="check_cara" name="alasan_pulang" value="dead" onchange="showText(1, this);" type="radio">
                                <i></i>Meninggal
                              </label>

                              <label class="radio">
                                  <input myid="check_cara" name="alasan_pulang" value="diet_kontrol" onchange="showText(1, this);" type="radio">
                                  <i></i>Pulang dgn rekomendasi Diet/Kontrol
                              </label>
                            </div>

                            <div class="col col-6">
                              <div>
                                <label class="radio">
                                  <input myid="check_cara" name="alasan_pulang" value="pindah_rs" onchange="showText(1, this);" type="radio">
                                  <i></i>Pindah Rumah Sakit Lain
                                </label>
                              </div>

                              <label class="radio">
                                <input myid="check_cara" name="alasan_pulang" value="aps" onchange="showText(1, this);" type="radio">
                                <i></i>Atas Permintaan Sendiri
                              </label>

                              <div class="row">
                                <div class="col col-4">
                                  <label class="radio">
                                    <input myid="check_cara" name="alasan_pulang" value="lain" onchange="showText(1, this);" type="radio">
                                    <i></i>Lain-Lain
                                  </label>
                                </div>

                                <div class="col col-8">
                                  <label class="input">
                                    <input style="display: none;" name="alasan_pulang_lain_txt" id="alasan_pulang_lain_txt" myid="check_cara" type="text">
                                  </label>
                                </div>
                              </div>
                            </div>
                          </div>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
              <tr>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">
                          INSTRUKSI TINDAK LANJUT
                          <a id="BuatPerjanjian" class="btn btn-default btn-sm no-print">
                            <i class="fa fa-edit"></i>
                            Perjanjian
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="intruksi_tindak_lanjut" id="intruksi_tindak_lanjut" rows="3" class="custom-scroll"></textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
                <td>
                  <table class="table table-hover">
                    <thead>
                      <tr>
                        <th class="text-center">TERAPI / OBAT YANG DIBAWA PULANG

                          <a id="SelectOrder" class="btn btn-default btn-sm no-print" data-type="9" data-index="2">
                            <i class="fa fa-edit"></i>
                            Pilih Order
                          </a>
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>
                          <label class="textarea">
                            <textarea type="textarea" myid="check_cara" name="terapi_obat_dibawa_pulang" id="terapi_obat_dibawa_pulang" rows="3" class="custom-scroll"></textarea>
                          </label>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </td>
              </tr>
            </tbody>
          </table>

          <div class="row">
            <section class="col col-6">
              <div class="row">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <label class="input">
                    <i class="icon-append fa fa-calendar no-print"></i>
                    <input myid="check_cara" type="text" style="text-align: center;" name="skm_date" id="skm_date" class="datepicker input-sm" data-dateformat="dd-mm-yy">
                  </label>
                </div>
              </div>

              <div class="row mt-5">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <center>Dokter<br></center>
                  <label class="label" id="def_img_doctor" style="height: 100px;"></label>
                  <img id="image_paraf_doctor" src="">
                  <input myid="check_cara" type="hidden" name="paraf_doctor" id="paraf_doctor" data-name="paraf" data-id="doctor">
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>

              <div class="row mt-5">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <label class="select">
                    <select myid="check_cara" type="select" name="doctor_ttd" id="doctor_ttd" data-var="set_name_sel" data-img="ttd" data-id="doctor">
                      <option></option>
                      {opt_doctor}
                    </select>

                    <i></i>

                    <input myid="check_cara" type="hidden" name="doctor_ttd_txt" id="doctor_ttd_txt">
                  </label>
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>

              <div class="row mt-5 text-center">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8 no-print">
                  <a id="CreateTTD" class="btn btn-default btn-sm ml-40" data-id="doctor">
                    <i class="fa fa-edit"></i>
                    TTD PENTABLET
                  </a>
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>
            </section>

            <section class="col col-6">

              <div class="row">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <label class="input">
                  </label>
                </div>
              </div>

              <div class="row mt-5">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <center>Pasien<br></center>
                  <label class="label" id="def_img_pasien" style="height: 100px;"></label>
                  <img id="image_paraf_pasien" src="">
                  <input myid="check_cara" type="hidden" name="paraf_pasien" id="paraf_pasien" data-name="paraf" data-id="pasien">
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>

              <div class="row mt-5">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8">
                  <label class="input">
                    <input myid="check_cara" type="text" name="pasien_ttd_txt" id="pasien_ttd_txt">
                  </label>
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>

              <div class="row mt-5 text-center">
                <div class="col col-1">&nbsp;</div>

                <div class="col col-8 no-print">
                  <a id="CreateTTD" class="btn btn-default btn-sm ml-40" data-id="pasien">
                    <i class="fa fa-edit"></i>
                    TTD PENTABLET
                  </a>
                </div>

                <div class="col col-1">&nbsp;</div>
              </div>
            </section>
          </div>
        </fieldset>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModal" aria-hidden="true">
  <div class="modal-dialog modal-xl">
    <div class="modal-content padding-15">
      <div class="modal-body"></div>
    </div>
  </div>
</div>

<script>
  $(document).ready(function () {
    const mydata = JSON.parse(myjson) || null;

    $(''#BuatPerjanjian'').off(''click'').on(''click'', function () {
      $("#myModal").modal({
        remote: _PATH + ''/modules/patient/patient_notes/?cmd=patientCreateAppointment&regpid={REGPID}&pid={PID}''
      });
    });

    // GET data Obat
    console.log(mydata);
    // if (!mydata) setupMedication();
  });

  async function setupMedication() {
    let meds = await getMedication();
    // console.log(''meds'');
    // console.log(meds);
    meds_udd = [];
    meds_non_udd = [];
    meds.forEach(function (med) {
      if (med.utama == ''t'') meds_udd.push(med.nama);
      else meds_non_udd.push(med.nama);
    });

    $(''#terapi_obat_selama_dirawat'').val(meds_udd.join("\n"));
    $(''#terapi_obat_dibawa_pulang'').val(meds_non_udd.join("\n"))
  }

  async function getMedication() {
    let result = {};
    await $.ajax({
      type: ''get'',
      url: _PATH + ''/modules/patient/?cmd=apiGetListOrder&type=9&bypass_default=t&regpid={REGPID}'',
      dataType: ''json'',
      success: function (res) {
        console.log(''success'');
        result = res;
      },
      error: function (response) {
        console.log(''error'');
      },
    });

    return result;
  }

  async function getMedicationPulang() {
    let result = {};
    await $.ajax({
      type: ''get'',
      url: _PATH + ''/modules/patient/?cmd=apiGetListOrder&type=8&bypass_default=t&regpid={REGPID}'',
      dataType: ''json'',
      success: function (res) {
        console.log(''success'');
        result = res;
      },
      error: function (response) {
        console.log(''error'');
      },
    });

    return result;
  }
</script>', print_data='<style type="text/css">
    table { border: 1px solid !important; }
    table tr th { vertical-align: middle; text-transform: uppercase; border: 1px solid !important; }
    table tr td { line-height: .8em !important; }
    .lh-2em { line-height: 1.3em; }
    #hhr ul li span { width: 100px !important; }
</style>

<style media="print">
    @page {
        margin-top: 1cm;
        padding: 0;
    }

    body {
        margin: 0;
        margin-top: -2cm;
        margin-left: -.2cm;
        margin-right: -.2cm;
    }
</style>

<script type="text/javascript">
    $( document ).ready(function ()
    {
        SetAlasanPulang();
    });

    function SetAlasanPulang ()
    {
        var alasan_pulang = ''{alasan_pulang}'';
        var alasan_pulang_lain_txt = ''{alasan_pulang_lain_txt}'';
        var html_value_img = ''( <img src="{PATH_ASSETS}images/ceklist.gif" /> )'';
        var html_value_empty = ''(       )'';
        var alasan_pulang_arr = [
            {
                td_id: "td_sembuh",
                td_html: "Sembuh",
                td_value: "sembuh"
            },

            {
                td_id: "td_pindah_rs",
                td_html: "Pindah Rumah Sakit Lain",
                td_value: "pindah_rs"
            },

            {
                td_id: "td_rajal",
                td_html: "Dapat Berobat Jalan",
                td_value: "berobat_jalan"
            },

            {
                td_id: "td_aps",
                td_html: "Atas Permintaan Sendiri",
                td_value: "aps"
            },

            {
                td_id: "td_dead",
                td_html: "Meninggal",
                td_value: "dead"
            },

            {
                td_id: "td_lain",
                td_html: "Lainnya",
                td_value: "lain"
            },
        ];

        $.each(alasan_pulang_arr, function ()
        {
            var html_value;

            if (alasan_pulang == this.td_value)
            {
                html_value = html_value_img + '' '' + this.td_html;

                if (alasan_pulang == ''lain'')
                    html_value += '' '' + ''<label style="margin-left: 5px;">: '' + alasan_pulang_lain_txt + ''</label>'';
            }
            else
                html_value = html_value_empty + ''   '' + this.td_html;

            $("#" + this.td_id).html(html_value);
        });
    }
</script>

<div id="lhd" class="noborder">
    <div id="ftr" class="tp3">
        <div class="wpr">
            <div class="lgo">
                <img src="{PATH_ASSETS}{RSLOGO}">
            </div>
        </div>

        <div class="wpr">
            &nbsp;
        </div>

        <div class="wpr">
            <h3 class="rgt">
                RINGKASAN PASIEN PULANG
                <span>(DISCHARGE SUMMARY)</span>
            </h3>
        </div>
    </div>
</div>

<div style="font-size: .9em !important; margin-top: -20px !important">
    <div style="margin-left: 10px; font-size: 1.2em !important;">
        <div id="hhr" class="hlf">
            <ul>
                <li><span>No. RM</span>: {NO_RM}</li>
                <li><span>Nama Pasien</span>: {NAMA_PASIEN}</li>
            </ul>
        </div>
            
        <div id="hhr" class="hrt">
            <ul>
                <li><span>Jenis Kelamin</span>: {SEX}</li>
                <li><span>TTL &amp; Umur</span>: {PLACE_LAHIR}, {TGL_LAHIR} &amp; {UMUR}</li>
            </ul>
        </div>
    </div>

    <table class="pad" style="border: none !important; margin-top: -10px !important;" width="100%">
        <tbody>
            <tr>
                <td colspan="2">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th colspan="2">Diisi Oleh Dokter</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td width="20%">Tanggal Masuk <label style="margin-left: 20px;">: {tanggal_masuk}</label></td>
                                <td width="20%">Tanggal Pulang <label style="margin-left: 20px;">: {tanggal_pulang}</label></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Indikasi Pasien Dirawat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {indikasi_pasien_dirawat}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Pemeriksaan Penunjang (LAB, RONTGEN, DLL)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {pemeriksaan_penunjang}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th colspan="4">Pemeriksaan Fisik</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4">
                                    <div class="lh-2em" style="min-height: 80px;">
                                        {peemriksaan_fisik}
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td width="25%"><p class="lh-2em">TEKANAN DARAH : </p></td>
                                <td width="25%"><p class="lh-2em">{tekanan_darah}&nbsp;&nbsp;&nbsp;mmHg</p></td>
                                <td width="25%"><p class="lh-2em">NADI : </p></td>
                                <td width="25%"><p class="lh-2em">{nadi}&nbsp;&nbsp;&nbsp;x/menit</p></td>
                            </tr>
                            <tr>
                                <td><p class="lh-2em">SUHU : </p></td>
                                <td><p class="lh-2em">{suhu}&nbsp;&nbsp;&nbsp;°C</p></td>
                                <td><p class="lh-2em">FREKUENSI NAFAS : </p></td>
                                <td><p class="lh-2em">{napas}&nbsp;&nbsp;&nbsp;x/menit</p></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th colspan="5">Kondisi Saat Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><p class="lh-2em">KEADAAN UMUM</p></td>
                                <td colspan="4"><p class="lh-2em">: {keadaan_umum}</p></td>
                            </tr>
                            <tr>
                                <td><p class="lh-2em">KESADARAN</p></td>
                                <td colspan="4"><p class="lh-2em">: {kesadaran}</p></td>
                            </tr>
                            <tr>
                                <td width="15%"><p class="lh-2em">TANDA VITAL</p></td>
                                <td width="15%"><p class="lh-2em">: TEKANAN DARAH</p></td>
                                <td width="20%"><p class="lh-2em">: {tekanan_darah2}&nbsp;&nbsp;&nbsp;mmHg</p></td>
                                <td width="15%"><p class="lh-2em">SUHU</p></td>
                                <td width="20%"><p class="lh-2em">: {suhu2}&nbsp;&nbsp;&nbsp;°C</p></td>
                            </tr>
                            <tr>
                                <td><p class="lh-2em"></p></td>
                                <td><p class="lh-2em">: FREKUENSI NAFAS</p></td>
                                <td><p class="lh-2em">: {napas2}&nbsp;&nbsp;&nbsp;x/menit</p></td>
                                <td><p class="lh-2em">NADI</p></td>
                                <td><p class="lh-2em">: {nadi2}&nbsp;&nbsp;&nbsp;x/menit</p></td>
                            </tr>
                            <tr>
                                <td colspan="2"><p class="lh-2em">CATATAN PENTING (KONDISI SAAT INI)</p></td>
                                <td colspan="3">
                                    <div class="lh-2em" style="min-height: 25px;">
                                        : {catata_penting}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Diagnosa Masuk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 80px;">
                                        {diagnosa_masuk}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th colspan="2">Diagnosa Keluar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td width="20%"><p class="lh-2em">DIAGNOSA UTAMA :</p></td>
                                <td>
                                    <div class="lh-2em" style="min-height: 25px;">
                                        {diagnosa_utama}    
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td><p class="lh-2em">DIAGNOSA SEKUNDER :</p></td>
                                <td>
                                    <div class="lh-2em" style="min-height: 25px;">
                                        {diagnosa_skunder}    
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Tindakan Selama Di Rumah Sakit</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {tindakan_selama_di_rs}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Terapi / Obat Yang Diberikan Selama Dirawat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {terapi_obat_selama_dirawat}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th colspan="2">Alasan Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td id="td_sembuh" width="50%">(       )   Sembuh</td>
                                <td id="td_pindah_rs" width="50%">(       )   Pindah Rumah Sakit Lain</td>
                            </tr>
                            <tr>
                                <td id="td_rajal">(       )   Dapat Berobat Jalan</td>
                                <td id="td_aps">(       )   Atas Permintaan Sendiri</td>
                            </tr>
                            <tr>
                                <td id="td_dead">(       )   Meninggal</td>
                                <td id="td_lain">(       )   Lainnya</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Intruksi Tindakan Lanjut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {intruksi_tindak_lanjut}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="pad" width="100%">
                        <thead>
                            <tr>
                                <th>Terapi / Obat Yang Dibawa Pulang</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="lh-2em" style="min-height: 40px;">
                                        {terapi_obat_dibawa_pulang}
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%"></td>
                <td align="right"><b>{RSCITY}, {VNOW}</b></td>
            </tr>
            <tr>
                <td width="50%">
                    <table class="bdr5 pad" style="border: 1px solid !important;" width="30%">
                        <thead>
                            <tr>
                                <th><p class="lh-2em">Pasien / Keluarga</p></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="height: 40px;">
                                <td align="center">
                                    <img src="{paraf_pasien}" style="width: 1.5cm;height: 1.5cm">
                                    <br><br>
                                    ({pasien_ttd_txt})
                                </td>
                        </tr></tbody>
                    </table>
                </td>
                <td align="right">
                    <table class="bdr5 pad" style="border: 1px solid !important;" width="30%">
                        <thead>
                            <tr>
                                <th><p class="lh-2em">Dokter Yang Merawat</p></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="height: 40px;">
                                <td align="center">
                                    <img src="{paraf_doctor}" style="width: 1.5cm;height: 1.5cm">
                                    <br><br>
                                    ({doctor_ttd_txt})
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td colspan="2" width="50%">
                    <div id="hhr" class="hlf">
                        <ul style="font-style: italic;">
                            <li><span>Putih</span>: Rekam Medis</li>
                            <li><span>Merah</span>: Billing</li>
                            <li><span>Kuning</span>: Pasien / Dokter Keluarga</li>
                        </ul>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>', iform=NULL, link_upload=NULL, is_upload=NULL, file_template=NULL
WHERE alid=5;
