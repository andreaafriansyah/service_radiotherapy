var PatientNotes = {

  vars: {
    revisi_id   : undefined,
    utama       : undefined,
    tambahan    : undefined,
    SOAP        : {},
    subjective  : {},
    objective   : {},
    assesment   : {},
    planning    : {},
    intruksi    : {},
		//B: TID 129025 biar dynamic tinggal nambah var di moreTTV, ripuh gaes atuh 1 1 mah
    moreTTV     : {
			spo2: { label: 'SPO2' },
		},
		//E: TID 129025
  },

  init: function() {
    this.initTemplates();
    this.loadData();
    this.initEvent();
    this.loadVars();
    pageSetUp();
    this.vars.SOAP['data'] = {};
    $.fn.editable.defaults.mode = 'inline';
    this.getData();

    if ( TAB ) {
      $('a[href="#'+TAB+'"]').trigger('click');
      if ( SUBTAB ) {
        $('#soap-history').trigger('click');
      }
    }
  },

  loadVars: function() {
    eval(tplLocalize.innerHTML.trim());
    this.vars.utama = _utama;
    this.vars.tambahan = _tambahan;
  },

  initXEditable: function() {
    $('.inputSOAP').editable({
      type : 'textarea',
      onblur: 'submit',
      showbuttons: 'bottom',
      success: function(res, val) {
        var id = $(this).attr('id');
        var xval = $(this).attr('data-emptytext');
        var regpid = $(this).attr('data-regpid');
        var group  = $(this).attr('data-group');

        if ( val.trim() == '' ) { val = xval; }

        /* fix_other */
        if ( id == 'OTHER' ) {
          $('textarea[data-group='+group+'][name='+id+']').val(val);
        } else {
          $('textarea[name='+id+']').val(val);
        }

        if ( typeof(PatientNotes.vars.SOAP['data'][group]) == 'undefined' )
          PatientNotes.vars.SOAP['data'][group] = {};

        PatientNotes.vars.SOAP['data'][group][id] = val;

        //PatientNotes.saveSessionSOAP(regpid, group, id, val);
        if ( val ) {
          PatientNotes.saveTempdata(group, id, val);
        } else {
          var checksum = $('#checksum').val();
          var data = {
            cmd: 'deleteTempDataSoap', 
            regpid: REGPID, 
            tipe: id,
            checksum: checksum,
            JWT: _JWT
          };
          $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
            if (d.success) { 
              $('#checksum').text(d.checksum);
              PatientNotes.setSoapValue(); 
            } else { 
              console.log(d.msg); 
            } 
          }, 'json');
        }
      }
    });

    var ifirm = $('#KONSUL').attr('data-ifirm');

    if( ifirm == 1 && INP !== 't'){
      //$('#KONSUL').editable('toggleDisabled');
      //$('#only_konsul').html('Untuk konsul internal harus menghubungi FO');
    }/* else if ( INP == 't' ) {
      $('#KONSUL').editable('toggleDisabled');
      $('#only_konsul').html('Konsul internal tidak tersedia untuk pasien rawat inap');
    }*/

    $('#PRESCRIP').editable('toggleDisabled');
    $('#dis_prescrip').html('. . . . . .');

    $('#ORDEROKVK').editable('toggleDisabled');
    $('#dis_orderokvk').html('. . . . . .');

    //$('#ORDER').editable('toggleDisabled');
    //$('#dis_order').html('. . . . . .');

  },

  isTouchDevice: function() {
    return true == ("ontouchstart" in window || window.DocumentTouch && document instanceof DocumentTouch);
  },

  initTemplates: function() {
    var tplData, tplPatientNotes, tplFormSOAP, tplPlainSOAP
        , tplCategorizeSOAP, tplModalDiagnosis, tplLocalize, tplRightBlockLab
        , tplModalAlergi, tplAddSOAP, tplAddDocument, tplBtnChooseDoc, tplVerif, tplInfoVerif, tplAllDataSoap
        , tplBtnViewDoc, tplBtnPrnDoc, tplBtnPdfDoc, tplBtnDelDoc, tplBtnEsignDoc, tplBtnUpStat, tplWarningTempData
        , tplDeletedTempData, tplPermissionDenied, tplMissmatchPidRegpid, tplModalLoading, tplBtnVerifDPJP
        , tplContentMPP, tplAllResumeMPP;
  },

  checkPeriodeDate: function(start_date, end_date) {
    if(start_date == "") {
      $.bigBox({
        title : "Warning",
        content : "Tanggal mulai tidak boleh kosong",
        color : "#E43C3A",
        icon : "fa fa-warning shake animated"
      });
      return false;
    }

    if(end_date == "") {
      $.bigBox({
        title : "Warning",
        content : "Tanggal akhir tidak boleh kosong",
        color : "#E43C3A",
        icon : "fa fa-warning shake animated"
      });
      return false;
    }

    var exp_start_date = start_date.split('-');
    var exp_end_date = end_date.split('-');

    start_date = new Date(exp_start_date[2], exp_start_date[1], exp_start_date[0]);
    start_date = start_date.getTime();
    end_date = new Date(exp_end_date[2], exp_end_date[1], exp_end_date[0]);
    end_date = end_date.getTime();

    if(start_date > end_date) {
      $.bigBox({
        title : "Warning",
        content : "Tanggal mulai tidak boleh lebih dari tanggal akhir",
        color : "#E43C3A",
        icon : "fa fa-warning shake animated"
      });
      return false;
    }

    return true;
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

  setSOAPcontentEdit: function(soap_id, source) {

    /* ambil data berdasarkan ID SOAP */
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiGetSoapById', regpid:REGPID, source:source, soap_id:soap_id, JWT:_JWT},
      dataType: 'JSON',
      cache: false,
      async: false,
      success: function(data) {
        var edata = data.data;

        if ( edata ) {
          if ( edata.subjective ) {
            $.each(edata.subjective, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=subjective][id='+k+']').editable('setValue', v);
                $('textarea[data-group=subjective][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.objective ) {
            $.each(edata.objective, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=objective][id='+k+']').editable('setValue', v);
                $('textarea[data-group=objective][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.assesment ) {
            $.each(edata.assesment, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=assesment][id='+k+']').editable('setValue', v);
                $('textarea[data-group=assesment][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.planning ) {
            $.each(edata.planning, function(k,v){
              if ( k == 'kode_trans' ) {
                $('#kode_trans').val(v);
              } else if ( k == 'order_idTemp' ) {
                $('#order_idTemp').val(v);
              } else {
                
                /* fix_other */
                if ( k == 'OTHER' ) {
                  $('a[data-group=planning][id='+k+']').editable('setValue', v);
                  $('textarea[data-group=planning][name='+k+']').text(v);
                } else {
                  $('#'+k).editable('setValue', v);
                  $('textarea[name='+k+']').text(v);
                }
              }
            });
          }
        }
      }
    });

    return false;
  },

  setSOAPcontent: function(tpl, regpid=null) {

    var xtpl = eval(tpl);
    $('#outputSOAPContent').html(xtpl.innerHTML.trim());
    this.initXEditable();

    /* ambil data dari session */
    $.ajax({
      url: _PATH + '/modules/patient',
      data: {cmd: 'apiGetSessionSOAP', regpid:regpid, JWT:_JWT},
      dataType: 'JSON',
      cache: false,
      success: function(data) {
        var edata = JSON.parse(data.data);
        if ( edata ) {
          /* loop subjective */
          if ( edata.subjective ) {
            $.each(edata.subjective, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=subjective][id='+k+']').editable('setValue', v);
                $('textarea[data-group=subjective][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.objective ) {
            $.each(edata.objective, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=objective][id='+k+']').editable('setValue', v);
                $('textarea[data-group=objective][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.assesment ) {
            $.each(edata.assesment, function(k,v){
              
              /* fix_other */
              if ( k == 'OTHER' ) {
                $('a[data-group=assesment][id='+k+']').editable('setValue', v);
                $('textarea[data-group=assesment][name='+k+']').text(v);
              } else {
                $('#'+k).editable('setValue', v);
                $('textarea[name='+k+']').text(v);
              }
            });
          }

          if ( edata.planning ) {
            $.each(edata.planning, function(k,v){
              if ( k == 'kode_trans' ) {
                $('#kode_trans').val(v);
              } else if ( k == 'order_idTemp' ) {
                $('#order_idTemp').val(v);
              } else {
                
                /* fix_other */
                if ( k == 'OTHER' ) {
                  $('a[data-group=planning][id='+k+']').editable('setValue', v);
                  $('textarea[data-group=planning][name='+k+']').text(v);
                } else {
                  $('#'+k).editable('setValue', v);
                  $('textarea[name='+k+']').text(v);
                }
              }
            });
          }

          if ( edata.intruksi ) {
            $.each(edata.intruksi, function(k,v){
              $('textarea[name='+k+']').text(v);
            });
          }
        }

        // jika awal buka dan soap perawat, maka ambil keluhan utama sebagai default utama untuk subjective soap perawat
        if ( $('#tipe-soap').val()=='perawat' && $('textarea[name=subjective]').val() == '') 
        {
          $.ajax({
            url: _PATH + '/modules/patient',
            data: {cmd: 'getKeluhanUtama', JWT:_JWT, regpid:REGPID, limit:1, gcs:'t'}, 
            dataType: 'JSON',
            cache: true,
            success: function(data) {
              $('textarea[name=subjective]').text(data.data);
            }
          });
        }

        /* PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] START */
        /* Keluhan Utama SNOMED CT ditarik ulang per registrasi seperti TTV, supaya nilai yang sudah
           diinput tidak hilang dari form SOAP setelah session / temp_soap_data dibersihkan.
           Hanya diisi kalau field masih kosong agar tidak menimpa isian yang sedang dikerjakan. */
        if ( tpl == 'tplCategorizeSOAP' && $('textarea[name=CCHPI_SS]').val() == '' )
        {
          $.get(_PATH + '/modules/patient/patient_notes', {cmd: 'getKeluhanSnomedSoap', regpid: REGPID}, function(res){
            if ( !res.success || res.data.length == 0 ) return;

            var txt = '';
            $.each(res.data, function(k, v){ txt += v.data_text + '\n'; });

            $('#CCHPI_SS').editable('setValue', txt);
            $('textarea[name=CCHPI_SS]').val(txt).text(txt);
          }, 'json');
        }
        /* PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] END */
      }
    });

    if ( tpl == 'tplCategorizeSOAP' ) {
      /* ambil data vital signs dari tabel patient_vital_signs */
      $.ajax({
        url: _PATH + '/modules/patient',
        data: {cmd: 'getDataVitalSigns', JWT:_JWT, pid:PID, regpid:REGPID, limit:1, gcs:'t'},
        dataType: 'JSON',
        cache: true,
        success: function(res) {
          const { data: {ttv: [ttv], hasTTV} } = res;
          let ttvText = 'Pemeriksaan Dasar / TTV Belum Diisi';
          let textColor = 'text-danger';

          if (hasTTV) {
            let text_data = '';

            text_data += `Height/Length = ${ttv.height}, `;
            text_data += `Weight = ${ttv.weight}, `;
            text_data += `BMI = ${ttv.bmi}, \n`;
            // text_data += ttv.bmi_interpretation ? `BW Interpretation = ${ttv.bmi_interpretation}, ` : '';
            // text_data += parseInt(ttv.head_circumference) ? `Head Circumference = ${ttv.head_circumference}, ` : '';
            // text_data += parseInt(ttv.arm_circumference) ? `Arm Circumference = ${ttv.arm_circumference}, ` : '';
            // text_data += parseInt(ttv.hip_circumference) ? `Hip Circumference = ${ttv.hip_circumference}, ` : '';

            // Tanda Vital Blood Pressure
            text_data += `BP Systolic = ${ttv.bp}, `;
            // text_data += ttv.bp_interpretation ? `BP Interpretation = ${ttv.bp_interpretation}, ` : '';
            text_data += `BP Diastolic = ${ttv.bp_diastolik}, `;
            // text_data += ttv.bp_diastolik_interpretation ? `BP Interpretation = ${ttv.bp_diastolik_interpretation}, ` : '';
            // text_data += ttv.structure ? `Structure = ${ttv.structure}, ` : '';
            text_data += `MAP = ${ttv.map}, \n`; //[TID: 57187]

            // Tanda Vital Heart Rate
            text_data += `PR = ${ttv.pr}, `;
            // text_data += ttv.pr_interpretation ? `PR Interpretation = ${ttv.pr_interpretation}, ` : '';

            // Tanda Vital Respiration Rate
            text_data += `RR = ${ttv.rr}, `;
            // text_data += ttv.rr_interpretation ? `RR Interpretation = ${ttv.rr_interpretation}, ` : '';

            // Tanda Vital Body Temperature
            text_data += `Temp = ${ttv.temperature}, `;
            // text_data += ttv.temperature_interpretation ? `Temp Interpretation = ${ttv.temperature_interpretation}, ` : '';

            // Tanda Vital Oxygen Saturation
            text_data += `SpO2 = ${ttv.oxygen_saturation}, \n`;
            // text_data += ttv.oxygen_saturation_interpretation ? `OS Interpretation = ${ttv.oxygen_saturation_interpretation}, ` : '';

            text_data += parseInt(ttv.waist_circumference) ? `Waist Circumference = ${ttv.waist_circumference}, ` : '';

            text_data += ttv.gcse ? `Eye Response = ${ttv.gcse}, ` : '';
            text_data += ttv.gcsv ? `Verbal Response = ${ttv.gcsv}, ` : '';
            text_data += ttv.gcsm ? `Motoric Response = ${ttv.gcsm}, ` : '';
            text_data += ttv.gcs ? `GCS Score = ${ttv.gcs}, ` : '';
            // text_data += ttv.pain_level ? `Pain Level = ${ttv.pain_level}` : '';

						$('#CCHPI').text(ttv.keluhan_utama);
						autosize();
            $('textarea[name=VITAL]').text(text_data);

            // ttvText = 'Pemeriksaan Dasar / TTV Sudah Diisi';
            ttvText = text_data;
            textColor = '';
          }

          // $('#VITAL').editable('setValue',vsigns);
          // $('textarea[name=VITAL]').text(vsigns);
          $('#VITAL').addClass(textColor).editable('setValue', ttvText);
        }
      });

      /* ambil data img dari temp */
      $.ajax({
        url: _PATH + '/modules/patient',
        data: {cmd: 'getDataImgTemps', JWT:_JWT, regpid:REGPID},
        dataType: 'JSON',
        cache: true,
        success: function(data) {

        if(data.data==1)
        {
          $('#gambar_body_map').html("");

        } 
        else{
          //$('#gambar_body_map').html("<img src='"+data.data+"'>");
					$('#gambar_body_map').html(data.data);
        }
        
        }
      });

      /* ambil data alergi pasien */
      $.ajax({
        url: _PATH + '/modules/patient',
        data: {cmd: 'getDataAlergi', JWT:_JWT, pid:PID},
        dataType: 'JSON',
        cache: true,
        success: function(data) {

          if ( data.success ) {
            var arr_alergi = [];
            $.each(data.data, function(k,v){
              arr_alergi.push(v.data);
            });

            var v_alergi = arr_alergi.join(', ');
            /* set alergi */
            $('#ALERGI').editable('setValue',v_alergi);
            $('textarea[name=ALERGI]').text(v_alergi);
          }

        }
      });

      /* ambil data diagnosa / ICD pasien per regitrasi / per regpid*/
      $.ajax({
        url: _PATH + '/modules/patient',
        data: {cmd: 'getDataIcd', JWT:_JWT, regpid:REGPID},
        dataType: 'JSON',
        cache: true,
        success: function(data) {
          
          if ( data.success ) {
            var arr_icd = [];
            $.each(data.data, function(k,v){
              arr_icd.push(v.is_utama +' : '+ v.nama);
            });

            var v_icd = arr_icd.join('\n');
            
            $('#DIAGNOSIS').editable('setValue',v_icd);
            $('textarea[name=DIAGNOSIS]').text(v_icd);

            //PatientNotes.saveSessionSOAP(REGPID, 'assesment', 'DIAGNOSIS', v_icd);
          }

        }
      });

    }

    return false;
  },

  initEvent: function() { // begin initEvent

    var url = window.location.href;
    var aurl= url.split('#');

    var t = PatientNotes;

		$(document).off('click', 'a[id^=del_img]').on('click', 'a[id^=del_img]', function(){
      let btn_del = $(this);
      let img_id = btn_del.attr('data-img-id');

      popConfirm('Gambar akan dihapus, lanjutkan?', function(c){
        if ( c == 'Yes' ) {

          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'delImgTemp', regpid:REGPID, img_id:img_id, JWT:_JWT},
            dataType: 'JSON',
            async: false,
            success: function(d) {
              if ( d.success ) {
                $.bigBox({
                  title : 'Proses berhasil !',
                  content : 'Gambar berhasil di hapus',
                  color : "#65B065",
                  icon : "fa fa-check",
                  timeout: 3000
                });

                btn_del.parent().hide()
              } else {
                $.bigBox({
                  title : "Terdapat kesalahan",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              }
            }
          });
        }
      });
    });

    /* JAPAR: KONSEP UNTUK PINDAH DENGAN TEKAN TAB */
    $(document).on('keydown', '.editable-input > textarea', function(e){
      var current_tab_position = $(this).attr('data-tabposition');
      var next_tab_position = parseInt(current_tab_position) + 1;
      if(e.keyCode === 9) {
  
        if($('a[data-tabposition="'+next_tab_position+'"]').length > 0) { //cek bisi gaada
          $('body').click(); //Pencet keluar x-editor maksudnya teh:D
          $('a.inputSOAP[data-tabposition="'+next_tab_position+'"]').click(); //Simulasikan klik aja biar aman
        } else {
          return false; //kalo gaada mah yaudah we:(
        }
      }
    });
    /* FUNCTION OUT~ */

	/* JAPAR: FUNGSI UNTUK HAPUS SOAP PERAWAT */
  /* Ihsan: Tambahan delete SOAP Dokter */

    $(document).on('click', '.delete-ward-soap', function() {
      var href = $(this).attr('data-href');
      var tipe_soap = $(this).attr('tipe-soap') ?? 'Perawat';
      popConfirm('SOAP '+tipe_soap+' Ini Akan Dihapus, Data Yang Dihapus Tidak Dapat Dikembalikan. Lanjutkan?', function(c){
        if ( c == 'Yes' ) {
            NewWindow(href,'','width=500,height=400,menubar=yes,resizable=yes,scrollbars=no');
            return false;
        }
        });
    });
	  $(document).off('click', '#soap-tab').on('click', '#soap-tab', function ()
    {
		//	$(".copy-soap").trigger("click");
		});

		$(document).off('click', '#print-catper').on('click', '#print-catper', function ()
    {
			let all = $('#all_catper').data('current');
			popFullScreen('print.php?mod=print_patient_ops_select_diagnosa_perawat&is_print=t&pid='+PID+'&regpid='+REGPID+'&all='+all);
		});

		$(document).off('click', '.copy-soap').on('click', '.copy-soap', function ()
    {
      var param = {
        cmd: 'apiGetCopySoapLast',
        source: 'Doctor',
        regpid: REGPID,
        pid: PID
      };

      $.ajax({
        url       : _PATH + '/modules/patient/patient_notes/',
        data      : param,
        type      : 'GET', // typena bisana GET uy ga bisa POST
        dataType  : 'JSON',

        success   : function (d)
                  {
                    if ( d.success )
                    {
//											alert('sukses');
                      var data = d.data;

                      $.each(data, function (k,v)
                      {
                        if (k == 'plain')
                        {
                          /* set tipe SOAP jadi perawat */
                          $('#tipe-soap').val('perawat');
                          $('#tipe-soap').trigger('change');

                          if (v.subjective)
                          {
                            $('textarea[name=subjective]').text(v.subjective);
                            PatientNotes.saveTempdata('plain', 'subjective', v.subjective);
                          }

                          if (v.objective)
                          {
                            $('textarea[name=objective]').text(v.objective);
                            PatientNotes.saveTempdata('plain', 'objective', v.objective);
                          }

                          if (v.assesment)
                          {
                            $('textarea[name=assesment]').text(v.assesment);
                            PatientNotes.saveTempdata('plain', 'assesment', v.assesment);
                          }

                          if (v.planning)
                          {
                            $('textarea[name=planning]').text(v.planning);
                            PatientNotes.saveTempdata('plain', 'planning', v.planning);
                          }
                        }
                        else
                        {
                          $.each(v, function (x, y)
                          {
                            var set_soap_parent = true;
                            var set_soap_subparent = true;

                            // Untuk planning ga usah dicopy
                       //     if (k == 'planning') set_soap_parent = false;

                            // B: Untuk ALERGI, DIAGNOSIS, VITAL ga usah dicopy
                            if (x == 'ALERGI') set_soap_subparent = false;

                            if (x == 'DIAGNOSIS') set_soap_subparent = false;

                            if (x == 'VITAL') set_soap_subparent = false;
                            // E: Untuk ALERGI, DIAGNOSIS, VITAL ga usah dicopy

                            if (set_soap_parent && set_soap_subparent)
                            {
                              $('a[data-group=' + k + '][id=' + x + ']').editable('setValue', y);
                              $('textarea[data-group="' + k + '"][name="' + x + '"]').text(y);

                              PatientNotes.saveTempdata(k, x, $('textarea[data-group="' + k + '"][name="' + x + '"]').val());
                            }
                          });
                        }

                        autosize();
                      });

                      // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                      /* Prognosis Term ikut tersalin -> tampilkan lagi barisnya di Lainnya (ASSESMENT) */
                      PatientNotes.setPrognosisSoapLine();
                      // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
                    }else{
											alert('history soap terakhir belum ada');
										}
                  },

        cache     : false,
        async     : false,
      });
    });


    /* FUCNTION HAPUS SOAP PERAWAT, OUT~ */


    /* TOGGLE SOAP DETAIL */
    $(document).off('click', 'button[id^=toggle-note]').on('click', 'button[id^=toggle-note]', function(){
      var data_id = $(this).attr('data-id');
      let source = $(this).attr('data-source') === 'Dokter' ? 'Dokter' : 'Perawat';
      source = 'outputPatientNotes-'+source;
      $('#'+source+' #med-note-'+data_id).slideToggle('fast');
      return false;
    });

    /* REVISI SOAP BUTTON */
    
    /**
      Konsep Revisi SOAP :
      - get data SOAP berdasarkan id SOAP
      - fill data ke form SOAP
      - tampilkan data yg direvisi di block history SOAP
    **/
    
    $(document).off('click', 'button[id^=revisi-note]').on('click', 'button[id^=revisi-note]', function(){
      var data_id = $(this).attr('data-id');
      var data_source = $(this).attr('data-source');
      $('a[href="#tabSOAP"]').trigger('click');

      /* load existing data by id */
      t.setSOAPcontentEdit(data_id, data_source);

      t.vars.revisi_id = data_id;

      return false;
    });

    // B: icare_jkn
    $(document).off('click','#icare_jkn').on('click','#icare_jkn',function(){
      NewWindow("index.php?mod=webservice_jkn_v2&cmd=icare_validate&regpid="+REGPID+"&pid="+PID+"&kode_dokter="+($(this).attr('data-kode_dokter')),"icare","1200","1000","yes");
    });
    // E: icare_jkn

    $(document).off('click','#ssrme_open').on('click','#ssrme_open',function(){
      var btn = $(this);

      /* emergency dicentang: minta konfirmasi dulu */
      if ( $('#ssrme_emergency').is(':visible') && $('#ssrme_emergency').is(':checked') ) {
        $.SmartMessageBox({
          title   : "Warning",
          content : "Apakah anda yakin akan meminta SSRME emergency?",
          buttons : "[Tidak][Ya]"
        }, function (ButtonPress) {
          if (ButtonPress == "Ya") PatientNotes.openRmeNasional(btn, 1);
        });
      } else {
        PatientNotes.openRmeNasional(btn, 0);
      }
    });

    // B: rencana_kontrol
    $(document).off('click','#rencana_kontrol').on('click','#rencana_kontrol',function(){
      	var sep = $(this).attr('data-sep');
      	NewWindow("index.php?mod=vclaim_spri_nh&cmd=rencana_kontrol_add&jns_kontrol_cari=2&sep_cari="+sep+"&from=rk_pasien&{SID}", "tambah rencana kontrol", 850, 500, 'yes');
	return false;
    });
    // E: rencana_kontrol

    // B: rencana_kontrol_non_jkn
    $(document).off('click','#rencana_kontrol_non_jkn').on('click','#rencana_kontrol_non_jkn',function(){
      	var regpid = $(this).data('regpid');
      	NewWindow("index.php?mod=perjanjian_noauth&cmd=rencana_kontrol_non_jkn_add&regpid="+regpid+"&from=rk_pasien&{SID}", "tambah rencana kontrol", 850, 500, 'yes');
	      return false;
    });
    // E: rencana_kontrol_non_jkn

    /* tampilkan semua data SOAP / all data soap */
    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
    /* format Date ke dd-mm-yyyy (format input tanggal modal semua SOAP) */
    var formatDateDMY = function (dateObj) {
      var dd = ('0' + dateObj.getDate()).slice(-2);
      var mm = ('0' + (dateObj.getMonth() + 1)).slice(-2);
      return dd + '-' + mm + '-' + dateObj.getFullYear();
    };

    /* ambil SOAP sesuai rentang tanggal (server-side) lalu tampilkan di modal */
    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
    /* sembunyikan SOAP yang bukan milik petugas medis terpilih (kosong = semua petugas medis) */
    var filterSoapByMedis = function () {
      var valMedis = $('#myModal #petugas_medis').val() || '';

      $('#allDataNotes-Dokter li, #allDataNotes-Perawat li').each(function () {
        $(this).toggleClass('hidden', valMedis !== '' && String($(this).attr('data-dokter')) !== String(valMedis));
      });
    };
    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
    /* medisVal: pilihan petugas medis terakhir (dipertahankan saat modal dibuat ulang); undefined = pakai default user login */
    var loadAllDataSoap = function (startDate, endDate, medisVal) {
    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

      var tpl  = tplAllDataSoap.innerHTML.trim();
      var data = undefined;

      t.openModalLoading(tplModalLoading);

      $.ajax({
          url: _PATH + '/modules/patient/patient_notes',
          data: {cmd: 'apiGetAllDataSoap', pid:PID, start_date:startDate, end_date:endDate, JWT:_JWT},
    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END
          dataType: 'JSON',
          success: function(d) {
            if ( d.success ) {
              var fdata = d.data.replace('&quot;','``');
              data = $.parseJSON(d.data);

              /* ini cara sorting data json */
              if ( data['DataSOAP'] )
              {
                data['DataSOAP'].sort(function (a, b)
                {
                  var _a = new Date(a['diag_date'] + ' ' + a['diag_time']).getTime();
                  var _b = new Date(b['diag_date'] + ' ' + b['diag_time']).getTime();

                  // return (a['diag_time'] > b['diag_time']);
                  //return (_a < _b);
                  return _b - _a;
                });
              }

              var tplData = tplPatientNotes.innerHTML.trim();
              var html    = Mustache.render(tplData, data);

              tpl = $.parseHTML(tpl);
              var allDataNotes = $(tpl).find('#allDataNotes');

              //var nhtml = html.allReplace({'&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
              var nhtml = html.allReplace({'&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&'});

              $(allDataNotes).html(nhtml);
              $(allDataNotes).find('.more').each(function ()
              {
                var v = $(this).html();

                //var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
                var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&', 'HR =':'PR ='});

                //var x = v.replace(/\r|\n/g, '<br />');

                $(this).html(x);
              });

              $(allDataNotes).find('.button-actions-soap').remove()
              
              openModal($(tpl).html(), null, true);
              $('#myModal .modal-dialog').removeAttr('style');
              $('#myModal .modal-dialog').addClass('modal-xl');
              $('#allDataNotes').find('button[id^="toggle-note"]').hide();
              $('#allDataNotes').find('#regis_info').removeClass('hidden');
              $('#allDataNotes').children().each(function () {
                if ($(this).prop('tagName').toLowerCase() === 'div') return;
                let source = $(this).attr('soap-source') === 'Dokter' ? 'Dokter' : 'Perawat';
                $(`#allDataNotes-${source}`).append($(this).clone());
              });
              $('#allDataNotes li').hide();

              $('#myModal #start-date').attr('id', 'start-date-soap');
              $('#myModal #end-date').attr('id', 'end-date-soap');

              // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
              $('#start-date-soap').val(d.start_date);
              $('#end-date-soap').val(d.end_date);
              // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END

              if ($.fn.datepicker) {
                $('.datepicker').each(function() {
            
                  var $this = $(this),
                    dataDateFormat = $this.attr('data-dateformat') || 'dd.mm.yy';
            
                  $this.datepicker({
                    dateFormat  : dataDateFormat,
                    prevText  : '<i class="fa fa-chevron-left"></i>',
                    nextText  : '<i class="fa fa-chevron-right"></i>',
                    todayBtn  : 'linked'
                  });
                  
                  // clear memory reference
                  $this = null;
                });
              }

              // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
              // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
              /* kembalikan pilihan petugas medis sebelumnya (modal dirender ulang saat Cari, default-nya user login) */
              var $medis = $('#myModal #petugas_medis');
              if ( medisVal !== undefined ) {
                $medis.val(medisVal);
              }

              /* opsi "Semua" harus ada teksnya supaya bisa dipilih kembali (opsi kosong bawaan getMenu2 tanpa label) */
              var $optSemua = $medis.find('option[value=""]');
              if ( $optSemua.length ) {
                $optSemua.text('Semua Petugas Medis');
              } else {
                $medis.prepend('<option value="">Semua Petugas Medis</option>');
              }

              /* autocomplete petugas medis (select2, format Teramedik) */
              if ( $.fn.select2 ) {
                $medis.select2({
                  width          : '100%',
                  dropdownParent : $('#myModal')
                });

                /* class khusus agar CSS daftar pilihan tidak memengaruhi select2 lain */
                $medis.data('select2').$dropdown.addClass('soap-medis-dropdown');

                /* select2 berada di dalam <label class="input"> pembungkus form: klik padanya
                   diteruskan browser ke input pertama (Tanggal Mulai) sehingga datepicker ikut terbuka */
                $medis.next('.select2-container').on('click', function (e) {
                  e.preventDefault();
                });
              }

              filterSoapByMedis();
              // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

              if ( d.empty ) {
                $.bigBox({
                  title : "Tidak Ada Data SOAP",
                  content : "Tidak ada data SOAP pada periode " + d.start_date + " s/d " + d.end_date + ". Ubah tanggal lalu klik Cari.",
                  color : "#C79121",
                  icon : "fa fa-warning shake animated"
                });
              }
              // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END

            } else {
              $.bigBox({
                title : "Tidak Ada Data SOAP",
                content : d.msg ? d.msg : "Tidak ada data SOAP yang tersimpan pada sistem.", // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI]
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              return false;
            }
          },
          // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
          complete: function () {
            setTimeout(function () {
              t.closeModalLoading(tplModalLoading);
            }, 500);
          }
          // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END
      });

    };

    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
    /* klik "Tampilkan Semua SOAP": default 30 hari terakhir */
    $("#tabCater").off('click', '#all_soap').on('click', '#all_soap', function(){
      var endDate   = new Date();
      var startDate = new Date();
      startDate.setMonth(startDate.getMonth() - 3);

      loadAllDataSoap(formatDateDMY(startDate), formatDateDMY(endDate)); // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
    });

    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
    /* ganti petugas medis: langsung filter data yang sudah tampil */
    $(document).off('change', '#myModal #petugas_medis').on('change', '#myModal #petugas_medis', function(){
      filterSoapByMedis();
    });
    // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END
    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END

    $(document).off('click', '#print-soap').on('click', '#print-soap', function(e){
      e.preventDefault();
      var start_date = $('#start-date-soap').val();
      var end_date = $('#end-date-soap').val();
      var regpid = REGPID;
      var pid = PID;

      var check = t.checkPeriodeDate(start_date, end_date);

      if(!check) {
        return check;
      }

      var x = screen.width/2 - 1400/2; 
      var y = screen.height/2 - 800/2;

      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] START
      var petugas_medis = $('#myModal #petugas_medis').val() || '';
      // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI] END

      window.open('index5.php#m/patient/?cmd=apiGetTplPrint&filename=print_soap&pid='+pid+'&regpid='+regpid+'&start_date='+start_date+'&end_date='+end_date+'&petugas_medis='+encodeURIComponent(petugas_medis), 'print-soap', 'width=1400, height=800,left='+x+',top='+y);
    });

    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] START
    /* tombol Cari: ambil ulang data SOAP dari server sesuai rentang tanggal yang dipilih */
    $(document).off('click', '#cari-soap-modal').on('click', '#cari-soap-modal', function(e){
      e.preventDefault();

      var start_date = $('#start-date-soap').val();
      var end_date   = $('#end-date-soap').val();

      if ( !t.checkPeriodeDate(start_date, end_date) ) {
        return false;
      }

      loadAllDataSoap(start_date, end_date, $('#myModal #petugas_medis').val() || ''); // PF-250500-filter_pencarian_dokter_di_tampilan_semua_SOAP_belum_bisa_melihat_dokter_yang_lain_jika_menggunakan_user_dokter[AI]
    });
    // BG-250375-tidak_bisa_klik_tampilkan_semua_SOAP[AI] END

    /* SAVE SOAP */
    $(document).off('click', '#saveSOAP').on('click', '#saveSOAP', function(){

      var x = $('.editableform');

      if ( x.length > 0 ) {
        x.submit();
      }

      /* cek jika pasien sudah discharged */
      /*$.ajax({
        url: _PATH + '/modules/patient/patient_notes',
        data: {cmd: 'apiCekDischarge', regpid:REGPID, JWT:_JWT},
        dataType: 'JSON',
        async: false,
        success: function(d) {
          if ( d.success ) {
            if ( d.dis == 't' ) {
              $.bigBox({
                title : "Proses dibatalkan",
                content : "Kunjungan pasien telah ditutup, transaksi tidak dapat dilanjutkan.",
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              
              var _url = window.location.href;
              var _xurl = _url.replace('&tab=tabSOAP','');
              window.location.replace(_xurl + '&tab=tabSOAP');
              window.location.reload();
            }
          } else if ( d.msg == 'please_relogin' ) {
            var x = screen.width/2 - 450/2; 
            var y = screen.height/2 - 500/2; 
            window.open('login.php?mod=mainlogin&submod=yes', 'blew', 'width=450, height=400,left='+x+',top='+y);
            return false;
          } else if ( d.msg == 'permission_denied' ) {
            openModal('tplPermissionDenied');
            return false;
          }  else {
            $.bigBox({
              title : "Terdapat kesalahan data",
              content : d.msg,
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
            return false;
          }
        }
      });*/

      /* cek perubahan data SOAP */
      t.cekChecksum('saveSOAP');

      /* cek jika diagnosis jangan kosong */
      var ediag = $('#DIAGNOSIS').attr('data-emptytext');
      var vdiag = $('textarea[name=DIAGNOSIS]').val();

      var tipe  = $('#tipe-soap').val();
      var kode_trans = $('#kode_trans').val();
      var order_idTemp = $('#order_idTemp').val();
      var order_typeTemp = $('#order_typeTemp').val();
      // validasi otomatis
      var divsToHide = document.getElementsByClassName("mand");
      if (tipe == 'perawat') {
        var det_param = '';  
      }else{
        var det_param = document.getElementById('det_param').value;
      }
      for(var i = 0; i < divsToHide.length; i++){
	console.log($('#'+divsToHide[i].value).val(), document.getElementsByName(divsToHide[i].value)[0].value);
	if ( divsToHide[i].value == 'CCHPI' ) {
          var cchpi_ss = $('textarea[name=CCHPI_SS]').val();
          if ( !$.trim(cchpi_ss || '') ) cchpi_ss = $('textarea[name=CCHPI_SS]').text();
          if ( $.trim(cchpi_ss || '') != '' ) continue;
        }
        if ($('#'+divsToHide[i].value).val() == '' && document.getElementsByName(divsToHide[i].value)[0].value == '') {
          if ($(divsToHide[i]).data('id') == 'Riwayat Alergi') {
            var checkedValue = document.querySelector('.no-alergic:checked');
            if (!checkedValue) {
              $.bigBox({
                title : "Konten Mandatory Belum di isi!",
                content : "Silahkan untuk melengkapi isian dari : \n "+$(divsToHide[i]).data('id')+" Terlebih dahulu.<br>Apabila pasien tidak memiliki riwayat alergi, harap melakukan centang pada checkbox 'Tidak Ada Alergi'.",
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              return false;
            }
          }else{
            $.bigBox({
              title : "Konten Mandatory Belum di isi!",
              content : "Silahkan untuk melengkapi isian dari : \n "+$(divsToHide[i]).data('id')+' Terlebih dahulu',
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
            return false;
          }
        }else{
          if($(divsToHide[i]).data('id') == 'Tanda Vital'){
            const ttv_aft = document.getElementsByName(divsToHide[i].value)[0].value.split(',');
            for (let i = 0; i < ttv_aft.length; i++) {
              const ttv = ttv_aft[i].split('=');
              for (let r = 0; r < ttv.length; r++) {
                console.log(ttv[r]);
                if (ttv[r].trim() === '' || ttv[r] === ';') { 
                  document.getElementById('checkTTV').value += 'kosong;';
                }else{
                  document.getElementById('checkTTV').value += 'isi;';
                }
              }
            }
            const val_ttv = document.getElementById('checkTTV').value.split(';');
            console.log(val_ttv)
            let cnt_isi = 0;
            let cnt_kosong = 0;
            for (let i = 0; i < val_ttv.length; i++) {
              if (val_ttv[i] == 'isi') {
                cnt_isi++;
              }else{
                cnt_kosong++;
              }
            }
            document.getElementById('checkTTV_isi').value = cnt_isi;
            document.getElementById('checkTTV_kosong').value = cnt_kosong;
            let isi = parseInt(document.getElementById('checkTTV_isi').value)-1;
            let kosong = document.getElementById('checkTTV_kosong').value;
            if (isi < kosong || isi == kosong) {
               $.bigBox({
                title : "Konten Mandatory Belum di isi!",
                content : "Silahkan untuk melengkapi isian dari : \n "+$(divsToHide[i]).data('id')+' Terlebih dahulu',
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              document.getElementById('checkTTV').value = '';
              return false;
            }
          }
        }
      }
      // validasi otomatis

      var dokter = $('#soap_doc_id').val();

      if ( !dokter && tipe == 'dokter' ) {
        $.bigBox({
          title : "Dokter belum dipilih",
          content : "Silahkan memiih dokter untuk melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }


/*[TID: 56518]> Japar: Permintaan Pada Bagian Assesment Untuk Wajib Diisi Dari 3 Diagnosa (CASE: EDELWEISSHOSPITAL) */
      var AssementFormFilled = 0;
      if($.trim(vdiag)) {
        AssementFormFilled += 1;
        console.log("VDIAG VALUE: ("+vdiag+")");
      }
      if($('[name="DIAGNOSIS_FREETEXT"]').val() != "") {
        AssementFormFilled += 1;
        console.log("FREETEXT");
      }
      if($('[name="OTHER"][data-group="assesment"]').val() != "") {
        AssementFormFilled += 1;
        console.log("OTHER");
      }
      // console.log("AFF: "+AssementFormFilled);
      // return false;

//      if ( (vdiag == ediag || vdiag == '') && tipe == 'dokter' ) {
	if (AssementFormFilled == '0' && tipe == 'dokter' ) {
	    $.bigBox({
          title : "Diagnosis belum diinput!",
          //content : "Diagnosis / ICD belum diisi, silahkan isi terlebih dahulu untuk melanjutkan proses",
	  content : "Diagnosis Assesment Harus Diisi Salah Satu Untuk Melanjutkan Proses..",
	  color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }

      /* readback : cek jika verif dicentang, maka dokter verifikator harus diisi */
      var need_verif = $('#need_verif').is(':checked');
      var dok_verifikator = $('#dokter_verifikator').val();

      if ( need_verif && !dok_verifikator ) {
        $.bigBox({
          title : "Dokter verifikator belum dipilih!",
          content : "S O A P membutuhkan verifikasi, silakan pilih dokter verifikator",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }

      var dept_soap = $('#dept-soap').val();

      var d = {};

      d['subjective'] = {}, d['objective'] = {}, d['assesment'] = {}, d['planning'] = {}, d['intruksi'] = {};

      $('#formSOAP textarea').each(function(){
        var group = $(this).attr('data-group');
        var name = $(this).attr('name');
        var id = $(this).attr('id');
        var val = $(this).val();
        // alert(name);
        /* fix_other */
        if ( name == 'OTHER' ) {
          val = $('textarea[data-group="'+group+'"][name="OTHER"]').val();
        }

        if ( group == undefined )
          d[id] = val; /* jika menggunakan format plain text masuk kesini */
        else
          d[group][name] = val;
      });

      if ( tipe == 'perawat' ) {
        d['nurse_dept'] = dept_soap;
      }

      if ( t.vars.revisi_id ) {
        d['revisi_id'] = t.vars.revisi_id;
      }

      /* jika ada ID konsul maka masukan ke parameter untuk disimpan */
      if ( KDID > 0 ) {
        d['konsul_id'] = KDID;
      }

      /* jika ada order OK / VK */
      if ( order_idTemp ) {
        d['okvk_id'] = order_idTemp;
        d['okvk_tipe'] = order_typeTemp;
      }

      /* readback */
      if ( need_verif ) {
        d['need_verif'] = true;
        d['dok_verifikator'] = dok_verifikator;
      }
      var data = {
        cmd: 'apiSaveSOAP',
        regpid:  REGPID,
        pid:  PID, // cegah_salah
        data: d,
        kode_trans: kode_trans,
        doc_id: dokter,
        tipe: tipe
      };
      // alert($('textarea[data-group="subjective"][name="CCHPI"]').val());
      // console.log(d);
      // return false;
      // die();
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
      /* konfirmasi simpan SOAP + pilihan buat rencana kontrol (pasien BPJS rawat jalan,
         dept SEP = dept registrasi, hanya pada simpan SOAP pertama di registrasi ini) */
      var buka_rk_setelah_simpan = false;

      var popConfirmSOAP = function(cb){
        if ( $('#rk_confirm').val() == 't' && tipe == 'dokter' ) {
          $.SmartMessageBox({
            title   : 'Simpan data SOAP? Pilih tindak lanjut untuk pasien ini.',
            content : '',
            buttons : '[Simpan & Buat Rencana Kontrol][Simpan Tanpa Rencana Kontrol][Batal]'
          }, function(tombol){
            if ( tombol == 'Simpan & Buat Rencana Kontrol' ) {
              buka_rk_setelah_simpan = true;
              // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] START
              data.perlu_rk = 't';
              // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] END
              cb('Yes');
            } else if ( tombol == 'Simpan Tanpa Rencana Kontrol' ) {
              // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] START
              data.perlu_rk = 'f';
              // FT-255593-TC115626-Ticket_Medis_-_Report_Laporan_Kunjungan_Peserta[AI] END
              cb('Yes');
            } else {
              cb('No');
            }
          });
        } else {
          popConfirm('Data SOAP sudah benar? lanjutkan proses simpan?', cb);
        }
      };

      popConfirmSOAP(function(c){
      // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
        if ( c == 'Yes' ) {

          $('input').attr('disabled','disabled');
          $('button').attr('disabled','disabled');

          let resep_notes = '';
          let tot_resep_nonracikan = $('#tot_resep_nonracikan').val();
          let tot_resep_racikan = $('#tot_resep_racikan').val();
          
          if( tot_resep_nonracikan != '' && tot_resep_nonracikan !== 'undefined')
            resep_notes =`Resep dengan ${tot_resep_nonracikan} item`;

          if( tot_resep_racikan != '0' && tot_resep_racikan !== 'undefined' )
            resep_notes +=` dan ${tot_resep_racikan} racikan`;

          if(resep_notes != '')
            resep_notes += ' sudah diorder ke Farmasi';

          $.ajax({
            url: _PATH + '/modules/patient/patient_notes/',
            data: data,
	    type: 'POST',
            dataType: 'JSON',
            async: false,
            success: function(d){
            if(d.success) {

              $.bigBox({
                title : 'Proses berhasil',
                content : `SOAP berhasil disimpan. ${resep_notes}`,
                color : "#65B065",
                icon : "fa fa-check",
                timeout: 3000
              });

              // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
              /* pop up rencana kontrol dibuka setelah SOAP tersimpan.
                 jika pop up gagal dibuka, penyimpanan SOAP tidak dibatalkan */
              if ( buka_rk_setelah_simpan ) {
                try {
                  NewWindow("index.php?mod=vclaim_spri_nh&cmd=rencana_kontrol_add&jns_kontrol_cari=2&sep_cari="+$('#rk_sep').val()+"&from=rk_pasien&{SID}", "tambah rencana kontrol", 850, 500, 'yes');
                } catch (err) {
                  $.bigBox({
                    title : 'Pop up rencana kontrol gagal dibuka',
                    content : 'Data SOAP tetap tersimpan. Silakan buat rencana kontrol lewat tombol Rencana Kontrol.',
                    color : "#C79121",
                    icon : "fa fa-warning shake animated"
                  });
                }
              }
              // FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END

              const reloadPage = function(){
                  var _url = window.location.href;
                  var _xurl = _url.replace('&tab=tabCater','');
                  window.location.replace(_xurl + '&tab=tabCater');
                  window.location.reload();
              }
              
              setTimeout(reloadPage,3000);

            } else {

              if ( d.msg == 'deleted_temp_data' ) {
                openModal('tplDeletedTempData');
              } else {

                if ( d.msg == 'please_relogin' ) {
                  var x = screen.width/2 - 450/2; 
                  var y = screen.height/2 - 500/2; 
                  window.open('login.php?mod=mainlogin&submod=yes', 'blew', 'width=450, height=400,left='+x+',top='+y);
                  return false;
                } else if ( d.msg == 'permission_denied' ) {
                  openModal('tplPermissionDenied');
                  return false;
                } else if ( d.msg == 'missmatch_pid_regpid' ) { // cegah_salah
                  openModal('tplMissmatchPidRegpid');
                  return false;
                } else {
                  $.bigBox({
                    title : 'Terdapat kesalahan saat simpan SOAP',
                    content : d.msg,
                    color : "#E43C3A",
                    icon : "fa fa-warning shake animated"
                  });
                  $('input').prop('disabled', false);
                  $('button').prop('disabled', false);
                  return false;
                }

              }

              return false;
            }
          }
          });
        }
      });

      return false;
    });

    /* tab catatan perawat */
    $('#soap-content #catper-tab').off('click').on('click', function(){
      $('#addDocument').hide();
      // $('#addCatper').show();
      $('#addCatper').toggle(Boolean(IS_PERAWAT) || Boolean(IS_ADMIN));
			$('#all_catper').data('current', 'f');
			$('#all_catper').val('Tampilkan Semua Data Catatan Perawat');
      t.setCatperTab();

      if ( _interval ){
        clearInterval(_interval);
      }
      //_interval = setInterval(function(){ t.setCatperTab(); }, 30000);
    });
		$('#all_catper').off('click').on('click', function () {
			let all = $(this).data('current') == 'f' ? 't' : 'f';
			$(this).data('current', all);
			let info = all == 't' ? 'Tampilkan Catatan Perawat Registrasi Saat Ini' : 'Tampilkan Semua Data Catatan Perawat';
			$(this).val(info);
      t.setCatperTab(all);
		});

    /* tab resume medis */
    $('#soap-content #resume-tab').off('click').on('click', function(){
      // Set filter default ke Indonesia
      $('#languageFilter').val(880).trigger('change');
    });

    // Handle perubahan filter bahasa
    $('#languageFilter').on('change', function(){
      const selectedAlid = $(this).val();
      loadResumeContent(selectedAlid);
    });

    function loadResumeContent(alid) {
      t.setResumeTab();
      
      if (_interval) clearInterval(_interval);
      _interval = setInterval(() => t.setResumeTab(), 30000);

	    const url = _PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid=' + PID +
    '&regnum=' + REGNUM + '&regpid=' + REGPID + '&alid=' + alid + '&only_form_askep=1&caller=resume';

  $.get(url, function(raw) {
    console.log('=== RAW RESPONSE ===', raw);

    $(raw).find('script').addBack('script').each(function(i) {
      console.log('--- SCRIPT BLOCK #' + i + ' ---');
      console.log(this.innerHTML || this.text || this.textContent);
    });
  });

$('#tabResume .resume-content').load(
  _PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid=' + PID +
  '&regnum=&regpid=' + REGPID + '&alid=' + alid + '&only_form_askep=1&caller=resume',
  function(res, stat, xhr) {
    // Eksekusi semua script di dalam hasil load
    $(this).find("script").each(function(){
      $.globalEval(this.text || this.textContent || this.innerHTML || '');
    });
  }
);


    }

    // Update fungsi setResumeTab untuk menggunakan alid dari filter
    function setResumeTab() {
      const currentAlid = $('#languageFilter').val();
      loadResumeContent(currentAlid);
    }

// $('#soap-content #resume-tab').off('click').on('click', function(){
      //var setAlidnya = 5;
      //if(stp_st == 't'){
	      //setAlidnya = 880;
      //}
	    //console.log(setAlidnya);
      //t.setResumeTab();

      //if ( _interval ){
        //clearInterval(_interval);
      //}
      //_interval = setInterval(function(){ t.setResumeTab(); }, 30000);

      //$('#tabResume .resume-content').load(_PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid='+PID+'&regnum=&regpid='+REGPID+'&alid='+setAlidnya+'&only_form_askep=1&caller=resume', function(res, stat, xhr){});
    //});

    $('#soap-content #satusehat-tab').off('click').on('click', function(){
      
      t.setSatusehatTab();

      if ( _interval ){
        clearInterval(_interval);
      }
      _interval = setInterval(function(){ t.setSatusehatTab(); }, 30000);

      $('#tabSatusehat .satusehat-content').load(_PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid='+PID+'&regnum=&regpid='+REGPID+'&kode_askep_satusehat=FSMIX00028&only_form_askep=1&caller=resume', {}, (res, stat, xhr) => {});
    });


    /* tab Form MPP */
    $('#soap-content #mpp-tab').off('click').on('click', function() {
      console.log('mpp-tab');
      t.setupMPP();

      if ( _interval ){
        clearInterval(_interval);
      }
    });

    /* tab Resume MPP */
    $('#soap-content #resumempp-tab').off('click').on('click', function() {
      console.log('resumempp-tab');
      t.setupResumeMPP();

      if ( _interval ){
        clearInterval(_interval);
      }
    });

    // FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] START
    /* View Imunisasi — buka popup viewAskepForm */
    $(document).off('click', '#btnViewDocImunisasi').on('click', '#btnViewDocImunisasi', function(){
	 var url = $(this).attr('data-url'),
        is_scan = $(this).attr('data-scan'),
        is_old_templates = $(this).attr('data-old_templates');
        t.prnDocument(is_scan, is_old_templates, url);
    });

    /* Print Imunisasi — buka popup printAskepForm */
    $(document).off('click', '#btnPrnDocImunisasi').on('click', '#btnPrnDocImunisasi', function(){
      var url = $(this).attr('data-url');
      var w = window.parent.screen.width, h = window.parent.screen.height;
      var jendela = window.open('', 'prnImunisasi', 'menubar=no,resizable=yes,scrollbars=yes,width='+(w-15)+',height='+(h-60));
      jendela.location.replace(url);
      jendela.moveTo(0, 0);
      if (parseInt(navigator.appVersion) >= 4) jendela.window.focus();
    });

    /* tab Imunisasi */
    $('#soap-content #imunisasi-tab').off('click').on('click', function(){
      t.setImunisasiTab();

      if (_interval) {
        clearInterval(_interval);
      }
      _interval = setInterval(function(){ t.setImunisasiTab(); }, 30000);

      $('#tabImunisasi .imunisasi-content').load(
        _PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid='+PID+'&regnum=&regpid='+REGPID+'&alid=890&only_form_askep=1&caller=resume',
        {}, function(res, stat, xhr) {}
      );
    });
    // FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] END

    // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
    /* tab Episode of Care */
    $('#soap-content #eoc-tab').off('click').on('click', function(){
      t.setEpisodeOfCareTab();

      if (_interval) {
        clearInterval(_interval);
      }
    });

    /* toggle jenis EOC */
    $(document).off('change', 'input[name="eoctab_include"]').on('change', 'input[name="eoctab_include"]', function(){
      if ( $(this).val() === 't' ) {
        $('#sec_eoctab_jenis').show();
        $('#sec_eoctab_new').show();
      } else {
        $('#sec_eoctab_jenis').hide();
        $('#sec_eoctab_new').hide();
        $('input[name="eoctab_is_new"][value="f"]').prop('checked', true);
        $('#eoctab_warning_new').hide();
        $('#sec_eoctab_alasan').hide();
        $('#eoctab_alasan').val('');
        $('#eoctab_timeline_container').hide();
        $('#eoctab_timeline_placeholder').show();
      }
    });

    /* fetch timeline saat jenis EOC berubah */
    $(document).off('change', '#eoctab_jenis').on('change', '#eoctab_jenis', function(){
      var jenis = $(this).val();
      if (jenis) {
        t.getEpisodeOfCareTabTimeline(REGPID, jenis);
      } else {
        $('#eoctab_timeline_container').hide();
        $('#eoctab_timeline_placeholder').show();
      }
    });

    /* warning saat pilih episode baru */
    $(document).off('change', 'input[name="eoctab_is_new"]').on('change', 'input[name="eoctab_is_new"]', function(){
      if ($(this).val() === 't') {
        $('#eoctab_warning_new').show();
        $('#sec_eoctab_alasan').show();
      } else {
        $('#eoctab_warning_new').hide();
        $('#sec_eoctab_alasan').hide();
        $('#eoctab_alasan').val('');
      }
    });

    /* submit episode of care */
    $(document).off('click', '#submit_formEpisodeOfCareTab').on('click', '#submit_formEpisodeOfCareTab', function(){
      var include = $('input[name="eoctab_include"]:checked').val();
      var jenis   = $('#eoctab_jenis').val();
      var is_new  = $('input[name="eoctab_is_new"]:checked').val() || 'f';
      var alasan  = $('#eoctab_alasan').val() || '';

      if (include === $('#eoctab_initial_include').val() && jenis == $('#eoctab_initial_jenis').val() && is_new === $('#eoctab_initial_is_new').val()) {
        return false;
      }

      if ( include === 't' ) {
        if ( !jenis ) {
          $.bigBox({
            title   : 'Pilih Jenis',
            content : 'Silakan pilih jenis episode perawatan terlebih dahulu',
            color   : '#E43C3A',
            icon    : 'fa fa-warning shake animated'
          });
          return false;
        }
        t.saveEpisodeOfCareTab(jenis, is_new, alasan);
      } else {
        t.removeEpisodeOfCareTab();
      }
      return false;
    });
    // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END

    /* hapus catatan perawat */
    $(document).off('click', '#delCatper').on('click', '#delCatper', function(){
      var id = $(this).attr('data-id');
      popConfirm('Data catatan akan dihapus dan tidak dapat dikembalikan, lanjutkan proses?', function(confirm){
        if ( confirm == 'Yes' ) {
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiDeleteCatper', id:id, JWT:_JWT},
            dataType: 'JSON',
            success: function(d) {
              if ( d.success ) {
								$('#all_catper').data('current', 'f');
								$('#all_catper').val('Tampilkan Semua Data Catatan Perawat');
                t.setCatperTab();
							}
            }
          });
        }
      });
    });

    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
    /* klik simpan SBAR -> buka popup Review SBAR dulu, belum simpan ke DB */
    $('#saveSBAR').off('click').on('click', function(){
      var situation = $('#sbar_situation').val();
      var background = $('#sbar_background').val();
      var assesment = $('#sbar_assesment').val();
      var recommendation = $('#sbar_recommendation').val();

      if ( situation == '' || background == '' || assesment == '' || recommendation == '' ) {
        $.bigBox({title: 'Warning', content: 'Situation, Background, Assesment, dan Recommendation wajib diisi', color: '#E43C3A', icon: 'fa fa-warning shake animated'});
        return false;
      }

      openModal('tplReviewSBAR');

      $('#ringkasan_situation').text(situation);
      $('#ringkasan_background').text(background);
      $('#ringkasan_assesment').text(assesment);
      $('#ringkasan_recommendation').text(recommendation);

      $('input[name=need_verif][value=t]').prop('checked', true);
      $('input[name=sudah_baca_ulang][value=f]').prop('checked', true);

      /* select2 wajib di-init setelah modal selesai animasi/tampil penuh, kalau tidak lebar containernya kehitung 0 */
      $('#myModal').one('shown.bs.modal', function(){
        $('#verifikator_id').select2({ dropdownParent: $('#myModal') });
        $('#verifikator_id').val(DOC_DPJP_ID).trigger('change');
      });
    });

    /* tombol di dalam tplReviewSBAR baru ada di DOM setelah openModal() dipanggil -> wajib delegated binding */
    $(document).off('click', '#batalReviewSBAR').on('click', '#batalReviewSBAR', function(){
      $('#myModal').modal('hide');
    });

    $(document).off('click', '#simpanReviewSBAR').on('click', '#simpanReviewSBAR', function(){
      var situation = $('#sbar_situation').val()
      var background = $('#sbar_background').val()
      var assesment = $('#sbar_assesment').val()
      var recommendation = $('#sbar_recommendation').val()
      var need_verif = $('input[name=need_verif]:checked').val()
      var verifikator_id = $('#verifikator_id').val()
      var cara_pemberian_instruksi = $('#cara_pemberian_instruksi').val()
      var sudah_baca_ulang = $('input[name=sudah_baca_ulang]:checked').val()

      var data = {
        cmd: 'apiSaveSBAR',
        regpid: REGPID,
        situation: situation,
        background: background,
        assesment: assesment,
        recommendation: recommendation,
        need_verif: need_verif,
        verifikator_id: verifikator_id,
        cara_pemberian_instruksi: cara_pemberian_instruksi,
        sudah_baca_ulang: sudah_baca_ulang
      };

      $.ajax({
        url: _PATH + '/modules/patient/patient_notes',
        data: data,
        dataType: 'JSON',
        success: function(d) {
          if ( d.success ) {
            $('#myModal').modal('hide');
            $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000});
            setTimeout(reloadToTabCater, 3000);
          } else {
            $.bigBox({
              title : "Terdapat kesalahan",
              content : d.msg,
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
            return false;
          }
        }
      });
    });

    /* reload halaman ke tab Catatan Terintegrasi, pola sama seperti simpan SOAP */
    function reloadToTabCater(){
      var _url = window.location.href;
      var _xurl = _url.replace('&tab=tabCater','');
      window.location.replace(_xurl + '&tab=tabCater');
      window.location.reload();
    }

    /* hapus SBAR (dari card di Catatan Terintegrasi) */
    $(document).off('click', '.delete-sbar').on('click', '.delete-sbar', function(){
      var id = $(this).attr('data-id');
      popConfirm('Data SBAR Ini Akan Dihapus, Data Yang Dihapus Tidak Dapat Dikembalikan. Lanjutkan?', function(c){
        if ( c == 'Yes' ) {
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiDeleteSBAR', id: id, JWT: _JWT},
            dataType: 'JSON',
            success: function(d){
              if ( d.success ) {
                $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000});
                setTimeout(reloadToTabCater, 3000);
              } else {
                $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated'});
              }
            }
          });
        }
      });
    });

    /* centang manual TBAK "Baca Ulang" di Catatan Terintegrasi */
    $(document).off('click', '.tbak-baca-ulang').on('click', '.tbak-baca-ulang', function(){
      var $cb = $(this);
      var id = $cb.attr('data-id');
      if ( !$cb.is(':checked') ) return false;

      $cb.prop('checked', false);
      $.SmartMessageBox({
        title: 'Anda akan melakukan TBAK baca?',
        content: 'Lanjutkan Proses?',
        buttons: '[Batal][Lanjutkan]'
      }, function(ButtonPress){
        if ( ButtonPress == 'Lanjutkan' ) {
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiTbakBacaUlangSBAR', id: id, JWT: _JWT},
            dataType: 'JSON',
            success: function(d){
              if ( d.success ) {
                reloadToTabCater();
              } else {
                $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated'});
              }
            }
          });
        }
      });
    });

    /* centang TBAK "Konfirmasi / Verifikasi" -> hanya dokter Verifikator */
    $(document).off('click', '.tbak-konfirmasi').on('click', '.tbak-konfirmasi', function(){
      var $cb = $(this);
      var id = $cb.attr('data-id');
      if ( !$cb.is(':checked') ) return false;

      $cb.prop('checked', false);

      // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI]: blocking - tidak bisa Verifikasi sebelum TBAK "Baca ulang dan Konfirmasi" dilakukan
      var $bacaUlang = $('.tbak-baca-ulang[data-id="'+id+'"]');
      if ( !$bacaUlang.is(':checked') ) {
        $.bigBox({title: 'Warning', content: 'TBAK "Baca ulang dan Konfirmasi" harus dilakukan terlebih dahulu sebelum Verifikasi', color: '#E43C3A', icon: 'fa fa-warning shake animated'});
        return false;
      }

      $.SmartMessageBox({
        title: 'Verifikasi SBAR',
        content: 'Pilih aksi yang akan dilakukan',
        buttons: '[Tutup][Revisi][Verifikasi]'
      }, function(ButtonPress){
        if ( ButtonPress == 'Verifikasi' ) {
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiVerifikasiSBAR', id: id, JWT: _JWT},
            dataType: 'JSON',
            success: function(d){
              if ( d.success ) {
                $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000});
                setTimeout(reloadToTabCater, 3000);
              } else {
                $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated'});
              }
            }
          });
        } else if ( ButtonPress == 'Revisi' ) {
          /* SmartMessageBox belum full ketutup di frame yg sama -> tunda dikit biar modal baru tidak ketiban backdrop lama */
          setTimeout(function(){
            openModal('tplRevisiSBAR');
            $('#revisi_sbarid').val(id);
            $('#revisi_catatan').val('');
          }, 400);
        }
      });
    });

    /* tombol Simpan di popup Revisi SBAR -> pola ajax disamakan dengan apiSaveSBAR */
    $(document).off('click', '#simpanRevisiSBAR').on('click', '#simpanRevisiSBAR', function(){
      var id = $('#revisi_sbarid').val();
      var catatan = $('#revisi_catatan').val();

      if ( catatan == '' ) {
        $.bigBox({title: 'Warning', content: 'Catatan revisi tidak boleh kosong', color: '#E43C3A', icon: 'fa fa-warning shake animated'});
        return false;
      }

      var data = {
        cmd: 'apiRevisiSBAR',
        id: id,
        catatan: catatan
      };

      $.ajax({
        url: _PATH + '/modules/patient/patient_notes',
        data: data,
        dataType: 'JSON',
        success: function(d) {
          if ( d.success ) {
            $('#myModal').modal('hide');
            $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000});
            setTimeout(reloadToTabCater, 3000);
          } else {
            $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated'});
          }
        }
      });
    });
    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

		//B: revisi dan log revisi catatan perawat
		$(document).off('click', '#revCatper').on('click', '#revCatper', function () {
      var id = $(this).attr('data-id');
			popFullScreen2('index.php?mod=patient_ops_select_diagnosa_perawat_nh&from=newsoap&regpid='+REGPID+'&pid='+PID+'&odid='+id);
		});
		$(document).off('click', '#logCatper').on('click', '#logCatper', function () {
      var id = $(this).attr('data-id');
			popFullScreen2('index.php?mod=patient_ops&cmd=log_diagnosa_perawat&regpid='+REGPID+'&pid='+PID+'&odid='+id);
		});
		//E: revisi dan log revisi catatan perawat

    /* click add catatan perawat */
    $('#addCatper').off('click').on('click', function(){
			$('#all_catper').data('current', 'f');
			$('#all_catper').val('Tampilkan Semua Data Catatan Perawat');
			t.setCatperTab();
      child_window = window.open('index.php?mod=patient_ops_select_diagnosa_perawat_nh&from=newsoap&regpid='+REGPID+'&pid='+PID, '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
      child_window.onunload = function(){ ClearCache(); };
    });

    /* add prescription */
    $(document).off('click', '.r-addPrescription').on('click', '.r-addPrescription', function(){
      var id_resep         = $('input[id=kode_trans]').val();
      var id_resep_homeMed = $('input[id=kode_trans_homeMed]').val();
      var id_link          =  $(this).attr('id');
      var checksum         = $('#checksum').val();
    //child_window = window.open('index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&tipe_dose=single_dose&regpid='+REGPID+'&pid='+PID+'&id_resep='+id_resep+'&from=newsoap', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
      if ( INP == 't' && id_link == 'udd' )
        child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=1&is_udd=t&regpid='+REGPID+'&pid='+PID+'&id_resep='+id_resep+'&from=newsoap&checksum='+checksum, '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
      else if ( INP == 't' && id_link == 'homeMed' )
        child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=3&regpid='+REGPID+'&pid='+PID+'&id_resep='+id_resep_homeMed+'&from=newsoap&checksum='+checksum, '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
      else  
        child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&regpid='+REGPID+'&pid='+PID+'&id_resep='+id_resep+'&type_data=2&from=newsoap&checksum='+checksum, '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
      child_window.onunload = function() { ClearCache(); }
    });

    /* S : event saat ada temp data soap lanjutkan atau hapus */
    $(document).off('click', '#hapusDataTemp').on('click', '#hapusDataTemp', function(){
      $.ajax({
        url     : _PATH+'/modules/patient/patient_notes/',
        data    : {cmd: 'apiDeleteTempData', regpid: REGPID},
        type    : 'GET', // typena bisana GET uy ga bisa POST
        dataType: 'JSON',
        success : function(d) {
          if (d.success) {
            closeModal();
            $.bigBox({
              title : 'Proses berhasil !',
              content : 'Data temporary berhasil di hapus',
              color : "#65B065",
              icon : "fa fa-check",
              timeout: 3000
            });

            var _url = window.location.href;
            var _xurl = _url.replace('&tab=tabSOAP','');
            window.location.replace(_xurl + '&tab=tabSOAP');
            window.location.reload();

          } else {
            $.bigBox({
              title : "Terdapat kesalahan",
              content : d.msg,
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
            return false;
          }
        }
      });
    });

    $(document).off('click', '#lanjutkanDataTemp').on('click', '#lanjutkanDataTemp', function(){
      t.setSoapValue();
      $('input').prop('disabled',false);
      $('button').prop('disabled',false);
      closeModal();
    });
    /* E : event saat ada temp data soap lanjutkan atau hapus */

    /* event saat soap tab di klik */
    $('#soap-content #soap-tab').off('click').on('click', function(){
      $('#addDocument').hide();
      $('#addCatper').hide();

      /*if(_ISBILL == 't')
      {
        $('#blockedSOAP').removeClass("hidden");
        $("#comboDokSOAP").hide();
        $("#footerSOAP").hide();
      }
      else*/ if ( IS_DOKTER == '1' && DOC_DEPT == '0' )
      {
        $('#undeptDoctor').removeClass("hidden");
        $("#comboDokSOAP").hide();
        $("#footerSOAP").hide();
      }
      else
      {

        /* cek apakah logged user mempunyai temporary data */
        var param = {
          cmd: 'apiGetTempData',
          regpid: REGPID,
          pid: PID
        };

        $.ajax({
          url     : _PATH+'/modules/patient/patient_notes/',
          data    : param,
          type    : 'GET', // typena bisana GET uy ga bisa POST
          dataType: 'JSON',
          success : function(d) {
	    console.log(d,'wkwkwk');
            /* FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START:
               draft grup 'plain' hanya dipakai SOAP Perawat. Untuk dokter/admin draft itu
               diabaikan di setSoapValue(), jadi popup-nya jangan dimunculkan kalau isinya
               cuma draft 'plain' -> tombol "Lanjutkan" tidak akan melakukan apa pun. */
            var grup_temp = d.data ? Object.keys(d.data) : [];

            if ( IS_ADMIN || !IS_PERAWAT ) {
              grup_temp = grup_temp.filter(function(g){ return g != 'plain'; });
            }

            if (grup_temp.length > 0) {
              openModal('tplWarningTempData');
            /* FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END */
            } else {
	      if(TIDAK_ADA_ALERGI == 't'){
           	$('.no-alergic').trigger('click');
              }
	    }
          }
        });

        $('#blockedSOAP').addClass("hidden");
        $('#undeptDoctor').addClass("hidden");

        if ( !IS_ADMIN && IS_PERAWAT ) { /* jika perawat masuk kesini */
          t.setSOAPcontent('tplPlainSOAP', REGPID);
          var deptnya = document.getElementById('dept-soap').value;
          // alert(deptnya);
	  if(deptnya == 'gizi'){
          document.getElementById("subjective_text").innerHTML = 'ASSESMEN' ;
          document.getElementById("objective_text").innerHTML = 'DIAGNOSIS' ;
          document.getElementById("assesment_text").innerHTML = 'INTERVENSI' ;
          document.getElementById("planing_text").innerHTML = 'MONITORING' ;
          document.getElementById("intruksi_text").innerHTML = 'EVALUASI' ;
	
					document.getElementById("diag_text_a").innerHTML = 'Diagnosa Gizi' ;
					document.getElementById("diag_text_p").innerHTML = 'Diagnosa Gizi' ;
	  }

          $('.perawat-konten').show();
          $('.dokter-konten').hide();

          /* set tipe SOAP nya ke perawat */
          $('#tipe-soap').val('perawat');
          $('.content-tipe-soap').addClass('hidden');

          /* myTask : soap perawat dept */
          /*if ( INP != 't' ){
            $('.nurse_dept_disp').addClass('hidden');
          }*/

          /* readback : set need verif TRUE */
          $('#need_verif').prop('checked', true);
          $('#need_verif').trigger('change');
        }
        else if ( !IS_ADMIN && IS_DOKTER ) /* jika dokter kesini */
        { 
          t.setSOAPcontent('tplCategorizeSOAP', REGPID);
          $('.perawat-konten').hide();
          $('.dokter-konten').show();

          /* set tipe SOAP nya ke dokter */
          $('#tipe-soap').val('dokter');
          $('.content-tipe-soap').addClass('hidden');

          /* readback */
          var cek_verif = '{CHECKED_NEED_VERIF}';
          console.log(CHECKED_NEED_VERIF);
          if(INP =='t'){
              if ( CHECKED_NEED_VERIF ) {
                $('#need_verif').prop('checked', true);
                $('#need_verif').trigger('change');
              }  
          }
          else{
              $('#need_verif').prop('checked', false);
              $('#need_verif').trigger('change');
          }
          
        }
        else /* ini admin */
        { 
          t.setSOAPcontent('tplCategorizeSOAP', REGPID);
          $('#tipe-soap').val('dokter');
          $('.perawat-konten').hide();
          $('.dokter-konten').show();
        }

        if ( INP == 't' ) {
          $('#div-homeMed').removeClass('hidden');
        //  $('.tab-content').find('.r-annotations').addClass('hidden');
        }

        $('.scrolling-tabs').scrollingTabs();
      }
    });

    /* event saat tab catatan terintegrasi click*/
    $('#soap-content #cater-tab').off('click').on('click', function(){
      $('#addDocument').hide();
      $('#addCatper').hide();
      $('[rel=tooltip]').tooltip();
      if(USE_KONSOL == 't'){
	currentPage = 1;
        limit = LIMIT_HANYA_SITE_INI;
        getDataCppt('f', currentPage, limit);
      }else{
        t.loadData();
      }
    });

    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
    /* event saat tab SBAR click - tab ini murni form input, riwayat SBAR tampil di Catatan Terintegrasi */
    $('#soap-content #sbar-tab').off('click').on('click', function(){
      $('#addDocument').hide();
      $('#addCatper').hide();
    });
    // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

    /* event ketika tab assesment click */
    $('#soap-content #assesment-tab').off('click').on('click', function(){
      $('#addDocument').show();
      $('#addCatper').hide();
      t.getData();
    });

    /* add document */
    $('#addDocument').off('click').on('click', function(){
      openModal('tplAddDocument');
      t.getDataDocument();
      $('#myModal .modal-dialog').addClass('modal-xl');
    });

    /* pilih document */
    $(document).off('click', 'a#choseDoc').on('click', 'a#choseDoc', function(){
      var url = $(this).attr('data-url'),
        is_scan = $(this).attr('data-scan'),
        is_old_templates = $(this).attr('data-old_templates');
      t.getLinkDocument(is_scan, is_old_templates, url);
    });

    /* event ketika tipe soap berubah */
    $(document).off('change', '#tipe-soap').on('change', '#tipe-soap', function(){
      var v = $(this).val();

      /* hapus data session jika format berubah */
      t.clearSessionSOAP();
      if ( v == 'perawat' ) {
        t.setSOAPcontent('tplPlainSOAP', REGPID);
        $('.perawat-konten').show();
        $('.dokter-konten').hide();

        /* myTask : soap perawat dept */
        /*if ( INP != 't' ){
          $('.nurse_dept_disp').addClass('hidden');
        }*/
      } else if ( v == 'dokter' ) {
        t.setSOAPcontent('tplCategorizeSOAP', REGPID);
        $('.perawat-konten').hide();
        $('.dokter-konten').show();
      }
      
    });

    /* USE PLAIN FORMAT */
    $('#contentSOAP').off('click','#use_plain').on('click', '#use_plain', function(){
      var e = this;
      var c = this.checked;
      var regpid = $(this).attr('data-regpid');
      popConfirm('Perubahan format akan menghilangkan data sementara yg sudah diinput, lanjutkan?', function(confirm){
        if ( confirm == 'Yes' ) {

          /* hapus data session jika format berubah */
          t.clearSessionSOAP();

          if ( c )
            t.setSOAPcontent('tplPlainSOAP', regpid);
          else
            t.setSOAPcontent('tplCategorizeSOAP', regpid);
        } else {
          if ( c ) {
            $(e).prop('checked',false);
          } else {
            $(e).prop('checked',true);
          }
          return false;
        }
      });
    });

    /* click tab soap history */
    $(document).off('click', '#soap-history').on('click', '#soap-history', function(){
      t.getListTanggalSoap();
    });

    /* click tanggal soap history */
    $(document).off('click', '.list-tanggal .tgl-soap').on('click', '.list-tanggal .tgl-soap', function(){
      var id    = $(this).attr('data-id');
      var title = $(this).attr('title');
      t.getSoapHistory(id, title);
    });

    /* vital sign modal */
    $(document).off('click', '#VITAL, .r-vitalSigns').on('click', '#VITAL, .r-vitalSigns', function(){
      // Harcode, Khusus RANAP & IGD Ada CGS & Plaing Level
      var with_gcs = DEPT == 5 || DEPT == 18 ? 't' : 'f';

      var ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&regpid='+REGPID+'&from=soap&gcs='+with_gcs, function(res, stat, xhr){});
      openModal(ctn, null, true);
      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xl');
    });

		$(document).off('click', '#REFRAKSI').on('click', '#REFRAKSI', function ()
    {
      var ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_status_refraksi_form&regpid=' + REGPID + '&from=soap', function (res, stat, xhr){});

      openModal(ctn, null, true);

      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xl');
    });

    $(document).off('click', '#input-status-refraksi').on('click', '#input-status-refraksi', function ()
    {
      insertToPatientStatusRefraksi($('textarea[name=REFRAKSI]'), true);

      var txt = $('textarea[name=REFRAKSI]').text();

      $('#REFRAKSI').editable('setValue', txt);
    });

		$(document).off('click', '.r-refraksiNurse').on('click', '.r-refraksiNurse', function(){
        var ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_status_refraksi_form_perawat&regpid=' + REGPID + '&from=soap', function (res, stat, xhr){});

      openModal(ctn, null, true);
      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xl');
    });

    $(document).off('click', '#input-status-refraksi-nurse').on('click', '#input-status-refraksi-nurse', function ()
    {
      insertToPatientStatusRefraksiNurse($('textarea[name=objective]'), true);

//      var txt = $('textarea[name=objective]').text();

 //     $('#REFRAKSI').editable('setValue', txt);
    });

    /* vital sign modal */
    $(document).off('click', '.r-vitalSignsNurse').on('click', '.r-vitalSignsNurse', function(){
      // Harcode, Khusus RANAP & IGD Ada CGS & Plaing Level
      var with_gcs = DEPT == 5 || DEPT == 18 ? 't' : 'f';

      var ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&regpid='+REGPID+'&from=soap&soap_nurse=yes&gcs='+with_gcs, function(res, stat, xhr){});
      openModal(ctn, null, true);
      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xl');
    });

    /* input vital sign */
    $(document).off('click', '#inputTtv').on('click', '#inputTtv', function(){
      let bp = $('#bp').val();
      let bp_diastolik = $('#bp_diastolik').val();
      let map = $('#map').val();
      let weight = $('#weight').val();
      let height = $('#height').val();
      let bmi = $('#bmi').val();
      let rr = $('#rr').val();
      let pr = $('#pr').val();
      let temperature = $('#temperature').val();

			// _AGES < 11 tensi tidak usah diisi
			let tensi = (_AGES < 11) ? false : !temperature;
			if ( !weight || !height || !bmi || !bp || !bp_diastolik || !rr || !pr || !map || tensi ) {
				$.bigBox({
					title : "Isian belum lengkap",
					content : "Isian belum terisi semua, silakan lengkapi semua inputan yg tersedia untuk melanjutkan proses",
					color : "#E43C3A",
					icon : "fa fa-warning shake animated"
				});
				return false;
			} else {
				if($('#soap_nurse').val() == 'yes'){
					insertToPatientVitalSigns($('textarea[name=objective]'), true);
					// var txt = $('textarea[name=objective]').text();
					// $('#objective').editable('setValue',txt);
				}else{
					insertToPatientVitalSigns($('textarea[name=VITAL]'), true);
					var txt = $('textarea[name=VITAL]').text();
					// $('#VITAL').editable('setValue',txt);
					// $('#VITAL').removeClass('text-danger').editable('setValue', 'Pemeriksaan Dasar / TTV Sudah Diisi');
					$('#VITAL').removeClass('text-danger').editable('setValue', txt);
				}
			}

    });

/*=================================================================================================== SETUP KONSUL =============================================*/
  $(document).off('click', '#KONSUL').on('click', '#KONSUL', function(){

    $(this).editable('toggle');

    /* ambil form html konsulnya */

    var is_jamin = $(this).attr('data-ifirm');

    //if( is_jamin == 0 ) {
      var ctn = undefined;
      if ( INP == 't' ) {
        ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_konsul_form_ranap&from=soap&regpid='+REGPID, function(res, stat, xhr){
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();
                var icd_ft = $('textarea[name=DIAGNOSIS_FREETEXT]').val().trim();

                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {
                  $('#diagnosa_perujuk').text(icd);
                } 

                if(icd_ft.trim() != '' ) {
                  $('#diagnosa_ft').text(icd_ft);
                }

              });
      } else if(DEPT == 18){
        ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_konsul_form_igd&from=soap&regpid='+REGPID, function(res, stat, xhr){
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();
                var icd_ft = $('textarea[name=DIAGNOSIS_FREETEXT]').val().trim();

                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {
                  $('#diagnosa_perujuk').text(icd);
                } 
                
                if(icd_ft.trim() != '' ) {
                  $('#diagnosa_ft').text(icd_ft);
                }

              });
      } else {
        ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_konsul_form&from=soap&regpid='+REGPID, function(res, stat, xhr){
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();
                var icd_ft = $('textarea[name=DIAGNOSIS_FREETEXT]').val().trim();

                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {
                  $('#diagnosa_perujuk').text(icd);
                }
                
                if(icd_ft.trim() != '' ) {
                  $('#diagnosa_ft').text(icd_ft);
                }

              });
      }
      
      openModal(ctn, null, true);
      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-lg');
    //} else {
    //  alert('Pasien Jaminan Tidak Bisa Melakukan Konsul Internal');
    //  return false;
    //}

  });

  $(document).off('click', '#inputKonsul').on('click', '#inputKonsul', function(){

    if ( INP == 't' || DEPT == 18 ) {
      var tipe = $('#jenis-konsul').val();
      var dsid = $('#konsul_dsid').val();
      var diag = $('#diagnosa_perujuk').val();
      var diag_ft = $('#diagnosa_ft').val();
      var cttn = $('#catatan').val();
      

      if(tipe == 'alih_rawat'){
        if ( tipe == '' || tgl == '' || dsid == '' || diag == '' || cttn == '') {
        $.bigBox({
          title : "Isian belum lengkap",
          content : "Isian belum terisi semua, silakan lengkapi semua inputan yg tersedia untuk melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
        }
      }else{
        if ( tipe == '' || tgl == '' || dsid == '' || diag == '' ) {
        $.bigBox({
          title : "Isian belum lengkap",
          content : "Isian belum terisi semua, silakan lengkapi semua inputan yg tersedia untuk melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
        }
      }

      var data = {
        cmd: 'apiSaveKonsulTemp',
        regpid: REGPID,
        tipe_regis: tipe,
        konsul_dsid: dsid,
        diagnosa_perujuk: diag,
        diagnosa_ft: diag_ft,
        catatan: cttn,
        inp: 't'
      };
    } else {
      var tipe = $('#jenis_pelayanan:checked').val();
      var tgl  = $('#tgl_konsul').val();
      var dsid = $('#konsul_dsid').val();
      var diag = $('#diagnosa_perujuk').val();
      var diag_ft = $('#diagnosa_ft').val();
      var cttn = $('#catatan').val();
      var is_rujuk = $('#tipe_konsul').is(':checked');

      if ( tipe == '' || tgl == '' || dsid == '' || diag == '' ) {
        $.bigBox({
          title : "Isian belum lengkap",
          content : "Isian belum terisi semua, silakan lengkapi semua inputan yg tersedia untuk melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }

      var data = {
        cmd: 'apiSaveKonsulTemp',
        regpid: REGPID,
        tipe_regis: tipe,
        tgl_konsul: tgl,
        konsul_dsid: dsid,
        diagnosa_perujuk: diag,
        diagnosa_ft: diag_ft,
        catatan: cttn,
        is_rujuk: is_rujuk
      };
    }

    $.ajax({
      url: _PATH + '/modules/patient',
      data: data,
      dataType: 'JSON',
      success: function(d) {
        if ( d.success ) {
          closeModal();
          $.bigBox({
            title : 'Proses berhasil !',
            content : 'Data berhasil di proses',
            color : "#65B065",
            icon : "fa fa-check",
            timeout: 3000
          });

          PatientNotes.setSoapValue();
          console.log(d.checksum);
          $('#checksum').text(d.checksum);

          return false;
        } else {
          $.bigBox({
            title : "Terdapat kesalahan",
            content : d.msg,
            color : "#E43C3A",
            icon : "fa fa-warning shake animated"
          });
          return false;
        }
      }
    });

    //$('#KONSUL').editable('setValue',$('#diagnosa_perujuk').val());
    //insertToRegistration($('textarea[name=KONSUL]'),true);
    /*var txt = $('textarea[name=KONSUL]').val();
    $('#KONSUL').editable('setValue',txt);*/
    PatientNotes.setSoapValue();
    return false;
  });

/*=================================================================================================== END SETUP KONSUL =============================================*/


/*=============================================================================== SETUP ORDER OK =======================================================================*/
  $(document).off('click', '.r-addOrderOKVK').on('click', '.r-addOrderOKVK', function(){

    var mdl = 'AddOperation';
    var idorder = $('#order_idTemp').val();
    var tipe = $('#order_typeTemp').val();

    if ( parseInt(idorder) > 0 ) {
      $.bigBox({
        title : "Sudah ada order yg diinput",
        content : "Silakan hapus order yg sudah diinput sebelum membuka kembali halaman order OK, VK & Penunjang",
        color : "#E43C3A",
        icon : "fa fa-warning shake animated"
      });
      return false;
    }

    if ( tipe == 'labor' ) {
      mdl = 'AddLabor';
    }

    mdl = $(this).data('type');

    if ( !idorder ) idorder = 0;

    var diag = $('textarea[name=DIAGNOSIS]').val();

    $("#myModal").modal({
      remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_ot_labor_form&from=newsoap&mdl='+mdl+'&idorder='+idorder+'&regpid='+REGPID,
      backdrop: 'static', keyboard: false
    });

    $('#myModal .modal-dialog').addClass('modal-xl');

    $('.modal-content').one('change', function(){
      //alert($('#diagnosa_ok').val().trim());
      var e_val = $('#diagnosa_ok').val().trim();

      if ( e_val && !e_val.includes(diag))
        $('#diagnosa_ok').val(e_val +"\n"+  diag );
      else
        $('#diagnosa_ok').val(diag );

      $('#operationForm #SelectDiag').addClass('hidden');

      $('#checkbox_perjanjian').removeClass('hidden')

      if ( INP !== 't' ) {
        $('input[id=is_perjanjian]').prop('checked', true);
      };

      /* s : myTask : PR 4 : Penyesuaian Menu Order OK Dokter */
      var pmh = $("#PMH").text(),
          psh = $("#PSH").text();
      var x = [];
      if ( pmh != '' && pmh != '. . . . . .' ) x.push(pmh);
      if ( psh != '' && psh != '. . . . . .' ) x.push(psh);

      /* myTask : penunjang lainnya */
      var form = mdl.replace('Add', '');
      if ( form == 'Operation' ) form = 'operation';

      $('#'+form+'Form #riwayat_penyakit').val(x.join("\n"));
      /* e : myTask : PR 4 : Penyesuaian Menu Order OK Dokter */


      if ( idorder > 0 ) {
        if ( mdl == 'AddOperation' ) {
          $('#liLabor').addClass('hidden');
        } else if ( mdl == 'AddLabor' ) {
          $('#liOperation').addClass('hidden');
        }
      }

    });
  });

  $(document).off('click', '#inputOrderOKVK').on('click', '#inputOrderOKVK', function ()
  {
    var tab_active = $('#tab_list li.active').attr('id');
    var is_perjanjian = $('#is_perjanjian').is(':checked');

    /* myTask : penunjang lainnya, dibalik kondisinya */
    /*if (tab_active == 'liOperation')
    {
      insertOperation(true, is_perjanjian);

      var dokter = $('#doc_op').find('option:selected').html().trim();
      var tgl_op = $('#tgl_op').val();
      var jam_op = $('#jam_op').val();

        // rencana tindakan
      var tdk_op = "";

      var listProcedure = $('#list_rancana_tdk_op tbody tr');

      if ( listProcedure.length > 0 )
      {
        $(listProcedure).each(function(){             
          var tdkname   = $(this).find('input[id=rencana_tdk_op_name]').val();
          if(tdkname!="")
            tdk_op = tdk_op+", "+tdkname;
        });
      }
      var txt = dokter + ', '+ tgl_op + ' ' + jam_op + ', ' + tdk_op;
    }
    else
    {
      insertLabor(true, is_perjanjian);

      var tgl_op = $('#tgl_vk').val();
      var jam_op = $('#jam_vk').val();
      var txt = tgl_op + ' ' + jam_op;
    }*/

    if (tab_active == 'liLabor')
    {
      insertLabor(true, is_perjanjian);

      var tgl_op = $('#tgl_vk').val();
      var jam_op = $('#jam_vk').val();
      var txt = tgl_op + ' ' + jam_op;
    }
    else
    {
      insertOperation(true, is_perjanjian);

      var dokter = $('#doc_op').find('option:selected').html().trim();
      var tgl_op = $('#tgl_op').val();
      var jam_op = $('#jam_op').val();

      // rencana tindakan
      var tdk_op = "";

      var listProcedure = $('#list_rancana_tdk_op tbody tr');

      if ( listProcedure.length > 0 )
      {
        $(listProcedure).each(function(){             
          var tdkname   = $(this).find('input[id=rencana_tdk_op_name]').val();
          if(tdkname!="")
            tdk_op = tdk_op+", "+tdkname;
        });
      }
      var txt = dokter + ', '+ tgl_op + ' ' + jam_op + ', ' + tdk_op;
    }

    t.setSoapValue();
    /*var idTemp = $('#order_idTemp').val();
    var typeTemp = $('#order_typeTemp').val();

    if ( idTemp )
    {
      $('#ORDEROKVK').editable('setValue', txt);
      $('textarea[name=ORDEROKVK]').text(txt);

      $('#dis_orderokvk').html('');

      t.saveSessionSOAP(REGPID, 'planning', 'ORDEROKVK', txt);
      t.saveSessionSOAP(REGPID, 'planning', 'order_idTemp', idTemp);
      t.saveSessionSOAP(REGPID, 'planning', 'order_typeTemp', typeTemp);

      $('#myModal .modal-dialog').removeClass('modal-xl');
    }*/

  });
/*=============================================================================== END SETUP ORDER OK ===================================================================*/


/*=============================================================================== SETUP BODY MAP =======================================================================*/

$(document).off('click', '.r-annotations').on('click', '.r-annotations', function(){
      window.open('index.php?mod=rajal_pengkajian_noheader&cmd=chooseImage&pid='+PID+'&regpid='+REGPID,'','width=1400,height=620,menubar=yes,resizable=yes,scrollbars=yes');
    });

/*=============================================================================== END SETUP BODY MAP =======================================================================*/


/*=================================================================================================== SETUP ICD / SETUP DIAGNOSIS =============================================*/
    /* DIAGNOSIS MODAL */
    $(document).off('click', '#DIAGNOSIS, .r-addDiagnosis').on('click', '#DIAGNOSIS, .r-addDiagnosis', function(){

      $(this).editable('toggle');

      var ctn = $('<div class="modal-body">')
                .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_icd_form&from=soap&regpid='+REGPID, function(res, stat, xhr){});

      /* open modal */
      /*openModal('tplModalDiagnosis');*/
      openModal(ctn, null, true);
      $('#myModal .modal-dialog').removeAttr('style');

      /* ambil data dari temp_soap_data */
      $.get(_PATH + '/modules/patient/patient_notes', {cmd: 'getTempSoapData', regpid: REGPID, tipe: 'icd'}, function(data){
        if ( data.success ) {
          var d = data.data;
          var list = $('#selectedIcd tbody');
          $.each(d, function(k, v){

            var checked = '';

            if ( v.cito == 't' )
              checked = 'checked';

            var tr  = '<tr id="row-'+v.data_id+'">';
                tr += '<input type="hidden" id="icdid" value='+ v.data_id +' />';
                tr += '<input type="hidden" id="tsdid" value='+v.tsdid+' />';
                tr += '<td>'+ v.data_text +'</td>';
                tr += '<td> \
                        <label> \
                          <input type="checkbox" id="is_utama" '+checked+' class="checkbox style-3"> \
                          <span></span> \
                        </label> \
                      </td>';
                tr += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteICD" row-id="'+v.data_id+'"></i> </td>';
                tr += '</tr>';

            /* masukan ke list */
            $(tr).prependTo(list);
          });
        }
      }, 'JSON');

      /* init icd autocomplete */
      $('#search_icd10').autocomplete({
        autoFocus: true,
        minLength: 2,
        appendTo: '#myModal #icdForm',
        source: function(req, res) {
          $.ajax({
            url: _PATH + '/modules/icd',
            data: {cmd: 'apiGetIcd', param: req.term, JWT: _JWT},
            dataType: 'JSON',
            success: function(data) {
              res(data);
            }
          });
        },
        select: function(ev, ui) {
          ev.preventDefault();

          var list = $('#selectedIcd tbody');

          var checkExist = $(list).find('tr[id="row-'+ui.item.id+'"]').length;

          /* cek jika ICD sudah ditambahkan agar tidak double input */
          if ( checkExist > 0 ) {
            $.bigBox({
              title : "ICD sudah diinputkan",
              content : ui.item.value + " sudah ada didalam list",
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
          } else {

            var checked = '';

            if ( $(list).find('tr').length == 0 )
              checked = 'checked';

            var tr  = '<tr id="row-'+ui.item.id+'">';
                tr += '<input type="hidden" id="icdid" value='+ ui.item.id +' />';
                tr += '<input type="hidden" id="tsdid" value=0 />';
                tr += '<td>'+ ui.item.value +'</td>';
                tr += '<td> \
                        <label> \
                          <input type="checkbox" id="is_utama" '+checked+' class="checkbox style-3"> \
                          <span></span> \
                        </label> \
                      </td>';
                tr += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteICD" row-id="'+ui.item.id+'"></i> </td>';
                tr += '</tr>';

            /* masukan ke list */
            $(tr).prependTo(list);
          }

          $(this).val('');
          $(this).removeClass("ui-autocomplete-loading");
          return false;
        }
      });

      return false;
    });

    /* DELETE ICD DARI SOAP */
    $(document).off('click', '#deleteICD').on('click', '#deleteICD', function(){
      var id = $(this).attr('row-id');
      PatientNotes.deleteDataTempFromTable(id,'icd');
      $('tr[id=row-'+id+']').remove();
      return false;
    });

    /* INPUT ICD / ADD ICD TO DIAGNOSIS */
    $(document).off('click', '#inputICD').on('click', '#inputICD', function(){

      /* destroy dulu atuocomplete nya biar keren */
      $('#search_icd10').autocomplete('destroy');

      /* init table icd yg sudah dipilih */
      var list = $('#selectedIcd tbody tr');
      var list_saved = $('#savedIcd tbody tr');

      /* value text untuk dimasukan ke SOAP */
      var txt = '';
      var txt2 = '';

      /* kalau ada data baru proses */
      if ( list.length > 0 )
      {
        /* variable untuk dikirimkan ke temp_soap_data */
        var icdids = [];
        var namas  = {};
        var utamas = {};
        var tsdids = {};

        /* loop data */
        $.each(list, function(){
          var kode_nama = $(this).find('td:first').html().trim();
          var is_utama  = $(this).find('#is_utama').is(':checked');
          var icdid     = $(this).find('#icdid').val();
          var tsdid     = $(this).find('#tsdid').val();

          if ( is_utama )
            txt += 'Utama : ' + kode_nama + '\n';
          else
            txt2 += 'Tambahan : ' + kode_nama + '\n';

          icdids.push(icdid);
          namas[icdid] = kode_nama;
          utamas[icdid] = is_utama ? 't' : 'f';
          tsdids[icdid] = tsdid;
        });

        var checksum = $('#checksum').val();
        if ( icdids.length > 0 ) {
          var data = {
            cmd: 'saveTempDataSoapArray', 
            regpid: REGPID, 
            tipe: 'icd', 
            id: icdids,
            cito: utamas,
            text: namas,
            tsdid: tsdids,
            checksum: checksum
          };

          /* kirim ke php */
          $.get(_PATH + '/modules/patient/patient_notes', data, function(data){
            if ( data.success ) {
              $('#checksum').text(data.checksum);
            }
          }, 'json');
        }
      } else {
        var data = {
          cmd: 'deleteTempDataSoap', 
          regpid: REGPID, 
          tipe: 'icd',
          checksum: checksum,
          JWT: _JWT
        };
        $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
          if ( d.success ) {
            $('#checksum').text(d.checksum);
          }
          console.log(data.msg); 
        }, 'json');
      }

      if ( list_saved.length > 0 )
      {
        
        /* loop data */
        $.each(list_saved, function(){
          var kode_nama = $(this).find('td:first').html().trim();
          var is_utama  = $(this).find('#is_utama_db').val();;
          var icdid     = $(this).find('#icdid_db').val();
          var tsdid     = $(this).find('#tsdid_db').val();

          if ( is_utama == 'Utama')
            txt += 'Utama : ' + kode_nama + '\n';
          else
            txt2 += 'Tambahan : ' + kode_nama + '\n';

        });

      }
      
      
      //var et    = $('#DIAGNOSIS').attr('data-emptytext');
      var group = $('#DIAGNOSIS').attr('data-group');
      var ext_v = $('#DIAGNOSIS').html().trim();

      /*if ( ext_v && ext_v != et ) {
        var spl_ext_v = ext_v.split('\n');
        $.each(spl_ext_v, function(){
          if ( this.startsWith('Utama') ) {
            if ( !txt.includes(this) )
              txt += this + '\n';
          } else {
            if ( !txt2.includes(this) )
              txt2 += this + '\n';
          }
        });
      }*/

      txt += txt2;

      // cek data icd dari db dan dari list selected ada tidak.. 
      // kalo tidak ada, kosongkan sajaa..
      // biar tidak double di textarea DIAGNOSIS SOAP nya
      if(list_saved.length == 0 && list.length == 0)
      {
        txt = '';
      }


      /* cara set value di x-editable */
      $('#DIAGNOSIS').editable('setValue',txt);

      if ( !txt ) txt = '';
      
      /* set value hidden field */
      $('textarea[name=DIAGNOSIS]').text(txt);

      $('textarea[name=DIAGNOSIS_FREETEXT]').text(txt);;
      $('textarea[name=DIAGNOSIS_FREETEXT]').html(txt);
      $('textarea[name=DIAGNOSIS_FREETEXT]').val(txt).trigger("input");
      
      //$('textarea[name=DIAGNOSIS_FREETEXT]').trigger("input");

      //PatientNotes.saveSessionSOAP(REGPID, group, 'DIAGNOSIS', txt);
      PatientNotes.saveTempdata(group, 'DIAGNOSIS', txt);
      PatientNotes.saveTempdata(group, 'DIAGNOSIS_FREETEXT', txt);
      closeModal();
    });

    /* cancel input icd */
    $(document).off('click', '#cancelICD').on('click', '#cancelICD', function(){
      $('#search_icd10').autocomplete('destroy');
    });

/*=============================================================================================== END SETUP ICD / DIAGNOSIS =============================================*/

// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
/*=================================================================================== SETUP KELUHAN UTAMA SNOMED CT ============================================*/
    function cariKeluhanSS(term, res, ulangiJikaExpired) {
      $.ajax({
        url: _PATH + '/modules/patient/patient_notes/',
        data: {cmd: 'apiGetKeluhanSnomed', param: term, JWT: _JWT},
        dataType: 'JSON',
        success: function(data) {
          if ( data && data.status == 'expired' ) {
            if ( !ulangiJikaExpired ) {
              res([]);
              return;
            }

            /* ambil token baru lalu ulangi pencarian sekali */
            $.get(_PATH + '/modules/lib/?cmd=cToken&XJWT=' + _JWT, function(token){
              if ( token.status == 'Valid Request' ) {
                _JWT = token.JWT;
                cariKeluhanSS(term, res, false);
              } else {
                res([]);
              }
            }, 'JSON');

            return;
          }

          res($.isArray(data) ? data : []);
        },
        error: function() {
          res([]);
        }
      });
    }
    /* MODAL KELUHAN UTAMA SNOMED CT */
    $(document).off('click', '#CCHPI_SS').on('click', '#CCHPI_SS', function(){

      $(this).editable('toggle');

      openModal('tplModalKeluhanSS');
      $('#myModal .modal-dialog').removeAttr('style');

      /* PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] START */
      /* ambil dari temp_soap_data, kalau sudah tersimpan diambil dari SOAP terakhir registrasi ini */
      $.get(_PATH + '/modules/patient/patient_notes', {cmd: 'getKeluhanSnomedSoap', regpid: REGPID}, function(data){
      /* PF-248408-Melakukan_penyesuaian_terhadap_inputan_Keluhan_Utama_Snomed_CT[AI] END */
        if ( data.success ) {
          var list = $('#selectedKeluhanSS tbody');
          $.each(data.data, function(k, v){
            var tr  = '<tr id="rowks-'+v.data_id+'">';
                tr += '<input type="hidden" id="ksid" value="'+ v.data_id +'" />';
                tr += '<td>'+ v.data_text +'</td>';
                tr += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteKeluhanSS" row-id="'+v.data_id+'"></i> </td>';
                tr += '</tr>';

            $(tr).prependTo(list);
          });
        }
      }, 'JSON');

      /* init autocomplete keluhan SNOMED CT */
      $('#search_keluhan_ss').autocomplete({
        autoFocus: true,
        minLength: 2,
        appendTo: '#myModal #keluhanSSForm',
        source: function(req, res) {
         cariKeluhanSS(req.term, res, true); 
        },
        select: function(ev, ui) {
          ev.preventDefault();

          var list = $('#selectedKeluhanSS tbody');

          /* cek jika keluhan sudah ditambahkan agar tidak double input */
          if ( $(list).find('tr[id="rowks-'+ui.item.id+'"]').length > 0 ) {
            $.bigBox({
              title : "Keluhan sudah diinputkan",
              content : ui.item.value + " sudah ada didalam list",
              color : "#E43C3A",
              icon : "fa fa-warning shake animated"
            });
          } else {
            var tr  = '<tr id="rowks-'+ui.item.id+'">';
                tr += '<input type="hidden" id="ksid" value="'+ ui.item.id +'" />';
                tr += '<td>'+ ui.item.value +'</td>';
                tr += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteKeluhanSS" row-id="'+ui.item.id+'"></i> </td>';
                tr += '</tr>';

            $(tr).prependTo(list);
          }

          $(this).val('');
          $(this).removeClass("ui-autocomplete-loading");
          return false;
        }
      });

      return false;
    });

    /* HAPUS KELUHAN SNOMED CT DARI LIST (temp_soap_data disinkronkan saat tombol Save ditekan) */
    $(document).off('click', '#deleteKeluhanSS').on('click', '#deleteKeluhanSS', function(){
      $('tr[id=rowks-'+$(this).attr('row-id')+']').remove();
      return false;
    });

    /* SIMPAN KELUHAN SNOMED CT KE SOAP */
    $(document).off('click', '#inputKeluhanSS').on('click', '#inputKeluhanSS', function(){

      $('#search_keluhan_ss').autocomplete('destroy');

      var list     = $('#selectedKeluhanSS tbody tr');
      var checksum = $('#checksum').val();
      var txt      = '';

      if ( list.length > 0 )
      {
        var ids   = [];
        var namas = {};

        $.each(list, function(){
          var kode_nama = $(this).find('td:first').html().trim();
          var ksid      = $(this).find('#ksid').val();

          txt += kode_nama + '\n';

          ids.push(ksid);
          namas[ksid] = kode_nama;
        });

        $.get(_PATH + '/modules/patient/patient_notes', {
          cmd: 'saveTempDataSoapArray',
          regpid: REGPID,
          tipe: 'keluhan_ss',
          id: ids,
          text: namas,
          checksum: checksum
        }, function(d){
          if ( d.success ) $('#checksum').text(d.checksum);
        }, 'json');
      }
      else
      {
        $.get(_PATH + '/modules/patient/patient_notes', {
          cmd: 'deleteTempDataSoap',
          regpid: REGPID,
          tipe: 'keluhan_ss',
          checksum: checksum,
          JWT: _JWT
        }, function(d){
          if ( d.success ) $('#checksum').text(d.checksum);
        }, 'json');
      }

      $('#CCHPI_SS').editable('setValue', txt);
      $('textarea[name=CCHPI_SS]').val(txt).text(txt);

      PatientNotes.saveTempdata($('#CCHPI_SS').attr('data-group'), 'CCHPI_SS', txt);
      closeModal();
    });

    /* cancel input keluhan SNOMED CT */
    $(document).off('click', '#cancelKeluhanSS').on('click', '#cancelKeluhanSS', function(){
      $('#search_keluhan_ss').autocomplete('destroy');
    });
/*=============================================================================== END SETUP KELUHAN UTAMA SNOMED CT ============================================*/


/*=========================================================================================== SETUP PROGNOSIS TERM ============================================*/
    /* MODAL PROGNOSIS TERM */
    $(document).off('click', '#PROGNOSIS_TERM').on('click', '#PROGNOSIS_TERM', function(){

      openModal('tplModalPrognosis');
      $('#myModal .modal-dialog').removeAttr('style');

      /* set nilai yang sudah dipilih sebelumnya.
         Sengaja TIDAK pakai select2: di dalam .smart-form, rule .smart-form .select select{display:block}
         menang atas .select2-hidden-accessible{display:none} (tanpa !important) sehingga select asli
         ikut tampil berdampingan dengan widget select2 (kelihatan dobel). Opsinya cuma 4, native select sudah cukup. */
      $('#prognosis_term_sel').val($('textarea[name=PROGNOSIS_CODE]').val());

      return false;
    });

    /* SIMPAN PROGNOSIS TERM KE SOAP */
    $(document).off('click', '#inputPrognosis').on('click', '#inputPrognosis', function(){

      var kode = $('#prognosis_term_sel').val();

      if ( !kode ) {
        $.bigBox({
          title : "Prognosis Term belum dipilih",
          content : "Prognosis Term wajib diisi",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }

      /* option value = kode, text = "KODE - DISPLAY NAME" */
      var kode_nama = $('#prognosis_term_sel option:selected').text().trim();
      var nama      = kode_nama.substring(kode_nama.indexOf('-') + 1).trim();

      /* semua kemungkinan baris prognosis, dipakai untuk membuang pilihan lama dari Lainnya */
      var baris_prognosis = [];
      $('#prognosis_term_sel option').each(function(){
        if ( $(this).val() ) baris_prognosis.push($(this).text().trim());
      });

      /* buang baris prognosis lama dari Lainnya (ASSESMENT), lalu tambahkan yang baru */
      var el_lainnya = $('textarea[data-group=assesment][name=OTHER]');
      var sisa       = [];

      $.each((el_lainnya.val() || '').split('\n'), function(k, v){
        if ( v.trim() != '' && $.inArray(v.trim(), baris_prognosis) == -1 ) sisa.push(v);
      });

      sisa.push(kode_nama);

      var txt_lainnya = sisa.join('\n');

      el_lainnya.val(txt_lainnya).trigger('input');

      $('textarea[name=PROGNOSIS_CODE]').val(kode).text(kode);
      $('textarea[name=PROGNOSIS_TXT]').val(nama).text(nama);

      PatientNotes.saveTempdata('assesment', 'OTHER', txt_lainnya);
      PatientNotes.saveTempdata('assesment', 'PROGNOSIS_CODE', kode);
      PatientNotes.saveTempdata('assesment', 'PROGNOSIS_TXT', nama);

      closeModal();
    });
/*======================================================================================= END SETUP PROGNOSIS TERM ============================================*/
// FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END


/*=================================================================================================== SETUP ORDER =============================================*/
    /* ORDER MODAL */
    $(document).off('click', '#table-planning-soap #ADDORDER, .r-addMedicalOrder').on('click', '#table-planning-soap #ADDORDER, .r-addMedicalOrder', function(){
      $(this).editable('toggle');
      var mbody = t.setupData;
      openModal(mbody,null,true);
      $('#myModal .modal-dialog').removeAttr('style');
    });

    /* DELETE CERTAIN PROCEDURE */
    $(document).off('click','i[id=deleteProcedure]').on('click', 'i[id=deleteProcedure]', function(){
      var id = $(this).attr('row-id');
      $('tr[id=row-'+id+']').remove();
      return false;
    });

    /* INPUT ORDER TO SOAP */
    $(document).off('click', '#inputOrder').on('click', '#inputOrder', function(){

      var listLab       = $('#labSelectedProcedures tbody tr');
      var listLabPa     = $('#lab_paSelectedProcedures tbody tr');
      var listRad       = $('#radSelectedProcedures tbody tr');
      var listRdt       = $('#rdtSelectedProcedures tbody tr');
      var listProcedure = $('#procedureSelectedProcedures tbody tr');
      var listEquipment = $('#equipmentSelectedProcedures tbody tr');
      var listHemodialisa = $('#hemoSelectedProcedures tbody tr');
      var listRehab       = $('#rehabSelectedProcedures tbody tr');
      var listGizi      = $('#giziSelectedProcedures tbody tr');

      var tgl_perj_rdt = $('#tgl_perj_rdt').val();

      /* cek dokter jangan kosong */
      if ( !$('#lab_tester_id').val() && $(listLab).length > 0 ) { 
        $.bigBox({
          title : "Dokter Laboratorium Belum dipilih",
          content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#lab_pa_tester_id').val() && $(listLabPa).length > 0 ) {
        $.bigBox({
          title : "Dokter Laboratorium Belum dipilih",
          content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

       if ( !$('#lab_pa_diagnosa_klinik').val() && $(listLabPa).length > 0 ) {
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#lab_pa_catatan_klinik').val() && $(listLabPa).length > 0 ) {
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#lab_diagnosa_klinik').val() && $(listLab).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#lab_catatan_klinik').val() && $(listLab).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rad_diagnosa_klinik').val() && $(listRad).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      
      if ( !$('#rdt_diagnosa_klinik').val() && $(listRdt).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rad_catatan_klinik').val() && $(listRad).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rdt_catatan_klinik').val() && $(listRdt).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#hemo_diagnosa_klinik').val() && $(listHemodialisa).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#hemo_catatan_klinik').val() && $(listHemodialisa).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rehab_diagnosa_klinik').val() && $(listRehab).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Klinik Kosong",
          content : "Silahkan isi diagnosa klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rehab_catatan_klinik').val() && $(listRehab).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#gizi_diagnosa_klinik').val() && $(listGizi).length > 0 ) { 
        $.bigBox({
          title : "Diagnosa Pengantar Konsul Kosong",
          content : "Silahkan isi diagnosa pengantar konsul sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#gizi_catatan_klinik').val() && $(listGizi).length > 0 ) { 
        $.bigBox({
          title : "Catatan Klinik Kosong",
          content : "Silahkan isi catatan klinik sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#lab_tester_id').val() && $(listLab).length > 0 && $('#cek_perj_lab').prop('checked') == true  && $('#tgl_perj_lab').val()=='') { 
        $.bigBox({
          title : "Tanggal Perjanjian Kosong",
          content : "Tanggal Perjanjian Wajib Diisi !",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rad_tester_id').val() && $(listRad).length > 0 ) { 
        $.bigBox({
          title : "Dokter Radiologi Belum dipilih",
          content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#rdt_tester_id').val() && $(listRdt).length > 0 ) { 
        $.bigBox({
          title : "Dokter Radiotherapy Belum dipilih",
          content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }

      if ( !$('#tdk_doc_id').val() && $(listProcedure).length > 0 ) { 
        $.bigBox({
          title : "Dokter Tindakan Belum dipilih",
          content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });

        return false;
      }


	//16082020
	if(typeof $('[name="consul_ordered[]"]:checked').val() === "undefined" && $(listRehab).length > 0 && $('.rehab_doc').find(":selected").text() != "") {
		$.bigBox({
			title : "Medical Order Rehab Medik",
			content : "Silahkan pilih Consul Ordered Untuk Medical Order Rehab Medik",
			color : "#E43C3A",
			icon : "fa fa-warning shake animated"
		});
		return false;
	}

	if(typeof $('[name="consul_ordered[]"]:checked').val() !== "undefined" &&  $('.rehab_doc').find(":selected").text() == "") {
		$.bigBox({
			title : "Medical Order Rehab Medik",
			content : "Silahkan pilih Dokter Pemeriksa Rehab Medik",
			color : "#E43C3A",
			icon : "fa fa-warning shake animated"
		});
		return false;
	}



      popConfirm('Medical Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', async function(confirm){
        if ( confirm == 'Yes' ) {
          var dataTxt = '';

/* LOOP LABORATORI =============================  */
          if ( listLab.length > 0 ) {
            var labTxt      = '# Lab : \n';
            var dk_lab      = $('#lab_diagnosa_klinik').val();
            var nk_lab      = $('#lab_catatan_klinik').val();
            var lab_tester  = $('#lab_tester_id').val();
            var tgl_sampling = $('#tgl_sampling').val();
            var jam_sampling = $('#jam_sampling').val();
            var type_con = $('#type_con_lab').val();
						var finish_note = $(`#finish_note_lab_${type_con}`).val();

            var lab_ids     = [];
            var lab_citos   = {};
            var lab_qtys    = {};
            var lab_namas   = {};
            var lab_tsdids  = {};
            var lab_ppids  = {};

            /*if ( dk_lab )
              labTxt += 'Diagnosa Klinis : ' + dk_lab + '\n';*/

            /* perj_lab */
            var cek_perj_lab = $('#cek_perj_lab').is(':checked');
            var tgl_perj_lab = $('#tgl_perj_lab').val();
            if ( cek_perj_lab ) {
              if ( tgl_perj_lab == '' ) {
                $.bigBox({
                  title : "Tanggal Order Perjanjian Lab Belum diisi",
                  content : "Silakan mengisi tanggal perjanjian order lab",
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              } else {
                PatientNotes.saveTempdata('planning', 'LAB_PERJ', tgl_perj_lab);
              }
            } else {
              var data = {
                cmd: 'deleteTempDataSoap', 
                regpid: REGPID, 
                pid: PID, //cegah_salah
                tipe: 'LAB_PERJ',
                JWT: _JWT,
                checksum: checksum
              };

              $.ajax({
                url       : _PATH + '/modules/patient/patient_notes/',
                data      : data,
                dataType  : 'JSON',
                success   : function (d)
                {
                  if ( d.success )
                  {
                    if ( d.success ) {
                      $('#checksum').text(d.checksum);
                    }
                  }
                }
              });
            }

            			if ( dk_lab == '' || nk_lab == '')
            {
              $.bigBox({
                title : "Isian belum lengkap",
                content : "Isian clinical diagnosis dan clinical notes harus diisi, silakan lengkapi inputan untuk melanjutkan proses",
                color : "#E43C3A",
                icon : "fa fa-warning shake animated",
                timeout : 5000
              });

              return false;
            }
            // E: KEBUTUHAN SATU SEHAT HARUS MANDATORY

            $(listLab).each(function(){
              var name  = $(this).find('td:first').html().trim();
              var qty   = $(this).find('input[id=qty]').val();
              var cito  = $(this).find('input[id=cito]').is(':checked');
              var id    = $(this).find('input[id=dataId]').val();
              var tsdid    = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              labTxt += xname + '\n';

              lab_ids.push(id);
              lab_qtys[id]    = qty;
              lab_namas[id]   = name;
              lab_citos[id]   = cito;
              lab_tsdids[id]  = tsdid;
              lab_ppids[id]  = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'lab', 
              id: lab_ids,
              qty: lab_qtys,
              text: lab_namas,
              cito: lab_citos,
              tsdid: lab_tsdids,
              ppid: lab_ppids,
              diag: dk_lab,
              notes: nk_lab,
              doc_id: lab_tester,
              tgl_sampling: tgl_sampling+' '+jam_sampling,
              checksum: checksum
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += labTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'lab',
              JWT: _JWT,
              checksum: checksum
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');
          }

	  /* LOOP LABORATORI PA =============================  */
          if ( listLabPa.length > 0 ) {
            var labTxt      = '# Lab Pa: \n';
            var dk_lab      = $('#lab_pa_diagnosa_klinik').val();
            var nk_lab      = $('#lab_pa_catatan_klinik').val();
            var lab_tester  = $('#lab_pa_tester_id').val();

            var lab_ids     = [];
            var lab_citos   = {};
            var lab_qtys    = {};
            var lab_namas   = {};
            var lab_tsdids  = {};
            var lab_ppids  = {};

            /*if ( dk_lab )
              labTxt += 'Diagnosa Klinis : ' + dk_lab + '\n';*/

            /* perj_lab */
            var cek_perj_lab = $('#cek_perj_lab_pa').is(':checked');
            var tgl_perj_lab = $('#tgl_perj_lab_pa').val();
            if ( cek_perj_lab ) {
              if ( tgl_perj_lab == '' ) {
                $.bigBox({
                  title : "Tanggal Order Perjanjian Lab Belum diisi",
                  content : "Silakan mengisi tanggal perjanjian order lab",
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              } else {
                PatientNotes.saveTempdata('planning', 'LAB_PERJ', tgl_perj_lab);
              }
            } else {
              var data = {
                cmd: 'deleteTempDataSoap',
                regpid: REGPID,
                pid: PID, //cegah_salah
                tipe: 'LAB_PERJ',
                JWT: _JWT,
                checksum: checksum
              };

              $.ajax({
                url       : _PATH + '/modules/patient/patient_notes/',
                data      : data,
                dataType  : 'JSON',
                success   : function (d)
                {
                  if ( d.success )
                  {
                    if ( d.success ) {
                      $('#checksum').text(d.checksum);
                    }
                  }
                }
              });
            }
	
	    $(listLabPa).each(function(){
              var name  = $(this).find('td:first').html().trim();
              var qty   = $(this).find('input[id=qty]').val();
              var cito  = $(this).find('input[id=cito]').is(':checked');
              var id    = $(this).find('input[id=dataId]').val();
              var tsdid    = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              labTxt += xname + '\n';

              lab_ids.push(id);
              lab_qtys[id]    = qty;
              lab_namas[id]   = name;
              lab_citos[id]   = cito;
              lab_tsdids[id]  = tsdid;
              lab_ppids[id]  = ppid;
            });

	    var lab_pa_bahan_berasal = $('input[name="lab_pa_bahan_berasal"]:checked').val();
            var lab_pa_bahan_berasal_lain = $('#lab_pa_bahan_berasal_lain').val();
            var lab_pa_lokasi_sakit = $('#lab_pa_lokasi_sakit').val();
            var lab_pa_mulai_fiksasi = $('input[name="lab_pa_mulai_fiksasi"]:checked').val();
            var lab_pa_reagen_fiksasi = $('input[name="lab_pa_reagen_fiksasi"]:checked').val();
            var lab_pa_reagen_fiksasi_lain = $('#lab_pa_reagen_fiksasi_lain').val();

	    var lolos = true;
            $.ajax({
                    url : _PATH + '/modules/patient/medical_support',
                    data : {cmd: 'checkRequiredLpid', lpids: lab_ids},
                    type : 'get',
                    dataType: 'JSON',
                    async: false,
                    success : function(dt) {
                            if(dt.success==false) {
                                    $.bigBox({
                                            title : "Error",
                                            content : dt.msg,
                                            color : "#C46A69",
                                            icon : "fa fa-warning shake animated",
                                            timeout : 8000
                                    });
                                    return false;
                            } else {
                                    if(dt.ada == true){
                                            if(lab_pa_bahan_berasal == '' || lab_pa_lokasi_sakit == '' || lab_pa_mulai_fiksasi == '' || lab_pa_reagen_fiksasi == ''){
                                                    $.bigBox({
                                                            title : "Inputan belum lengkap",
                                                            content : "Silahkan lengkapi terlebih dahulu inputan nya.",
                                                            color : "#C46A69",
                                                            icon : "fa fa-warning shake animated",
                                                            timeout : 8000
                                                    });
                                                    lolos = false;
                                            }
                                    }
                            }
                    },
                    error: function() {
                            alert('Failed!');
                    }
            });

            if(lolos == false){
                    return false;
            }

            /* save ke temp table */
            var checksum = $('#checksum').val();
            // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
            var data = {
              cmd: 'saveTempDataSoapArray',
              regpid: REGPID,
              tipe: 'lab_pa',
              id: lab_ids,
              qty: lab_qtys,
              text: lab_namas,
              cito: lab_citos,
              tsdid: lab_tsdids,
              ppid: lab_ppids,
              diag: dk_lab,
              notes: nk_lab,
              doc_id: lab_tester,
              checksum: checksum,
              is_pa: 't',
              data_json: JSON.stringify({
                bahan_berasal: lab_pa_bahan_berasal || '',
                bahan_berasal_lain: lab_pa_bahan_berasal_lain || '',
                lokasi_sakit: lab_pa_lokasi_sakit || '',
                mulai_fiksasi: lab_pa_mulai_fiksasi || '',
                reagen_fiksasi: lab_pa_reagen_fiksasi || '',
                reagen_fiksasi_lain: lab_pa_reagen_fiksasi_lain || ''
              })
            };
            // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += labTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap',
              regpid: REGPID,
              tipe: 'lab_pa',
              JWT: _JWT,
              checksum: checksum
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg);
            }, 'json');
          }


/* LOOP RADIOLOGI ============================= */
          if ( listRad.length > 0 ) {
            var radTxt = '# Rad : \n';
            var dk_rad = $('#rad_diagnosa_klinik').val();
            var nk_rad = $('#rad_catatan_klinik').val();
            var rad_tester = $('#rad_tester_id').val();

            var rad_ids     = [];            
            var rad_qtys    = {};
            var rad_namas   = {};
            var rad_citos   = {};
            var rad_tsdids  = {};
            var rad_ppids  = {};

            /*if ( dk_rad )
              radTxt += 'Diagnosa Klinis : ' + dk_rad + '\n';*/

            /* perj_lab */
            var cek_perj_rad = $('#cek_perj_rad').is(':checked');
            var tgl_perj_rad = $('#tgl_perj_rad').val();
            if ( cek_perj_rad ) {
              if ( tgl_perj_rad == '' ) {
                $.bigBox({
                  title : "Tanggal Order Perjanjian Rad Belum diisi",
                  content : "Silakan mengisi tanggal perjanjian order rad",
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              } else {
                PatientNotes.saveTempdata('planning', 'RAD_PERJ', tgl_perj_rad);
              }
            } else {
              var data = {
                cmd: 'deleteTempDataSoap', 
                regpid: REGPID, 
                pid: PID, //cegah_salah
                tipe: 'RAD_PERJ',
                JWT: _JWT,
                checksum: checksum
              };

              $.ajax({
                url       : _PATH + '/modules/patient/patient_notes/',
                data      : data,
                dataType  : 'JSON',
                success   : function (d)
                {
                  if ( d.success )
                  {
                    if ( d.success ) {
                      $('#checksum').text(d.checksum);
                    }
                  }
                }
              });
            }

            $(listRad).each(function(){
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var cito  = $(this).find('input[id=cito]').is(':checked');
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              radTxt += xname + '\n';

              rad_ids.push(id);
              rad_qtys[id]    = qty;
              rad_namas[id]   = name;
              rad_citos[id]   = cito;
              rad_tsdids[id]  = tsdid;
              rad_ppids[id]  = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'rad', 
              id: rad_ids,
              qty: rad_qtys,
              text: rad_namas,
              cito: rad_citos,
              tsdid: rad_tsdids,
              ppid: rad_ppids,
              diag: dk_rad,
              notes: nk_rad,
              doc_id: rad_tester,
              checksum: checksum
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += radTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'rad',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              // console.log(data.msg);
            }, 'json');
          }

/* LOOP RADIO THERAPY ============================= */ 
            var cek_perj_rdt = $('#cek_perj_rdt').is(':checked');
            var tgl_perj_rdt = $('#tgl_perj_rdt').val();
            var add_prid      = $('#add_prid').val();
            var add_hcid      = $('#add_hcid').val();

            if ( cek_perj_rdt ) {
              if ( tgl_perj_rdt == '' ) {
                $.bigBox({
                  title : "Tanggal Order Perjanjian Radiotherapy Belum diisi",
                  content : "Silakan mengisi tanggal perjanjian order rad",
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              } else {
                PatientNotes.saveTempdataPaket('planning', 'RDT_PERJ', tgl_perj_rdt, add_prid);
                console.log('here');
              }
            } else {
              var data = {
                cmd: 'deleteTempDataSoap', 
                regpid: REGPID, 
                pid: PID, //cegah_salah
                tipe: 'RDT_PERJ',
                JWT: _JWT,
                checksum: checksum,
                add_prid: add_prid,
                add_hcid: add_hcid,
              };

              $.ajax({
                url       : _PATH + '/modules/patient/patient_notes/',
                data      : data,
                dataType  : 'JSON',
                success   : function (d)
                {
                  if ( d.success )
                  {
                    if ( d.success ) {
                      $('#checksum').text(d.checksum);
                    }
                  }
                }
              });
            }

             if ( listRdt.length > 0 ) {
               var rdtTxt = '# Radiotherapy : \n';
            var dk_rdt = $('#rdt_diagnosa_klinik').val();
            var nk_rdt = $('#rdt_catatan_klinik').val();
            var rdt_tester = $('#rdt_tester_id').val();

                var rdt_ids     = [];            
            var rdt_qtys    = {};
            var rdt_namas   = {};
            var rdt_citos   = {};
            var rdt_tsdids  = {};
            var rdt_ppids  = {};
              $(listRdt).each(function(){
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var cito  = $(this).find('input[id=cito]').is(':checked');
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              rdtTxt += xname + '\n';

              rdt_ids.push(id);
              rdt_qtys[id]    = qty;
              rdt_namas[id]   = name;
              rdt_citos[id]   = cito;
              rdt_tsdids[id]  = tsdid;
              rdt_ppids[id]  = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'rdt', 
              id: rdt_ids,
              qty: rdt_qtys,
              text: rdt_namas,
              cito: rdt_citos,
              tsdid: rdt_tsdids,
              ppid: rdt_ppids,
              diag: dk_rdt,
              notes: nk_rdt,
              doc_id: rdt_tester,
              checksum: checksum,
              add_prid: add_prid,
              add_hcid: add_hcid,
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += rdtTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'dtd',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              // console.log(data.msg);
            }, 'json');
          }
/* LOOP RADIO THERAPY END ============================= */

/* LOOP TINDAKAN =============================================== */
          if ( listProcedure.length > 0 ) {
            var procedureTxt = '# Procedure : \n';
            var tdk_doc_id   = $('#tdk_doc_id').val();
	    var tdk_perawat_id = $('#tdk_perawat_id').val();
            var tdk_did      = $('#tdk_did').val();
            var cdis        = $('input[name="cdis"]:checked').length;
            if(cdis > 0) var vdis = 't';
            else var vdis = 'f';
            var discall     = $('#discall').val();
            var disc_type      = $('#disc_type').val();

            var tdk_ids     = [];
            var tdk_qtys    = {};
            var tdk_namas   = {};
            var tdk_tsdids  = {};
            var tdk_ppids  = {};

            $(listProcedure).each(function(){ 
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');

              var nxname = xname[1].replace('&amp;', '+');

              procedureTxt += nxname + '\n';

              var nname = name.replace('&amp;', '+');
  
              tdk_ids.push(id);
              tdk_qtys[id]    = qty;
              tdk_namas[id]   = nname;
              tdk_tsdids[id]  = tsdid;
              tdk_ppids[id]  = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'tdk', 
              id: tdk_ids,
              qty: tdk_qtys,
              text: tdk_namas,
              tsdid: tdk_tsdids,
              doc_id: tdk_doc_id,
              did: tdk_did,
              ppid: tdk_ppids,
              cdis:vdis,
              discall:discall,
              disc_type:disc_type,
	      perawat_id: tdk_perawat_id,
              checksum:checksum
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += procedureTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'tdk',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(data.msg); 
            }, 'json');
          }

/* LOOP Hemodialisa =============================================== */
          if ( listHemodialisa.length > 0 ) {
            var hemoTxt = '# Hemodialisa : \n';
            var srt_doc_id  = $('#hemoForm').find('select[id=tdk_doc_id]').val();
            var str_notes = $('#hemoForm').find('textarea[id=hemo_diagnosa_klinik]').val();           
            var str_notes_klinik = $('#hemoForm').find('textarea[id=hemo_catatan_klinik]').val();           
            //var tdk_doc_id   = $('#tdk_doc_id').val();
            //var tdk_did      = $('#tdk_did').val();

            var hemo_ids    = [];
            var hemo_qtys     = {};
            var hemo_namas  = {};
            var hemo_tsdids   = {};
            var hemo_ppids   = {};

            $(listHemodialisa).each(function(){             
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              hemoTxt += xname + '\n';

              hemo_ids.push(id);
              hemo_qtys[id]   = qty;
              hemo_namas[id]  = name;
              hemo_tsdids[id] = tsdid;
              hemo_ppids[id]  = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'hemo', 
              id: hemo_ids,
              qty: hemo_qtys,
              text: hemo_namas,
              tsdid: hemo_tsdids,
              ppid: hemo_ppids,
              doc_id: srt_doc_id,
              diag: str_notes,
              notes: str_notes_klinik,
              checksum: checksum,
            };
            
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += hemoTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'hemo',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');
          }

/* LOOP Rehab Medik =============================================== */
				if ( listRehab.length > 0 ) {
          var rehabTxt = '# Rehab : \n';          
          var srt_doc_id  = $('#rehabForm').find('select[id=tdk_doc_id]').val();
          var countorder = $('input[name="consul_ordered[]"]:checked').length;
          var str_notes = $('#rehabForm').find('textarea[id=rehab_diagnosa_klinik]').val();
          var str_notes_klinik = $('#rehabForm').find('textarea[id=rehab_catatan_klinik]').val();
          //var rehab_is_order = $('#rehabForm').find('input[id=is_order_rehab]');

          if(countorder > 0) {

            var arrorder = new Array(); var i = 0;
            $('input[name="consul_ordered[]').each(function () {
                if(this.checked) {
                  rehabTxt += $(this).val() + '\n';
                  arrorder[i] = $(this).val();                  
                  i = i + 1;
                }
            });

						var rehab_ids    = [];
            var rehab_qtys     = {};
            var rehab_namas  = {};
            var rehab_tsdids   = {};
            var rehab_ppids   = {};

            $(listRehab).each(function(){
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid    = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              rehabTxt += xname + '\n';

              rehab_ids.push(id);
              rehab_qtys[id]   = qty;
              rehab_namas[id]  = name;
              rehab_tsdids[id] = tsdid;
              rehab_ppids[id]  = ppid;
            });


            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray',
              regpid: REGPID,
              tipe: 'rhb', 
							id: rehab_ids,
              qty: rehab_qtys,
              text: rehab_namas,
              tsdid: rehab_tsdids,
              ppid: rehab_ppids,
              doc_id: srt_doc_id,
              pid: PID,             
              diag: str_notes,
              notes: str_notes_klinik,
              consul_ordered: arrorder,
              checksum: checksum,
            };

            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += rehabTxt;
            
          } else { 
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'rhb',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');
          } // if(countorder > 0)

				 }
/* LOOP Konsultasi Gizi =============================================== */
          var gizi_is_order = $('#giziForm').find('input[id=is_order]');
          var gizi_notes = $('#giziForm').find('textarea[id=gizi_diagnosa_klinik]').val();
          var gizi_notes_klinik = $('#giziForm').find('textarea[id=gizi_catatan_klinik]').val();
          if(gizi_is_order.is(':checked') && gizi_notes != '') {
            var srt_doc_id  = $('#giziForm').find('select[id=tdk_doc_id]').val();
            var text_doc_id   = $('#giziForm').find('option[value='+srt_doc_id+']').html();

            var giziTxt = '# Gizi : \n' + text_doc_id; /* fix_qty */

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'gizi', 
              id: 0,
              qty: 1,
              text: gizi_notes,             
              doc_id: srt_doc_id,             
              diag: gizi_notes,
              notes: gizi_notes_klinik,
              checksum: checksum,
            };
            
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += giziTxt;
          } else {
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'gizi',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');
          }

/* LOOP penunjang_lainnya =============================================== */
          $('table[id$=SelectedProcedures]').each(function(){
            if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='lab_paSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures' && $(this)[0].id!=null)
            {
              var str = $(this)[0].id;
              var res = str.replace("SelectedProcedures", "");
              if ( $(this).find('tbody tr').length > 0 ) {
                var str = $(this)[0].id;
                var res = str.replace("SelectedProcedures", "");
                var supportTxt = '# '+res.toUpperCase()+' : \n';
                var supportdid = $('#'+res+'Form').find('input[id=supportdid]').val();
                var srt_doc_id  = $('div#'+res+'Form').find('select[id=tdk_doc_id]').val();
                var str_notes = $('div#'+res+'Form').find('textarea[id=supportnotes]').val();
                var str_notes_klinik = $('div#'+res+'Form').find('textarea[id=supportnotes_klinik]').val();

                var support_ids     = [];
                var support_qtys    = {};
                var support_namas   = {};
                var support_tsdids  = {};
                var support_dranastesi = {};

                $($(this).find('tbody tr')).each(function(){              
                  var name  = $(this).find('td:first').html().trim();
                  var id    = $(this).find('input[id=dataId]').val();
                  var qty   = $(this).find('input[id=qty]').val();
                  var tsdid = $(this).find('input[id=tsdid]').val();
                  var dranastesi = $(this).find('select[id=dr_anastesi]').val();
                  var xname = name.split(' : ');
                  supportTxt += xname + '\n';

                  support_ids.push(id);
                  support_qtys[id]  = qty;
                  support_namas[id]   = name;
                  support_tsdids[id] = tsdid;
                  support_dranastesi[id] = dranastesi;
                });

                var checksum = $('#checksum').val();
                var data = {
                  cmd: 'saveTempDataSoapArray', 
                  regpid: REGPID, 
                  tipe: res,
                  id: support_ids,
                  qty: support_qtys,
                  text: support_namas,
                  tsdid: support_tsdids,
                  dr_anastesi: support_dranastesi,
                  doc_id: srt_doc_id,             
                  diag: str_notes,
                  notes: str_notes_klinik,
                  did: supportdid,
                  checksum: checksum,
                };

                $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
                  if ( d.success ) {
                    $('#checksum').text(d.checksum);
                  }
                }, 'json');

                dataTxt += supportTxt;                
              } else {
                var data = {
                  cmd: 'deleteTempDataSoap', 
                  regpid: REGPID, 
                  tipe: res,
                  checksum: checksum,
                  JWT: _JWT
                };
                $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
                  if ( d.success ) {
                    $('#checksum').text(d.checksum);
                  }
                  console.log(d.msg); 
                }, 'json');
              }             

            }
          });


/* LOOP peralatan =============================================== */
          if ( listEquipment.length > 0 ) {
            var equTxt = '# Equipment : \n';
            var srt_doc_id  = $('#equipmentForm').find('select[id=tdk_doc_id]').val();
            //var tdk_doc_id   = $('#tdk_doc_id').val();
            //var tdk_did      = $('#tdk_did').val();

            var equ_ids     = [];
            var equ_qtys    = {};
            var equ_namas   = {};
            var equ_tsdids  = {};
            var equ_ppids  = {};

            $(listEquipment).each(function(){             
              var name  = $(this).find('td:first').html().trim();
              var id    = $(this).find('input[id=dataId]').val();
              var qty   = $(this).find('input[id=qty]').val();
              var tsdid = $(this).find('input[id=tsdid]').val();
              var ppid = $(this).find('input[id=ppid]').val();
              var xname = name.split(' : ');
              equTxt += xname + '\n';

              equ_ids.push(id);
              equ_qtys[id]  = qty;
              equ_namas[id]   = name;
              equ_tsdids[id] = tsdid;
              equ_ppids[id] = ppid;
            });

            /* save ke temp table */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray', 
              regpid: REGPID, 
              tipe: 'equ', 
              id: equ_ids,
              qty: equ_qtys,
              text: equ_namas,
              tsdid: equ_tsdids,
              ppid: equ_ppids,
              doc_id: srt_doc_id,
              checksum: checksum,
            };
            
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
            }, 'json');

            dataTxt += equTxt;
          } else { /* jika tidak ada data, hapus data di temp_soap_data untuk tipe ini */
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'equ',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');
          }

          if ( dataTxt ) {
            $('#ADDORDER').editable('setValue', dataTxt);
            $('textarea[name=ORDER]').val(dataTxt);
            $('#dis_order').html('');
            //PatientNotes.saveSessionSOAP(REGPID, 'planning', 'ORDER', dataTxt);
            const isDone = await t.saveTempdata('planning', 'ORDER', dataTxt);
            if ( isDone ) {
              t.setSoapValue();
            }
          }
          else {
            $('#ADDORDER').editable('setValue', '');
            $('textarea[name=ORDER]').val('');
            $('#dis_order').html('. . . . . .');
            //PatientNotes.saveSessionSOAP(REGPID, 'planning', 'ORDER', '');
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'ORDER',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) { 
                $('#checksum').text(d.checksum);
                t.setSoapValue(); 
              } else { 
                console.log(d.msg); 
              } 
            }, 'json');
          }       
  
          closeModal();
          $('#myModal .modal-dialog').removeClass('modal-xl');
        }


      });
    });

    /* cancel order */
    $(document).off('click', '#cancelOrder').on('click', '#cancelOrder', function(){
      $('#paramLabSearch').autocomplete('destroy');
      $('#paramRadSearch').autocomplete('destroy');
      $('#paramHemoSearch').autocomplete('destroy');
      $('#myModal .modal-dialog').removeClass('modal-xl');
    });

    /* event saat klik parameter group disease pada modal order */
    $(document).off('click', '#lab-item-tpl').on('click', '#lab-item-tpl', function(){
      var ids   = $(this).attr('data-ids');
      var names = $(this).attr('data-names');
      var lgdid = $(this).attr('data-lgdid');
      ids   = ids.split(';');
      names = names.split(';');
      for ( var i = 0; i < names.length; i++ ) {
        PatientNotes.insertProcedure(ids[i], names[i], $('#labSelectedProcedures tbody'), lgdid);
      }

      var checklist = '<i class="fa fa-check text-danger font-xs"></i>';
      var check = this.innerHTML;

      if ( check.indexOf(checklist) == -1 )
        $(checklist).prependTo(this);

      return false;
    });

    /* event klik tab yg ada pada modal order */
    $(document).off('click','#tab_list a').on('click', '#tab_list a', function(){
      var id = $(this).attr('data-id'), cmd = '', tpl = '';
      if ( id == 'lab' ) {
        cmd = 'apiGetLabGroupDisease', tpl = 'tplRightBlockLab';
        PatientNotes.getRightBlock(cmd, tpl);
      } else {
        PatientNotes.setRightBlock('', '', $('.right-block'), true);
      }
    });

    /* untuk memprotek value textarea yg diinput dari form modal */
    $(document).off('keyup paste', '.comp_soap').on('keyup paste', '.comp_soap', function(){
      var id = $(this).attr('id');
      var temp_value = undefined;

      /* value yg dtidak bisa dihapus dari textarea */
      if ( id == 'subjective' )
        temp_value = Object.values(t.vars.subjective).join('\n'); 
      else if ( id == 'objective' )
        temp_value = Object.values(t.vars.objective).join('\n');
      else if ( id == 'assesment' )
        temp_value = Object.values(t.vars.assesment).join('\n');
      else if ( id == 'planning' )
        temp_value = Object.values(t.vars.planning).join('\n');
      else if ( id == 'intruksi' )
        temp_value = Object.values(t.vars.intruksi).join('\n');
  
      var existing_val  = $(this).val(); /* value keseluruhan dari textarea */
      var regex         = new RegExp("^" + temp_value, "i"); /* ini regular expression untuk value yg tidak bisa dihapusnya */

      if ( temp_value && !regex.test(existing_val) )
        $(this).val(temp_value);
    });
/*=================================================================================================== END SETUP ORDER =============================================*/


/*=========================================================================================================== SETUP ALERGI ==========================*/
    /* ALERGI MODAL */
    $(document).off('click', '#ALERGI, .r-addAlergi').on('click', '#ALERGI, .r-addAlergi', function(){
      
      var html = $('<div class="modal-body">').load(_PATH + '/modules/patient?cmd=apiGetTpl&filename=patient_alergi_form_new&regpid='+REGPID, function(res, stat, xhr){});

      /*openModal('tplModalAlergi');*/
      openModal(html, null, true);

      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xxl');

      /* ambil data dari temp_soap_data */
      $.get(_PATH + '/modules/patient/patient_notes', {cmd: 'getTempSoapData', regpid: REGPID, tipe: 'alg'}, function(data){
        if ( data.success ) {
          var d = data.data;
          initTableAlergiTempData(d)
        }
      }, 'JSON');
    });

    /* inputkan alergi ke textarea subjective */
    $(document).off('click', '#inputAlergi').on('click', '#inputAlergi', function(){
      var listAlergi  = $('#selectedAlergi tbody tr');
      var group       = $('#ALERGI').attr('data-group');
      var alergiTxt   = '';

      /* kalau ada data */
      if ( listAlergi.length > 0 )
      {
        var alg_ids       = [];
        var alg_namas     = {};
        var alg_severitys = {};
        var alg_nor       = {};
        var alg_tsdids    = {};
        var alg_other_notes   = {};


        var no = 1;

	var block = false;

        $(listAlergi).each(function(){
          var name      = $(this).find('td:first').text().trim();
          var nor       = $(this).find('input[id=nature_of_reaction]').val();
          var severity  = $(this).find('select[id=severity]').val();
          var tsdid     = $(this).find('#tsdid').val();
          var code_alergi = $(this).find('input[id=code_alergi]').val();
          var name        = $(this).find('input[id=name_alergi]').val();
          var category    = $(this).find('input[id=category]').val();
          var notes_alergi    = $(this).find('input[id=notes_alergi]').val();
          var reaction    = $(this).find('select[id=reaction]').val();
          var reaksi_alergi    = $(this).find('input[id=reaksi_alergi]').val();
          var ket_reaksi_alergi    = $(this).find('input[id=ket_reaksi_alergi]').val();
          var severity    = $(this).find('select[id=severity]').val();
          var clinical    = $(this).find('select[id=clinical]').val();
          var verif_stat    = $(this).find('select[id=verif_stat]').val();
          var tsdid       = $(this).find('#tsdid').val();

	  if(!reaction) {
		  alert('Inputan Reaction Manifestation wajib di isi!'); block=true; return false;
	  }
	  if(!severity) {
		  alert('Inputan Severity wajib di isi!'); block=true; return false;
	  }
	  if(!clinical) {
		  alert('Inputan Clinical Status wajib di isi!'); block=true; return false;
	  }
	  if(!verif_stat) {
		  alert('Inputan Verification Status wajib di isi!'); block=true; return false;
	  }

          let idsev = 3
          if(severity == 'mild'){
            idsev = 3
          }else if(severity == 'moderate'){
            idsev = 2
          }else if(severity == 'severee'){
            idsev = 1
          }
          
          alg_ids.push(no);
          alg_namas[no] = name;
          alg_severitys[no] = idsev;
          alg_nor[no] = reaction;
          alg_tsdids[no] = tsdid;

          let alergiData = code_alergi+'|||'+name+'|||'+notes_alergi+'|||'+category+'|||'+reaction+'|||'+reaksi_alergi+'|||'+ket_reaksi_alergi+'|||'+severity+'|||'+clinical+'|||'+verif_stat
          alg_other_notes[no] = alergiData;

          alergiTxt += name + '\n';

          no++;
        });

	if(block==true) return false;

        /* save ke temp table */
        var data = {
          cmd: 'saveTempDataSoapArray', 
          regpid: REGPID, 
          tipe: 'alg', 
          id: alg_ids,
          qty: alg_severitys,
          diag: alg_nor,
          text: alg_namas,
          notes: alg_other_notes,
          tsdid: alg_tsdids
        };
        $.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

      } 
      else /* kalau kosong */
      { 
        popConfirm('Pasien tidak mempunyai alergi?', function(c){
          if ( c == 'Yes' ) {
            // PatientNotes.setValueSOAP('subjective', 'alergi', '');
            
            /* hapus data di temp_soap_data */
            var checksum = $('#checksum').val();
            var data = {
              cmd: 'deleteTempDataSoap', 
              regpid: REGPID, 
              tipe: 'alg',
              checksum: checksum,
              JWT: _JWT
            };
            $.get(_PATH + '/modules/patient/patient_notes', data, function(d){ 
              if ( d.success ) {
                $('#checksum').text(d.checksum);
              }
              console.log(d.msg); 
            }, 'json');

            $('#ALERGI').editable('setValue', '');
            var et = $('#ALERGI').attr('data-emptytext');
            $('textarea[name=ALERGI]').text('');

            //PatientNotes.saveSessionSOAP(REGPID, group, 'ALERGI', '');
            closeModal();
            $('#myModal .modal-dialog').removeClass('modal-xl');
            $('#paramZatAktifSearch').autocomplete('destroy');
          }
        });
      }

      if ( alergiTxt.trim() ) {
        $('#ALERGI').editable('setValue', alergiTxt);
        $('textarea[name=ALERGI]').text(alergiTxt);
        // PatientNotes.setValueSOAP('subjective', 'alergi', alergiTxt);
        // PatientNotes.saveSessionSOAP(REGPID, group, 'ALERGI', alergiTxt);
        PatientNotes.saveTempdata(group, 'ALERGI', alergiTxt);
        closeModal();
        $('#myModal .modal-dialog').removeClass('modal-xl');
        $('#paramZatAktifSearch').autocomplete('destroy');
      }
    });
/*================================================================================================= END SETUP ALERGI ==========================*/
    
    $(document).off('click', '#VerifSOAP').on('click', '#VerifSOAP', function ()
    {
			let thisBtn = $(this);
      var id = $(this).attr('data-id');
      var source = $(this).attr('data-source');

      popConfirm('SOAP Akan Diverifikasi, Lanjutkan Proses ?', function (confirm)
      {
        if ( confirm == 'Yes' )
        {
          $.ajax({
            url       : _PATH + '/modules/patient/patient_notes',
            data      : { cmd : 'apiVerifSOAP', id: id, source: source, JWT: _JWT, inp: INP },
            dataType  : 'JSON',
            success   : function (d)
            {
              if ( d.success )
              {
								let verif_str = `<span class="text-muted" id="verifSoap">
										verified on <span class="text-primary">{|verif_date|}</span>
											at <span class="text-primary">{|verif_time|}</span>
										<strong>Oleh</strong> <span class="text-primary">{|verif_by|}</span>
									</span>`;
								verif_str = Mustache.render(verif_str, d.data);
								thisBtn.replaceWith(verif_str);
              }
              else
              {
                $.bigBox({
                  title : "Verifikasi",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated",
                  timeout : 3000
                });
              }
            }
          });
        }
      });
    });

    $(document).off('click', '#btnVerifDPJP').on('click', '#btnVerifDPJP', function ()
    {
      var adlid = $(this).attr('data-adlid');

      popConfirm('Askep Akan Diverifikasi, Lanjutkan Proses ?', function (confirm)
      {
        if ( confirm == 'Yes' )
        {
          $.ajax({
            url       : _PATH + '/modules/patient/patient_notes',
            data      : { cmd : 'apiVerifDPJP', adlid: adlid, JWT: _JWT, inp: INP },
            dataType  : 'JSON',
            success   : function (d)
            {
              if ( d.success )
              {
                window.location.reload();
              }
              else
              {
                $.bigBox({
                  title : "Verifikasi",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated",
                  timeout : 3000
                });
              }
            }
          });
        }
      });
    });


    $(document).off('click', '#btnPrnDocResume').on('click', '#btnPrnDocResume', function(){
      var url = $(this).attr('data-url'),
        is_scan = $(this).attr('data-scan'),
        is_old_templates = $(this).attr('data-old_templates');
        t.prnDocument(is_scan, is_old_templates, url);
      // $('#tabResume .resume-content').load(url+'&only_form_askep=1&caller=resume', function(res, stat, xhr){});
    });

/********************************************************* DOKUMEN ASSESMENT*/    
    $(document).off('click', '#btnViewDoc, #btnViewDocResume').on('click', '#btnViewDoc, #btnViewDocResume', function(){
      var url = $(this).attr('data-url'),
        is_scan = $(this).attr('data-scan'),
        is_old_templates = $(this).attr('data-old_templates');

      t.getLinkDocument(is_scan, is_old_templates, url);
    });

    $(document).off('click', '#btnPrnDoc').on('click', '#btnPrnDoc', function(){
      var url = $(this).attr('data-url'),
        is_scan = $(this).attr('data-scan'),
        is_old_templates = $(this).attr('data-old_templates');

      t.prnDocument(is_scan, is_old_templates, url);
    });

    $(document).off('click', '#btnPdfDoc').on('click', '#btnPdfDoc', function(){
			var url = $(this).attr('data-url'),
				is_upload = $(this).attr('data-upload'),
				is_scan = $(this).attr('data-scan'),
				is_old_templates = $(this).attr('data-old_templates');

			t.getLinkDocument(is_scan, is_old_templates, url, is_upload);
		});

    $(document).off('click', '#btnUpStat').on('click', '#btnUpStat', function(){
      var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        alid = $(this).attr('data-alid'),
        adlid = $(this).attr('data-adlid');
        id = regpid+'_'+pid+'_'+alid+'_'+adlid;

      NewWindow("index.php?mod=authentifikasi&mode=admin&autgid=20&id="+id+"&description=editstatusdokumen_regpid"+regpid+"_pid"+pid+"_alid"+alid+"_adlid"+adlid, "ganti_status", 600, 500, "no");
    });

    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
    $(document).off('click', '#btnBatalFinalDoc').on('click', '#btnBatalFinalDoc', function(){
      var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        alid = $(this).attr('data-alid'),
        adlid = $(this).attr('data-adlid');

      $.SmartMessageBox({
        title     : "Batal Final Dokumen?",
        content   : "Dokumen ini akan dikembalikan menjadi draft dan dapat diedit kembali. Lanjutkan?",
        buttons   : "[Tidak][Ya]"
      }, function (ButtonPress)
      {
        if (ButtonPress == "Ya") {
          t.batalFinalDocument(pid, regpid, regnum, alid, adlid);
        }
      });
    });
    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

    $(document).off('click', '#btnDelDoc, #btnDelDocResume').on('click', '#btnDelDoc, #btnDelDocResume', function(){
      var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        alid = $(this).attr('data-alid'),
        selfId = $(this).attr('id'),
        adlid = $(this).attr('data-adlid');

      $.SmartMessageBox({
        title     : "Hapus Dokumen ?",
        content   : "Alasan Hapus Dokumen...",
        buttons   : "[Tidak][Ya]",
        input     : "text",
        inputValue  : "",
        placeholder : "Isi Alasan"
      }, function (ButtonPress, Value)
      {
        if (ButtonPress == "Tidak") return 0;
  
        delete_note = Value;

        if ( selfId == 'btnDelDocResume' ) {
          t.delDocument(pid, regpid, regnum, alid, adlid, delete_note, true);
        } else {
          t.delDocument(pid, regpid, regnum, alid, adlid, delete_note);
        }

      });
    });

      $(document).off('click', '#btnCopyDoc, #btnCopyDocResume').on('click', '#btnCopyDoc, #btnCopyDocResume', function () {
    var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        alid = $(this).attr('data-alid'),
        selfId = $(this).attr('id'),
        adlid = $(this).attr('data-adlid');

    // Pilihan Cancel atau Lanjutan
    $.SmartMessageBox({
        title: "Salin Document?",
        content: "Apakah Anda ingin membatalkan dokumen lama atau melanjutkan?",
        buttons: "[Tutup][Cancel][Lanjutan]"
    }, function (ButtonPress) {
        if (ButtonPress == "Cancel") {
            // Set is_cancel = true untuk dokumen lama
            t.copyDocument(pid, regpid, regnum, alid, adlid, false, true);
        } else if (ButtonPress == "Lanjutan") {
            // Set is_cancel = false untuk dokumen lama
            t.copyDocument(pid, regpid, regnum, alid, adlid, false, false);
        }
    });
});

$(document).off('click', '#BtnSend, #BtnSendResume').on('click', '#BtnSend, #BtnSendResume', function () {

    var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        alid = $(this).attr('data-alid'),
        adlid = $(this).attr('data-adlid');

    $.SmartMessageBox({
        title: "Kirim Resume Medis?",
        content: "Resume medis yang sudah ditandatangani akan dikirim ke Portal. Lanjutkan?",
        buttons: "[Tidak][Kirim]"
    }, function (ButtonPress) {

        if (ButtonPress == "Kirim") {
            t.sendResume(pid, regpid, regnum, alid, adlid);
        }

    });

});

    $(document).off('click', '#back').on('click', '#back', function(){
      loadURL('#' + _AURL[1], $('div[id=content]'));
    });
/********************************************************* DOKUMEN ASSESMENT*/    

    /* S: HAPUS DATA TEMPORARY SPECIAL */
    $(document).off('click', '#deleteKonsulTemp').on('click', '#deleteKonsulTemp', function(){
      popConfirm('Data konsul sementara akan dihapus, lanjutkan?', function(c){
        if ( c == 'Yes' ) {
          var checksum = $('#checksum').val();
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiDeleteSpecialOrder', tipe:'konsul', regpid: REGPID, checksum:checksum},
            dataType: 'JSON',
            success: function(d) {
              if ( d.success ) {
                $.bigBox({
                  title : 'Proses berhasil',
                  content : 'Data konsul sementara telah dihapus',
                  color : "#65B065",
                  icon : "fa fa-check",
                  timeout: 3000
                });

                $('#checksum').text(d.checksum);
                $('#KONSUL').editable('setValue','');
                $('textarea[name=KONSUL]').text('');
                $('#deleteKonsulTemp').addClass('hidden');
              } else {
                $.bigBox({
                  title : "Terdapat kesalahan proses",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              }
            }
          });
        }
      });
    });

    $(document).off('click', '#deleteOKVKTemp').on('click', '#deleteOKVKTemp', function(){
      popConfirm('Data temporaray OK / VK akan dihapus, lanjutkan?', function(c){
        if ( c == 'Yes' ) {
          var tipe = $('#order_typeTemp').val();
          var checksum = $('#checksum').val();
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiDeleteSpecialOrder', tipe:tipe, regpid: REGPID, checksum:checksum},
            dataType: 'JSON',
            success: function(d) {
              if ( d.success ) {
                $.bigBox({
                  title : 'Proses berhasil',
                  content : 'Data OK / VK telah dihapus',
                  color : "#65B065",
                  icon : "fa fa-check",
                  timeout: 3000
                });

                $('#checksum').text(d.checksum);
                /* clear input */
                $('#ORDEROKVK').editable('setValue','');
                $('textarea[name=ORDEROKVK]').text('');
                $('#deleteOKVKTemp').addClass('hidden');
                $('#dis_orderokvk').html('. . . . . .');
                $('#order_idTemp').val('');
                $('#order_typeTemp').val('');
              } else {
                $.bigBox({
                  title : "Terdapat kesalahan proses",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              }
            }
          });
        }
      });
    });

    $(document).off('click', '#deletePrescripTemp').on('click', '#deletePrescripTemp', function(){
      popConfirm('Data temporaray prescription akan dihapus, lanjutkan?', function(c){
        if ( c == 'Yes' ) {
          var checksum = $('#checksum').val();
          $.ajax({
            url: _PATH + '/modules/patient/patient_notes',
            data: {cmd: 'apiDeleteSpecialOrder', tipe:'prescrip', regpid: REGPID, checksum:checksum},
            dataType: 'JSON',
            success: function(d) {
              if ( d.success ) {
                $.bigBox({
                  title : 'Proses berhasil',
                  content : 'Data prescription telah dihapus',
                  color : "#65B065",
                  icon : "fa fa-check",
                  timeout: 3000
                });

                $('#checksum').text(d.checksum);

                $('#PRESCRIP').editable('setValue','');
                $('textarea[name=PRESCRIP]').text('');
                $('#deletePrescripTemp').addClass('hidden');
                $('#dis_prescrip').html('. . . . . .');
                $('#kode_trans').val('');
              } else {
                $.bigBox({
                  title : "Terdapat kesalahan proses",
                  content : d.msg,
                  color : "#E43C3A",
                  icon : "fa fa-warning shake animated"
                });

                return false;
              }
            }
          });
        }
      });
    });
    /* E: HAPUS DATA TEMPORARY SPECIAL */

    /* S: REFRESH PAGE */
    $(document).off('click', '#refreshPage').on('click', '#refreshPage', function(){
      var _url = window.location.href;
      var _xurl = _url.replace('&tab=tabSOAP','');
      window.location.replace(_xurl + '&tab=tabSOAP');
      window.location.reload();
    });

    $(document).off('click', '#refreshPageDoctorWorklist').on('click', '#refreshPageDoctorWorklist', function(){
      window.location.hash = 'm/doctor/doctor_worklist';
    });
    /* E: REFRESH PAGE */

    /* myTask_template_soap */
    $(document).off('click','#template_soap').on('click', '#template_soap', function(){
      var doc_id = $('#soap_doc_id').val();
      if ( parseInt(doc_id) < 0 ) {
        child_window = window.open('index.php?mod=soap_object_select&roid=3&from=newsoap&doc_id='+doc_id, '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
        child_window.onunload = function(){ ClearCache(); };
      } else {
        alert('Silakan pilih dokter terlebih dahulu sebelum menggunakan template SOAP.');
        return false;
      }
    });

    /* add diagNURSEa */
    $(document).off('click', '.diagNURSEa').on('click', '.diagNURSEa', function(){
      window.open('index.php?mod=masterdata_ruprak_nh&cmd=diagnosa_keperawatan&from=SOAP&tipe=a','','width=840,height=620,menubar=yes,resizable=yes,scrollbars=yes');
    });

    /* add diagNURSEp */
    $(document).off('click', '.diagNURSEp').on('click', '.diagNURSEp', function(){
      window.open('index.php?mod=masterdata_ruprak_nh&cmd=diagnosa_keperawatan&from=SOAP&tipe=p','','width=840,height=620,menubar=yes,resizable=yes,scrollbars=yes');
    });

    /* readback  : onchange checkbox verif SOAP */
    $(document).off('change', '#need_verif').on('change', '#need_verif', function(){
      if ( this.checked ) {
        $.ajax({
          url: _PATH + '/modules/patient/patient_notes/',
          data: {cmd: 'apiGetListVerifikator', regpid:REGPID, JWT:_JWT},
          dataType: 'JSON',
          beforeSend: function() {
            $('.getting_dok_verif').removeClass('hidden');
          },
          complete: function() {
            $('.getting_dok_verif').addClass('hidden');
          },
          cache: false,
          success: function(data) {
            if ( data.success ) {
              /* munculkan block untuk combo dokter */
              $('.section_list_dokter_verif').removeClass('hidden');

              /* append data combo ke element */
              $('#combo_verifikator').html(data.data + '<i></i>');
            } else {
              $.bigBox({
                title : "Peringatan",
                content : data.msg,
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              return false;
            }
          }
        });
      } else {
        $('.section_list_dokter_verif').addClass('hidden');
        $('#combo_verifikator').html('');
      }
    });

    /* s : myTask : Fitur Save Temporary SOAP Perawat */
    $(document).off('change', 'textarea[name="subjective"],textarea[name="objective"],textarea[name="assesment"],textarea[name="planning"],textarea[name="intruksi"]')
               .on('change','textarea[name="subjective"],textarea[name="objective"],textarea[name="assesment"],textarea[name="planning"],textarea[name="intruksi"]', function(){
                  /* FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]:
                     field SBAR jangan ikut tersimpan sebagai temp data SOAP Perawat,
                     karena bikin tipe SOAP berubah jadi Perawat saat tab SOAP dibuka */
                  if ( $(this).hasClass('comp_sbar') ) return;

                  var name = $(this).attr('name'),
                      val  = $(this).val();
                  PatientNotes.saveTempdata('plain', name, val);
               });
    /* e : myTask : Fitur Save Temporary SOAP Perawat */

    if ($.fn.datepicker) {
      $('.datepicker').each(function() {
  
        var $this = $(this),
        dataDateFormat = $this.attr('data-dateformat') || 'dd.mm.yy';

        $this.datepicker({
          dateFormat  : dataDateFormat,
          prevText  : '<i class="fa fa-chevron-left"></i>',
          nextText  : '<i class="fa fa-chevron-right"></i>',
          todayBtn  : 'linked'
        });
        
        // clear memory reference
        $this = null;
      });
    }

    if ($.fn.timepicker) {
      $('input[mtype=pukul]').timepicker({
        minuteStep: 1,
        showMeridian: false,
        format: 'HH:mm',
      });
    }

    $(document).off('click', '#btnEsignDoc').on('click', '#btnEsignDoc', function () {
      var pid = $(this).attr('data-pid'),
      regpid = $(this).attr('data-regpid'),
      regnum = $(this).attr('data-regnum'),
      adlid = $(this).attr('data-adlid');
      popFullScreen2('index.php?mod=e_sign_nh&cmd=open_signed_document&regpid='+regpid+'&source=form_builder&reff_id='+adlid);
    });

    $(document).off('change', '.checkbox-reg-askep').on('change', '.checkbox-reg-askep', function(){
       if (!$.fn.DataTable.isDataTable('#tblAssesment')) {
	  PatientNotes.setDatatable();
       }else{
	  PatientNotes.updateData('reload');
       }
    });

  }, // End initEvent

  openRmeNasional: function(btn, emergency) {
    btn.prop('disabled', true);

    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiRmeNasionalOpen', pid: PID, regpid: REGPID, emergency: emergency},
      dataType: 'JSON',
      error: function() {
        btn.prop('disabled', false);
        $.bigBox({
          title : "Warning",
          content : "Gagal menghubungi layanan RME Nasional",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
      },
      success: function(d) {
        btn.prop('disabled', false);

        if ( d.success ) {
          NewWindow(d.url, "ssrme", "1200", "1000", "yes");
        } else {
          $.bigBox({
            title : "Warning",
            content : d.message,
            color : "#E43C3A",
            icon : "fa fa-warning shake animated"
          });
        }
      }
    });
  },

  setValueSOAP: function(id, kategori, data) {
    var v = undefined;
    var temp_value = undefined;

    if ( id == 'subjective' ) {
      temp_value = Object.values(this.vars.subjective).join('\n'); /* value yg tidak bisa dihapus dari textarea */
      this.vars.subjective[kategori] = (data) ? kategori +' : \n'+ data : '';
      v = Object.values(this.vars.subjective).join('\n');
    } else if ( id == 'objective' ) {
      temp_value = Object.values(this.vars.objective).join('\n'); /* value yg tidak bisa dihapus dari textarea */
      this.vars.objective[kategori] = (data) ? kategori +' : \n'+ data : '';
      v = Object.values(this.var.objective).join();
    } else if ( id == 'assesment' ) {
      temp_value = Object.values(this.vars.assesment).join('\n'); /* value yg tidak bisa dihapus dari textarea */
      this.vars.assesment[kategori] = (data) ? kategori +' : \n'+ data : '';
      v = Object.values(this.var.assesment).join('\n');
    } else if ( id == 'planning' ) {
      temp_value = Object.values(this.vars.planning).join('\n'); /* value yg tidak bisa dihapus dari textarea */
      this.vars.planning[kategori] = (data) ? kategori +' : \n'+ data : '';
      v = Object.values(this.var.planning).join('\n');
    } else if ( id == 'intruksi' ) {
      temp_value = Object.values(this.vars.intruksi).join('\n'); /* value yg tidak bisa dihapus dari textarea */
      this.vars.intruksi[kategori] = (data) ? kategori +' : \n'+ data : '';
      v = Object.values(this.var.intruksi).join('\n');
    }

    var existing_val = $(id).val(); /* value keseluruhan dari textarea */
    var freetext_val = '';

    if ( existing_val ) {
      if ( temp_value ) {
        freetext_val = existing_val.replace(temp_value,''); /* ini untuk mengambil value yg freetext / bukan dari input form modal */
      }
    }

    $('#'+id).val(v + freetext_val);
  },

  loadData: function ()
  {
    var tpl   = tplPatientNotes.innerHTML.trim();
    var data  = tplData.content.textContent.trim();

    if ( data !== undefined )
    {
      var fdata = data.replace('&quot;','``');
      data = $.parseJSON(fdata);
      /* ini cara sorting data json */
      if ( data['DataSOAP'] )
      {
//			console.log(data['DataSOAP']);
        data['DataSOAP'].sort(function (a, b)
        {
				//console.log(a['verif_by']);
				if(a['verif_by'] == ''){
           var _a = new Date(a['diag_date']+' '+a['diag_time']).getTime();
           var _b = new Date(b['diag_date']+' '+b['diag_time']).getTime();
				}else{
					//B: update ihsan kalo ada revisi jadi paling atas
          var _a = new Date((a['diag_date_ori'] || a['diag_date'])+' '+(a['diag_time_ori'] || a['diag_time'])).getTime();
          var _b = new Date((b['diag_date_ori'] || b['diag_date'])+' '+(b['diag_time_ori'] || b['diag_time'])).getTime();
				}
					//E: update ihsan
          //return (a['diag_time'] > b['diag_time']);
          //return (_a > _b);
          return _b - _a;
        });
      }

      var html = Mustache.render(tpl, data);
      //var nhtml = html.allReplace({'&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
      var nhtml = html.allReplace({'&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&'});
// ✅ replace disini (global)
nhtml = nhtml.replace(/\bHR\s*[:=]/g, 'PR =');
      $('#outputPatientNotes').html(nhtml);
      $('#outputPatientNotes').find('.more').each(function ()
      {
        var v = $(this).html();
        //var x = v.replace(/\r|\n/g, '<br />');
        //var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
        var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&', 'HR =':'PR ='});

        $(this).html(x);
      });
      $('#outputPatientNotes #head-soap').addClass('hidden');
      $('#outputPatientNotes').hide();
      $(`#outputPatientNotes-Dokter, #outputPatientNotes-Perawat`).html('');
      $('#outputPatientNotes').children().each(function () {
        if ($(this).prop('tagName').toLowerCase() === 'div') return;
        let source = $(this).attr('soap-source') === 'Dokter' ? 'Dokter' : 'Perawat';
        $(`#outputPatientNotes-${source}`).append($(this).clone());
      });
    }
  },

  getRightBlock: function(cmd, tpl) {
    /* GET DATA FOR RIGHT BLOCK */
    $.ajax({
      url: _PATH + '/modules/patient',
      data: {cmd: cmd, JWT:_JWT},
      dataType: 'JSON',
      async: false,
      cache: true,
      success: function(data) {
        PatientNotes.setRightBlock(tpl, data, $('.right-block'));
        return false;
      }
    });
  },

  setRightBlock: function(tpl, data, rb, clear=false) {
    var html = '';
    if ( !clear ) {
      tpl = eval(tpl);
      tpl = tpl.innerHTML.trim();
      html = Mustache.render(tpl, data);
    }
    $(rb).html(html);
    return false;
  },

  /* fungsi ini untuk config konten modal saat klik order pada SOAP > Planning */
  setupData: function(){
    var ret = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_form&from=soap&mdl=procedure&regpid='+REGPID+'&pid='+PID, function(res, stat, xhr){

                /* masukan data ICD ke tiap2 diagnosa klinik */
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();
                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {                  
                  $('#lab_diagnosa_klinik').text(icd);
                  $('#rad_diagnosa_klinik').text(icd);
                  $('#hemo_diagnosa_klinik').text(icd);
                  $('#rehab_diagnosa_klinik').text(icd);
                  $('#gizi_diagnosa_klinik').text(icd);
                }

                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'orders', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                    

                      $.each( data.data, function(kk,vv){
                        if ( kk == 'lab' )
                        {
                          $.each(vv, function(k, v){
                            if ( k !== 'perj' ) insertProcedure(v.data_id, v.data_text, $('#labSelectedProcedures tbody'), v.cito, v.tsdid, v.qty, false, v.ppid);
                          });

                          /* set doctor dari temp data */
                          $('#lab_tester_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#lab_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#lab_catatan_klinik').text(vv[0].notes);

                          if (vv[0].other_data) {
                            var {type, text} = JSON.parse(vv[0].other_data).conclucion

                            $('#type_con_lab').val(type).trigger('change')
                            $("[id^='finish_note_lab']").val(text)
                          }

                          /* perj_lab, jika order perjanjian maka harus autocheck dan isi tanggal perjanjian */
                          if ( vv.perj ) {
                            $('#cek_perj_lab').trigger('click');
                            $('#cek_perj_lab').prop('checked', true);
                            $('#tgl_perj_lab').val(vv.perj);
                          }
                        }
                        else if ( kk == 'lab_pa' )
                        {
                          $.each(vv, function(k, v){
                            if ( k !== 'perj' ) insertProcedure(v.data_id, v.data_text, $('#lab_paSelectedProcedures tbody'), v.cito, v.tsdid, v.qty, false, v.ppid);
                          });

                          /* set doctor dari temp data */
                          $('#lab_pa_tester_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#lab_pa_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#lab_pa_catatan_klinik').text(vv[0].notes);

                          /* perj_lab, jika order perjanjian maka harus autocheck dan isi tanggal perjanjian */
                          if ( vv.perj ) {
                            $('#cek_perj_lab_pa').trigger('click');
                            $('#cek_perj_lab_pa').prop('checked', true);
                            $('#tgl_perj_lab_pa').val(vv.perj);
                          }

                          // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] START
                          /* set field spesifik lab PA dari data_json */
                          if ( vv[0].data_json ) {
                            var labPaJson = typeof vv[0].data_json === 'string' ? JSON.parse(vv[0].data_json) : vv[0].data_json;

                            if ( labPaJson.bahan_berasal )
                              $('input[name="lab_pa_bahan_berasal"][value="' + labPaJson.bahan_berasal + '"]').prop('checked', true);
                            if ( labPaJson.bahan_berasal_lain )
                              $('#lab_pa_bahan_berasal_lain').val(labPaJson.bahan_berasal_lain);
                            if ( labPaJson.lokasi_sakit )
                              $('#lab_pa_lokasi_sakit').val(labPaJson.lokasi_sakit);
                            if ( labPaJson.mulai_fiksasi )
                              $('input[name="lab_pa_mulai_fiksasi"][value="' + labPaJson.mulai_fiksasi + '"]').prop('checked', true);
                            if ( labPaJson.reagen_fiksasi )
                              $('input[name="lab_pa_reagen_fiksasi"][value="' + labPaJson.reagen_fiksasi + '"]').prop('checked', true);
                            if ( labPaJson.reagen_fiksasi_lain )
                              $('#lab_pa_reagen_fiksasi_lain').val(labPaJson.reagen_fiksasi_lain);
                          }
                          // FT-222002-TC86154-CR_2360_-_Penyesuaian_Order_Lab_PA[AI] END
                        }
                        else if ( kk == 'rad' )
                        {
                          $.each(vv, function(k, v){
                            if ( k !== 'perj' ) insertProcedure(v.data_id, v.data_text, $('#radSelectedProcedures tbody'), v.cito, v.tsdid, v.qty, false, v.ppid);
                          });

                          /* set doctor dari temp data */
                          $('#rad_tester_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#rad_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#rad_catatan_klinik').text(vv[0].notes);

                          /* perj_lab, jika order perjanjian maka harus autocheck dan isi tanggal perjanjian */
                          if ( vv.perj ) {
                            $('#cek_perj_rad').trigger('click');
                            $('#cek_perj_rad').prop('checked', true);
                            $('#tgl_perj_rad').val(vv.perj);
                          }
                        }
                        else if ( kk == 'tdk' )
                        {
                          $.each(vv, function(k, v){
                            insertProcedure(v.data_id, v.data_text, $('#procedureSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                          });

                          /* set did dari temp data */
                          $('#tdk_did').val(vv[0].did);

                          /* set doctor dari temp data */
                          $('#procedureForm #tdk_doc_id').val(vv[0].doc_id);
			  
			  /* set perawat dari temp_data*/
                          $('#procedureForm #tdk_perawat_id').val(vv[0].perawat_id);
                        }
                        else if ( kk == 'hemo' )
                        {
                          $.each(vv, function(k, v){
                            insertProcedure(v.data_id, v.data_text, $('#hemoSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                          });

                          /* set doctor dari temp data */
                          $('#hemoForm #tdk_doc_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#hemo_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#hemo_catatan_klinik').text(vv[0].notes);
                        }
                        else if ( kk == 'rhb' )
                        {
													$.each(vv, function(k, v){
                            insertProcedure(v.data_id, v.data_text, $('#rehabSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                          });
													console.log(vv[0]);
                          /* set doctor dari temp data */
                          $('#rehabForm #tdk_doc_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#rehab_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#rehab_catatan_klinik').text(vv[0].notes);
                        }
                        else if ( kk == 'gizi' )
                        {
                          $('#giziForm #is_order').prop('checked', 'checked');

                          /* set doctor dari temp data */
                          $('#giziForm #tdk_doc_id').val(vv[0].doc_id);

                          /* set diagnosa klinik jika ada datanya */
                          if ( vv[0].other_notes )
                            $('#gizi_diagnosa_klinik').text(vv[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( vv[0].notes )
                            $('#gizi_catatan_klinik').text(vv[0].notes);
                        }
                        else if ( kk == 'equ' )
                        {
                          /* masukan parameter tdk ke list */
                          $.each(vv, function(k, v){
                            insertProcedure(v.data_id, v.data_text, $('#equipmentSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                          });                   

                          /* set doctor dari temp data */
                          $('#equipmentForm #tdk_doc_id').val(vv[0].doc_id);
                        }
                      })

                    }
                  }
                });
                

                /* temp other support data : mengambil data parameter tdk dari temp_data_soap */
                $('table[id$=SelectedProcedures]').each(function(){
                  if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='lab_paSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='thalaSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures' && $(this)[0].id!=null) /* s : coding_thalasemia */
                  {

                    var str = $(this)[0].id;                    
                    var res = str.replace("SelectedProcedures", "");

                    if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {                          
                      $('#'+res+'Form').find('textarea[id=supportnotes]').text(icd);
                    }

                    $.ajax({
                      url: _PATH + '/modules/patient/patient_notes',
                      data: {cmd: 'getTempSoapData', tipe: res, regpid:REGPID, JWT:_JWT},
                      dataType: 'JSON',
                      success: function(data) {
                        if ( data.success ) {

                          /* masukan parameter tdk ke list */
                        if (res=='endoscopy') {
                          $.each(data.data, function(k, v){
                            if ( v.ptiid_header > 0 ) {
                           } else {
                            insertProcedure(v.data_id, v.data_text+'||t', $('#'+str+' tbody'), false, v.tsdid, v.qty, v.anas_doc_id);
                           }
                          });
                        } else {
                          $.each(data.data, function(k, v){
                            insertProcedure(v.data_id, v.data_text, $('#'+str+' tbody'), false, v.tsdid, v.qty);
                          });
                        }

                          /* set doctor dari temp data */
                          $('#'+res+' #tdk_doc_id').val(data.data[0].doc_id);                         

                          /* set diagnosa klinik jika ada datanya */
                          if ( data.data[0].other_notes )
                            $('#'+res+'Form').find('textarea[id=supportnotes]').text(data.data[0].other_notes);

                          /* set catatan klinik jika ada datanya */
                          if ( data.data[0].notes )
                            $('#'+res+'Form').find('textarea[id=supportnotes_klinik]').text(data.data[0].notes);
                        }
                      }
                    });
                  }
                });

              });
    $('#myModal .modal-dialog').addClass('modal-xl');
    return ret;
  },

  saveSessionSOAP: function(regpid, group, id, txt) {
    if ( typeof(PatientNotes.vars.SOAP['data'][group]) == 'undefined' )
      PatientNotes.vars.SOAP['data'][group] = {};

      PatientNotes.vars.SOAP['data'][group][id] = txt;

    $.ajax({
      url: _PATH + '/modules/patient',
      data: {cmd: 'apiSaveSessionSOAP', JWT:_JWT, data:PatientNotes.vars.SOAP['data'], regpid:regpid},
      dataType: 'JSON',
      cache: false,
      success: function(data) {
        if ( data.success )
          console.log('Data SOAP saved');
        else
          console.log('Data SOAP failed to save');
      }
    });
  },

  saveTempdata: async function(grup, tipe, data) {
    return new Promise((resolve, reject) => {
      var checksum = $('#checksum').val();
      $.ajax({
        url: _PATH + '/modules/patient/patient_notes/',
        data: {cmd: 'apiSaveTempData', JWT:_JWT, grup:grup, tipe:tipe, data:data, regpid:REGPID, checksum: checksum},
        dataType: 'JSON',
        cache: false,
        success: function(data) {
          if ( data.success ) {
            $('#checksum').text(data.checksum);
            console.log('Data Temp Saved');
          }
          else
          {
            var ret_msg = data.msg.split(':::');

            if ( ret_msg[0] == 'checksum' ) {
              openModal('tplDeletedTempData');
            } else {
              $.bigBox({
                title : "Peringatan",
                content : ret_msg[0],
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
            }

            console.log('Temp Data SOAP failed to save');
          }

          resolve(true)
        }
      });
    })
  },

    saveTempdataPaket: async function(grup, tipe, data, id) {
    return new Promise((resolve, reject) => {
      var checksum = $('#checksum').val();
      $.ajax({
        url: _PATH + '/modules/patient/patient_notes/',
        data: {cmd: 'apiSaveTempData', JWT:_JWT, grup:grup, tipe:tipe, data:data, regpid:REGPID, checksum: checksum, prid:id},
        dataType: 'JSON',
        cache: false,
        success: function(data) {
          if ( data.success ) {
            $('#checksum').text(data.checksum);
            console.log('Data Temp Saved');
          }
          else
          {
            var ret_msg = data.msg.split(':::');

            if ( ret_msg[0] == 'checksum' ) {
              openModal('tplDeletedTempData');
            } else {
              $.bigBox({
                title : "Peringatan",
                content : ret_msg[0],
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
            }

            console.log('Temp Data SOAP failed to save');
          }

          resolve(true)
        }
      });
    })
  },

  clearSessionSOAP: function() {
    $.ajax({
      url: _PATH + '/modules/patient',
      data: {cmd: 'apiClearSessionSOAP', JWT:_JWT, regpid:REGPID},
      dataType: 'JSON',
      cache: false,
      success: function(data) {
        if ( data.success )
          console.log('Data Session SOAP cleared');
        else
          console.log('Data Session SOAP failed to clean');
      }
    });
  },

  insertProcedure: function(id, name, list, lgdid=false, cito=false) {
    var checkExist = $(list).find('tr[id=row-'+id+']').length;
    if ( checkExist > 0 ) {
      $.bigBox({
        title : "Procedures already added",
        content : name + " already on list",
        color : "#E43C3A",
        icon : "fa fa-warning shake animated"
      });
    } else {
      var item  = '<tr id="row-'+id+'">';

      if ( lgdid )
        item += '<input type="hidden" id="lgdid" value="'+lgdid+'" />';

      var checked = '';
      if ( cito )
        checked = 'checked';

      item += '<td>'+name+'</td>';
      item += '<td> \
                  <input type="hidden" name="qty" id="dataId" value="'+id+'" /> \
                  <input type="text" class="text-center" name="qty" id="qty" size="2" value="1" /> \
                </td>';
      item += '<td align="center"> \
                <label> \
                  <input type="checkbox" id="cito" class="checkbox style-3" '+checked+'> \
                  <span></span> \
                </label> \
              </td>';
      item += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteProcedure" row-id="'+id+'"></i> </td>';
      item += '</tr>';
      $(item).prependTo(list);
    }
  },

  getListTanggalSoap: function() {
    var data = {
      cmd: 'getListTanggalSoap',
      pid: PID,
      JWT: _JWT
    };

    var list = $('#ctnSoap .list-tanggal');
    $(list).html('');
    var ctn = '';

    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      dataType: 'JSON',
      data: data,
      cache: false,
      beforeSend: function() {
        $('.loading-stat-tgl').removeClass('hidden');
      },
      complete: function() {
        $('.loading-stat-tgl').addClass('hidden');
      },
      success: function(d) {
        if ( d.length > 0 ) {
          $.each(d.data, function(k, v){
              ctn += '<div class="btn btn-default col-xs-12 font-xs padding-5 tgl-soap" rel="tooltip" title="'+v.tipe+'" data-id="'+v.id+'"><b>'+v.dokter+'</b><br>'+v.tipe+' - '+v.tgl+'</div>';
          });
          $(list).append(ctn);

          if ( SUBTAB ) {
            PatientNotes.getSoapHistory(d.data[0].id, d.data[0].tipe);
          }
        }
      }
    });

    return false;
  },

  nl2br_js: function (str, is_xhtml) {
    if (typeof str === 'undefined' || str === null) {
        return '';
    }
    var breakTag = (is_xhtml || typeof is_xhtml === 'undefined') ? '<br />' : '<br>';
    return (str + '').replace(/([^>\r\n]?)(\r\n|\n\r|\r|\n)/g, '$1' + breakTag + '$2');
  },

  getSoapHistory: function(id, title){
    var list = $('.content-soap-history');

    var data = {
      cmd: 'getSoapHistory',
      id: id,
      title: title,
      JWT: _JWT
    };

    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      dataType: 'JSON',
      data: data,
      cache: false,
      beforeSend: function() {
        $('.loading-stat-data').removeClass('hidden');
      },
      complete: function() {
        $('.loading-stat-data').addClass('hidden');
      },
      success: function(d) {
        if ( d.success ) {

          var html = '', doc_name = d.doc_name, tgl_diag = d.tgl_diag, tipe = d.tipe;

          if ( title == 'Rawat Jalan' || title == 'Rawat Inap' ) {
            var sub = d.data.subjective, obj = d.data.objective, ass = d.data.assesment, pla = d.data.planning, int = d.data.intruksi;

            /* jika type nya object berarti data soap yg skrg, jadi harus diparsing dulu */
            if ( typeof(sub) == 'object' ) {
              html += '<table class="table-bordered font-xs" width="100%"> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>SUBJECTIVE</b></td> \
                        </tr>';

              /* loop subjective */
              $.each(sub, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>OBJECTIVE</b></td> \
                        </tr>';

              /* loop objective */
              $.each(obj, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>ASSESMENT</b></td> \
                        </tr>';

              /* loop assesment */
              $.each(ass, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>TARGET TERUKUR</b></td> \
                        </tr>';

              $.each(int, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>INTRUKSI</b></td> \
                        </tr>';

              /* loop planning */
              $.each(pla, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
                        </tr>';
              });

              

              /* loop intruksi */
              // $.each(pla_in, function(k,v){
              //   html += '<tr> \
              //             <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
              //             <td class="padding-5" valign="top">'+PatientNotes.nl2br_js(v)+'</td> \
              //           </tr>';
              // });

            } else { /* kalo ini berarti format rawat jalan yg lama */
              html += '<table class="table-bordered font-xs" width="100%"> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>SUBJECTIVE</b></td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top">'+sub+'</td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>OBJECTIVE</b></td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top">'+obj+'</td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>ASSESMENT</b></td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top">'+ass+'</td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>PLANNING</b></td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top">'+pla+'</td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>INTRUKSI</b></td> \
                        </tr> \
                        <tr> \
                          <td class="padding-5" colspan="2" valign="top">'+pla+'</td> \
                        </tr> \
                      </table>';
            }
          } else { /* ini data rawat inap */
            html = d.data;
          }

          $('.doc-name').text(doc_name);
          $('.tgl-diag').html('Added on <span class="text-primary">' + tgl_diag + '</span> <span style="padding: 3px 7px; background-color:#ff8c00" class="badge badge-primary">'+tipe+'</span>');
          $(list).html(html);
        }
      }
    });

    return false;
  },

  getData: function() {
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetPatientDocs', JWT: _JWT, regnum: REGNUM, pid: PID, regpid: REGPID },
      type    : 'GET', /* typena bisana GET uy ga bisa POST */
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              alert('Something wrong while retrieving data');
              return false;
            },

      success   : function (data, text) {/* expired JWT */
              if ( data.status == 'expired' ) {
                getToken(_JWT, 'PatientNotes', 'getData', {});
                return false;
              }
              else
              {
                if ( ! $.fn.DataTable.isDataTable( '#tblAssesment' ) )
                  PatientNotes.setDatatable(data);
              }
            },

          async   : false,
          cache   : false
    });
  },

  updateData: function(param = ''){
    $.ajax({
       url		: _PATH+'/modules/patient/patient_medical_document',
       data 		: { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: PID, regpid: REGPID, regnum: REGNUM, param: param, tipe: $('.checkbox-reg-askep:checked').val() },
       type 		: 'GET', // typena bisana GET uy ga bisa POST
       dataType	: 'JSON',
       error		: function (req, stat, err) {
	  alert('Something wrong while updating data');
	  return false;
       },
       success		: function (data) {
		$('#tblAssesment').DataTable().clear().draw();
		$('#tblAssesment').DataTable().rows.add(data);
		$('#tblAssesment').DataTable().draw();
       },
	async   : false,
	cache   : false	    
    });
  },

  setDatatable: function (data) {
    var breakpointDefinition = {
      tablet : 1024,
      phone : 480
    };
    var datatableHelper = undefined;
    $('#tblAssesment').dataTable({

      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
            "t"+
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

      // set autowidth
      "autoWidth" : true,

      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },

      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#tblAssesment'), breakpointDefinition);
        }
      },

      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },

      "drawCallback" : function(oSettings) {
	      var filter = $('.checkbox-reg-askep:checked').val() == 'dept' ? 8 : 2;
	      var api = this.api();
	      var rows = api.rows({ page: 'current' }).nodes();
	      var lastGroup = null;

	      // Loop semua baris
	      api.rows({ page: 'current' }).data().each(function (data, i) {
		      // Misalnya kita group berdasarkan kombinasi unit + dokter
		      var groupKey = data[10];
		      if (lastGroup !== groupKey) {
			      var groupDisplay = filter == 8 ? `${data[1]} - REG#${data[11]}` :groupKey;
			      $(rows).eq(i).before(
				      `<tr class="info"><td colspan="10">${groupDisplay}</td></tr>`
			      );
		      }
		      lastGroup = groupKey;
	     });

             datatableHelper.respond();
      },

      // set data
      "data": data,

      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          "targets": [0, 9],
          "visible": false
        },

        {
          "render": function( data, type, row, meta ) {
            var arr = row[6].split('|');
            var adlid = arr[0];
            var butuh_verif = arr[1];
            var is_verif = arr[2];
            var user_login = arr[3];
            var dpjp = arr[4];

            //alert(is_verif);

            if(butuh_verif == 't' && is_verif != 't' && (user_login == dpjp || IS_ADMIN == 1)){

              tpl1 = $.parseHTML(tplBtnVerifDPJP.innerHTML.trim());
              tpl1 = $(tpl1).attr({'data-adlid': adlid});
              tpl = tpl1[0].outerHTML ;

            }else if(butuh_verif == 't' && is_verif != 't' && ( user_login != dpjp || IS_ADMIN == 1)){
              tpl  = " Menunggu Verifikasi ";
            }else if (is_verif == 't'){
              tpl  = " Sudah Verifikasi ";
            }else{  
              tpl = " - ";
            }

            return tpl;
          },

          "targets": [6]
            },

            {
          "render": function( data, type, row, meta ) {
            var originalStatus = row[7]; // Menangkap nilai asli (draft/final) dari PHP
            
            var allowSendResume = row[12];
            var ifirm_id = row[13];
            var login_id = row[14];
            var resume_sent = row[15];  
            var arr = row[0].split('|');
            var is_doc_need_access = arr[13];

            console.log(resume_sent);
            
            var allowedFirm = [1000];
            var ALLOW_SEND_RESUME_WITHOUT_ESIGN = true;  
            
            var canShowSendResumeButton = ALLOW_SEND_RESUME_WITHOUT_ESIGN ? true : (row[9] == 2);
            
            var statusKirimHtml = '';

            // Jika tombol kirim muncul, baru kita tampilkan status kirimnya
            if (canShowSendResumeButton) {
                if ( (allowSendResume == 1 || login_id == 1) && is_doc_need_access === 't' && allowedFirm.includes(parseInt(ifirm_id)) ) {
                    
                    // Cek angka 1 (jika dari is_sent PHP) atau 't' (jika tipe text)
                    if (resume_sent == 1 || resume_sent == 't') {
                        statusKirimHtml = ' <br> <span class="label label-success" style="font-size: 90%; margin-top:4px; display:inline-block;"><i class="fa fa-check"></i> Terkirim</span>';
                    } else if (resume_sent == 'f') {
                        statusKirimHtml = ' <br> <span class="label label-warning" style="font-size: 90%; margin-top:4px; display:inline-block;"><i class="fa fa-clock-o"></i> Belum Terkirim</span>';
                    }
                }
            }

            // Menggabungkan status dokumen (draft/final) dengan status kirim dengan format vertikal atau dipisah pemisah vertikal
            return originalStatus + statusKirimHtml;
          },
          "targets": [7]
        },

        {
          "render": function( data, type, row, meta ) {
            var arr = row[0].split('|');
            var adlid = arr[0];
            var alid = arr[1];
            var pid = arr[2];
            var regnum = arr[3];
            var regpid = arr[4];
            var is_scan = arr[5];
            var is_upload = arr[6];
            var link = arr[7];
            var link_prn = arr[8];
            var is_form_builder = arr[9];
            var file_loc = arr[10];
            var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            var is_old_templates = arr[11];
            var is_final = arr[12];
            var is_doc_need_access = arr[13];
            var allowSendResume = row[12];
            var ifirm_id = row[13];
            var login_id = row[14];
            var resume_sent = row[15];

            var allowDelete = (is_doc_need_access !== 't');

            if (is_upload == 't') {
		var url_prn = `#m/patient/patient_medical_document/?cmd=viewAskepPdf&pid=${pid}&regpid=${regpid}&regnum=${regnum}&adlid=${adlid}`;
	    } else if (is_form_builder == 't' || is_scan == 't') {
              var url_prn = file_loc;
            } else {
              var url_prn = link_prn+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            }

            tpl1 = $.parseHTML(tplBtnViewDoc.innerHTML.trim());
            tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url, 'data-old_templates': is_old_templates});

            tpl2 = $.parseHTML(tplBtnPrnDoc.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-url': url_prn});

            tpl3 = $.parseHTML(tplBtnDelDoc.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

            tpl4 = $.parseHTML(tplBtnUpStat.innerHTML.trim());
            tpl4 = $(tpl4).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});
						tpl4 = [{ outerHTML: '' }];
						
            tpl5 = $.parseHTML(tplBtnPdfDoc.innerHTML.trim());
						tpl5 = $(tpl5).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-upload': is_upload, 'data-url': url_prn })

            tpl6 = $.parseHTML(tplBtnCopyDoc.innerHTML.trim());
            tpl6 = $(tpl6).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

            tpl7 = $.parseHTML(tplBtnEsignDoc.innerHTML.trim());
            tpl7 = $(tpl7).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

            tpl8 = $.parseHTML(tplBtnSendResume.innerHTML.trim());
            tpl8 = $(tpl8).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
            tpl9 = $.parseHTML(tplBtnBatalFinal.innerHTML.trim());
            tpl9 = $(tpl9).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});
            var esign_status = row[9];
            var batalFinalBtn = (is_final == 't' && CAN_BATAL_FINAL == 't' && esign_status == -1) ? tpl9[0].outerHTML : '';
            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

            //console.log(arr[6] + ' => ' + url);

            var allowedFirm = [1000];

            tpl = '';
            // if (row[9] != -1) {

            var ALLOW_SEND_RESUME_WITHOUT_ESIGN = false;  // Untuk testing saja
            
            var canShowSendResumeButton = false;
            
            if (ALLOW_SEND_RESUME_WITHOUT_ESIGN) {
                // Tampilkan tombol meski belum e-sign
                canShowSendResumeButton = true;
            } else {
                // Hanya tampilkan jika sudah e-sign final
                canShowSendResumeButton = (row[9] == 2);
            }
            
            if (canShowSendResumeButton) {
              tpl += tpl7[0].outerHTML;  // Tombol E-Sign
 
              // ====== TAMPILKAN TOMBOL SEND RESUME JIKA AUTHORIZED ======
              if ( (allowSendResume == 1 || login_id == 1) && is_doc_need_access === 't' && allowedFirm.includes(parseInt(ifirm_id)) ) {
                  tpl += tpl8[0].outerHTML;  // Tombol Send Resume
              } else {
                  tpl8 = $(tpl8).prop('disabled', true)
                                .attr('title','Anda tidak memiliki otorisasi untuk mengirim dokumen resume');
                  tpl += tpl8[0].outerHTML;
              }
 
              tpl2.hide();
            }

           if (is_upload == 't') 
						{
							if (is_final == 't') {
								tpl +=  tpl5[0].outerHTML + tpl4[0].outerHTML + tpl6[0].outerHTML + batalFinalBtn;
              } else {
								tpl += tpl5[0].outerHTML + tpl6[0].outerHTML; 
              }

              if (allowDelete) {
                tpl += tpl3[0].outerHTML;
              }
						} 
						else if (is_scan == 'f' && is_form_builder == 'f')
            {
              if (is_final == 't') {
                tpl += tpl1[0].outerHTML + tpl4[0].outerHTML + tpl6[0].outerHTML + batalFinalBtn;
              } else {
                tpl += tpl1[0].outerHTML + tpl6[0].outerHTML;
              }

              if (allowDelete) {
                tpl += tpl3[0].outerHTML;
              }
            }
            else if (is_scan == 't' || is_form_builder == 't')
            {
              if (is_final == 't') {
                tpl += tpl2[0].outerHTML + tpl4[0].outerHTML + tpl6[0].outerHTML + batalFinalBtn;
              }else {
                tpl += tpl2[0].outerHTML + tpl6[0].outerHTML;
              }

              if (allowDelete) {
                tpl += tpl3[0].outerHTML;
              }
            }
            else
            {
              if (is_final == 't') {
                tpl += tpl1[0].outerHTML + tpl2[0].outerHTML + tpl4[0].outerHTML + tpl6[0].outerHTML + batalFinalBtn;
              } else {
                tpl += tpl1[0].outerHTML + tpl2[0].outerHTML + tpl6[0].outerHTML;
              }

              if (allowDelete) {
                tpl += tpl3[0].outerHTML;
              }
            }

            return tpl;
          },

          "targets": [10]
        },

        // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
        { className: "text-center", "targets": [1, 4, 5, 6, 7, 8] },
        {
          "targets": [8],
          "visible": $('#is_use_esign_configs').val() == 't',
        },
      ]
    });
  },

  getDataDocument: function () {

    var provider = 0;
    if ( IS_PERAWAT )
      provider = 1;
    else if ( IS_DOKTER )
      provider = 2;

    $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiGetGroupProvider',
      function (data)
      {
            console.log(data);
              var items = [];
              items.push( "<li class='nav-item active'><a href='#tab-table1' data-toggle='tab' class='nav-link active' id='tab_ri' data-id='' data-name='group_provider' data-var=''>ALL</a></li>" );
                      $.each( data, function( key, val ) {
                            console.log('push',key,val.apgname);
                            items.push( "<li class='nav-item'><a href='#tab-table1' data-toggle='tab' class='nav-link' id='tab_ri' data-id='" + val.apgid + "' data-name='group_provider' data-var='" + val.apgname + "'>" + val.apgname + "</a></li>" );
                      });

                      $( "<ul/>", {
                        "class": "nav nav-tabs",
                        html: items.join( "" )
                      }).appendTo( "#tabsgroup" );
      }, 'json'
    );

    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetDocs', JWT: _JWT, regnum: REGNUM, pid: PID, regpid: REGPID, provider: provider },
      type    : 'GET', /*typena bisana GET uy ga bisa POST*/
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              alert('Something wrong while retrieving data');
              return false;
            },

      success : function (data, text) { /*expired JWT*/
            if ( data.status == 'expired' ) {
              getToken(_JWT, 'PatientNotes', 'getData2',{});
              return false;
            }
            else
            {
              if ( ! $.fn.DataTable.isDataTable( '#tblDocs' ) )
                PatientNotes.setDatatableDocument(data);
            }
          },

          async   : false,
          cache   : false
    });
  },

  setDatatableDocument: function (data) {
    var groupColumn = 5;
    $('#tblDocs').dataTable({

      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
            "t"+
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

      // set autowidth
      "autoWidth" : true,

      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },

      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!this.datatableHelper) {
          this.datatableHelper = new ResponsiveDatatablesHelper($('#tblDocs'), this.breakpointDefinition);
        }
      },

      "rowCallback" : function(nRow) {
        this.datatableHelper.createExpandIcon(nRow);
      },

      "drawCallback" : function(oSettings) {
        this.datatableHelper.respond();

        // B : add cv 01102020, custom row grouping datatable
          // var api = this.api();
          // var rows = api.rows( {page:'current'} ).nodes();
          // var last=null;

          // api.column(groupColumn, {page:'current'} ).data().each( function ( group, i ) {
          // if ( last !== group ) {
          // $(rows).eq( i ).before(
          // '<tr class="group"><td colspan="10">'+group+'</td></tr>'
          // );

          // last = group;
          // }
          // } );
        // E : add cv 01102020, custom row grouping datatable
      },

      // set data
      "data": data,

      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          "targets": [0],
          "visible": false
        },
        {
          "targets": [3],
          "visible": false
        },

            {
              "render": function( data, type, row, meta ) {
                var arr = row[0].split('|');
                var alid = arr[0];
                var pid = arr[1];
                var regnum = arr[2];
                var regpid = arr[3];
                var is_scan = arr[4];
                var is_old_templates = arr[5];
                var link = arr[6];
                var is_doc_need_access = arr[7];
                var totalUsed = row[11];
                var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid;

                tpl = $.parseHTML(tplBtnChooseDoc.innerHTML.trim());

                //console.log('is_doc_access ' +is_doc_need_access);

                if (is_doc_need_access === 't' && !IS_DOKTER) {
                  if(totalUsed != null) tpl = $(tpl).append(` <b>${totalUsed}</b>`);
                  $(tpl)
                    .addClass('disabled')
                    .attr('href', 'javascript:void(0)')
                    .on('click', function (e) {
                      e.preventDefault();
                      $.bigBox({
                        title   : "Akses Ditolak",
                        content : "Dokumen ini hanya dapat dibuat oleh Dokter.",
                        color   : "#E43C3A",
                        icon    : "fa fa-warning shake animated",
                        timeout : 3000
                      });
                    });
                } else {
                  if(totalUsed != null) tpl = $(tpl).append(` <b>${totalUsed}</b>`);
                  tpl = $(tpl).attr({'tabs': 'document','data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-scan': is_scan, 'data-old_templates': is_old_templates, 'data-url':url});
                }

                //if(totalUsed != null) tpl = $(tpl).append(` <b>${totalUsed}</b>`);
                //tpl = $(tpl).attr({'tabs': 'document','data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-scan': is_scan, 'data-old_templates': is_old_templates, 'data-url':url});

                return tpl[0].outerHTML;
              },

              "targets": [7]
            },
            {
          targets: [9],
      visible: false,
        },



            // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
            { className: "text-center", "targets": [1, 4, 5, 6, 7] }
        ]
    });

    var table = $('#tblDocs').DataTable();
		var def_provider = $("#def_provider").val();
    $("#dropdown").each( function ( i ) {
      var select = $('<select class="form-control input-sm"><option value="" >Show All</option></select>')
        .appendTo( $(this).empty() )
        .on( 'change', function () {
            table.column( 6 )
                .search( $(this).val() )
                .draw();
        } );

      table.column( 6 ).data().unique().sort().each( function ( d, j ) {
				if (d == def_provider) {
          var sel = 'selected';
        }else{
          var sel = '';
        }
        select.append( '<option value="'+d+'" '+sel+'>'+d+'</option>' )
      } );
      } );

    var tableTabs = $('#tblDocs').DataTable();

    $(document).off('click', '.nav-link').on('click', '.nav-link', function ()
    {
    var name    = $(this).attr('data-name'),
    id      = $(this).attr('data-id'),
    val     = $(this).attr('data-var');
    console.log('xxx : '+name,id,val);
    table.column( 9 )// apgid ada di col 9, bisa di ubah sesuai col di datatable nya aja
    .search( val )
    .draw();
    });
  },

  getLinkDocument: function (is_scan, is_old_templates, url, is_upload=false) {
    $('#myModal .modal-dialog').removeClass('modal-xl');
    if (is_scan == 't' || is_old_templates == 'f' || is_upload == 't') {
      window.location.hash = url;
      window.location.reload();
    } else {
      closeModal();
      loadURL(url, $('div#content-assesment'));
    }
  },

  setCatperTab: function(){
		let all = $('#all_catper').data('current') == 't' ? 't' : 'f';
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiGetCatper', pid:PID, regpid:REGPID, JWT: _JWT, all },
      dataType: 'JSON',
      success: function(d) {
        if ( d.success ) {
					$('#tblCatper').DataTable().clear().destroy();
					PatientNotes.setCatperDatatable(d.data);
					return true;
          if ( ! $.fn.DataTable.isDataTable( '#tblCatper' ) ) {
            PatientNotes.setCatperDatatable(d.data);
          } else {
            $('#tblCatper').DataTable().clear().draw();
            $('#tblCatper').DataTable().rows.add(d.data);
            $('#tblCatper').DataTable().draw();
          }
        }
      }
    });
  },

    setSatusehatTab: function(){
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: PID, regpid: REGPID, kode_askep_satusehat: 'FSMIX00028'},
      type    : 'GET', /* typena bisana GET uy ga bisa POST */
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              alert('Something wrong while retrieving data');
              return false;
            },

      success   : function (data, text) {/* expired JWT */
              if ( data.status == 'expired' ) {
                getToken(_JWT, 'PatientNotes', 'setSatusehatTab', {});
                return false;
              }
              else
              {
                if ( ! $.fn.DataTable.isDataTable( '#tblListSatusehat' ) ) {
                  PatientNotes.setDatatableSatusehat(data);
                } else {
                  $('#tblListSatusehat').DataTable().clear().draw();
                  $('#tblListSatusehat').DataTable().rows.add(data);
                  $('#tblListSatusehat').DataTable().draw();
                }
              }
            },

          async   : false,
          cache   : false
    });
  },

  setDatatableSatusehat: function (data) {
    var breakpointDefinition = {
      tablet : 1024,
      phone : 480
    };
    var datatableHelper = undefined;
    $('#tblListSatusehat').dataTable({

      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f>>"+
            "t"+
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6 hidden'p>>",

      // set autowidth
      "autoWidth" : true,

      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },

      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#tblListSatusehat'), breakpointDefinition);
        }
      },

      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },

      "drawCallback" : function(oSettings) {
        datatableHelper.respond();
      },

      // set data
      "data": data,

      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          "targets": [0],
          "visible": false
        },
	{
	 "render": function( data, type, row, meta ) {
            return row[3];
          },
          "targets": [2]
        },
	{
         "render": function( data, type, row, meta ) {
            return row[4];
          },
          "targets": [3]
        },
	{
         "render": function( data, type, row, meta ) {
            return row[6];
          },
          "targets": [4]
        },
        {
          "render": function( data, type, row, meta ) {
            var arr = row[0].split('|');
            var adlid = arr[0];
            var alid = arr[1];
            var pid = arr[2];
            var regnum = arr[3];
            var regpid = arr[4];
            var is_scan = arr[5];
            var link = arr[6];
            var link_prn = arr[7];
            var is_form_builder = arr[8];
            var file_loc = arr[9];
            var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            var is_old_templates = arr[10];

            if (is_form_builder == 't' || is_scan == 't') {
              var url_prn = file_loc;
            }
            else {
              var url_prn = link_prn+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            }

            tpl1 = $.parseHTML(tplBtnViewDoc.innerHTML.trim());
            tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url, 'data-old_templates': is_old_templates, 'id': 'btnViewDocResume'});

            tpl2 = $.parseHTML(tplBtnPrnDoc.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-url': url_prn, 'id': 'btnPrnDocResume'});

            tpl3 = $.parseHTML(tplBtnDelDoc.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'id': 'btnDelDocResume'});

            //console.log(arr[6] + ' => ' + url);
            if (is_scan == 'f' && is_form_builder == 'f')
              tpl = tpl1[0].outerHTML + tpl3[0].outerHTML;
            else if (is_scan == 't' || is_form_builder == 't')
              tpl = tpl2[0].outerHTML + tpl3[0].outerHTML;
            else
              tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;

            return tpl;
          },

          "targets": [5]
        },

        // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
        { className: "text-center", "targets": [1, 5] }
      ]
    });
  },

  // FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] START
  setImunisasiTab: function(){
    var t = this;
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: PID, regpid: REGPID, alid: 890, tipe: 'pid'},
      type    : 'GET',
      dataType: 'JSON',
      error   : function(req, stat, err){
        alert('Something wrong while retrieving data');
        return false;
      },
      success : function(data, text){
        if (data.status == 'expired') {
          getToken(_JWT, 'PatientNotes', 'setImunisasiTab', {});
          return false;
        } else {
          if (!$.fn.DataTable.isDataTable('#tblListImunisasi')) {
            t.setDatatableImunisasi(data);
          } else {
            $('#tblListImunisasi').DataTable().clear().draw();
            $('#tblListImunisasi').DataTable().rows.add(data);
            $('#tblListImunisasi').DataTable().draw();
          }
        }
      },
      async : false,
      cache : false
    });
  },

  setDatatableImunisasi: function(data){
    var breakpointDefinition = {
      tablet: 1024,
      phone: 480
    };
    var datatableHelper = undefined;
    $('#tblListImunisasi').dataTable({
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f>>"+
            "t"+
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6 hidden'p>>",
      "autoWidth": true,
      "oLanguage": {
        "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },
      "preDrawCallback": function(){
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#tblListImunisasi'), breakpointDefinition);
        }
      },
      "rowCallback": function(nRow){
        datatableHelper.createExpandIcon(nRow);
      },
      "drawCallback": function(oSettings){
        datatableHelper.respond();
      },
      "data": data,
      "columnDefs": [
        { "targets": [0], "visible": false },
        {
          "render": function(data, type, row, meta){
            return row[11]; // no_reg
          },
          "targets": [2]
        },
        {
          "render": function(data, type, row, meta){
            return row[2]; // listname (nama dokumen)
          },
          "targets": [3]
        },
        {
          "render": function(data, type, row, meta){
            return row[5]; // input_by
          },
          "targets": [4]
        },
        {
          "render": function(data, type, row, meta){
            var arr    = row[0].split('|');
            var adlid  = arr[0];
            var alid   = arr[1];
            var pid    = arr[2];
            var regnum = arr[3];
            var regpid = arr[4];
            var is_scan         = arr[5];  // arr[6]=is_upload (dilewati)
            var is_old_templates = arr[11];

            var url_prn = arr[8]; 

            tpl1 = $.parseHTML(tplBtnViewDoc.innerHTML.trim());
            tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url_prn, 'data-old_templates': is_old_templates, 'id': 'btnViewDocImunisasi'});
 
            return tpl1[0].outerHTML;
          },
          "targets": [5]
        },
        { className: "text-center", "targets": [1, 5] }
      ]
    });
  },
  // FT-225330-Melakukan_penyesuaian_Fitur_Immunization_untuk_Satu_Sehat[AI] END


  setResumeTab: function(){
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetPatientDocs', JWT: _JWT, regnum: REGNUM, pid: PID, regpid: REGPID, alid: 5, from: 'tab-resume'},
      type    : 'GET', /* typena bisana GET uy ga bisa POST */
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              alert('Something wrong while retrieving data');
              return false;
            },

      success   : function (data, text) {/* expired JWT */
              if ( data.status == 'expired' ) {
                getToken(_JWT, 'PatientNotes', 'setResumeTab', {});
                return false;
              }
              else
              {
                if ( ! $.fn.DataTable.isDataTable( '#tblListResume' ) ) {
                  PatientNotes.setDatatableResume(data);
                } else {
                  $('#tblListResume').DataTable().clear().draw();
                  $('#tblListResume').DataTable().rows.add(data);
                  $('#tblListResume').DataTable().draw();
                }
              }
            },

          async   : false,
          cache   : false
    });
  },

  setDatatableResume: function (data) {
    var breakpointDefinition = {
      tablet : 1024,
      phone : 480
    };
    var datatableHelper = undefined;
    $('#tblListResume').dataTable({

      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f>>"+
            "t"+
            "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6 hidden'p>>",

      // set autowidth
      "autoWidth" : true,

      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },

      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#tblListResume'), breakpointDefinition);
        }
      },

      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },

      "drawCallback" : function(oSettings) {
        datatableHelper.respond();
      },

      // set data
      "data": data,

      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          "targets": [0],
          "visible": false
        },
				{
          "render": function( data, type, row, meta ) {
            var arr = row[4];
						tpl = arr;
            return tpl;
          },

          "targets": [3]
        },
        {
          "render": function( data, type, row, meta ) {
            var arr = row[0].split('|');
            var adlid = arr[0];
            var alid = arr[1];
            var pid = arr[2];
            var regnum = arr[3];
            var regpid = arr[4];
            var is_scan = arr[5];
						var is_upload = arr[6];
            var link = arr[7];
            var link_prn = arr[8];
            var is_form_builder = arr[9];
            var file_loc = arr[10];
            var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            var is_old_templates = arr[11];
            if (is_form_builder == 't' || is_scan == 't') {
              var url_prn = file_loc;
            }
            else {
              var url_prn = link_prn+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            }

            tpl1 = $.parseHTML(tplBtnViewDoc.innerHTML.trim());
            tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url, 'data-old_templates': is_old_templates, 'id': 'btnViewDocResume'});

            tpl2 = $.parseHTML(tplBtnPrnDoc.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-url': url_prn, 'id': 'btnPrnDocResume'});

            tpl3 = $.parseHTML(tplBtnDelDoc.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'id': 'btnDelDocResume'});

            tpl4 = $.parseHTML(tplBtnCopyDoc.innerHTML.trim());
            tpl4 = $(tpl4).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'id': 'btnCopyDocResume'});

            //console.log(arr[6] + ' => ' + url);
            if (is_scan == 'f' && is_form_builder == 'f')
              tpl = tpl1[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
            else if (is_scan == 't' || is_form_builder == 't')
              tpl = tpl2[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
            else
              tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;

            return tpl;
          },

          "targets": [4]
        },

        // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
        { className: "text-center", "targets": [1, 4] }
      ]
    });
  },
  setCatperDatatable: function(data){
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};
		console.log({
			"targets": [0],
			"visible": $('#all_catper').data('current') == 't',
		});

    $('#tblCatper').dataTable({
      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      // set autowidth
      "autoWidth" : false,
      // custom label search dengan glyphicon
      "oLanguage": {
         "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
      },
      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#tblCatper'), breakpointDefinition);
        }
      },
      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },
      "drawCallback" : function(oSettings) {
        datatableHelper.respond();
      },

      "columns": [
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''}
      ],

      // set data
      "data": data,

      "columnDefs": [
        {
          "targets": [1, 2],
          "visible": $('#all_catper').data('current') == 't',
        },
        {
          render: function ( data, type, row, meta ) {

						let btnRev = '<a class="btn btn-default btn-xs font-xs" id="revCatper" data-id="'+data+'" title="Revisi Catatan Perawat"> <i class="fa fa-edit"></i> </a> &nbsp;';
						let btnLog = '<a class="btn btn-default btn-xs font-xs" id="logCatper" data-id="'+data+'" title="Log Revisi Catatan Perawat"> <i class="fa fa-clock-o"></i> </a> &nbsp;';
						let btnDel = '<a class="btn btn-default btn-xs font-xs" id="delCatper" data-id="'+data+'" title="Hapus Catatan Perawat"> <i class="fa fa-times"></i> </a> &nbsp;';
 						if(row[8]=='t'){
 							return btnRev + btnLog + btnDel;
						}else{
							return btnLog;
						}
          },
          targets: 7,
        }
      ]
    });

  },

  setvaluePrescription: function(data, kode_trans) {
    PatientNotes.setCheksum('RESEP');
    PatientNotes.setSoapValue();
    //$('input[id=kode_trans]').val(kode_trans);
    //$('textarea[name=PRESCRIP]').text(data);
    //$('#PRESCRIP').editable('setValue', data);
    // PatientNotes.saveSessionSOAP(REGPID, 'planning', 'PRESCRIP', data);
    // PatientNotes.saveSessionSOAP(REGPID, 'planning', 'kode_trans', kode_trans);
  },

  setCheksum: function(tipe){
    var checksum = $('#checksum').val();

    var data = {
      cmd: 'apiSetChecksum',
      regpid : REGPID,
      tipe : tipe,
      checksum: checksum
    };

    $.ajax({
      url: _PATH + '/modules/patient/patient_notes/',
      data: data,
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $('#checksum').text(d.checksum);
          console.log(d.msg);
        } else {
          $.bigBox({
            title : "Terdapat kesalahan",
            content : d.msg,
            color : "#E43C3A",
            icon : "fa fa-warning shake animated"
          });
          return false;
        }
      }
    });
  },
  
  cekChecksum: function(tipe){
    var checksum = $('#checksum').val();

    var data = {
      cmd: 'apiCekChecksum',
      regpid : REGPID,
      tipe : tipe,
      checksum: checksum
    };

    $.ajax({
      url: _PATH + '/modules/patient/patient_notes/',
      data: data,
      dataType: 'JSON',
      success: function(d){
        /*if ( d.success ) {
          $('#checksum').text(d.checksum);
          console.log(d.msg);
        } else {
          $.bigBox({
            title : "Terdapat kesalahan",
            content : d.msg,
            color : "#E43C3A",
            icon : "fa fa-warning shake animated"
          });
          return false;
        }*/
        if ( !d.success ) {
          if ( d.msg == 'please_relogin' ) {
            var x = screen.width/2 - 450/2; 
            var y = screen.height/2 - 500/2; 
            window.open('login.php?mod=mainlogin&submod=yes', 'blew', 'width=450, height=400,left='+x+',top='+y);
          } else if ( d.msg == 'permission_denied' ) {
            openModal('tplPermissionDenied');
          } else {
            openModal('tplDeletedTempData');
          }
        }

      }
    });

  },

  prnDocument: function (is_scan, is_old_templates, Url) {

    console.log(Url);

    if (Url.indexOf('viewAskepForm') !== -1) {
      location.href = "index5.php#"+Url;
      return;
    }

    w = window.parent.screen.width;
    h = window.parent.screen.height;
    jendela = window.open("", "jendela", "menubar=no, resizable=yes, scrollbars=yes, width=" + (w - 15) + ", height=" + (h - 60));
    jendela.location.replace(Url);
    jendela.moveTo(0, 0);

    if (parseInt(navigator.appVersion) >= 4) jendela.window.focus();
  },

  delDocument: function (pid, regpid, regnum, alid, adlid, note, resume=false) {
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiDeleteDocument', JWT: _JWT, pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid, note: note },
      type    : 'GET', // typena bisana GET uy ga bisa POST
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              return false;
            },

      success   : function (data, text) {
              // expired JWT
              if ( data.status == 'expired' )
              {
                getToken(_JWT, 'PatientNotes', 'delDocument', { pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid, note: note });
                return false;
              }
              else
              {
                title = data.title;
                content = data.msg;

                if (data.success)
                {
                  if ( resume ) {
                    PatientNotes.setResumeTab();

                    if ( _interval ){
                      clearInterval(_interval);
                    }
                    _interval = setInterval(function(){ PatientNotes.setResumeTab(); }, 30000);

                    $('#tabResume .resume-content').load(_PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid='+PID+'&regnum=&regpid='+REGPID+'&alid=5&only_form_askep=1&caller=resume', function(res, stat, xhr){});
                  } else {
                    PatientNotes.getData('reload');
                  }

                  color = "#739E73";
                  icon = "fa fa-check";
                }
                else
                {
                  color = "#C46A69";
                  icon = "fa fa-warning shake animated";
                }

                $.bigBox({
                  title : title,
                  content : content,
                  color : color,
                  icon : icon,
                  timeout : 3000
                });
              }
            },

      async   : false,
      cache   : false
    });
		window.location.reload();
  },


  // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
  batalFinalDocument: function (pid, regpid, regnum, alid, adlid) {
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiCancelFinalDocument', JWT: _JWT, pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid },
      type    : 'GET',
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              return false;
            },

      success   : function (data, text) {
              if ( data.status == 'expired' )
              {
                getToken(_JWT, 'PatientNotes', 'batalFinalDocument', { pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid });
                return false;
              }
              else
              {
                title = data.title;
                content = data.msg;

                if (data.success)
                {
                  PatientNotes.getData('reload');

                  color = "#739E73";
                  icon = "fa fa-check";
                }
                else
                {
                  color = "#C46A69";
                  icon = "fa fa-warning shake animated";
                }

                $.bigBox({
                  title : title,
                  content : content,
                  color : color,
                  icon : icon,
                  timeout : 3000
                });
              }
            },

      async   : false,
      cache   : false
    });
    window.location.reload();
  },
  // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

  copyDocument: function (pid, regpid, regnum, alid, adlid, resume = false, isCancel = false) {
    $.ajax({
        url: _PATH + '/modules/patient/patient_medical_document',
        data: {
            cmd: 'apiCopyDocument', JWT: _JWT, pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid, isCancel: isCancel
        },
        type: 'GET',
        dataType: 'JSON',
        error: function (req, stat, err) {
            return false;
        },
        success: function (data, text) {
            if (data.status == 'expired') {
                getToken(_JWT, 'PatientNotes', 'copyDocument', { pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid });
                return false;
            } else {
                let title = data.result === 'ok' ? 'Sukses' : 'Gagal';
                let content = data.message;

                if (data.result === 'ok') {
                    if (resume) {
                        PatientNotes.setResumeTab();

                        if (_interval) {
                            clearInterval(_interval);
                        }
                        _interval = setInterval(function () {
                            PatientNotes.setResumeTab();
                        }, 30000);

                        $('#tabResume .resume-content').load(_PATH + '/modules/patient/patient_medical_document/?cmd=askep_form&pid=' + PID + '&regnum=&regpid=' + REGPID + '&alid=5&only_form_askep=1&caller=resume', function (res, stat, xhr) {});
                    } else {
                        PatientNotes.getData('reload');
                    }
                    location.reload();

                    var color = "#739E73";
                    var icon = "fa fa-check";
                } else {
                    var color = "#C46A69";
                    var icon = "fa fa-warning shake animated";
                }

                $.bigBox({
                    title: title,
                    content: content,
                    color: color,
                    icon: icon,
                    timeout: 3000
                });
            }
        },
        async: false,
        cache: false
    });
},

