var disp = $("#disp").val();
var NurseWorklist = {

	data_doc : [],

	configs: {
		count_data: 10,
	},

	init: function() {
		this.templateList();
		this.initModalConfig();
		this.initDataDoctor();
    $('.select2').select2({
      dropdownParent: $('#content')
    });
		pageSetUp();
		this.initEvent();
		this.getSessionDoc();
	},

	templateList: function() {
		// COMMON TEMPLATE
		var tplBtnCallPatient, tplBtnStopEnc, tplBtnStartEnc, tplBtnInputVitalSign, tplSearchIcon, tplBtnHoldPatient, tplBtnCancelPatient, tplBtnUpQue, tplBtnDownQue, tplBtnDischarged;

		// MODAL TEMPLATE
		var tplModalCallPatient, tplModalLoading;

		// TEMPLATE MUST
		var tpl_DataList;

		// FORM TEMPLATE
		var tplFormVitalSign;
	},

	initDataDoctor: function() {
		var tpl = tpl_DataList.innerHTML.trim();
    // console.log(dataList);
		var data = Mustache.render(tpl, dataList);
		$('#output_DataList').append(data);
	},

	initModalConfig: function() {
		$(document).on('show.bs.modal', '.modal', this.centerModal);
		$(document).on('hidden.bs.modal', '.modal', function(){
			$(this).data('bs.modal',null);
		});
	},

	initEvent: function() {
		// tab click
		$('#tab_list a').off('click').on('click', function(){
			var id = $(this).attr('data-id');
			var doc_id = $('#doc_val').val();

			_MDL = id;

			if (doc_id == '')
			{
				alert('Pilih Dokter Terlebih Dahulu !')
				return false;
			}

			NurseWorklist.getData(id,'table_'+id, doc_id);
		});

		// call patient
		$('#table_out').off('click', '#callPatient').on('click', '#callPatient', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			var num 		= $(this).attr('data-num');
			var nomor 		= $(this).attr('data-num');
			var plid 		= $(this).attr('data-plid');
			var poli 		= $(this).attr('data-suara-poli');
			var is_spesialis 		= $(this).attr('data-spesialis');
			var dsid 		= $('#dsid_val').val();
			// NurseWorklist.callQueue(num,regpid);

			$.ajax({
	        url:"?mod=patient_no_auth&cmd=send_queue_mobile",
	        data: {
	                no_antrian:num,
	                regpid:regpid,
	                dsid:$('#dsid_val').val(),
	              },
	        success:function(val){
           return true;
	        },
	        error: function(err) {
           	alert('Update Antrian ke Mobile Gagal.');
          }
	    });

			//CALL VIA NODE JS
			NurseWorklist.openModal('tplModalCallPatient');
			callPatient({
				nomor,
        regpid,
        plid,
        poli,
        dsid,
        is_spesialis,
      }).finally(() => NurseWorklist.closeModal());
			//CALL VIA NODE JS

			return false;
		});

		$( "#stat" ).change(function() {
			NurseWorklist.openModal(tplModalLoading);
			NurseWorklist.updateDatatable('out');
			NurseWorklist.closeModal();
			return false;
		  // alert( "Handler for .change() called." );
		});

		// hold patient
		$('#table_out').off('click', '#holdPatient').on('click', '#holdPatient', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			NurseWorklist.actionEncounter(regpid,3);
			return false;
		});

		// stop encounter
		$('#table_out').off('click', '#stopEnc').on('click', '#stopEnc', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			NurseWorklist.actionEncounter(regpid,2);
			return false;
		});

		// start encounter
		$('#table_out').off('click', '#startEnc').on('click', '#startEnc', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			NurseWorklist.actionEncounter(regpid,1);
			return false;
		});

		// patient discharge
		$('#table_out').off('click', '#disharged').on('click', '#disharged', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			NewWindow('index.php?mod=patient_discharge&act_ref=patient&dari_nurse=t&regpid='+regpid+'&pid='+pid,'','500','600','yes')
			return false;
		});		

		/* cancel registration */
		$('#table_out').off('click', '#cancelPatient').on('click', '#cancelPatient', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			NurseWorklist.actionCancelReg(regpid,pid);
			return false;
		});

		/* up queue */
		$('#table_out').off('click', '#upQueue').on('click', '#upQueue', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			var num 		= $(this).attr('data-num');
			var regseq 	= $(this).attr('data-regseq');
			var dsid 		= $('#dsid_val').val();
			NurseWorklist.actionUpQueue(regpid,num,dsid,regseq);
			return false;
		});

		/* down queue */
		$('#table_out').off('click', '#downQueue').on('click', '#downQueue', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			var num 		= $(this).attr('data-num');
			var regseq 	= $(this).attr('data-regseq');
			var dsid 		= $('#dsid_val').val();
			NurseWorklist.actionDownQueue(regpid,num,dsid,regseq);
			return false;
		});

		// change doctor
		$(document.body).off('change', '#output_DataList').on('change', '#output_DataList', function(){
			var els = $(this).find(':selected');

			NurseWorklist.setDatatable_out('table_out', []);

			var btnDocList = $('.btnDocList');

			/* clear content */
			$(btnDocList).html('');
			NurseWorklist.data_doc = [];

			/* loop selected options */
			$.each(els, function(){
				var dsid 	 		= $(this).val();
				var doc_name 	= $(this).text();
				var doc_id 		= $(this).attr('data-doc-id');
				var poly 		 	= $(this).parent('optgroup').attr('label');
				var utility 	= $(this).attr('data-utility');
				var utilityStatus = $(this).attr('data-utility-status');
				var arr_poly = poly.split(' : ');
				var data_poly = arr_poly[1];
				var btn 			= ' <input type="button" id="docBtn" class="btn btn-default font-sm" value="'+doc_name+' '+data_poly+'" data-dsid='+dsid+' data-poly="'+poly+'" data-doc-id='+doc_id+' data-utility="'+utility+'" data-utility-status="'+utilityStatus+'" /> ';
				
				/* add button with doctors name */
				$(btnDocList).append(btn);

				/* set global array value */
				NurseWorklist.data_doc.push(dsid);
			});

			/* save to session all selected value */
			NurseWorklist.setSessionDoc(NurseWorklist.data_doc.join());
			return false;
		});

		/* btn doc click */
		$(document).off('click', '#docBtn').on('click', '#docBtn', function(){
			var doc_id 	= $(this).attr('data-doc-id');
			var dsid 		= $(this).attr('data-dsid');
			var poly 		= $(this).attr('data-poly');
			/* set header with poly name */
			$('#header_title').text(poly);
			/* set dsid */
			$('#dsid_val').val(dsid);
			/* set utility */
			NurseWorklist.initEventUtility(dsid, $(this).attr('data-utility'), $(this).attr('data-utility-status'));

			/* set doc */
			$('#doc_val').val(doc_id);

			/* config class active */
			$('.btnDocList #docBtn').removeClass('active');
			$(this).addClass('active');

			var active_tab = $('#tab_list').find('li.active a');
            var aktif = $(active_tab[0]).attr('data-id');
            
            if(!_MDL){
            	_MDL = aktif;
            }
			// NurseWorklist.updateDatatable('out');
			NurseWorklist.updateDatatable(_MDL);
			return false;
		});

		// show vital sign form
		$('#table_out').off('click', '#inputVitalSign').on('click', '#inputVitalSign', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			var genid 	= $(this).attr('data-genid');

			var ctn = $('<div class="modal-body">')
							.load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=nurse_worklist&regpid='+regpid, function(res, stat, xhr){}); 
			openModal(ctn, null, true);
			$('#myModal .modal-dialog').removeAttr('style');
			$('#myModal .modal-dialog').addClass('modal-xl');
			return false;
			/*NurseWorklist.getVitalSigns(regpid,pid,genid);
			return false;*/
		});

		// show episode of care form
		$('#table_out').off('click', '#inputEpisodeOfCare').on('click', '#inputEpisodeOfCare', function(){
			var regpid = $(this).attr('data-regpid');
			// FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] START
			var pid = $(this).attr('data-pid');
			$('#eoc_pid').val(pid);
			// FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] END
			NurseWorklist.getEpisodeOfCare(regpid);
			return false;
		});

		/* toggle jenis EOC */
		$(document).off('change', '#eoc_jenis').on('change', '#eoc_jenis', function(){
			var jenis = $(this).val();

			if (jenis) {
				$('#sec_eoc_include').show();
			} else {
				$('#sec_eoc_include').hide();
				$('input[name="eoc_include"][value="f"]').prop('checked', true).trigger('change');
			}
		});

		// BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
		$(document).off('click', '#btnEocReport').on('click', '#btnEocReport', function(){
			var norm  = $('#eoc_patient_rm').text().trim();
			var jenis = $('#eoc_jenis').val();
			var pad   = function(n){ return (n < 10 ? '0' : '') + n; };
			var today = new Date();
			var lastY = new Date(today.getFullYear() - 1, today.getMonth(), today.getDate());
			var fmt   = function(d){ return pad(d.getDate()) + '-' + pad(d.getMonth() + 1) + '-' + d.getFullYear(); };
			var url   = 'index.php?mod=satusehat_episodeofcare_report';
			url += '&tgl1=' + encodeURIComponent(fmt(lastY));
			url += '&tgl2=' + encodeURIComponent(fmt(today));
			if (norm && norm !== '—') url += '&norm=' + encodeURIComponent(norm);
			if (jenis) url += '&jenis=' + encodeURIComponent(jenis);
			popFullScreen2(url);
			return false;
		});
		// BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

		/* submit episode of care */
		$(document).off('click', '#submit_formEpisodeOfCare').on('click', '#submit_formEpisodeOfCare', function(){
			var include = $('input[name="eoc_include"]:checked').val();
			var regpid  = $('#eoc_regpid').val();
			var jenis   = $('#eoc_jenis').val();

			if (include === $('#eoc_initial_include').val() && jenis == $('#eoc_initial_jenis').val()) {
				NurseWorklist.closeModal();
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
				NurseWorklist.saveEpisodeOfCare(regpid, jenis);
			} else {
				NurseWorklist.removeEpisodeOfCare(regpid);
			}
			return false;
		});

		// BG-238784-Penyesuaian_EOC_di_site_POC[AI] START
		/* tutup episode (dari panel histori) */
		$(document).off('click', '.eoc-close-episode').on('click', '.eoc-close-episode', function(){
			var eocid  = $(this).attr('data-eocid');
			var regpid = $('#eoc_regpid').val();

			// modal Bootstrap (#myModal) nge-enforce focus balik ke dirinya sendiri tiap ada
			// elemen di luar dia yang di-focus (termasuk pas buka dropdown native <select>
			// milik Swal, karena Swal popup di-append ke body, bukan anak #myModal) -
			// akibatnya dropdown status ke-close lagi sesaat setelah dibuka. Matikan
			// enforce-focus sementara selama dialog Swal ini tampil.
			$(document).off('focusin.bs.modal');

			Swal.fire({
				title              : 'Tutup Episode',
				html               : '<div style="text-align: left;">'
					+ '<label style="display:block; font-size:13px; margin:10px 0 4px;">Status Penutup</label>'
					+ '<select id="swal_eoc_status" class="swal2-select" style="display:flex; width:100%; margin:0; box-sizing:border-box;">'
					+   '<option value="">-- Pilih Status --</option>'
					+   '<option value="2">Selesai</option>'
					+   '<option value="3">Dibatalkan</option>'
					+ '</select>'
					+ '<label style="display:block; font-size:13px; margin:10px 0 4px;">Alasan <span style="color: #999;">(opsional)</span></label>'
					+ '<textarea id="swal_eoc_alasan" class="swal2-textarea" style="display:flex; width:100%; margin:0; box-sizing:border-box;" rows="3" placeholder="Contoh: kondisi pasien membaik, menunggu jadwal kontrol berikutnya..."></textarea>'
					+ '</div>',
				showCancelButton   : true,
				confirmButtonText  : 'Simpan',
				cancelButtonText   : 'Batal',
				focusConfirm       : false,
				preConfirm         : function () {
					var status = $('#swal_eoc_status').val();
					if (!status) {
						Swal.showValidationMessage('Pilih status penutup episode terlebih dahulu');
						return false;
					}
					return {status: status, alasan: $.trim($('#swal_eoc_alasan').val())};
				}
			}).then(function (res) {
				if (!res.value) return;

				$.ajax({
					url      : 'index.php?mod=satusehat_episodeofcare',
					data     : {cmd: 'close_episodeofcare', eocid: eocid, status: res.value.status, alasan: res.value.alasan, JWT: _JWT},
					type     : 'GET',
					dataType : 'JSON',
					success  : function(data){
						if (data.status === 'expired') {
							getToken(_JWT, 'NurseWorklist', 'getEpisodeOfCareTimeline', {regpid: regpid});
							return false;
						}
						if (data.status === 'ok' && data.success) {
							NurseWorklist.getEpisodeOfCareTimeline(regpid);
							NurseWorklist.updateDatatable('out');
						} else {
							Swal.fire('Gagal', data.message || 'Gagal menutup episode', 'error');
						}
					},
					error: function() {
						Swal.fire('Gagal', 'Gagal menutup episode', 'error');
					},
					async: false,
					cache: false
				});
			});
			return false;
		});
		// BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

		/* input vital sign */
		$(document).off('click', '#inputTtv').on('click', '#inputTtv', function(){
			insertToPatientVitalSigns($('input[id=ttv-val]'), true);
			//BG63 - Perbaikan informasi ceklist Encounter Nurse Worklist ketika Save pertama
			setTimeout(function(){
				NurseWorklist.setDatatable_out('table_out', []);
				NurseWorklist.updateDatatable('out');
			},300);
			//BG63 - Perbaikan informasi ceklist Encounter Nurse Worklist ketika Save pertama
			// location.reload();
		});

		/* toggle keterangan alergi */
		$(document).off('click', '#alergi').on('click', '#alergi', function(){
			var val = $(this).val();
			if ( val == 't' ) {
				$('#formInputVitalSign').find('#sec_ket_alergi').removeClass('hidden');
			} else {
				$('#formInputVitalSign').find('#sec_ket_alergi').addClass('hidden');
			}
		});

		/* submit vital sign */
		$(document).off('click', '#submit_formInputVitalSign').on('click', '#submit_formInputVitalSign', function(){
			popConfirm('Is data correct? Save patient vital signs?', function(confirm){
				if ( confirm == 'Yes' ) {
					var data = NurseWorklist.getFormData('formInputVitalSign');
					if ( data.weight && data.height )
						NurseWorklist.doSubmitVitalSign(data);
				}
			});
			return false;
		});

		/* weight & height change run fungsi_bmi */
		$(document).off('change', '#weight, #height').on('change', '#weight, #height', function(){
			NurseWorklist.fungsi_bmi();
			return false;
		});

		console.log('init shortcut');
		$(document).keyup(function(event) {
			if(window.event.keyCode == 115)
			{
				$('#text_barcode').val('');
				$('#text_barcode').focus();
				event.preventDefault();  // this stops the default behavior
			}
		});

		$(document).off('focus', '#text_barcode').on('focus', '#text_barcode', function () {
			$(this).val('');
		});
		$(document).off('keyup', '#text_barcode').on('keyup', '#text_barcode', NurseWorklist.setupTextBarcode);

	},

	setSessionDoc: function(data) {
		$.ajax({
			url : _PATH + '/modules/nurse/nurse_worklist',
			data: {cmd: 'apiSetSessionDoc', data:data, JWT:_JWT},
			dataType: 'JSON',
			success: function(data) {
				if ( data.success )
					console.log('data saved');
			} 
		});
	},

	getSessionDoc: function(data) {
		$.ajax({
			url : _PATH + '/modules/nurse/nurse_worklist',
			data: {cmd: 'apigetSessionDoc', user:LOGGED_USER, JWT:_JWT},
			dataType: 'JSON',
			success: function(data) {
				if ( data.data ) {
					var x = data.data.split(',');
					$('#output_DataList').val(x).trigger('change');
				}
			} 
		});
	},

	actionUpQueue: function(regpid,num,dsid,regseq) {
		if ( !dsid ) {
			console.log('DSID TIDAK ADA');
			console.log($('#dsid_val').val());
			return false;
		}
		popConfirm("Patients queue will be re-order, do you want to continue?", function(confirm){
			if ( confirm == 'Yes' ) {
				$.ajax({
					url			: _PATH+'/modules/nurse/nurse_worklist',
					data 		: {cmd:'apiUpQueue', regpid:regpid, num:num, dsid:dsid, regseq:regseq, JWT:_JWT},
					type 		: 'GET', // typena bisana GET uy ga bisa POST
					dataType: 'JSON',
					error		: function(req, stat, err){
											alert('Something wrong while retrieving data');
											return false;
								  },
					success	: function(data, text){
											// expired JWT
											if ( data.status == 'expired' ) {
												getToken(_JWT,'NurseWorklist','actionUpQueue',{regpid:regpid,num:num,dsid:dsid,regseq:regseq});
												return false;
											} else {
												if ( data.success ) {
													NurseWorklist.updateDatatable('out');
													return false;
												} else {
													alert('Failed while queuing update');
													return false;
												}
											}
								  },
					async 	: false,
					cache		: false
				});
			}
		});
	},

	actionDownQueue: function(regpid,num,dsid,regseq) {
		if ( !dsid ) {
			console.log('DSID TIDAK ADA');
			console.log($('#dsid_val').val());
			return false;
		}
		popConfirm("Patients queue will be re-order, do you want to continue?", function(confirm){
			if ( confirm == 'Yes' ) {
				$.ajax({
					url			: _PATH+'/modules/nurse/nurse_worklist',
					data 		: {cmd:'apiDownQueue', regpid:regpid, num:num, dsid:dsid, regseq:regseq, JWT:_JWT},
					type 		: 'GET', // typena bisana GET uy ga bisa POST
					dataType: 'JSON',
					error		: function(req, stat, err){
											alert('Something wrong while retrieving data');
											return false;
								  },
					success	: function(data, text){
											// expired JWT
											if ( data.status == 'expired' ) {
												getToken(_JWT,'NurseWorklist','actionDownQueue',{regpid:regpid,num:num,dsid:dsid,regseq:regseq});
												return false;
											} else {
												if ( data.success ) {
													NurseWorklist.updateDatatable('out');
													return false;
												} else {
													alert('Failed while queuing update');
													return false;
												}
											}
								  },
					async 	: false,
					cache		: false
				});
			}
		});
	},

	getVitalSigns: function(regpid,pid,genid=-1) {
		if ( genid == -1 ) {
			NurseWorklist.openModal('tplFormVitalSign',{regpid:regpid,pid:pid,genid:genid});
			$('#myModal .modal-dialog').removeAttr('style');
		} else {
			$.ajax({
				url			: _PATH+'/modules/nurse/nurse_worklist',
				data 		: {cmd:'apiGetVitalSigns', genid:genid, JWT:_JWT},
				type 		: 'GET', // typena bisana GET uy ga bisa POST
				dataType: 'JSON',
				error		: function(req, stat, err){
										alert('Something wrong while retrieving data');
										return false;
							  },
				success	: function(data, text){
										// expired JWT
										if ( data.status == 'expired' ) {
											getToken(_JWT,'NurseWorklist','doSubmitVitalSign',{data:data});
											return false;
										} else {
											if ( data.success ) {
												NurseWorklist.openModal('tplFormVitalSign',data.data);
												return false;
											} else {
												alert('Failed while retrieving vital signs');
												return false;
											}
										}
							  },
				async 	: false,
				cache		: false
			});
		}
	},

	actionCancelReg: function(regpid,pid) {
		popConfirm('Registration will be deleted and cannot be undone, continue?', function(confirm){
			if( confirm == 'Yes' ) {
				$.ajax({
					url			: _PATH+'/modules/nurse/nurse_worklist',
					data 		: {cmd:'apiCancelRegistration', regpid:regpid, pid:pid, JWT:_JWT},
					type 		: 'GET', // typena bisana GET uy ga bisa POST
					dataType: 'JSON',
					beforeSend: function() {
						NurseWorklist.openModal(tplModalLoading);
					},
					complete: function() {
						NurseWorklist.closeModal();
					},
					error		: function(req, stat, err){
											alert('Something wrong while retrieving data');
											return false;
								  },
					success	: function(data, text){
											// expired JWT
											if ( data.status == 'expired' ) {
												getToken(_JWT,'NurseWorklist','doSubmitVitalSign',{data:data});
												return false;
											} else {
												if ( data.success ) {
													NurseWorklist.updateDatatable('out');
													return false;
												} else {
													alert('Failed while canceling registration');
													return false;
												}
											}
								  },
					async 	: false,
					cache		: false
				});
			}
			return false;
		});
	},

	fungsi_bmi: function() {
		A = $('#height').val();
		B = $('#weight').val();

		if( A != '' && B != '' ) {
	    if( A == 0 && B == 0 ) {
	      $('#ket_tubuh').val('');
	      $('#bmi.value=').val(0);
	    } else {
	      A = A / 100; //dibuat ke m
	      B = B / 1000; //dibuat ke kg
	      
	      C = B / ( A * A );
	      if (C < 18) {
	        $('#ket_tubuh').val('Kurus');
	      } else if (C > 24) {
	        $('#ket_tubuh').val('Gemuk');
	      } else {
	        $('#ket_tubuh').val('Normal');
	      }
	      $('#bmi').val(parseFloat(C).toFixed(2));
	    }
		} else {
	    $('#ket_tubuh').val('');
	    $('#bmi').val('');
	  }
	},

	getFormData: function(idForm){
		var $form = $('#'+idForm);
    var unindexed_array = $form.serializeArray();
    var indexed_array = {};
    $.map(unindexed_array, function(n, i){
        indexed_array[n['name']] = n['value'];
    });
    return indexed_array;
	},

	doSubmitVitalSign: function( data ) {
		$.ajax({
			url			: _PATH+'/modules/nurse/nurse_worklist',
			data 		: {cmd:'apiInputVitalSign', data:data, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				NurseWorklist.openModal(tplModalLoading);
			},
			complete: function() {
				NurseWorklist.closeModal();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'NurseWorklist','doSubmitVitalSign',{data:data});
										return false;
									} else {
										if ( data.success ) {
											NurseWorklist.updateDatatable('out');
											return false;
										} else {
											alert('Failed while saving vital signs');
											return false;
										}
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	getData: function(type,id, doc_id) {
		$.ajax({
			url			: _PATH+'/modules/nurse/nurse_worklist',
			data 		: {cmd:'apiGetPatient', type:type, doc_id:doc_id, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				NurseWorklist.openModal(tplModalLoading);
			},
			complete: function() {
				NurseWorklist.closeModal();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'NurseWorklist','getData',{type:type,id:id});
										return false;
									} else {
										if ( ! $.fn.DataTable.isDataTable( '#'+id ) ) {
											var func = 'setDatatable_'+type;
											NurseWorklist[func](id,data);
										}
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	setDatatable_out: function(id,data){
		// alert('3');
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : false,
			"destroy"	: true,
			"processing" : true,
			"order": [[_OUT_ORDER_BY, 'asc']], // order by col index
			"pageLength": 100, // default 100 rows
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim()
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
			],

			// set data
			"data": data,
			// targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
			"columnDefs": [
				// custom value
				// referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
				{
					targets: [0],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					visible: (USE_NOMOR_ANTRIAN == 't'),
				},
				{
					targets: [1],
					visible: false,
				},
				{
					targets: [2],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
				},
				{
					targets: [3],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					visible: (USE_NOMOR_ANTRIAN != 't'),
				},
				{
					targets: [4],
	      			className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
				},
				{
					targets: [9],
					visible: false,
				},
				{
					targets: [6],
					render: function( data, type, row, meta ) {
						var spl 		= row[14].split('|');
						var regnum 	= spl[0];
						var regpid 	= spl[1];
						var pid 		= spl[2];
						var is_rujuk = row[19]
						var nama_perujuk = row[20]

						if (is_rujuk == 't'){
							data += `<br><font color="red">Rujuk Internal dari : ${nama_perujuk}</font>`;
						}else if(is_rujuk == 'f' && nama_perujuk != '' && nama_perujuk){
							data += `<br><font color="red">Konsul Internal dari : ${nama_perujuk}</font>`;
						}

						if(regpid=='NULL') return data;
	      				else return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="Input SOAP" rel="tooltip">' +data+ '</a>';
					} /*end render*/
				},
	      {
	      	targets: [11],
	      	render: function( data, type, row, meta ) {
	      		var cls = 'default';
	      		if ( data == 'Waiting' ){
	      			if(row[7] == 'Perjanjian - On-call'){
	      				data = 'Perjanjian';
		      			cls = 'danger';
	      			}else{
		      			data = 'Menunggu';
		      			cls = 'primary';
	      			}
	      		}
	      		else if ( data == 'Discharged' ){
	      			data = 'Selesai';
	      			cls = 'success';
	      		}
	      		else if ( data == 'Completed' ){
	      			data = 'Selesai';
	      			cls = 'success';
	      		}
	      		else if ( data == 'Engaged' ){
	      			data = 'Sedang Diperiksa';
	      			cls = 'warning';
	      		}
	      		else if ( data == 'Hold By Doctor' ){
	      			cls = 'warning';
	      		}
	      		return '<span class="label label-'+cls+'">' + data + '</span>';
	      	} // end render
	      },
	      {
	      	targets: [14],
	      	className: "text-left", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      	render: function( data, type, row, meta ) {
	      		var spl 		= data.split('|');
	      		var regnum 	= spl[0];
	      		var regpid 	= spl[1];
	      		var pid 		= spl[2];
	      		var genid 	= spl[3];
	      		var regseq 	= spl[4];
	      		var tpl 		= $.parseHTML(tplBtnInputVitalSign.innerHTML.trim());
	      		
	      		if ( regpid.length > 0 && regpid!='NULL') {
	      			var $tpl   = $(tpl).attr({'data-regpid': regpid, 'data-pid': pid, 'data-genid': genid, 'data-regseq': regseq});
	      			var btnVs  = $tpl.filter('#inputVitalSign')[0];
	      			var btnEoc = $tpl.filter('#inputEpisodeOfCare')[0];
	      			var out    = '';

	      			if ( genid > 0 ) {
	      				out = btnVs.outerHTML + '&nbsp;<a rel="tooltip" title="Vital signs has filled"><i class="fa fa-check"></i></a>';
	      			} else {
	      				out = btnVs.outerHTML;
	      			}
	      			if (btnEoc && row[21] === 't') out += '&nbsp;' + btnEoc.outerHTML;
	      			return out;
	      		}
	      	} // end render
	      },
	      {
	      	targets: [15],
	      	render: function( data, type, row, meta ) {
	      		var spl 		= row[14].split('|');
	      		var regnum 	= spl[0];
	      		var regpid 	= spl[1];
	      		var pid 		= spl[2];
	      		var regseq 	= spl[4];
	      		// var no 			= ('000' + row[1]).slice(-3);
	      		var no 			= row[1];
	      		var check 	= true;
	      		var status 	= row[11];
	      		var plid 	= row[16];
	      		var suara_poli 	= row[17];
	      		var is_spesialis 	= row[18];
	      		var asal_regis 	= row[9];
	      		var tpl = '';

						// console.log(meta.row, asal_regis);
	      		if(asal_regis !== 'Perjanjian - On-call'){
		      		if ( status == 'Waiting' || status == 'Hold' ) {
		      			var call = $.parseHTML(tplBtnCallPatient.innerHTML.trim());
		      			var hold = $.parseHTML(tplBtnHoldPatient.innerHTML.trim());
		      			var strt = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
		      			var cncl = $.parseHTML(tplBtnCancelPatient.innerHTML.trim());
		      			var upqu = $.parseHTML(tplBtnUpQue.innerHTML.trim());
		      			var dwqu = $.parseHTML(tplBtnDownQue.innerHTML.trim());
		      			// var dwqu = $.parseHTML(tplBtnDownQue.innerHTML.trim());

		      			$(call).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq, 'data-plid':plid, 'data-suara-poli':suara_poli, 'data-spesialis':is_spesialis}),
		      			$(hold).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq}),
		      			$(strt).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq}),
		      			$(cncl).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq}),
		      			$(upqu).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq});
		      			$(dwqu).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq});
		      			// $(dwqu).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no});

		      			tpl = call[0].outerHTML + ' &nbsp; ' + hold[0].outerHTML + ' &nbsp; ' + 
		      						strt[0].outerHTML + ' &nbsp; ' + cncl[0].outerHTML + ' &nbsp; ' + 
		      						upqu[0].outerHTML + ' &nbsp; ' + dwqu[0].outerHTML;

		      		} else if ( status == 'Engaged' ) {
		      			tpl = $.parseHTML(tplBtnStopEnc.innerHTML.trim());
		      			tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});
		      			tpl = tpl[0].outerHTML;
		      		} else if ( status == 'Completed' ) {
		      			//tpl = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
		      			//tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});
		      			//tpl = tpl[0].outerHTML;

		      			var strt = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
		      			var dish = $.parseHTML(tplBtnDischarged.innerHTML.trim());

		      			$(strt).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq}),
		      			$(dish).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regseq':regseq}),

		      			tpl = strt[0].outerHTML + ' &nbsp; ' + dish[0].outerHTML;

		      		} else if ( status == 'Discharged' ) {
		      			check = false;
		      		}
	      		}

	      		if ( check )
	      			return tpl;
	      		else
	      			return '';
	      	} // end render
	      }
	    ]

		});
	},

	setDatatable_inp: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : false,
			"processing" : true,

			// set default value
			"columns": [
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''}
			],

			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
				}
			},
			"rowCallback" : function(nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback" : function(oSettings) {
				datatableHelper.respond();
			},
			// set data
			"data": data
		});
	},

	setDatatable_sur: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : false,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
				}
			},
			"rowCallback" : function(nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback" : function(oSettings) {
				datatableHelper.respond();
			},
			// set data
			"data": data
		});
	},

	setDatatable_mcu: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : false,
			"processing" : true,

			// set default value
			"columns": [
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''}
			],

			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
				}
			},
			"rowCallback" : function(nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback" : function(oSettings) {
				datatableHelper.respond();
			},
			// set data
			"data": data
		});
	},

	updateDatatable: function(id,doc_id=$('#doc_val').val()) {
		// alert('2');
		var stat = $("#stat").val();
		var dsid = $('#dsid_val').val();
		$.ajax({
			url 			: _PATH + '/modules/nurse/nurse_worklist',
			dataType	: 'JSON',
			type 			: 'GET',
			data 			: {cmd:'apiGetPatient', type:id, doc_id:doc_id, dsid:dsid, stat:stat, JWT:_JWT},
			beforeSend: function() {
				NurseWorklist.openModal(tplModalLoading);
			},
			complete: function() {
				NurseWorklist.closeModal();
			},
			success 	: function(data) {

										if ( data.status == 'expired' ) {
											getToken(_JWT,'NurseWorklist','updateDatatable',{id:id});
											return false;
										}

										if ( ! $.fn.DataTable.isDataTable( '#table_'+id ) ) {
											var func = 'setDatatable_'+id;
											NurseWorklist[func]('table_'+id,data);
											return false;
										} else {
											$('#table_'+id).DataTable().clear().draw();
											$('#table_'+id).DataTable().rows.add(data);
											$('#table_'+id).DataTable().draw();
											NurseWorklist.closeModal();
											return false;
										}
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Something wrong while updating data!');
										return false;
								},
			async			: false,
			cache			: false
		});
	},

	callQueue: function(no,regpid){
		var nilaiString = terbilang(''+no+'').trim();
		nilaiString 		= nilaiString.replace(/(\s+)/g,"-");
		prefix 					= 'nomorurut-';
		nilaiString 		= prefix+nilaiString;
		daftarSuara 		= nilaiString.split("-");

		this.play(daftarSuara,regpid);
	},

	play: function(daftarSuara,regpid){
		this.openModal('tplModalCallPatient');
		// delay time for first data
		var t = 4300;
		$.each(daftarSuara, function(k,v){
			if ( k > 0 ) {
				setTimeout(function(){
					if ( k == (daftarSuara.length-1) )
						NurseWorklist.execAudio(_PATH+'/audio/'+v+'.wav',regpid);
					else
						NurseWorklist.execAudio(_PATH+'/audio/'+v+'.wav',false);
				},t);
				// add delay for next data
				t += 700;
			} else {
				NurseWorklist.execAudio(_PATH+'/audio/'+v+'.wav');
			}
		});
		return true;
	},

  execAudio: function(src, regpid) {
  	var sound = new Howl({
			src: [src],
		});
		// let's play
		sound.play();
		// at end of file
		if ( regpid ) {

			//INSERT DATA ANTRIAN
			// $.ajax({
			// 	url 		: _PATH + '/modules/nurse/nurse_worklist',
			// 	data 		: {cmd:'insert_antrian', regpid:regpid},
			// 	type 		: 'GET', // typena bisana GET uy ga bisa POST
			// 	async 		: false,
			// 	dataType	: 'JSON',
			// });
			//INSERT DATA ANTRIAN

			sound.on('end', function(){ NurseWorklist.closeModal(); });
		}
  },

  actionEncounter: function(regpid,status) {
  	popConfirm('Patient status will be updated, continue?', function(confirm){
  		if ( confirm == 'Yes' ) {
  			$.ajax({
					url 		: _PATH + '/modules/nurse/nurse_worklist',
					data 		: {cmd:'apiUpdateStatusPatient', JWT:_JWT, status:status, regpid:regpid},
					type 		: 'GET', // typena bisana GET uy ga bisa POST
					dataType: 'JSON',
					beforeSend: function() {
						NurseWorklist.openModal(tplModalLoading);
					},
					complete: function() {
						NurseWorklist.closeModal();
					},
					error		: function (rew, stat, err) {
											alert('Patient Status Update Failed!');
											return false;
									},
					success : function ( data ) {
											// JWT expired
											if ( data.status == 'expired' ) {
												getToken(_JWT,'NurseWorklist','actionEncounter',{regpid:regpid,status:status});
												return false;
											}

											if ( data.success ) {
												// refresh table + data
												NurseWorklist.updateDatatable('out');
											} else {
												alert('Patient Status Update Failed ('+status+')!');
												return false;
											}
									},
					async 	: false,
					cache		: false
				});
  		}
  	});
  },

   getEpisodeOfCare: function(regpid) {
    NurseWorklist.openModal('tplFormEpisodeOfCare');
    $('#myModal .modal-dialog').css({width: '90vw', 'max-width': '90vw'});
    $('#eoc_regpid').val(regpid);

	NurseWorklist.getEpisodeOfCareTimeline(regpid);

    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'get_active_episodeofcare', regpid: regpid, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      success  : function(eocData){
        if (eocData.status === 'expired') {
          getToken(_JWT, 'NurseWorklist', 'getEpisodeOfCare', {regpid: regpid});
          return false;
        }

        var did    = eocData.did;
        var hasEoc = eocData.data !== undefined;

        if (eocData.patient) {
          $('#eoc_patient_name').text(eocData.patient.name || '—');
          $('#eoc_patient_rm').text(eocData.patient.no_rm || '—');
          $('#eoc_patient_usia').text(eocData.patient.usia !== null ? eocData.patient.usia + ' thn' : '—');
        }
        $('#eoc_initial_include').val(hasEoc ? 't' : 'f');
        $('#eoc_initial_jenis').val(hasEoc && eocData.data ? eocData.data.jenis : '');
        // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] START
        $('#eoc_has_active').val(hasEoc ? 't' : 'f');
        // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] END

        if (hasEoc) {
          $('input[name="eoc_include"][value="t"]').prop('checked', true).trigger('change');
        }

        $.ajax({
          url      : 'index.php?mod=satusehat_episodeofcare',
          data     : {cmd: 'get_episodeofcare_types', did: did, JWT: _JWT},
          type     : 'GET',
          dataType : 'JSON',
          success  : function(typesData){
            if (typesData.status === 'error' || !typesData.data || typesData.data.length === 0) {
              $('input[name="eoc_include"]').prop('disabled', true);
              $('#submit_formEpisodeOfCare').prop('disabled', true);
              $('#formEpisodeOfCare fieldset').append(
                '<p class="text-muted"><small>Poli ini tidak mendukung Episode Perawatan.</small></p>'
              );
              return;
            }

            var $select = $('#eoc_jenis');
            $select.find('option:not(:first)').remove();
            $.each(typesData.data, function(i, item){
              // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] START
              var $opt = $('<option>').val(item.mteocid).text(item.display).attr('data-code', item.code);
              // FT-234448-Melakukan_penyesuaian_terhadap_EOC[AI] END
              if (hasEoc && eocData.data && item.mteocid == eocData.data.jenis) {
                $opt.prop('selected', true);
              }
              $select.append($opt);
            });
            if (hasEoc) $('#eoc_jenis').trigger('change');
          },
          error: function() {}
        });
      },
      error: function() {}
    });
  },

  saveEpisodeOfCare: function(regpid, jenis, is_new, alasan) {
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'save_episodeofcare', regpid: regpid, jenis: jenis, is_new: is_new || 'f', alasan: alasan || '', JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      beforeSend: function() {
        NurseWorklist.openModal(tplModalLoading);
      },
      complete: function() {
        NurseWorklist.closeModal();
      },
      success  : function(data){
        if (data.status === 'expired') {
          getToken(_JWT, 'NurseWorklist', 'saveEpisodeOfCare', {regpid: regpid, jenis: jenis, is_new: is_new, alasan: alasan});
          return false;
        }
        if (data.success) {
          NurseWorklist.updateDatatable('out');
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

  removeEpisodeOfCare: function(regpid) {
    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'remove_episodeofcare', regpid: regpid, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      beforeSend: function() {
        NurseWorklist.openModal(tplModalLoading);
      },
      complete: function() {
        NurseWorklist.closeModal();
      },
      success  : function(data){
        if (data.status === 'expired') {
          getToken(_JWT, 'NurseWorklist', 'removeEpisodeOfCare', {regpid: regpid});
          return false;
        }
        if (data.success) {
          NurseWorklist.updateDatatable('out');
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

  getEpisodeOfCareTimeline: function(regpid) {
    var $container   = $('#eoc_timeline_container');
    var $placeholder = $('#eoc_timeline_placeholder');
    $container.html('<p class="text-center"><i class="fa fa-spinner fa-spin"></i></p>').show();
    $placeholder.hide();

    $.ajax({
      url      : 'index.php?mod=satusehat_episodeofcare',
      data     : {cmd: 'get_episodeofcare_timeline', regpid: regpid, JWT: _JWT},
      type     : 'GET',
      dataType : 'JSON',
      success  : function(data) {
        var rows = $.grep(data.data || [], function(row) { return row.status == 0; });

        $container.empty();

        if (rows.length === 0) {
          $container.hide();
          $placeholder.text('Belum ada riwayat episode perawatan aktif.').show();
          return;
        }

        var statusMap = {0: 'Active', 1: 'OnHold', 2: 'Done', 3: 'Cancelled', 4: 'Waitlist', 5: 'Planned'};
        var currentRegpid = $('#eoc_regpid').val();
        var seenJenis = {};
        $.each(rows, function(i, row) {
          var label = statusMap[row.status] || String(row.status);
          var $item = $('<div class="rtel-item" style="margin-bottom:12px; border:1px solid #ddd; border-radius:4px; overflow:hidden;">'
            + '</div>').data('eocid', row.eocid);
          // entry pertama (paling baru) tiap jenis yang statusnya belum closed dapet tombol Tutup
          var isLatestOfJenis = !seenJenis[row.jenis];
          seenJenis[row.jenis] = true;
          var canClose = isLatestOfJenis && row.status != 2 && row.status != 3;
          var btnClose = canClose
            ? '<button type="button" class="btn btn-xs btn-default eoc-close-episode" data-eocid="' + row.eocid + '" style="margin-left:8px; padding:0px 6px; font-size:10px;">Tutup Episode</button>'
            : '';
          var jenisLabel = row.jenis_display ? (' &mdash; ' + row.jenis_display) : '';
          var $header = $('<div style="padding:6px 10px; background:#f5f5f5; border-bottom:1px solid #ddd; display:flex; justify-content:space-between; align-items:center;">'
            + '<span><strong style="font-size:12px;">Episode #' + row.eocid + jenisLabel + ' &mdash; ' + label + '</strong>' + btnClose + '</span>'
            + '<span style="color:#999; font-size:11px;">' + row.create_at + '</span>'
            + '</div>');
          var $body = $('<div style="padding:6px 10px; font-size:12px;"></div>');
          $item.append($header).append($body);
          $container.append($item);
          NurseWorklist.getEpisodeOfCareLog(row.eocid, $body, currentRegpid);
        });
      },
      error: function() {}
    });
  },
  // BG-238784-Penyesuaian_EOC_di_site_POC[AI] END

  getEpisodeOfCareLog: function(eocid, $body, currentRegpid) {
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
          $body.data('loaded', true);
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
        $body.data('loaded', true);
      },
      error: function() { $body.text('Gagal memuat kunjungan.'); }
    });
  },

  centerModal: function () {
    $(this).css('display', 'block');
    var $dialog  = $(this).find(".modal-dialog"),
    offset       = ($(window).height() - $dialog.height()) / 2.5,
    bottomMargin = parseInt($dialog.css('marginBottom'), 10);
    if(offset < bottomMargin) offset = bottomMargin;
    $dialog.css("margin-top", offset);
  },

  openModal: function(tpl,param=null) {
  	if ( tpl ) {
  		tpl = eval(tpl);
  		tpl = tpl.innerHTML.trim();

  		if ( param && typeof(param) == 'object') {
  			tpl = $.parseHTML(tpl);
  			$.each(param, function(k,v){
  				if ( $(tpl).find('#'+k).val() !== undefined )
  					$(tpl).find('#'+k).attr({value:v});
  			});
  			tpl = tpl[0].outerHTML;
  		}

  		// set modal content dari template
			$('#myModal').find('.modal-content').html(tpl);

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModal').modal({backdrop: 'static', keyboard: false});

			// show modal
			$('#myModal').modal('show');
  	} else {
  		alert('Template cannot be null');
  		return false;
  	}
  },

  closeModal: function() {
  	setTimeout(function(){
			$('#myModal').modal('hide');
			$("body.modal-open").removeAttr("style");
  		$("body").removeClass("modal-open");
  	},333);
  },

	setupTextBarcode: function() {
	  let self = $(this);
	  let norm = self.val();

	  if (norm.length === 11) {
	    self.blur();
	    NurseWorklist.updateJourney(norm);
	  }
	},

	confirmStyle: {
		boxWidth: '50%',
		useBootstrap: false,
		title: 'Informasi',
		type: 'blue',
		icon: 'fa fa-exclamation',
	},

	talert: function(text) {
		$.alert({
			boxWidth: '50%',
			useBootstrap: false,
			title: 'Informasi',
			content: text,
			type: 'red',
			icon: 'fa fa-exclamation',
		});
	},

	tinfo: function(text) {
		$.alert({
			boxWidth: '50%',
			useBootstrap: false,
			title: 'Informasi',
			content: text,
			type: 'blue',
			icon: 'fa fa-info',
			backgroundDismiss: true,
		});
	},

	updateJourney: function(norm, regpid) {
		let doc_id =  $('#docBtn[data-doc-id]').map(function() {
			return $(this).data('doc-id');
		}).get(); // unused
	  $.confirm({
	    ...NurseWorklist.confirmStyle,
	    title: 'Harap Tunggu',
	    content: function(){
	      var self = this;
	      return $.ajax({
	        url: 'index.php?mod=expedisi_noheader&cmd=update_journey',
	        data: { norm, from: 'poli', regpid },
	        type: 'post',
	        dataType: 'json',
	      }).done(function (res) {
	      	self.close();
	        if (res.success) {
	        	// return NurseWorklist.tinfo(`Data berhasil disimpan`);
	        } else {
						if (res.data?.type == 'pick_reg') return NurseWorklist.pickRegHandler(res);
						return talert(res.message);
	        }
	      }).fail(function (res) {
	        self.close();
	        return NurseWorklist.talert('Something wrong while retrieving the data!');
	      });
	    },
	  });
	},

	pickRegHandler: function(res) {
		let regs = res.data?.reg;
		let content = $('<div />' , { id: 'sel-reg', class: 'padding-10' });
		for (reg of regs) {
			let card = $($('#reg-template')[0].innerHTML.trim());
			card.attr('id', reg.no_reg);
			card.attr('data-regpid', reg.regpid);
			Object.keys(reg).forEach(function (key) {
				card.find(`[data-reg="${key}"]`).html(reg[key]);
			});
			content.append(card);
		}
		content.find('.card-reg').off('click').on('click', NurseWorklist.selCardRegHandler);
		$.confirm({
			...NurseWorklist.confirmStyle,
			backgroundDismiss: true,
			title: res.message,
			content: content,
			buttons: {
				ok: { isHidden: true },
				close: { isHidden: true },
			},
		});
	},

	selCardRegHandler: function() {
		$('.jconfirm').remove();
		let norm = $('#text_barcode').val();
		let regpid = $(this).data('regpid');
		return NurseWorklist.updateJourney(norm, regpid);
	},

	initEventUtility: function (dsid, utility, utilityStatus) {
		$('#utility-container').toggle(Boolean(utility));
		if (utility) {
			$('#utility-container #schedule_room').html(utility);
			$('#utility-container #startUtility, #utility-container #pauseUtility, #utility-container #stopUtility').each(function () {
				$(this).attr('data-dsid', dsid).hide();
			});
			if (!utilityStatus || utilityStatus == 2) {
				$('#utility-container #startUtility')
					.show()
					.off('click').on('click', NurseWorklist.startUtilityHandler);
			} else if (utilityStatus == 1) {
				$('#utility-container #pauseUtility')
					.show()
					.off('click').on('click', NurseWorklist.pauseUtilityHandler);
			}

			if (utilityStatus && utilityStatus != 3) {
				$('#utility-container #stopUtility')
					.show()
					.off('click').on('click', NurseWorklist.stopUtilityHandler);
			}
		}
	},

	swalShowLoading: function (title) {
		Swal.fire ({
			title: title || 'Please Wait...',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});
	},

	actUtilityHandler: async function (dsid, act) {
		let success, message;
		try {
			await $.ajax({
				method: 'get',
				url: _PATH + '/modules/nurse/nurse_worklist',
				data: { cmd:'actUtilization', dsid, act },
				dataType: 'json',
				success: function (res) {
					success = res.success;
					message = 'Success Updating Data Utilization';
				},
				error: function (xhr) {
					success = false;
					message = xhr.responseText || 'Something wrong while retrieving the data';
				},
			});

		} catch (e) {
			success = false;
			message = message || e.message;
		}
		$('#docBtn[data-dsid="'+dsid+'"]').attr('data-utility-status', act);

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		}).then(() => NurseWorklist.initEventUtility(dsid, $('#schedule_room').text(), act));
	},

	startUtilityHandler: async function (e) {
		e.preventDefault();
		NurseWorklist.swalShowLoading();

		let dsid = $(this).data('dsid');
		NurseWorklist.actUtilityHandler(dsid, 1);
	},

	pauseUtilityHandler: async function (e) {
		e.preventDefault();
		NurseWorklist.swalShowLoading();

		let dsid = $(this).data('dsid');
		NurseWorklist.actUtilityHandler(dsid, 2);
	},

	stopUtilityHandler: async function (e) {
		e.preventDefault();
		NurseWorklist.swalShowLoading();

		let dsid = $(this).data('dsid');
		NurseWorklist.actUtilityHandler(dsid, 3);
	},

};

