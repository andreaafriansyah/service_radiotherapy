var PatientObservation = {
	init: function () {
		this.templateList();

		this.initEvent();

		if ( _MDL == 'transferpatient-tab')
		{
			if ( _ISBACK == 'true' )
				$('#patient_notes_tab a[id='+_MDL+']').trigger('click');
			else
				this.getList();

			this.showBtnAdd();
		}

		if ( _MDL == 'transfusidarah-tab')
		{
			if ( _ISBACK == 'true' )
				$('#patient_notes_tab a[id='+_MDL+']').trigger('click');
			else
				this.getListTransfusiDarah();

			this.showBtnAdd();
		}

		if ( _MDL == 'chktransfusidarah-tab')
		{
			if ( _ISBACK == 'true' )
				$('#patient_notes_tab a[id='+_MDL+']').trigger('click');
			else
				this.getListChkTransfusiDarah();

			this.showBtnAdd();
		}

		$('#patient_notes_tab a[id=eswl-tab]').trigger('click');
	},

	templateList: function() {
		// MODAL TEMPLATE
		var tplModalLoading;

		// icons
		var tplView, tplDel, tplBtnUpStat;
	},

	initEvent: function(){

		$(document).on('click', '.delete-gizi-order', function() {
	      var e = $(this);
	      popConfirm('Order Diagnosa Diet Ini Akan Dihapus. Lanjutkan?', function(c){
	        if ( c == 'Yes' ) {
	            $.ajax({
	            	url: 'index.php?mod=konsul_gizi_noheader&cmd=deleteGiziOrder',
	            	data: 'idmak='+e.attr('data-idmak')+'&regpid='+e.attr('data-regpid'),
	            	type: 'post',
	            	dataType: 'json',
	            	success: function(res) {
	            		if(res['error'] == 0) {
	            			window.location.reload();
	            		} else {
	            			alert(res['msg']);
	            		}
	            	}
	            })
	        }
	      });
	    });
		
		// init tooltip
		$('[rel=tooltip]').tooltip();

		var uri = window.location;
		var path = 'index5.php#m/patient/patient_observation/?';
		var pid = $('#pid').val();
		var regpid = $('#regpid').val();
		/* Start Search */

		// tab click
		$('#patient_notes_tab a').off('click').on('click', function() {
			var id = $(this).attr('id');
			_MDL = id;

			if (id == 'transferpatient-tab')
				PatientObservation.getList();

			if (id == 'transfusidarah-tab')
				PatientObservation.getListTransfusiDarah();

			if (id == 'chktransfusidarah-tab')
				PatientObservation.getListChkTransfusiDarah();

			if(id=='vitalsign-tab')
				PatientObservation.setVitalSignTab();

			PatientObservation.showBtnAdd();
		});

		$(document).on('click','#SearchBtn',function(){
			var d = $('#d').val()
			var m = $('#m').val()
			var y = $('#y').val()
			var c = path + 'pid=' + pid + '&regpid=' + regpid + '&d=' + d + '&m=' + m + '&y=' + y;
			
			window.location.replace(c)
		});

		/* End Search */

		/* tambah cairan ( show hide ) */

		$(document).on('click','#tambah_cairan',function(){
			
		});

		/* end */

		/* start Preview */

		$(document).on('click','#printPreview',function(){

			var d = $('#d').val()
			var m = $('#m').val()
			var y = $('#y').val()
			var turi = 'index.php?mod=ranap_pengkajian&cmd=patient_keseimbangan_cairan';
			turi += '&d='+d;
			turi += '&m='+m;
			turi += '&y='+y;
			turi += '&pid='+pid;
			turi += '&regpid='+regpid+'&is_print=t';
			popFullScreen(turi);
		});

		/* end preview */

		/* Simpan Cairan */

		$(document).on('click','#simpan_cairan',function(){
			var cairana = $('#a').val();
			var cairanb = $('#b').val();
			var cairanc = $('#c').val();
			var cairand = $('#dd').val();
			var cairane = $('#e').val();
			var cairan6 = $('#6').val();
			var cairan7 = $('#7').val();
			var cairan8 = $('#8').val();
			var cairan9 = $('#9').val();
			var cairan10 = $('#10').val();
			var cairan11 = $('#11').val();
			var cairan12 = $('#12').val();
			var cairan13 = $('#13').val();
			var cairan14 = $('#14').val();
			var cairan15 = $('#15').val();
			var cairan16 = $('#16').val();
			var cairan17 = $('#17').val();
			var cairan18 = $('#18').val();
			var cairan19 = $('#19').val();
			var cairan20 = $('#20').val();

			$.post("index.php?mod=print_data_capter&cmd=update_header_cairan&cairana",
				{
					cairan_a: cairana, cairan_b: cairanb, cairan_c: cairanc, cairan_d: cairand, cairan_e: cairane, cairan_6: cairan6, cairan_7: cairan7,
					cairan_8: cairan8, cairan_9: cairan9, cairan_10: cairan10, cairan_11: cairan11, cairan_12: cairan12, cairan_13: cairan13,
					cairan_14: cairan14, cairan_15: cairan15, cairan_16: cairan16, cairan_17: cairan17, cairan_18: cairan18, cairan_19: cairan19,
					cairan_20: cairan20, regpid: regpid
				},
				function (data) {

				if (data == 'OK') {
					window.location.reload();
				} else {
					alert("ERROR!");
				}

			});
		});

		/* end simpan cairan */

		/* SKALA NYERI */

		// s : AddRowTable

		$(document).on('click','#AddRowTable',function(){
			var count = $('tr[id="TRNY"]').length;
			var table = $('#BodyTable');
			var petugas = $('#petugas').val();
			/* tanggal */

			var date = new Date();
      var Y = date.getFullYear();
      var M = date.getMonth()+1;
      var D = date.getDate();
			var H = date.getHours();
      H = ("0" + H).slice(-2);
			var I = date.getMinutes();
			var S = date.getSeconds();

			var tgl = Y+'-'+M+'-'+D+' '+H+':'+I+':'+S;
			var idpetugas = $('#IDPetugas').val();

			/* end tanggal */

			/* kalau add lagi, td sebelumnya di nonactivein */

			var trac = $('#TRACTIVE').val();
			
			$('tr[idtr="'+trac+'"]').css('border','');

			// end nonac
			
			$('#TRACTIVE').val(count);

			var nrow = '<tr id="TRNY" idtr="' + count +'" style="border:2px solid #80ccff" onclick="SetActiveTr(\''+count+'\')">';

				nrow += '<td align="center"><input type="hidden" name="tgl[]" id="tgl_' + count + '" value="' + tgl + '"/>' + tgl +'</td>';
				nrow += '<td align="center"><input type="text" name="keluhan[]" id="keluhan_' + count +'"/></td>';	
				nrow += '<td align="center"><input type="text" name="skala[]" id="skala_' + count +'" style="text-align:center"/></td>';
				nrow += '<td align="center"><input type="text" name="tindakan[]" id="tindakan_' + count +'"/></td>';
				nrow += '<input type="hidden" name="petugas[]" value="'+idpetugas+'"/><td align="center">'+petugas+'</td>';

				nrow += '</tr>';

				table.append(nrow);

		});

		// e : AddRowTable

		// s : save nyeri

		$(document).on('click','#SaveTabelNyeri',function(){
			var data = $('#FormNyeri').serialize();

			var url = $('#FormNyeri').attr('action');

			/*$.post(url, data, function (res) {

			});*/

			$.ajax({
				type : 'POST',
				url : url,
				data : data,
				beforeSend : function(){
					$('#listObservation').css('display', 'none');
					$('#LoadingNya').css('display', '');
				},
				success: function (data) {
					if(data.error == true)
					{
						alert(data.msg);
					}else{
						window.location.reload();
					}
				},
				error: function (xhr) { // if error occured
					$('#LoadingNya').css('display', 'none');
					$('#listObservation').css('display', '');
					alert("Error occured.please try again");
				},
				complete : function(){
					$('#LoadingNya').css('display', 'none');
					$('#listObservation').css('display', '');
				}
			});
		});

		// e : save nyeri

		// s : nyeri

		$(document).on('click','#PrintNyeri',function(){
			var uri = 'index.php?mod=print_monitoring_nyeri&regpid='+regpid+'&pid='+pid;
			NewWindow(uri,'Print Monitoring Nyeri','','','yes');
		});

		// e : nyeri
		
		$(document).off('click', '#graphVitalSingle').on('click', '#graphVitalSingle', function ()
		{
			var uri = 'index.php?mod=print_grafik_vital&cmd=xmltemperature&is_print=t&is_page=1&regpid='+regpid+'&pid='+pid;
			NewWindow(uri,'Print Graifk Vital Sign','','','yes');
		});

		/* END SKALA NYERI */

		$(document).on('change','#DietID',function(){
			var id = $('#DietID').val();
			if(id == 'false')
			{
				$('#DietFreeText').css('display','');
				$('#DietFreeText').attr('required', 'true');
			}else{
				$('#DietFreeText').css('display', 'none');
				$('#DietFreeText').removeAttr('required');
			}
		});

		$(document).off('click', 'a#ADDTRANSFERPATIENTS').on('click', 'a#ADDTRANSFERPATIENTS', function ()
		{
			PatientObservation.getFormTransferPatients();
		});

		$(document).off('click', 'a#ViewTP').on('click', 'a#ViewTP', function ()
		{
			var idorder = $(this).attr('data-idorder');
			var type_tab = $(this).attr('data-type_tab');

			if (type_tab == 'TransfusiDarah') PatientObservation.getFormTransfusiDarah(idorder);
			else if (type_tab == 'ChkTransfusiDarah') PatientObservation.getFormChkTransfusiDarah(idorder);
			else PatientObservation.getFormTransferPatients(idorder);
		});

		$(document).off('click', 'a#DelTP').on('click', 'a#DelTP', function ()
		{
	    	var pid = $(this).attr('data-pid'),
		        regpid = $(this).attr('data-regpid'),
		        regnum = $(this).attr('data-regnum'),
		        idorder = $(this).attr('data-idorder'),
		        type_tab = $(this).attr('data-type_tab');

	    	$.SmartMessageBox({
				title : "Hapus Dokumen Transfer Patient ?",
				content : "Alasan Hapus Dokumen Transfer Patient...",
				buttons : "[Tidak][Ya]",
				input : "text",
				inputValue : "",
				placeholder : "Isi Alasan"
			}, function (ButtonPress, Value)
			{
				if (ButtonPress == "Tidak") return 0;
	
				if (type_tab == 'TransfusiDarah') PatientObservation.delTransfusiDarah(Value, pid, regpid, regnum, idorder);
				else if (type_tab == 'ChkTransfusiDarah') PatientObservation.delChkTransfusiDarah(Value, pid, regpid, regnum, idorder);
				else PatientObservation.delTP(Value, pid, regpid, regnum, idorder);
			});
	    });

		/* vital sign modal */
		$(document).off('click', 'a#ADDVITALSIGN').on('click', 'a#ADDVITALSIGN', function(){
			var ctn = $('<div class="modal-body">')
							.load(_PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&regpid='+_REGPID+'&from=observation&gcs=t', function(res, stat, xhr){});
			openModal(ctn, null, true);
			$('#myModal .modal-dialog').removeAttr('style');
			$('#myModal .modal-dialog').addClass('modal-xl');
		});

		/* input vital sign (tombol simpan) */
		$(document).off('click', '#inputTtv').on('click', '#inputTtv', function(){
			insertToPatientVitalSigns($('textarea[name=VITAL]'), true);
			var txt = $('textarea[name=VITAL]').text();
			$('#VITAL').editable('setValue',txt);
		});

		$(document).off('click', '#ADDTRANSFUSIDARAH').on('click', '#ADDTRANSFUSIDARAH', function ()
		{
			PatientObservation.getFormTransfusiDarah();
		});

		$(document).off('click', '#ADDCHKTRANSFUSIDARAH').on('click', '#ADDCHKTRANSFUSIDARAH', function ()
		{
			PatientObservation.getFormChkTransfusiDarah();
		});

		$(document).off('click', '#btnUpStat').on('click', '#btnUpStat', function(){
			var pid			= $(this).attr('data-pid'),
				regpid		= $(this).attr('data-regpid'),
				ctdid		= $(this).attr('data-idorder'),
				type_tab 	= $(this).attr('data-type_tab'),
				id			= pid+'_'+regpid+'_'+ctdid+'_'+type_tab;

			NewWindow("index.php?mod=authentifikasi&mode=admin&autgid=22&id="+id+"&description=editstatuschktransfusidarah_pid"+pid+"_regpid"+regpid+"_ctdid"+ctdid+"_type_tab"+type_tab, "ganti_status", 600, 500, "no");
		});

		$('#print_diagnosa_diet').on('click',function(){
			NewWindow('print.php?mod=print_patient_diagnosa_diet&cmd=patient_diagnosa_diet&is_print=t&regpid='+ $(this).data('regpid')+'&pid='+$(this).data('pid'), "print_diagnosa_diet", 800, 500, "yes");
		})
	},

	setVitalSignTab: function(){

		$.ajax({
			url: _PATH + '/modules/patient',
			data: {cmd: 'getDataVitalSigns', regpid:_REGPID, limit:1000, JWT: _JWT},
			dataType: 'JSON',
			success: function(d) {

				if ( d.success ) {

					for (i=0;i<=(d.data.length-1);i++)
					{
						d.data[i][0] = d.data[i]['tgl'];
						d.data[i][1] = d.data[i]['weight'];
						d.data[i][2] = d.data[i]['height'];
						d.data[i][3] = d.data[i]['bmi'];
						d.data[i][4] = d.data[i]['bp'];
						d.data[i][5] = d.data[i]['bp_diastolik'];
						d.data[i][6] = d.data[i]['rr'];
						d.data[i][7] = d.data[i]['pr'];
						d.data[i][8] = d.data[i]['temperature'];
            d.data[i][9] = d.data[i]['gcse'];
            d.data[i][10] = d.data[i]['gcsm'];
            d.data[i][11] = d.data[i]['gcsv'];
            d.data[i][12] = d.data[i]['gcs'];
            d.data[i][13] = d.data[i]['pain_level'];
            d.data[i][14] = d.data[i]['spo2']; // TID 129025
						d.data[i][15] = d.data[i]['entry_by'];
					}

					if ( ! $.fn.DataTable.isDataTable( '#tblVitalSign' ) ) {
						PatientObservation.setVitalSignDatatable(d.data);
					} else {
						$('#tblVitalSign').DataTable().clear().draw();
						$('#tblVitalSign').DataTable().rows.add(d.data);
						$('#tblVitalSign').DataTable().draw();
					}
				}
			}
		});
	},

	setVitalSignDatatable: function(data){
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#tblVitalSign').dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : false,
	         	"aaSorting" : [],
			// custom label search dengan glyphicon
			"oLanguage": {
			   "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#tblVitalSign'), breakpointDefinition);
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
        {defaultContent:''}, // TID 129025
				{defaultContent:''}
			],

			// set data
			"data": data,

			"columnDefs": [
				{
					
				}
			]
		});
	},

	getList: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordTransferPatient', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend	: function() {
							PatientObservation.openModalLoading(tplModalLoading);
						},

			complete	: function() {
							PatientObservation.closeModalLoading();
						},

			error		: function (req, stat, err)
						{
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'getList', { type: type, param: param });
								return false;
							}
							else
							{
								if ( ! $.fn.DataTable.isDataTable( '#tblTransferPatient' ) )
									PatientObservation.setDatatable(data, '#tblTransferPatient');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	updateDatatable: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordTransferPatient', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			dataType	: 'JSON',
			type 		: 'GET',

			success 	: function (data) {
							$('#tblTransferPatient').DataTable().clear().draw();
							$('#tblTransferPatient').DataTable().rows.add(data);
							$('#tblTransferPatient').DataTable().draw();
						},

			error 		: function (xhr, ajaxOptions, thrownError)
						{
							alert('Something wrong while updating data!');
							return false;
						},

			async		: false,
			cache		: false
		});
	},

	setDatatable: function (data, idname)
	{
		var datatableHelper			= undefined;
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
			"preDrawCallback" : function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper)
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
			},

			"rowCallback" : function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},

			"drawCallback" : function (oSettings) {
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
			],

			"columnDefs": [
				{
					"targets": [ 0 ],
					"visible": false
				},

				{
					"render": function ( data, type, row, meta ) {
			      		var arrAttr = row[0];
			      		var arr = arrAttr.split('|');

			      		tpl1 = $.parseHTML(tplView.innerHTML.trim());
			      		tpl1 = $(tpl1).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0]});

			      		tpl2 = $.parseHTML(tplDel.innerHTML.trim());
			      		tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0]});

			      		tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

			      		return tpl;
		      		},

		      		"targets": [3]
		      	},

		      	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 3] }
	      	]
		});
	},

	openModalLoading: function (tpl) {
	  	if ( tpl )
	  	{
	  		tpl = eval(tpl);

	  		// set modal content dari template
			$('#myModalLoading').find('.modal-content').html(tpl.innerHTML.trim());

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModalLoading').modal({backdrop: 'static', keyboard: false});

			// show modal
			$('#myModalLoading').modal('show');
	  	}
	  	else
	  	{
	  		alert('Template cannot be null');
	  		return false;
	  	}
	},

  	closeModalLoading: function() {
  		setTimeout(function()
  		{
			$('#myModalLoading').modal('hide');
			$("body.modal-open").removeAttr("style");
			$("body").removeClass("modal-open");
  		}, 333);

  		// init tooltip
		$('[rel=tooltip]').tooltip();
	},

	showBtnAdd: function ()
	{
		if ( _MDL == 'transferpatient-tab')
		{
			$('#DivAddTransferPatients').removeClass('hidden');
			$('#DivAddTransferPatients').addClass('pull-right');

			$('#DivAddVitalSign').removeClass('pull-right');
			$('#DivAddVitalSign').addClass('hidden');

			$('#DivAddTransfusiDarah').removeClass('pull-right');
			$('#DivAddTransfusiDarah').addClass('hidden');

			$('#DivAddChkTransfusiDarah').removeClass('pull-right');
			$('#DivAddChkTransfusiDarah').addClass('hidden');
		}
		else if ( _MDL == 'vitalsign-tab')
		{
			$('#DivAddTransferPatients').removeClass('pull-right');
			$('#DivAddTransferPatients').addClass('hidden');

			$('#DivAddVitalSign').removeClass('hidden');
			$('#DivAddVitalSign').addClass('pull-right');

			$('#DivAddTransfusiDarah').removeClass('pull-right');
			$('#DivAddTransfusiDarah').addClass('hidden');

			$('#DivAddChkTransfusiDarah').removeClass('pull-right');
			$('#DivAddChkTransfusiDarah').addClass('hidden');
		}
		else if ( _MDL == 'transfusidarah-tab')
		{
			$('#DivAddTransferPatients').removeClass('pull-right');
			$('#DivAddTransferPatients').addClass('hidden');

			$('#DivAddVitalSign').removeClass('pull-right');
			$('#DivAddVitalSign').addClass('hidden');

			$('#DivAddTransfusiDarah').removeClass('hidden');
			$('#DivAddTransfusiDarah').addClass('pull-right');

			$('#DivAddChkTransfusiDarah').removeClass('pull-right');
			$('#DivAddChkTransfusiDarah').addClass('hidden');
		}
		else if ( _MDL == 'chktransfusidarah-tab')
		{
			$('#DivAddTransferPatients').removeClass('pull-right');
			$('#DivAddTransferPatients').addClass('hidden');

			$('#DivAddVitalSign').removeClass('pull-right');
			$('#DivAddVitalSign').addClass('hidden');

			$('#DivAddTransfusiDarah').removeClass('pull-right');
			$('#DivAddTransfusiDarah').addClass('hidden');

			$('#DivAddChkTransfusiDarah').removeClass('hidden');
			$('#DivAddChkTransfusiDarah').addClass('pull-right');
		}
		else
		{
			$('#DivAddTransferPatients').removeClass('pull-right');
			$('#DivAddTransferPatients').addClass('hidden');

			$('#DivAddVitalSign').removeClass('pull-right');
			$('#DivAddVitalSign').addClass('hidden');

			$('#DivAddTransfusiDarah').removeClass('pull-right');
			$('#DivAddTransfusiDarah').addClass('hidden');

			$('#DivAddChkTransfusiDarah').removeClass('pull-right');
			$('#DivAddChkTransfusiDarah').addClass('hidden');
		}
	},

	getFormTransferPatients: function (orderid = '')
	{
		window.location.hash = '#m/patient/patient_observation/?cmd=form_dokumen_transfer_patients&pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&orderid='+orderid;
		window.location.reload();
	},

	delTP: function (Value, pid, regpid, regnum, orderid)
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiDelTransferPatient', pid: pid, regpid: regpid, regnum: regnum, orderid: orderid, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			error		: function (req, stat, err)
						{
							$.bigBox({
				  				title : 'failed',
				  				color : "#C46A69",
				  				icon : "fa fa-warning shake animated",
				  				timeout : 5000
			  				});
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'delTP', { pid: pid, regpid: regpid, regnum: regnum, orderid: orderid, JWT: _JWT });
								return false;
							}
							else
							{
								title = data.status;

								if ( data.status == 'discharge' )
								{
									content = 'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI PULANG / KELUAR';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'debug' )
								{
									content = 'DEBUG!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Dokumen Transfer Patient Berhasil Dihapus';
									color = "#739E73";
									icon = "fa fa-check";
								}
								else
								{
									content = 'Undefined!';
									color = "#C79121";
									icon = "fa fa-shield fadeInLeft animated";
								}

								$.bigBox({
									title : title,
									content : content,
									color : color,
									icon : icon,
									timeout : 3000
								});

								PatientObservation.updateDatatable('reload');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	getListTransfusiDarah: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordTransfusiDarah', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend	: function() {
							PatientObservation.openModalLoading(tplModalLoading);
						},

			complete	: function() {
							PatientObservation.closeModalLoading();
						},

			error		: function (req, stat, err)
						{
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'getListTransfusiDarah', { type: type, param: param });
								return false;
							}
							else
							{
								if ( ! $.fn.DataTable.isDataTable( '#tblTransfusiDarah' ) )
									PatientObservation.setDataTableTransfusiDarah(data, '#tblTransfusiDarah');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	setDataTableTransfusiDarah: function (data, idname)
	{
		var datatableHelper			= undefined;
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
			"preDrawCallback" : function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper)
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
			},

			"rowCallback" : function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},

			"drawCallback" : function (oSettings) {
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
			],

			"columnDefs": [
				{
					"targets": [ 0 ],
					"visible": false
				},

				{
					"render": function ( data, type, row, meta ) {
			      		var arr 		= row[0].split('|'),
			      			mtdid 		= arr[0],
							pid 		= arr[1],
							regnum 		= arr[2],
							regpid 		= arr[3],
							is_final	= arr[4];

			      		tpl1 = $.parseHTML(tplView.innerHTML.trim());
			      		tpl1 = $(tpl1).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': mtdid, 'data-type_tab': 'TransfusiDarah'});

			      		tpl2 = $.parseHTML(tplDel.innerHTML.trim());
			      		tpl2 = $(tpl2).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': mtdid, 'data-type_tab': 'TransfusiDarah'});

			      		tpl3 = $.parseHTML(tplBtnUpStat.innerHTML.trim());
						tpl3 = $(tpl3).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': mtdid, 'data-type_tab': 'TransfusiDarah'});

						if (is_final == 't')
							tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;
						else
							tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

			      		return tpl;
		      		},

		      		"targets": [5]
		      	},

		      	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 4, 5] }
	      	]
		});
	},

	updateDatatableTransfusiDarah: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordTransfusiDarah', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			dataType	: 'JSON',
			type 		: 'GET',

			success 	: function (data) {
							$('#tblTransfusiDarah').DataTable().clear().draw();
							$('#tblTransfusiDarah').DataTable().rows.add(data);
							$('#tblTransfusiDarah').DataTable().draw();
						},

			error 		: function (xhr, ajaxOptions, thrownError)
						{
							alert('Something wrong while updating data!');
							return false;
						},

			async		: false,
			cache		: false
		});
	},

	getFormTransfusiDarah: function (mtdid = '')
	{
		window.location.hash = '#m/patient/patient_observation/?cmd=form_transfusi_darah&pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&mtdid='+mtdid;
		window.location.reload();
	},

	delTransfusiDarah: function (notes, pid, regpid, regnum, mtdid)
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiDelTransfusiDarah', pid: pid, regpid: regpid, regnum: regnum, mtdid: mtdid, notes: notes, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			error		: function (req, stat, err)
						{
							$.bigBox({
				  				title : 'failed',
				  				color : "#C46A69",
				  				icon : "fa fa-warning shake animated",
				  				timeout : 5000
			  				});
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'delTransfusiDarah', { pid: pid, regpid: regpid, regnum: regnum, mtdid: mtdid, notes: notes, JWT: _JWT });
								return false;
							}
							else
							{
								title = data.status;

								if ( data.status == 'discharge' )
								{
									content = 'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI PULANG / KELUAR';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'debug' )
								{
									content = 'DEBUG!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Dokumen Transfusi Darah Berhasil Dihapus';
									color = "#739E73";
									icon = "fa fa-check";
								}
								else
								{
									content = 'Undefined!';
									color = "#C79121";
									icon = "fa fa-shield fadeInLeft animated";
								}

								$.bigBox({
									title : title,
									content : content,
									color : color,
									icon : icon,
									timeout : 3000
								});

								PatientObservation.updateDatatableTransfusiDarah('reload');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	UpdateStatusTransfusiDarah: function (id, msg)
	{
		var datasplit	= id.split("_"),
			pid 		= datasplit[0],
			regpid 		= datasplit[1];
			mtdid 		= datasplit[2],

		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiUpdateStatusTransfusiDarah', JWT: _JWT, pid: pid, regpid: regpid, mtdid: mtdid, note: msg },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							return false;
						},

			success		: function (data, text) {
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'UpdateStatusTransfusiDarah', { JWT: _JWT, pid: pid, regpid: regpid, mtdid: mtdid, note: msg });
								return false;
							}
							else
							{
								title = data.title;
								content = data.msg;

								if (data.success)
								{
									PatientObservation.updateDatatableTransfusiDarah('reload');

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

	getListChkTransfusiDarah: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordChkTransfusiDarah', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend	: function() {
							PatientObservation.openModalLoading(tplModalLoading);
						},

			complete	: function() {
							PatientObservation.closeModalLoading();
						},

			error		: function (req, stat, err)
						{
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'getListChkTransfusiDarah', { type: type, param: param });
								return false;
							}
							else
							{
								if ( ! $.fn.DataTable.isDataTable( '#tblChkTransfusiDarah' ) )
									PatientObservation.setDataTableChkTransfusiDarah(data, '#tblChkTransfusiDarah');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	setDataTableChkTransfusiDarah: function (data, idname)
	{
		var datatableHelper			= undefined;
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
			"preDrawCallback" : function () {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper)
					datatableHelper = new ResponsiveDatatablesHelper($(idname), breakpointDefinition);
			},

			"rowCallback" : function (nRow) {
				datatableHelper.createExpandIcon(nRow);
			},

			"drawCallback" : function (oSettings) {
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
			],

			"columnDefs": [
				{
					"targets": [ 0 ],
					"visible": false
				},

				{
					"render": function ( data, type, row, meta ) {
			      		var arr 		= row[0].split('|'),
			      			ctdid 		= arr[0],
							pid 		= arr[1],
							regnum 		= arr[2],
							regpid 		= arr[3],
							is_final	= arr[4];

			      		tpl1 = $.parseHTML(tplView.innerHTML.trim());
			      		tpl1 = $(tpl1).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ctdid, 'data-type_tab': 'ChkTransfusiDarah'});

			      		tpl2 = $.parseHTML(tplDel.innerHTML.trim());
			      		tpl2 = $(tpl2).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ctdid, 'data-type_tab': 'ChkTransfusiDarah'});

			      		tpl3 = $.parseHTML(tplBtnUpStat.innerHTML.trim());
						tpl3 = $(tpl3).attr({'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ctdid, 'data-type_tab': 'ChkTransfusiDarah'});

			      		if (is_final == 't')
							tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;
						else
							tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

			      		return tpl;
		      		},

		      		"targets": [4]
		      	},

		      	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 3, 4] }
	      	]
		});
	},

	updateDatatableChkTransfusiDarah: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiGetRecordChkTransfusiDarah', pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			dataType	: 'JSON',
			type 		: 'GET',

			success 	: function (data) {
							$('#tblChkTransfusiDarah').DataTable().clear().draw();
							$('#tblChkTransfusiDarah').DataTable().rows.add(data);
							$('#tblChkTransfusiDarah').DataTable().draw();
						},

			error 		: function (xhr, ajaxOptions, thrownError)
						{
							alert('Something wrong while updating data!');
							return false;
						},

			async		: false,
			cache		: false
		});
	},

	getFormChkTransfusiDarah: function (ctdid = '')
	{
		window.location.hash = '#m/patient/patient_observation/?cmd=form_checklist_transfusi_darah&pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&ctdid='+ctdid;
		window.location.reload();
	},

	delChkTransfusiDarah: function (notes, pid, regpid, regnum, ctdid)
	{
		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiDelChkTransfusiDarah', pid: pid, regpid: regpid, regnum: regnum, ctdid: ctdid, notes: notes, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			error		: function (req, stat, err)
						{
							$.bigBox({
				  				title : 'failed',
				  				color : "#C46A69",
				  				icon : "fa fa-warning shake animated",
				  				timeout : 5000
			  				});
						},

			success		: function (data, text)
						{
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'delChkTransfusiDarah', { pid: pid, regpid: regpid, regnum: regnum, ctdid: ctdid, notes: notes, JWT: _JWT });
								return false;
							}
							else
							{
								title = data.status;

								if ( data.status == 'discharge' )
								{
									content = 'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI PULANG / KELUAR';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'debug' )
								{
									content = 'DEBUG!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Dokumen Checklist Transfusi Darah Berhasil Dihapus';
									color = "#739E73";
									icon = "fa fa-check";
								}
								else
								{
									content = 'Undefined!';
									color = "#C79121";
									icon = "fa fa-shield fadeInLeft animated";
								}

								$.bigBox({
									title : title,
									content : content,
									color : color,
									icon : icon,
									timeout : 3000
								});

								PatientObservation.updateDatatableChkTransfusiDarah('reload');
							}
						},

			async 		: false,
			cache		: false
		});
	},

	UpdateStatusChkTransfusiDarah: function (id, msg)
	{
		var datasplit	= id.split("_"),
			pid 		= datasplit[0],
			regpid 		= datasplit[1];
			ctdid 		= datasplit[2],

		$.ajax({
			url			: _PATH+'/modules/patient/patient_observation',
			data 		: { cmd: 'apiUpdateStatusChkTransfusiDarah', JWT: _JWT, pid: pid, regpid: regpid, ctdid: ctdid, note: msg },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							return false;
						},

			success		: function (data, text) {
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientObservation', 'UpdateStatusChkTransfusiDarah', { JWT: _JWT, pid: pid, regpid: regpid, ctdid: ctdid, note: msg });
								return false;
							}
							else
							{
								title = data.title;
								content = data.msg;

								if (data.success)
								{
									PatientObservation.updateDatatableChkTransfusiDarah('reload');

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
};

$(document).ready(function () {
	PatientObservation.init();
});

function SetActiveTr(id)
{
	// cek dulu
	var cek = $('tr[idtr="'+id+'"]');
	if(cek.attr('status') == 'saved')
	{
		alert('Tidak bisa di edit');
		return false;
	}
	var trac = $('#TRACTIVE').val();

	$('tr[idtr="' + trac + '"]').css('border', '');

	$('#TRACTIVE').val(id)

	$('tr[idtr="' + id + '"]').css('border', '2px solid #80ccff');
	
}

function AddValue(val)
{
	var id = $('#TRACTIVE').val();
	$('#skala_'+id).val(val)
}

function updateInput (tipe, ish)
{
	document.getElementById(tipe).value = ish;

	/*
	if (tipe == 'a') {
		document.getElementById("a").value = ish;
	}
	if (tipe == 'b') {
		document.getElementById("b").value = ish;
	}
	if (tipe == 'c') {
		document.getElementById("c").value = ish;
	}
	if (tipe == 'dd') {
		document.getElementById("dd").value = ish;
	}
	if (tipe == 'e') {
		document.getElementById("e").value = ish;
	}
	*/
}

function set_val (id, msg)
{
	var datasplit	= id.split("_"),
		pid 		= datasplit[0],
		regpid 		= datasplit[1];
		ctdid 		= datasplit[2],
		type_tab	= datasplit[3];

		if (type_tab == 'TransfusiDarah') PatientObservation.UpdateStatusTransfusiDarah(id, msg);
		else if (type_tab == 'ChkTransfusiDarah') PatientObservation.UpdateStatusChkTransfusiDarah(id, msg);
}