sendResume: function (pid, regpid, regnum, alid, adlid) {

    $.ajax({
        url: _PATH + '/modules/patient/patient_medical_document',
        data: {
            cmd: 'apiSendResumeMedis',
            JWT: _JWT,
            pid: pid,
            regpid: regpid,
            regnum: regnum,
            alid: alid,
            adlid: adlid
        },
        type: 'GET',
        dataType: 'JSON',

        error: function (req, stat, err) {
            return false;
        },

        success: function (data) {

            if (data.status == 'expired') {
                getToken(_JWT, 'PatientNotes', 'sendResume', { pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid });
                return false;
            }

            let title = data.success ? 'Sukses' : 'Gagal';
            let content = data.message;

            if (data.success) {

                PatientNotes.updateData();

                var color = "#739E73";
                var icon = "fa fa-check";

            } else {

                var color = "#C46A69";
                var icon = "fa fa-warning shake animated";

            }

            $.bigBox({
                title: title,
                content: content,
                color: color,
                icon: icon,
                timeout: 3000
            });

        },

        async: false,
        cache: false
    });

},

  setSoapValue: function() {
    var param = {
      cmd: 'apiGetTempData',
      regpid: REGPID,
      pid: PID
    };

    $.ajax({
      url     : _PATH+'/modules/patient/patient_notes/',
      data    : param,
      type    : 'GET', // typena bisana GET uy ga bisa POST
      dataType: 'JSON',
      success : function(d) {
        if ( d.success ) {
          var data = d.data;
          console.log(data);
          document.getElementById('tot_resep_racikan').value = data.tot_resep_racikan;
          document.getElementById('tot_resep_nonracikan').value = data.tot_resep_nonracikan;
          $.each(data, function(k,v) {

            /* s : myTask : Fitur Save Temporary SOAP Perawat */
            /* FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START:
               draft grup 'plain' = format SOAP Perawat. Dulu dipaksa pindah ke tipe Perawat
               untuk siapa pun, jadi dokter yang klik "Lanjutkan" pada popup draft ikut terlempar
               ke SOAP Perawat. Sekarang pemaksaan ini hanya berlaku kalau user memang perawat,
               sesuai pembagian peran di event klik tab SOAP. */
            if ( k == 'plain' )
            {
              /* dokter / admin: lewati draft format Perawat, biarkan tipe SOAP tetap Dokter */
              if ( IS_ADMIN || !IS_PERAWAT ) return;
              /* FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END */

              /* set tipe SOAP jadi perawat */
              $('#tipe-soap').val('perawat');
              $('#tipe-soap').trigger('change');

              if ( v.subjective ) {
                $('textarea[name=subjective]').text(v.subjective);
              }

              if ( v.objective ) {
                $('textarea[name=objective]').text(v.objective);
              }

              if ( v.assesment ) {
                $('textarea[name=assesment]').text(v.assesment);
              }

              if ( v.planning ) {
                $('textarea[name=planning]').text(v.planning);
              }

              if ( v.intruksi ) {
                $('textarea[name=intruksi]').text(v.intruksi);
              }
            }
            else
            {
              var ada_sess_alergi = false;
              var ada_sess = false;
              $.each(v, function(x, y) {
		            ada_sess = true; 
                console.log('setSoapValue', x, y, v);
                if ( x.startsWith('ORDERLIST') )
                {
                  var p_tipe = '';
                  var txt_order = '';
                  var txt_konsul = '';

                  $.each(y, function(w,z){
                    if ( w == 'RESEP' )
                    {
                      $('#PRESCRIP').editable('setValue',z.text);
                      $('textarea[name=PRESCRIP]').text(z.text);
                      $('#kode_trans').val(z.kode_trans);

                      if ( z.kode_trans_homeMed )
                        $('#kode_trans_homeMed').val(z.kode_trans_homeMed);

                      $('#dis_prescrip').html('');
                      $('#deletePrescripTemp').removeClass('hidden');
                    }
                    else if ( w == 'OK' )
                    {
                      $('#ORDEROKVK').editable('setValue',z.text);
                      $('textarea[name=ORDEROKVK]').text(z.text);
                      $('#order_idTemp').val(z.ootid);
                      $('#order_typeTemp').val('operation');
                      $('#dis_orderokvk').html('');
                      $('#deleteOKVKTemp').removeClass('hidden');
                    }
                    else if ( w == 'VK' )
                    {
                      $('#ORDEROKVK').editable('setValue',z.text);
                      $('textarea[name=ORDEROKVK]').text(z.text);
                      $('#order_idTemp').val(z.obtid);
                      $('#order_typeTemp').val('labor');
                      $('#dis_orderokvk').html('');
                      $('#deleteOKVKTemp').removeClass('hidden');
                    }
                    else /* ini block untuk data penunjang standar LAB, RAD, DLL */
                    {
                      if ( w == 'KONSUL' ) {
                        txt_konsul += z
                      } else {
                          w = w == 'tdk' ? 'Procedures' : w
                          if ( p_tipe != w ) {
                            txt_order += '# ' + w.toUpperCase() + " : \n";
                          }

                          txt_order += z;

                            console.log('txt_order', txt_order);
                            console.log('txt_konsul',   x );  
                            console.log('w', z);  

                        if( w == 'RDT_PERJ'){
                          console.log('RDT_PERJ', y);
                          $('#ADVICE').val('Dilakukan perjanjian radioterapi tanggal : '+z[0]);
                        }
                      
                      }          
                    }

                    p_tipe = w;
                  });

                  if ( txt_order.length > 0 ) {
                    $('#ADDORDER').editable('setValue',txt_order);
                    $('textarea[name=ORDER]').text(txt_order);
                    $('#dis_order').html('');

                    if( txt_order == 'RDT_PERJ'){
                        console.log('RDT_PERJ', y);
                        $('#ADVICE').val('Dilakukan perjanjian radioterapi tanggal : '+y);
                      }
                  }

                  if ( txt_konsul.length > 0 ) {
                    $('#KONSUL').editable('setValue',txt_konsul);
                    $('textarea[name=KONSUL]').text(txt_konsul);
                    $('#deleteKonsulTemp').removeClass('hidden');
                  }

                }
                else
                {
                  if ( x == 'OTHER' ) {
                    $('a[data-group='+k+'][id='+x+']').editable('setValue', y);
                    $('textarea[data-group='+k+'][name='+x+']').text(y);
                  }else if(x == 'checksum'){
                     $('#'+x).text(y);
                  // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
                  }else if (x == 'ALERGI' || x == 'DIAGNOSIS' || x == 'REFRAKSI' || x == 'CCHPI_SS') {
                  // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END
		                ada_sess_alergi = true;
                    $('#'+x).editable('setValue', y);
                    // $('textarea[name='+x+']').text(y);
                    $('textarea[data-group='+k+'][name='+x+']').text(y);
                    autosize();   
                  } else if(x == 'alg'){
                    if(y == 'Other : Tidak Ada Alergi' && !$('.no-alergic').is(':checked')){ 
                      $('.no-alergic').trigger('click');
                    }
                    ada_sess_alergi = true;
		              } else {
                      if(x == 'RDT_PERJ'){
                        console.log('RDT_PERJ', y);
                        $('#ADVICE').val('Dilakukan perjanjian radioterapi tanggal : '+y);
                      }
                    console.log(x);
                    // $('#'+x).editable('setValue', y);
                    $('textarea[name='+x+']').text(y);
                    autosize();   
                  }
                }

              });
	      if(ada_sess_alergi == false && ada_sess == false){
		if(TIDAK_ADA_ALERGI == 't'){
                        $('.no-alergic').trigger('click');
                }
	      }
            }
            
          });
        }
      }
    });
  },

  // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
  /*
   * Tampilkan baris "KODE - DISPLAY NAME" Prognosis Term di field Lainnya (ASSESMENT)
   * berdasarkan isi hidden PROGNOSIS_CODE / PROGNOSIS_TXT. Dipakai setelah data SOAP
   * diisi dari sumber lain (History SOAP / Template SOAP), bukan dari popup.
   */
  setPrognosisSoapLine: function(){
    var kode = $('textarea[name=PROGNOSIS_CODE]').val();
    var nama = $('textarea[name=PROGNOSIS_TXT]').val();

    if ( !kode || !nama ) return;

    var kode_nama  = kode + ' - ' + nama;
    var el_lainnya = $('textarea[data-group=assesment][name=OTHER]');
    var lainnya    = el_lainnya.val() || '';

    /* jangan dobel kalau barisnya sudah ada */
    if ( $.inArray(kode_nama, lainnya.split('\n')) != -1 ) return;

    var txt_lainnya = lainnya.trim() ? lainnya.replace(/\s+$/, '') + '\n' + kode_nama : kode_nama;

    el_lainnya.val(txt_lainnya).trigger('input');

    PatientNotes.saveTempdata('assesment', 'OTHER', txt_lainnya);
  },
  // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

  /* myTask_template_soap */
  setSoapValFromTemplate: function(cchpi,pmh,psh,sub_other,pexam,sexam,obser,obj_other,problem,pnote,ass_other,advice,pla_other,o_lainnya,diag_freetext,a_lainnya,target,cchpi_ss){
    if ( atob(cchpi) ) {
      // $('#CCHPI').editable('setValue',atob(cchpi));
      $('textarea[name=CCHPI]').text(atob(cchpi));
      PatientNotes.saveTempdata('subjective', 'CCHPI', atob(cchpi));
    }

    // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] START
    /* cchpi_ss dikirim belakangan supaya template SOAP lama (tanpa argumen ini) tetap jalan */
    if ( cchpi_ss && atob(cchpi_ss) ) {
      $('#CCHPI_SS').editable('setValue', atob(cchpi_ss));
      $('textarea[name=CCHPI_SS]').text(atob(cchpi_ss));
      PatientNotes.saveTempdata('subjective', 'CCHPI_SS', atob(cchpi_ss));
    }
    // FT-242105-TC98403-CR_2463_-_CR_2463_-_Penambahan_Keluhan_Utama_dan_Prognosis_(SNOMED-CT)[AI] END

    if ( atob(pmh) ) {
      // $('#PMH').editable('setValue',atob(pmh));
      $('textarea[name=PMH]').text(atob(pmh));
      PatientNotes.saveTempdata('subjective', 'PMH', atob(pmh));
    }

    if ( atob(psh) ) {
      // $('#PSH').editable('setValue',atob(psh));
      $('textarea[name=PSH]').text(atob(psh));
      PatientNotes.saveTempdata('subjective', 'PSH', atob(psh));
    }

    if ( atob(sub_other) ) {
      // $('[id=OTHER][data-group=subjective]').editable('setValue',atob(sub_other));
      $('textarea[name=OTHER][data-group=subjective]').text(atob(sub_other));
      PatientNotes.saveTempdata('subjective', 'OTHER', atob(sub_other));
    }

    if ( atob(pexam) ) {
      // $('#PEXAM').editable('setValue',atob(pexam));
      $('textarea[name=PEXAM]').text(atob(pexam));
      PatientNotes.saveTempdata('objective', 'PEXAM', atob(pexam));
    }

    if ( atob(sexam) ) {
      // $('#SEXAM').editable('setValue',atob(sexam));
      $('textarea[name=SEXAM]').text(atob(sexam));
      PatientNotes.saveTempdata('objective', 'SEXAM', atob(sexam));
    }

    if ( atob(obser) ) {
      // $('#OBSER').editable('setValue',atob(obser));
      $('textarea[name=OBSER]').text(atob(obser));
      PatientNotes.saveTempdata('objective', 'OBSER', atob(obser));
    }

    if ( atob(obj_other) ) {
      // $('[id=OTHER][data-group=objective]').editable('setValue',atob(obj_other));
      $('textarea[name=OTHER][data-group=objective]').text(atob(obj_other));
      PatientNotes.saveTempdata('objective', 'OTHER', atob(obj_other));
    }

    if ( atob(diag_freetext) ) {
      // $('#PROBLEM').editable('setValue',atob(problem));
      $('textarea[name=DIAGNOSIS_FREETEXT]').text(atob(diag_freetext));
      PatientNotes.saveTempdata('assesment', 'DIAGNOSIS_FREETEXT', atob(diag_freetext));
    }

    /*if ( atob(pnote) ) {
      // $('#PNOTE').editable('setValue',atob(pnote));
      $('textarea[name=PNOTE]').text(atob(pnote));
      PatientNotes.saveTempdata('assesment', 'PNOTE', atob(pnote));
    }*/

    if ( atob(ass_other) ) {
      // $('[id=OTHER][data-group=assesment]').editable('setValue',atob(ass_other));
      $('textarea[name=PNOTE][data-group=assesment]').text(atob(ass_other));
      PatientNotes.saveTempdata('assesment', 'PNOTE', atob(ass_other));
    }

    if ( atob(advice) ) {
      // $('#ADVICE').editable('setValue',atob(advice));
      $('textarea[name=ADVICE]').text(atob(advice));
      PatientNotes.saveTempdata('planning', 'ADVICE', atob(advice));
    }

    if ( atob(pla_other) ) {
      // $('[id=OTHER][data-group=planning]').editable('setValue',atob(pla_other));
      $('textarea[name=OTHER][data-group=planning]').text(atob(pla_other));
      PatientNotes.saveTempdata('planning', 'OTHER', atob(pla_other));
    }

    if ( atob(o_lainnya) ) {
      $('textarea[name=O_LAINNYA][data-group=objective]').text(atob(o_lainnya));
      PatientNotes.saveTempdata('objective', 'O_LAINNYA', atob(o_lainnya));
    }

    if ( atob(a_lainnya) ) {
      $('textarea[name=OTHER][data-group=assesment]').text(atob(a_lainnya));
      PatientNotes.saveTempdata('assesment', 'OTHER', atob(a_lainnya));
    }

    if ( atob(target) ) {
      $('textarea[name=TARGET][data-group=intruksi]').text(atob(target));
      PatientNotes.saveTempdata('intruksi', 'TARGET', atob(target));
    }

    

    autosize();
  },

  UpdateStatusDocument: function (id, msg)
  {
    var datasplit = id.split("_"),
      regpid    = datasplit[0];
      pid     = datasplit[1],
      alid    = datasplit[2],
      adlid     = datasplit[3],

    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiUpdateStatusDocument', JWT: _JWT, pid: pid, regpid: regpid, alid: alid, adlid: adlid, note: msg },
      type    : 'GET', // typena bisana GET uy ga bisa POST
      dataType  : 'JSON',

      error   : function (req, stat, err) {
              return false;
            },

      success   : function (data, text) {
              // expired JWT
              if ( data.status == 'expired' )
              {
                getToken(_JWT, 'PatientDocs', 'UpdateStatusDocument', { pid: pid, regpid: regpid, alid: alid, adlid: adlid, note: msg });
                return false;
              }
              else
              {
                title = data.title;
                content = data.msg;

                if (data.success)
                {
                  this.getData();

                  color = "#739E73";
                  icon = "fa fa-check";
                }
                else
                {
                  color = "#C46A69";
                  icon = "fa fa-warning shake animated";
                }

                $.bigBox({
                  title : title,
                  content : content,
                  color : color,
                  icon : icon,
                  timeout : 3000
                });
              }
            },

      async   : false,
      cache   : false
    });
  },

  getDataMPP: async function (mppid = null) {
    PatientNotes.openModalLoading(tplModalLoading);
    let retData = null;
    await $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiDataResumeMPP', mppid: mppid, regpid:REGPID, pid:PID, JWT:_JWT},
      success: function (res) {
        PatientNotes.closeModalLoading();
        retData = res?.data;
        return true;
      },
      error: function (res) {
        PatientNotes.closeModalLoading();
        $.bigBox({
          title : "Error",
          content : "Something wrong while retrieving data!",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return;
      },
      complete: function () {
      },
    });
    return (mppid) ? retData[0] : retData;
  },

  setupMPP: async function () {
    $(document).off('change', 'select#sel_mpp').on('change', 'select#sel_mpp', PatientNotes.selectMPPHandler);
    $(document).off('click', 'button#saveMPP').on('click', 'button#saveMPP', PatientNotes.submitMPPHandler);

    if (MPPID > 0) {
      let dataMPP = await PatientNotes.getDataMPP(MPPID);
      let form = $('#formMpp');
      console.log(dataMPP);
      $('select#sel_mpp').val(dataMPP.sel_mpp).trigger('change');
      Object.keys(dataMPP).forEach(function (field) {
        if (field == 'sel_mpp') return true;
        else if (field == 'data_mpp') {
          console.log(dataMPP[field]);
          Object.keys(dataMPP[field]).forEach(function (data) {
            console.log(data, dataMPP[field][data]);
            let target = form.find(`:input[name="data_mpp[${data}]"]`);
            if (target.attr('type') == 'checkbox') target.attr('checked', (dataMPP[field][data] == 't'));
            else target.val(dataMPP[field][data]);
          });
        } else {
          form.find(`:input[name="${field}"]`).val(dataMPP[field]);
        }
      });
    }
  },

  setupResumeMPP: async function () {
    let dataMPP = await PatientNotes.getDataMPP();

    $('#listResumeMPP').html('');
    dataMPP.forEach(function (mpp) {
      let tplData = tplContentMPP.innerHTML.trim();
      let html    = Mustache.render(tplData, mpp);
      html        = $(html);

      let target = html.find('table#mpp-table-content');
      let tBody = target.find('tbody');
      tBody.html('');

			PatientNotes.mstSetupMPP[mpp.sel_mpp]?.forEach(function (content, i) {
				let row = $('<tr>');
				if (content?.assesment) row.append(`<td>${content?.assesment}</td>`);

				let tdInput = $('<td colspan="3"></td>');
				content.inputs.forEach(function (input) {
					let inputHTML;
					console.log(input);
					switch (input.type) {
						case 'textarea':
							inputHTML = $(`<div style="display: flex; align-items: center;"></div>`);
							inputHTML.append(mpp.data_mpp?.[input.name]);
							break;
						case 'checkbox':
              let iClass = (mpp.data_mpp?.[input.name] == 't') ? 'fa fa-check-square-o' : 'fa fa-square-o';
              faCheck = $('<i>', { id: `${mpp.mppid}-${input.name}`, class: iClass });
							inputHTML = $(`<div style="display: flex; align-items: center;"></div>`);
							inputHTML.append(faCheck);
							inputHTML.append(`<span style="padding-left: 5px;">${input.label || ''}</span>`);
							break;
						default:
							console.log('unknown input type provided');
							break;
					}
					tdInput.append(inputHTML);
				});
				row.append(tdInput);
				tBody.append(row);
			});

      html.find('.more:not(.not-nl2br)').each(function () {
        var v = $(this).html().trim();
        var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&'});
        $(this).html(x);
      });

      $('#listResumeMPP').append(html);
    });

    /* TOGGLE MPP DETAIL */
    $(document).off('click', 'button[id^=toggle-mpp]').on('click', 'button[id^=toggle-mpp]', function(){
      let data_id = $(this).attr('data-id');
      let target = $(`#listResumeMPP #mpp-content-${data_id}, #listAllResumeMPP #mpp-content-${data_id}`);
      let tooltip, icon;
      if (target.is(':visible')) {
        tooltip = 'Show';
        icon = 'fa-angle-double-down';
      } else {
        tooltip = 'Hide';
        icon = 'fa-angle-double-up';
      }
      $(this).attr('data-original-title', tooltip);
      $(this).find('i.fa')
        .removeClass('fa-angle-double-down fa-angle-double-up')
        .addClass(icon);
      target.slideToggle('fast');
      return false;
    });

    /* SET REVISION BUTTON MPP */
    $(document)
      .off('click', '.resume-mpp button.revisi-button')
      .on('click', '.resume-mpp button.revisi-button', PatientNotes.editMPPHandler);

    /* SET DELETION BUTTON MPP */
    $(document)
      .off('click', '.resume-mpp button.delete-button')
      .on('click', '.resume-mpp button.delete-button', PatientNotes.deleteMPPHandler);

    /* SET RESUME ALL MPP */
    $(document)
      .off('click', 'input#all_mpp')
      .on('click', 'input#all_mpp', PatientNotes.resumeAllMPPHandler);
  },

  mstSetupMPP: {
    rencana_pulang: [
      {
        assesment: 'Usia Pasien',
				inputs: [
					{
						label: 'Usia > 65 tahun',
						name: 'data_rp_1',
						type: 'checkbox',
					},
					{
						label: 'Pasien anak < 18 tahun dengan kondisi ditelantarkan',
						name: 'data_rp_2',
						type: 'checkbox',
					},
					{
						label: 'Neonatus kurang bulan',
						name: 'data_rp_3',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Pasien Kompleks',
				inputs: [
					{
						label: 'Pasien dengan keterbatasan fisik dan kognitif',
						name: 'data_rp_4',
						type: 'checkbox',
					},
					{
						label: 'Tidak bisa hidup mandiri (daily activity terganggu)',
						name: 'data_rp_5',
						type: 'checkbox',
					},
					{
						label: 'Hidup dengan pengasuh',
						name: 'data_rp_6',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Pasien Tindak Lanjut',
				inputs: [
					{
						label: 'Pasien dengan diagnosa kompleks saat perawatan dan membutuhkan tatalaksana lanjutan setelah discharge dari Rumah Sakit',
						name: 'data_rp_7',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Jumlah Obat Ulang',
				inputs: [
					{
						label: 'Obat pulang > 10 jenis obat',
						name: 'data_rp_8',
						type: 'checkbox',
					},
					{
						label: 'Ada obat yang berisiko, seperti obat insulin, antikoagulan, antiplatelet',
						name: 'data_rp_9',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Pasien Re-admisi',
				inputs: [
					{
						label: 'Pasien dengan riwayat readmisi >2x selama 6 bulan terakhir',
						name: 'data_rp_10',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Home Care',
        inputs: [
					{
						label: 'Pasien yang pulang dengan kebutuhan Home Care',
						name: 'data_rp_11',
						type: 'checkbox',
					},
        ],
      },
      {
        assesment: 'Identifikasi Masalah',
        inputs: [
					{
						name: 'data_rp_12',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Sasaran Pasien',
        inputs: [
					{
						name: 'data_rp_13',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Perencanaan',
        inputs: [
					{
						name: 'data_rp_14',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Tata Laksana',
        inputs: [
					{
						name: 'data_rp_15',
						type: 'textarea',
					},
				],
      },
    ],
    evaluasi: [
      {
        assesment: 'Usia Pasien',
				inputs: [
					{
						label: 'Usia > 65 tahun',
						name: 'data_e_1',
						type: 'checkbox',
					},
					{
						label: 'Pasien anak < 18 tahun dengan kondisi ditelantarkan',
						name: 'data_e_2',
						type: 'checkbox',
					},
					{
						label: 'Neonatus kurang bulan',
						name: 'data_e_3',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Siaga Pasien',
        inputs: [
					{
						label: 'Potensi komplain tinggi',
						name: 'data_e_4',
						type: 'checkbox',
					},
        ],
      },
      {
        assesment: 'Kasus Penyakit',
				inputs: [
					{
						label: 'Penyakit kronis',
						name: 'data_e_5',
						type: 'checkbox',
					},
					{
						label: 'Penyakit katastropik',
						name: 'data_e_6',
						type: 'checkbox',
					},
					{
						label: 'Penyakit terminal',
						name: 'data_e_7',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Pasien Komples',
				inputs: [
					{
						label: 'fungsi kognitif rendah',
						name: 'data_e_8',
						type: 'checkbox',
					},
					{
						label: 'status fungsional rendah',
						name: 'data_e_9',
						type: 'checkbox',
					},
					{
						label: 'kebutuhan ADL (activity daily living) yang tinggi',
						name: 'data_e_10',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Riwayat Pasien',
        inputs: [
					{
						label: 'Pasien dengan riwayat penggunaan peralatan medis di masa lalu',
						name: 'data_e_11',
						type: 'checkbox',
					},
        ],
      },
      {
        assesment: 'Gangguan Psikososial',
				inputs: [
					{
						label: 'Riwayat gangguan mental',
						name: 'data_e_12',
						type: 'checkbox',
					},
					{
						label: 'Upaya bunuh diri',
						name: 'data_e_13',
						type: 'checkbox',
					},
					{
						label: 'Krisis keluarga',
						name: 'data_e_14',
						type: 'checkbox',
					},
					{
						label: 'Isu sosial seperti terlantar, tinggal sendiri dan narkoba',
						name: 'data_e_15',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Gangguan Psikososial',
				inputs: [
					{
						label: 'Riwayat gangguan mental',
						name: 'data_e_16',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Pasien Re-admisi',
				inputs: [
					{
						label: 'Pasien readmisi dengan diagnosa yang sama < 1 minggu',
						name: 'data_e_17',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Rencana Pemulangan',
				inputs: [
					{
						label: 'Kasus dengan rencana pemulangan/discharge planning berisiko yang membutuhkan kontinuitas pelayanan',
						name: 'data_e_18',
						type: 'checkbox',
					},
				],
      },
      {
				assesment: 'Pasien Kompleks',
				inputs: [
					{
						label: 'Pasien dirawat bersama oleh lebih dari 1 DPJP di ruang perawatan biasa',
						name: 'data_e_19',
						type: 'checkbox',
					},
					{
						label: 'Kasus ICU',
						name: 'data_e_20',
						type: 'checkbox',
					},
					{
						label: 'Kasus dengan kebutuhan intensif care namun tidak dapat dilayani di Intensif Care',
						name: 'data_e_21',
						type: 'checkbox',
					},
					{
						label: 'Kasus pasien titipan',
						name: 'data_e_22',
						type: 'checkbox',
					},
				],
      },
      {
				assesment: 'Pembiayaan',
				inputs: [
					{
						label: 'Kemungkinan sistem pembiayaan yang kompleks/biaya tinggi',
						name: 'data_e_23',
						type: 'checkbox',
					},
				],
      },
      {
        assesment: 'Identifikasi Masalah',
        inputs: [
					{
						name: 'data_e_24',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Sasaran Pasien',
        inputs: [
					{
						name: 'data_e_25',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Perencanaan',
        inputs: [
					{
						name: 'data_e_26',
						type: 'textarea',
					},
				],
      },
    ],
    evaluasi_lanjutan: [
      {
        assesment: 'Tata Laksana',
        inputs: [
					{
						name: 'data_el_1',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Identifikasi Masalah',
        inputs: [
					{
						name: 'data_el_2',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Sararan Pasien',
        inputs: [
					{
						name: 'data_el_3',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Sararan Pasien',
        inputs: [
					{
						name: 'data_el_3',
						type: 'textarea',
					},
				],
      },
      {
        assesment: 'Perencanaan',
        inputs: [
					{
						name: 'data_el_4',
						type: 'textarea',
					},
				],
      },
    ],
  },

  selectMPPHandler: function () {
    let key = $(this).val();
    let title = $(this).find('option:selected').html();
    let target = $('table#mpp_table');
    let tBody = target.find('tbody');
    tBody.html('');
    if (!key) {
      $('.content-mpp').addClass('hidden');
      return false;
    } else {
      $('.content-mpp').removeClass('hidden');
    }

    $('#mpp_title').html(title);
    PatientNotes.mstSetupMPP[key]?.forEach(function (content, i) {
      let row = $('<tr>');
      if (content?.assesment) row.append(`<td>${content?.assesment}</td>`);

			let tdInput = $('<td colspan="3"></td>');
      content.inputs.forEach(function (input) {
      	let inputHTML;
				console.log(input);
        switch (input.type) {
          case 'textarea':
            inputHTML = $('<textarea>', { 
              name: `data_mpp[${input.name}]`,
              id: input.name,
              class: 'input editableform col col-xs-8 min-h-100',
              // QC-247443-Melakukan_pengecekan_terhadap_penginputan_SOAP[AI] START
              oninput: 'autosize();',
              // QC-247443-Melakukan_pengecekan_terhadap_penginputan_SOAP[AI] END
            });
            break;
          case 'checkbox':
            let inputCheck = $('<input>', { name: `data_mpp[${input.name}]`, id: input.name, type: input.type, value: 't', class: 'input' });
            let label = input?.label == ':assesment' ? content.assesment : input?.label;
						inputHTML = $(`<div style="display: flex; align-items: center;"></div>`);
						inputHTML.append(inputCheck);
						inputHTML.append(`<span style="margin-top: 4px; padding-left: 5px;">${label || ''}</span>`);
            break;
          default:
            console.log('unknown input type provided');
            break;
        }
				tdInput.append(inputHTML);
      });
      row.append(tdInput);
      tBody.append(row);
    });
  },

  submitMPPHandler: function () {
    let form = $('#formMpp');
    let valid = true;
    $(':input[required]:visible').each(function() {
      if (!$(this).val()) {
        let label = $(`label[for="${$(this).attr('id')}"]`).html();
        valid = false;
        $.bigBox({
          title : label + " belum diisi",
          content : "Isi tidak boleh kosong!",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }
    });

    if (!valid) return false;

    let url = form.attr('action');
    var formData = {};
    $(form).find(':input[name]:not([type="checkbox"]:not(:checked))').each(function (index, node) {
      formData[node.name] = node.value;
    });
    PatientNotes.openModalLoading(tplModalLoading);
    $.ajax({
      url,
      type: 'POST',
      dataType: 'JSON',
      data: formData,
      success: function (res) {
        window.location.replace(`index5.php#m/patient/patient_notes/?pid=${PID}&regpid=${REGPID}&regnum=${REGNUM}&tab=tabResumeMpp`);
        window.location.reload();
        return;
      },
      error: function (res) {
        console.log('inside error');
        $.bigBox({
          title : "Error",
          content : "Terjadi kesalahan saat menyimpan data!",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return;
      },
      complete: function () {
        PatientNotes.closeModalLoading();
      },
    });
  },

  editMPPHandler: function () {
    let mppid = $(this).data('id');
    window.location.replace(`index5.php#m/patient/patient_notes/?pid=${PID}&regpid=${REGPID}&regnum=${REGNUM}&tab=tabMpp&mppid=${mppid}`);
    window.location.reload();
  },

  deleteMPPHandler: function () {
    let mppid = $(this).data('id');
    console.log(mppid);
    PatientNotes.openModalLoading(tplModalLoading);
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      type: 'GET', // typena bisana GET uy ga bisa POST
      dataType: 'JSON',
      data: { cmd: 'apiDeleteMPP', regpid: REGPID, pid: PID, mppid, jwt: _JWT },
      success: function (res) {
        closeModal();
        PatientNotes.setupResumeMPP();
      },
      error: function (res) {
        console.log('inside error');
        $.bigBox({
          title : "Error",
          content : "Terjadi kesalahan saat menghapus data!",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return;
      },
      complete: function () {
        PatientNotes.closeModalLoading();
      },
    });
  },

  resumeAllMPPHandler: function () {
    console.log('resumeAllMPPHandler');
    let tplData = tplAllResumeMPP.innerHTML.trim();
    let html    = Mustache.render(tplData, tplData);
    html        = $(html);

    html.find('#listAllResumeMPP').html($('#listResumeMPP').html());
    openModal(html.html(), null, true);

    let modal = $('#myModal .modal-dialog');
    modal.removeAttr('style');
    modal.addClass('modal-xl');

    modal.find('.datepicker').each(function() {
      var $this = $(this),
        dataDateFormat = $this.attr('data-dateformat') || 'dd.mm.yy';

      $this.datepicker({
        dateFormat  : dataDateFormat,
        prevText  : '<i class="fa fa-chevron-left"></i>',
        nextText  : '<i class="fa fa-chevron-right"></i>',
        todayBtn  : 'linked'
      });
      
      // clear memory reference
      $this = null;
    });

    console.log(modal.find('#cari-mpp-modal'));
    modal.find('#cari-mpp-modal').off('click').on('click', PatientNotes.searchAllResumeMPPHandler);
  },

  searchAllResumeMPPHandler: function (e) {
    e.preventDefault();
    const t = PatientNotes;
    var elems = $('#listAllResumeMPP li');

    t.openModalLoading(tplModalLoading);

    for (var index = 0; index < elems.length; index++) {
      var elem = elems[index];
      elem.classList.remove('hidden');
      var tanggal = elem.getAttribute('data-tanggal');
      var start_date = $('#start-date-mpp').val();
      var end_date = $('#end-date-mpp').val();

      var check = t.checkPeriodeDate(start_date, end_date);

      if(!check) {
        setTimeout(() => {
          t.closeModalLoading(tplModalLoading);
        }, 1000);
        return check;
      }

      var exp_start_date = start_date.split('-');
      var exp_end_date = end_date.split('-');
      var exp_tanggal = tanggal.split('-').reverse();

      tanggal = new Date(exp_tanggal[2], exp_tanggal[1], exp_tanggal[0]);
      tanggal = tanggal.getTime();

      start_date = new Date(exp_start_date[2], exp_start_date[1], exp_start_date[0]);
      start_date = start_date.getTime();
      end_date = new Date(exp_end_date[2], exp_end_date[1], exp_end_date[0]);
      end_date = end_date.getTime();

      if(tanggal >= start_date && tanggal <= end_date) {
        elem.classList.remove('hidden');
      } else {
        elem.classList.add('hidden');
      }
    }

    setTimeout(() => {
      t.closeModalLoading(tplModalLoading);
    }, 1000);

    $("body").addClass("modal-open");
  },

   // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] START
  setEpisodeOfCareTab: function(){
    var t = this;
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'get_active_episodeofcare', regpid: REGPID, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      success  : function(eocData){
        if (eocData.status === 'expired') {
          getToken(_JWT, 'PatientNotes', 'setEpisodeOfCareTab', {});
          return false;
        }

        var did    = eocData.did;
        var hasEoc = eocData.data !== undefined;

        $('#eoctab_initial_include').val(hasEoc ? 't' : 'f');
        $('#eoctab_initial_jenis').val(hasEoc && eocData.data ? eocData.data.jenis : '');
        $('#eoctab_initial_is_new').val('f');

        $('input[name="eoctab_include"]').prop('disabled', false);
        $('#submit_formEpisodeOfCareTab').prop('disabled', false);
        $('#formEpisodeOfCareTab .text-muted').remove();

        if (hasEoc) {
          $('input[name="eoctab_include"][value="t"]').prop('checked', true);
          $('#sec_eoctab_jenis').show();
          $('#sec_eoctab_new').show();
        } else {
          $('input[name="eoctab_include"][value="f"]').prop('checked', true);
          $('#sec_eoctab_jenis').hide();
          $('#sec_eoctab_new').hide();
        }

        if (!did) return;

        $.ajax({
          url      : 'index.php?mod=satusehat_episodeofcare',
          data     : {cmd: 'get_episodeofcare_types', did: did, JWT: _JWT},
          type     : 'GET',
          dataType : 'JSON',
          success  : function(typesData){
            if (typesData.status === 'error' || !typesData.data || typesData.data.length === 0) {
              $('input[name="eoctab_include"]').prop('disabled', true);
              $('#submit_formEpisodeOfCareTab').prop('disabled', true);
              $('#formEpisodeOfCareTab').append(
                '<p class="text-muted"><small>Poli ini tidak mendukung Episode Perawatan.</small></p>'
              );
              return;
            }

            var $select = $('#eoctab_jenis');
            $select.find('option:not(:first)').remove();
            $.each(typesData.data, function(i, item){
              var $opt = $('<option>').val(item.mteocid).text(item.display);
              if (hasEoc && eocData.data && item.mteocid == eocData.data.jenis) {
                $opt.prop('selected', true);
              }
              $select.append($opt);
            });
            if (hasEoc) $('#eoctab_jenis').trigger('change');
          },
          error: function() {}
        });
      },
      error: function() {}
    });
  },

  saveEpisodeOfCareTab: function(jenis, is_new, alasan){
    var t = this;
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'save_episodeofcare', regpid: REGPID, jenis: jenis, is_new: is_new || 'f', alasan: alasan || '', JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      beforeSend: function() {
        t.openModalLoading(tplModalLoading);
      },
      complete: function() {
        t.closeModalLoading(tplModalLoading);
      },
      success  : function(data){
        if (data.status === 'expired') {
          getToken(_JWT, 'PatientNotes', 'saveEpisodeOfCareTab', {jenis: jenis, is_new: is_new, alasan: alasan});
          return false;
        }
        if (data.success) {
          t.setEpisodeOfCareTab();
        } else {
          alert('Gagal menyimpan Episode of Care');
        }
      },
      error: function() {
        alert('Gagal menyimpan Episode of Care');
      },
      async: false,
      cache: false
    });
  },

  removeEpisodeOfCareTab: function(){
    var t = this;
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'remove_episodeofcare', regpid: REGPID, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      beforeSend: function() {
        t.openModalLoading(tplModalLoading);
      },
      complete: function() {
        t.closeModalLoading(tplModalLoading);
      },
      success  : function(data){
        if (data.status === 'expired') {
          getToken(_JWT, 'PatientNotes', 'removeEpisodeOfCareTab', {});
          return false;
        }
        if (data.success) {
          t.setEpisodeOfCareTab();
        } else {
          alert('Gagal menghapus Episode of Care');
        }
      },
      error: function() {
        alert('Gagal menghapus Episode of Care');
      },
      async: false,
      cache: false
    });
  },

  getEpisodeOfCareTabTimeline: function(regpid, jenis){
    var t = this;
    var $container   = $('#eoctab_timeline_container');
    var $placeholder = $('#eoctab_timeline_placeholder');
    $container.html('<p class="text-center"><i class="fa fa-spinner fa-spin"></i></p>').show();
    $placeholder.hide();
    $('#sec_eoctab_new').hide();

    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'get_episodeofcare_timeline', regpid: regpid, jenis: jenis, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      success  : function(data) {
        $container.empty();
        if (!data.data || data.data.length === 0) {
          $container.hide();
          $placeholder.text('Belum ada riwayat episode.').show();
          $('#sec_eoctab_new').hide();
          return;
        }
        $('#sec_eoctab_new').show();
        var statusMap = {0: 'Active', 1: 'On Hold', 2: 'Done', 3: 'Cancelled'};
        $.each(data.data, function(i, row) {
          var label = statusMap[row.status] || String(row.status);
          var $item = $('<div class="rtel-item" style="margin-bottom:12px; border:1px solid #ddd; border-radius:4px; overflow:hidden;">'
            + '</div>').data('eocid', row.eocid);
          var $header = $('<div style="padding:6px 10px; background:#f5f5f5; border-bottom:1px solid #ddd; display:flex; justify-content:space-between; align-items:center;">'
            + '<strong style="font-size:12px;">Episode #' + row.eocid + ' &mdash; ' + label + '</strong>'
            + '<span style="color:#999; font-size:11px;">' + row.create_at + '</span>'
            + '</div>');
          var $body = $('<div style="padding:6px 10px; font-size:12px;"></div>');
          $item.append($header).append($body);
          $container.append($item);
          t.getEpisodeOfCareTabLog(row.eocid, $body, regpid);
        });
      },
      error: function() {}
    });
  },

  getEpisodeOfCareTabLog: function(eocid, $body, currentRegpid){
    $body.html('<i class="fa fa-spinner fa-spin"></i>');
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'get_episodeofcare_log', eocid: eocid, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      success  : function(data) {
        $body.empty();
        if (!data.data || data.data.length === 0) {
          $body.text('Belum ada kunjungan.');
          return;
        }
        var html = '<table style="width:100%; border-collapse:collapse; font-size:12px;">'
          + '<thead><tr>'
          + '<th style="padding:4px 6px; border-bottom:1px solid #ddd; text-align:left;">#</th>'
          + '<th style="padding:4px 6px; border-bottom:1px solid #ddd; text-align:left;">Tanggal</th>'
          + '<th style="padding:4px 6px; border-bottom:1px solid #ddd; text-align:left;">No. Reg</th>'
          + '<th style="padding:4px 6px; border-bottom:1px solid #ddd; text-align:left;">Dokter</th>'
          + '<th style="padding:4px 6px; border-bottom:1px solid #ddd; text-align:left;">Status</th>'
          + '</tr></thead><tbody>';
        $.each(data.data, function(i, row) {
          var isCurrent = String(row.regpid) === String(currentRegpid);
          var isActive  = row.is_discharged !== 't';
          var rowStyle  = isCurrent
            ? 'border-left:3px solid #28a745; background:#f0fff4;'
            : (isActive ? 'border-left:3px solid #28a74540; background:#f9fffe;' : '');
          var statusBadge = isActive
            ? '<span style="background:#28a745; color:#fff; padding:1px 6px; border-radius:3px;">Aktif</span>'
            : '<span style="background:#6c757d; color:#fff; padding:1px 6px; border-radius:3px;">Selesai</span>';
          var noReg = row.no_reg
            ? '<a href="index5.php#m/patient/patient_dashboard/?pid=' + row.pid + '&regpid=' + row.regpid + '&regnum=' + row.no_reg + '" target="_blank">' + row.no_reg + '</a>'
            : '-';
          var currentBadge = isCurrent
            ? ' <span style="background:#155724; color:#fff; padding:1px 5px; border-radius:3px; font-size:10px;">&larr; ini</span>'
            : '';
          html += '<tr style="' + rowStyle + '">'
            + '<td style="padding:4px 6px;">' + (row.eocno || '-') + '</td>'
            + '<td style="padding:4px 6px;">' + (row.tgl_kunjungan || '-') + '</td>'
            + '<td style="padding:4px 6px;">' + noReg + currentBadge + '</td>'
            + '<td style="padding:4px 6px;">' + (row.nama_dokter || '-') + '</td>'
            + '<td style="padding:4px 6px;">' + statusBadge + '</td>'
            + '</tr>';
        });
        html += '</tbody></table>';
        $body.html(html);
      },
      error: function() { $body.text('Gagal memuat kunjungan.'); }
    });
  },
  // PF-231616-Penyesuaian_fitur_Implementasi_EOC[AI] END

};


$(document).ready(function(){
  PatientNotes.init();
  if ($('input[name=def_soap]').val() == 't') {
    $('#soap-tab').click();
  }

  $(document).off('change', '.checkbox-reg').on('change', '.checkbox-reg', function(e) {
    e.stopImmediatePropagation();
    $("#tipeFilter").val($(this).data('filter'));
    var tipeFilter = $("#tipeFilter").val();
    currentPage = 1;
    limit = (tipeFilter == 't') ? LIMIT_SEMUA_SITE : LIMIT_HANYA_SITE_INI;
    getDataCppt(tipeFilter, currentPage, limit);
  });
});

/* cegah_salah */
$( document ).ajaxError(function( event, jqxhr, settings, exception ) {
  if ( settings.url == _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_form&from=soap&mdl=procedure&regpid='+REGPID+'&pid='+PID ) {
    /* code error triple delapan hanya di generate dari internal teraMedik, dan itu menunjukan ada miss match regpid dan pid */
    if ( jqxhr.status == 888 ) {
      openModal('tplMissmatchPidRegpid');
      return false;
    }
  }
});

function set_val (id, msg)
{
  PatientNotes.UpdateStatusDocument(id, msg);
}

var currentPage = 1;
var limit = 5; // Jumlah data per site  sekali load CPPT
var LIMIT_HANYA_SITE_INI = 50; // limit awal utk mode "Hanya Site Ini" (query lokal)
var LIMIT_SEMUA_SITE = 5; // limit awal utk mode "Semua Site" (API konsol antar-site)

function getDataCppt(all='f',currentPage=1,limit=5)
{
  $(".spinner").removeClass('hidden')
  var page = currentPage;
  var sdate = $("#sdate").val()
  var edate = $("#edate").val()
  var tipe_user = $("#tipe_user").val()
  $.ajax({
    type: "GET",
    url: 'index.php?mod=konsol_nh&cmd=getCPPT&regpid='+REGPID+'&pid='+RM_PUSAT+'&pid_primary='+RM_PUSAT+'&page='+page+'&limit='+limit+'&all='+all+'&sdate='+sdate+'&edate='+edate+'&tipe_user='+tipe_user,
    error   : function(req, stat, err){
        $(".spinner").addClass('hidden')
        $.bigBox({
          title : 'Proses Gagal',
          content : `Terjadi kesalahan saat pengambilan data. Saat ini anda hanya dapat melihat data pada Site Ini Saja`,
          color : "#C46A69",
          icon : "fa fa-warning shake animated",
          timeout: 2000
        });
        return false;
    },
    success: function( data ) {
      $(".spinner").addClass('hidden')
      const res = JSON.parse(data)
      if(res.metadata.code == '200' && res.metadata.message == 'Ok' ){
        var dataSoap = res.response.data 
        if (!dataSoap || dataSoap.length === 0) {
          if(currentPage === 1){
            $(`#outputPatientNotes-Dokter, #outputPatientNotes-Perawat`).html('');
          }
          if(all == 't' && (dataSoap == null || !dataSoap)){
              $("#divLoadMore").empty()
              $("#divLoadMore").append(`<input type="button" name="" id="" value="Semua Data Sudah Tampil" style="width:100%" class="btn btn-success margin-top-10" disabled>`)
          }
          return true;
        }else{
          if(all == 't' && (dataSoap == null || !dataSoap)){
              $("#divLoadMore").empty()
              $("#divLoadMore").append(`<input type="button" name="" id="" value="Semua Data Sudah Tampil" style="width:100%" class="btn btn-success margin-top-10" disabled>`)
          }
          var tpl   = $("#tplPatientNotes").html().trim();
          var datas = dataSoap
          var html = Mustache.render(tpl, datas);
          var nhtml = html.allReplace({'&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&'});
          $('#outputPatientNotes').html(nhtml);
          $('#outputPatientNotes').find('.more').each(function ()
          {
            var v = $(this).html();
            var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '&gt;', '&amp;amp;gt;': '&gt;', '&amp;lt;': '&lt;', '&amp;amp;lt;': '&lt;', '&amp;':'&', '&amp;amp;':'&','HR =':'PR ='});
  
            $(this).html(x);
          });
          $('#outputPatientNotes #head-soap').addClass('hidden');
          $('#outputPatientNotes').hide();
          if(currentPage === 1){
            $(`#outputPatientNotes-Dokter, #outputPatientNotes-Perawat`).html('');
          }
          $('#outputPatientNotes').children().each(function () {
            if ($(this).prop('tagName').toLowerCase() === 'div') return;
            let source = $(this).attr('soap-source') === 'Dokter' ? 'Dokter' : 'Perawat';
            const $cloned = $(this).clone();
            $(`#outputPatientNotes-${source}`).append($cloned);
            $cloned.find('.more').each(function () {
              let html = $(this).html();
              html = html.replace(/::btn_lihat_jangmed::/g, `<button class="btn-kecil" onclick="LihatJangmed()"><i class="fa fa-search"></i></button>`);
              html = html.replace(/::btn_lihat_resep::/g, `<button class="btn-kecil" onclick="LihatResep()"><i class="fa fa-file"></i></button>`);
              $(this).html(html);
            });
          });
          if(currentPage === 1){
            $("#divLoadMore").empty()
            if(dataSoap.DataSOAP && dataSoap.DataSOAP.length >= limit){
              $("#divLoadMore").append(`<input type="button" name="loadMore" id="loadMore" value="Muat Lebih Banyak" style="width:100%" class="btn btn-success margin-top-10">`)
            }
          }
        }
      }else{
        $.bigBox({
          title : 'Proses Gagal',
          content : `Terjadi kesalahan saat pengambilan data. Saat ini anda hanya dapat melihat data pada Site Ini Saja`,
          color : "#C46A69",
          icon : "fa fa-warning shake animated",
          timeout: 2000
        });
      }
    }
  });

  const scrollPos = $(window).scrollTop();
  $(window).scrollTop(scrollPos);
}

$(document).off("click", "#loadMore").on("click", "#loadMore", function() {
  currentPage++; // Tambah halaman setiap klik
  var tipeFilter = $("#tipeFilter").val()
  getDataCppt(tipeFilter,currentPage, limit);
});

$(document).off("click", "#btnCari").on("click", "#btnCari", function() {
  currentPage = 1;
  var tipeFilter = $("#tipeFilter").val()
  limit = (tipeFilter == 't') ? LIMIT_SEMUA_SITE : LIMIT_HANYA_SITE_INI;
  getDataCppt(tipeFilter,currentPage, limit);
});

function LihatJangmed()
{
  window.open('index5.php#m/patient/medical_support/?pid='+PID+'&regnum='+REGNUM+'&regpid='+REGPID+'&', '_blank');
}

function LihatResep()
{
  window.location.replace('index5.php#m/patient/patient_medication/?pid='+PID+'&regnum='+REGNUM+'&regpid='+REGPID+'&from=cppt&', '_blank');
}

function chk_alergi(x){
  if(x === 't'){
    alert('Pasien sudah memiliki riwayat alergi pada kunjungan sebelumnya, apabila anda menyatakan Pasien tidak memiliki alergi, data alergi sebelumnya akan otomatis terhapus ketika anda menyimpan SOAP.')
  }
}

