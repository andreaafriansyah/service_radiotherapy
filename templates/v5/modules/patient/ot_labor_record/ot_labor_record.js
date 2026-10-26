drawBreadCrumb(["OT/IBS/Kamar Bedah & LDS Record"]);

var OTLabor = {

	dtOT: undefined,

	dtLabor: undefined,

	dtAll: undefined,

	dtRdt: undefined,

	configs: {
		count_data: 10,
	},

	init: function ()
	{
		this.templateList();

		$('#idLabor ul.class_toggle').css('display', 'none');

		/* init event */
		this.initEvent();

		if (_ISBACK == 'true')
			$('#myTab1 #tab'+_MDL+' a').trigger('click');
		else 
			this.getList(_MDL);

			console.log(_MDL);

		this.showBtnAdd();
	},

	templateList: function ()
	{
		// MODAL TEMPLATE
		var tplModalImages, tplModalLoading;

		// icons
		
		var tplView, tplEdit, tplDel , tplBtnRadDel, tplBtnRadPrint, tplBtnRadPrint2, tplEsignDoc, tplEsignRequest, tplEsignSign, tplEsignCheckStatus;
	},

	initEvent: function ()
	{
		// tab click
		$('#myTab1 a').off('click').on('click', function ()
		{
			var oldtab = _MDL;
			var id = $(this).attr('data-id');

			_MDL = id;

			if (oldtab == _MDL) OTLabor.updateDatatable(_MDL, 'reload');
			else OTLabor.getList(id);
		});

    	// konfirmasi di tagihan sementara
    	$(document).off('click', 'a.confirmation').on('click', 'a.confirmation', function ()
    	{
    		var count = 0,
    			arr = [];

    		$("input:checked.is_confirmed").each(function ()
    		{
    			arr[count] = $(this).val();
				count++;
			});

			if (count > 0)
			{
				if (confirm('Konfirmasi ?')) OTLabor.saveBillConfirmation(arr);
			}
			else alert('First select the checkbox');
    	});

		    // modal radiotherapy
    $(document).off('click', '#idModalRad').on('click', '#idModalRad', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');

          $("#myModal").modal({
            remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=rdt&pid="+pid+"&regnum="+regnum+"&idorder="+idorder,
            backdrop: 'static', keyboard: false
          });

    });

	   $(document).off('click', 'a#idModalRad2').on('click', 'a#idModalRad2', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');

           NewWindow('print.php?mod=radiotherapy_result_nh&romid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
    });

    // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START

     function _padNoOrder(id) {
      id = '' + id;
      while (id.length < 6) id = '0' + id;
      return id;
    }

    // View PACS (gambar) -> reuse service get-image via sub_cek_radiotherapy_result
    $(document).off('click', 'a#idBtnRadPacs').on('click', 'a#idBtnRadPacs', function(){
      var idorder = _padNoOrder($(this).attr('data-idorder'));
      NewWindow('?mod=radiotherapy_no_header&cmd=cek_radiotherapy_result&view_gambar=yes&romid='+idorder+'&{sid}', 'p_pacs_rdt', 1024, 768, 'yes'); return false;
    });

    // View Ekspertise (hasil) -> endpoint API (stub, url & token dari config)
    $(document).off('click', 'a#idBtnRadEksp').on('click', 'a#idBtnRadEksp', function(){
      var idorder = _padNoOrder($(this).attr('data-idorder'));
      NewWindow('?mod=radiotherapy_no_header&cmd=view_ekspertise_radiotherapy&romid='+idorder+'&{sid}', 'p_eksp_rdt', 1024, 768, 'yes'); return false;
    });

    // Cetak Label PACS -> label berisi No. Order (romid) utk input ke mesin PACS
    $(document).off('click', 'a#idBtnRadLabelPacs').on('click', 'a#idBtnRadLabelPacs', function(){
      var idorder = $(this).attr('data-idorder');
      var regpid  = $(this).attr('data-regpid');
      NewWindow('cetak.php?mod=print_label_rad&cmd=print_label_rdt&regpid='+regpid+'&romid='+idorder+'&{sid}', '', 600, 400, 'yes'); return false;
    });
    // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END

    // FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START
    // Label (cetak label PACS untuk tindakan cathlab)
    $(document).off('click', 'a#idBtnClLabel').on('click', 'a#idBtnClLabel', function(){
      var idorder = $(this).attr('data-idorder');
      NewWindow('cetak.php?mod=print_label_rad&cmd=print_label_rad&from=cathlab&romid='+idorder+'&{sid}', '', 600, 400, 'yes'); return false;
    });

    // Lihat Hasil Ekspertise
    $(document).off('click', 'a#idBtnClEksp').on('click', 'a#idBtnClEksp', function(){
      var idorder = $(this).attr('data-idorder');
      NewWindow('print.php?mod=radiologi_result_nh&romid='+idorder+'&prn=f&{sid}', 'p_prn_cl', 1024, 768, 'yes'); return false;
    });

    // Buat / Edit Ekspertise
    // FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]: pakai index.php eksplisit (bukan URL relatif) supaya
    // tidak resolve ke index5.php -> $_SESSION['template'] kepaksa 'v5' -> _get_tpl gagal cari file di templates/default/
    $(document).off('click', 'a#idBtnClBuatEksp').on('click', 'a#idBtnClBuatEksp', function(){
      var idorder = $(this).attr('data-idorder');
      var regpid  = $(this).attr('data-regpid');
      NewWindow('index.php?mod=radiologi_list_order_edit_tindakan&romid='+idorder+'&regpid='+regpid+'&{sid}', 'p_eksp_cl', 1024, 768, 'yes'); return false;
    });

    // FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] START
    // View Hasil (dokumen ekspertise cathlab dari viewer Sentra, via modul radiologi), tampil jika tindakan ber-flag ekspertise
    $(document).off('click', 'a#idBtnClHasil').on('click', 'a#idBtnClHasil', function(){
      var idorder = $(this).attr('data-idorder');
      NewWindow('index.php?mod=radiologi_no_header&cmd=view_hasil_cathlab&romid='+idorder+'&{sid}', 'p_hasil_cl', 1024, 768, 'yes'); return false;
    });
    // FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] END

    // View PACS
    $(document).off('click', 'a#idBtnClPacs').on('click', 'a#idBtnClPacs', function(){
      var idorder = _padNoOrder($(this).attr('data-idorder'));
      NewWindow('index.php?mod=cek_radiologi_result_nh&view_gambar=yes&romid='+idorder+'&{sid}', 'p_pacs_cl', 1024, 768, 'yes'); return false;
    });

    // Endoskopi: reuse endpoint radiotherapy, romid dikirim dgn prefix 'E' + zero-pad 6 digit
    // pakai index.php eksplisit (lihat catatan idBtnClBuatEksp di atas) supaya aman dari isu session template
    $(document).off('click', 'a#idBtnEndoPacs').on('click', 'a#idBtnEndoPacs', function(){
      var idorder = 'E' + _padNoOrder($(this).attr('data-idorder'));
      NewWindow('index.php?mod=radiotherapy_no_header&cmd=cek_radiotherapy_result&view_gambar=yes&romid='+idorder+'&{sid}', 'p_pacs_endo', 1024, 768, 'yes'); return false;
    });

    $(document).off('click', 'a#idBtnEndoEksp').on('click', 'a#idBtnEndoEksp', function(){
      var idorder = 'E' + _padNoOrder($(this).attr('data-idorder'));
      NewWindow('index.php?mod=radiotherapy_no_header&cmd=view_ekspertise_radiotherapy&romid='+idorder+'&{sid}', 'p_eksp_endo', 1024, 768, 'yes'); return false;
    });

    $(document).off('click', 'a#idBtnEndoLabel').on('click', 'a#idBtnEndoLabel', function(){
      var idorder = 'E' + _padNoOrder($(this).attr('data-idorder'));
      var regpid  = $(this).attr('data-regpid');
      NewWindow('cetak.php?mod=print_label_rad&cmd=print_label_rdt&regpid='+regpid+'&romid='+idorder+'&{sid}', '', 600, 400, 'yes'); return false;
    });
    // FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END

    	/* ORDER MODAL */
		$(document).off('click', '#ORDER_OR_LABOR').on('click', '#ORDER_OR_LABOR', function ()
		{
			mdl = 'Add' + _MDL;

			OTLabor.ShowFormOrder(mdl, 0);
		});

		$(document).off('click', '#inputOrderOKVK').on('click', '#inputOrderOKVK', function ()
		{
			popConfirm('OT/IBS/Kamar Bedah & VK Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', function (confirm)
			{
				if (confirm == 'Yes')
				{
					var mode = $('#ext_ooid').val() != 0 ? 'edit' : 'add';
					var mode2 = $('#ext_orvkid').val() != 0 ? 'edit' : 'add';
					var tab_active = $('#tab_list li.active').attr('id');

					/* myTask : penunjang lainnya, dibalik kondisina cuuk */
					/*if (tab_active == 'liOperation')
					{
						insertOperation(false, false, mode);
					}
					else
					{
						insertLabor(false, false, mode);
					}*/
					if (tab_active == 'liLabor')
					{
						insertLabor(false, false, mode);
					} else if(tab_active == 'liRdt')	{
						insertRdt(false, false, mode);	
					}
					else
					{
						insertOperation(false, false, mode);
					}
				}
			});
		});

		$(document).off('click', '#callView').on('click', '#callView', function ()
		{
			var idorder = $(this).attr('data-idorder');
			var typetab = $(this).attr('data-typetab');

			if (typetab == 'Labor')
				popFullScreen('index.php?mod=patient_persalinan&page=bersalin&from=newframe&orvkid='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&'+_SID);
			else
				popFullScreen('index.php?mod=detail_pasop&ooid='+idorder+'&pid='+_PID+'&regpid='+_REGPID+'&mdl='+_MDL+'&'+_SID); /* myTask : penunjang lainnya, add _MDL */
		});

		$(document).off('click', '#callEdit').on('click', '#callEdit', function ()
		{
			var idorder = $(this).attr('data-idorder');
			var typetab = 'Add' + $(this).attr('data-typetab');

			OTLabor.ShowFormOrder(typetab, idorder);
		});

		$(document).off('click', '#callDel').on('click', '#callDel', function ()
		{
			var typetab = $(this).attr('data-typetab'),
				pid = $(this).attr('data-pid'),
		        regpid = $(this).attr('data-regpid'),
		        regnum = $(this).attr('data-regnum'),
		        idorder = $(this).attr('data-idorder');

	      	$.SmartMessageBox({
				title : "Hapus Order ?",
				content : "Alasan Hapus Order...",
				buttons : "[Tidak][Ya]",
				input : "text",
				inputValue : "",
				placeholder : "Isi Alasan"
			}, function (ButtonPress, Value) {
				if (ButtonPress == "Tidak") return 0;
	
				if (typetab == 'Labor')
					OTLabor.delLabor(Value, typetab, pid, regpid, regnum, idorder);
				else
					OTLabor.delOperation(Value, typetab, pid, regpid, regnum, idorder);
			});
		});

		/*
	    if ( _interval ){
	    	clearInterval(_interval);
	    }
		_interval = setInterval(function() { OTLabor.updateDatatable(_MDL, 'reload'); }, 60000);
		*/
	},

	getList: function (type, param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/ot_labor_record',
			data 		: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend: function ()
						{
							OTLabor.openModalLoading(tplModalLoading);
						},

			complete	: function ()
						{
							OTLabor.closeModalLoading();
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
								getToken(_JWT, 'OTLabor', 'getList', { type: type, param: param });
								return false;
							}
							else
							{
								if (type == 'Operation')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblOperation' ) )
										OTLabor.setDatatableOperation(data, type, '#tblOperation');
								}
								else if (type == 'Labor')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblLabor' ) )
										OTLabor.setDatatableLabor(data, type, '#tblLabor');
								}
								else if (type == 'All')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblAll' ) )
										OTLabor.setDatatableAll(data, type, '#tblAll');
								}
								if (type == 'Rdt')
								{
									if ( ! $.fn.DataTable.isDataTable( '#tblRdt' ) )
										OTLabor.setDatatableRdt(data, type, '#tblRdt');
								}
								else /* myTask : penunjang lainnya */
								{
									if ( ! $.fn.DataTable.isDataTable( '#tbl' + type ) )
										OTLabor.setMedicalSupportDatatable(data, type, '#tbl' + type);
								}
							}

							$('#myTab1 a[data-id='+type+']').trigger('click');

						},

			async 		: false,
			cache		: false
		});
	},

	/* myTask : penunjang lainnya */
	setMedicalSupportDatatable: function(data, typetab, idname){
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
			"oLanguage"	:
			{
			    "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback" : function () {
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
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START: tambah 1 kolom Realisasi Tindakan
				{ defaultContent:'' }
				// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END
			],

			"columnDefs": [
				{
	      	"targets": [ 0 ],
	      	"visible": false
	    	},

				{
					// FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]: kolom No. Order cuma relevan utk Cathlab & Endoskopi
					"targets": [ 2 ],
					"visible": (typetab == 'CL' || typetab == 'Endoscopy')
				},

				{
					// FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI]: kolom Tindakan (list semua tindakan diorder) cuma relevan utk Cathlab & Endoskopi
					// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START: kolom 3 = Realisasi Tindakan, kolom 4 = Rencana Tindakan
						"targets": [ 3, 4 ],
						// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END
					"visible": (typetab == 'CL' || typetab == 'Endoscopy')
				},

				{
					// FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START
					// kolom khusus tombol PACS/Ekspertise/Label, terpisah dari kolom edit/delete order,
					// diletakkan sebelum kolom edit/delete, hanya utk tab Cathlab & Endoskopi
					"render": function( data, type, row, meta ) {
						var arrAttr = row[0];
						var arr = arrAttr.split('|');
						var ooid = arr[0];
						var pid = arr[1];
						var regnum = arr[2];
						var regpid = arr[3];
						var romid = arr[7];
						var has_pacs_flag = arr[8];
						var has_eksp_flag = arr[9];

						var btnHtml = '';

						// tombol khusus cathlab, tampil hanya jika ada radiologi_order_mst (romid) utk order ini
						if (typetab == 'CL' && romid && romid != 'null' && romid != '')
						{
							var attrCl = { 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': romid, 'data-typetab': typetab };

							var tplClLabel = $($.parseHTML(tplBtnClLabel.innerHTML.trim())).attr(attrCl);
							var tplClEksp = $($.parseHTML(tplBtnClEksp.innerHTML.trim())).attr(attrCl);
							var tplClBuatEksp = $($.parseHTML(tplBtnClBuatEksp.innerHTML.trim())).attr(attrCl);
							var tplClPacs = $($.parseHTML(tplBtnClPacs.innerHTML.trim())).attr(attrCl);

							btnHtml += tplClLabel[0].outerHTML + tplClEksp[0].outerHTML + tplClBuatEksp[0].outerHTML + tplClPacs[0].outerHTML;

							// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] START
							// tombol View Hasil hanya jika ada tindakan ber-flag ekspertise pada order ini
							if (has_eksp_flag == 't')
							{
								var tplClHasil = $($.parseHTML(tplBtnClHasil.innerHTML.trim())).attr(attrCl);
								btnHtml += tplClHasil[0].outerHTML;
							}
							// FT-247508-TC105034-Ticket_IT_Corp_-_Endoscopy[AI] END
						}

						// tombol khusus Endoskopi, reuse endpoint radiotherapy dgn romid diberi prefix 'E'
						// endoskopi TIDAK di-bridge ke radiologi_order_mst, jadi gate-nya langsung dari
						// has_pacs_flag/has_eksp_flag (flag or_tindakan), bukan dari romid
						if (typetab == 'Endoscopy' && (has_pacs_flag == 't' || has_eksp_flag == 't'))
						{
							var attrEndo = { 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab };

							if (has_pacs_flag == 't')
							{
								var tplEndoPacs = $($.parseHTML(tplBtnEndoPacs.innerHTML.trim())).attr(attrEndo);
								var tplEndoLabel = $($.parseHTML(tplBtnEndoLabel.innerHTML.trim())).attr(attrEndo);
								btnHtml += tplEndoPacs[0].outerHTML + tplEndoLabel[0].outerHTML;
							}
							if (has_eksp_flag == 't')
							{
								var tplEndoEksp = $($.parseHTML(tplBtnEndoEksp.innerHTML.trim())).attr(attrEndo);
								btnHtml += tplEndoEksp[0].outerHTML;
							}
						}

						return btnHtml;
					},
					// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START: geser 1 kolom krn tambah kolom Realisasi Tindakan
						"targets": [11],
						// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END
					"visible": (typetab == 'CL' || typetab == 'Endoscopy')
					// FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END
				},

				{
					"render": function( data, type, row, meta ) {
						var arrAttr = row[0];
						var arr = arrAttr.split('|');
						var ooid = arr[0];
						var pid = arr[1];
						var regnum = arr[2];
						var regpid = arr[3];
						var status_approve = arr[5];

		      			tpl1 = $.parseHTML(tplView.innerHTML.trim());
		      			tpl1 = $(tpl1).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			tpl2 = $.parseHTML(tplEdit.innerHTML.trim());
		      			tpl2 = $(tpl2).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			tpl3 = $.parseHTML(tplDel.innerHTML.trim());
		      			tpl3 = $(tpl3).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			return (status_approve == 0)
		      				? (tpl2[0].outerHTML + tpl3[0].outerHTML)
		      				: tpl1[0].outerHTML;
		      		},

		      		// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START: geser 1 kolom krn tambah kolom Realisasi Tindakan
			      		"targets": [12]
			      		// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END
		    	},

		    	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      	// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] START: indeks digeser 1 utk kolom setelah Tindakan
		      	{ className: "text-center", "targets": [1, 2, 6, 9, 11, 12] }
		      	// PF-248631-penyesuaian_tampilan_rencana_tindakan_Cathlab_dan_Endoskopi[AI] END
		    ],
		});
	},

	updateDatatable: function (type, param = '')
	{
		$.ajax({
			url			: _PATH+'/modules/patient/ot_labor_record',
			data 		: { cmd: 'apiGetResultPatient', type: type, pid: _PID, regpid: _REGPID, regnum: _REGNUM, param: param, JWT: _JWT},
			dataType	: 'JSON',
			type 		: 'GET',

			beforeSend	: function ()
						{
							OTLabor.openModalLoading(tplModalLoading);
						},

			complete	: function ()
						{
							OTLabor.closeModalLoading();
						},

			success 	: function (data)
						{
							$('#tbl'+type).DataTable().clear().draw();
							$('#tbl'+type).DataTable().rows.add(data);
							$('#tbl'+type).DataTable().draw();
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

	setDatatableOperation: function (data, typetab, idname)
	{
		console.log(data);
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
			"oLanguage"	:
			{
			    "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback" : function () {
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
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' }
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
						var ooid = arr[0];
						var pid = arr[1];
						var regnum = arr[2];
						var regpid = arr[3];
						var is_perjanjian = arr[4];
						var status_approve = arr[5];
						var type = arr[6];

		      			tpl1 = $.parseHTML(tplView.innerHTML.trim());
		      			tpl1 = $(tpl1).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			tpl2 = $.parseHTML(tplEdit.innerHTML.trim());
		      			tpl2 = $(tpl2).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			tpl3 = $.parseHTML(tplDel.innerHTML.trim());
		      			tpl3 = $(tpl3).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': ooid, 'data-typetab': typetab });

		      			if (status_approve == 0)
		      				return tpl2[0].outerHTML + tpl3[0].outerHTML;
		      			else
			      			return tpl1[0].outerHTML;
		      		},

		      		"targets": [8]
		    	},

		    	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 3, 6, 8] }
		    ],
		});
	},

	setDatatableLabor: function (data, typetab, idname)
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
			"oLanguage"	:
			{
			    "sSearch": '<span class="input-group-addon"><i class="glyphicon glyphicon-search"></i></span>'
			},

			// load datatable helper
			"preDrawCallback" : function () {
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
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' },
				{ defaultContent:'' }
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
						var orvkid = arr[0];
						var pid = arr[1];
						var regnum = arr[2];
						var regpid = arr[3];
						var sudah_tdk = arr[4];

		      			tpl1 = $.parseHTML(tplView.innerHTML.trim());
		      			tpl1 = $(tpl1).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': orvkid, 'data-typetab': typetab });

		      			tpl2 = $.parseHTML(tplEdit.innerHTML.trim());
		      			tpl2 = $(tpl2).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': orvkid, 'data-typetab': typetab });

		      			tpl3 = $.parseHTML(tplDel.innerHTML.trim());
		      			tpl3 = $(tpl3).attr({ 'data-regpid': regpid, 'data-regnum': regnum, 'data-pid': pid, 'data-idorder': orvkid, 'data-typetab': typetab });

		      			if (sudah_tdk > 0)
			      			return tpl1[0].outerHTML;
		      			else
		      				return tpl1[0].outerHTML + tpl2[0].outerHTML + tpl3[0].outerHTML;
		      		},

		      		"targets": [4]
		    	},

		    	// set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
	      		{ className: "text-center", "targets": [1, 4] }
		    ],
		});
	},

	setDatatableRdt: function(data, typetab, idname){
		//console.log(data);
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		OTLabor.dtRdt = $(idname).dataTable({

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
				{
					className: 'details-control',
					orderable: false,
					defaultContent:''
				},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},				
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
        {defaultContent:''}, // E-Sign
				{defaultContent:''},
			],

			"columnDefs": [
        {
          "targets": [ 11, 12, 13 ], // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] : +13 kolom View PACS
          "className": 'text-center',
        },
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
	      {
	      	"targets": [ 1 ],
          "createdCell":  function (td, cellData, rowData, row, col) {
          	$(td).attr('data-idtab', 'Rdt'); 
        	}
	      },
				{
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

            let tplRender = '';

				tpl = $.parseHTML(tplBtnRadPrint.innerHTML.trim());
				tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
            //tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

            tpl2 = $.parseHTML(tplBtnRadPrint2.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});

			tpl3 = $.parseHTML(tplBtnRadPic.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});

            // if(arr[5]=='t') return tpl[0].outerHTML;
            // else return 'Belum ada hasil';           
            tpl_del = $.parseHTML(tplBtnRadDel.innerHTML.trim());
            tpl_del = $(tpl_del).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab });

            let esign_data = row[13].split('|');
            let esignStatus = parseInt(esign_data[0]);
            let dataSigner = esign_data[esign_data.length - 1];
            tplEsignRequest = $.parseHTML(tplBtnEsignRequest.innerHTML.trim());
            tplEsignRequest = $(tplEsignRequest).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign': row[13], 'data-esign-source': 'radiologi' });

            tplEsignSign = $.parseHTML(tplBtnEsignSign.innerHTML.trim());
            tplEsignSign = $(tplEsignSign).attr({ 'data-regpid': arr[3], 'data-idorder': arr[0], 'data-idsource': 'radiologi', 'data-signer': dataSigner });

            tplEsignCheckStatus = $.parseHTML(tplBtnEsignCheckStatus.innerHTML.trim());
            tplEsignCheckStatus = $(tplEsignCheckStatus).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'radiologi' });

            tplEsignDoc = $.parseHTML(tplBtnEsignDoc.innerHTML.trim());
            tplEsignDoc = $(tplEsignDoc).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'radiologi', 'data-esign-regpid': arr[3] });

            // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
            // Kolom aksi (print/status/hapus) -> tombol View dipindah ke kolom terpisah (target 12)
	      		if (arr[5]=='t') {
              tplRender = tpl[0].outerHTML+' '+tpl2[0].outerHTML;

              if (esignStatus < 0) {
                tplRender =  tplRender;
              } else if (esignStatus < 2) {
                tplRender = tplEsignSign[0].outerHTML + tplRender;
                tplRender = tplEsignCheckStatus[0].outerHTML + tplRender;
              } else {
                tplRender =  tplRender;
              }
            }else{
              if(arr[5] == 't'){
                tplRender = '<span class="text-muted">Belum Ada Hasil</span>';
              }else{
                tplRender = '<span class="text-muted">Belum Dikonfirmasi</span> ' + tpl_del[0].outerHTML;
              }
            }

            return '<div class="flex-center" style="display:flex;flex-wrap:wrap;gap:4px;justify-content:center;align-items:center;">'+tplRender+'</div>';
            // FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
	      	},
	      	"targets": [13]
	      },
	      {
	      	// FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] START
	      	// Kolom baru "View PACS": tombol View PACS / View Ekspertise / Cetak Label PACS (terpisah dari kolom aksi)
	      	"render": function( data, type, row, meta ) {
	      		var arr = row[0].split('|');
	      		var btnViewExtra = '';
	      		if (arr[6] == '1') {
	      			var tplPacs = $.parseHTML(tplBtnRadPacs.innerHTML.trim());
	      			tplPacs = $(tplPacs).attr({ 'data-idorder': arr[0], 'data-regpid': arr[3] });
	      			btnViewExtra += tplPacs[0].outerHTML;
	      		}
	      		if (arr[7] == '1') {
	      			var tplEksp = $.parseHTML(tplBtnRadEksp.innerHTML.trim());
	      			tplEksp = $(tplEksp).attr({ 'data-idorder': arr[0], 'data-regpid': arr[3] });
	      			btnViewExtra += tplEksp[0].outerHTML;
	      		}
	      		if (arr[8] == '1') {
	      			var tplLabelPacs = $.parseHTML(tplBtnRadLabelPacs.innerHTML.trim());
	      			tplLabelPacs = $(tplLabelPacs).attr({ 'data-idorder': arr[0], 'data-regpid': arr[3] });
	      			btnViewExtra += tplLabelPacs[0].outerHTML;
	      		}
	      		if (btnViewExtra == '') btnViewExtra = '<span class="text-muted">-</span>';
	      		return '<div class="flex-center" style="display:flex;flex-wrap:wrap;gap:4px;justify-content:center;align-items:center;">'+btnViewExtra+'</div>';
	      	},
	      	"targets": [12]
	      	// FT-223798-TC91360-CR_2404_-_integrasi_CT_SIM_teraMedik_-_PACS[AI] END
	      }
	    ],

		});
	},

	setDatatableAll: function (data, typetab, idname)
	{
		var datatableHelper			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		OTLabor.dtAll = $(idname).dataTable({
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
				{defaultContent:''},
				{defaultContent:''}
			],

			"iDisplayLength": 500,

			"columnDefs": [
				{
	      			"targets": [ 0 ],
          			"visible": false
	      		},

				{
	      			"render": function( data, type, row, meta ) {
	      				var arrAttr = row[0];
	      				var arrfrs = arrAttr.split('|');
	      				var arr = data.split('|');

	      				if (arr[0] == 'f') return '<input type="checkbox" class="is_confirmed" name="is_confirmed['+arrfrs[0]+']" id="is_confirmed_'+arrfrs[0]+'" value="'+arrfrs[0]+'" />';
	      				else return arr[1];
	      			},

	      			"targets": [1]
	      		}
	    	]
		});
	},

	ShowFormOrder: function (mdl, idorder)
	{
		console.log(mdl);

		$("#myModal").modal({
			remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_ot_labor_form&from=ot_labor&mdl='+mdl+'&idorder='+idorder+'&regpid='+_REGPID
		});

		setTimeout(function() { 
			/* 01092020 */
    	$('#checkbox_perjanjian').removeClass('hidden')

	      if ( _ISINPATIENT !== 't' ) {
	         $('input[id=is_perjanjian]').prop('checked', false);
	      };
				//checkJanji();
	      /* 01092020 */
	  }, 2500);
    	$('#myModal .modal-dialog').addClass('modal-xl');

    	
	},

	delOperation: function (val, typetab, pid, regpid, regnum, idorder) {
		$.ajax({
			url			: _PATH+'/modules/patient/ot_labor_record',
			data 		: { cmd: 'apiDelOrder', val: val, type: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder, JWT: _JWT },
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
								getToken(_JWT, 'OTLabor', 'delOperation', { val: val, typetab: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder });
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
									content = 'Order Tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir!';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'approve' )
								{
									content = 'Order Tidak Bisa Dihapus ! Orderan Sudah Diverifikasi';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Order Berhasil Dihapus';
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

								OTLabor.updateDatatable(typetab, 'reload');
							}
						 },

			async 		: false,
			cache		: false
		});
	},

	delLabor: function (val, typetab, pid, regpid, regnum, idorder) {
		$.ajax({
			url			: _PATH+'/modules/patient/ot_labor_record',
			data 		: { cmd: 'apiDelOrder', val: val, type: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder, JWT: _JWT },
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
								getToken(_JWT, 'OTLabor', 'delLabor', { val: val, typetab: typetab, pid: pid, regpid: regpid, regnum: regnum, idorder: idorder });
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
									content = 'Order Tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir!';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'tindakan' )
								{
									content = 'Order Tidak Bisa Dihapus ! Sudah Ada Tindakan';
									color = "#3276B1";
									icon = "fa fa-bell swing animated";
								}
								else if ( data.status == 'failed' )
								{
									content = 'Failed!';
									color = "#C46A69";
									icon = "fa fa-warning shake animated";
								}
								else if ( data.status == 'success' )
								{
									content = 'Order Berhasil Dihapus';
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

								OTLabor.updateDatatable(typetab, 'reload');
							}
						 },

			async 		: false,
			cache		: false
		});
	},

	saveBillConfirmation: function (arr)
	{
		$.ajax({
			url			: _PATH+'/modules/patient/ot_labor_record',
			data 		: { cmd: 'apiUpdateBillConfirmation', arr: arr, pid: _PID, regpid: _REGPID, regnum: _REGNUM, JWT: _JWT },
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType 	: 'JSON',

			beforeSend	: function ()
						{
							OTLabor.openModalLoading(tplModalLoading);
						},

			complete	: function ()
						{
							OTLabor.closeModalLoading();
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
								getToken(_JWT, 'OTLabor', 'saveBillConfirmation', { arr: arr });
								return false;
							}
							else
								OTLabor.updateDatatable('All', 'reload');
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
		}
		else
		{
			$('#divOrder').removeClass('hidden');
			$('#divOrder').addClass('pull-right');
		}
	},

	openModalLoading: function (tpl)
	{
		if ( tpl )
		{
			if(tpl.length == '2'){
				tpl=tpl[0];
			}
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

  	closeModalLoading: function ()
  	{
	  	setTimeout(function()
	  	{
			$('#myModalLoading').modal('hide');
			$("body.modal-open").removeAttr("style");
  			$("body").removeClass("modal-open");
  		}, 333);

  		// init tooltip
		$('[rel=tooltip]').tooltip();
	}
};

$(document).ready(function ()
{

	OTLabor.init();
});

function reloadTab ()
{
	OTLabor.updateDatatable('Labor', 'reload');
}
