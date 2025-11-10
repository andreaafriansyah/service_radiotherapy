drawBreadCrumb(["ICD 10"]);

var patientDiagnosa = {

	dtICD10: undefined,

	configs: {
		count_data: 10,
	},

	init: function() {
		/* init template */
		this.templateList();

		/* init event */
		this.initEvent();

		if ( _MDL ) {
			if ( _ISBACK == 'true' ) $('#myTabICD10 #tab'+_MDL+' a').trigger('click');
			else this.getList(_MDL);
		}
	},

	templateList: function() {
		// MODAL TEMPLATE
		var tplModalLoading;

		// icons
		var tplDel;
	},

	initEvent: function() {
		// tab click, myTask : ICD 9 CM di Laporan Operasi ganti ID dari myTabICD10 ke myTabICD
		$('#myTabICD a').off('click').on('click', function() 
		{
			var id = $(this).attr('data-id');
			_MDL = id;
			patientDiagnosa.getList(id);
		});

    /* DELETE ICD SAVED */
	  $(document).off('click', '#deleteICDSaved').on('click', '#deleteICDSaved', function(){
	    var paid = $(this).attr('data-idorder');

	      $.SmartMessageBox({
	        title : "Hapus Diagnosa ?",
	        content : "Alasan Hapus diagnosa...",
	        buttons : "[Tidak][Ya]",
	        input : "text",
	        inputValue  : "",
	        placeholder : "Isi Alasan"
	      }, function(ButtonPress, Value) {
	        if (ButtonPress == "Tidak") return 0;

	        $.ajax({
	          url: _PATH + '/modules/patient',
	          data: {cmd: 'delOrderICD10', paid: paid, delete_notes: Value, mdl:_MDL}, /* myTask : ICD 9 CM di Laporan Operasi */
	          dataType: 'JSON',
	          async: false,
	          cache: true,
	          success: function(data) {
	            //alert(data.status);
	            if(data.status == 1) {
	              patientDiagnosa.updateDatatable(_MDL, 'reload');
	            } else {
	              alert(data.msg);
	            }
	          }
	        });

	        return false;

	      });

	  });

  	/* ORDER MODAL */
		$(document).off('click', '#ORDERICD10').on('click', '#ORDERICD10', function()
		{
			/* myTask : ICD 9 CM di Laporan Operasi */
			var ctn = $('<div class="modal-body">')
								.load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_icd_form&from=soap&regpid='+_REGPID+'&mdl='+_MDL, function(res, stat, xhr){
									/* myTask : ICD 9 CM di Laporan Operasi */
									if ( _MDL == 'ICD9' ) {
										$('.form-header').text('Pencarian ICD 9');
										$('#icdForm b').text('Ketikan kode atau nama ICD 9');
									}
								});

			/* open modal */
			openModal(ctn, null, true);

			$('#myModal .modal-dialog').removeAttr('style');

		});

		// SAVE ORDER ICD10
		$(document).off('click', '#inputICD').on('click', '#inputICD', function(){

			/* destroy dulu atuocomplete nya biar keren */
			$('#search_icd10').autocomplete('destroy');

			/* init table icd yg sudah dipilih */
			var list = $('#selectedIcd tbody tr');
			var list_saved = $('#savedIcd tbody tr');

			/* kalau ada data baru proses */
			if ( list.length > 0 )
			{
				/* untuk di halaman ini bukan ke temp_soap_data tapi langsung insert ke table patient_icd */
				var icdids = [];
				var namas  = {};
				var utamas = {};
				var procedures = {};

				/* loop data */
				$.each(list, function(){
					var kode_nama = $(this).find('td:first').html().trim();
					var is_utama 	= $(this).find('#is_utama').is(':checked');
					var icdid 		= $(this).find('#icdid').val();
					var procedure     = $(this).find('#procedure').val();

					icdids.push(icdid);
					namas[icdid] = kode_nama;
					utamas[icdid] = is_utama ? 't' : 'f';
					procedures[icdid] = procedure;
				});

				if ( icdids.length > 0 ) {
					var data = {
						cmd: 'apiSaveICD10', 
						regpid: _REGPID, 
						id: icdids,
						cito: utamas,
						text: namas,
						procedure: procedures,
						mdl: _MDL, /* myTask : ICD 9 CM di Laporan Operasi */
						JWT: _JWT
					};

					/* kirim ke php */
					$.ajax({
						url			: _PATH+'/modules/patient/patient_notes',
						data 		: data,
						type 		: 'GET', // typena bisana GET uy ga bisa POST
						dataType: 'JSON',
						beforeSend: function() {
							//patientDiagnosa.openModalLoading(tplModalLoading);
						},
						complete: function() {
							//patientDiagnosa.closeModalLoading();
						},
						error		: function(req, stat, err){
												alert('Something wrong while retrieving data');
												return false;
									  },
						success	: function(data, text){

												if(data.success == true) {
													patientDiagnosa.updateDatatable(_MDL, 'reload');
													closeModal();
												} else {
													alert(data.msg);
													return false;
												}

												
									  },
						async 	: false,
						cache		: false
					});
					//$.get(_PATH + '/modules/patient/patient_notes', data, function(data){}, 'json');
				}
			}

		});

	},

	getList: function(type, param='') {		
		$.ajax({
			url			: _PATH+'/modules/patient/patient_diagnosa',
			data 		: {cmd:'apiGetDiagnosaPatient', type:type, pid:_PID, regpid: _REGPID, regnum:_REGNUM, param:param, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				//patientDiagnosa.openModalLoading(tplModalLoading);
			},
			complete: function() {
				//patientDiagnosa.closeModalLoading();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'patientDiagnosa','getList',{type:type,param:param});
										return false;
									} else {								

										if ( ! $.fn.DataTable.isDataTable( '#tbl' + type ) ) {
											/* myTask : ICD 9 CM di Laporan Operasi */
											if ( type == 'ICD9' ) {
												patientDiagnosa.setDatatable9(data, type, '#tbl' + type);
											} else {
												patientDiagnosa.setDatatable(data, type, '#tbl' + type);
											}
										}			

									}
						  },
			async 	: false,
			cache		: false
		});
	},

	updateDatatable: function(type, param='') {		
		$.ajax({
			url			: _PATH+'/modules/patient/patient_diagnosa',
			data 		: {cmd:'apiGetDiagnosaPatient', type:type, pid:_PID, regpid: _REGPID, regnum:_REGNUM, param:param, JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			beforeSend: function() {
				//patientDiagnosa.openModalLoading(tplModalLoading);
			},
			complete: function() {
				//patientDiagnosa.closeModalLoading();
			},
			success 	: function(data) {										
										$('#tbl'+type).DataTable().clear().draw();
										$('#tbl'+type).DataTable().rows.add(data);
										$('#tbl'+type).DataTable().draw();
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Something wrong while updating data!');
										return false;
								},
			async			: false,
			cache			: false
		});
	},

	delICD10: function(val,typetab,pid,regpid,regnum,idorder) {		
    console.log('typetab: ' + typetab);

		$.ajax({
			url			: _PATH+'/modules/patient/patient_diagnosa',
			data 		: {cmd:'apidelICD10', val:val, type:typetab, pid:pid, regpid: regpid, regnum:regnum, idorder:idorder, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'patientDiagnosa','delICD10',{val:val,typetab:typetab,pid:pid,regpid:regpid,regnum:regnum,idorder:idorder});
										return false;
									} else {
										if ( data.status == 'billConfirm' ) alert('Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan');
										else if ( data.status == 'billPayment' ) alert('Tindakan \\n \\n '+data.ordername+' \\nTidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir');
										else if ( data.status == 'failed' ) alert('Failed!');
										else if ( data.status == 'success' ) alert('Success.');
										else alert('Undefined!');

										patientDiagnosa.updateDatatable(typetab, 'reload');
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	setDatatable: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		$(idname).dataTable({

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
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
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

			// set default value
			"columns": [
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''}
			],

			"columnDefs": [
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
	      {
	      	"targets": [ 5 ],
          "visible": false
	      },
				{
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [6] 
	      }
	    ],

		});
	},

	/* myTask : ICD 9 CM di Laporan Operasi */
	setDatatable9: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		$(idname).dataTable({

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
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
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

			"order": [[ 1, "asc" ]],

			// set default value
			"columns": [
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''}
			],

			"columnDefs": [
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
				{
	      	"render": function( data, type, row, meta ) {	      		
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});

	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [2] 
	      }
	    ],

		});
	}

};

$(document).ready(function(){
	patientDiagnosa.init();
});
