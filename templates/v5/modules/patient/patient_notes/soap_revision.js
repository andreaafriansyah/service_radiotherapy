/*
  _____                                 _ _ _     __     _______ 
 |_   _|__ _ __ __ _ _ __ ___   ___  __| (_) | __ \ \   / /___ / 
   | |/ _ \ '__/ _` | '_ ` _ \ / _ \/ _` | | |/ /  \ \ / /  |_ \ 
   | |  __/ | | (_| | | | | | |  __/ (_| | |   <    \ V /  ___) |
   |_|\___|_|  \__,_|_| |_| |_|\___|\__,_|_|_|\_\    \_/  |____/ 
	@AUTHOR: JAPAR S.
*/
var SoapRevision = {

	init: function() {
		this.eventList();
	},

/* LIST EVENT ELEMENT */
	eventList: function() {
		var _this = this;

		/* EVENT SAAT KLIK TOMBOL REVISI SOAP */
		$(document).on('click', '.soap-revision', function() {
			var soapid = $(this).attr('data-id'); //SOAP ID
			var is_inpatient = $(this).attr('data-inpatient');
			var source = $(this).attr('data-source');

			$('#soapRevision > .modal-dialog > .modal-content').html('<center><h1 class="kedip"><i class="fa fa-refresh"></i> Mohon Tunggu, Sedang Memuat..</h1></center>');
			$('#soapRevision').modal('show');

			$.ajax({
				url: _PATH + '/modules/patient/patient_notes',
				data: 'cmd=SoapRevision&is_inpatient='+is_inpatient+'&soap_id='+soapid+'&source='+source,
				type: 'get',
				success: function(res) {
					$('#soapRevision > .modal-dialog > .modal-content').html(res);
				}
			})
		});

		/* EVENT SAAT KLIK TOMBOL REVISI SOAP AUTH */
		$(document).off('click', '.soap-revision-auth').on('click', '.soap-revision-auth', function() {
			var soapid = $(this).attr('data-id'); //SOAP ID
			var is_inpatient = $(this).attr('data-inpatient');
			var source = $(this).attr('data-source');

			$('#soapRevisionAuth > .modal-dialog > .modal-content').html('<center><h1 class="kedip"><i class="fa fa-refresh"></i> Mohon Tunggu, Sedang Memuat..</h1></center>');
			$('#soapRevisionAuth').modal('show');

			$.ajax({
				url: _PATH + '/modules/patient/patient_notes',
				data: 'cmd=SoapRevisionAuth&is_inpatient='+is_inpatient+'&soap_id='+soapid+'&source='+source,
				type: 'get',
				async: false,
				success: function(res) {
						$('#soapRevisionAuth > .modal-dialog > .modal-content').html(res);
						$('#soapRevisionAuth #password').focus()
				}
			})

		});

		$(document).off('click', '#authSoapRevision').on('click', '#authSoapRevision', function(){
	    	  var username 			= $('#soapRevisionAuth #username').val();
	    	  var password 			= $('#soapRevisionAuth #password').val();
	    	  var soapid 				= $('#soapRevisionAuth #soap_id').val();
	    	  var source 				= $('#soapRevisionAuth #source').val();
	    	  var is_inpatient 	= $('#soapRevisionAuth #is_inpatient').val();

		      $(this).html('Mohon Tunggu..');
		      $(this).attr('disabled','disabled');

		      $.ajax({
		      	url: _PATH + '/modules/patient/patient_notes?cmd=SoapRevisionAuth&soap_id=' +soapid+ '&source=' + source +'&is_inpatient='+is_inpatient+'&process=askw380',
		      	data: {username: username, password: password},
		      	type: 'get',
		      	success: function(res) {
		      	if(res == '0')
		      	{
		      		$('#authSoapRevision').html('<i class="fa fa-gear"></i> Proses');
		      		$('#authSoapRevision').removeAttr('disabled');
		      		alert('Otentikasi user gagal! Silakan masukan password dengan benar');
		      		return false;
		      	}
		      	else
		      	{
		      		$('#soapRevision > .modal-dialog > .modal-content').html('<center><h1 class="kedip"><i class="fa fa-refresh"></i> Mohon Tunggu, Sedang Memuat..</h1></center>');
							$('#soapRevision').modal('show');
							$('#soapRevision > .modal-dialog > .modal-content').html(res);
							$('#soapRevisionAuth').modal('hide');
		      	}

		      	}
		      })
		});

		$(document).off('click', '.log-revision-soap').on('click', '.log-revision-soap', function(){
			var soapid = $(this).attr('data-id');
			var isInp  = $(this).attr('data-inpatient');
			var source = $(this).attr('data-source');

			var tpl  = tplAllDataSoap.innerHTML.trim();
      var data = undefined;

      $.ajax({
          url: _PATH + '/modules/patient/patient_notes',
          data: {cmd: 'apiGetLogRevisi', id:soapid, is_inp:isInp, source:source},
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

              $(tpl).find('#allDataNotes #head-soap').remove()

              $(allDataNotes).find('.button-actions-soap').remove()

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

		$(document).off('click', '#cancelAuthSoapRevision').on('click', '#cancelAuthSoapRevision', function(){
			$('#soapRevisionAuth').modal('hide');
		});

		/* EVENT SAAT KLIK SUBMENU DI TAB REVISI SOAP */
		$(document).on('click', '.soap-submenu', function() {
			var target = $(this).attr('data-targetid');
			$('.soap-input-container:not(#'+target+')').hide();
			$('.soap-input-container#'+target).fadeIn();
			$('.soap-submenu').removeClass('active');
			$(this).addClass('active');
		});

		/* SAAT KLIK SIMPAN REVISI */
		$(document).off('click', '#inputSoapRevision').on('click', '#inputSoapRevision', function(){
		    	  var soapid = $(this).attr('data-soapid');
		    	  var source = $(this).attr('data-source');
		    	  var is_inpatient = $(this).attr('data-inpatient');
		    	  var data = $('form.soap-revision-data').serialize();


			      $(this).html('Mohon Tunggu..');
			      $(this).attr('disabled','disabled');

			      $.ajax({
			      	url: _PATH + '/modules/patient/patient_notes?cmd=ActSoapRevision&soapid=' +soapid+ '&source=' + source +'&is_inpatient='+is_inpatient,
			      	data: data,
			      	type: 'get',
			      	success: function(res) {
			      	if(res.status == 200) {
			      		$.bigBox({
			                title : 'Proses berhasil',
			                content : 'Revisi SOAP berhasil disimpan',
			                color : "#65B065",
			                icon : "fa fa-check",
			                timeout: 3000
			              });
			      		$('#soapRevision').modal('hide');
			      		setTimeout(function() { 
			      			var _url = window.location.href;
			            window.location.replace(_url + '&tab=tabCater');
			            window.location.reload();
			      		}, 2000);
			      	} else {
			      		alert('SOAP Revision Failed.');
			      	}
			      	}
			      })
			});

     /* SAAT CANCEL REVISI MAKA HIDE MODALNYA */
			$(document).off('click', '#cancelSoapRevision').on('click', '#cancelSoapRevision', function(){
				$('#soapRevision').modal('hide');
			});
	}

}

$(document).ready(function() {
	SoapRevision.init();
});
