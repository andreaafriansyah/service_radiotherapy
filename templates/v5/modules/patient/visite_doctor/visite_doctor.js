var VisiteDoctor = {

	datatableHelper 		: undefined,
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

	init: function ()
	{
		this.getData();

		this.templateList();

		$(document).off('click', 'a#btnDel').on('click', 'a#btnDel', function ()
		{
			var pid = $(this).attr('data-pid'),
	        	regpid = $(this).attr('data-regpid'),
	        	regnum = $(this).attr('data-regnum'),
	        	idorder = $(this).attr('data-idorder');

			VisiteDoctor.delOrder(pid, regpid, regnum, idorder);
		});

		$(document).off('click', '#ORDER_VISITE').on('click', '#ORDER_VISITE', function ()
		{
			popFullScreen('index.php?mod=ranap_visit_dokter&page=ranap_visit_dokter&pid='+_PID+'&regpid='+_REGPID+'&'+_SID);
		});
	},

	templateList: function() {
		var tplModalAdd;
		var tplBtnDelVisiteDoctor;
	},

	getData: function() {
		$.ajax({
			url			: _PATH+'/modules/patient/visite_doctor',
			data 		: {cmd:'apiGetVisiteDoctor', JWT:_JWT, pid: _PID, regpid: _REGPID, regnum: _REGNUM},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'VisiteDoctor','getData',{});
										return false;
									} else {
										if ( ! $.fn.DataTable.isDataTable( '#tblVisiteDoctor' ) ) {
											VisiteDoctor.setDatatable(data);
										}
									}
						  },
      async   : false,
      cache   : false
		});
	},

	updateDatatable: function (param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/visite_doctor',
			data 		: { cmd: 'apiGetVisiteDoctor', JWT:_JWT, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param },
			dataType	: 'JSON',
			type 		: 'GET',

			success 	: function (data)
						{
							$('#tblVisiteDoctor').DataTable().clear().draw();
							$('#tblVisiteDoctor').DataTable().rows.add(data);
							$('#tblVisiteDoctor').DataTable().draw();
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

	setDatatable: function(data){
		$('#tblVisiteDoctor').dataTable({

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
					this.datatableHelper = new ResponsiveDatatablesHelper($('#tblVisiteDoctor'), this.breakpointDefinition);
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
	      		
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplBtnDelVisiteDoctor.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0]});
			
			if(arr[4] != '1'){
                  return '<i>Progress Note [ S O A P ]</i>';
                }
                else{
			if(arr[5] == 't')
				return tpl[0].outerHTML+" &nbsp;<i>[Visit Permintaan Keluarga]</i>";
			else
                  		return tpl[0].outerHTML;
                }
//	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [6] 
	      },
	      // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      /*{ className: "text-center", "targets": [8] }*/
	    ]

		});
	},

	delOrder: function(pid,regpid,regnum,idorder) {
		$.ajax({
			url			: _PATH+'/modules/patient/visite_doctor',
			data 		: {cmd:'apiDelVisiteDoctor', JWT:_JWT, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){

						if ( data.success ) 
						{
							alert('Data visit berhasil dihapus');
							VisiteDoctor.updateDatatable('reload');
						}
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'VisiteDoctor','delOrder',{pid: pid, regpid: regpid, regnum: regnum, idorder: idorder});
										return false;
									} else {
										if ( ! $.fn.DataTable.isDataTable( '#tblVisiteDoctor' ) ) {
											VisiteDoctor.setDatatable(data);
										}
									}
						  },
      async   : false,
      cache   : false
		});
	},

};

$(document).ready(function(){
	VisiteDoctor.init();
});

function refreshAfterAdd ()
{
	ClearCache();
	VisiteDoctor.updateDatatable('reload');
}
