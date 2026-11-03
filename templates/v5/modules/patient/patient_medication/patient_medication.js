drawBreadCrumb(["Medication"]);

var Medication = {

	dtBill: undefined,

	dtNotBill: undefined,

	dtGasMedis: undefined,

	dtReuse: undefined,

	dtHistoryMed: undefined,

	configs: {
		count_data: 10,
	},

	init: function() {
		this.templateList();

		$('#idNotBill ul.class_toggle').css('display','none');

		this.initEvent();

		if ( _MDL ) {
			if ( _ISBACK == 'true' )
				$('#myTab1 #tab'+_MDL+' a').trigger('click');
			else
				this.getList(_MDL);
		}

		this.showBtnAdd();
	},

	templateList: function() {
		// MODAL TEMPLATE
		var tplModalLoading;

		// icons
		var tplView, tplDel;
	},

	initEvent: function() {
		// tab click
		$('#myTab1 a').off('click').on('click', function() {
			var id = $(this).attr('data-id');
			_MDL = id;

			// if (id == 'RE' && $.inArray(_CURRENT_DEPT_NR, [18, 81]) == -1) $('#ADDNEW').hide();
			// else $('#ADDNEW').show();

        if (id == 'MC') {
        //location.href = 'index5.php#m/patient/patient_medication/medication_chart/?pid='+_PID+'&regpid='+_REGPID;
				popFullScreen('index5.php?mod=v5_only#m/patient/patient_medication/medication_chart/?pid='+_PID+'&regpid='+_REGPID);
      } else if ( id == 'DD' || id == 'NDD' || id == 'RE') {
      	if ( _interval ) { clearInterval(_interval); }
      } else if ( id == 'MCNew' ) {
		let is_v6 = $("#is_v6").val()
		if(is_v6 === 't'){
			$("#idMC").html('<iframe src="'+'index5.php?mod=v5_only#m/patient/patient_medication/medication_chart_new/?pid='+_PID+'&regpid='+_REGPID+'&iframe=v6&" style="width:1550px; height:1300px;border:none;"></iframe>')
		}else{
			popFullScreen('index5.php?mod=v5_only#m/patient/patient_medication/medication_chart_new/?pid='+_PID+'&regpid='+_REGPID);
		}
      } else {
      	Medication.getList(id);
      }
		});

		// Add event listener for opening and closing details
	  $(document).off('click', 'td.details-control').on('click', 'td.details-control', function() {
	    var idtab = $(this).attr('data-idtab');

    	if (idtab == 'Bill') var calltd = Medication.dtBill.DataTable();
    	else if (idtab == 'NotBill') var calltd = Medication.dtNotBill.DataTable();
		else if (idtab == 'GasMedis') var calltd = Medication.dtGasMedis.DataTable();
		else if (idtab == 'Reuse') var calltd = Medication.dtReuse.DataTable();

    	var tr = $(this).closest('tr');
    	var row = calltd.row( tr );

			if ( row.child.isShown() )
			{
      	// This row is already open - close it
      	row.child.hide();
      	tr.removeClass('shown');
    	}
    	else
    	{
      	// Open this row
      	row.child( Medication.formatDetail(row.data(), idtab) ).show();
      	tr.addClass('shown');
    	}
	  });

	  $(document).off('click', '#ADDNEW').on('click', '#ADDNEW', function() {
	    Medication.ViewDetail('');
		});

		$(document).off('click', 'a#ViewMed').on('click', 'a#ViewMed', function(){
			var idorder = $(this).attr('data-idorder');

			Medication.ViewDetail(idorder);
		});

    $(document).off('click', 'a#DelMed').on('click', 'a#DelMed', function(){
    	var typetab = $(this).attr('data-typetab'),
					pid = $(this).attr('data-pid'),
	        regpid = $(this).attr('data-regpid'),
	        regnum = $(this).attr('data-regnum'),
	        idorder = $(this).attr('data-idorder');

    	$.SmartMessageBox({
				title : "Hapus Resep ?",
				content : "Alasan Hapus Resep...",
				buttons : "[Tidak][Ya]",
				input : "text",
				inputValue : "",
				placeholder : "Isi Alasan"
			}, function (ButtonPress, Value) {
				if (ButtonPress == "Tidak") return 0;
	
				Medication.delResep(Value, typetab, pid, regpid, regnum, idorder);
			});
    });
	},

	getList: function (type, param = '') {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medication',
			data 		: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend	: function() {
							Medication.openModalLoading(tplModalLoading);
						},

			complete	: function() {
							Medication.closeModalLoading();
						},

			error		: function (req, stat, err) {
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text) {
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'Medication', 'getList', { type: type, param: param });
								return false;
							}
							else
							{
								if (type == 'Bill')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblBill' ) )
										Medication.setDatatableMed(data, type, '#tblBill');
								}
								else if (type == 'NotBill')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblNotBill' ) )
										Medication.setDatatableMed(data, type, '#tblNotBill');
								}
								else if (type == 'HistoryMed')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblHistoryMed' ) )
										Medication.setDatatableMed(data, type, '#tblHistoryMed');
								}
								else if (type == 'GasMedis')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblGasMedis' ) )
										Medication.setDatatableMed(data, type, '#tblGasMedis');
								}
								else if (type == 'Reuse')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblReuse' ) )
										Medication.setDatatableMed(data, type, '#tblReuse');
								}
							}
						},

			async 		: false,
			cache		: false
		});
	},

	updateDatatable: function (type, param = '') {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medication',
			data 		: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			dataType	: 'JSON',
			type 		: 'GET',

			beforeSend	: function () {
							//Medication.openModalLoading(tplModalLoading);
						},

			complete	: function () {
							//Medication.closeModalLoading();
						},

			success 	: function (data) {
							$('#tbl'+type).DataTable().clear().draw();
							$('#tbl'+type).DataTable().rows.add(data);
							$('#tbl'+type).DataTable().draw();
						},

			error 		: function (xhr, ajaxOptions, thrownError) {
							alert('Something wrong while updating data!');
							return false;
						},

			async		: false,
			cache		: false
		});
	},

  setDatatableMed: function (data, typetab, idname)
  {
    var datatableHelper     = undefined;
    var datatableFixedColumn  = undefined;
    var datatableColReorder   = undefined;
    var datatableTabletools   = undefined;

    var breakpointDefinition = {
      tablet : 1024,
      phone : 480
    };

    if (typetab == 'Bill')
    {
      	Medication.dtBill = $(idname).dataTable({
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

          {
            className: 'details-control',
            orderable: false,
            defaultContent: ''
          },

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
            "targets": [ 0 ],
            "visible": false
          },

              {
                "targets": [ 1 ],
                "createdCell":  function (td, cellData, rowData, row, col) {
                  $(td).attr('data-idtab', typetab);
                }
              },

              {
                "render": function ( data, type, row, meta ) {
                  var status = '';

                  if (data == 'f') return 'Ditagihkan';
                  else return 'Tidak ditagihkan';
                },

                "targets": [6]
              },

          {
            "render": function ( data, type, row, meta ) {
                  var arrAttr = row[0];
                  var arr = arrAttr.split('|');

                  tpl1 = $.parseHTML(tplView.innerHTML.trim());
                  tpl1 = $(tpl1).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

                  tpl2 = $.parseHTML(tplDel.innerHTML.trim());
                  tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

                  tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

                  return tpl;
                },

                "targets": [8]
              }
            ],
      });
    }else if (typetab == 'HistoryMed'){
      Medication.dtHistoryMed = $(idname).dataTable({
        // custom tampilan datatable toolbar dengan menggunan class bootstrap
        "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

        // set autowidth
        "autoWidth" : true,

        // set ordering false
        "ordering" : false,

        // set paging false
        "paging" : false,

        // custom label search dengan glyphicon
        "oLanguage": {
            "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>',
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
          { defaultContent: '' },
          { defaultContent: '' },
          { defaultContent: '' },
          { defaultContent: '' },
          { defaultContent: '' },
          { defaultContent: '', className: 'dt-center' },
          { defaultContent: '', className: 'dt-center' },
          { defaultContent: '', },
          { defaultContent: '', },
        ],

        "columnDefs": [
					{
						"targets": [ 0, 1, 2, 3 ],
						"visible": false,
						"searchable": true,
					},
				],
      });
			debugger;
		}else if (typetab == 'GasMedis'){
      		Medication.dtGasMedis = $(idname).dataTable({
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

				{
					className: 'details-control',
					orderable: false,
					defaultContent: ''
				},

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
					"targets": [ 0 ],
					"visible": false
				},

					{
						"targets": [ 1 ],
						"createdCell":  function (td, cellData, rowData, row, col) {
						$(td).attr('data-idtab', typetab);
						}
					},

					{
						"render": function ( data, type, row, meta ) {
							var status = '';
							return 'Ditagihkan';
						},
						"targets": [6]
					},

				{
					"render": function ( data, type, row, meta ) {
						var arrAttr = row[0];
						var arr = arrAttr.split('|');

						tpl1 = $.parseHTML(tplView.innerHTML.trim());
						tpl1 = $(tpl1).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

						tpl2 = $.parseHTML(tplDel.innerHTML.trim());
						tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

						tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

						return tpl;
						},

						"targets": [8]
					}
					],
			});
		}else if (typetab == 'Reuse'){
      		Medication.dtReuse = $(idname).dataTable({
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

				{
					className: 'details-control',
					orderable: false,
					defaultContent: ''
				},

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
					"targets": [ 0 ],
					"visible": false
				},

					{
						"targets": [ 1 ],
						"createdCell":  function (td, cellData, rowData, row, col) {
						$(td).attr('data-idtab', typetab);
						}
					},

					{
						"render": function ( data, type, row, meta ) {
							if(data == 0){
								return "Not Confirmed"
							}else if(data == 1){
								return "Confirmed"
							}else{
								return "Reject"
							}
						},
						"targets": [7]
					},

				{
					"render": function ( data, type, row, meta ) {
						var arrAttr = row[0];
						var arr = arrAttr.split('|');

						console.log(row[7])

						if(row[7] != 0){
							tpl2 = $.parseHTML(tplDel.innerHTML.trim());
							tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});
							tpl = tpl2[0].outerHTML;
						}else{
							tpl = '';
						}
						return tpl;


						},

						"targets": [8]
					}
					],
			});
		}else{
      Medication.dtNotBill = $(idname).dataTable({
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

          {
            className: 'details-control',
            orderable: false,
            defaultContent: ''
          },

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
            "targets": [ 0 ],
            "visible": false
          },

              {
                "targets": [ 1 ],
                "createdCell":  function (td, cellData, rowData, row, col) {
                  $(td).attr('data-idtab', typetab);
                }
              },

              {
                "render": function ( data, type, row, meta ) {
                  var status = '';

                  if (data == 'f') return 'Ditagihkan';
                  else return 'Tidak ditagihkan';
                },

                "targets": [6]
              },

          {
            "render": function ( data, type, row, meta ) {
                  var arrAttr = row[0];
                  var arr = arrAttr.split('|');

                  tpl1 = $.parseHTML(tplView.innerHTML.trim());
                  tpl1 = $(tpl1).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

                  tpl2 = $.parseHTML(tplDel.innerHTML.trim());
                  tpl2 = $(tpl2).attr({'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab});

                  tpl = tpl1[0].outerHTML + tpl2[0].outerHTML;

                  return tpl;
                },

                "targets": [8]
              }
            ],
      });
    }
  },

	formatDetail: function ( d, idtab ) {
		var dtSplit = d[0],
			arr = dtSplit.split('|'),
			ret = '',
			i = 1;

		$.ajax({
			url			: _PATH+'/modules/patient/patient_medication',
			data 		: { cmd: 'apiGetDetail', idorder: arr[0], idtab: idtab, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			error		: function (req, stat, err) {
							alert('Something wrong while retrieving data');
							return false;
						},

			success		: function (data, text) {
							// expired JWT
							if ( data.status == 'expired' )
							{
								getToken(_JWT, 'Medication', 'format', { d: d, idtab: idtab });
								return false;
							}
							else
							{
								switch (idtab)
								{
									case 'Bill':
										ret = '<table id="detBill" class="table table-striped table-hover font-xs" width="100%">';
										ret += '<thead><tr><th>No</th><th>Kode Item</th><th>Nama Item</th><th>Banyak</th><th>Satuan</th></tr></thead><tbody>';

										$.each(data, function(i, item) {
											if (item.kode_brg != undefined)
												ret += '<tr><td>'+(parseInt(i)+1)+'</td><td>'+item.kode_brg+'</td><td>'+item.nama_brg+'</td><td>'+item.banyak+'</td><td>'+item.kode_satuan+'</td></tr>';
										});

										ret += '</tbody></table>';

										break;
									case 'NotBill':
										ret = '<table id="detNotBill" class="table table-striped table-hover font-xs" width="100%">';
										ret += '<thead><tr><th>No</th><th>Kode Item</th><th>Nama Item</th><th>Banyak</th><th>Satuan</th></tr></thead><tbody>';

										$.each(data, function(i, item) {
											if (item.kode_brg != undefined)
												ret += '<tr><td>'+(parseInt(i)+1)+'</td><td>'+item.kode_brg+'</td><td>'+item.nama_brg+'</td><td>'+item.banyak+'</td><td>'+item.kode_satuan+'</td></tr>';
										});

										ret += '</tbody></table>';

										break;
									case 'GasMedis':
										ret = '<table id="detGasMedis" class="table table-striped table-hover font-xs" width="100%">';
										ret += '<thead><tr><th>No</th><th>Kode Item</th><th>Nama Item</th><th>Banyak</th><th>Satuan</th></tr></thead><tbody>';

										$.each(data, function(i, item) {
											if (item.kode_brg != undefined)
												ret += '<tr><td>'+(parseInt(i)+1)+'</td><td>'+item.kode_brg+'</td><td>'+item.nama_brg+'</td><td>'+item.banyak+'</td><td>'+item.kode_satuan+'</td></tr>';
										});

										ret += '</tbody></table>';

										break;
									case 'Reuse':
										ret = '<table id="detReuse" class="table table-striped table-hover font-xs" width="100%">';
										ret += '<thead><tr><th>No</th><th>Kode Item</th><th>Nama Item</th><th>Banyak</th><th>Satuan</th></tr></thead><tbody>';

										$.each(data, function(i, item) {
											if (item.kode_brg != undefined)
												ret += '<tr><td>'+(parseInt(i)+1)+'</td><td>'+item.kode_brg+'</td><td>'+item.nama_brg+'</td><td>'+item.banyak+'</td><td>'+item.kode_satuan+'</td></tr>';
										});

										ret += '</tbody></table>';

										break;
									default:
										ret = '';
								}
							}
						},

			async 		: false,
			cache		: false
		});

		return ret;
	},

	ViewDetail: function (idorder) {
		console.log(_MDL)
		if (_MDL == 'Bill')
		{
			if (idorder != '')
				child_window = window.open('index.php?mod=patient_obat&cmd=edit_resep&page=newframe&id_resep='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
			else
				child_window = window.open('index.php?mod=patient_obat&cmd=resep_baru&page=newframe&regpid='+_REGPID+'&pid='+_PID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
		}
		else if (_MDL == 'NotBill')
		{
			if (idorder != '')
				child_window = window.open('index.php?mod=patient_obat&cmd=edit_resep_not_billed&page=newframe&id_resep='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
			else
				child_window = window.open('index.php?mod=patient_obat&cmd=resep_baru_not_billed&page=newframe&regpid='+_REGPID+'&pid='+_PID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
		}
		else if (_MDL == 'GasMedis')
		{
			if (idorder != '')
				child_window = window.open('index.php?mod=patient_obat&cmd=edit_resep_gas_medis&page=newframe&id_resep='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
			else
				child_window = window.open('index.php?mod=patient_obat&cmd=resep_baru_gas_medis&page=newframe&regpid='+_REGPID+'&pid='+_PID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
		}
		else if (_MDL == 'Reuse')
		{
			if (idorder != '')
				child_window = window.open('index.php?mod=patient_obat&cmd=edit_resep_reuse&page=newframe&id_resep='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
			else
				child_window = window.open('index.php?mod=patient_obat&cmd=resep_baru_reuse&page=newframe&regpid='+_REGPID+'&pid='+_PID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
		}
		else if (_MDL == 'RE')
		{
				child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&regpid='+_REGPID+'&pid='+_PID+'&id_resep=&type_data=2&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
		}
		else if (_MDL == 'DD')
		{
        //child_window = window.open('index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&tipe_dose=single_dose&regpid='+_REGPID+'&pid='+_PID+'&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
        	child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=1&is_udd=t&is_nurse=f&regpid='+_REGPID+'&pid='+_PID+'&id_resep=&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
		}
		else if (_MDL == 'DDPER')
		{
        //child_window = window.open('index.php?mod=patient_obat_daily_v2&cmd=resep_daily_v2&tipe_dose=single_dose&regpid='+_REGPID+'&pid='+_PID+'&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
        	child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&type_data=3&is_nurse=t&regpid='+_REGPID+'&pid='+_PID+'&id_resep=&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
		}
		else if (_MDL == 'NDD')
		{
				child_window = window.open('index.php?mod=patient_outpatient_resep_noheader&cmd=resep_daily&regpid='+_REGPID+'&pid='+_PID+'&id_resep=&type_data=3&from=medication', '', 'fullscreen=yes,menubar=yes,resizable=yes,scrollbars=yes');
		}

		child_window.onunload = function() { ClearCache(); }
	},

	delResep: function (val, typetab, pid, regpid, regnum, idorder) {
		$.ajax({
			url			: _PATH+'/modules/patient/patient_medication',
			data 		: { cmd: 'apiDelResep', val: val, type: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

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
								getToken(_JWT, 'Medication', 'delResep', { val: val, typetab: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder });
								return false;
							}
							else
							{
								title = data.status;

								if ( data.status == 'billConfirm' )
								{
									content = 'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'billPayment' )
								{
									content = 'Resep '+data.no_resep+' Tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir!';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'AutoReduceItem' )
								{
									content = 'Resep '+data.no_resep+' Tidak bisa dihapus karena pemotongan otomatis item dari module radiologi ! Harap konfirmasi dengan bagian radiologi';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'requestedCssd' )
								{
									title = 'Hapus Gagal!';
									content = 'Item sudah dilakukan pengajuan ke CSSD. Harap batalkan pengajuan terlebih dahulu.';
									color = "#C46A69";
                                                                        icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Resep Berhasil Dihapus';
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

								Medication.updateDatatable(typetab, 'reload');
							}
						 },

			async 		: false,
			cache		: false
		});
	},

	showBtnAdd: function ()
	{
		if ( _ISBILL == 't')
		{
			$('#divOrder').removeClass('pull-right');
			$('#divOrder').addClass('hidden');
      $('#divClosed').removeClass('hidden');
		}
		else
		{
			$('#divOrder').removeClass('hidden');
			$('#divOrder').addClass('pull-right');
      $('#divClosed').addClass('hidden');
		}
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

	delete_row_d: function(rowid, obj, mode) { 
    var kode_brg   = "";
    var kode_trans = rowid;

    /* cek dulu jika ada transaksi ga bisa delete */
    $.post('index.php?mod=patient_obat_daily&cmd=cek_exist_trans',{kode_trans:kode_trans,kode_brg:kode_brg},
    	function(data) {
        if( data > 0 ) { /* data terdeteksi ada */
            alert("Resep tidak bisa dihapus karena sudah ditransaksikan");
            return false;           
        } else {  /* data tidak terdeteksi */
          // alert("Resep Elektronik tidak bisa dihapus !");
          // return false;
          mode_x = mode; 
          if(window.confirm('Are you sure?')) 
          {
            var is_confirm = $(obj).parent().find("input#is_confirmed_d").val();
            var location = $(obj).parent().find("input#location_" + mode + "_" + rowid).val();
            if ((is_confirm == "yes"))
            {
              NewWindow("index.php?mod=authentifikasi&mode=self&autgid=0&id=location_"+mode+"_"+rowid+"&description=deletedados_kodetrans"+rowid+"&{SID}", "ganti_status", 600, 500, "no");
            }
            else
            {
              if (mode_x=="del")
              {
                window.location.reload();
              }
            }
          }
        }
    });
	},

	edit_row_d: function(rowid, obj, mode) {
    mode_x = mode;
    var is_confirm = $(obj).parent().find("input#is_confirmed_d").val();
    var location = $(obj).parent().find("input#location_" + mode + "_" + rowid).val();

    if ((is_confirm == "yes"))
    {      
      NewWindow("index.php?mod=authentifikasi&mode=self&autgid=0&id=location_"+mode+"_"+rowid+"&description=editdados_kodetrans"+rowid+"&{SID}", "ganti_status", 600,500, "no");
    }
    else
    {
      if (mode_x=="edit")
      {
        popFullScreen2(location);
      }
    }
	},

	stop_daily_dose: function (rowid, obj) {
    mode_x = 'stop';
    if(window.confirm('Are you sure?'))
		{
      var is_confirm = $(obj).parent().find("input#is_confirmed_d").val();
			var location = $(obj).parent().find("input#location_stop_" + rowid).val();
      if ((is_confirm == "yes"))
      {
        NewWindow("index.php?mod=authentifikasi&mode=self&autgid=0&id=location_stop_"+rowid+"&description=stopdados_kodetrans"+rowid+"&{SID}", "stop_status", 600, 500, "no");
      }
      else
      {
        window.location.reload();
      }
    }
  },
};

$(document).ready(function()
{
	Medication.init();
	function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(window.location.href);
        return results === null ? null : decodeURIComponent(results[1].replace(/\+/g, ' '));
    }

    var from = getUrlParameter('from');

    if (from === 'cppt') {
        setTimeout(function () {
            $('#tabHistoryMed a[data-toggle="tab"]').trigger('click');
        }, 1000);
    }

});

function refreshAfterAdd ()
{
	ClearCache();
	Medication.updateDatatable(_MDL, 'reload');
}

function set_val(valuex)
{   
    // alert(valuex);
    var obj = $("input#" + valuex).val();
    //alert(obj);
    if (mode_x=="edit")
    {
        popFullScreen2(obj);
    }
    else if (mode_x=="del" || mode_x=="stop")
    {
        window.location.replace(obj);
    }
}
