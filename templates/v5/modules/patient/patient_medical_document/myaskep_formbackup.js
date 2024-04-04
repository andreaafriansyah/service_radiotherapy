var AskepForm =
{

  images: {},

  init: function ()
  {

    this.initTemplates();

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
      $(img).append('<link href="/assets/literallycanvas-0.4.11/css/literallycanvas.css" rel="stylesheet">');

      $.getScript('/assets/literallycanvas-0.4.11/js/react-with-addons.js', function ()
      {
        $.getScript('/assets/literallycanvas-0.4.11/js/literallycanvas.js', function ()
        {
          $.each(img, function (idx, val)
          {
            var myshape;

            // kalau edit, gunakan nilai dr db
            if (typeof myjson !== 'undefined')
            {
              var mydata1 = JSON.parse(myjson);
              var mydat = mydata1['data_'+$(val).attr('name')];
              var myimage = $(val)[0];
              // console.log('data:'+mydata1['data_'+$(val).attr('name')]);

              if (mydat.length > 0)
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
              imageURLPrefix: '/assets/literallycanvas-0.4.11/img/', tools: LC.defaultTools, width: myshape.image.width, height: myshape.image.height,
            });

            lc.saveShape(myshape);

            // awal, samain
            $('#data_'+$(val).attr('name')).val(lc.getImage().toDataURL());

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
      // console.log(JSON.parse(myjson));
      var mydata = JSON.parse(myjson);

      $.each(mydata, function (idx, val)
      {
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

            if (obj.attr('type').toLowerCase() == 'radio')
              $('[name="'+idx+'"][value="'+val+'"]').prop('checked', true).trigger('change');
            else if (obj.attr('type').toLowerCase() == 'text')
              $('[name="'+idx+'"]').attr('value', val).trigger('change');
            else if (obj.attr('type').toLowerCase() == 'hidden')
              $('[name="'+idx+'"]').attr('value', val);
            else if (obj.attr('type').toLowerCase() == 'textarea')
              $('[name="'+idx+'"]').val(val);
            else if (obj.attr('type').toLowerCase() == 'select')
            {
              $('[name="' + idx + '"]').attr("selected", "selected").val(val);

              arr_select.push({
                obj: idx,
                nilai: val
              });
            }
          }

          /* myTask : ICD 9 CM di Laporan Operasi */
          if ( is_read_only != 't' ) {
            var val_1 = $('#tindakan_bedah_1').val(),
                val_2 = $('#tindakan_bedah_2').val(),
                val_3 = $('#tindakan_bedah_3').val(),
                val_4 = $('#tindakan_bedah_4').val();

            if ( val_1 != '' ) { $('#clear_tdk_1').removeClass('hidden'); }
            if ( val_2 != '' ) { $('#clear_tdk_2').removeClass('hidden'); }
            if ( val_3 != '' ) { $('#clear_tdk_3').removeClass('hidden'); }
            if ( val_4 != '' ) { $('#clear_tdk_4').removeClass('hidden'); }
          }
          
        }

        // console.log('idx:'+idx+' '+'val:'+val);
      });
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
              $('#allDataNotesFromDocument').find('button[id^="toggle-note"]').hide();
              $('#allDataNotesFromDocument').find('#regis_info').removeClass('hidden');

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

    $('input[mtype=pukul]').timepicker({
        minuteStep: 1,
        showMeridian: false
    });

    $('input[mtype=pukul]').on('change', function(){
      var timePicked = $(this).val();
      if(timePicked.length < 5) {
        $(this).val("0" + timePicked);
      }
    });
    $('input[mtype=pukul]').trigger('change');

  },

  initTemplates: function() {
    // tempaltes
    var tplAllDataSoapFromDocument, tplPatientNotesFromDocument;
  },

  saveAskep: function (tipe)
  {
    if (tipe == 'final')
    {
      if (confirm('Save Final ?'))
      {
        var s = $("[myid='check_cara']");

        /*
        var vals = {};
        $.each(s, function (k,v) {
          if ($(v).val() != '') {
            vals[$(v).attr('name')] = $(v).val();
          }
        });

        console.log(vals);
        console.log($(s).serialize());
        */

        var ss = $(s).serialize();

        $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm&final=yes', ss,
          function (data)
          {
            // $parent.html("<img src='../images/loader.gif' alt='loading...' />");
            // $('#loading').toggle();
            switch (data.result)
            {
              case "ok":
                $('#save_final').attr('style', 'display: none;');
                $('#save_draft').attr('style', 'display: none;');

                alert('Done.');                
                location.href = 'index5.php#m/patient/patient_medical_document/?pid='+$('[name="pid"]').val()+'&regpid='+$('[name="regpid"]').val()+'&'+myrnd;
                break;

              default:
                alert('Error.'+data.result);
            }
          }, 'json'
        );
      }
    } 
    else
    {
      if (confirm('Save Draft ?'))
      {
        var s = $("[myid='check_cara']");

        /*
        var vals = {};
        $.each(s, function (k,v) {
          if ($(v).val() != '') {
            vals[$(v).attr('name')] = $(v).val();
          }
        });

        console.log(vals);
        console.log($(s).serialize());
        */

        var ss = $(s).serialize();

        $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm', ss,
          function (data)
          {
            // $parent.html("<img src='../images/loader.gif' alt='loading...' />");
            // $('#loading').toggle();
            switch (data.result)
            {
              case "ok":
                alert('Done.');
                location.href = 'index5.php#m/patient/patient_medical_document/?pid='+$('[name="pid"]').val()+'&regpid='+$('[name="regpid"]').val()+'&'+myrnd;
                break;

              default:
                alert('Error.'+data.result);
            }
          }, 'json'
        );
      }
    }

    return false;
  },

  showCombo: function (obj, param)
  {
    $.ajax({
      url         : _PATH + '/modules/patient/patient_medical_document/',
      data        : { cmd: 'getCombo', param: param },
      dataType    : 'JSON',

      success     : function (data)
                  {
                    for (var i = 0; i < data.length; i++)
                      $(obj).append($("<option></option>").attr("value", data[i].pid).text(data[i].nama));

                    $.each(arr_select, function ()
                    {
                      // $('[name="'+this.obj+'"]').val(this.nilai);
                      $('[name="' + this.obj + '"]').attr("selected", "selected").val(this.nilai);
                      

                    }); 
                  },

      error       : function (req, stat, err)
                  {
                  }
    });
  },
};


$(document).ready(function()
{
  AskepForm.init();
});
