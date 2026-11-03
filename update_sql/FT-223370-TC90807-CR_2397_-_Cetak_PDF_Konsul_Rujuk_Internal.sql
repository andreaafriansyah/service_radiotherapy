INSERT INTO askep_list (akid,apid,listcode,listname,is_scan,link_askep,link_askep_new,link_scan,link_print,is_inpatient,is_old_templates,tblname,urutan,is_active,create_id,create_time,modify_id,modify_time,is_form_builder,form_data,print_data,iform,link_upload,is_upload,file_template,bahasa,kode_askep_satusehat,is_satusehat,is_tte) VALUES
	 (1,0,'RUJUKAN_INTERNAL_RAJAL','Formulir Rujukan Eksternal Rawat Jalan SMHG',false,'#m/patient/patient_medical_document/?cmd=askep_form',NULL,'',NULL,NULL,false,NULL,NULL,true,1,'2026-06-12 14:36:31.573839',1,'2026-06-12 14:36:31.573839',true,'<style type="text/css">
  #frm_rujukan_internal { font-family: "Open Sans", Arial, sans-serif; color: #2b2b2b; font-size: 13px; }
  /* Ubah max-width menjadi width 100% agar tampil full */
  #frm_rujukan_internal .ri-card { width: 100%; margin: 0 auto; background: #fff; border: 1px solid #e3e8ee; border-radius: 8px; overflow: hidden; }
  #frm_rujukan_internal .ri-head { padding: 18px 24px; border-bottom: 3px solid #2f7bd6; display: flex; align-items: center; justify-content: space-between; }
  #frm_rujukan_internal .ri-head .ri-rs { font-size: 18px; font-weight: 700; color: #1c4e8a; letter-spacing: .5px; }
  #frm_rujukan_internal .ri-head .ri-sub { font-size: 11px; color: #7b8794; text-transform: uppercase; letter-spacing: 1px; }
  #frm_rujukan_internal .ri-head .ri-logo { width: 56px; height: 56px; border-radius: 50%; background: #eaf2fb; color: #2f7bd6; display: flex; align-items: center; justify-content: center; font-size: 22px; }
  #frm_rujukan_internal .ri-title { text-align: center; padding: 16px 24px 4px; }
  #frm_rujukan_internal .ri-title h3 { margin: 0; font-size: 16px; font-weight: 700; color: #1c4e8a; text-transform: uppercase; }
  #frm_rujukan_internal .ri-title .ri-cert { font-size: 11px; color: #7b8794; font-style: italic; letter-spacing: 1px; }
  #frm_rujukan_internal .ri-jenis-line { text-align: center; padding: 6px 24px 0; }
  #frm_rujukan_internal .ri-badge { display: inline-block; padding: 4px 14px; border-radius: 20px; background: #eaf2fb; color: #1c4e8a; font-weight: 600; font-size: 12px; }
  #frm_rujukan_internal .ri-body { padding: 8px 28px 20px; }
  #frm_rujukan_internal .ri-greeting { margin: 14px 0 6px; line-height: 1.6; }
  #frm_rujukan_internal table.ri-tbl { width: 100%; border-collapse: collapse; margin: 6px 0 4px; }
  #frm_rujukan_internal table.ri-tbl td { padding: 4px 6px; vertical-align: top; }
  #frm_rujukan_internal table.ri-tbl td.lbl { width: 32%; color: #51616b; }
  #frm_rujukan_internal table.ri-tbl td.sep { width: 12px; text-align: center; }
  #frm_rujukan_internal .ri-sectit { margin: 16px 0 4px; font-weight: 700; color: #1c4e8a; font-size: 12px; text-transform: uppercase; border-bottom: 1px dashed #cfd9e3; padding-bottom: 3px; }
  /* Ubah width input menjadi 100% agar rapi di mode full */
  #frm_rujukan_internal .ri-inp { border: 0; border-bottom: 1px dotted #9aa7b2; width: 100%; background: transparent; padding: 2px 2px; font-size: 13px; color: #2b2b2b; }
  #frm_rujukan_internal .ri-inp[readonly] { background: #f7f9fc; }
  #frm_rujukan_internal textarea.ri-area { width: 100%; min-height: 56px; border: 1px solid #dbe2ea; border-radius: 5px; padding: 6px 8px; font-size: 13px; resize: vertical; }
  #frm_rujukan_internal select.ri-sel { padding: 3px 6px; border: 1px solid #c7d2dd; border-radius: 5px; font-size: 12px; }
  
  /* Flexbox untuk lokasi dan tanggal di atas TTD */
  #frm_rujukan_internal .ri-locdate { display: flex; align-items: baseline; justify-content: center; margin-bottom: 10px; }
  #frm_rujukan_internal .ri-locdate .ri-inp { width: 45%; }
  
  #frm_rujukan_internal .ri-sign { margin-top: 22px; display: flex; justify-content: flex-end; }
  #frm_rujukan_internal .ri-sign .box { width: 280px; text-align: center; }
  #frm_rujukan_internal .ri-sign .box .ttd-img { width: 150px; height: 110px; }
  #frm_rujukan_internal .ri-sign .box .nm { border-top: 1px solid #2b2b2b; margin-top: 4px; padding-top: 4px; font-weight: 600; }
  #frm_rujukan_internal .ri-onlyedit { /* tampil di layar, disembunyikan saat cetak */ }
  @media print { #frm_rujukan_internal .ri-onlyedit { display: none !important; } }
</style>

<div class="row padding-10">
  <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0" data-widget-editbutton="false">
    <div class="widget-body">
      <form class="smart-form" data-ttd="yes">
        <fieldset>
          <div class="row">
            <section id="dokumen_page_1">

              <div id="frm_rujukan_internal">
                <div class="ri-card">

                  <div class="ri-title">
                    <h3>Formulir Rujukan Eksternal Rawat Jalan</h3>
                    <div class="ri-cert">Medical Certificate</div>
                  </div>

                  <div class="ri-jenis-line">
                    <span class="ri-badge" id="ri_jenis_badge">-</span>
                    <div class="ri-onlyedit" style="margin-top:6px;">
                      <label class="select" style="display:inline-block; min-width:230px;">
                        <select myid="check_cara" type="select" name="jenis_lembar" id="jenis_lembar" class="ri-sel">
                          <option value="">-- Pilih Jenis Lembar --</option>
                          <option value="Lembar Konsultasi">Lembar Konsultasi</option>
                          <option value="Lembar Rujukan Internal">Lembar Rujukan Internal</option>
                        </select><i></i>
                      </label>
                    </div>
                  </div>

                  <div class="ri-body">

                    <p class="ri-greeting">
                      Dengan Hormat,<br>
                      Mohon kiranya Rekan Sejawat memeriksa / mengobati / merawat pasien:
                    </p>

                    <div class="ri-sectit">Data Pasien</div>
                    <table class="ri-tbl">
                      <tbody><tr>
                        <td class="lbl">Nama Pasien</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="nama_pasien" value="{nama_pasien}" readonly=""></td>
                      </tr>
                      <tr>
                        <td class="lbl">MRN</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="no_rm" value="{no_rm}" readonly=""></td>
                      </tr>
                      <tr>
                        <td class="lbl">Tanggal Lahir (DoB)</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="tgl_lahir" value="{tgl_lahir}" readonly=""></td>
                      </tr>
                    </tbody></table>

                    <div class="ri-sectit">Dokter Perujuk</div>
                    <table class="ri-tbl">
                      <tbody><tr>
                        <td class="lbl">Nama Dokter Perujuk</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="dokter_perujuk" value="{dokter_perujuk}"></td>
                      </tr>
                      <tr>
                        <td class="lbl">Departemen</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="dept_perujuk" value="{dept_perujuk}"></td>
                      </tr>
                      <tr>
                        <td class="lbl">No. Registrasi</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="no_reg" value="{no_reg}" readonly=""></td>
                      </tr>
                    </tbody></table>

                    <div class="ri-sectit">Dokter Tujuan</div>
                    <table class="ri-tbl">
                      <tbody><tr>
                        <td class="lbl">Dokter Tujuan</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="dokter_tujuan" value="{dokter_tujuan}"></td>
                      </tr>
                      <tr>
                        <td class="lbl">Departemen</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp" myid="check_cara" name="dept_tujuan" value="{dept_tujuan}"></td>
                      </tr>
                      <tr>
                        <td class="lbl">Tanggal Kunjungan</td><td class="sep">:</td>
                        <td><input type="text" class="ri-inp datepicker hasDatepicker" data-dateformat="dd-mm-yy" myid="check_cara" name="tgl_kunjungan" value="{tgl_kunjungan}" id="dp1781254892909"></td>
                      </tr>
                    </tbody></table>

                    <div class="ri-sectit">Diagnosis</div>
                    <textarea class="ri-area" myid="check_cara" name="diagnosis">{diagnosis}</textarea>

                    <div class="ri-sectit">Diagnosis Freetext</div>
                    <textarea class="ri-area" myid="check_cara" name="diagnosis_freetext">{diagnosis_freetext}</textarea>

                    <div class="ri-sectit">Kondisi Klinis Saat Ini</div>
                    <textarea class="ri-area" myid="check_cara" name="kondisi_klinis">{kondisi_klinis}</textarea>

                    <div class="ri-sectit">Alasan Konsultasi / Rujukan</div>
                    <textarea class="ri-area" myid="check_cara" name="alasan_konsultasi">{alasan_konsultasi}</textarea>

                    <div class="ri-sign">
                      <div class="box">
                        
                        <div class="ri-locdate">
                          <input type="text" class="ri-inp" style="text-align: right;" myid="check_cara" name="lokasi_rujuk" value="{lokasi_rujuk}" placeholder="Lokasi">
                          <span style="margin: 0 6px;">,</span>
                          <input type="text" class="ri-inp datepicker hasDatepicker" style="text-align: left;" data-dateformat="dd-mm-yy" myid="check_cara" name="tgl_rujuk" value="{tgl_rujuk}" placeholder="DD-MM-YYYY" id="dp1781488131773">
                        </div>
                        
                        Dokter Pembuat SOAP
                        <center>
                          <input myid="check_cara" type="hidden" name="paraf_1" id="paraf_1" data-name="paraf" data-id="1">
                          <input myid="check_cara" type="hidden" name="paraf_txt_1" id="paraf_txt_1">
                          <input myid="check_cara" type="hidden" name="data_id[]" value="1">
                          <span id="def_img_1" style="display:none;"></span>
                          <img id="image_paraf_1" class="ttd-img" src="" style="display:none;">
                        </center>
                        <input type="text" class="ri-inp" style="text-align:center;" myid="check_cara" name="nama_dokter_soap" id="nama_dokter_soap" value="{nama_dokter_soap}" placeholder="Nama Terang">
                        <div class="nm" style="border-top:0;">
                          <a id="CreateTTD" class="btn btn-default btn-sm ri-onlyedit" data-id="1">
                            <i class="fa fa-edit"></i> TTD PENTABLET
                          </a>
                        </div>
                      </div>
                    </div>

                  </div></div></div></section>
          </div>
        </fieldset>
      </form>
    </div>
  </div>
</div>

<script type="text/javascript">
  $(document).ready(function () {
    // datepicker
    if ($.fn.datepicker) {
      $(''#frm_rujukan_internal .datepicker'').each(function () {
        var $this = $(this), fmt = $this.attr(''data-dateformat'') || ''dd-mm-yy'';
        $this.datepicker({ dateFormat: fmt, changeMonth: true, changeYear: true });
      });
    }

    // sinkronkan badge jenis lembar dengan pilihan dropdown
    function syncJenisBadge() {
      var v = $(''#jenis_lembar'').val();
      $(''#ri_jenis_badge'').text(v ? v : ''-'');
    }
    $(document).off(''change'', ''#jenis_lembar'').on(''change'', ''#jenis_lembar'', syncJenisBadge);
    setTimeout(syncJenisBadge, 150); // setelah myaskep_form.js me-restore nilai
  });

  /* ===== Tanda Tangan Pentablet ===== */
  function ImageToText(img_id, img_val) {
    if (typeof img_val === "undefined" || img_val == '''') {
      $("#image_paraf_" + img_id).css("display", "none");
    } else {
      $("#image_paraf_" + img_id).attr("src", img_val).css("display", "");
      $("#paraf_" + img_id).val(img_val);
    }
  }
  function ttd_paraf(id) {
    PopupCenter(''index.php?mod=ttd_pentablet_2&cmd=ttd_pentablet_2&jenis='' + id, ''pop'', 800, 400);
  }
  function tampil_ttd_2(x, y) { ImageToText(x, y); }
  function PopupCenter(url, title, w, h) {
    var dualScreenLeft = window.screenLeft != undefined ? window.screenLeft : screen.left;
    var dualScreenTop  = window.screenTop  != undefined ? window.screenTop  : screen.top;
    var width  = window.innerWidth  || document.documentElement.clientWidth  || screen.width;
    var height = window.innerHeight || document.documentElement.clientHeight || screen.height;
    var left = ((width  / 2) - (w / 2)) + dualScreenLeft + 100;
    var top  = ((height / 2) - (h / 2)) + dualScreenTop  + 100;
    var newWindow = window.open(url, title, ''scrollbars=yes, width='' + w + '', height='' + h + '', top='' + top + '', left='' + left);
    if (window.focus) newWindow.focus();
  }
  function SetTTD() {
    $(''input[data-name="paraf"]'').each(function () {
      ImageToText($(this).attr(''data-id''), $(this).val());
    });
  }
  $(document).off(''click'', ''#CreateTTD'').on(''click'', ''#CreateTTD'', function () {
    ttd_paraf($(this).attr(''data-id''));
  });
</script>',NULL,'RUJUKAN_INTERNAL_RAJAL',NULL,NULL,NULL,NULL,NULL,false,false);
