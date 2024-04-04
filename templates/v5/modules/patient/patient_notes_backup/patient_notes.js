var PatientNotes = {

	vars: {
		utama 			: undefined,
		tambahan 		: undefined,
		SOAP 				: {},
		subjective 	: {},
		objective 	: {},
		assesment 	: {},
		planning 		: {}
	},

	init: function() {
		this.initTemplates();
		this.loadData();
		this.initEvent();
		this.loadVars();
		pageSetUp();
		this.vars.SOAP['data'] = {};
		$.fn.editable.defaults.mode = 'inline';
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

      	$('textarea[name='+id+']').val(val);

      	if ( typeof(PatientNotes.vars.SOAP['data'][group]) == 'undefined' )
      		PatientNotes.vars.SOAP['data'][group] = {};

      	PatientNotes.vars.SOAP['data'][group][id] = val;

      	PatientNotes.saveSessionSOAP(regpid);
      }
    });
	},

	isTouchDevice: function() {
    return true == ("ontouchstart" in window || window.DocumentTouch && document instanceof DocumentTouch);
	},

	initTemplates: function() {
		var tplData, tplPatientNotes, tplFormSOAP, tplPlainSOAP
				, tplCategorizeSOAP, tplModalDiagnosis, tplLocalize, tplRightBlockLab
				, tplModalAlergi, tplAddSOAP;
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
							$('#'+k).editable('setValue', v);
							$('textarea[name='+k+']').text(v);
						});
					}

					if ( edata.objective ) {
						$.each(edata.objective, function(k,v){
							$('#'+k).editable('setValue', v);
							$('textarea[name='+k+']').text(v);
						});
					}

					if ( edata.assesment ) {
						$.each(edata.assesment, function(k,v){
							$('#'+k).editable('setValue', v);
							$('textarea[name='+k+']').text(v);
						});
					}

					if ( edata.planning ) {
						$.each(edata.planning, function(k,v){
							$('#'+k).editable('setValue', v);
							$('textarea[name='+k+']').text(v);
						});
					}
				}
			}
		});

		if ( tpl == 'tplCategorizeSOAP' ) {
			$.ajax({
				url: _PATH + '/modules/nurse/nurse_worklist',
				data: {cmd: 'apiGetVitalSigns', JWT:_JWT, regpid:regpid},
				dataType: 'JSON',
				cache: true,
				success: function(data) {
					
					/* set vital signs */
					var weight = data.data.weight ? data.data.weight : '',
							height = data.data.height ? data.data.height : '',
							bmi = data.data.bmi ? data.data.bmi : '',
							bp = data.data.bp ? data.data.bp : '',
							pr = data.data.pr ? data.data.pr : '',
							rr = data.data.rr ? data.data.rr : '',
							temperatur = data.data.temperatur ? data.data.temperatur : '';
					var vsigns  = 'Weight : ' + weight +'   ';
	        		vsigns += 'Height : ' + height + '   ';
	        		vsigns += 'BMI : ' + bmi + '   ';
	        		vsigns += 'BP : ' + bp + '   ';
	        		vsigns += 'PR : ' + pr + '   ';
	        		vsigns += 'RR : ' + rr + '   ';
	        		vsigns += 'Temp. : ' + temperatur + ' \n';
        	$('#VITAL').editable('setValue',vsigns);
        	$('textarea[name=VITAL]').text(vsigns);

        	/* set alergi */
					if ( data.data.ket_alergi ) {
	        	$('#ALERGI').editable('setValue',data.data.ket_alergi);
	        	$('textarea[name=ALERGI]').text(data.data.ket_alergi);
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
		$('#outputPatientNotes button[id^=toggle-note]').off('click').on('click', function(){
			var data_id = $(this).attr('data-id');
			$('#med-note-'+data_id).slideToggle('fast');
			return false;
		});

		/* SAVE SOAP */
		$(document).off('click', '#saveSOAP').on('click', '#saveSOAP', function(){
			var data = {};

			data['subjective'] = {}, data['objective'] = {}, data['assesment'] = {}, data['planning'] = {};

			$('#formSOAP textarea').each(function(){
				var group = $(this).attr('data-group');
				var name = $(this).attr('name');
				data[group][name] = $(this).val();
			});
			
			var data = {
				cmd: 'apiSaveSOAP',
				regpid:  REGPID,
				data: data
			};

			popConfirm('Data SOAP sudah benar? lanjutkan proses simpan?', function(c){
				if ( c == 'Yes' ) {
					$.get(_PATH + '/modules/patient/patient_notes', data, function(data){
						if(data.success) {
							loadURL(aurl[1], $('div[id=content]'));
							$.bigBox({
								title : data.msg,
								content : data.msg,
								color : "#739E73",
								icon : "fa fa-check",
							});
						}
					},'json');
				}
			});

			return false;
		});

		/* SHOW SOAP FORM / ADD SOAP */
		$('#contentSOAP #addSOAP').off('click').on('click', function(){
			$(this).addClass('hidden');
			$('#listSOAP').addClass('hidden');
			$('#backToSOAP').removeClass('hidden');
			var form = tplFormSOAP.innerHTML.trim();
			$('#contentSOAP').append(form);
			var regpid = $(this).attr('data-regpid');
			t.setSOAPcontent('tplCategorizeSOAP', regpid);
		});

		/* CANCEL ADD NEW SOAP */
		$('#contentSOAP').off('click','#cancelSOAP, #backToSOAP').on('click', '#cancelSOAP, #backToSOAP', function(){
			$('#addSOAP').removeClass('hidden');
			$('#listSOAP').removeClass('hidden');
			$('#backToSOAP').addClass('hidden');
			$('#contentSOAP').find('#divFormSOAP').remove();
		});

		/* USE PLAIN FORMAT */
		$('#contentSOAP').off('click','#use_plain').on('click', '#use_plain', function(){
			var e = this;
			var c = this.checked;
			var regpid = $(this).attr('data-regpid');
			popConfirm('Perubahan format akan menghilangkan data sementara yg sudah diinput, lanjutkan?', function(confirm){
				if ( confirm == 'Yes' ) {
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

/*=================================================================================================== SETUP ICD / SETUP DIAGNOSIS =============================================*/
		/* DIAGNOSIS MODAL */
		$(document).off('click', '#DIAGNOSIS').on('click', '#DIAGNOSIS', function(){
			/* open modal */
			openModal('tplModalDiagnosis');
			$('#myModal .modal-dialog').removeAttr('style');

			var sel = $('#icdList');

			/* show existing value */
			var existing 		= $(this).text();
			var emptext 		= $(this).attr('data-emptytext');
			var splexisting	= existing.split('\n');
			
			if ( splexisting[0].trim() != emptext ) {
				var eopt = '';
				for ( var i = 0; i < splexisting.length; i++ ) {
					eopt += '<option>'+ splexisting[i] +'</option>';
				}
				/* set checkbox primary to false */
				$('#icd_primary').prop('checked', false);
			}
			/* proses add existing data to select */
			$(eopt).prependTo(sel);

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
					
					var is_pri = $('#icd_primary').is(':checked');
					var opt = '';

					if ( is_pri ) {
						opt = '<option> '+t.vars.utama+' : '+ ui.item.value +'</option>';
					} else {
						opt = '<option> '+t.vars.tambahan+' : '+ ui.item.value +'</option>';
					}

					$(opt).prependTo(sel);

					/* set checkbox primary to false */
					$('#icd_primary').prop('checked', false);

					$(this).val('');
					$(this).removeClass("ui-autocomplete-loading");
					return false;
				}
			});

			return false;
		});

		/* PARSING ICD UTAMA / TAMBAHAN */
		$(document).off('click', '#icdList option').on('click', '#icdList option', function(){
			var txt = $(this).text();
			var spl = txt.split(' : ');
			if ( $(this).is(':selected') ) {
				if ( spl[0].trim() == t.vars.utama )
					$('#icd_primary').prop('checked', true);
				else
					$('#icd_primary').prop('checked', false);
			} else {
				$('#icd_primary').prop('checked', false);
			}
		});

		/* EVENT UBAH ICD JADI UTAMA ATAU TAMBAHAN */
		$(document).off('click', '#icd_primary').on('click', '#icd_primary', function(){
			var is_check 	= this.checked;
			var sel_opt 	= $('#icdList option:selected');
			if ( sel_opt.length > 0 ) {
				$('#icdList option:selected').each(function(){
					var txt = $(this).text();
					var spl = txt.split(' : ');
					if ( is_check ) {
						$(this).text(t.vars.utama + ' : ' + spl[1].trim());
					} else {
						$(this).text(t.vars.tambahan + ' : ' + spl[1].trim());
					}
				});
			}
		});

		/* DELETE ICD */
		$(document).off('click', '#deleteICD').on('click', '#deleteICD', function(){
			var selList = $('#icdList option:selected');
			$(selList).each(function(){
				$(this).remove();
			});
		});

		/* INPUT ICD / ADD ICD TO DIAGNOSIS */
		$(document).off('click', '#inputICD').on('click', '#inputICD', function(){
			/* destroy dulu atuocomplete nya biar keren */
			$('#search_icd10').autocomplete('destroy');

			/* parsing option text untuk jadi value textarea */
			var selList = $('#icdList option');
			var txt = '';

			var codes = []; /* untuk kode icd */
			var flags = {}; /* status utama atau tambahan */

			$(selList).each(function(){
				txt += $(this).text() + '\n';
				
				/* parsing untuk mengambil ICD code nya */
				var s_txt 	= $(this).text().split(' : ');
				var s_s_txt	= s_txt[1].split(' ');
				if ( s_s_txt[0].trim() ) {
					codes.push(s_s_txt[0].trim());
					flags[s_s_txt[0].trim()] = s_txt[0];
				}
			});

			if ( codes.length > 0 ) 
				$.get(_PATH + '/modules/patient/patient_notes', {cmd: 'saveIcdByCode', codes: codes, regpid: REGPID, flags: flags, from: 'soap', JWT: _JWT}, function(data){}, 'json');

			var dx 		 = $('#DIAGNOSIS');
			var id 		 = $(dx).attr('id');
			var group  = $(dx).attr('data-group');
			var et 		 = $('#DIAGNOSIS').attr('data-emptytext');
			var regpid = $('#DIAGNOSIS').attr('data-regpid');

			/* cara set value di x-editable */
			$(dx).editable('setValue',txt);
			if ( txt.trim() == '' ) { txt = et; }

			$('textarea[name=DIAGNOSIS]').text(txt);

			PatientNotes.saveSessionSOAP(regpid, group, id, txt);
			closeModal();
		});

		/* cancel input icd */
		$(document).off('click', '#cancelICD').on('click', '#cancelICD', function(){
			$('#search_icd10').autocomplete('destroy');
		});

/*=============================================================================================== END SETUP ICD / DIAGNOSIS =============================================*/


/*=================================================================================================== SETUP ORDER =============================================*/
		/* ORDER MODAL */
		$(document).off('click', '#ORDER').on('click', '#ORDER', function(){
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
			popConfirm('Medical Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', function(confirm){
				if ( confirm == 'Yes' ) {
					var listLab 			= $('#labSelectedProcedures tbody tr');
					var ext_locid 		= $('#ext_locid').val();

					var listRad 			= $('#radSelectedProcedures tbody tr');
					var ext_romid 		= $('#ext_romid').val();

					var listHemo 			= $('#hemoSelectedProcedures tbody tr');
					var listProcedure = $('#procedureSelectedProcedures tbody tr');
					var dataTxt = '';
					var dataArr = {};

					/* loop row lab */
					if ( listLab.length > 0 ) {
						var labTxt = '# Lab : \n';
						var dk_lab = $('#lab_diagnosa_klinik').val();
						var lab_tester = $('#lab_tester_id').val();

						var lab_ids 		= [];
						var lab_citos 	= {};
						var lab_qtys 		= {};
						var lab_lgdids 	= {};

						if ( dk_lab )
							labTxt += 'Diagnosa Klinis : ' + dk_lab + '\n';

						$(listLab).each(function(){
							var name  = $(this).find('td:first').html().trim();
							var qty   = $(this).find('input[id=qty]').val();
							var cito  = $(this).find('input[id=cito]').is(':checked');
							var id    = $(this).find('input[id=dataId]').val();
							var lgdid = $(this).find('input[id=lgdid]').val();
							var xname = name.split(' : ');
							labTxt += xname + '\n';

							/* save ke temp table */
							var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'lab', id: id, cito: cito, text: name, qty: qty, diag: dk_lab};
							$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							lab_ids.push(id);
							lab_qtys[id] 		= qty;
							lab_lgdids[id] 	= lgdid;
							lab_citos[id] 	= cito;
						});

						var data = {
							cmd: 'apiSaveOrderLab',
							regpid: REGPID,
							tester_id: lab_tester,
							diag_klinik: dk_lab,
							pid: PID,
							lpids: lab_ids,
							qtys: lab_qtys,
							lgdids: lab_lgdids,
							cito: '',
							citos: lab_citos,
							ext_locid: ext_locid
						};

						/* kirim data ke php untuk disimpan */
						$.get(_PATH + '/modules/patient/patient_notes', data, function(data){}, 'json');

						dataTxt += labTxt;
					}

					/* loop row rad */
					if ( listRad.length > 0 ) {
						var radTxt = '# Rad : \n';
						var dk_rad = $('#rad_diagnosa_klinik').val();
						var rad_tester = $('#rad_tester_id').val();

						var rad_ids 		= [];
						var rad_citos 	= {};

						$(listRad).each(function(){
							var name = $(this).find('td:first').html().trim();
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();
							var cito = $(this).find('input[id=cito]').is(':checked');
							var xname = name.split(' : ');
							radTxt += xname + '\n';

							/* save ke temp table */
							var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'rad', id: id, cito: cito, text: name, qty: qty, diag: dk_rad};
							$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							rad_ids.push(id);
							rad_citos[id] 	= cito;
						});

						var data = {
							cmd: 'apiSaveOrderRad',
							regpid: REGPID,
							tester_id: rad_tester,
							ref_notes: dk_rad,
							pid: PID,
							rsids: rad_ids,
							citos: rad_citos,
							ext_romid: ext_romid
						};

						/* kirim data ke php untuk disimpan */
						$.get(_PATH + '/modules/patient/patient_notes', data, function(data){}, 'json');

						dataTxt += radTxt;
					}

					/* loop row procedure */
					if ( listProcedure.length > 0 ) {
						var procedureTxt = '# Procedure : \n';
						var tdk_doc_id 	 = $('#tdk_doc_id').val();
						var tdk_did 	 	 = $('#tdk_did').val();

						var tdk_ids 		= [];
						var tdk_qtys 		= {};

						$(listProcedure).each(function(){
							var name = $(this).find('td:first').html().trim();
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();
							var xname = name.split(' : ');
							procedureTxt += xname + '\n';

							/* save ke temp table */
							var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'tdk', id: id, text: name, qty: qty};
							$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							tdk_ids.push(id);
							tdk_qtys[id] 	= qty;
						});

						var data = {
							cmd: 'apiSaveTindakan',
							regpid: REGPID,
							doc_id: tdk_doc_id,
							pid: PID,
							did: tdk_did,
							ptiid: tdk_ids,
							qtys: tdk_qtys
						};

						/* kirim data ke php untuk disimpan */
						$.get(_PATH + '/modules/patient/patient_notes', data, function(data){}, 'json');

						dataTxt += procedureTxt;
					}

					/* loop row hemo */
					if ( listHemo.length > 0 ) {
						var hemoTxt = '# Hemo : \n';
						var hemoArr = [];
						$(listHemo).each(function(){
							var name = $(this).find('td:first').html().trim();
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();
							hemoTxt += name + ', Qty: ' + qty + '\n';
							hemoArr.push({'id': id, 'qty': qty});
						});
						dataTxt += hemoTxt;
					}

					if ( dataTxt ) {
						$('#ORDER').editable('setValue', dataTxt);
						$('textarea[name=ORDER]').val(dataTxt);

						PatientNotes.saveSessionSOAP(REGPID, 'planning', 'ORDER', dataTxt);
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
			var ids 	= $(this).attr('data-ids');
			var names = $(this).attr('data-names');
			var lgdid = $(this).attr('data-lgdid');
			ids 	= ids.split(';');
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
	
			var existing_val 	= $(this).val(); /* value keseluruhan dari textarea */
			var regex 				= new RegExp("^" + temp_value, "i"); /* ini regular expression untuk value yg tidak bisa dihapusnya */

			if ( temp_value && !regex.test(existing_val) )
				$(this).val(temp_value);
		});
/*=================================================================================================== END SETUP ORDER =============================================*/


/*=========================================================================================================== SETUP ALERGI ==========================*/
		/* ALERGI MODAL */
		$(document).off('click', '.addAlergi').on('click', '.addAlergi', function(){
			openModal('tplModalAlergi');
			$('#myModal .modal-dialog').removeAttr('style');
			/* setup autocomplete lab */
			var list = $('#selectedAlergi tbody');
			$('#paramZatAktifSearch').autocomplete({
				autoFocus: true,
				minLength: 2,
				appendTo: '#alergiForm label[class=input]',
				source: function(req, res) {
					$.ajax({
						url: _PATH + '/modules/patient/patient_notes',
						data: {cmd: 'apiGetZatAktif', param: req.term, JWT: _JWT},
						dataType: 'JSON',
						success: function(data) {
							res(data);
						}
					});
				},
				select: function(ev, ui) {
					ev.preventDefault();

					var lid = ui.item.id;
					var lvl = ui.item.value;

					/* insert to selected zat aktif */
					var checkExist = $(list).find('tr[row-id="'+lid+'"]').length;
					if ( checkExist > 0 ) {
						$.bigBox({
							title : "Zat Aktif sudah dipilih",
							content : lvl + " sudah ditambahkan",
							color : "#C46A69",
							icon : "fa fa-warning shake animated"
						});
					} else {
						var item  = '<tr row-id="'+lid+'">';
								item += '<td> Zat Aktif : '+lvl+'</td>';
								item += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteAlergi" row-id="'+lid+'"></i> </td>';
								item += '</tr>';
						$(item).prependTo(list);
					}

					/* clear input */
					$(this).val('');
					/* clear loading */
					$(this).removeClass("ui-autocomplete-loading");
					return false;
				}
			});
		});

		/* PEMILIHAN TIPE ALERGI */
		$(document).off('click', '#alergi_type').on('click', '#alergi_type', function(){
			if ( $(this).val() == 'za' ) {
				$('.al-za').removeClass('hidden');
				$('#paramZatAktifSearch').focus();
				$('.al-ma').addClass('hidden');
			} else {
				$('.al-ma').removeClass('hidden');
				$('#paramMakanan').focus();
				$('.al-za').addClass('hidden');
			}
		});

		$(document).on('keydown', '#paramMakanan', function(e){
			if ( e.keyCode == 13 ) {
				var val = $(this).val();
				if ( val ) {
					var list = $('#selectedAlergi tbody');
					var check = $(list).find('tr[row-id^=al-ma-]').length;
					var item  = '<tr row-id="al-ma-'+(check+1)+'">';
							item += '<td> Makanan : ' +val+ '</td>';
							item += '<td> <i class="fa fa-times fa-lg pointer text-danger" id="deleteAlergi" row-id="al-ma-'+(check+1)+'"></i> </td>';
							item += '</tr>';
					$(item).prependTo(list);
					$(this).val('');
				} else {
					$.bigBox({
						title : "Alergi (Makanan) belum diisi",
						content : "Silahkan isi alergi makanan sesuai dengan data pasien",
						color : "#C46A69",
						icon : "fa fa-warning shake animated"
					});
				}
			}
		});

		/* DELETE CERTAIN ALERGI */
		$(document).off('click','i[id=deleteAlergi]').on('click', 'i[id=deleteAlergi]', function(){
			var id = $(this).attr('row-id');
			$('tr[row-id="'+id+'"]').remove();
			return false;
		});

		/* CANCEL ALERGI */
		$(document).off('click', '#cancelAlergi').on('click', '#cancelAlergi', function(){
			$('#paramZatAktifSearch').autocomplete('destroy');
		});

		/* inputkan alergi ke textarea subjective */
		$(document).off('click', '#inputAlergi').on('click', '#inputAlergi', function(){
			var listAlergi 	= $('#selectedAlergi tbody tr');
			var alergiArrTxt 	= [];
			var alergiTxt = '';

			var id 		 = $('#ALERGI').attr('id');
			var group  = $('#ALERGI').attr('data-group');
			var regpid = $('#ALERGI').attr('data-regpid');

			/* kalau ada data */
			if ( listAlergi.length > 0 ) {
				$(listAlergi).each(function(){
					var name = $(this).find('td:first').html().trim();
					alergiArrTxt.push(name);
				});
			} else { /* kalau kosong */
				popConfirm('Pasien tidak mempunyai alergi?', function(c){
					if ( c == 'Yes' ) {
						PatientNotes.setValueSOAP('subjective', 'alergi', '');
						PatientNotes.saveSessionSOAP(regpid, group, id, '');
						closeModal();
						$('#paramZatAktifSearch').autocomplete('destroy');
					}
				});
			}

			if ( alergiArrTxt.length > 0 ) {
				alergiArrTxt.sort();
				alergiTxt += alergiArrTxt.join('\n');
			}

			if ( alergiTxt.trim() ) {
				// $('#ALERGI').editable('setValue', alergiTxt);
				// $('textarea[name=ALERGI]').text(alergiTxt);
				PatientNotes.setValueSOAP('subjective', 'alergi', alergiTxt);
				PatientNotes.saveSessionSOAP(regpid, group, id, alergiTxt);
				closeModal();
				$('#paramZatAktifSearch').autocomplete('destroy');
			}
		});
/*================================================================================================= END SETUP ALERGI ==========================*/
		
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

	loadData: function(){
		var tpl 	= tplPatientNotes.innerHTML.trim();
		var data 	= tplData.innerHTML.trim();
		if ( data !== undefined ) {
			data = $.parseJSON(data);
			var html = Mustache.render(tpl,data);
			$('#outputPatientNotes').html(html);
			$('#outputPatientNotes').find('.more').each(function(){
				var v = $(this).html();
				var x = v.replace(/\r|\n/g,'<br />');
				$(this).html(x);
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
							.load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_form&from=soap&regpid='+REGPID, function(res, stat, xhr){

								/* masukan data ICD ke tiap2 diagnosa klinik */
								var icd = $('textarea[name=DIAGNOSIS]').val().trim();
								if( icd.trim() ) {
									$('#lab_diagnosa_klinik').text(icd);
									$('#rad_diagnosa_klinik').text(icd);
								}

								/* lab session : mengambl data parameter lab dari session */
								$.ajax({
									url: _PATH + '/modules/patient/patient_notes',
									data: {cmd: 'getDataLabFromSession', regpid:REGPID, JWT:_JWT},
									dataType: 'JSON',
									success: function(data) {
										if ( data.success ) {
											$.each(data.data, function(k, v){
												PatientNotes.insertProcedure(v.id, v.name, $('#labSelectedProcedures tbody'), false, v.is_cito);
											});

											if ( data.locid )
												$('#ext_locid').val(data.locid);
										}
									}
								});

								/* rad session : mengambil data parameter rad dari session */
								$.ajax({
									url: _PATH + '/modules/patient/patient_notes',
									data: {cmd: 'getDataRadFromSession', regpid:REGPID, JWT:_JWT},
									dataType: 'JSON',
									success: function(data) {
										if ( data.success ) {
											$.each(data.data, function(k, v){
												PatientNotes.insertProcedure(v.id, v.name, $('#radSelectedProcedures tbody'), false, v.is_cito);
											});

											if ( data.romid )
												$('#ext_romid').val(data.romid);
										}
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

	clearSessionSOAP: function(regpid) {
		$.ajax({
			url: _PATH + '/modules/patient',
			data: {cmd: 'apiClearSessionSOAP', JWT:_JWT, regpid:regpid},
			dataType: 'JSON',
			cache: false,
			success: function(data) {
				if ( data.success )
					console.log('Data SOAP cleared');
				else
					console.log('Data SOAP failed to clean');
			}
		});
	},

	insertProcedure: function(id, name, list, lgdid=false, cito=false) {
		var checkExist = $(list).find('tr[id=row-'+id+']').length;
		if ( checkExist > 0 ) {
			$.bigBox({
				title : "Procedures already added",
				content : name + " already on list",
				color : "#C46A69",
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
	}
};

$(document).ready(function(){
	PatientNotes.init();
});
