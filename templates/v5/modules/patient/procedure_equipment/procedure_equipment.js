drawBreadCrumb(["Procedure & Equipment"]);

var MedicalSupport = {

	dtMed: undefined,

	dtRad: undefined,

	dtLab: undefined,

	dtAll: undefined,

	configs: {
		count_data: 10,
	},

	init: function () {
		/* init template */
		this.templateList();

		$('#idLab ul.class_toggle').css('display', 'none');

		/* init event */
		this.initEvent();

		if (_MDL) {
			if (_ISBACK == 'true') $('#myTab1 #tab' + _MDL + ' a').trigger('click');
			else this.getList(_MDL);
		}

		this.showBtnAdd();
	},

	templateList: function () {
		// MODAL TEMPLATE
		var tplModalLoading;

		// icons
		var tplDel;
	},

	initEvent: function () {
		// tab click
		$('#myTab1 a').off('click').on('click', function () {
			var id = $(this).attr('data-id');
			_MDL = id;
			MedicalSupport.getList(id);
		});

		$(document).on('change', '#discall', function () {
			var myval = $('#discall').val();
			if (myval > 100) {
				alert('Nilai Diskon tidak boleh lebih dari 100%');
				$('#discall').val(100);
			}
		});

		$(document).off('click', '#callEditDisc').on('click', '#callEditDisc', function () {
			var typetab = $(this).attr('data-typetab'),
				pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder');
				var mdl = 'procedure';

			$("#myModal").modal({
				remote: _PATH + '/modules/patient/procedure_equipment/?cmd=editDisc&mdl=' + mdl + '&pid=' + pid + '&regpid=' + regpid + '&idorder=' + idorder,
				backdrop: 'static', keyboard: false
			});

		});

		// delete treatment
		$(document).off('click', '#callDel').on('click', '#callDel', function () {
			var typetab = $(this).attr('data-typetab'),
				pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder');

			$.SmartMessageBox({
				title: "Hapus Order ?",
				content: "Alasan Hapus Order...",
				buttons: "[Tidak][Ya]",
				input: "text",
				inputValue: "",
				placeholder: "Isi Alasan"
			}, function (ButtonPress, Value) {
				if (ButtonPress == "Tidak") return 0;

				MedicalSupport.delTreat(Value, typetab, pid, regpid, regnum, idorder);
			}
			);
		});

		// konfirmasi di tagihan sementara
		$(document).off('click', '.confirmation').on('click', '.confirmation', function () {
			var count = 0,
				arr = [];

			$("input:checked.is_confirmed").each(function () {
				arr[count] = $(this).val();
				count++;
			});

			if (count > 0) {
				if (confirm('Konfirmasi ?'))
					MedicalSupport.saveBillConfirmation(arr);
			}
			else
				alert('First select the checkbox');
		});

		/* ORDER MODAL */
		$(document).off('click', '#ORDER').on('click', '#ORDER', function () {
			if (_MDL == 'Pro') var mdl = 'procedure';
			else mdl = _MDL;

			$("#myModal").modal({
				remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_form&from=procedure_equ&mdl=' + mdl + '&regpid=' + _REGPID,
				backdrop: 'static', keyboard: false
			});
		});

		$(document).off('click', '#updateDisc').on('click', '#updateDisc', function () {
			popConfirm('Update Diskon akan diproses, pastikan nilai diskon sudah sesuai. Lanjutkan?', function (confirm) {
				if (confirm == 'Yes') {
					var idorder = $('#idorder').val();
					var cdis = $('input[name="cdis"]:checked').length;
					if (cdis > 0) var vdis = 't';
					else var vdis = 'f';
					var discall = $('#discall').val();
					var disc_type = $('#disc_type').val();

					var data = {
						cmd: 'apiUpdateDisc',
						regpid: _REGPID,
						idorder: idorder,
						cdis: vdis,
						discall: discall,
						disc_type: disc_type,
					};

					$.ajax({
						url: _PATH + '/modules/patient/patient_notes',
						data: data,
						type: 'get',
						dataType: 'JSON',
						async: false,
						success: function (dt) {
							MedicalSupport.updateDatatable('Pro', 'reload');
						},
						error: function (xhr) {
							const { msg = null } = JSON.parse(xhr.responseText);
							alert(msg || 'Failed!');
							return false;
						}
					});
					closeModal();
				}
			})
		})

		/* INPUT ORDER TO SOAP */
		$(document).off('click', '#inputOrder').on('click', '#inputOrder', function () {
			popConfirm('Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', function (confirm) {
				if (confirm == 'Yes') {
					var listProcedure = $('#procedureSelectedProcedures tbody tr'),
						listEquipment = $('#equipmentSelectedProcedures tbody tr');

					/* loop row procedure */
					if (listProcedure.length > 0) {
						var tdk_doc_id = $('#tdk_doc_id').val();
						var tdk_perawat_id = $('#tdk_perawat_id').val();
						var tdk_did = $('#tdk_did').val();
						var cdis = $('input[name="cdis"]:checked').length;
						if (cdis > 0) var vdis = 't';
						else var vdis = 'f';
						var discall = $('#discall').val();
						var disc_type = $('#disc_type').val();

						var tdk_ids = [];
						var tdk_qtys = {};

						$(listProcedure).each(function () {
							var id = $(this).find('input[id=dataId]').val();
							var qty = $(this).find('input[id=qty]').val();

							tdk_ids.push(id);
							tdk_qtys[id] = qty;
						});

						var data = {
							cmd: 'apiSaveTindakan',
							regpid: _REGPID,
							doc_id: tdk_doc_id,
							pid: _PID,
							did: tdk_did,
							ptiid: tdk_ids,
							qtys: tdk_qtys,
							cdis: vdis,
							discall: discall,
							disc_type: disc_type,
							tdk_perawat_id: tdk_perawat_id
						};

						//console.log(data); return false;

						/* kirim data ke php untuk disimpan */
						$.ajax({
							url: _PATH + '/modules/patient/patient_notes',
							data: data,
							type: 'get',
							dataType: 'JSON',
							async: false,
							success: function (dt) {
								MedicalSupport.updateDatatable('Pro', 'reload');
							},
							error: function (xhr) {
								const { msg = null } = JSON.parse(xhr.responseText);
								alert(msg || 'Failed!');
								return false;
							}
						});
					}

					/* loop row equipment */
					if (listEquipment.length > 0) {
						var doc_id = $('#equipmentForm').find('select[id=tdk_doc_id]').val();
						var ids = [];
						var qtys = {};

						$(listEquipment).each(function () {
							var id = $(this).find('input[id=dataId]').val();
							var qty = $(this).find('input[id=qty]').val();

							ids.push(id);
							qtys[id] = qty;
						});

						var data = {
							cmd: 'apiSaveEquipment',
							regpid: _REGPID,
							doc_id: doc_id,
							pid: _PID,
							eqid: ids,
							qtys: qtys
						};

						/* kirim data ke php untuk disimpan */
						$.ajax({
							url: _PATH + '/modules/patient/patient_notes',
							data: data,
							type: 'get',
							dataType: 'JSON',
							async: false,
							success: function (dt) {
								MedicalSupport.updateDatatable('Equ', 'reload');
							},
							error: function () {
								alert('Failed!');
							}
						});
					}

					closeModal();
					//$('#myModal .modal-dialog').removeClass('modal-xl'); // ini bikin modal jadi kecil, ngga sama dengan pada saat awal buka
				}
			});
		});

		if (_interval) {
			clearInterval(_interval);
		}

		/*
		if ( _MDL ) {
			if ( _interval ) {
				clearInterval(_interval);
			}
			_interval = setInterval(function(){ MedicalSupport.updateDatatable(_MDL, 'reload'); }, 60000); // 30 detik = 30000
		}
		*/

		$(document).off('click', 'a#idModalRad1').on('click', 'a#idModalRad1', function () {
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder'),
				tipe_rad = $(this).attr('data-tiperad'),
				dir_rad = $(this).attr('data-dirrad'),
				site = $(this).attr('data-site');

			if (site == '1') { // Jika site lain
				if (tipe_rad == 'local' || tipe_rad == 'db') {
					NewWindow('cetak.php?mod=print_label_rad&cmd=print_label_rad&from=tindakan&romid=' + idorder + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				} else {
					NewWindow(dir_rad + '/cetak.php?mod=print_label_rad&from=tindakan&cmd=print_label_rad&romid=' + idorder + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				// Ini default untuk this site
				NewWindow('cetak.php?mod=print_label_rad&cmd=print_label_rad&from=tindakan&romid=' + idorder + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		});

		//B: View gambar PACS
		$(document).off('click', 'a#idModalRad3').on('click', 'a#idModalRad3', function () {
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder'),
				tipe_rad = $(this).attr('data-tiperad'),
				dir_rad = $(this).attr('data-dirrad'),
				site = $(this).attr('data-site');

			if (site == '1') { // Jika site lain
				if (tipe_rad == 'local' || tipe_rad == 'db') {
					NewWindow('?mod=cek_radiologi_resul_nh&romid=' + idorder + '&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				} else {
					NewWindow(dir_rad + '/index5.php?mod=cek_radiologi_result_nh&romid=' + idorder + '&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				// Ini default untuk this site
				NewWindow('?mod=cek_radiologi_result_nh&romid=' + idorder + '&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		});
		//E: View gambar PACS

		$(document).off('click', 'a#idModalRad2').on('click', 'a#idModalRad2', function () {
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder'),
				tipe_rad = $(this).attr('data-tiperad'),
				dir_rad = $(this).attr('data-dirrad'),
				site = $(this).attr('data-site');

			if (site == '1') { // Jika site lain
				if (tipe_rad == 'local' || tipe_rad == 'db') {
					NewWindow('print.php?mod=radiologi_result_nh&romid=' + idorder + '&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				} else {
					NewWindow(dir_rad + '/print.php?mod=radiologi_result_nh&romid=' + idorder + '&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				// Ini default untuk this site
				NewWindow('print.php?mod=radiologi_result_nh&romid=' + idorder + '&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		});

		$(document).off('click', 'a#idModalRad4').on('click', 'a#idModalRad4', function () {
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				idorder = $(this).attr('data-idorder'),
				tipe_rad = $(this).attr('data-tiperad'),
				dir_rad = $(this).attr('data-dirrad'),
				site = $(this).attr('data-site');

			if (site == '1') { // Jika site lain
				if (tipe_rad == 'local' || tipe_rad == 'db') {
					NewWindow('?mod=radiologi_list_order_edit_tindakan&romid=' + idorder + '&regpid=' + regpid + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				} else {
					NewWindow(dir_rad + '/index5.php?mod=radiologi_list_order_edit_tindakan&romid=' + idorder + '&regpid=' + regpid + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				// Ini default untuk this site
				NewWindow('index.php?mod=radiologi_list_order_edit_tindakan&romid=' + idorder + '&regpid=' + regpid + '&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		});
	},

	getList: function (type, param = '') {
		$.ajax({
			url: _PATH + '/modules/patient/procedure_equipment',
			data: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function () {
				MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function () {
				MedicalSupport.closeModalLoading();
			},
			error: function (req, stat, err) {
				alert('Something wrong while retrieving data');
				return false;
			},
			success: function (data, text) {
				// expired JWT
				if (data.status == 'expired') {
					getToken(_JWT, 'MedicalSupport', 'getList', { type: type, param: param });
					return false;
				} else {

					if (type == 'Pro') {

						if (!$.fn.DataTable.isDataTable('#tblPro')) {
							MedicalSupport.setDatatable(data, type, '#tblPro');
						}

					} else if (type == 'Equ') {

						if (!$.fn.DataTable.isDataTable('#tblEqu')) {
							MedicalSupport.setDatatableEqu(data, type, '#tblEqu');
						}
					} else if (type == 'All') {

						if (!$.fn.DataTable.isDataTable('#tblAll')) {

							//if(param=='reload') {																										
							//	$('#tblAll').DataTable().clear().draw();
							//	$('#tblAll').DataTable().rows.add(data);
							//	$('#tblAll').DataTable().draw();													
							//} 
							//else 
							//{
							MedicalSupport.setDatatableAll(data, type, '#tblAll');
							//}
						}
					}
				}
			},
			async: false,
			cache: false
		});
	},

	updateDatatable: function (type, param = '') {
		$.ajax({
			url: _PATH + '/modules/patient/procedure_equipment',
			data: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			dataType: 'JSON',
			type: 'GET',
			beforeSend: function () {
				//MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function () {
				//MedicalSupport.closeModalLoading();
			},
			success: function (data) {
				$('#tbl' + type).DataTable().clear().draw();
				$('#tbl' + type).DataTable().rows.add(data);
				$('#tbl' + type).DataTable().draw();
			},
			error: function (xhr, ajaxOptions, thrownError) {
				alert('Something wrong while updating data!');
				return false;
			},
			async: false,
			cache: false
		});
	},

	delTreat: function (val, typetab, pid, regpid, regnum, idorder) {
		console.log('typetab: ' + typetab);

		$.ajax({
			url: _PATH + '/modules/patient/procedure_equipment',
			data: { cmd: 'apiDelTreatment', val: val, type: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder, JWT: _JWT },
			type: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error: function (req, stat, err) {
				alert('Something wrong while retrieving data');
				return false;
			},
			success: function (data, text) {
				// expired JWT
				if (data.status == 'expired') {
					getToken(_JWT, 'MedicalSupport', 'delTreat', { val: val, typetab: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder });
					return false;
				} else {
					if (data.status == 'billConfirm') alert('Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan');
					else if (data.status == 'billPayment') alert('Tindakan \\n \\n ' + data.ordername + ' \\nTidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir');
					else if (data.status == 'failed') alert('Failed!');
					else if (data.status == 'success') alert('Success.');
					else alert('Undefined!');

					MedicalSupport.updateDatatable(typetab, 'reload');
				}
			},
			async: false,
			cache: false
		});
	},

	setDatatable: function (data, typetab, idname) {
		var datatableHelper = undefined;
		var datatableFixedColumn = undefined;
		var datatableColReorder = undefined;
		var datatableTabletools = undefined;

		var breakpointDefinition = {
			tablet: 1024,
			phone: 480
		};

		$(idname).dataTable({

			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>" +
				"t" +
				"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

			// set autowidth
			"autoWidth": true,

			// custom label search dengan glyphicon
			"oLanguage": {
				"sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback": function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
				}
			},
			"rowCallback": function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback": function (oSettings) {
				datatableHelper.respond();
			},

			// set data
			"data": data,

			// set default value
			"columns": [
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' }
			],

			"columnDefs": [
				{
					"targets": [0],
					"visible": false
				},
				{
					"targets": [10], // Kolom Radiologi
					"orderable": false,
					"render": function (data, type, row) {
						return data; // Mengembalikan string HTML tombol yang dibuat di PHP
					}
				},
				{
					"render": function (data, type, row, meta) {
						//return tplDel.innerHTML.trim();
						var arrAttr = row[0];
						var arr = arrAttr.split('|');

						tpl1 = $.parseHTML(tplDel.innerHTML.trim());
						tpl1 = $(tpl1).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab });

						tpl2 = $.parseHTML(tplEditDisc.innerHTML.trim());
						tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});
						//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

						tpl = tpl2[0].outerHTML + tpl1[0].outerHTML;

						return tpl;
					},
					"targets": [11]
				}
			],

		});
	},

	setDatatableEqu: function (data, typetab, idname) {
		var datatableHelper = undefined;
		var datatableFixedColumn = undefined;
		var datatableColReorder = undefined;
		var datatableTabletools = undefined;

		var breakpointDefinition = {
			tablet: 1024,
			phone: 480
		};

		$(idname).dataTable({

			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>" +
				"t" +
				"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

			// set autowidth
			"autoWidth": true,

			// custom label search dengan glyphicon
			"oLanguage": {
				"sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback": function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
				}
			},
			"rowCallback": function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback": function (oSettings) {
				datatableHelper.respond();
			},

			// set data
			"data": data,

			// set default value
			"columns": [
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				//{defaultContent:''},
				{ defaultContent: '' }
			],

			"columnDefs": [
				{
					"targets": [0],
					"visible": false
				},
				{
					"render": function (data, type, row, meta) {
						//return tplDel.innerHTML.trim();
						var arrAttr = row[0];
						var arr = arrAttr.split('|');

						tpl = $.parseHTML(tplDel.innerHTML.trim());
						tpl = $(tpl).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab });
						//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

						return tpl[0].outerHTML;
					},
					"targets": [8]
				}
			],

		});
	},

	setDatatableAll: function (data, typetab, idname) {
		var datatableHelper = undefined;
		var datatableFixedColumn = undefined;
		var datatableColReorder = undefined;
		var datatableTabletools = undefined;

		var breakpointDefinition = {
			tablet: 1024,
			phone: 480
		};

		MedicalSupport.dtAll = $(idname).dataTable({

			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>" +
				"t" +
				"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

			// set autowidth
			"autoWidth": true,

			// custom label search dengan glyphicon
			"oLanguage": {
				"sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback": function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
				}
			},
			"rowCallback": function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},
			"drawCallback": function (oSettings) {
				datatableHelper.respond();
			},

			// set data
			"data": data,

			// set default value
			"columns": [
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' },
				{ defaultContent: '' }
			],

			"iDisplayLength": 500,

			"columnDefs": [
				{
					"targets": [0],
					"visible": false
				},
				{
					"render": function (data, type, row, meta) {
						var arrAttr = row[0];
						var arrfrs = arrAttr.split('|');

						var arr = data.split('|');
						if (arr[0] == 'f') return '<input type="checkbox" class="is_confirmed" name="is_confirmed[' + arrfrs[0] + ']" id="is_confirmed_' + arrfrs[0] + '" value="' + arrfrs[0] + '">';
						else return arr[1];
					},
					"targets": [1]
				}
			]

		});
	},

	saveBillConfirmation: function (arr) {
		$.ajax({
			url: _PATH + '/modules/patient/procedure_equipment',
			data: { cmd: 'apiUpdateBillConfirmation', arr: arr, pid: _PID, regpid: _REGPID, regnum: _REGNUM, JWT: _JWT },
			type: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function () {
				MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function () {
				MedicalSupport.closeModalLoading();
			},
			error: function (req, stat, err) {
				alert('Something wrong while retrieving data');
				return false;
			},
			success: function (data, text) {
				// expired JWT
				if (data.status == 'expired') {
					getToken(_JWT, 'MedicalSupport', 'saveBillConfirmation', { arr: arr });
					return false;
				} else {
					//reload 
					MedicalSupport.updateDatatable('All', 'reload');
				}
			},
			async: false,
			cache: false
		});
	},

	showBtnAdd: function () {
		if (_ISBILL == 't') {
			$('#divOrder').removeClass('pull-right');
			$('#divOrder').addClass('hidden');
			$('#divClosed').removeClass('hidden');
		}
		else {
			$('#divOrder').removeClass('hidden');
			$('#divOrder').addClass('pull-right');
			$('#divClosed').addClass('hidden');
		}
	},

	openModalLoading: function (tpl) {
		if (tpl) {
			tpl = eval(tpl);
			// set modal content dari template
			$('#myModalLoading').find('.modal-content').html(tpl.innerHTML.trim());

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModalLoading').modal({ backdrop: 'static', keyboard: false });

			// show modal
			$('#myModalLoading').modal('show');
		} else {
			alert('Template cannot be null');
			return false;
		}
	},

	closeModalLoading: function () {
		setTimeout(function () {
			$('#myModalLoading').modal('hide');
			$("body.modal-open").removeAttr("style");
			$("body").removeClass("modal-open");
		}, 333);

		// init tooltip
		$('[rel=tooltip]').tooltip();
	}

};

$(document).ready(function () {
	MedicalSupport.init();
});