//CALL VIA NODE JS
var plasmaOrders = {}
var NODE_URL = $("#ipnodejs").val();
var socket = io(NODE_URL)
async function callPatient({
				nomor,
        regpid,
        plid,
        poli,
        dsid,
        is_spesialis,
    }) {
	      return new Promise((resolve, reject) => {
	        const ipnodejs = $("#ipnodejs").val()
	        const url = ipnodejs + "/antrian-poliklinik/call-patient"

	        $.ajax({
	          url,
	          data: {
	            nomor,
			        regpid,
			        plid,
			        poli,
			        dsid,
			        is_spesialis,
	          },
	          type: 'POST',
	          success: function(res) {
	          	console.log(res);
	          	createPlasmaOrder(regpid, res.data.plid)
	          	count_patient(dsid,res.data.plid)
	            return resolve(res)
	          },
	          error: function(err) {
	          	alert('Proses pemanggilan pasien ke layar Plasma gagal, periksa konektifitas dan konfigurasi plasma antrian.');
	            return reject(err)
	          }
	        })
	      })
    	}

function createPlasmaOrder(regpid, plid) {
  if (plasmaOrders[regpid] && plasmaOrders[regpid] !== null) {
    return
  }

  const setOffEvent = () => {
    // Remove event
    socket.off(`antrian_poliklinik.${plid}.call-patient.response.${regpid}`)

    // Set off timeout
    clearTimeout(plasmaOrders[regpid])
    plasmaOrders[regpid] = null
  }

  socket.on(`antrian_poliklinik.${plid}.call-patient.response.${regpid}`, (data) => {
    setOffEvent()
  })

  plasmaOrders[regpid] = setTimeout(() => {
    alert('Proses pemanggilan gagal, tidak ditemukan TV plasma antrian yang aktif saat ini, Atau Jadwal Dokter belum di set.');

    setOffEvent()
  }, 3000)
}

