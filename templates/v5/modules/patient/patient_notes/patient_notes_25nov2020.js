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
    intruksi    : {}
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

    if ( TAB )
      $('a[href="#'+TAB+'"]').trigger('click');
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

    $('#ORDER').editable('toggleDisabled');
    $('#dis_order').html('. . . . . .');

  },

  isTouchDevice: function() {
    return true == ("ontouchstart" in window || window.DocumentTouch && document instanceof DocumentTouch);
  },

  initTemplates: function() {
    var tplData, tplPatientNotes, tplFormSOAP, tplPlainSOAP
        , tplCategorizeSOAP, tplModalDiagnosis, tplLocalize, tplRightBlockLab
        , tplModalAlergi, tplAddSOAP, tplAddDocument, tplBtnChooseDoc, tplVerif, tplInfoVerif, tplAllDataSoap
        , tplBtnViewDoc, tplBtnPrnDoc, tplBtnDelDoc, tplWarningTempData, tplDeletedTempData, tplPermissionDenied, tplMissmatchPidRegpid, tplModalLoading;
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
      }
    });

    if ( tpl == 'tplCategorizeSOAP' ) {
      /* ambil data vital signs dari tabel patient_vital_signs */
      $.ajax({
        url: _PATH + '/modules/patient',
        data: {cmd: 'getDataVitalSigns', JWT:_JWT, regpid:REGPID, limit:1, gcs:'t'},
        dataType: 'JSON',
        cache: true,
        success: function(data) {

          /* set vital signs */
          var weight = data.data[0] ? data.data[0].weight : '',
              height = data.data[0] ? data.data[0].height : '',
              bmi = data.data[0] ? data.data[0].bmi : '',
              bp = data.data[0] ? (data.data[0].bp_diastolik ? data.data[0].bp + ' / ' + data.data[0].bp_diastolik : data.data[0].bp) : '',
              pr = data.data[0] ? data.data[0].pr : '',
              rr = data.data[0] ? data.data[0].rr : '',
              temperature = data.data[0] ? data.data[0].temperature : '';
          var vsigns  = 'Berat Badan = ' + weight +', ';
              vsigns += 'Tinggi Badan = ' + height + ', ';
              vsigns += 'BMI = ' + bmi + ', ';
              vsigns += 'Tekanan Darah = ' + bp + ', ';
              vsigns += 'Frekuensi Nadi = ' + pr + ', ';
              vsigns += 'Frekuensi Nafas = ' + rr + ', ';

          // B: Harcode, Khusus RANAP & IGD Ada CGS & Plaing Level
          if (DEPT == 5 || DEPT == 18)
          {
            var cgs_e = data.data[0].gcse ? data.data[0].gcse : '',
                cgs_m = data.data[0].gcsm ? data.data[0].gcsm : '',
                cgs_v = data.data[0].gcsv ? data.data[0].gcsv : '',
                cgs = data.data[0].gcs ? data.data[0].gcs : '',
                pain_level = data.data[0].pain_level ? data.data[0].pain_level : '';

              vsigns += 'Suhu = ' + temperature + ', ';
              vsigns += 'E = ' + cgs_e + ', ';
              vsigns += 'M = ' + cgs_m + ', ';
              vsigns += 'V = ' + cgs_v + ', ';
              vsigns += 'GCS = ' + cgs + ', ';
              vsigns += 'Skala Nyeri = ' + pain_level + ';';
          }
          else
            vsigns += 'Suhu = ' + temperature + ';';
          // E: Harcode, Khusus RANAP & IGD Ada CGS & Plaing Level

          $('#VITAL').editable('setValue',vsigns);
          $('textarea[name=VITAL]').text(vsigns);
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
          $('#gambar_body_map').html("<img src='"+data.data+"'>");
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

  initEvent: function() {

    var url = window.location.href;
    var aurl= url.split('#');

    var t = PatientNotes;

    /* TOGGLE SOAP DETAIL */
    $(document).off('click', 'button[id^=toggle-note]').on('click', 'button[id^=toggle-note]', function(){
      var data_id = $(this).attr('data-id');
      $('#med-note-'+data_id).slideToggle('fast');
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


    /* tampilkan semua data SOAP / all data soap */
    $("#tabCater").off('click', '#all_soap').on('click', '#all_soap', function(){

      var tpl  = tplAllDataSoap.innerHTML.trim();
      var data = undefined;

      $.ajax({
          url: _PATH + '/modules/patient/patient_notes',
          data: {cmd: 'apiGetAllDataSoap', pid:PID, JWT:_JWT},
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
              $('#allDataNotes').find('button[id^="toggle-note"]').hide();
              $('#allDataNotes').find('#regis_info').removeClass('hidden');

              $('#myModal #start-date').attr('id', 'start-date-soap');
              $('#myModal #end-date').attr('id', 'end-date-soap');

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

            } else {
              $.bigBox({
                title : "Tidak Ada Data SOAP",
                content : "Tidak ada data SOAP yang tersimpan pada sistem.",
                color : "#E43C3A",
                icon : "fa fa-warning shake animated"
              });
              return false;
            }
          }
      });

    });

    $(document).off('click', '#print-soap').on('click', '#print-soap', function(e){
      e.preventDefault();
      var start_date = $('#myModal #start-date-soap').val();
      var end_date = $('#myModal #end-date-soap').val();
      var regpid = REGPID;
      var pid = PID;

      var check = t.checkPeriodeDate(start_date, end_date);

      if(!check) {
        return check;
      }

      var x = screen.width/2 - 1400/2; 
      var y = screen.height/2 - 800/2;

      window.open('index5.php#m/patient/?cmd=apiGetTplPrint&filename=print_soap&pid='+pid+'&regpid='+regpid+'&start_date='+start_date+'&end_date='+end_date, 'print-soap', 'width=1400, height=800,left='+x+',top='+y);
    });

    $(document).off('click', '#cari-soap-modal').on('click', '#cari-soap-modal', function(e){
      e.preventDefault();
      var elems = $('#allDataNotes li');

      t.openModalLoading(tplModalLoading);

      for (var index = 0; index < elems.length; index++) {
        var elem = elems[index];
        elem.classList.remove('hidden');
        var tanggal = elem.getAttribute('data-tanggal');
        var start_date = $('#start-date-soap').val();
        var end_date = $('#end-date-soap').val();

        var check = t.checkPeriodeDate(start_date, end_date);

        if(!check) {
          setTimeout(() => {
            t.closeModalLoading(tplModalLoading);
          }, 1000);
          return check;
        }

        var exp_start_date = start_date.split('-');
        var exp_end_date = end_date.split('-');
        var exp_tanggal = tanggal.split('-');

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
    });

    /* SAVE SOAP */
    $(document).off('click', '#saveSOAP').on('click', '#saveSOAP', function(){

      var x = $('.editableform');

      if ( x.length > 0 ) {
        x.submit();
      }

      /* cek jika pasien sudah discharged */
      $.ajax({
        url: _PATH + '/modules/patient/patient_notes',
        data: {cmd: 'apiCekDischarge', regpid:REGPID, JWT:_JWT},
        dataType: 'JSON',
        async: false,
        success: function(d) {
         /* if ( d.success ) {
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
          } else*/ if ( d.msg == 'please_relogin' ) {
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
      });

      /* cek perubahan data SOAP */
      t.cekChecksum('saveSOAP');

      /* cek jika diagnosis jangan kosong */
      var ediag = $('#DIAGNOSIS').attr('data-emptytext');
      var vdiag = $('textarea[name=DIAGNOSIS]').val();

      var tipe  = $('#tipe-soap').val();
      var kode_trans = $('#kode_trans').val();
      var order_idTemp = $('#order_idTemp').val();
      var order_typeTemp = $('#order_typeTemp').val();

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

      popConfirm('Data SOAP sudah benar? lanjutkan proses simpan?', function(c){
        if ( c == 'Yes' ) {

          $('input').attr('disabled','disabled');
          $('button').attr('disabled','disabled');

          $.ajax({
            url: _PATH + '/modules/patient/patient_notes/',
            data: data,
            dataType: 'JSON',
            async: false,
            success: function(d){
            if(d.success) {

              $.bigBox({
                title : 'Proses berhasil',
                content : 'SOAP berhasil disimpan',
                color : "#65B065",
                icon : "fa fa-check",
                timeout: 3000
              });

              var _url = window.location.href;
              var _xurl = _url.replace('&tab=tabSOAP','');
              window.location.replace(_xurl + '&tab=tabSOAP');
              window.location.reload();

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
      $('#addCatper').show();
      t.setCatperTab();

      if ( _interval ){
        clearInterval(_interval);
      }
      _interval = setInterval(function(){ t.setCatperTab(); }, 30000);
    });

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
              if ( d.success )
                t.setCatperTab();
            }
          });
        }
      });
    });

    /* click add catatan perawat */
    $('#addCatper').off('click').on('click', function(){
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

      if(_ISBILL == 't')
      {
        $('#blockedSOAP').removeClass("hidden");
       // $("#comboDokSOAP").hide();
        //$("#footerSOAP").hide();
      }
      else if ( IS_DOKTER == '1' && DOC_DEPT == '0' )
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
            if (d.count > 0) {
              openModal('tplWarningTempData');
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
          document.getElementById("planing_text").innerHTML = 'MONITORING DAN EVALUASI' ;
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
          $('.tab-content').find('.r-annotations').addClass('hidden');
        }

        $('.scrolling-tabs').scrollingTabs();
      }
    });

    /* event saat tab catatan terintegrasi click*/
    $('#soap-content #cater-tab').off('click').on('click', function(){
      $('#addDocument').hide();
      $('#addCatper').hide();
      t.loadData();
      $('[rel=tooltip]').tooltip();
    });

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

    /* input vital sign */
    $(document).off('click', '#inputTtv').on('click', '#inputTtv', function(){

      var weight = $('#weight').val();
      var height = $('#height').val();
      var bmi = $('#bmi').val();
      var bp = $('#bp').val();
      var bp_diastolik = $('#bp_diastolik').val();
      var rr = $('#rr').val();
      var pr = $('#pr').val();
      var temperature = $('#temperature').val();

      if ( !weight || !height || !bmi || !bp || !bp_diastolik || !rr || !pr || !temperature ) {
        $.bigBox({
          title : "Isian belum lengkap",
          content : "Isian belum terisi semua, silakan lengkapi semua inputan yg tersedia untuk melanjutkan proses",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      } else {
        insertToPatientVitalSigns($('textarea[name=VITAL]'), true);
        var txt = $('textarea[name=VITAL]').text();
        $('#VITAL').editable('setValue',txt);
      }
      
    });

/*=================================================================================================== SETUP KONSUL =============================================*/
  $(document).off('click', '#KONSUL').on('click', '#KONSUL', function(){

    $(this).editable('toggle');

    /* ambil form html konsulnya */

    var is_jamin = $(this).attr('data-ifirm');

    //if( is_jamin == 0 ) {
      var ctn = undefined;
      if ( INP == 't' || DEPT == 18 ) {
        ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_konsul_form_ranap&from=soap&regpid='+REGPID, function(res, stat, xhr){
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();

                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {
                  $('#diagnosa_perujuk').text(icd);
                } 

              });
      } else {
        ctn = $('<div class="modal-body">')
              .load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_konsul_form&from=soap&regpid='+REGPID, function(res, stat, xhr){
                var icd = $('textarea[name=DIAGNOSIS]').val().trim();

                if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {
                  $('#diagnosa_perujuk').text(icd);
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
      var dsid = $('#konsul_dsid').val();
      var diag = $('#diagnosa_perujuk').val();
      var cttn = $('#catatan').val();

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
        konsul_dsid: dsid,
        diagnosa_perujuk: diag,
        catatan: cttn,
        inp: 't'
      };
    } else {
      var tipe = $('#tipe_regis:checked').val();
      var tgl  = $('#tgl_konsul').val();
      var dsid = $('#konsul_dsid').val();
      var diag = $('#diagnosa_perujuk').val();
      var cttn = $('#catatan').val();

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
        catatan: cttn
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
      window.open('index.php?mod=rajal_pengkajian_noheader&cmd=chooseImage&pid='+PID+'&regpid='+REGPID,'','width=740,height=620,menubar=yes,resizable=yes,scrollbars=yes');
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

      //PatientNotes.saveSessionSOAP(REGPID, group, 'DIAGNOSIS', txt);
      PatientNotes.saveTempdata(group, 'DIAGNOSIS', txt);
      closeModal();
    });

    /* cancel input icd */
    $(document).off('click', '#cancelICD').on('click', '#cancelICD', function(){
      $('#search_icd10').autocomplete('destroy');
    });

/*=============================================================================================== END SETUP ICD / DIAGNOSIS =============================================*/


/*=================================================================================================== SETUP ORDER =============================================*/
    /* ORDER MODAL */
    $(document).off('click', '#table-planning-soap #ORDER, .r-addMedicalOrder').on('click', '#table-planning-soap #ORDER, .r-addMedicalOrder', function(){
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
      var listRad       = $('#radSelectedProcedures tbody tr');
      var listProcedure = $('#procedureSelectedProcedures tbody tr');
      var listEquipment = $('#equipmentSelectedProcedures tbody tr');
      var listHemodialisa = $('#hemoSelectedProcedures tbody tr');
      var listRehab       = $('#rehabSelectedProcedures tbody tr');
      var listGizi      = $('#giziSelectedProcedures tbody tr');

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

      if ( !$('#rad_tester_id').val() && $(listRad).length > 0 ) { 
        $.bigBox({
          title : "Dokter Radiologi Belum dipilih",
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
	if(typeof $('[name="consul_ordered[]"]:checked').val() === "undefined" &&  $('.rehab_doc').find(":selected").text() != "") {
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



      popConfirm('Medical Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', function(confirm){
        if ( confirm == 'Yes' ) {
          var dataTxt = '';

/* LOOP LABORATORI =============================  */
          if ( listLab.length > 0 ) {
            var labTxt      = '# Lab : \n';
            var dk_lab      = $('#lab_diagnosa_klinik').val();
            var nk_lab      = $('#lab_catatan_klinik').val();
            var lab_tester  = $('#lab_tester_id').val();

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
              console.log(data.msg);
            }, 'json');
          }

/* LOOP TINDAKAN =============================================== */
          if ( listProcedure.length > 0 ) {
            var procedureTxt = '# Procedure : \n';
            var tdk_doc_id   = $('#tdk_doc_id').val();
            var tdk_did      = $('#tdk_did').val();
            var cdis        = $('input[name="cdis"]:checked').length;
            if(cdis > 0) var vdis = 't';
            else var vdis = 'f';
            var discall     = $('#discall').val();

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

            var checksum = $('#checksum').val();
            var data = {
              cmd: 'saveTempDataSoapArray',
              regpid: REGPID,
              tipe: 'rhb', 
              id: 0,
              text: arrorder.join('|'),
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
            if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures' && $(this)[0].id!=null)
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
            $('#ORDER').editable('setValue', dataTxt);
            $('textarea[name=ORDER]').val(dataTxt);
            $('#dis_order').html('');
            //PatientNotes.saveSessionSOAP(REGPID, 'planning', 'ORDER', dataTxt);
            t.saveTempdata('planning', 'ORDER', dataTxt);
            t.setSoapValue();
          }
          else {
            $('#ORDER').editable('setValue', '');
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
      
      var html = $('<div class="modal-body">').load(_PATH + '/modules/patient?cmd=apiGetTpl&filename=patient_alergi_form&regpid='+REGPID, function(res, stat, xhr){});

      /*openModal('tplModalAlergi');*/
      openModal(html, null, true);

      $('#myModal .modal-dialog').removeAttr('style');
      $('#myModal .modal-dialog').addClass('modal-xl');

      /* ambil data dari temp_soap_data */
      $.get(_PATH + '/modules/patient/patient_notes', {cmd: 'getTempSoapData', regpid: REGPID, tipe: 'alg'}, function(data){
        if ( data.success ) {
          var d = data.data;
          var list = $('#selectedAlergi tbody');
          $.each(d, function(k, v){

            var s1 = '', s2 = '', s3 = '';

            if ( v.qty == 1 ) s1 = 'selected';
            else if ( v.qty == 2 ) s2 = 'selected';
            else if ( v.qty == 3 ) s3 = 'selected';

            var item  = '<tr row-id="'+v.data_id+'">';
                item += '<input type="hidden" id="tsdid" value='+v.tsdid+' />';
                item += '<td> '+v.data_text+'</td>';
                item += '<td> \
                          <label class="input"> \
                            <input type="text" id="nature_of_reaction" value="'+v.other_notes+'" /> \
                          </label> \
                        </td>';
                item += '<td> \
                            <label class="select" class="input-sm font-xs"> \
                              <select id="severity"> \
                                <option></option> \
                                <option value="1" '+s1+'>High</option> \
                                <option value="2" '+s2+'>Medium</option> \
                                <option value="3" '+s3+'>Low</option> \
                              </select> <i></i>\
                            </label> \
                        </td>';
                item += '<td align="center"> <i class="fa fa-times fa-lg pointer text-danger" id="deleteAlergi" row-id="'+v.data_id+'"></i> </td>';
                item += '</tr>';
            $(item).prependTo(list);
          });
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

        var no = 1;

        $(listAlergi).each(function(){
          var name      = $(this).find('td:first').text().trim();
          var nor       = $(this).find('input[id=nature_of_reaction]').val();
          var severity  = $(this).find('select[id=severity]').val();
          var tsdid     = $(this).find('#tsdid').val();
          
          alg_ids.push(no);
          alg_namas[no] = name;
          alg_severitys[no] = severity;
          alg_nor[no] = nor;
          alg_tsdids[no] = tsdid;

          alergiTxt += name + '\n';

          no++;
        });

        /* save ke temp table */
        var data = {
          cmd: 'saveTempDataSoapArray', 
          regpid: REGPID, 
          tipe: 'alg', 
          id: alg_ids,
          qty: alg_severitys,
          diag: alg_nor,
          text: alg_namas,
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
            $('textarea[name=ALERGI]').text(et);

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


/********************************************************* DOKUMEN ASSESMENT*/    
    $(document).off('click', '#btnViewDoc').on('click', '#btnViewDoc', function(){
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

    $(document).off('click', '#btnDelDoc').on('click', '#btnDelDoc', function(){
      var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        alid = $(this).attr('data-alid'),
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

        t.delDocument(pid, regpid, regnum, alid, adlid, delete_note);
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
    $(document).off('change', 'textarea[name="subjective"],textarea[name="objective"],textarea[name="assesment"],textarea[name="planning"]')
               .on('change','textarea[name="subjective"],textarea[name="objective"],textarea[name="assesment"],textarea[name="planning"]', function(){
                  var name = $(this).attr('name'),
                      val  = $(this).val();
                  PatientNotes.saveTempdata('plain', name, val);
               });
    /* e : myTask : Fitur Save Temporary SOAP Perawat */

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
        data['DataSOAP'].sort(function (a, b)
        {
          var _a = new Date(a['diag_date']+' '+a['diag_time']).getTime();
          var _b = new Date(b['diag_date']+' '+b['diag_time']).getTime();
          //return (a['diag_time'] > b['diag_time']);
          //return (_a > _b);
          return _b - _a;
        });
      }

      var html = Mustache.render(tpl, data);
      //var nhtml = html.allReplace({'&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
      var nhtml = html.allReplace({'&amp;gt;': '>', '&amp;amp;gt;': '>', '&amp;lt;': '<', '&amp;amp;lt;': '<', '&amp;':'&', '&amp;amp;':'&'});

      $('#outputPatientNotes').html(nhtml);
      $('#outputPatientNotes').find('.more').each(function ()
      {
        var v = $(this).html();
        //var x = v.replace(/\r|\n/g, '<br />');
        //var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>','&amp;lt;': '<', '&amp;':'&'});
        var x = v.allReplace({"\n":'<br>', "\r":'<br>', '&amp;gt;': '>', '&amp;amp;gt;': '>', '&amp;lt;': '<', '&amp;amp;lt;': '<', '&amp;':'&', '&amp;amp;':'&'});

        $(this).html(x);
      });
      $('#outputPatientNotes #head-soap').addClass('hidden');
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

                /* temp lab data : mengambl data parameter lab dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'lab', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                      /* masukan parameter lab ke list */
                      $.each(data.data, function(k, v){
                        insertProcedure(v.data_id, v.data_text, $('#labSelectedProcedures tbody'), v.cito, v.tsdid, v.qty, false, v.ppid);
                      });

                      /* set doctor dari temp data */
                      $('#lab_tester_id').val(data.data[0].doc_id);

                      /* set diagnosa klinik jika ada datanya */
                      if ( data.data[0].other_notes )
                        $('#lab_diagnosa_klinik').text(data.data[0].other_notes);

                      /* set catatan klinik jika ada datanya */
                      if ( data.data[0].notes )
                        $('#lab_catatan_klinik').text(data.data[0].notes);

                      /* perj_lab, jika order perjanjian maka harus autocheck dan isi tanggal perjanjian */
                      if ( data.perj != false ) {
                        $('#cek_perj_lab').trigger('click');
                        $('#cek_perj_lab').prop('checked', true);
                        $('#tgl_perj_lab').val(data.perj);
                      }
                  
                    }
                  }
                });

                /* temp rad data : mengambil data parameter rad dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'rad', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                      /* masukan parameter rad ke list */
                      $.each(data.data, function(k, v){
                        insertProcedure(v.data_id, v.data_text, $('#radSelectedProcedures tbody'), v.cito, v.tsdid, v.qty, false, v.ppid);
                      });

                      /* set doctor dari temp data */
                      $('#rad_tester_id').val(data.data[0].doc_id);

                      /* set diagnosa klinik jika ada datanya */
                      if ( data.data[0].other_notes )
                        $('#rad_diagnosa_klinik').text(data.data[0].other_notes);

                      /* set catatan klinik jika ada datanya */
                      if ( data.data[0].notes )
                        $('#rad_catatan_klinik').text(data.data[0].notes);

                      /* perj_lab, jika order perjanjian maka harus autocheck dan isi tanggal perjanjian */
                      if ( data.perj != false ) {
                        $('#cek_perj_rad').trigger('click');
                        $('#cek_perj_rad').prop('checked', true);
                        $('#tgl_perj_rad').val(data.perj);
                      }
                    }
                  }
                });

                /* temp tdk data : mengambil data parameter tdk dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'tdk', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                      /* masukan parameter tdk ke list */
                      $.each(data.data, function(k, v){
                        insertProcedure(v.data_id, v.data_text, $('#procedureSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                      });

                      /* set did dari temp data */
                      $('#tdk_did').val(data.data[0].did);

                      /* set doctor dari temp data */
                      $('#procedureForm #tdk_doc_id').val(data.data[0].doc_id);
                    }
                  }
                });

                /* temp hemo data : mengambil data parameter tdk dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'hemo', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                      /* masukan parameter tdk ke list */
                      $.each(data.data, function(k, v){
                        insertProcedure(v.data_id, v.data_text, $('#hemoSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                      });

                      /* set doctor dari temp data */
                      $('#hemoForm #tdk_doc_id').val(data.data[0].doc_id);

                      /* set diagnosa klinik jika ada datanya */
                      if ( data.data[0].other_notes )
                        $('#hemo_diagnosa_klinik').text(data.data[0].other_notes);

                      /* set catatan klinik jika ada datanya */
                      if ( data.data[0].notes )
                        $('#hemo_catatan_klinik').text(data.data[0].notes);
                    }
                  }
                });

                /* temp rehab data : mengambil data parameter tdk dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'rhb', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {
                      /* masukan parameter tdk ke list */
                      $.each(data.data, function(k, v) {
                        var orders = v.data_text.split('|');
                        $.each(orders, function(x,y){
                          $('#rehabForm input[name="consul_ordered[]"][value="'+y+'"]').prop('checked', 'checked');
                        });
                      });

                      /* set doctor dari temp data */
                      $('#rehabForm #tdk_doc_id').val(data.data[0].doc_id);

                      /* set diagnosa klinik jika ada datanya */
                      if ( data.data[0].other_notes )
                        $('#rehab_diagnosa_klinik').text(data.data[0].other_notes);

                      /* set catatan klinik jika ada datanya */
                      if ( data.data[0].notes )
                        $('#rehab_catatan_klinik').text(data.data[0].notes);
                    }
                  }
                });

                /* temp gizi data : mengambil data parameter tdk dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'gizi', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) {                 
                      $('#giziForm #is_order').prop('checked', 'checked');

                      /* set doctor dari temp data */
                      $('#giziForm #tdk_doc_id').val(data.data[0].doc_id);

                      /* set diagnosa klinik jika ada datanya */
                      if ( data.data[0].other_notes )
                        $('#gizi_diagnosa_klinik').text(data.data[0].other_notes);

                      /* set catatan klinik jika ada datanya */
                      if ( data.data[0].notes )
                        $('#gizi_catatan_klinik').text(data.data[0].notes);
                    }
                  }
                });

                /* temp equ data : mengambil data parameter tdk dari temp_data_soap */
                $.ajax({
                  url: _PATH + '/modules/patient/patient_notes',
                  data: {cmd: 'getTempSoapData', tipe: 'equ', regpid:REGPID, JWT:_JWT},
                  dataType: 'JSON',
                  success: function(data) {
                    if ( data.success ) { 

                      /* masukan parameter tdk ke list */
                      $.each(data.data, function(k, v){
                        insertProcedure(v.data_id, v.data_text, $('#equipmentSelectedProcedures tbody'), false, v.tsdid, v.qty, false, v.ppid);
                      });                   

                      /* set doctor dari temp data */
                      $('#equipmentForm #tdk_doc_id').val(data.data[0].doc_id);
                    }
                  }
                });

                /* temp other support data : mengambil data parameter tdk dari temp_data_soap */
                $('table[id$=SelectedProcedures]').each(function(){
                  if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures' && $(this)[0].id!=null)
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

  saveTempdata: function(grup, tipe, data) {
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
      }
    });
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
            if ( d.length == 1 ) {
              ctn += '<div class="btn btn-default col-xs-12 font-xs padding-5 tgl-soap" rel="tooltip" title="'+v.tipe+'" data-id="'+v.id+'">'+v.tgl+'</div>';
            } else {
              ctn += '<div class="btn btn-default col-xs-6 font-xs padding-5 tgl-soap" rel="tooltip" title="'+v.tipe+'" data-id="'+v.id+'">'+v.tgl+'</div>';
            }
          });
          $(list).append(ctn);
        }
      }
    });

    return false;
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

          var html = '', doc_name = d.doc_name, tgl_diag = d.tgl_diag;

          if ( title == 'Rawat Jalan' ) {
            var sub = d.data.subjective, obj = d.data.objective, ass = d.data.assesment, pla = d.data.planning, pla_in = d.data.intruksi;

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
                          <td class="padding-5" valign="top">'+v+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>OBJECTIVE</b></td> \
                        </tr>';

              /* loop objective */
              $.each(obj, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+v+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>ASSESMENT</b></td> \
                        </tr>';

              /* loop assesment */
              $.each(ass, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+v+'</td> \
                        </tr>';
              });

              html += '<tr> \
                          <td class="padding-5" colspan="2" valign="top"><b>PLANNING</b></td> \
                        </tr>';

              /* loop planning */
              $.each(pla, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+v+'</td> \
                        </tr>';
              });

              /* loop intruksi */
              $.each(pla_in, function(k,v){
                html += '<tr> \
                          <td class="padding-5" width="30%" valign="top" bgcolor="#B1D6F9">'+k+'</td> \
                          <td class="padding-5" valign="top">'+v+'</td> \
                        </tr>';
              });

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
          $('.tgl-diag').html('Added on <span class="text-primary">' + tgl_diag + '</span>');
          $(list).html(html);
        }
      }
    });

    return false;
  },

  getData: function() {
    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: PID, regpid: REGPID },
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
            tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url, 'data-old_templates': is_old_templates});

            tpl2 = $.parseHTML(tplBtnPrnDoc.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-url': url_prn});

            tpl3 = $.parseHTML(tplBtnDelDoc.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

            //console.log(arr[6] + ' => ' + url);
            if (is_scan == 'f' && is_form_builder == 'f')
              tpl = tpl1[0].outerHTML + tpl3[0].outerHTML;
            else if (is_scan == 't' || is_form_builder == 't')
              tpl = tpl2[0].outerHTML + tpl3[0].outerHTML;
            else
              tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;

            return tpl;
          },

          "targets": [4]
        },

        // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
        { className: "text-center", "targets": [1, 4] }
      ]
    });
  },

  getDataDocument: function () {

    var provider = 0;
    if ( IS_PERAWAT )
      provider = 1;
    else if ( IS_DOKTER )
      provider = 2;

    $.ajax({
      url     : _PATH+'/modules/patient/patient_medical_document',
      data    : { cmd: 'apiGetDocs', JWT: _JWT, pid: PID, regpid: REGPID, provider: provider },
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
                var arr = row[0].split('|');
                var alid = arr[0];
                var pid = arr[1];
                var regnum = arr[2];
                var regpid = arr[3];
                var is_scan = arr[4];
                var is_old_templates = arr[5];
                var link = arr[6];
                var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid;

                tpl = $.parseHTML(tplBtnChooseDoc.innerHTML.trim());
                tpl = $(tpl).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-scan': is_scan, 'data-old_templates': is_old_templates, 'data-url':url});

                return tpl[0].outerHTML;
              },

              "targets": [7]
            },

            // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
            { className: "text-center", "targets": [1, 4, 5, 6, 7] }
        ]
    });
  },

  getLinkDocument: function (is_scan, is_old_templates, url) {
    $('#myModal .modal-dialog').removeClass('modal-xl');
    if (is_scan == 't' || is_old_templates == 'f') {
      window.location.hash = url;
      window.location.reload();
    } else {
      closeModal();
      loadURL(url, $('div#content-assesment'));
    }
  },

  setCatperTab: function(){
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiGetCatper', regpid:REGPID, JWT: _JWT},
      dataType: 'JSON',
      success: function(d) {
        if ( d.success ) {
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

  setCatperDatatable: function(data){
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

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
        {defaultContent:''}
      ],

      // set data
      "data": data,

      "columnDefs": [
        {
          render: function ( data, type, row, meta ) {
            return '<a class="btn btn-default font-xs" id="delCatper" data-id="'+data+'"> <i class="fa fa-times"></i> </a>';
          },
          targets: 5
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

  delDocument: function (pid, regpid, regnum, alid, adlid, note) {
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
                getToken(_JWT, 'PatientDocs', 'delDocument', { pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid, note: note });
                return false;
              }
              else
              {
                title = data.title;
                content = data.msg;

                if (data.success)
                {
                  PatientDocs.updateData('reload');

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

          $.each(data, function(k,v) {

            /* s : myTask : Fitur Save Temporary SOAP Perawat */
            if ( k == 'plain' )
            {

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
            }
            else
            {
              $.each(v, function(x, y) {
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
                        if ( p_tipe != w ) {
                          txt_order += '# ' + w.toUpperCase() + " : \n";
                        }

                        txt_order += z;
                      }
                    }

                    p_tipe = w;
                  });

                  if ( txt_order.length > 0 ) {
                    $('#ORDER').editable('setValue',txt_order);
                    $('textarea[name=ORDER]').text(txt_order);
                    $('#dis_order').html('');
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
                  } else {
                    $('#'+x).editable('setValue', y);
                    $('textarea[name='+x+']').text(y);
                  }
                }

              });
            }
            
          });
        }
      }
    });
  },

  /* myTask_template_soap */
  setSoapValFromTemplate: function(cchpi,pmh,psh,sub_other,pexam,sexam,obser,obj_other,problem,pnote,ass_other,advice,pla_other){
    if ( atob(cchpi) ) {
      $('#CCHPI').editable('setValue',atob(cchpi));
      $('textarea[name=CCHPI]').text(atob(cchpi));
      PatientNotes.saveTempdata('subjective', 'CCHPI', atob(cchpi));
    }

    if ( atob(pmh) ) {
      $('#PMH').editable('setValue',atob(pmh));
      $('textarea[name=PMH]').text(atob(pmh));
      PatientNotes.saveTempdata('subjective', 'PMH', atob(pmh));
    }

    if ( atob(psh) ) {
      $('#PSH').editable('setValue',atob(psh));
      $('textarea[name=PSH]').text(atob(psh));
      PatientNotes.saveTempdata('subjective', 'PSH', atob(psh));
    }

    if ( atob(sub_other) ) {
      $('[id=OTHER][data-group=subjective]').editable('setValue',atob(sub_other));
      $('textarea[name=OTHER][data-group=subjective]').text(atob(sub_other));
      PatientNotes.saveTempdata('subjective', 'OTHER', atob(sub_other));
    }

    if ( atob(pexam) ) {
      $('#PEXAM').editable('setValue',atob(pexam));
      $('textarea[name=PEXAM]').text(atob(pexam));
      PatientNotes.saveTempdata('objective', 'PEXAM', atob(pexam));
    }

    if ( atob(sexam) ) {
      $('#SEXAM').editable('setValue',atob(sexam));
      $('textarea[name=SEXAM]').text(atob(sexam));
      PatientNotes.saveTempdata('objective', 'SEXAM', atob(sexam));
    }

    if ( atob(obser) ) {
      $('#OBSER').editable('setValue',atob(obser));
      $('textarea[name=OBSER]').text(atob(obser));
      PatientNotes.saveTempdata('objective', 'OBSER', atob(obser));
    }

    if ( atob(obj_other) ) {
      $('[id=OTHER][data-group=objective]').editable('setValue',atob(obj_other));
      $('textarea[name=OTHER][data-group=objective]').text(atob(obj_other));
      PatientNotes.saveTempdata('objective', 'OTHER', atob(obj_other));
    }

    if ( atob(problem) ) {
      $('#PROBLEM').editable('setValue',atob(problem));
      $('textarea[name=PROBLEM]').text(atob(problem));
      PatientNotes.saveTempdata('assesment', 'PROBLEM', atob(problem));
    }

    if ( atob(pnote) ) {
      $('#PNOTE').editable('setValue',atob(pnote));
      $('textarea[name=PNOTE]').text(atob(pnote));
      PatientNotes.saveTempdata('assesment', 'PNOTE', atob(pnote));
    }

    if ( atob(ass_other) ) {
      $('[id=OTHER][data-group=assesment]').editable('setValue',atob(ass_other));
      $('textarea[name=OTHER][data-group=assesment]').text(atob(ass_other));
      PatientNotes.saveTempdata('assesment', 'OTHER', atob(ass_other));
    }

    if ( atob(advice) ) {
      $('#ADVICE').editable('setValue',atob(advice));
      $('textarea[name=ADVICE]').text(atob(advice));
      PatientNotes.saveTempdata('planning', 'ADVICE', atob(advice));
    }

    if ( atob(pla_other) ) {
      $('[id=OTHER][data-group=planning]').editable('setValue',atob(pla_other));
      $('textarea[name=OTHER][data-group=planning]').text(atob(pla_other));
      PatientNotes.saveTempdata('planning', 'OTHER', atob(pla_other));
    }
  }

};

$(document).ready(function(){
  PatientNotes.init();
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

