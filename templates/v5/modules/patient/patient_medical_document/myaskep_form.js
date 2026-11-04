"use strict";

var AskepForm =
{

  images: {},

  init: function ()
  {

    this.initTemplates();
    this.detectFunction();

    if (typeof is_read_only !== 'undefined')
    {
      if (is_read_only == 't')
      {
        $('#save_final').attr('style', 'display: none;');
        $('#save_draft').attr('style', 'display: none;');

        $("[myid='check_cara']").attr('disabled', true);
        $('.btn-default').addClass('disabled');
      }
    }

    // check type image editor
    var img = $('[myimage="yes"]');

    if (typeof img !== 'undefined')
    {
      // load dulu script dan eksekusi
      $(img).append('<link href="./assets/literallycanvas-0.4.11/css/literallycanvas.css" rel="stylesheet">');

      $.getScript('./assets/literallycanvas-0.4.11/js/react-with-addons.js', function ()
      {
        $.getScript('./assets/literallycanvas-0.4.11/js/literallycanvas.js', function ()
        {
          $.each(img, function (idx, val)
          {
            var myshape;

            // kalau edit, gunakan nilai dr db
            if (typeof myjson !== 'undefined' && myjson != null)
            {
              var mydata1 = JSON.parse(myjson);
              var mydat = mydata1['data_'+$(val).attr('name')];
              var myimage = $(val)[0];
							console.log(mydat);
              // console.log('data:'+mydata1['data_'+$(val).attr('name')]);

              if (mydat?.length > 0)
              {
                $(val).attr('src', mydat);
                var myimg = $(val).attr('src');

                myimage = new Image();
                myimage.src = myimg;
              }

              myshape = LC.createShape('Image', { x: 1, y: 1, image: myimage, scale: 1, });
            }
            else
              myshape = LC.createShape('Image', { x: 1, y: 1, image: $(val)[0], scale: 1, });


            var lc = LC.init(document.getElementById('div_'+$(val).attr('name')),
            {
              imageURLPrefix: './assets/literallycanvas-0.4.11/img/', tools: LC.defaultTools, width: myshape.image.width, height: myshape.image.height,
            });

            lc.saveShape(myshape);

            // awal, samain
           // if (lc.getImage() !== null)('#data_'+$(val).attr('name')).val(lc.getImage().toDataURL());
		if (lc.getImage() !== null)
  $('#data_' + $(val).attr('name')).val(lc.getImage().toDataURL());

            lc.on('drawingChange', function()
            {
              $('#data_'+$(val).attr('name')).val(lc.getImage().toDataURL());
            });

            // console.log('INI:' + $(val).attr('id'));
            // console.log($(val)[0]);
            // console.log(val);
            // images[$(val).attr('id')
          });
        });
      });

      // console.log($('[myimage="yes"]'));
    }

    if (typeof myjson !== 'undefined')
    {
      let mydata = myjson;
      if (typeof myjson === 'string')
        mydata = JSON.parse(myjson);

      // AskepForm.applyDataset_old(mydata);
      AskepForm.applyDataset(mydata);

      /* myTask : ICD 9 CM di Laporan Operasi */
      if ( typeof is_read_only === 'undefined' || is_read_only != 't' ) {
        var val_1 = $('#tindakan_bedah_1').val(),
            val_2 = $('#tindakan_bedah_2').val(),
            val_3 = $('#tindakan_bedah_3').val(),
            val_4 = $('#tindakan_bedah_4').val();

        if ( val_1 != '' ) { $('#clear_tdk_1').removeClass('hidden'); }
        if ( val_2 != '' ) { $('#clear_tdk_2').removeClass('hidden'); }
        if ( val_3 != '' ) { $('#clear_tdk_3').removeClass('hidden'); }
        if ( val_4 != '' ) { $('#clear_tdk_4').removeClass('hidden'); }
      }

      // Panggil fungsi triase setelah semua field terisi (deteksi tab anak, toggle visibility, dll)
      setTimeout(function() {
        if (typeof detectAndSwitchTab      === 'function') detectAndSwitchTab();
        if (typeof toggleDOA               === 'function') toggleDOA();
        if (typeof toggleLainnya           === 'function') toggleLainnya();
        if (typeof toggleSkriningPsikiatri === 'function') toggleSkriningPsikiatri();
        if (typeof makeATSLabelReadonly    === 'function') makeATSLabelReadonly();
        if (typeof setupAutoFillListeners  === 'function') setupAutoFillListeners();
        var formTriase = document.getElementById('form_triase_main');
        if (formTriase && typeof setupUncheckableRadios === 'function') setupUncheckableRadios(formTriase);
      }, 100);
    }
    else
    {
      if (tgl_masuk == '')
      {
        $('.datepicker').datepicker('setDate', new Date());
        $('input[class^=datepicker_]').datepicker('setDate', new Date());
      }

      if ($('input[name^=waktu_pemberian_]').length > 0)
      {
        $('input[name^=waktu_pemberian_]').each(function ()
        {
          $(this).val('00:00');
        });
      }

      if (alid == 1 || alid == 3 || alid == 72)
      {
        $('[name="tingkat_pendidikan"][value="' + _LAST_EDUCATION + '"]').prop('checked', true);
        $('[name="agama"][value="' + _RELIGION + '"]').prop('checked', true);
      }
    }

    /* tampilkan semua data SOAP / all data soap */
    $("#divBtnCI").off('click', '#myhistIntergrasi').on('click', '#myhistIntergrasi', function(){
      var tpl  = tplAllDataSoapFromDocument.innerHTML.trim();
      var data = undefined;

      $.ajax({
          url: _PATH + '/modules/patient/patient_notes',
          data: {cmd: 'apiGetAllDataSoap', pid:$('[name="pid"]').val()},
          dataType: 'JSON',
          success: function(d) {
            if ( d.success ) {
              data = $.parseJSON(d.data);

              /* ini cara sorting data json */
              if ( data['DataSOAP'] )
              {
                data['DataSOAP'].sort(function (a, b)
                {
                  var _a = new Date(a['diag_date'] + ' ' + a['diag_time']);
                  var _b = new Date(b['diag_date'] + ' ' + b['diag_time']);

                  // return (a['diag_time'] > b['diag_time']);
                  return (_a < _b);
                });
              }

              var tplData = tplPatientNotesFromDocument.innerHTML.trim();
              var html    = Mustache.render(tplData, data);

              tpl = $.parseHTML(tpl);
              var allDataNotes = $(tpl).find('#allDataNotesFromDocument');

              //var nhtml = html.allReplace({'&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
              var nhtml = html.allReplace({'&amp;gt;': '>', '&amp;amp;gt;': '>', '&amp;lt;': '<', '&amp;amp;lt;': '<', '&amp;':'&', '&amp;amp;':'&'});

              $(allDataNotes).html(nhtml);
              $(allDataNotes).find('.more').each(function ()
              {
                var v = $(this).html();

                //var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
                var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>', '&amp;amp;gt;': '>', '&amp;lt;': '<', '&amp;amp;lt;': '<', '&amp;':'&', '&amp;amp;':'&'});

                //var x = v.replace(/\r|\n/g, '<br />');

                $(this).html(x);
              });

              openModal($(tpl).html(), null, true);
              $('#myModal .modal-dialog').removeAttr('style');
              $('#myModal .modal-dialog').addClass('modal-xl');
              // $('#allDataNotesFromDocument').find('button[id^="toggle-note"]').hide();
              $('#allDataNotesFromDocument').find('#regis_info').removeClass('hidden');

            } else {
              $.bigBox({
                title : "Tidak Ada Data SOAP",
                content : "Tidak ada data SOAP yang tersimpan pada sistem.",
                color : "#E43C3A",
                icon : "fa fa-warning shake animated",
								timeout : 3000,
              });
              return false;
            }
          }
      });

    });


    $('input[mtype=pukul]').on('change', function(){
      var timePicked = $(this).val();
      if(timePicked.length < 5) {
        $(this).val("0" + timePicked);
      }
    });
    $('input[mtype=pukul]').trigger('change');

		this.initPicker();

    if ($('[name="is_convert_pdf"]').val() == 't') printHandler(false);

    $('#edit_signer').on('click', AskepForm.SelectSigner);

    if ($('#request_esign[data-is-request-esign="t"]').length > 0) {
      $('#request_esign, #edit_signer')
        .attr('disabled', true)
        .attr('title', 'Dokumen Sudah Dilakukan Request E-Sign')
    }
    $('#request_esign').on('click', AskepForm.SelectSigner);
    
    if ($('#is_use_esign_configs').val() == 't' && $('[name="adlid"]').val() != '') {
      AskepForm.initTableEsignInfo();
    } else {
      $('#row-signer-container').hide();
    }
    
  },

   /**
   * cara lama untuk apply nilai ke setiap input yang digunakan
   * @param {object} mydata
   */
  applyDataset_old(mydata) {
    $.each(mydata, function (idx, val) {

	    if (val !== null && typeof val === 'object' && !Array.isArray(val)) {
        if (val.hasOwnProperty('value')) {
            val = val.value; // ambil hanya value-nya
        }
      }

      if (jQuery.isArray(val))
      {
        $.each(val, function (idx2, val2)
        {
          // console.log('   inside idx:'+idx+' '+'val:'+val2);
          // console.log('[name="['+idx+']"][value="'+val2+'"]');
          $('[name="'+idx+'[]"][value="'+val2+'"]').prop('checked', true).trigger('change');
        });

        // continue;
      }
      else
      {
        if (val != '')
        {
          val = val.replace(/<br\s*\/?>/mg, "\n");
          var obj = $('[name="'+idx+'"]');
          // console.log(idx + ' = ' + obj.attr('type'));
          // console.log(idx + ' = ' + val);
          if (obj.length) {
            var fieldType = (obj.attr('type') || obj.prop('tagName') || '').toLowerCase();
            if (fieldType == 'radio' || fieldType == 'checkbox')
              $('[name="'+idx+'"][value="'+val+'"]').prop('checked', true).trigger('change');
            else if (fieldType == 'text')
              $('[name="'+idx+'"]').attr('value', val).trigger('change');
            else if (fieldType == 'hidden') {
              $('[name="'+idx+'"]').attr('value', val);
              // Tampilkan gambar TTD jika field adalah paraf_employee
              if (idx === 'paraf_employee' && val) {
                var $backImg = $('#back_img_employee');
                var $sigImg  = $('#image_paraf_0');
                if ($backImg.length) $backImg.hide();
                if ($sigImg.length)  { $sigImg.attr('src', val).show(); }
              }
            }
            else if (fieldType == 'textarea')
              $('[name="'+idx+'"]').val(val);
            else if (fieldType == 'date' || fieldType == 'time')
              $('[name="'+idx+'"]').val(val);
            else if (fieldType == 'select' || fieldType == 'select-one' || fieldType == 'select-multiple')
            {
              $('[name="' + idx + '"]').val(val).trigger('change');

              arr_select.push({
                obj: idx,
                nilai: val
              });
            }
          }
        }
      }
      // console.log('idx:'+idx+' '+'val:'+val);
    });
  },

  /**
   * apply key-pair secara recursive
   * sedikit pembaharuan untuk mengsupport input key seperti:
   * ```html
   * <input name="apgar[m1][fetus][0]" myid="check_cara" />
   * ```
   * @param {object} mydata
   */
  applyDataset(mydata) {
    const apply_recursive = function (key, val, parentKey = '', depth = 0) {
      let name = parentKey ? `${parentKey}[${key}]` : key;

      // console.log('[%d] depth set -> %s', depth, name, val);

      if (Array.isArray(val)) {
        name += "[]";
        const $targets = $(`[name="${name}"]`);

        // console.log('[%d] array targets -> %s', depth, name, $targets.length);

        if ($targets.length > 1) {
          // BG-250122-TC109323-value_berubah_menjadi_sama_ketika_sudah_simpan_draft[AI] START
          if ($targets.is(':checkbox, :radio') || val.some(v => v !== null && typeof v === 'object')) {
            $.each(val, (_, item) => apply_recursive(name, item, null, depth + 1));
          } else {
            // input name[] banyak baris: isi per index agar tiap baris tidak tertimpa item terakhir
            $targets.each(function (idx) {
              const itemValue = val[idx];
              if (AskepForm.isDefined(itemValue) && itemValue !== '') $(this).val(itemValue).trigger("change");
            });
          }
          // BG-250122-TC109323-value_berubah_menjadi_sama_ketika_sudah_simpan_draft[AI] END
        } else if ($targets.length == 1) {
          if ($targets.hasClass("select2")) {
            $targets.val(val).trigger("change");
          } else {
            $targets.val(val.join(",")).trigger("change");
          }
        } else {
            // asumsi:
            // input name index key-nya ada yang numeric
            //
            // e.g => apgar[0][m1][appreance]
            // jika dijadikan json akan menjadi:
            // {
            //    "apgar": [
            //        { ---> index key 0
            //            "m1": {
            //                "appreance": nilai
            //            }
            //        }
            //    ]
            // }
            //
            // karena "data" jenisnya array, loop lagi
          $.each(val, (i, item) => apply_recursive(String(i), item, name, depth + 1));
        }
      }
      else if (typeof val == 'object') {
        if ("value" in val) {
          apply_recursive(name, val.value, null, depth + 1);
        } else {
          // loop key-pair
          $.each(val, (subkey, subval) => apply_recursive(subkey, subval, name, depth + 1));
        }
      }
      else if (AskepForm.isDefined(val)) {
        // PF-249158-Melakukan_perbaikan_terhadap_penampilan_data_resume_medis[AI] START
        if (typeof val === 'string' && !val) {
          // Resume Medis: kolom kosong di draft harus tetap kosong, jangan terisi auto-isi SOAP/Order/TTV
          if (typeof getPemeriksaanPenunjang === 'function') {
            $(`[name="${name}"]`).filter('textarea, input:not([type]), input[type="text"]').val('');
          }
          return;
        }
        // PF-249158-Melakukan_perbaikan_terhadap_penampilan_data_resume_medis[AI] END

        $(`[name="${name}"]`).each(function(_, elm) {
          const $elm = $(elm);

          if (key === "paraf_employee") {
            const $backImg = $('#back_img_employee');
            const $sigImg  = $('#image_paraf_0');

            if ($backImg.length)
              $backImg.hide();

            if ($sigImg.length)
              $sigImg.attr('src', val).show();
            return;
          }

          if (elm instanceof HTMLTextAreaElement) {
            // textarea element

            $elm.val(val).trigger("change");
          } else if (elm instanceof HTMLSelectElement) {
            if ($elm.hasClass("select2")) return;

            // select element tanpa class select2

            $elm.val(val).trigger("change");
          } else if (elm instanceof HTMLInputElement) {
            if (elm.type == 'undefined') return;

            if (["radio", "checkbox"].includes(elm.type)) {
              const elmvalue = elm.value?.trim();
              if (elmvalue) {
                if (val.trim() == elmvalue) {
                  $(elm).prop('checked', true).trigger('change');
                }
              } else if (val == "on") {
                $(elm).prop('checked', true).trigger('change');
              }
            } else if (elm.type == 'textarea') {
              // jenis textarea (custom)
              $elm.val(val);
            } else if (['select', 'select-one', 'select-multi'].includes(elm.type)) {
              // jenis select (custom)
              $elm.attr('selected', 'selected').val(val);

              arr_select.push({
                obj: key,
                nilai: val
              });
            } else {
              // support sisa jenis native input
              $elm.val(val).trigger('change');
            }
          }
        });
      }
    };

    for(const key in mydata)
      apply_recursive(key, mydata[key]);
  },

  initTemplates: function() {
    // tempaltes
    var tplAllDataSoapFromDocument, tplPatientNotesFromDocument, tplPatientNotes, tplSelectSigner, tplSelectSignerRow, tplModalLoading;
  },

  saveAskep: function (tipe,caller,closeAfterSave="no",printAfterSave="no")
  {
	if(alid == 5){
		var diag = document.getElementById("diagnosa_utama").value;
		diag = diag.trim();
      if (diag == '') {
          $.bigBox({
          title : "Konten Mandatory Belum di isi!",
          content : "Silahkan Isi Diagnosa Utama Terlebih dahulu",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated",
	timeout : 3000,
        });
        return false;
      }
		}
		
    if (tipe == 'final')
    {
       var isDocNeedAccess = $('#is_doc_need_access').val() === 't';
       var dpjp_id = $("#dpjp_id").val();
       var login_pid = $("#user_id").val();
	var isDoc = $("#is_doc").val() === 't';
      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
      var isResumeRajalFix = alid == my_alid;
      var isSuperadmin = is_superadmin === 't';
      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

       if (isDocNeedAccess && !isDoc && !(isResumeRajalFix && isSuperadmin)) {
        $.bigBox({
          title   : "Akses Ditolak",
          content : "Hanya Dokter yang dapat melakukan Save Final.",
          color   : "#E43C3A",
          icon    : "fa fa-warning shake animated",
          timeout : 3000
        });
        return false;
      }

      //if (confirm('Save Final ?'))
      //{
        var s = $("[myid='check_cara']");
        var butuh_verif = $("#butuh_verif").is(":checked");
       
			 var req_kosong = 0;
	
				$("[myid='check_cara']").each(function(){
    			if(!$(this).prop('required')){
    			} else {
						if(!$(this).val()){
        			req_kosong = parseInt(req_kosong) + 1;
						}else{

						}
    	  	}
				});
			
				if(req_kosong > 0 && alid == 477){
					alert('inputan ttv belum lengkap');
					return false;
				}

	      if(iform == 'RESUME_RANAP_FIX'){
		if ($('[name="icd10_icdid[]"]').length === 0 && mandatory_for_icd10 === 't') {
			alert('ICD 10 tidak boleh kosong');
			return false;
		}
	      }

        if(alid == 479){
          // ===== VALIDASI IMPLAN =====
          let pakaiImplan = $("input[name=pakai_implan]:checked").val();

          if (!pakaiImplan) {
            alert("Pilihan Implan wajib dipilih");
            return false;
          }

          if (pakaiImplan === "Y") {
            let valid = true;

            $("#tabel-implan tbody tr").each(function () {
              let jenis    = $(this).find("textarea[name^=jenis_]").val()?.trim();
              let produsen = $(this).find("input[name^=produsen_]").val()?.trim();
              let nobatch  = $(this).find("input[name^=nobatch_]").val()?.trim();
              let kedaluarsa   = $(this).find("input[name^=kedaluarsa_]").val()?.trim();

              if (!jenis || !produsen || !nobatch || !kedaluarsa) {
                valid = false;
                $(this).find("textarea, input").addClass("is-invalid");
              }
            });

            if (!valid) {
              alert("Data Jenis, Produsen, Batch / Lot Number, dan Tanggal Kadaluarsa belum Diisi!");
              return false;
            }
          }
       }

        let formData = new URLSearchParams(s.serialize());
        formData.set('butuh_verif', (butuh_verif == 't') ? 't' : 'f');

        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
        if (isResumeRajalFix) {
          AskepForm.SaveAskepRequest(formData, true);
          return false;
        }
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
        if ($('[class^="teraesign-placeholder"]').length > 0 && $('#is_use_esign_configs').val() == 't') {
          AskepForm.SelectSigner();
          return false;
        } else {
          AskepForm.SaveAskepRequest(formData, true, closeAfterSave, printAfterSave);
          return false;
        }
      //}
    } 
    else
    {

       var isDocNeedAccess = $('#is_doc_need_access').val() === 't';
       var isDoc = $("#is_doc").val() === 't';
       // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
       var isResumeRajalFixDraft = alid == my_alid;
       var isSuperadminDraft = is_superadmin === 't';
       // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

       if (isDocNeedAccess && !isDoc && !(isResumeRajalFixDraft && isSuperadminDraft)) {
        $.bigBox({
          title   : "Akses Ditolak",
          content : "Dokumen ini hanya dapat dibuat oleh Dokter.",
          color   : "#E43C3A",
          icon    : "fa fa-warning shake animated",
          timeout : 3000
        });
        return false;
      }

      //if (confirm('Save Draft ?'))
      //{
        var s = $("[myid='check_cara']");
        var butuh_verif = $("#butuh_verif").is(":checked");

        let formData = new URLSearchParams(s.serialize());
        formData.set('butuh_verif', (butuh_verif == 't') ? 't' : 'f');

        if(alid == 479){
          // ===== VALIDASI IMPLAN =====
          let pakaiImplan = $("input[name=pakai_implan]:checked").val();

          if (!pakaiImplan) {
            alert("Pilihan Implan wajib dipilih");
            return false;
          }

          if (pakaiImplan === "Y") {
            let valid = true;

            $("#tabel-implan tbody tr").each(function () {
              let jenis    = $(this).find("textarea[name^=jenis_]").val()?.trim();
              let produsen = $(this).find("input[name^=produsen_]").val()?.trim();
              let nobatch  = $(this).find("input[name^=nobatch_]").val()?.trim();
              let kedaluarsa   = $(this).find("input[name^=kedaluarsa_]").val()?.trim();

              if (!jenis || !produsen || !nobatch || !kedaluarsa) {
                valid = false;
                $(this).find("textarea, input").addClass("is-invalid");
              }
            });

            if (!valid) {
              alert("Data Jenis, Produsen, Batch / Lot Number, dan Tanggal Kadaluarsa belum Diisi!");
              return false;
            }
          }
       }

        AskepForm.SaveAskepRequest(formData, false, closeAfterSave, printAfterSave);
        return false;
      //}
    }

    return false;
  },

  showCombo: function (obj, param, regpid, params = {})
  {
    regpid = typeof regpid !== 'undefined' ? regpid : regpid;

    return $.ajax({
      url         : _PATH + '/modules/patient/patient_medical_document/',
      data        : { cmd: 'getCombo', param: param, regpid: regpid, ...params },
      dataType    : 'JSON',

      success     : function (data) {
                      for (var i = 0; i < data.length; i++) {
                        var $option = $("<option></option>")
                          .attr("value", data[i].pid)
                          .text(data[i].nama);
                        
                        // Assign other keys as data attributes
                        $.each(data[i], function (key, value) {
                          if (key !== "pid" && key !== "nama" && isNaN(key)) {
                            $option.attr("data-" + key, value);
                          }
                        });
                        
                        $(obj).append($option);
                      }
                    
                      $.each(arr_select, function () {
                        $('[name="' + this.obj + '"]')
                          .attr("selected", "selected")
                          .val(this.nilai);
                      });
                    },

      error       : function (req, stat, err) {}
    });
  }, 

  //Japar: buat ambil data otomatis, ini buat fungsi deteksi dulu
  detectFunction: function() {
      this.fixValue(); //Untuk replace value (fix tidak bisa diubah-ubah)
      this.defaultValue(); //Untuk replace value tapi default saja saat pertama kali buka
  },

  fixValue: function() {
    var _this = this;
    //J: Detect if form builder is calling a function
    var function_used = []; //Function Name That Used In Form Builder Page
    var loadedData = {}; //Data Loaded Based On Function Name

    $('input[value*="(("][value*="))"]').each(function() {//Find All Input That Has A Pattern Value Like This ((value_here))
         var input = $(this);
         var function_caller = input.val().match(/\(\((.*?)\)\)/g); //Get Function Name Between (( and )) with Regex

         for(var i = 0; i<function_caller.length; i++) { //Loop Each Function That Already Called On Input
              var function_name = function_caller[i].split(".")[0].replace("((","").replace("[", "").replace("]", "").replaceAll("'",""); //Function Name, Like: (([surgery].doctor_name)) it will get "surgery"
              var requested_data = function_caller[i].replace('((','').replace('))','');

              if(function_used.indexOf(function_name) == -1) {
                function_used.push(function_name); //store in variable to indicate that already loaded
                //now load function from tera API
                var additional_data = [];
                $.ajax({
                  url: 'templates/v5/modules/patient/patient_medical_document/?cmd=calling_function&func_name='+function_name+'&regpid='+$('[name="regpid"]').val()+'',
                  type: 'get',
                  dataType: 'json',
                  data: _this.getAttributes(input),
                  async: false,
                  success: function(res) {
                    loadedData[function_name] = res;
                  } 
              });
            }

            input.val( input.val().replaceAll(function_caller[i], eval('loadedData'+requested_data.split(".").join("?.")+'')) ).trigger('change');
         }
    });

  },

  defaultValue: function() {
    var _this = this;
    //J: Detect if form builder is calling a function
    var function_used = []; //Function Name That Used In Form Builder Page
    var loadedData = {}; //Data Loaded Based On Function Name
    if((window.location.href).indexOf("askep_form") > -1) {
        $('input[default*="(("][default*="))"]').each(function() {//Find All Input That Has A Pattern Value Like This ((value_here))
             var input = $(this);
             var function_caller = input.attr('default').match(/\(\((.*?)\)\)/g); //Get Function Name Between (( and )) with Regex

             for(var i = 0; i<function_caller.length; i++) { //Loop Each Function That Already Called On Input
                  var function_name = function_caller[i].split(".")[0].replace("((","").replace("[", "").replace("]", "").replaceAll("'",""); //Function Name, Like: (([surgery].doctor_name)) it will get "surgery"
                  var requested_data = function_caller[i].replace('((','').replace('))','');

                  if(function_used.indexOf(function_name) == -1) {
                    function_used.push(function_name); //store in variable to indicate that already loaded
                    //now load function from tera API
                    var additional_data = [];
                    $.ajax({
                      url: 'templates/v5/modules/patient/patient_medical_document/?cmd=calling_function&func_name=${function_name}&regpid='+$('[name="regpid"]').val()+'',
                      type: 'get',
                      dataType: 'json',
                      data: _this.getAttributes(input),
                      async: false,
                      success: function(res) {
                        loadedData[function_name] = res;
                      } 
                  });
                }
                var valueContainer = input.attr('default');
                input.val( valueContainer.replaceAll(function_caller[i],(eval('loadedData'+requested_data.split(".").join("?.")+'') === "undefined") ? "" : eval('loadedData'+requested_data.split(".").join("?.")+'') )).trigger('change');
                // input.val( valueContainer.replaceAll(function_caller[i], eval(`loadedData${requested_data.split(".").join("?.")}`)) ).trigger('change');
             }
        });

        console.log(loadedData);
    }

  },

  getAttributes: function($node, dataOnly) {
    dataOnly = typeof dataOnly !== 'undefined' ? dataOnly : 't';
    var attrs = {};
    $.each( $node[0].attributes, function ( index, attribute ) {
        if(dataOnly == 't' && (attribute.name).indexOf('data-') > -1) attrs[(attribute.name).replace("data-", "")] = attribute.value;
    } );

    return attrs;
  },

  detectFunctionOLD : function () {
      //J: Detect if form builder is calling a function
      if($('load[function]').length > 0) {
        $('load[function]').each(function() {
          var _this = $(this);
          $.get('templates/v5/modules/patient/patient_medical_document/?cmd=calling_function&func_name='+this.attr('function')+'&regpid='+$('[name="regpid"]').val()+'', function(res) {
              try {
                data = JSON.parse(res);
              } catch(e) {
                data = [];
              }

              for(field in data) {
                  $("[get='"+this.attr('function')+"."+field+"']").val(data[field]);
                  if(window.location.href.indexOf('askep_form') !== -1) {
                    $("[default='"+_this.attr('function')+"."+field+"']").val(data[field]);
                  }
              }

          });
        });
      }

  },

	initPicker: function () {
		if ($.fn.datepicker) {
			$('.datepicker').each(function () {

				var $this = $(this),
					dataDateFormat = $this.attr('data-dateformat') || 'dd-mm-yy';

				$this.datepicker({
					dateFormat: dataDateFormat,
					prevText: '<i class="fa fa-chevron-left"></i>',
					nextText: '<i class="fa fa-chevron-right"></i>',
					todayBtn: 'linked'
				});

			});
		}

		if ($.fn.timepicker) {
			$('.timepicker').each(function () {
				var $this = $(this);

				$('.timepicker').timepicker({
					timeFormat: 'HH:mm',
					minuteStep: 1,
					showMeridian: false,
					defaultTime: null,
				});
			});
		}
	},

  SaveAskepRequest: function (formData, is_final, closeAfterSave="no",printAfterSave="no") {
    $('#myModal').modal('hide');
    formData.set('final', (is_final) ? 'yes' : '');
    let ss = formData.toString();

    $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm', ss,
      function (data)
      {
        // $parent.html("<img src='../images/loader.gif' alt='loading...' />");
        // $('#loading').toggle();
        switch (data.result)
        {
          case "ok":
            $('#save_final').attr('style', 'display: none;');
            $('#save_draft').attr('style', 'display: none;');

            alert('Data Tersimpan !');
	
	    if(closeAfterSave == 'yes'){
        	window.close();
            } else if(printAfterSave == 'yes'){
             	window.href = 'index5.php#m/patient/patient_medical_document/?cmd=printAskepForm&pid='+$('[name="pid"]').val()+'&regpid='+$('[name="regpid"]').val()+'&adlid='+data.adlid+'&darimana=info_regis';
               	return;
            } else {
            	// PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
            	if (is_final && alid == my_alid) {
            		var adlid = data.adlid || $('[name="adlid"]').val();
            		window.location.assign('index5.php#m/patient/patient_medical_document/?cmd=viewAskepForm&pid='+$('[name="pid"]').val()+'&regnum='+$('[name="regnum"]').val()+'&regpid='+$('[name="regpid"]').val()+'&adlid='+adlid+'&scroll=bottom');
            	} else {
            		window.location.assign('index5.php#m/patient/patient_notes/?pid='+$('[name="pid"]').val()+'&regnum='+$('[name="regnum"]').val()+'&regpid='+$('[name="regpid"]').val());//+'&'+myrnd;
            	}
            	// PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
            	window.location.reload();
	    }
            break;

          default:
            alert('Error.'+data.result);
        }
      }, 'json'
    );
  },

  SelectSigner: function () {
    let tpl  = $(tplSelectSigner.innerHTML.trim());
    let tplRow  = tplSelectSignerRow.innerHTML.trim();
    let signerList = EsignModule.GetSignerList($('[name="pid"]').val());
    let signerOption = $('<select>').addClass('input-sm signer-list');
    let data_signer = JSON.parse($('#data_signer').html());
    signerOption.append($('<option></option>').val('').text(''));
    $.each(signerList, function (index, value) {
      let opt = $('<option></option>');
      opt.val(value.pid);
      opt.text(value.nama);
      opt.attr('data-esign-name', value.esign_name);
      opt.attr('data-person-type', value.person_type);
      signerOption.append(opt);
    });
    $('[class^="teraesign-placeholder"]').each(function () {
      let src = $(this).data();
      let row = $(tplRow);
      let option = signerOption.clone();
      let optionVal = $(`[myid="check_cara"][name="${src.reference}"]`).val();
      console.log(optionVal)
      option.attr('data-signature-name', src.signatureName);

      if (src.personType && src.personType != 'all') {
        option.find(`option:not([data-person-type="${src.personType}"])`).remove();
      }

      if (optionVal != '') {
        option.find(`option`).attr('selected', false);
        option.find(`option[value="${optionVal}"]`).attr('selected', true);
      
      }
      if (data_signer && data_signer[src.signatureName]['signer_id']) {
        option.find(`option`).attr('selected', false);
        option.find(`option[value="${data_signer[src.signatureName]['signer_id']}"]`).attr('selected', true);
      }

      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
      var alreadySelected = (optionVal && optionVal != '') || (data_signer && data_signer[src.signatureName] && data_signer[src.signatureName]['signer_id']);
      if (!alreadySelected && src.signatureName && src.signatureName.toUpperCase() === 'DPJP') {
        var dpjp_id = $('[name="dpjp_id"]').val();
        if (dpjp_id) {
          option.find('option').attr('selected', false);
          option.find(`option[value="${dpjp_id}"]`).attr('selected', true);
        }
      }
      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

      row.find('.signer-label').html(src.name);
      row.find('.signer-option').prepend(option);

      tpl.find('#list-signer > tbody').append(row);
    });
    tpl.find('#act').val($(this).data('act'));

    openModal(tpl.html(), null, true);
    $('#myModal #form-select-signer #buttonSubmit').on('click', AskepForm.SignerSubmitHandler);

    $('#myModal .modal-dialog').removeAttr('style');
    $('#myModal .modal-dialog').addClass('modal-xl');
    $("select.signer-list").select2({
      width:'100%',
      dropdownParent: $('#myModal'),
    });
  },

  SignerSubmitHandler: function () {
    let act = $('#form-select-signer #act').val();
    if (act == 'request-esign' && $('select.signer-list option:selected[value=""]').length > 0) {
      alert('Seluruh Penandatangan Wajib Diisi Jika Ingin Dilakukan Pengajuan E-Sign!');
      return false;
    }

    if ($('select.signer-list option:selected[value=""]').length > 0) {
      if (!confirm('Ada kolom tanda tangan yang belum ditentukan penanda tangannya, apa anda yakin akan lanjut Save Final?')) {
        return false;
      }
    }

    var s = $("[myid='check_cara']");
    var butuh_verif = $("#butuh_verif").is(":checked");
    let formData = new URLSearchParams(s.serialize());
    formData.set('butuh_verif', (butuh_verif == 't') ? 't' : 'f');

    $('select.signer-list').each(function (i) {
      let signatureName = $(this).data('signature-name');
      formData.set(`signature_name_arr[${i}]`, signatureName);
      formData.set(`signer_id_arr[${i}]`, $(this).find('option:selected').val() || '');
      formData.set(`signer_name_arr[${i}]`, $(this).find('option:selected').data('esign-name') || '');
    });

    $('#myModal').modal('hide');
    $('#myModalLoading').modal('hide');
    switch (act) {
      case 'edit-only':
        AskepForm.EditSignerOnly(formData);
        break;
      case 'request-esign':
        AskepForm.RequestEsignAskep(formData);
        break;
      default:
        AskepForm.SaveAskepRequest(formData, true);
        break;
    }

  },

  RequestEsignAskep: function (formData) {
    console.log('START : RequestEsignAskep');
    let adlid = $('[name="adlid"]').val();
    let regpid = $('[name="regpid"]').val();
    let pid = $('[name="pid"]').val();

    if (confirm('Buat Permintaan E-Sign?')) {
      AskepForm.RequestEsignAskepSubmit(adlid, regpid, pid, formData);
    }
    console.log('END : RequestEsignAskep');
    return;
  },

  RequestEsignAskepSubmit: async function (adlid, regpid, pid, formData) {
    console.log('START : RequestEsignAskepSubmit');
    Swal.fire ({
      title: 'Requesting E-Sign',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      },
    });

    let success, message;

    success = await AskepForm.ConvertAskepToPDF(adlid, regpid, pid);

    if (success) {
      let request = await AskepForm.RequestEsignAskepAct(adlid, regpid, pid, formData);
      success = request.success;
      message = request.message;
    } else {
      message = 'Gagal Convert Askep ke PDF, silahkan hubungi administrator!';
    }

    /*
    setTimeout(() => {
      AskepForm.closeModalLoading(tplModalLoading);
    }, 1000);
    */
    Swal.close();

    await Swal.fire({
      icon: success ? 'info' : 'error',
      title: message || '',
      allowEnterKey: true,
      allowEscapeKey: true,
      timer: 2000,
    }).then(function () {
      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
      if (success && alid == my_alid) {
        var currentHash = window.location.hash;
        if (currentHash.indexOf('auto_sign=1') === -1) {
          window.location.hash = currentHash + (currentHash.indexOf('?') !== -1 ? '&' : '?') + 'auto_sign=1';
        }
      }
      // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
      window.location.reload();
    });

    console.log('END : RequestEsignAskepSubmit');
    return;
  },

  ConvertAskepToPDF: async function (adlid, regpid, pid) {
    console.log('START : ConvertAskepToPDF');
    Swal.fire ({
      title: 'Requesting E-Sign<br>[Converting To PDF]',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      },
    });
    let ret;

    try {
      await $.ajax({
        method: 'get',
        url: _PATH + '/modules/patient/patient_medical_document',
        data: { cmd: 'apiConvertAskepToPDF', adlid, regpid, pid }, // TODO koordinasi dengan tim terkait kejelasan file dan fungsi yang akan digunakan disimpan dimana.
        dataType: 'json',
        success: function (res) {
          ret = res.success;
        },
        error: function (xhr) {
          ret = false;
        },
      });
    } catch (e) {
      ret = false;
    }

    console.log('END : ConvertAskepToPDF');
    return ret;
  },

  RequestEsignAskepAct: async function (adlid, regpid, pid, formData) {
    console.log('START : RequestEsignAskepAct');
    Swal.fire ({
      title: 'Requesting E-Sign<br>[Uploading Data To Provider]',
      allowOutsideClick: false,
      didOpen: () => {
        Swal.showLoading();
      },
    });
    let success, message;

    try {
      await $.ajax({
        method: 'get',
        url: _PATH + '/modules/patient/patient_medical_document?cmd=apiRequestEsignAskep&'+formData.toString(),
        data: { adlid, regpid, pid },
        dataType: 'json',
        success: function (data) {
          success = true;
          // message = 'Request E-Sign berhasil dilakukan, harap tunggu dilakukan pengajuan oleh tim E-Sign supaya muncul di notifikasi E-Sign orang yang bersangkutan!';
          message = 'Request E-Sign berhasil dilakukan!';
        },
        error: function (xhr) {
          message = xhr.responseText;
        },
      });
    } catch (e) {
      success = false;
      message = message || 'Something wrong while retrieving the data';
    }

    console.log('END : RequestEsignAskepAct');
    return { success, message };
  },

  EditSignerOnly: function (formData) {
    formData.set('adlid', $('[name="adlid"]').val());
    AskepForm.openModalLoading(tplModalLoading);
    let success, message;

    $.ajax({
      method: 'get',
      url: _PATH + '/modules/patient/patient_medical_document?cmd=apiEditSignerAskep&'+formData.toString(),
      dataType: 'json',
      async: false,
      success: function (data) {
        success = true;
        message = 'Update data signer E-sign berhasil!';
      },
      error: function (xhr) {
        success = false;
        message = xhr.responseText || 'Something wrong while retrieving the data';
      },
      complete: function () {
        $.bigBox({
          title : (success) ? 'Berhasil' : 'Gagal',
          content : message || '',
          color : (success) ? "#65B065" : "#E43C3A",
          icon : (success) ? "fa fa-check" : "fa fa-warning shake animated",
          timeout : 3000,
        });

        setTimeout(() => {
          AskepForm.closeModalLoading();
        }, 1000);
      },
    });

  },

  openModalLoading: function (tpl) {
    if ( tpl ) {
      tpl = eval(tpl);
      $('#myModalLoading').find('.modal-content').html(tpl.innerHTML.trim());
      $('#myModalLoading').modal({backdrop: 'static', keyboard: false});
      $('#myModalLoading').modal('show');
    } else {
      alert('Template cannot be null');
      return false;
    }
  },

  closeModalLoading: function () {
    $('#myModalLoading').modal('hide');
    $('body').on('hidden.bs.modal', function () {
      if($('.modal.in').length > 0) {
        $('body').addClass('modal-open');
      }
    });
  },
  initTableEsignInfo: function () {
    try {
      let data_signer = JSON.parse($('#data_signer').html());
      if (Object.keys(data_signer).length == 0) {
          $('#row-signer-container').hide();
      } else {
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
        let isResumeRajalFix = alid == my_alid;
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
        Object.keys(data_signer).forEach(function (v, i) {
          let disp_esign = data_signer[v]['edid'] ? '' : 'hidden';
          // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
          let dispOtpBtn = isResumeRajalFix ? 'hidden' : disp_esign;
          // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
          $('#row-signer').append(`
            <tr>
              <td align="center">${i+1}.</td>
              <td>${v}</td>
              <td>${data_signer[v]['signer_name_real'] || '<font color="red">Belum Ditentukan</font>'}</td>
              <td>${data_signer[v]['signer_status_text']}</td>
              <td align="center">
                <input type="hidden" id="signer_name_real" value="${data_signer[v]['signer_name_real']}" />
                <input type="hidden" id="signer_id" value="${data_signer[v]['signer_id']}" />
                <input type="hidden" id="sign_url" value="${data_signer[v]['sign_url']}" />
                <label class="btn btn-primary badge btn-esign-check-status ${disp_esign}" data-esign-source="form_builder" data-esign-reff-id="${$('[name="adlid"]').val()}" title="Update Status Dokumen Ini">
                  Check Status
                </label>
                <label class="btn btn-primary badge disp-privy btn-esign-sign-this-document ${disp_esign}" title="Tanda Tangani Dokumen Ini">
                  Tanda Tangani
                </label>
                <label class="btn btn-primary badge btn-esign-input-otp-today ${dispOtpBtn}" title="Input OTP Hari Ini">
                  Input OTP
                </label>
              </td>
            </tr>
          `);
        });
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
        if (isResumeRajalFix) {
          $('.btn-esign-sign-this-document').off('click').on('click', function() {
            let sign_url = $(this).siblings('#sign_url').val();
            NewWindow(sign_url, 'sign-this-document', 800, 700);
          });
        } else {
          $('.btn-esign-sign-this-document').off('click').on('click', EsignModule.esignSignThisDoc);
        }
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
        $('.btn-esign-input-otp-today').off('click').on('click', EsignModule.esignInputOTPToday);
        $('.btn-esign-check-status').off('click').on('click', EsignModule.checkStatusDocument);
        $('.disp-privy').toggle($('#esign_driver').val() == 'privy');

        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
        if (isResumeRajalFix) {
          (function() {
            var hash = window.location.hash;
            var queryStart = hash.indexOf('?');
            if (queryStart === -1) return;
            var params = new URLSearchParams(hash.substring(queryStart + 1));
            if (params.get('auto_sign') === '1') {
              setTimeout(function() {
                var firstSignBtn = $('.btn-esign-sign-this-document').first();
                if (firstSignBtn.length) {
                  var sign_url = firstSignBtn.siblings('#sign_url').val();
                  if (sign_url) {
                    NewWindow(sign_url, 'sign-this-document', 800, 700);
                  }
                }
              }, 800);
            }
          })();
        }
        // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
      }
    } catch (e) {
      $('#row-signer-container').hide();
      console.error(e);
    }
  },

  // PF-249158-Melakukan_perbaikan_terhadap_penampilan_data_resume_medis[AI] START
  loadSelectSOAP: function () {
    const regpid = $('[name="regpid"]').val();
    let idx = $(this).attr('data-handler');
    let show_data = $(this).attr('data-show') || '';
    $("#myModal").modal({
      remote: _PATH + `/modules/patient/patient_medical_document/?cmd=document_select_soap&regpid=${regpid}&idx=${idx}&show_data=${show_data}`,
    });
  },
  // PF-249158-Melakukan_perbaikan_terhadap_penampilan_data_resume_medis[AI] END

  isDefined(v) {
    return typeof v !== 'undefined' && ({}).toString.call(v) !== '[object Null]';
  }
};


$(document).ready(function()
{
  AskepForm.init();

  // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
  (function() {
    var hash = window.location.hash;
    var queryStart = hash.indexOf('?');
    if (queryStart === -1) return;
    var params = new URLSearchParams(hash.substring(queryStart + 1));
    if (params.get('scroll') === 'bottom') {
      setTimeout(function() {
        $('html, body').animate({ scrollTop: $(document).height() }, 600);
      }, 800);
    }
  })();
  // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
  var alid_v = $('input[name="alid"]').val();
  var is_ttd = $('form[class="smart-form"]').attr('data-ttd');

  var myalid = ['1'];

  if (jQuery.inArray(alid_v, myalid) !== -1 || is_ttd == "yes")
  {
    if (typeof SetTTD == 'function')
    {
      // function_name is a function
      SetTTD();
    }
    else
    {
      // do not exist
    }
  }

});