function count_patient(dsid,plid)
{
	const ipnodejs = $("#ipnodejs").val()
  const url = ipnodejs + "/antrian-poliklinik/count-patient"

  $.ajax({
    url,
    data: {
      dsid,
      plid,
    },
    type: 'POST',
    error: function() {
      console.log('Failed to send response to sender socket')
    }
  })
}
//CALL VIA NODE JS

$(document).ready(function(){
	NurseWorklist.init();

	//NOTIF NEW PATIENT - CANCEL PATIENT
	const NODE_URL = $("#ipnodejs").val();
	const initSocket = () => {
		const socketX = io(NODE_URL)
		socketX.on('connect_error', err => {
			console.error({
				title : "Perhatian !",
				content : 'Gagal menghubungkan ke socket.',
				color : "#C46A69",
				icon : "fa fa-warning shake animated",
				timeout : 2000
			});
			/* $.bigBox({
				title : "Perhatian !",
				content : 'Gagal menghubungkan ke socket.',
				color : "#C46A69",
				icon : "fa fa-warning shake animated",
				timeout : 2000
			}); */
			return false;
		})
		return socketX
	}
	const socketX = initSocket();
	// var user_id = $('#dsid_val').val();

// Hide atas permintaan user
/*	socketX.on(`worklist.new-patient-nurse`, function(data) {
		if(data.dsid.toString() === $('#dsid_val').val()){
			$.smallBox({
				title : "Pemberitahuan!",
				content : "Anda memiliki pasien baru. Silahkan klik 'OK' untuk mengupdate list pasien anda. <p class='text-align-right'><a href='javascript:void(0);' onClick='location.reload();' class='btn btn-primary btn-sm'>OK</a></p>",
				color : "#14C38E",
				//timeout: 8000,
				icon : "fa fa-bell swing animated"
			});
		}
	});*/

	socketX.on(`worklist.cancel-patient-nurse`, function(data) {
		if(data.dsid.toString() === $('#dsid_val').val()){
			$.smallBox({
				title : "Pemberitahuan!",
				content : "Terdapat pembatalan/perubahan registrasi pasien. Silahkan klik 'OK' untuk mengupdate list pasien anda. <p class='text-align-right'><a href='javascript:void(0);' onClick='location.reload();' class='btn btn-primary btn-sm'>OK</a></p>",
				color : "#FF8B8B",
				//timeout: 8000,
				icon : "fa fa-bell swing animated"
			});
		}
	});

	socketX.on(`worklist.cancel-patient-nurse2`, function(data) {
		if(data.bfr_dsid.toString() === $('#dsid_val').val()){
			$.smallBox({
				title : "Pemberitahuan!",
				content : "Terdapat pembatalan/perubahan registrasi pasien. Silahkan klik 'OK' untuk mengupdate list pasien anda. <p class='text-align-right'><a href='javascript:void(0);' onClick='location.reload();' class='btn btn-primary btn-sm'>OK</a></p>",
				color : "#FF8B8B",
				//timeout: 8000,
				icon : "fa fa-bell swing animated"
			});
		}
	});
	//NOTIF NEW PATIENT - CANCEL PATIENT

});
