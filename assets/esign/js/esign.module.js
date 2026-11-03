var EsignModule = {
	mstEsign: {
		'laboratorium': [
			{ signatureName: 'DOKTER-PEMERIKSA', name: 'Dokter Pemeriksa Laboratorium' },
		],
		'radiologi': [
			{ signatureName: 'DOKTER-PEMERIKSA', name: 'Dokter Pemeriksa Radiologi' },
		],
		'deposit': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
		],
		'payback': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
			{ signatureName: 'PENERIMA', name: 'Penerima', personType: 'patient' },
		],
		'kwitansi': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
			//{ signatureName: 'PENERIMA', name: 'Penerima', personType: 'patient' },
		],
		'kwitansi_kasir': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
		],
		'patient_bill': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
			{ signatureName: 'PENERIMA', name: 'Penerima', personType: 'patient' },
		],
		'patient_bill_kasir': [
			{ signatureName: 'PETUGAS-KASIR', name: 'Petugas Kasir', personType: 'user' },
		],
		'general_consent_patient': [
			{ signatureName: 'OTHER', name: 'Petugas', personType: 'user' },
			{ signatureName: 'PASIEN', name: 'Penerima', personType: 'patient' },
		],
		'purchasing': [
			{ signatureName: 'PETUGAS', name: 'Petugas', personType: 'user' },
		],
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		'bukti_pembayaran_instansi': [
			{ signatureName: 'PETUGAS', name: 'Petugas', personType: 'user' },
		],
		'print_invoice_kwitansi': [
			{ signatureName: 'DIREKTUR', name: 'Direktur', personType: 'user' },
		],
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		'print_invoice_cover_letter': [
			{ signatureName: 'DIREKTUR', name: 'Direktur', personType: 'user' },
		],
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
	},
	// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
	autoSignerSources: ['print_invoice_kwitansi', 'print_invoice_cover_letter'],
	// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
	SwalModule: [ 'laboratorium', 'radiologi', 'kasir', 'general_consent', 'purchasing'],

	OpenEsignDocument: function () {
		let regpid = $(this).data('esign-regpid');
		let source = EsignModule.getEffectiveSource(this);
		let reffId = $(this).data('esign-reff-id');

		popFullScreen2('index.php?mod=e_sign_nh&cmd=open_signed_document&regpid='+regpid+'&source='+source+'&reff_id='+reffId);
	},

	// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
	// Dokumen esign+e-meterai (doc_process 2) disimpan dengan source berakhiran _meterai supaya
	// tidak tercampur dengan dokumen esign biasa - dipakai saat check status / buka dokumen / hapus dokumen.
	getEffectiveSource: function (el) {
		let source = $(el).data('esign-source');
		if ($(el).data('doc-process') == 2) source = source + '_meterai';
		return source;
	},
	// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END

	esignSignThisDoc: async function () {
		let signer_id = $(this).siblings('#signer_id').val();
		let signer_name_real = $(this).siblings('#signer_name_real').val();
		let sign_url = $(this).siblings('#sign_url').val();
		console.log($('[name="user_id"]').val())
		console.log($('.user-id-esign').text())

		if (($('[name="user_id"]').val() || parseInt($('.user-id-esign').text())) != signer_id) {
			const { value: otp } = await Swal.fire({
				icon: "info",
				title: 'Anda tidak memiliki Akses untuk '+signer_name_real+'\nSilahkan Input OTP yang Bersangkutan Hari ini',
				input: "text",
				showCancelButton: true,
				didOpen: (popup) => {
					$('#myModal').removeAttr('tabindex');
				},
				inputValidator: (value) => {
					if (!value) {
						return "OTP harus diisi!!";
					}
				}
			});
			if (!otp) return false;
			$('#myModal').attr('tabindex', -1);

			let { success, message } = await EsignModule.validateOTP(otp, signer_id);
			if (!success) {
				await Swal.fire({
					icon: 'error',
					title: message || '',
					allowEnterKey: true,
					allowEscapeKey: true,
					timer: 2000,
				});
				return false;
			}
		}

		NewWindow(sign_url, 'sign-this-document', 800, 700);
	},

	validateOTP: async function (otp, signer_id) {
		Swal.fire ({
			title: 'E-Sign<br>[Validating OTP]',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});

		let success = false;
		let message;
		try {
			await $.ajax({
				method: 'post',
				url: 'index.php?mod=e_sign_nh&cmd=act_validate_otp_today',
				data: { signer_id, otp },
				dataType: 'json',
				success: function (data) {
					success = data.success;
					message = data.message;
				},
				error: function (xhr) {
					message = xhr.responseText;
				},
			});
		} catch (e) {
			success = false;
			message = message || 'Something wrong while retrieving the data';
		}

		Swal.close();
		return { success, message };
	},

	esignInputOTPToday: async function () {
		let signer_id = $(this).siblings('#signer_id').val();
		let signer_name_real = $(this).siblings('#signer_name_real').val();
		const { value: otp } = await Swal.fire({
			icon: "info",
			title: "Input OTP Anda Hari ini",
			input: "text",
			showCancelButton: true,
			didOpen: (popup) => {
				$('#myModal').removeAttr('tabindex');
			},
			inputValidator: (value) => {
				if (!value) {
					return "OTP harus diisi!!";
				}
			}
		});
		if (!otp) return false;
		$('#myModal').attr('tabindex', -1);

		let success, message;
		try {
			await $.ajax({
				method: 'post',
				url: 'index.php?mod=e_sign_nh&cmd=act_input_otp_today',
				data: { signer_id, otp },
				dataType: 'json',
				success: function (data) {
					success = data.success;
					message = data.message;
				},
				error: function (xhr) {
					message = xhr.responseText;
				},
			});
		} catch (e) {
			success = false;
			message = message || 'Something wrong while retrieving the data';
		}

		Swal.close();

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		});
	},

	checkStatusDocument: async function () {
		let thisBtn = $(this);
		console.log('START : checkStatusDocument');
		Swal.fire ({
			title: 'Requesting E-Sign<br>[Getting Status From Provider]',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});
		let success, message;
		let signer_status_done;

		try {
			await $.ajax({
				method: 'get',
				url: 'index.php',
				data: { mod: 'e_sign_nh', cmd: 'apiCheckStatusDocument', source: EsignModule.getEffectiveSource(thisBtn), reff_id: thisBtn.data('esign-reff-id') },
				dataType: 'json',
				success: function (data) {
					success = data.success;
					message = 'Check Data Status '+(success ? 'Berhasil' : 'Gagal')+' Dilakukan!';
					signer_status_done = data.data.signer_status_done;
				},
				error: function (xhr) {
					message = xhr.responseText;
				},
			});
		} catch (e) {
			success = false;
			message = message || 'Something wrong while retrieving the data';
		}

		Swal.close();

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		}).then(function () {
			if (signer_status_done && thisBtn.data('esign-source') == 'form_builder') {
				window.location.assign('index5.php#m/patient/patient_notes/?pid='+$('[name="pid"]').val()+'&regnum='+$('[name="regnum"]').val()+'&regpid='+$('[name="regpid"]').val());//+'&'+myrnd;
			}
			window.location.reload();
		});

		console.log('END : checkStatusDocument');
	},

	GetSignerList: function (pid) {
		let signerList;
		$.ajax({
			method: 'get',
			url: 'index.php',
			data: { mod: 'e_sign_nh', cmd: 'apiGetSignerList', pid },
			dataType: 'json',
			async: false,
			success: function (data) {
				signerList = data;
			},
			error: function (xhr) {
				alert(xhr.responseText || 'Something wrong while retrieving the data');
			},
		});
		return signerList;
	},

	// medical support
	SignThisDocument: function () {
		let dataSigner = $(this).data('signer');

		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		// Kadiv Keuangan adalah satu-satunya signer & yang mengklik langsung -> tidak ada lagi delegasi/OTP,
		// jadi lewati popup pemilihan penanda tangan dan langsung buka landing page Privy.
		let source = $(this).data('esign-source');
		if (EsignModule.autoSignerSources.includes(source)) {
			if (!dataSigner || !dataSigner.length || !dataSigner[0].sign_url) {
				Swal.fire({ icon: 'error', title: 'Data penanda tangan tidak ditemukan!' });
				return false;
			}
			NewWindow(dataSigner[0].sign_url, 'sign-this-document', 800, 700);
			return;
		}
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END

		let tpl  = $($('#tplSignDocument')[0].innerHTML.trim());
		let tplRow  = $('#tplSignDocumentRow')[0].innerHTML.trim();
		dataSigner.forEach(function (_, key) {
			let row = $(tplRow);

			row.find('.signer-name').html(dataSigner[key].signer_name_real);
			row.find('#signer_name_real').val(dataSigner[key].signer_name_real);
			row.find('#signer_id').val(dataSigner[key].signer_id);
			row.find('#sign_url').val(dataSigner[key].sign_url);

			tpl.find('#list-signer-urls > tbody').append(row);
		});


		if (EsignModule.SwalModule.includes($(this).data('esign-module'))) {
			Swal.fire({
				title: 'Silakan Pilih Penanda Tangan Dokumen',
				html: tpl.html(),
				customClass: {
					popup: 'modal-swal' // Apply the custom class to the popup
				},
				position: 'top',
				showCloseButton: true,
				showCancelButton: false,
				showConfirmButton: false,
				didOpen: function () {
					$('.btn-esign-sign-this-document').off('click').on('click', EsignModule.esignSignThisDoc);
					$('.btn-esign-input-otp-today').off('click').on('click', EsignModule.esignInputOTPToday);
				},
			})
		} else {
			openModal(tpl.html(), null, true);

			$('.btn-esign-sign-this-document').off('click').on('click', EsignModule.esignSignThisDoc);
			$('.btn-esign-input-otp-today').off('click').on('click', EsignModule.esignInputOTPToday);

			$('#myModal .modal-dialog').removeAttr('style');
			$('#myModal .modal-dialog').addClass('modal-xl');
		}
	},

	ConvertDocumentToPDF: async function (formData) {
		const { source, reff_id, regpid, pid, signature } = formData;
		console.log('START : ConvertDocumentToPDF');
		Swal.fire ({
			title: 'Requesting E-Sign<br>[Converting To PDF]',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});
		let ret;
		let moreData;
		try {
			moreData = EsignMoreData;
		} catch (e) {
			moreData = null;
		}
		debugger;

		try {
			await $.ajax({
				type: 'post',
				url: 'index.php?mod=e_sign_nh&cmd=apiConvertDocumentToPDF',
				data: { ...formData, moreData },
				dataType: 'json',
				success: function (res) {
					ret = res.success;
				},
				error: function (xhr) {
					ret = false;
				},
			});
		} catch (e) {
			console.error(e);
			ret = false;
		}

		console.log('END : ConvertDocumentToPDF');
		return ret;
	},

	/*
	 * @param {string} data-esign-source
	 * @param {number} data-esign-reff-id
	 * @param {module} data-esign-module
	 * @param {number} data-esign-regpid
	 * @param {number} data-esign-pid
	 * @param {string} data-esign - splitable with |, [0] is signer_status, [1] is default value, [2] is data_signer
	 */
	SelectSigner: function () {
		let source = $(this).data('esign-source');

		let tpl  = $(tplSelectSigner.innerHTML.trim());
		let tplRow  = tplSelectSignerRow.innerHTML.trim();
		let reffId = $(this).data('esign-reff-id');
		let module = $(this).data('esign-module');
		let regpid = $(this).data('esign-regpid') || REGPID;
		let pid = $(this).data('esign-pid') || PID;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		let docProcess = $(this).data('doc-process') || 0;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		let esign_data = $(this).data('esign').split('|');
		debugger;

		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		// Popup pilih penanda tangan tetap tampil, tapi pilihannya otomatis dibatasi hanya Kadiv Keuangan
		let kadivPid = $(this).data('kadiv-pid');
		let kadivEsignName = $(this).data('kadiv-esign-name');
		let kadivNameReal = $(this).data('kadiv-name');
		let signerList = EsignModule.autoSignerSources.includes(source)
			? (kadivPid ? [{ pid: kadivPid, nama: kadivNameReal, esign_name: kadivEsignName, person_type: 'user' }] : [])
			: EsignModule.GetSignerList(pid);
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
		let signerOption = $('<select>').addClass('input-sm signer-list');

		signerOption.append($('<option></option>').val('').text(''));
		$.each(signerList, function (index, value) {
			let opt = $('<option></option>');
			opt.val(value.pid);
			opt.text(value.nama);
			opt.attr('data-esign-name', value.esign_name);
			opt.attr('data-person-type', value.person_type);
			signerOption.append(opt);
		});
		let sourceMst = source;
		if (source.includes('patient_bill_kasir')) sourceMst = 'patient_bill_kasir';
		else if (source.includes('patient_bill')) sourceMst = 'patient_bill';
		else if (source.includes('general_consent_patient')) sourceMst = 'general_consent_patient';
		else if (source.includes('purchasing')) sourceMst = 'purchasing';
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		else if (source.includes('bukti_pembayaran_instansi')) sourceMst = 'bukti_pembayaran_instansi';
		else if (source.includes('print_invoice_kwitansi')) sourceMst = 'print_invoice_kwitansi';
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		EsignModule.mstEsign[sourceMst].forEach(function (src, i) {
			let row = $(tplRow);
			let option = signerOption.clone();

			option.attr('data-signature-name', src.signatureName);

			if (src.personType && src.personType != 'all') {
				option.find(`option:not([data-person-type="${src.personType}"])`).remove();
			}

			let optionVal = esign_data[1] || null;
			if (optionVal) {
				option.find(`option`).attr('selected', false);
				option.find(`option[value="${optionVal}"]`).attr('selected', true);
			}

			// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
			if (EsignModule.autoSignerSources.includes(source) && kadivPid) {
				option.find('option[value=""]').remove();
				option.find(`option[value="${kadivPid}"]`).attr('selected', true);
			}
			// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END

			row.find('.signer-name').html(src.name);
			row.find('.signer-option').prepend(option);

			tpl.find('#list-signer > tbody').append(row);
		});
		tpl.find('#source').val(source);
		tpl.find('#reff_id').val(reffId);
		tpl.find('#module').val(module);
		tpl.find('#regpid').val(regpid);
		tpl.find('#pid').val(pid);
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		tpl.find('#doc_process').val(docProcess);
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

		console.log('module attr:', $(this).attr('data-esign-module'));
		console.log('module data:', $(this).data('esign-module'));
		console.log('includes:', EsignModule.SwalModule.includes($(this).data('esign-module')));
		console.log('typeof openModal:', typeof openModal);


		if (EsignModule.SwalModule.includes(module)) {
			Swal.fire({
				title: 'Silakan Pilih Penanda Tangan Dokumen',
				html: tpl.html(),
				customClass: {
					popup: 'modal-swal' // Apply the custom class to the popup
				},
				position: 'top',
				showCloseButton: false,
				showCancelButton: false,
				showConfirmButton: false,
				didOpen: function () {
					$(document).off('click', '.swal2-container #buttonCancel').on('click', '.swal2-container #buttonCancel', function () {
						Swal.close();
					});
					$(document).off('click', '.swal2-container #buttonSubmit').on('click', '.swal2-container #buttonSubmit', EsignModule.SignerSubmitHandler);
					$("select.signer-list").select2({
					 	width:'100%',
					 	dropdownParent: $('.swal2-container'),
					});
				},
			})
		} else {
			openModal(tpl.html(), null, true);
			$('#myModal #form-select-signer #buttonSubmit').on('click', EsignModule.SignerSubmitHandler);

			$('#myModal .modal-dialog').removeAttr('style');
			$('#myModal .modal-dialog').addClass('modal-xl');
			$("select.signer-list").select2({
				width:'100%',
				dropdownParent: $('#myModal'),
			});
		}
	},

	SignerSubmitHandler: function () {
		if ($('select.signer-list option:selected[value=""]').length > 0) {
			alert('Seluruh Penandatangan Wajib Diisi Jika Ingin Dilakukan Pengajuan E-Sign!');
			return false;
		}

		let formData = {};
		let source = $('#form-select-signer #source').val();
		let reff_id = $('#form-select-signer #reff_id').val();
		let module = $('#form-select-signer #module').val();
		let regpid = $('#form-select-signer #regpid').val() || REGPID;
		let pid = $('#form-select-signer #pid').val() || PID;
		formData['source'] = source;
		formData['reff_id'] = reff_id;
		formData['regpid'] = regpid;
		formData['pid'] = pid;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		formData['doc_process'] = $('#form-select-signer #doc_process').val() || 0;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		formData['signature'] = [];

		let signerVisual;
		try {
			signerVisual = EsignSignerVisual;
		} catch (e) {
			signerVisual = 0;
		}
		$('select.signer-list').each(function (i) {
			let signatureName = $(this).data('signature-name');
			formData['signature'].push({
				signature_name: signatureName,
				signer_id: $(this).find('option:selected').val(),
				signer_name: $(this).find('option:selected').data('esign-name'),
				signer_visual: signerVisual,
			});
		});

		if (EsignModule.SwalModule.includes(module)) {
			Swal.close();
		} else {
			$('#myModal').modal('hide');
			$('#myModalLoading').modal('hide');
		}
		debugger;

		// if (confirm('Buat Permintaan E-Sign?')) {
			EsignModule.RequestEsignSubmit(formData);
		// }
	},

	RequestEsignSubmit: async function (formData) {
		console.log('START : RequestEsignSubmit');
		let source = formData['source'];
		let reff_id = formData['reff_id'];
		let regpid = formData['regpid'];
		let pid = formData['pid'];
		Swal.fire ({
			title: 'Requesting E-Sign',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});

		let success, message;

		success = await EsignModule.ConvertDocumentToPDF(formData);

		if (success) {
			let request = await EsignModule.RequestEsignDocumentAct(source, reff_id, regpid, pid, formData);
			success = request.success;
			message = request.message;
		} else {
			message = 'Gagal Convert Askep ke PDF, silahkan hubungi administrator!';
		}

		Swal.close();

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		}).then(function () {
			if (success) window.location.reload();
		});

		console.log('END : RequestEsignSubmit');
		return;
	},

	RequestEsignDocumentAct: async function (source, reff_id, regpid, pid, formData) {
		console.log('START : RequestEsignDocumentAct');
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
				method: 'post',
				url: 'index.php?mod=e_sign_nh&cmd=apiRequestEsignDocument',
				data: formData,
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

		console.log('END : RequestEsignDocumentAct');
		return { success, message };
	},
	// medical support

	DeleteEsignDocument: async function () {
		let data = $(this).data();

		let is_confirm = await Swal.fire({
			title: 'Peringatan',
			text: 'Apakah anda yakin akan menghapus dokumen E-Sign ini?',
			showConfirmButton: true,
			confirmButtonText: 'Ya',
			showCancelButton: true,
			cancelButtonText: 'Tidak',
		});
		if (!is_confirm.isConfirmed) {
			return false;
		}

		let { success, message } = await EsignModule.DeleteEsignDocumentAct(EsignModule.getEffectiveSource(this), data.esignReffId);
		debugger;

		Swal.close();

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		}).then(function () {
			if (success) window.location.reload();
		});

		console.log('END : RequestEsignSubmit');
		return;
	},

	DeleteEsignDocumentAct: async function (source, reff_id) {
		console.log('START : DeleteEsignDocumentAct');
		Swal.fire ({
			title: 'Deleting E-Sign',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});
		let success, message;
		try {
			await $.ajax({
				method: 'post',
				url: 'index.php?mod=e_sign_nh&cmd=apiDeleteEsignDocument',
				data: { source, reff_id },
				dataType: 'json',
				success: function (data) {
					success = true;
					message = 'Delete E-Sign berhasil dilakukan!';
				},
				error: function (xhr) {
					message = xhr.responseText;
				},
			});
		} catch (e) {
			success = false;
			message = message || 'Something wrong while retrieving the data';
		}

		console.log('END : DeleteEsignDocumentAct');
		return { success, message };
	},
};
