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
            $if (lc.getImage() !== null)('#data_'+$(val).attr('name')).val(lc.getImage().toDataURL());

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
            if (obj.length) {
              if (obj.attr('type').toLowerCase() == 'radio' || obj.attr('type').toLowerCase() == 'checkbox')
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
              // $('#allDataNotesFromDocument').find('button[id^="toggle-note"]').hide();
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

/*    $('input[mtype=pukul]').timepicker({
        minuteStep: 1,
        showMeridian: false
    });
*/
    $('input[mtype=pukul]').on('change', function(){
      var timePicked = $(this).val();
      if(timePicked.length < 5) {
        $(this).val("0" + timePicked);
      }
    });
    $('input[mtype=pukul]').trigger('change');

		this.initPicker();
		
  },

  initTemplates: function() {
    // tempaltes
    var tplAllDataSoapFromDocument, tplPatientNotesFromDocument, tplPatientNotes;
  },

  saveAskep: function (tipe)
  {
		if(alid == 5){
					var diag = document.getElementById("diagnosa_utama").value;
					diag = diag.trim();
      if (diag == '') {
          $.bigBox({
          title : "Konten Mandatory Belum di isi!",
          content : "Silahkan Isi Diagnosa Utama Terlebih dahulu",
          color : "#E43C3A",
          icon : "fa fa-warning shake animated"
        });
        return false;
      }
		}
		
    if (tipe == 'final')
    {
      if (confirm('Save Final ?'))
      {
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

        $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm&butuh_verif='+butuh_verif+'&final=yes', ss,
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
								location.href = 'index5.php#m/patient/patient_notes/?pid='+$('[name="pid"]').val()+'&regnum='+$('[name="regnum"]').val()+'&regpid='+$('[name="regpid"]').val();//+'&'+myrnd;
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

        var butuh_verif = $("#butuh_verif").is(":checked");
        
        /*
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

        $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm&butuh_verif='+butuh_verif+'', ss,
          function (data)
          {
            // $parent.html("<img src='../images/loader.gif' alt='loading...' />");
            // $('#loading').toggle();
            switch (data.result)
            {
              case "ok":
                alert('Data Tersimpan !');
								location.href = 'index5.php#m/patient/patient_notes/?pid='+$('[name="pid"]').val()+'&regnum='+$('[name="regnum"]').val()+'&regpid='+$('[name="regpid"]').val();//+'&'+myrnd;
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

  showCombo: function (obj, param, regpid)
  {
    regpid = typeof regpid !== 'undefined' ? regpid : regpid;
    $.ajax({
      url         : _PATH + '/modules/patient/patient_medical_document/',
      data        : { cmd: 'getCombo', param: param, regpid: regpid },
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
};


$(document).ready(function()
{
  AskepForm.init();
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
