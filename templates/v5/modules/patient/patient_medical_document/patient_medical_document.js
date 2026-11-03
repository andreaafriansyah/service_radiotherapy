var PatientDocs = {
	datatableHelper			: undefined,
	datatableFixedColumn 	: undefined,
	datatableColReorder 	: undefined,
	datatableTabletools 	: undefined,

	breakpointDefinition: {
		tablet : 1024,
		phone : 480
	},

	configs: {
		count_data: 10,
	},

	init: function() {
		this.initTemplates();

		this.getData();

		this.initEvent();
	},

	initTemplates: function() {
		var tplModalAdd, tplBtnChooseDoc, tplBtnViewDoc, tplBtnPrnDoc, tplBtnPdfDoc, tplBtnDelDoc, tplBtnUpStat, tplBtnVerifDPJP;
	},

	initEvent: function() {
		// init tooltip
		$('[rel=tooltip]').tooltip();

		$(document).off('click', '#ORDER').on('click', '#ORDER', function() {
			openModal('tplModalAdd');

			PatientDocs.getData2();
		});

		$(document).off('click', '#myhist').on('click', '#myhist', function() {

    var w = window.parent.screen.width;
    var h = window.parent.screen.height;
    var jendela = window.open("", "jendela", "menubar=no, resizable=yes, scrollbars=yes, width=" + (w - 115) + ", height=" + (h - 160));
    jendela.location.replace('templates/v5/modules/patient/patient_medical_document/?cmd=historyAskepForm&pid=' + _PID + '&regpid='+ _REGPID);
    jendela.moveTo(0, 0);

    if (parseInt(navigator.appVersion) >= 4) jendela.window.focus();

		
		});

		$(document).off('click', '#mydokumen').on('click', '#mydokumen', function() {
		    var w = window.parent.screen.width;
		    var h = window.parent.screen.height;
		    var jendela = window.open("", "jendela", "menubar=no, resizable=yes, scrollbars=yes, width=" + (w - 115) + ", height=" + (h - 160));
		    jendela.location.replace('templates/v5/modules/patient/patient_medical_document/?cmd=dokumen_askep&pid=' + _PID + '&regpid='+ _REGPID);
		    jendela.moveTo(0, 0);

		    if (parseInt(navigator.appVersion) >= 4) jendela.window.focus();		
		});


		$(document).off('click', '#btnChoo').on('click', '#btnChoo', function(){
			var url = $(this).attr('data-url'),
				is_scan = $(this).attr('data-scan'),
				is_old_templates = $(this).attr('data-old_templates');

			PatientDocs.getLinkDocument(is_scan, is_old_templates, url);
		});

		$(document).off('click', '#btnViewDoc').on('click', '#btnViewDoc', function(){
			var url = $(this).attr('data-url'),
				is_scan = $(this).attr('data-scan'),
				is_old_templates = $(this).attr('data-old_templates');

			PatientDocs.getLinkDocument(is_scan, is_old_templates, url);
		});

		$(document).off('click', '#btnPrnDoc').on('click', '#btnPrnDoc', function(){
			var url = $(this).attr('data-url'),
				is_scan = $(this).attr('data-scan'),
				is_old_templates = $(this).attr('data-old_templates');

			PatientDocs.prnDocument(is_scan, is_old_templates, url);
		});

		$(document).off('click', '#btnPdfDoc').on('click', '#btnPdfDoc', function(){
			var url = $(this).attr('data-url'),
				is_upload = $(this).attr('data-upload'),
				is_scan = $(this).attr('data-scan'),
				is_old_templates = $(this).attr('data-old_templates');

			PatientDocs.getLinkDocument(is_scan, is_old_templates, url, is_upload);
		});

		$(document).off('click', '#btnUpStat').on('click', '#btnUpStat', function(){
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				alid = $(this).attr('data-alid'),
				adlid = $(this).attr('data-adlid');
				id = regpid+'_'+pid+'_'+alid+'_'+adlid;

			NewWindow("index.php?mod=authentifikasi&mode=admin&autgid=20&id="+id+"&description=editstatusdokumen_regpid"+regpid+"_pid"+pid+"_alid"+alid+"_adlid"+adlid, "ganti_status", 600, 500, "no");
		});

		$(document).off('click', '#btnDelDoc').on('click', '#btnDelDoc', function(){
			var pid = $(this).attr('data-pid'),
				regpid = $(this).attr('data-regpid'),
				regnum = $(this).attr('data-regnum'),
				alid = $(this).attr('data-alid'),
				adlid = $(this).attr('data-adlid');

			$.SmartMessageBox({
				title 		: "Hapus Dokumen ?",
				content 	: "Alasan Hapus Dokumen...",
				buttons 	: "[Tidak][Ya]",
				input 		: "text",
				inputValue 	: "",
				placeholder	: "Isi Alasan"
			}, function (ButtonPress, Value)
			{
				if (ButtonPress == "Tidak") return 0;
	
				delete_note = Value;

				PatientDocs.delDocument(pid, regpid, regnum, alid, adlid, delete_note);
			});
		});

		$(document).off('click', '#back').on('click', '#back', function(){
			loadURL('#' + _AURL[1], $('div[id=content]'));
		});
	},

	getData: function() {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medical_document',
			data 		: { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: _PID, regpid: _REGPID, regnum: _REGNUM },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text) { // expired JWT
							if ( data.status == 'expired' ) {
								getToken(_JWT, 'PatientDocs', 'getData', {});
								return false;
							}
							else
							{
								if ( ! $.fn.DataTable.isDataTable( '#tblPatientDocs' ) )
									PatientDocs.setDatatable(data);
							}
						},

      		async   : false,
      		cache   : false
		});
	},

	setDatatable: function (data) {
		var groupColumn = 5; // add cv 0102020, yang akan di group kolom Provider yaitu kolom ke 4 (kolom di hitung dari 0, cek patient_medical_document.html nya)

		$('#tblPatientDocs').dataTable({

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
					this.datatableHelper = new ResponsiveDatatablesHelper($('#tblPatientDocs'), this.breakpointDefinition);
				}
			},

			"rowCallback" : function(nRow) {
				this.datatableHelper.createExpandIcon(nRow);
			},

			"drawCallback" : function(oSettings) {
				this.datatableHelper.respond();

				// B : add cv 01102020, custom row grouping datatable
					// var api = this.api();
					// var rows = api.rows( {page:'current'} ).nodes();
					// var last=null;

					// api.column(groupColumn, {page:'current'} ).data().each( function ( group, i ) {
					// if ( last !== group ) {
					// $(rows).eq( i ).before(
					// '<tr class="group"><td colspan="10">'+group+'</td></tr>'
					// );

					// last = group;
					// }
					// } );
				// E : add cv 01102020, custom row grouping datatable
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
					 	var arr = row[5].split('|');
			            var adlid = arr[0];
			            var butuh_verif = arr[1];
			            var is_verif = arr[2];
			            var user_login = arr[3];
			            var dpjp = arr[4];

			            //alert(is_verif);

			            if(butuh_verif == 't' && is_verif != 't' && user_login == dpjp ){

			              tpl1 = $.parseHTML(tplBtnVerifDPJP.innerHTML.trim());
			              tpl1 = $(tpl1).attr({'data-adlid': adlid});
			              tpl = tpl1[0].outerHTML ;

			            }else if(butuh_verif == 't' && is_verif != 't' && user_login != dpjp ){
			              tpl  = " Menunggu Verifikasi ";
			            }else if (is_verif == 't'){
			              tpl  = " Sudah Verifikasi ";
			            }else{  
			              tpl = " - ";
			            }

			            return tpl;

					},

					"targets": [5]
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
						var is_upload = arr[6];
						var link = arr[7];
						var link_prn = arr[8];
						var is_form_builder = arr[9];
						var file_loc = arr[10];
						var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
						var is_old_templates = arr[11];
						var is_final = arr[12];

						if (is_upload == 't') {
							var url_prn = `#m/patient/patient_medical_document/?cmd=viewAskepPdf&pid=${pid}&regpid=${regpid}&regnum=${regnum}&adlid=${adlid}`;
						} else if (is_form_builder == 't' || is_scan == 't') {
							var url_prn = file_loc;
						} else {
							var url_prn = link_prn+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid+'&adlid='+adlid;
            }

						tpl1 = $.parseHTML(tplBtnViewDoc.innerHTML.trim());
						tpl1 = $(tpl1).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-scan': is_scan, 'data-url': url, 'data-old_templates': is_old_templates});

						tpl2 = $.parseHTML(tplBtnPrnDoc.innerHTML.trim());
						tpl2 = $(tpl2).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-url': url_prn});

						tpl3 = $.parseHTML(tplBtnDelDoc.innerHTML.trim());
						tpl3 = $(tpl3).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

						tpl4 = $.parseHTML(tplBtnUpStat.innerHTML.trim());
						tpl4 = $(tpl4).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid});

						tpl5 = $.parseHTML(tplBtnPdfDoc.innerHTML.trim());
						tpl5 = $(tpl5).attr({'data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-adlid': adlid, 'data-upload': is_upload, 'data-url': url_prn })

						//console.log(arr[6] + ' => ' + url);

						if (is_upload == 't') 
						{
							if (is_final == 't')
								tpl =  tpl5[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
							else
								tpl = tpl5[0].outerHTML + tpl3[0].outerHTML;
						} 
						else if (is_scan == 'f' && is_form_builder == 'f')
						{
							if (is_final == 't')
								tpl = tpl1[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
							else
								tpl = tpl1[0].outerHTML + tpl3[0].outerHTML;
						}
						else if (is_scan == 't' || is_form_builder == 't')
						{
							if (is_final == 't')
								tpl = tpl2[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
							else
								tpl = tpl2[0].outerHTML + tpl3[0].outerHTML;
						}
						else
						{
							if (is_final == 't')
								tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl4[0].outerHTML + tpl3[0].outerHTML;
							else
								tpl = tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;
						}
						

						return tpl;
					},

					"targets": [7]
	      		},

	      		// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 3, 4, 5, 6] }
	    	]
		});
	},

	// BEGIN: Untuk Menampilkan List Dokumen Pasien ALL
	getData2: function () {
		$.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiGetGroupProvider',
	    function (data)
	    {
	          console.log(data);
	            var items = [];
	            items.push( "<li class='nav-item active'><a href='#tab-table1' data-toggle='tab' class='nav-link active' id='tab_ri' data-id='' data-name='group_provider' data-var=''>ALL</a></li>" );
	                    $.each( data, function( key, val ) {
	                          console.log('push',key,val.apgname);
	                          items.push( "<li class='nav-item'><a href='#tab-table1' data-toggle='tab' class='nav-link' id='tab_ri' data-id='" + val.apgid + "' data-name='group_provider' data-var='" + val.apgname + "'>" + val.apgname + "</a></li>" );
	                    });

	                    $( "<ul/>", {
	                      "class": "nav nav-tabs",
	                      html: items.join( "" )
	                    }).appendTo( "#tabsgroup" );
	    }, 'json'
  	);

		$.ajax({
			url			: _PATH+'/modules/patient/patient_medical_document',
			data 		: { cmd: 'apiGetDocs', JWT: _JWT, pid: _PID, regpid: _REGPID, regnum: _REGNUM, provider: _MYPID },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							alert('Something wrong while retrieving data');
							return false;
						},

			success	: function (data, text) { // expired JWT
						if ( data.status == 'expired' ) {
							getToken(_JWT, 'PatientDocs', 'getData2',{});
							return false;
						}
						else
						{
							if ( ! $.fn.DataTable.isDataTable( '#tblDocs' ) )
								PatientDocs.setDatatable2(data);
						}
					},

      		async   : false,
      		cache   : false
		});
	},

	setDatatable2: function (data) {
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
				// B : add cv 290421, hide col 9 [apgid]
				{
				  "targets": [9],
				  "visible": false
				},
				{
				  "targets": [3],
				  "visible": false
				},
				// E : add cv 290421, hide col 9 [apgid]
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
						var totalUsed = row[11];
						
						var url = link+'&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&alid='+alid;

						tpl = $.parseHTML(tplBtnChooseDoc.innerHTML.trim());
						if(totalUsed != null) tpl = $(tpl).append(` <b>${totalUsed}</b>`);
						tpl = $(tpl).attr({'tabs': 'document','data-regnum': regnum, 'data-pid': pid, 'data-regpid': regpid, 'data-alid': alid, 'data-scan': is_scan, 'data-old_templates': is_old_templates, 'data-url':url});

						return tpl[0].outerHTML;
					},

					"targets": [8]
	      		},

	      		// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 4, 5, 6, 7] },
	      		{
	      	targets: [10],
			visible: false,
	      },
	    	]
		});

		// B : add cv 30092020 custom dropdown combobox
		var table = $('#tblDocs').DataTable();
		$("#dropdown").each( function ( i ) {
		var select = $('<select class="form-control input-sm"><option value="" >Show All</option></select>')
		  .appendTo( $(this).empty() )
		  .on( 'change', function () {
		      table.column( 6 )
		          .search( $(this).val() )
		          .draw();
		  } );

		table.column( 6 ).data().unique().sort().each( function ( d, j ) {
		  select.append( '<option value="'+d+'">'+d+'</option>' )
		} );
		} );
		// E : add cv 30092020 custom dropdown combobox

		// B : add cv 290421 multitabs Group Provider
		var tableTabs = $('#tblDocs').DataTable();

		$(document).off('click', '.nav-link').on('click', '.nav-link', function ()
		{
		var name    = $(this).attr('data-name'),
		id      = $(this).attr('data-id'),
		val     = $(this).attr('data-var');
		console.log('xxx : '+name,id,val);
		table.column( 9 )// apgid ada di col 9, bisa di ubah sesuai col di datatable nya aja
		.search( val )
		.draw();
		});
		// E : add cv 290421 multitabs Group Provider
	},
	// END: Untuk Menampilkan List Dokumen Pasien ALL

	getLinkDocument: function (is_scan, is_old_templates, url, is_upload=false) {
		console.log(is_scan + ' == t || ' + is_old_templates + ' == f');
		if (is_scan == 't' || is_old_templates == 'f' || is_upload == 't')
		{
			//console.log(url + ' ==> ' + is_old_templates);return false;
			window.location.hash = url;
			window.location.reload();
			// loadURL(url, $('div[id=content]'));
		}
		else
		{
			//console.log('ASUP'); return false;
			closeModal();
			// $('.listDocs').html('<iframe frameborder="0" style="width: 100%; height: 900px;" src="'+url+'" />');
			loadURL(url, $('div.listDocs'));
		}
	},

	updateData: function (param = '') {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medical_document',
			data 		: { cmd: 'apiGetPatientDocs', JWT: _JWT, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							alert('Something wrong while updating data');
							return false;
						},

			success		: function (data) {
							$('#tblPatientDocs').DataTable().clear().draw();
							$('#tblPatientDocs').DataTable().rows.add(data);
							$('#tblPatientDocs').DataTable().draw();
						},

      		async   : false,
      		cache   : false
		});
	},

	delDocument: function (pid, regpid, regnum, alid, adlid, note) {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medical_document',
			data 		: { cmd: 'apiDeleteDocument', JWT: _JWT, pid: pid, regpid: regpid, regnum: regnum, alid: alid, adlid: adlid, note: note },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							return false;
						},

			success		: function (data, text) {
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

	prnDocument: function (is_scan, is_old_templates, Url) {
    //console.log(is_scan);
    //console.log(is_old_templates);
    if (Url.indexOf('viewAskepForm') !== -1) {
      //loadURL(Url,$('div.listDocs'));
      location.href = "index5.php#"+Url;
      return;
    }
    //console.log(Url);
		w = window.parent.screen.width;
		h = window.parent.screen.height;
		jendela = window.open("", "jendela", "menubar=no, resizable=yes, scrollbars=yes, width=" + (w - 15) + ", height=" + (h - 60));
		jendela.location.replace(Url);
		jendela.moveTo(0, 0);

		if (parseInt(navigator.appVersion) >= 4) jendela.window.focus();
	},

	UpdateStatusDocument: function (id, msg)
	{
		var datasplit	= id.split("_"),
			regpid 		= datasplit[0];
			pid 		= datasplit[1],
			alid 		= datasplit[2],
			adlid 		= datasplit[3],

		$.ajax({
			url			: _PATH+'/modules/patient/patient_medical_document',
			data 		: { cmd: 'apiUpdateStatusDocument', JWT: _JWT, pid: pid, regpid: regpid, alid: alid, adlid: adlid, note: msg },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType	: 'JSON',

			error		: function (req, stat, err) {
							return false;
						},

			success		: function (data, text) {
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'PatientDocs', 'UpdateStatusDocument', { pid: pid, regpid: regpid, alid: alid, adlid: adlid, note: msg });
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
};

$(document).ready(function() {
	PatientDocs.init();
});


function set_val (id, msg)
{
	PatientDocs.UpdateStatusDocument(id, msg);
}
