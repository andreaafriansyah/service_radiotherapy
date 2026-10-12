var DoctorWorklist = {

	configs: {
		count_data: 10,
	},

	init: function() {
		this.templateList();
		this.initModalConfig();
		//this.getData('out','table_out');
		var active_tab = $('#tab_list').find('li.active a');
        var aktif = $(active_tab[0]).attr('data-id');
        this.getData(aktif,'table_'+aktif);
		// init select2
		$('.select2').select2();
		// init tooltip
		$('[rel=tooltip]').tooltip();
		this.initEvent();
		this.hideTabAllRanap();
		this.initDatePicker();

		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
		DoctorWorklist.getVerifikasiDashboard(); // QC: badge tab Verifikasi & sub-tab harus langsung kelihatan sejak halaman dibuka, tidak perlu klik dulu
		if ( typeof _VERIF_NOTIF !== 'undefined' && _VERIF_NOTIF && _VERIF_NOTIF.show ) {
			DoctorWorklist.showVerifikasiLoginNotif(_VERIF_NOTIF.total);
		}
		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END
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
	templateList: function() {
		// COMMON TEMPLATE
		var tplBtnCallPatient, tplBtnStopEnc, tplBtnStartEnc, tplBtnViewProfile, tplSearchIcon,tplBtnHoldPatient;

		// MODAL TEMPLATE
		var tplModalCallPatient, tplModalLoading, tplStopConsul, tplResultMustacheStopConsult;
	},

	initModalConfig: function() {
		$(document).on('show.bs.modal', '.modal', this.centerModal);
		$(document).on('hidden.bs.modal', '.modal', function(){
			$(this).data('bs.modal',null);
		});
	},

	initEvent: function() {
		// tab click
		$('#tab_list a').off('click').on('click', function(){
			var id = $(this).attr('data-id');

			/* myTask : autorefresh worklist */
			// if ( _interval ){
   //      clearInterval(_interval);
   //    }

			// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: tab Verifikasi punya dashboard + sub-tab sendiri
			if ( id === 'verifikasi' ) {
				DoctorWorklist.initVerifikasiTab();
			} else {
				DoctorWorklist.getData(id,'table_'+id);
			}
		});

		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
		$('#subtab_verifikasi a').off('click').on('click', function(){
			var vtype = $(this).attr('data-vtype');
			DoctorWorklist.getData(vtype,'table_'+vtype);
		});
		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

		// FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
		$(document).off('click', '.lihat-sbar-belum-verif').on('click', '.lihat-sbar-belum-verif', function(){
			var regpid = $(this).attr('data-regpid');
			DoctorWorklist.showSbarBelumVerif(regpid);
		});
		// FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
		// klik angka "SOAP/Dokumen Belum Diverifikasi" -> popup list tanggal
		$(document).off('click', '.lihat-verif-tanggal').on('click', '.lihat-verif-tanggal', function(){
			var jenis  = $(this).attr('data-jenis');
			var regpid = $(this).attr('data-regpid');
			DoctorWorklist.showVerifTanggalPopup(jenis, regpid);
		});

		// tombol POSTING di popup list tanggal
		$(document).off('click', '.btn-posting-verif-tanggal').on('click', '.btn-posting-verif-tanggal', function(){
			var $btn    = $(this);
			var jenis   = $btn.attr('data-jenis');
			var regpid  = $btn.attr('data-regpid');
			var tanggal = $btn.attr('data-tanggal');
			var label   = $btn.attr('data-label');

			if ( jenis === 'dokumen' ) {
				popConfirm('Verifikasi seluruh Dokumen tanggal '+label+' ?', function(confirm){
					if ( confirm == 'Yes' ) {
						$btn.prop('disabled', true); // QC: cegah klik ganda saat proses berjalan
						DoctorWorklist.submitPostingVerifDokumen(regpid, tanggal, $btn);
					}
				});
			} else {
				DoctorWorklist.showVerifikasiSoapCatatan(regpid, tanggal, label);
			}
		});

		// tombol VERIFIKASI di popup catatan Verifikasi SOAP
		$(document).off('click', '#btnSimpanVerifSoap').on('click', '#btnSimpanVerifSoap', function(){
			var $btn    = $(this).prop('disabled', true); // QC: cegah klik ganda saat proses berjalan
			var regpid  = $('#verif_soap_regpid').val();
			var tanggal = $('#verif_soap_tanggal').val();
			var catatan = $('#verif_soap_catatan').val();
			DoctorWorklist.submitPostingVerifSoap(regpid, tanggal, catatan, $btn);
		});

		// QC: tombol Verifikasi/Revisi langsung dikunci begitu diklik - cegah aksi ganda/beralih ke entry lain selagi proses berjalan
		$(document).off('click', '.sbar-fungsi-verifikasi').on('click', '.sbar-fungsi-verifikasi', function(){
			var sbarid   = $(this).attr('data-sbarid');
			var $buttons = $(this).closest('.sbar-worklist-card').find('.sbar-fungsi-verifikasi, .sbar-fungsi-revisi');
			$buttons.prop('disabled', true);
			DoctorWorklist._pendingSbarButtons = $buttons;
			popConfirm('Verifikasi SBAR ini ?', function(confirm){
				if ( confirm == 'Yes' ) {
					DoctorWorklist.submitVerifikasiSbar(sbarid);
				} else {
					$buttons.prop('disabled', false);
				}
			});
		});

		$(document).off('click', '.sbar-fungsi-revisi').on('click', '.sbar-fungsi-revisi', function(){
			var sbarid   = $(this).attr('data-sbarid');
			var $buttons = $(this).closest('.sbar-worklist-card').find('.sbar-fungsi-verifikasi, .sbar-fungsi-revisi');
			$buttons.prop('disabled', true);
			DoctorWorklist._pendingSbarButtons = $buttons; // dipakai submitRevisiSbar / cancel untuk re-enable
			$('#myModal').one('hidden.bs.modal', function(){ $buttons.prop('disabled', false); });
			DoctorWorklist.showRevisiSbarCatatan(sbarid);
		});

		$(document).off('click', '#btnSimpanRevisiSbar').on('click', '#btnSimpanRevisiSbar', function(){
			var sbarid  = $('#revisi_sbar_id').val();
			var catatan = $('#revisi_sbar_catatan').val();
			if ( $.trim(catatan) == '' ) {
				$.bigBox({title: 'Warning', content: 'Catatan revisi tidak boleh kosong', color: '#E43C3A', icon: 'fa fa-warning shake animated', sound: false});
				return false;
			}
			DoctorWorklist.submitRevisiSbar(sbarid, catatan);
		});
		// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

		//RELOAD STAT
		$( "#stat" ).change(function() {
			DoctorWorklist.openModal(tplModalLoading);
			DoctorWorklist.init();
			DoctorWorklist.closeModal();
			return false;
		  // alert( "Handler for .change() called." );
		});

		$( "#tanggal" ).change(function() {
			let id_baru = 'out';
			var tanggal = $('#tanggal').val();
  			$.ajax({
	        url     : _PATH + '/modules/doctor/doctor_worklist',
	        dataType  : 'JSON',
	        type    : 'GET',
	        data    : {cmd:'apiAlternateIndex',tanggal:tanggal},       
	        success   : function(d) {
						$('#myTab1').html(d.tab);
						$("#id_jadwal").val(d.dsid);
						DoctorWorklist.getData(id_baru,'table_'+id_baru);
					}
      });

		});

		// call patient
		$('#table_out').off('click', '#callPatient').on('click', '#callPatient', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			var num 		= $(this).attr('data-num');
			var nomor 		= $(this).attr('data-num');
			var plid 		= $(this).attr('data-plid');
			var poli 		= $(this).attr('data-suara-poli');
			var dsid 		= $(this).attr('data-dsid');
			var is_spesialis 		= $(this).attr('data-spesialis');
			// DoctorWorklist.callQueue(num,regpid);

			$.ajax({
	        url:"?mod=patient_no_auth&cmd=send_queue_mobile",
	        data: {
	                no_antrian:num,
	                regpid:regpid,
	                dsid:dsid,
	              },
	        success:function(val){
           return true;
	        },
	        error: function(err) {
           	alert('Update Antrian ke Mobile Gagal.');
          }
	    });

			//CALL VIA NODE JS
			DoctorWorklist.openModal('tplModalCallPatient');
			callPatient({
				nomor,
        regpid,
        plid,
        poli,
        dsid,
        is_spesialis,
      }).finally(() => DoctorWorklist.closeModal());
			//CALL VIA NODE JS

			return false;
		});

		// stop encounter
		$('#table_out').off('click', '#stopEnc').on('click', '#stopEnc', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');	
			DoctorWorklist.actionEncounter(regpid,2);
			return false;
		});

		// start encounter
		$('#table_out').off('click', '#startEnc').on('click', '#startEnc', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			DoctorWorklist.actionEncounter(regpid,1);
			return false;
		});

		// hold by doctor
		$('#table_out').off('click', '#holdPatient').on('click', '#holdPatient', function(){
			var regpid 	= $(this).attr('data-regpid');
			var pid 		= $(this).attr('data-pid');
			DoctorWorklist.actionEncounter(regpid,4);
			return false;
		});

		$('#table_pengganti').off('click', '#stopEnc').on('click', '#stopEnc', function ()
		{
        var regpid      = $(this).attr('data-regpid');
        var pid                 = $(this).attr('data-pid');
        var regnum      = $(this).attr('data-regnum');

        DoctorWorklist.actionEncounter(regpid, 2);
        return false;
		});

		// start encounter
		$('#table_pengganti').off('click', '#startEnc').on('click', '#startEnc', function ()
		{
        var regpid      = $(this).attr('data-regpid');
        var pid                 = $(this).attr('data-pid');
        var regnum      = $(this).attr('data-regnum');

        DoctorWorklist.actionEncounter(regpid, 1);
        return false;
		});

			// hold by doctor
		$('#table_pengganti').off('click', '#holdPatient').on('click', '#holdPatient', function ()
		{
        var regpid      = $(this).attr('data-regpid');
        var pid                 = $(this).attr('data-pid');
        var regnum      = $(this).attr('data-regnum');

        DoctorWorklist.actionEncounter(regpid, 4);
        return false;
		});

    // modal, info doctor consult
    $(document).off('click', '#finish-konsul-from_dpjp').on('click', '#finish-konsul-from_dpjp', function(){
      var regpid  = $(this).attr('data-regpid');
      var doctor_id = $(this).attr('data-doctor_id');

      $.ajax({
        url     : _PATH + '/modules/doctor/doctor_worklist',
        dataType  : 'JSON',
        type    : 'GET',
        data    : {cmd:'apiGetPatientReferralFromDPJP', regpid:regpid, doctor_id: doctor_id, JWT:_JWT},       
        async   : false,
        cache   : false,
        success   : function(d) {
                DoctorWorklist.openModal(tplStopConsul);

                var tplData = tplResultMustacheStopConsult.innerHTML.trim();
                var html    = Mustache.render(tplData, d.data);

                $('#bodyStopConsultFromDPJP').html(html);
              }       
      });     

      return false;
    });

    // action multiple save consult, from dpjp
    $(document).off('click', '#saveStopConsult').on('click', '#saveStopConsult', function(){
      var arr = [], arr_regpid = [], arr_pid = [];
      var is_check = 'f';

      $('input:checkbox.clstop').each(function () {        
         if(this.checked) {
          arr.push($(this).val());
          arr_regpid.push($('input[name="regpid['+$(this).val()+']"]').val());
          arr_pid.push($('input[name="pid['+$(this).val()+']"]').val());
          is_check = 't';
         }
      });

      if(is_check == 'f') {
        $.bigBox({
                  title : 'Gagal Stop Konsultasi!',
                  content : 'Tidak ada data konsul yang dipilih.',
                  color : '#739E73',
                  icon : 'fa fa-warning shake animated',
                  timeout : 3000
                });

                return false;
      }

      popConfirm('Konsul telah selesai?', function(e){
        if ( e == 'Yes' ) {
          $.ajax({
            url     : _PATH+'/modules/doctor/doctor_worklist',
            data    : {cmd:'apiMultpleFinishKonsul', regpid:arr_regpid, pid:arr_pid, kdid:arr, JWT:_JWT},
            type    : 'GET', // typena bisana GET uy ga bisa POST
            dataType: 'JSON',
            beforeSend: function() {
              DoctorWorklist.openModal(tplModalLoading);
            },
            complete: function() {
              DoctorWorklist.closeModal();
            },
            error   : function(req, stat, err){
                        alert('Something wrong while retrieving data');
                        return false;
                    },
            success : function(data){
                        if ( data.success ) {
                          DoctorWorklist.updateDatatable('inp');
                        } else {
                          $.bigBox({
                            title : "Proses Gagal",
                            content : data.msg,
                            color : "#E43C3A",
                            icon : "fa fa-warning shake animated"
                          });
                          return false;
                        }
                    },
            async   : false,
            cache   : false
          });
        } else {
          return false;
        }
      });

      return false;
    });

		/* finish konsul */
		$(document).off('click', '#finish-konsul').on('click', '#finish-konsul', function(){
			var pid 		= $(this).attr('data-pid');
			var regpid 	= $(this).attr('data-regpid');
			var kdid 		= $(this).attr('data-kdid');

			popConfirm('Konsul telah selesai?', function(e){
				if ( e == 'Yes' ) {
					$.ajax({
						url			: _PATH+'/modules/doctor/doctor_worklist',
						data 		: {cmd:'apiFinishKonsul', regpid:regpid, pid:pid, kdid:kdid, JWT:_JWT},
						type 		: 'GET', // typena bisana GET uy ga bisa POST
						dataType: 'JSON',
						beforeSend: function() {
							DoctorWorklist.openModal(tplModalLoading);
						},
						complete: function() {
							DoctorWorklist.closeModal();
						},
						error		: function(req, stat, err){
												alert('Something wrong while retrieving data');
												return false;
									  },
						success	: function(data){
												if ( data.success ) {
													DoctorWorklist.updateDatatable('ref');
												} else {
													$.bigBox({
														title : "Proses Gagal",
														content : data.msg,
														color : "#E43C3A",
														icon : "fa fa-warning shake animated"
													});
													return false;
												}
									  },
						async 	: false,
						cache		: false
					});
				} else {
					return false;
				}
			});
		});

		$('#title-worklist').append(`&emsp;<span id="reload-window" class="pointer fa fa-refresh" onclick="window.location.reload();"></span>`); 

		if (notif_verif) {
			$('#title-worklist').append(`<span id="verif-soap-worklist" class="text-danger pointer">&emsp;*${notif_verif}</span>`); 
		}

		$('#verif-soap-worklist').off('click').on('click', DoctorWorklist.handleGetVerifSoapList);
	},

	hideTabAllRanap: function() {

		if( _ISDOCTOR == 't' && _TMID == 12 )
		{
			$('#div_ranap').removeClass('hidden');
		}
		else
		{
			$('#div_ranap').addClass('hidden');
		}
	},

	getData: function(type,id) {
		this.initGetNotification();
		var stat = $("#stat").val();
		var id_jadwal = $("#id_jadwal").val();
		var tanggal = $('#tanggal').val();
		getTotal(type);
		
		if(type === 'inp'){
			getDetailRoom()
			show_room(-1);
		}

		if(type == 'out'){
			$('#inputTanggal').css('display','')
		}else{
			$('#inputTanggal').css('display','none')
		}
		$.ajax({
			url			: _PATH+'/modules/doctor/doctor_worklist',
			data 		: {cmd:'apiGetPatient', type:type,stat:stat,id_jadwal:id_jadwal, JWT:_JWT,tanggal:tanggal},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			async 	: false,
			dataType: 'JSON',
			beforeSend: function(x) {
				DoctorWorklist.openModal(tplModalLoading);
			},
			complete: function() {
				DoctorWorklist.closeModal();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {
										getToken(_JWT,'DoctorWorklist','getData',{type:type,id:id});
										return false;
									} else {
										if ( ! $.fn.DataTable.isDataTable( '#'+id ) ) {
											var func = 'setDatatable_'+type;
											DoctorWorklist[func](id,data);
										} else {
                      DoctorWorklist.updateDatatable(type);
                    }

                    /* myTask : autorefresh worklist */
                    // _interval = setInterval(function(){ DoctorWorklist.updateDatatable(type); }, 60000);
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	setDatatable_out: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			"order": [[_OUT_ORDER_BY, 'asc']], // order by col index
			"pageLength": 100, // default 100 rows

			// set default value
			"columns": [
				{defaultContent:''}, // ID Plasma
				{defaultContent:''}, // No Antrian
				{defaultContent:''}, // Single Queue
				{defaultContent:''}, // No Urut
				{defaultContent:''}, // Record #
				{defaultContent:''}, // Name
				{defaultContent:''}, // Gender - Age
				{defaultContent:''}, // Reg. Type
				{defaultContent:''}, // Guarantor
				{defaultContent:''}, // Departemen
				{defaultContent:''}, // Schedule
				{defaultContent:''}, // Status
				{defaultContent:''}, // Encounter
				{defaultContent:''}, // Action
			],
			
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim()
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			// targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
			"columnDefs": [
				// custom value
				// referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
				{
					targets: [0],
					visible: false,
				},
				{
					targets: [1],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					visible: (USE_NOMOR_ANTRIAN == 't'),
				},
				{
					targets: [2],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
				},
	      		{
					targets: [3],
					className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					visible: (USE_NOMOR_ANTRIAN != 't'),
				},
				{
					targets: [10],
					visible: false,
				},
				{
					targets: [11],
					visible: false,
	      			className: "text-center", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					render: function (data, type, row, meta) {
						let sch = data.split('|');
						let is_vip = sch[4];
						sch = sch.splice(0, 4).map((tm) => tm.padStart(2, '0'));
						let txt = `${sch[0]}:${sch[1]} - ${sch[2]}:${sch[3]}`;
						if (is_vip == 't') txt = ` <font color="red">[Eksekutif]</font><br>` + txt;
						return txt;
					},
				},
				{
					targets: [6],
					render: function( data, type, row, meta ) {
						var spl 		= row[13].split('|');
						var regpid 	= spl[0];
						var pid 		= spl[1];
						var regnum 	= spl[2];
						var is_prioritas = spl[4];
						var is_rujuk = row[19]
						var nama_perujuk = row[20]
					
						if (is_prioritas == 't') data = `<font color="red">[Prioritas]</font><br>${data}`;
						if (is_rujuk == 't' && nama_perujuk != ''){
							data += `<br><font color="red">Rujuk Internal dari : ${nama_perujuk}</font>`;
						}else if(is_rujuk == 'f' && nama_perujuk != '' && nama_perujuk){
							data += `<br><font color="red">Konsul Internal dari : ${nama_perujuk}</font>`;
						}
							
						if(regpid=='NULL' || regpid=='') return data;
						else {
							var patient_status = row[12];
							if (['Engaged', 'Completed'].includes(patient_status) || USE_KONSEP_BLOCKING_ENCOUNTER != 't') {
								return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="View Soap" rel="tooltip">' +data+ '</a>';
							} else {
								return `<div title="Silahkan mulai periksa pasien sebelum membuka modul pasien ini!" rel="tooltip">${data}</div>`;
							}
						}
					} /*end render*/
				},
				{
					targets: [11],
					className: "text-left", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					render: function( data, type, row, meta ) {
						var spl = data.split('|');
						var tpl = $.parseHTML(tplBtnViewProfile.innerHTML.trim());
						var regpid 	= spl[0];

						var genid 	= spl[3];
					
						if ( regpid.length > 0 ) {
							tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?regpid='+regpid});
							if ( genid > 0 ) {
								tpl =  '&nbsp;<a rel="tooltip" title="Vital signs has filled"><i class="fa fa-check"></i></a>';
							} else {
								tpl = '';
							}
							return tpl;
						}
					} // end render
				},
				{
					targets: [12],
					render: function( data, type, row, meta ) {
						var cls = 'default';
						if ( data == 'Waiting' ){
							if(row[8] == 'Perjanjian - On-call'){
								data = 'Perjanjian';
								cls = 'danger';
							}else{
								data = 'Menunggu';
								cls = 'primary';
							}
						}
						else if ( data == 'Discharged' ){
							data = 'Selesai';
							cls = 'success';
						}
						else if ( data == 'Completed' ){
							data = 'Selesai';
							cls = 'success';
						}
						else if ( data == 'Engaged' ){
							data = 'Sedang Diperiksa';
							cls = 'warning';
						}
						else if ( data == 'Hold By Doctor' ){
							cls = 'warning';
						}
						return '<span class="label label-'+cls+'">' + data + '</span>';
					} // end render
				},
				{
					targets: [13],
					className: "text-left", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
					render: function( data, type, row, meta ) {
						var spl = data.split('|');
						var tpl = $.parseHTML(tplBtnViewProfile.innerHTML.trim());
						var regpid 	= spl[0];
						var genid 	= spl[3];
					
						if ( regpid.length > 0 ) {
							tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?regpid='+regpid});
							if ( genid > 0 ) {
								tpl =  '&nbsp;<a rel="tooltip" title="Vital signs has filled"><i class="fa fa-check"></i></a>';
							} else {
								tpl = '';
							}
							return tpl;
						}
					} // end render
				},
				{
					targets: [14],
					render: function( data, type, row, meta ) {
						var spl 		= row[13].split('|');
						var regpid 	= spl[0];
						var pid 		= spl[1];
						// var no 			= ('000' + row[1]).slice(-3);

						var no 			= row[3];
						var single_antrian = row[2];
						var check 	= true;
						var status 	= row[12];
						var plid 	= row[15];
						var suara_poli 	= row[16];
						var dsid 	= row[17];
						var is_spesialis 	= row[18];
						var asal_regis 	= row[9];

						var tpl;
					
								if(asal_regis !== 'Perjanjian - On-call'){
							if ( status == 'Waiting' || status == 'Hold' || status == 'Hold By Doctor') {
								var call = $.parseHTML(tplBtnCallPatient.innerHTML.trim());
										var strt = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
										var hld = $.parseHTML(tplBtnHoldPatient.innerHTML.trim());


										$(call).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':single_antrian, 'data-plid':plid, 'data-suara-poli':suara_poli, 'data-spesialis':is_spesialis, 'data-dsid':dsid}),
										$(strt).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no});
										$(hld).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no});

								tpl = call[0].outerHTML + ' &nbsp; ' + strt[0].outerHTML + ' &nbsp; ' + hld[0].outerHTML ;
							} else if ( status == 'Engaged' ) {
								tpl = $.parseHTML(tplBtnStopEnc.innerHTML.trim());
								tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});

								var call = $.parseHTML(tplBtnCallPatient.innerHTML.trim());
								$(call).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':single_antrian, 'data-plid':plid, 'data-suara-poli':suara_poli, 'data-spesialis':is_spesialis, 'data-dsid':dsid}),

								tpl = call[0].outerHTML + ' &nbsp; ' + tpl[0].outerHTML;
							} else if ( status == 'Completed' ) {
								tpl = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
								tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});
								tpl = tpl[0].outerHTML;
							} else if ( status == 'Discharged' ) {
								check = false;
							}
						}


						if ( check )
							return tpl;
						else
							return '';
					} // end render
				}
	    ]

		});
	},

	setDatatable_pengganti: function(id,data){
                // declare variable untuk datatable responsive helper
                var datatableHelper = undefined;
                var breakpointDefinition = {tablet : 1024, phone : 480};

                $('#'+id).dataTable({
                        // custom tampilan datatable toolbar dengan menggunan class bootstrap
                        "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
                                                        "t"+
                                                        "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
                        // set autowidth
                        "autoWidth" : true,
                        "processing" : true,

                        // set default value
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
                                {defaultContent:''}
                        ],

                        // custom label search dengan glyphicon
                        "oLanguage": {
                            "sSearch": tplSearchIcon.innerHTML.trim()
                        },
                        // load datatable helper
                        "preDrawCallback" : function() {
                                // Initialize the responsive datatables helper once.
                                if (!datatableHelper) {
                                        datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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

                        // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
                        "columnDefs": [
                                // custom value
                                // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
                                {
                                        targets: [0],
                                        render: function( data, type, row, meta ) {
                                                return data;
                                        }
                                },
																{
										  		        targets: [0],
										      		    visible: false,
											        	},

                                {
                                        targets: [4],
                                        render: function( data, type, row, meta ) {
                                                var spl                 = row[9].split('|');
                        var regpid      = spl[0];
                        var pid                 = spl[1];
                        var regnum      = spl[2];
                        var status      = row[8];
                        //if(regpid=='NULL' || regpid=='' || status=='Waiting') return data;
                        //else 
												return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="View Soap" rel="tooltip">' +data+ '</a>';
                                        } /*end render*/
                                },
              {
                targets: [8],
                render: function( data, type, row, meta ) {
                        var cls = 'default';
                        if ( data == 'Waiting' )
                                cls = 'primary';
                        else if ( data == 'Discharged' )
                                cls = 'danger';
                        else if ( data == 'Completed' )
                                cls = 'success';
                        else if ( data == 'Engaged' )
                                cls = 'warning';
                        else if ( data == 'Hold By Doctor' )
                                cls = 'warning';
                        return '<span class="label label-'+cls+'">' + data + '</span>';
                } // end render
              },
              {
                targets: [9],
                className: "text-left", // set align : pakai className, text-left, text-right, text-center. no-wrap : text-nowrap
                render: function( data, type, row, meta ) {
                        var spl = data.split('|');
                        var tpl = $.parseHTML(tplBtnViewProfile.innerHTML.trim());
                        var regpid      = spl[0];
                        var genid       = spl[3];

                        if ( regpid.length > 0 ) {
                                tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?regpid='+regpid});
                                if ( genid > 0 ) {
                                        tpl =  '&nbsp;<a rel="tooltip" title="Vital signs has filled"><i class="fa fa-check"></i></a>';
                                } else {
                                        tpl = '';
                                }
                                return tpl;
                        }
                } // end render
              },
              {
                targets: [10],
                render: function( data, type, row, meta ) {

                        var spl                 = row[9].split('|');
                        var regpid      = spl[0];
                        var pid                 = spl[1];
                        var regnum      = spl[2];
                        var no                  = ('000' + row[2]).slice(-3);
                        var check       = true;
                        var status      = row[8];
                        var tpl;

                        if ( status == 'Waiting' || status == 'Hold' || status == 'Hold By Doctor') {
                                //var call = $.parseHTML(tplBtnCallPatient.innerHTML.trim());
                                                        var strt = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
                                                        var hld = $.parseHTML(tplBtnHoldPatient.innerHTML.trim());

                                                        //$(call).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regnum':regnum}),
                                                        $(strt).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regnum':regnum});
                                                        $(hld).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no, 'data-regnum':regnum});

                                //tpl = call[0].outerHTML + ' &nbsp; ' + strt[0].outerHTML + ' &nbsp; ' + hld[0].outerHTML ;
                                tpl = strt[0].outerHTML + ' &nbsp; ' + hld[0].outerHTML ;
                        } else if ( status == 'Engaged' ) {
                                tpl = $.parseHTML(tplBtnStopEnc.innerHTML.trim());
                                tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid, 'data-regnum':regnum});
                                tpl = tpl[0].outerHTML;
                        } else if ( status == 'Completed' ) {
                                tpl = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
                                tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid, 'data-regnum':regnum});
                                tpl = tpl[0].outerHTML;
                        } else if ( status == 'Discharged' ) {
                                check = false;
                        }

                        if ( check )
                                return tpl;
                        else
                                return '';
                } // end render
              }
            ]

                });
        },

  setDatatable_odc: function(id,data){
    // declare variable untuk datatable responsive helper
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

    $('#'+id).dataTable({
      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      // set autowidth
      "autoWidth" : true,
      "processing" : true,

      // set default value
      "columns": [
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''},
        {defaultContent:''}
      ],
      
      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": tplSearchIcon.innerHTML.trim()
      },
      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          targets: [1],
          render: function( data, type, row, meta ) {
            var spl     = row[3].split('|');
            var regpid  = spl[0];
            var pid     = spl[1];
            var regnum  = spl[2];
            return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="View Soap" rel="tooltip">' +data+ '</a>';
          } /*end render*/
        },
        {
          targets: [3],
          render: function( data, type, row, meta ) {
            var spl     = data.split('|');
            var regpid  = spl[0];
            var pid     = spl[1];
            var regnum  = spl[2];
            var history = spl[3];
            return history;
          } /*end render*/
        }
      ]

    });
  },

  // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] START
  setDatatable_sbar: function(id,data){
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

    $('#'+id).dataTable({
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      "autoWidth" : true,
      "processing" : true,
      "columns": [
        {defaultContent:''}, {defaultContent:''}, {defaultContent:''}, {defaultContent:''},
        {defaultContent:''}, {defaultContent:''}, {defaultContent:''}
      ],
      "oLanguage": {
          "sSearch": tplSearchIcon.innerHTML.trim()
      },
      "preDrawCallback" : function() {
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
        }
      },
      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },
      "drawCallback" : function(oSettings) {
        datatableHelper.respond();
      },
      "data": data,
      "columnDefs": [
        {
          targets: [3],
          render: function( data, type, row, meta ) {
            var regpid = row[7];
            var pid    = row[8];
            return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+row[2]+'&tab=tabCater" title="Buka Catatan Terintegrasi" rel="tooltip">'+data+'</a>';
          }
        },
        {
          targets: [6],
          render: function( data, type, row, meta ) {
            var regpid = row[7];
            return '<a class="btn btn-danger btn-xs lihat-sbar-belum-verif" data-regpid="'+regpid+'" href="javascript:void(0);">'+data+'</a>';
          }
        }
      ]
    });
  },

  showSbarBelumVerif: function(regpid){
    DoctorWorklist._currentSbarRegpid = regpid; // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: dipakai untuk refresh popup setelah Verifikasi/Revisi
    $.ajax({
      url: _PATH + '/modules/doctor/doctor_worklist',
      data: {cmd: 'apiGetSbarBelumVerif', regpid: regpid, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          var html = '';
          $.each(d.data, function(i, row){
            var notasiHtml = '';
            $.each(row.sbar_log || [], function(j, log){
              notasiHtml += '<div class="sbar-worklist-notasi">'
                          + '<span class="label label-warning">Notasi</span>'
                          + '<span class="text-muted">'+log.tgl+' - '+log.petugas+'</span>'
                          + (log.catatan ? '<div class="more">'+log.catatan+'</div>' : '')
                          + '</div>';
            });

            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START
            // QC: tombol Verifikasi & Revisi langsung ditampilkan, tidak lagi lewat dropdown "Fungsi"
            var fungsiHtml = '<div class="pull-right">'
                            + '<button class="btn btn-sm btn-success sbar-fungsi-verifikasi" data-sbarid="'+row.sbarid+'"><i class="fa fa-check"></i> Verifikasi</button> '
                            + '<button class="btn btn-sm btn-default sbar-fungsi-revisi" data-sbarid="'+row.sbarid+'"><i class="fa fa-edit"></i> Revisi</button>'
                            + '</div>';
            // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

            html += '<div class="well well-light margin-10v sbar-worklist-card">'
                  + fungsiHtml
                  + '<strong class="txt-color-red font-sm">SBAR</strong> - <span class="text-muted">'+row.tgl_input+' - '+row.petugas+'</span>'
                  + '<div class="sbar-worklist-grid">'
                  + '<div><h5 class="text-success no-margin font-md"><strong>SITUATION</strong></h5><div>'+row.situation+'</div></div>'
                  + '<div><h5 class="text-warning no-margin font-md"><strong>BACKGROUND</strong></h5><div>'+row.background+'</div></div>'
                  + '<div><h5 class="text-primary no-margin font-md"><strong>ASSESMENT</strong></h5><div>'+row.assesment+'</div></div>'
                  + '<div><h5 class="text-danger no-margin font-md"><strong>RECOMMENDATION</strong></h5><div>'+row.recommendation+'</div>'+notasiHtml+'</div>'
                  + '</div></div>';
          });
          if ( html == '' ) html = '<p>Tidak ada SBAR yang perlu dikonfirmasi.</p>';

          var modalHtml = '<div class="modal-header"><h5 class="modal-title pull-left sbar-worklist-title">SBAR Perlu Dikonfirmasi</h5></div>'
                        + '<div class="modal-body">'+html+'</div>'
                        + '<div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button></div>';
          DoctorWorklist._setModalWidth(true); // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: QC - popup SBAR dibuat lebih lebar
          openModal(modalHtml, null, true);
        }
      }
    });
  },
  // FT-233663-TC96958-CR_2418_-_SBAR/TBAK[AI] END

  // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] START

  initVerifikasiTab: function(){
    DoctorWorklist.getVerifikasiDashboard();
    var active_vtype = $('#subtab_verifikasi').find('li.active a').attr('data-vtype') || 'soap_verif';
    DoctorWorklist.getData(active_vtype, 'table_'+active_vtype);
  },

  getVerifikasiDashboard: function(){
    $.ajax({
      url: _PATH + '/modules/doctor/doctor_worklist',
      data: {cmd: 'apiGetVerifikasiDashboard', JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $('#txt_verif_total').html(d.data.total);
          $('#txt_verif_soap').html(d.data.soap);
          $('#txt_verif_sbar').html(d.data.sbar);
          $('#txt_verif_dokumen').html(d.data.dokumen);

          // QC: penanda/badge di sub-tab SOAP/SBAR/Dokumen ketika ada inputan yang perlu diverifikasi
          DoctorWorklist._setSubtabBadge('soap_verif', d.data.soap);
          DoctorWorklist._setSubtabBadge('sbar', d.data.sbar);
          DoctorWorklist._setSubtabBadge('dokumen_verif', d.data.dokumen);

          // QC: badge di tab utama "Verifikasi" - pakai sumber data yang sama (bukan lewat apiGetNotification)
          var $mainTab = $('#tab_list').find('a[data-id="verifikasi"]');
          $mainTab.find('.notification').remove();
          if ( d.data.total > 0 ) $mainTab.append('<b class="notification badge">'+d.data.total+'</b>');
        }
      }
    });
  },

  setDatatable_soap_verif: function(id,data){
    DoctorWorklist._setDatatableVerifList(id, data, 'soap');
  },

  setDatatable_dokumen_verif: function(id,data){
    DoctorWorklist._setDatatableVerifList(id, data, 'dokumen');
  },

  /* dipakai bareng oleh sub-tab SOAP & Dokumen, keduanya sama-sama list per-pasien + popup daftar tanggal */
  _setDatatableVerifList: function(id, data, jenis){
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

    $('#'+id).dataTable({
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      "autoWidth" : true,
      "processing" : true,
      "columns": [
        {defaultContent:''}, {defaultContent:''}, {defaultContent:''}, {defaultContent:''},
        {defaultContent:''}, {defaultContent:''}, {defaultContent:''}
      ],
      "oLanguage": {
          "sSearch": tplSearchIcon.innerHTML.trim()
      },
      "preDrawCallback" : function() {
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
        }
      },
      "rowCallback" : function(nRow) {
        datatableHelper.createExpandIcon(nRow);
      },
      "drawCallback" : function(oSettings) {
        datatableHelper.respond();
      },
      "data": data,
      "columnDefs": [
        {
          targets: [3],
          render: function( data, type, row, meta ) {
            var regpid = row[7];
            var pid    = row[8];
            return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+row[2]+'&tab=tabCater" title="Buka Catatan Terintegrasi" rel="tooltip">'+data+'</a>';
          }
        },
        {
          targets: [6],
          render: function( data, type, row, meta ) {
            var regpid = row[7];
            return '<a class="btn btn-danger btn-xs lihat-verif-tanggal" data-jenis="'+jenis+'" data-regpid="'+regpid+'" href="javascript:void(0);">'+data+'</a>';
          }
        }
      ]
    });
  },

  showVerifTanggalPopup: function(jenis, regpid){
    $.ajax({
      url: _PATH + '/modules/doctor/doctor_worklist',
      data: {cmd: 'apiGetVerifByTanggal', jenis: jenis, regpid: regpid, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          var rows = '';
          $.each(d.data, function(i, row){
            rows += '<tr>'
                  + '<td>'+row.tanggal_label+'</td>'
                  + '<td>'+row.jumlah+'</td>'
                  + '<td><button class="btn btn-primary btn-xs btn-posting-verif-tanggal" data-jenis="'+jenis+'" data-regpid="'+regpid+'" data-tanggal="'+row.tanggal+'" data-label="'+row.tanggal_label+'">Verifikasi</button></td>'
                  + '</tr>';
          });
          if ( rows == '' ) rows = '<tr><td colspan="3">Tidak ada data yang perlu diverifikasi.</td></tr>';

          var modalHtml = '<div class="modal-header"><h5 class="modal-title pull-left">Verifikasi Dokumen</h5></div>'
                        + '<div class="modal-body">'
                        + '<table class="table table-bordered table-striped">'
                        + '<thead><tr><th>Tanggal</th><th>Jumlah Document Jurnal Belum Verifikasi</th><th>Fungsi</th></tr></thead>'
                        + '<tbody>'+rows+'</tbody>'
                        + '</table>'
                        + '</div>'
                        + '<div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button></div>';
          DoctorWorklist._setModalWidth(false);
          openModal(modalHtml, null, true);
        }
      }
    });
  },

  showVerifikasiSoapCatatan: function(regpid, tanggal, label){
    var modalHtml = '<div class="modal-header"><h5 class="modal-title pull-left">Verifikasi SOAP</h5><span class="pull-right">'+label+'</span></div>'
                  + '<div class="modal-body">'
                  + '<label>CATATAN VERIFIKASI</label>'
                  + '<textarea id="verif_soap_catatan" class="form-control" rows="4">Asuhan yang dilakukan sudah sesuai</textarea>'
                  + '<input type="hidden" id="verif_soap_regpid" value="'+regpid+'">'
                  + '<input type="hidden" id="verif_soap_tanggal" value="'+tanggal+'">'
                  + '</div>'
                  + '<div class="modal-footer">'
                  + '<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>'
                  + '<button type="button" class="btn btn-primary" id="btnSimpanVerifSoap">Verifikasi</button>'
                  + '</div>';
    DoctorWorklist._setModalWidth(false);
    openModal(modalHtml, null, true);
  },

  submitPostingVerifSoap: function(regpid, tanggal, catatan, $btn){
    $.ajax({
      url: _PATH + '/modules/doctor/doctor_worklist',
      data: {cmd: 'apiPostingVerifSOAP', regpid: regpid, tanggal: tanggal, catatan: catatan, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $('#myModal').modal('hide');
          $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000, sound: false});
          DoctorWorklist.updateDatatable('soap_verif');
          DoctorWorklist.getVerifikasiDashboard();
          DoctorWorklist.initGetNotification();
        } else {
          if ( $btn ) $btn.prop('disabled', false); // QC: aksi ditolak -> kembalikan tombol agar tidak macet
          $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated', sound: false});
        }
      }
    });
  },

  submitPostingVerifDokumen: function(regpid, tanggal, $btn){
    $.ajax({
      url: _PATH + '/modules/doctor/doctor_worklist',
      data: {cmd: 'apiPostingVerifDokumen', regpid: regpid, tanggal: tanggal, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $('#myModal').modal('hide');
          $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000, sound: false});
          DoctorWorklist.updateDatatable('dokumen_verif');
          DoctorWorklist.getVerifikasiDashboard();
          DoctorWorklist.initGetNotification();
        } else {
          if ( $btn ) $btn.prop('disabled', false); // QC: aksi ditolak -> kembalikan tombol agar tidak macet
          $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated', sound: false});
        }
      }
    });
  },

  /* Fungsi Verifikasi/Revisi SBAR - endpoint sudah ada di modul patient_notes (dipakai bareng dari Catatan Terintegrasi) */
  submitVerifikasiSbar: function(sbarid){
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiVerifikasiSBAR', id: sbarid, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000, sound: false});
          DoctorWorklist._refreshAfterSbarAction();
        } else {
          // QC: aksi ditolak (misal sudah diverifikasi/direvisi sebelumnya) -> kembalikan tombol agar tidak macet
          if ( DoctorWorklist._pendingSbarButtons ) DoctorWorklist._pendingSbarButtons.prop('disabled', false);
          $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated', sound: false});
        }
      }
    });
  },

  showRevisiSbarCatatan: function(sbarid){
    var modalHtml = '<div class="modal-header"><h5 class="modal-title pull-left">Revisi SBAR</h5></div>'
                  + '<div class="modal-body">'
                  + '<label>CATATAN REVISI</label>'
                  + '<textarea id="revisi_sbar_catatan" class="form-control" rows="4"></textarea>'
                  + '<input type="hidden" id="revisi_sbar_id" value="'+sbarid+'">'
                  + '</div>'
                  + '<div class="modal-footer">'
                  + '<button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>'
                  + '<button type="button" class="btn btn-primary" id="btnSimpanRevisiSbar">Simpan</button>'
                  + '</div>';
    DoctorWorklist._setModalWidth(false);
    openModal(modalHtml, null, true);
  },

  submitRevisiSbar: function(sbarid, catatan){
    $.ajax({
      url: _PATH + '/modules/patient/patient_notes',
      data: {cmd: 'apiRevisiSBAR', id: sbarid, catatan: catatan, JWT: _JWT},
      type: 'GET',
      dataType: 'JSON',
      success: function(d){
        if ( d.success ) {
          $.bigBox({title: 'Proses berhasil', content: d.msg, color: '#65B065', icon: 'fa fa-check', timeout: 3000, sound: false});
          DoctorWorklist._refreshAfterSbarAction();
        } else {
          // QC: aksi ditolak (misal sudah diverifikasi/direvisi sebelumnya) -> kembalikan tombol agar tidak macet
          if ( DoctorWorklist._pendingSbarButtons ) DoctorWorklist._pendingSbarButtons.prop('disabled', false);
          $.bigBox({title: 'Warning', content: d.msg, color: '#E43C3A', icon: 'fa fa-warning shake animated', sound: false});
        }
      }
    });
  },

  _refreshAfterSbarAction: function(){
    DoctorWorklist._pendingSbarButtons = null; // QC: sudah berhasil, batalkan auto re-enable saat modal ditutup
    $('#myModal').modal('hide');
    if ( DoctorWorklist._currentSbarRegpid ) DoctorWorklist.showSbarBelumVerif(DoctorWorklist._currentSbarRegpid);
    DoctorWorklist.updateDatatable('sbar');
    DoctorWorklist.getVerifikasiDashboard();
    DoctorWorklist.initGetNotification();
  },

  showVerifikasiLoginNotif: function(total){
    var modalHtml = '<div class="modal-header"><h5 class="modal-title pull-left">Notifikasi Verifikasi</h5></div>'
                  + '<div class="modal-body"><p>Ada SOAP / SBAR / Dokumen yang perlu diverifikasi</p></div>'
                  + '<div class="modal-footer"><button type="button" class="btn btn-primary" data-dismiss="modal">OK</button></div>';
    DoctorWorklist._setModalWidth(false);
    openModal(modalHtml, null, true);
  },

  /* QC: penanda/badge angka di sub-tab SOAP/SBAR/Dokumen */
  _setSubtabBadge: function(vtype, count){
    var target = $('#subtab_verifikasi').find('a[data-vtype="'+vtype+'"]');
    target.find('.notification').remove();
    if ( count > 0 ) target.append('<b class="notification badge">'+count+'</b>');
  },

  /* QC: popup SBAR dibuat lebih lebar - lebar 1600px agar isi SBAR lebih memanjang, popup lain tetap ukuran normal */
  _setModalWidth: function(isWide){
    var $dialog = $('#myModal').find('.modal-dialog');
    if ( isWide ) $dialog.addClass('modal-lg').css({'width': '1600px', 'max-width': '95vw'});
    else $dialog.removeClass('modal-lg').css({'width': '', 'max-width': ''});
  },
  // FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI] END

  /* myTask : tab appointment ok */
  setDatatable_rop: function(id,data){
    // declare variable untuk datatable responsive helper
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

    $('#'+id).dataTable({
      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      // set autowidth
      "autoWidth" : true,
      "processing" : true,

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
      
      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": tplSearchIcon.innerHTML.trim()
      },
      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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

      "order": [[1,'asc']],
      
      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
      ]

    });
  },

  /* myTask : tab MCU */
  setDatatable_mcu: function(id,data){
    // declare variable untuk datatable responsive helper
    var datatableHelper = undefined;
    var breakpointDefinition = {tablet : 1024, phone : 480};

    $('#'+id).dataTable({
      // custom tampilan datatable toolbar dengan menggunan class bootstrap
      "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
              "t"+
              "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
      // set autowidth
      "autoWidth" : true,
      "processing" : true,

      // set default value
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
        {defaultContent:''}
      ],
      
      // custom label search dengan glyphicon
      "oLanguage": {
          "sSearch": tplSearchIcon.innerHTML.trim()
      },
      // load datatable helper
      "preDrawCallback" : function() {
        // Initialize the responsive datatables helper once.
        if (!datatableHelper) {
          datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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

      "order": [[1,'asc']],
      
      // targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
      "columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
	  {
          targets: [1],
          render: function( data, type, row, meta ) {
            var pid = row[4],
            		regpid = row[5],
            		mpaid = row[6],
            		mpdid = row[7],
            		mmid = row[8],
            		mstid = row[9],
            		is_old = row[10],
            		mcudid = row[11],
            		source = row[12];

            var whereToGo = 'index5.php#m/patient/patient_notes/?pid='+pid+'&regnum='+row[14]+'&regpid='+regpid+'&show_soap=1';
            elemData = '<a href="'+whereToGo+'">'+row[1]+'</a>';

            return elemData;
          } /*end render*/
        },
	      
	  {
          targets: [3],
          render: function( data, type, row, meta ) {
            var pid = row[4],
            		regpid = row[5],
            		mpaid = row[6],
            		mpdid = row[7],
            		mmid = row[8],
            		mstid = row[9],
            		is_old = row[10],
            		mcudid = row[11],
            		source = row[12];

            var onClick = '';

            if ( source == 'dokter' )
            {
          		if ( is_old == 't' )
	            {
	            	if (mstid == 1) { /* obgyn */
									onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_obgyn&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 2 ) { /* fisik */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_fisik&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 3 ) { /* ekg */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_ekg&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 4 ) { /* penyakit dalam */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_inter&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 5 ) { /* kardiologi */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_kar&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 6 ) { /* gigi */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_gigi&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 7 ) { /* mata */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_mata&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 8 ) { /* bedah */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_bedah&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 9 ) { /* paru */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_paru&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 10 ) { /* tht */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_tht&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 1 ) { /* neurologi */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_neu&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 12 ) { /* obsetri dan ginekologi */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_obs&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else if ( mstid == 13 ) { /* treadmill */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_treadmill&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					} else { /* mcu_other */
	    						onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_other&mpaid="+mpaid+"&mpdid="+mpdid+"&jenis="+mmid+"&regpid="+regpid+"&pid="+pid+"\");";
	    					}
	            }
	            else
	            {
	            	onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=mcu_detail&mmid="+mmid+"&mcudid="+mcudid+"\");";
	            }
            }
            else
            {
            	onClick = "popFullScreen(\"index.php?mod=mcu1&cmd=paket_patient&regpid="+regpid+"&pid="+pid+"\");";
            	data = "DETAIL PAKET (Dokter Koordinator)";
            }

            ret = "<i class='fa fa-file-text-o pointer' onClick='"+onClick+"'> "+data+"</i>";

            return ret;
          } /*end render*/
        },
        {"targets": [ 4 ],"visible": false},
        {"targets": [ 5 ],"visible": false},
        {"targets": [ 6 ],"visible": false},
        {"targets": [ 7 ],"visible": false},
        {"targets": [ 8 ],"visible": false},
        {"targets": [ 9 ],"visible": false},
        {"targets": [ 10 ],"visible": false},
        {"targets": [ 11 ],"visible": false},
        {"targets": [ 12 ],"visible": false},
      ]

    });
  },

	setDatatable_onc: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,

			// set default value
			"columns": [
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''},
				{defaultContent:''}
			],
			
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim()
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			// targets : kolom ke berapa yg akan diset className nya, index awalnya dari 0
			"columnDefs": [
				// custom value
				// referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
				{
					targets: [1],
					render: function( data, type, row, meta ) {
						var spl 		= row[5].split('|');
	      		var regpid 	= spl[0];
	      		var pid 		= spl[1];
	      		var regnum 	= spl[2];
	      		return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="View Soap" rel="tooltip">' +data+ '</a>';
					} /*end render*/
				},
	      {
	      	targets: [4],
	      	render: function( data, type, row, meta ) {

	      		var spl 		= row[5].split('|');
	      		var regpid 	= spl[0];
	      		var pid 		= spl[1];
	      		var no 			= ('000' + row[0]).slice(-3);
	      		var check 	= true;
	      		var status 	= row[4];
	      		var tpl;

	      		if ( status == 'Waiting' || status == 'Hold' ) {
	      			var call = $.parseHTML(tplBtnCallPatient.innerHTML.trim());
							var strt = $.parseHTML(tplBtnStartEnc.innerHTML.trim());

							$(call).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no}),
							$(strt).attr({'data-regpid':regpid, 'data-pid':pid, 'data-num':no});

	      			tpl = call[0].outerHTML + ' &nbsp; ' + strt[0].outerHTML ;
	      		} else if ( status == 'Engaged' ) {
	      			tpl = $.parseHTML(tplBtnStopEnc.innerHTML.trim());
	      			tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});
	      			tpl = tpl[0].outerHTML;
	      		} else if ( status == 'Completed' ) {
	      			tpl = $.parseHTML(tplBtnStartEnc.innerHTML.trim());
	      			tpl = $(tpl).attr({'data-regpid':regpid, 'data-pid':pid});
	      			tpl = tpl[0].outerHTML;
	      		} else if ( status == 'Discharged' ) {
	      			check = false;
	      		}

	      		if ( check )
	      			return tpl;
	      		else
	      			return '';
	      	} // end render
	      }
	    ]

		});
	},

	setDatatable_inp: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};
		console.log('setDatatable_inp');

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			"columnDefs": [
				{
					targets: [2],
					render: function( data, type, row, meta ) {
						var spl 		= data.split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						return pid;
					}
				},
				{
					targets: [3],
					render: function( data, type, row, meta ) {
						var spl 		= row[2].split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						return '<a href="index5.php#m/patient/patient_dashboard/?pid='+pid+'&regpid='+regpid+'&regnum='+noreg+'" title="View Profile" rel="tooltip">' +data+ '</a>';
					}
				},
        {
          targets: [8],
          render: function( data, type, row, meta ) {
            var spl     = row[2].split('|');
            var pid     = spl[0];
                var regpid    = spl[1];               
                var regnum    = spl[2];
                var doctor_id   = spl[3]; 
                var is_val    = 'f';
                var vtxt    = '';   

                var res = data.split('|');

                $.each( res, function( index, value ) {
                  if(value != '') is_val    = 't';

                  var arr = value.split('::');

                vtxt += '<div style=\'text-align: left;\'><span>' + arr[0] + '</span><br>' + arr[1] + '</div>';
            });

            vtxt += '';

            if(is_val == 'f') 
              return '';
            else
              return '<button class="btn btn-success input-xs" rel="tooltip" data-html="true" title="'+vtxt+'" id="finish-konsul-from_dpjp" data-regpid="'+regpid+'" data-doctor_id="'+doctor_id+'"><i class="fa fa-check"></i></button>';
                
          }
        }
			]
		});
	},

	setDatatable_inp_all: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			"columnDefs": [
				{
					targets: [2],
					render: function( data, type, row, meta ) {
						var spl 		= data.split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						return pid;
					}
				},
				{
					targets: [3],
					render: function( data, type, row, meta ) {
						var spl 		= row[2].split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						return '<a href="index5.php#m/patient/patient_dashboard/?pid='+pid+'&regpid='+regpid+'&regnum='+noreg+'" title="View Profile" rel="tooltip">' +data+ '</a>';
					}
				}
			]
		});
	},

	setDatatable_igd: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			"columnDefs": [
				{
					targets: [2],
					render: function( data, type, row, meta ) {
						var spl 		= data.split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						return pid;
					}
				},
				{
					targets: [3],
					render: function( data, type, row, meta ) {
						var spl 		= row[2].split('|');
						var pid 		= spl[0];
						var regpid 	= spl[1];
						var noreg 	= spl[2];
						var color 	= spl[3];
						var pdata 	= data;

						if ( color != '' ) {
							if ( color == 'yellow' )
								pdata = '<span style="background-color:'+color+'; color:black; padding:4px 8px; border-radius:100px">'+data+'</span>';
							else
								pdata = '<span style="background-color:'+color+'; color:white; padding:4px 8px; border-radius:100px">'+data+'</span>';
						}

						return '<a href="index5.php#m/patient/patient_dashboard/?pid='+pid+'&regpid='+regpid+'&regnum='+noreg+'" title="View Profile" rel="tooltip">' +pdata+ '</a>';
					}
				}
			]
		});
	},

	setDatatable_sur: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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
			"columnDefs": [
        // custom value
        // referensi lengkap bisa dilihat disini : https://datatables.net/reference/option/columns.render
        {
          targets: [3],
          render: function( data, type, row, meta ) {
            var spl     = row[11].split('|');
            var regpid  = spl[0];
            var pid     = spl[1];
						var regnum  = spl[2];
						if(regnum != ''){
            	return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&tab=tabSOAP" title="View Soap" rel="tooltip">' +data+ '</a>';
						}
          } /*end render*/
        },
				{
          targets: [11],
          render: function( data, type, row, meta ) {
           return ''; 
          } /*end render*/
        },
			]
		});
	},

	setDatatable_ref: function(id,data){
		// declare variable untuk datatable responsive helper
		var datatableHelper = undefined;
		var breakpointDefinition = {tablet : 1024, phone : 480};

		$('#'+id).dataTable({
			// custom tampilan datatable toolbar dengan menggunan class bootstrap
			"sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-12 hidden-xs'l>r>"+
							"t"+
							"<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-xs-12 col-sm-6'p>>",
			// set autowidth
			"autoWidth" : true,
			"processing" : true,
			// custom label search dengan glyphicon
			"oLanguage": {
			    "sSearch": tplSearchIcon.innerHTML.trim(),
			},
			// load datatable helper
			"preDrawCallback" : function() {
				// Initialize the responsive datatables helper once.
				if (!datatableHelper) {
					datatableHelper = new ResponsiveDatatablesHelper($('#'+id), breakpointDefinition);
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

			"columnDefs": [
				{
					targets: [3],
					render: function( data, type, row, meta ) {
						var spl 		= row[7].split('|');
	      		var regpid 	= spl[0];
	      		var pid 		= spl[1];
	      		var regnum 	= spl[2];
	      		var kdid 		= spl[3];
	      		var ada 		= spl[4];

	      		if ( ada > 0 ) {
	      			return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&kdid='+kdid+'&tab=tabSOAP" title="Input SOAP" rel="tooltip">' +data+ '</a> <i class="fa fa-check" rel="tooltip" title="sudah ada SOAP yang diinput"></i>';
	      		} else {
	      			return '<a href="index5.php#m/patient/patient_notes/?pid='+pid+'&regpid='+regpid+'&regnum='+regnum+'&kdid='+kdid+'&tab=tabSOAP" title="Input SOAP" rel="tooltip">' +data+ '</a>';
	      		}
					}
				},
				{
					targets: [7],
					render: function( data, type, row, meta ) {
						var spl 		= row[7].split('|');
			      		var regpid 	= spl[0];
			      		var pid 		= spl[1];
			      		var regnum 	= spl[2];
			      		var kdid 		= spl[3];
		      			var finish                 = spl[5];

		                if (finish) {
		                        return '';
		                } else {
		                        return '<button class="btn btn-success input-xs" rel="tooltip" title="Selesai Konsul" id="finish-konsul" data-pid="'+pid+'" data-regpid="'+regpid+'" data-kdid="'+kdid+'">SELESAI KONSUL</button>';
		                }

					}
				}
			]
		});
	},

	updateDatatable: function(id) {
		var stat = $("#stat").val();
		var id_jadwal = $("#id_jadwal").val();
		var id_kelas = $("#id_kelas").val();
		var id_ruang = $("#id_ruang").val();
		var tanggal = $("#tanggal").val();
		$.ajax({
			url 			: _PATH + '/modules/doctor/doctor_worklist',
			dataType	: 'JSON',
			type 			: 'GET',
			data 			: {cmd:'apiGetPatient', type:id,stat:stat,id_jadwal:id_jadwal,id_kelas:id_kelas,id_ruang:id_ruang, JWT:_JWT,tanggal:tanggal},
			beforeSend: function() {
				DoctorWorklist.openModal(tplModalLoading);
			},
			complete: function() {
				DoctorWorklist.closeModal();
			},
			success 	: function(data) {
				console.log(data)
										$('#table_'+id).DataTable().clear().draw();
										// var func = 'setDatatable_'+id;
										// DoctorWorklist[func](id,data);
										// $('[rel="tooltip"]').tooltip();
										$('#table_'+id).DataTable().rows.add(data);
										$('#table_'+id).DataTable().draw();
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Something wrong while updating data!');
										return false;
								},
			async			: false,
			cache			: false
		});
	},

	callQueue: function(no,regpid){
		var nilaiString = terbilang(''+no+'').trim();
		nilaiString 		= nilaiString.replace(/(\s+)/g,"-");
		prefix 					= 'nomorurut-';
		nilaiString 		= prefix+nilaiString;
		daftarSuara 		= nilaiString.split("-");
		this.play(daftarSuara,regpid);
	},

	play: function(daftarSuara,regpid){
		this.openModal('tplModalCallPatient');
		// delay time for first data
		var t = 4300;
		$.each(daftarSuara, function(k,v){
			if ( k > 0 ) {
				setTimeout(function(){
					if ( k == (daftarSuara.length-1) )
						DoctorWorklist.execAudio(_PATH+'/audio/'+v+'.wav',regpid);
					else
						DoctorWorklist.execAudio(_PATH+'/audio/'+v+'.wav',false);
				},t);
				// add delay for next data
				t += 700;
			} else {
				DoctorWorklist.execAudio(_PATH+'/audio/'+v+'.wav');
			}
		});
		return true;
	},

	centerModal: function () {
    $(this).css('display', 'block');
    var $dialog  = $(this).find(".modal-dialog"),
    offset       = ($(window).height() - $dialog.height()) / 2.5,
    bottomMargin = parseInt($dialog.css('marginBottom'), 10);
    if(offset < bottomMargin) offset = bottomMargin;
    $dialog.css("margin-top", offset);
  },

  execAudio: function(src, regpid) {
  	var sound = new Howl({
			src: [src],
		});
		// let's play
		// sound.play();
		// cek jika data = last_data
		if ( regpid ) {

			//INSERT DATA ANTRIAN
			$.ajax({
				url 		: _PATH + '/modules/nurse/nurse_worklist',
				data 		: {cmd:'insert_antrian', regpid:regpid},
				type 		: 'GET', // typena bisana GET uy ga bisa POST
				async 		: false,
				dataType	: 'JSON',
			});
			DoctorWorklist.closeModal();			
			//INSERT DATA ANTRIAN

			// sound.on('end', function(){ DoctorWorklist.closeModal(); });
		}
  },

  actionEncounter: function(regpid,status) {
  	popConfirm('Patient status will be updated, continue?', function(confirm){
  		if ( confirm == 'Yes' ) {
  			$.ajax({
					url 		: _PATH + '/modules/doctor/doctor_worklist',
					data 		: {cmd:'apiUpdateStatusPatient', JWT:_JWT, status:status, regpid:regpid},
					type 		: 'GET', // typena bisana GET uy ga bisa POST
					dataType: 'JSON',
					beforeSend: function() {
						DoctorWorklist.openModal(tplModalLoading);
					},
					complete: function() {
						DoctorWorklist.closeModal();
					},
					error		: function (rew, stat, err) {
											alert('Patient Status Update Failed!');
											return false;
									},
					success : function ( data ) {
											// JWT expired
											if ( data.status == 'expired' ) {
												getToken(_JWT,'DoctorWorklist','actionEncounter',{regpid:regpid,status:status});
												return false;
											}

											if ( data.success ) {
												// refresh table + data
												DoctorWorklist.updateDatatable('out');
												getTotal('out');
											} else {
												alert(data.message || 'Patient Status Update Failed ('+status+')!');
												return false;
											}
									},
					async 	: false,
					cache		: false
				});
  		}
  	});
  },

  openModal: function(tpl) {
  	if ( tpl ) {
  		tpl = eval(tpl);
  		// set modal content dari template
			$('#myModal').find('.modal-content').html(tpl.innerHTML.trim());

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModal').modal({backdrop: 'static', keyboard: false});

			// show modal
			$('#myModal').modal('show');
  	} else {
  		alert('Template cannot be null');
  		return false;
  	}
  },

  closeModal: function() {
  	setTimeout(function(){
			$('#myModal').modal('hide');
			$("body.modal-open").removeAttr("style");
  		$("body").removeClass("modal-open");
  	},333);

  	// init tooltip
		$('[rel=tooltip]').tooltip();
  },

	// LL-223647-optimalisasi_request_get_notification_wl_dokter_setiap_tab[AI] START
	getNotification: function (types) {
		$.ajax({
			url      : _PATH + '/modules/doctor/doctor_worklist',
			data     : { cmd: 'apiGetNotification', types: types, JWT: _JWT },
			type     : 'GET',
			dataType : 'JSON',
			success  : function (res) {
				if (!res.error && res.data) {
					$.each(res.data, function (type, status) {
						let target = $(`[data-toggle="tab"][data-id="${type}"]`);
						if (status) {
							if (target.find('.notification').length === 0)
								target.append(`<b class="notification">*</b>`);
						} else {
							target.find('.notification').remove();
						}
					});
				}
			},
		});
	},

	initGetNotification: function () {
		let types = [];
		$(`[data-toggle="tab"][data-id]`).each(function () {
			let id = $(this).attr('data-id');
			// FT-238125-TC98722-CR_2417_-_Perubahan_alur_verifikasi_harian_DPJP_untuk_PPA_lain[AI]: badge tab Verifikasi ditangani terpisah lewat getVerifikasiDashboard()
			if (id !== 'verifikasi') types.push(id);
		});
		if (types.length > 0) DoctorWorklist.getNotification(types);
	},
	// LL-223647-optimalisasi_request_get_notification_wl_dokter_setiap_tab[AI] END

	handleGetVerifSoapList: function () {
		let url = "index.php?mod=patient_soap&cmd=list_verif_soap";
		return NewWindow(url, 'verif_soap', 800, 500, true);
	},

};

//CALL VIA NODE JS
var plasmaOrders = {}
var NODE_URL = $("#ipnodejs").val();
var socket = io(NODE_URL)
async function callPatient({
				nomor,
        regpid,
        plid,
        poli,
        dsid,
        is_spesialis,
    }) {
	      return new Promise((resolve, reject) => {
	        const ipnodejs = $("#ipnodejs").val()
	        const url = ipnodejs + "/antrian-poliklinik/call-patient"

	        $.ajax({
	          url,
	          data: {
	            nomor,
			        regpid,
			        plid,
			        poli,
			        dsid,
			        is_spesialis,
	          },
	          type: 'POST',
	          success: function(res) {
	          	console.log(res);
	          	createPlasmaOrder(regpid, res.data.plid)
	          	count_patient(dsid,res.data.plid)
	            return resolve(res)
	          },
	          error: function(err) {
	          	alert('Proses pemanggilan pasien ke layar Plasma gagal, periksa konektifitas dan konfigurasi plasma antrian.');
	            return reject(err)
	          }
	        })
	      })
    	}

function createPlasmaOrder(regpid, plid) {
  if (plasmaOrders[regpid] && plasmaOrders[regpid] !== null) {
    return
  }

  const setOffEvent = () => {
    // Remove event
    socket.off(`antrian_poliklinik.${plid}.call-patient.response.${regpid}`)

    // Set off timeout
    clearTimeout(plasmaOrders[regpid])
    plasmaOrders[regpid] = null
  }

  socket.on(`antrian_poliklinik.${plid}.call-patient.response.${regpid}`, (data) => {
    setOffEvent()
  })

  plasmaOrders[regpid] = setTimeout(() => {
    console.error('Proses pemanggilan gagal, tidak ditemukan TV plasma antrian yang aktif saat ini, Atau Jadwal Dokter belum di set.');

    setOffEvent()
  }, 3000)
}

function count_patient(dsid,plid)
{
	const ipnodejs = $("#ipnodejs").val()
  const url = ipnodejs + "/antrian-poliklinik/count-patient"

  $.ajax({
    url,
    data: {
      dsid,
      plid,
    },
    type: 'POST',
    error: function() {
      console.log('Failed to send response to sender socket')
    }
  })
}
//CALL VIA NODE JS

function getTotal(type){
	var id_jadwal = $("#id_jadwal").val();
	var tanggal = $('#tanggal').val();
	$.ajax({
		url			: "?mod=patient_no_auth&cmd=getTotalPatient",
		data 		: {type:type,id_jadwal:id_jadwal,tanggal:tanggal},
		type 		: 'GET', // typena bisana GET uy ga bisa POST
		error		: function(req, stat, err){
								alert('Something wrong while retrieving data');
								return false;
					  },
		success	: function(res){
								var  result = JSON.parse(res)
								$("#txt_total").html(result.total)
								$("#txt_menunggu").html(result.menunggu)
								$("#txt_selesai").html(result.selesai)
								$("#txt_janji").html(result.janji)
					  }
	});
}

function getDetailRoom()
{
	$.ajax({
		url			: "?mod=patient_no_auth&cmd=getDetailRoom",
		type 		: 'GET', // typena bisana GET uy ga bisa POST
		error		: function(req, stat, err){
								alert('Something wrong while retrieving data');
								return false;
					  },
		success	: function(res){
								var  result = JSON.parse(res)
								$("#det_class").empty();
								let total = 0
								var div = `<div class="row show-grid padding-10">
														<div class="col-md-2 col-lg-2">
																<div class="well no-margin" style="background: #f3d54f; padding: 10px; margin-bottom: 10px!important;">
																	<span class="pull-right"><strong id="class-all"></strong></span>
																	<a style="cursor:pointer" onClick="show_room(-1)"><strong>SEMUA KELAS</strong></a>
																</div>
															</div>`
								$.each(result, function( i, data ) {
									total += parseInt(data.jml)
									var hcid = i;
										  div += `<div class="col-md-2 col-lg-2">
																<div class="well no-margin" style="background: #FFF9DE; padding: 10px; margin-bottom: 10px!important;">
																	<span class="pull-right"><strong>`+data.jml+`</strong></span>
																	<a style="cursor:pointer" onClick="show_room(`+hcid+`)"><strong>`+data.kelas+`</strong></a>
																</div>
															</div>`
								});
								$("#det_class").append(div);
								$("#class-all").html(total);
					  }
	});	
}

function show_room(hcid)
{
	if(hcid === -1 && false){ // harcode biar gak show kelas
		$("#id_kelas").val('');
		$("#id_ruang").val('');
		DoctorWorklist.updateDatatable('inp');
		$("#det_room").empty();
	}else{
		$("#id_kelas").val(hcid)
		$.ajax({
			url			: "?mod=patient_no_auth&cmd=getDetailRoomByHcid",
			data 		: {hcid:hcid},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(res){
									var  result = JSON.parse(res)
									console.log(result);
									$("#det_room").empty();
									let total = 0
									var div = `<div class="row show-grid padding-10">
															<div class="col-md-2 col-lg-2">
																	<div class="well no-margin" style="background: #88b9ff;padding: 5px;margin-bottom: 10px!important;">
																		<span class="pull-right"><strong id="room-all"></strong></span>
																		<a style="cursor:pointer" onClick="show_patbyroom(-1)"><strong>SEMUA RUANG</strong></a>
																	</div>
																</div>`
									$.each(result, function( i, data ) {
										total += parseInt(data.jml)
										// var hrid = i;
										var hrid = data.hrid;
											  div += `<div class="col-md-2 col-lg-2">
																	<div class="well no-margin" style="background: #D8E5F8;padding: 5px;margin-bottom: 10px!important;">
																		<span class="pull-right"><strong>`+data.jml+`</strong></span>
																		<a style="cursor:pointer" onClick="show_patbyroom(`+hrid+`)"><strong>`+data.ruang+`</strong></a>
																	</div>
																</div>`
									});
									$("#det_room").append(div);
									$("#room-all").html(total);
									DoctorWorklist.updateDatatable('inp');
						  }
		});	
	}
}


function show_patbyroom(hrid)
{
	if(hrid === '-1'){
		$("#id_ruang").val('')
		DoctorWorklist.updateDatatable('inp')
	}else{
		$("#id_ruang").val(hrid)
		DoctorWorklist.updateDatatable('inp')
	}
}

function update_list_pat(dsid)
{
	$("#id_jadwal").val(dsid)
	DoctorWorklist.init();
	$("#title-worklist #reload-window").hide();
        $("#title-worklist #verif-soap-worklist").hide();
	// DoctorWorklist.updateDatatable('out');
}

$(document).ready(function(){
	DoctorWorklist.init();
	$("#title-worklist #reload-window").hide();
        $("#title-worklist #verif-soap-worklist").hide();
	//NOTIF NEW PATIENT -CANCEL PATIENT
	const NODE_URL = $("#ipnodejs").val();
	const initSocket = () => {
		const socketX = io(NODE_URL)
		socketX.on('connect_error', err => {
			console.error({
				title : "Perhatian !",
				content : 'Gagal menghubungkan ke socket.',
				color : "#C46A69",
				icon : "fa fa-warning shake animated",
				timeout : 2000
			});
			/* $.bigBox({
				title : "Perhatian !",
				content : 'Gagal menghubungkan ke socket.',
				color : "#C46A69",
				icon : "fa fa-warning shake animated",
				timeout : 2000
			}); */
			return false;
		})
		return socketX
	}
	const socketX = initSocket();
	var user_id = $("#user_id").val();
	//Hide sementara
/*	socketX.on(`worklist.new-patient.`+user_id, function(data) {
			$.smallBox({
				title : "Pemberitahuan!",
				content : "Anda memiliki pasien baru. Silahkan periksa list pasien anda.",
				color : "#14C38E",
				timeout : 5000,
				icon : "fa fa-bell swing animated"
			});
			DoctorWorklist.init()
	});*/

	socketX.on(`worklist.cancel-patient.`+user_id, function(data) {
			$.smallBox({
				title : "Pemberitahuan!",
				content : "Terdapat pembatalan/perubahan registrasi pasien. Silahkan periksa list pasien anda.",
				color : "#FF8B8B",
				timeout : 5000,
				icon : "fa fa-bell swing animated"
			});
			DoctorWorklist.init()
	});
	//NOTIF NEW PATIENT -CANCEL PATIENT

});
