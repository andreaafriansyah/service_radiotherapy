var pastVisite = {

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

	init: function () {
		this.initDatePicker();

		this.getData();

		this.initEvent();
	},

	templateList: function () {
		var tplBtnDtlPatient, tplCal, tplClock, tplBtnBtlPatient;
	},

	initEvent: function ()
	{
    	$(document).off('click', '#btn_search').on('click', '#btn_search', function ()
		{
			pastVisite.updateDatatable('reload');
		});
	},

	initDatePicker: function ()
	{
		if ($.fn.datepicker)
        {
            $('.datepicker').each(function()
            {
                var $this = $(this),
                    dataDateFormat = $this.attr('data-dateformat') || 'dd.mm.yy';

                $this.datepicker({
                    dateFormat  : dataDateFormat,
                    prevText    : '<i class="fa fa-chevron-left"></i>',
                    nextText    : '<i class="fa fa-chevron-right"></i>',
                    todayBtn    : 'linked'
                });

                // clear memory reference
                $this = null;
            });
        }
	},

	updateDatatable: function (param = '')
	{
		$("#loading-spinner").show();
		$.ajax({
			url: _PATH + '/modules/patient/past_visite',
			data: {
				cmd: 'apiGetHistoryPatient',
				JWT: _JWT,
				param: param,
				pid: _PID,
				pid_primary: _PRIMARY_PID,
				sdate: $('#sdate').val(),
				edate: $('#edate').val(),
				branch: $('#branch').val()
			},
			dataType: 'JSON',
			type: 'GET',
			cache: false
		})
		.done(function (data) {
			const table = $('#tblpast_visite').DataTable();
			table.clear().draw();
			table.rows.add(data);
			table.draw();
		})
		.fail(function (xhr, ajaxOptions, thrownError) {
			alert('Something went wrong while updating data!');
			console.error('AJAX Error:', thrownError);
		})
		.always(function () {
			$("#loading-spinner").hide();
		});
	},

	getData: function() {
		$.ajax({
			url			: _PATH+'/modules/patient/past_visite',
			data		: { cmd: 'apiGetHistoryPatient', JWT:_JWT, pid: _PID, sdate: $('#sdate').val(), edate: $('#edate').val(), branch: $('#branch').val() },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'pastVisite','getData',{});
										return false;
									} else {
										if ( ! $.fn.DataTable.isDataTable( '#tblpast_visite' ) ) {
											if (_PID == 0)
												pastVisite.setDatatableOTC(data);
											else
												pastVisite.setDatatable(data);
										}
									}
						  },
      async   : false,
      cache   : false
		});
	},

	setDatatable: function(data){
		$('#tblpast_visite').dataTable({

			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",

			// set autowidth
			"autoWidth" : true,

			// sorting
			"order": [[7, "desc"]],

			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!this.datatableHelper) {
					this.datatableHelper = new ResponsiveDatatablesHelper($('#tblpast_visite'), this.breakpointDefinition);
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
	      	"targets": [ 0, 1 ],
          "visible": false
	      },
	      {
	      	"render": function( data, type, row, meta ) {	      		
	      		
	      		var arr = data.split('|');
	      		return arr[1];
	      		//return '<i class="fa fa-calendar"></i> ' + arr[0] + ' <i class="fa fa-clock-o"></i> ' + arr[1];
	      	}, 
	      	"targets": [3] 
	      },

      {
        "targets": [7],
        "render": function(data, type, row, meta) {
          var arr = (data || '').split('|');
          var tanggal = (arr[0] || '').trim();
          var jam = (arr[1] || '').trim();

          // untuk sorting / type -> kembalikan timestamp (number)
          if (type === 'sort' || type === 'type' || type === 'order') {
            return toTimestamp(tanggal, jam);
          }

          // untuk filter (pencarian) -> kembalikan teks yang mudah dicari
          if (type === 'filter') {
            return tanggal + ' ' + jam;
          }

          // untuk display -> HTML / icon seperti sebelumnya
          return tplCal.innerHTML.trim() + ' ' + tanggal + ' ' + tplClock.innerHTML.trim() + ' ' + jam;
        }
      },

	      {
	      	"render": function( data, type, row, meta ) {	      		
	      		var disDate = data;
	      		var arr = disDate.split('|');
	      		return tplCal.innerHTML.trim() + ' ' + arr[0] + ' ' + tplClock.innerHTML.trim() + ' ' + arr[1];
	      		//return '<i class="fa fa-calendar"></i> ' + arr[0] + ' <i class="fa fa-clock-o"></i> ' + arr[1];
	      	}, 
	      	"targets": [9] 
	      },
	      {
	      	"render": function( data, type, row, meta ) {

	      		var arr = row[3].split('|');
	      		var pulang = row[9].split('|');
	      		var regpid = arr[0];
	      		var regnum = arr[1];
	      		var is_inp = arr[2];
	      		var rajal = 'yes';

	      		if (is_inp == 't') rajal = 'no';

	      		tpl = $.parseHTML(tplBtnDtlPatient.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regnum':regnum, 'data-pid':row[0]});

				if(row[11] == site_initial){
					if (row[0]){
						tpl = $(tpl).attr({'href':'index5.php#m/patient/registration_detail/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});
				  }else{
					  tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});
				  }
				}else{
					tpl = $(tpl).attr('onclick', 'blockDetailRegis(event)');
				}


	      		tpl2 = $.parseHTML(tplBtnBtlPatient.innerHTML.trim());
	      		tpl2 = $(tpl2).attr({'data-regnum':regnum, 'data-pid':row[0]});
	      		tpl2 = $(tpl2).attr({'href':'index.php?mod=patient_bill_status&kembali=yes&cmd=update&rawat_jalan='+rajal+'&regpid='+regpid+'&pid='+row[0]+'&regnum='+regnum+'&act=btlKeluarKhusus'});
	      		tpl2 = $(tpl2).attr({'onclick':'NewWindow(this.href);return false;'});
	      		tpl2 = $(tpl2).attr({'title':'Batal Keluar'});

				if (pulang[0] != ''){
					return tpl[0].outerHTML + tpl2[0].outerHTML;
				}else{
					return tpl[0].outerHTML;
				}
	      	},

			"targets": [10]
		},

	    // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	    // { className: "text-center", "targets": [8] }
	    ]
		});
	},
	setDatatableOTC: function(data){
		$('#tblpast_visite').dataTable({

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
					this.datatableHelper = new ResponsiveDatatablesHelper($('#tblpast_visite'), this.breakpointDefinition);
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
	      	"targets": [ 0 ],
          "visible": false
	      },
	      {
	      	"render": function( data, type, row, meta ) {	      			
	      		return data;
	      		//return '<i class="fa fa-calendar"></i> ' + arr[0] + ' <i class="fa fa-clock-o"></i> ' + arr[1];
	      	}, 
	      	"targets": [2] 
	      },
	      {

		"render" : function(data, type, row, meta){
			var arr = row[3].split('|');
			return arr[1];
		},
		"targets": [3]
	      },
				{
					"render" : function(data, type, row, meta){
						return data;
					},
					"targets" : [5]
				},

	      {
	      	"render": function( data, type, row, meta ) {	      		
	      		return data;	
	      	}, 
	      	"targets": [6] 
	      },
	      {
		"render" : function(data, type, row, meta){
			var arr = row[7].split('|');
                        return tplCal.innerHTML.trim() + ' ' + arr[0] + ' ' + tplClock.innerHTML.trim() + ' ' + arr[1];
		},
		"targets" : [7]
	      },
              {
                "render" : function(data, type, row, meta){
                        var arr = row[9].split('|');
                        return tplCal.innerHTML.trim() + ' ' + arr[0] + ' ' + tplClock.innerHTML.trim() + ' ' + arr[1];
                },
                "targets" : [9]
              },
	      {
	      	"render": function( data, type, row, meta ) {

	      		var arr = row[3].split('|');
	      		var pulang = row[6].split('|');
	      		var regpid = arr[0];
	      		var regnum = arr[1];
	      		var is_inp = arr[2];
	      		var rajal = 'yes';

	      		if (is_inp == 't') rajal = 'no';

	      		tpl = $.parseHTML(tplBtnDtlPatient.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regnum':regnum, 'data-pid':row[0]});

	      		if (row[0])
	      			tpl = $(tpl).attr({'href':'index5.php#m/patient/registration_detail/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});
	      		else
	      			tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		tpl2 = $.parseHTML(tplBtnBtlPatient.innerHTML.trim());
	      		tpl2 = $(tpl2).attr({'data-regnum':regnum, 'data-pid':row[0]});
	      		tpl2 = $(tpl2).attr({'href':'index.php?mod=patient_bill_status&kembali=yes&cmd=update&rawat_jalan='+rajal+'&regpid='+regpid+'&pid='+row[0]+'&regnum='+regnum});
	      		tpl2 = $(tpl2).attr({'onclick':'NewWindow(this.href);return false;'});
	      		tpl2 = $(tpl2).attr({'title':'Batal Keluar'});

	      		if (pulang[0] != '')
	      			return tpl[0].outerHTML + tpl2[0].outerHTML;
	      		else
	      			return tpl[0].outerHTML;
	      	},

			"targets": [10]
		},

	    // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	    // { className: "text-center", "targets": [8] }
	    ]
		});
	}
};

  // helper: parse "August 05, 2025" + "15:56" -> timestamp (ms)
  function toTimestamp(dateStr, timeStr){
    if (!dateStr || dateStr.trim() === '') return 0; // kosong -> 0 (atau pilih nilai lain)
    dateStr = dateStr.trim();

    // coba cocokkan format "MonthName DD, YYYY"
    var m = dateStr.match(/^([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})$/);
    var monthMap = {
      january:0, february:1, march:2, april:3, may:4, june:5,
      july:6, august:7, september:8, october:9, november:10, december:11
    };

    if (m) {
      var monthName = m[1].toLowerCase();
      var day = parseInt(m[2], 10);
      var year = parseInt(m[3], 10);
      var month = monthMap[monthName];
      if (month === undefined) {
        // fallback -> coba 3-letter
        month = monthMap[monthName.substr(0,3)];
      }
      var t = (timeStr && timeStr.trim()) ? timeStr.trim() : '00:00';
      var tp = t.split(':');
      var hh = parseInt(tp[0]||0, 10);
      var mm = parseInt(tp[1]||0, 10);
      var dt = new Date(year, month, day, hh, mm, 0);
      return dt.getTime();
    }

    // fallback generik ke Date.parse jika format lain (lebih risk)
    var parsed = Date.parse(dateStr + ' ' + (timeStr || ''));
    return isNaN(parsed) ? 0 : parsed;
  }

function blockDetailRegis(event) {
	if (event) event.preventDefault();
	$.bigBox({
		title : "Perhatian !",
		content : 'Lihat Detail Pasien Hanya berlaku untuk Site yang sedang di kunjungi saja.',
		color : "#C46A69",
		icon : "fa fa-warning shake animated",
		timeout : 5000
	});
	return false;
}

$(document).ready(function(){
	pastVisite.init();
});
