drawBreadCrumb(["Penunjang Medis"]);

var MedicalSupport = {

	dtMed: undefined,

	dtRad: undefined,	

	dtLab: undefined,

	dtGizi: undefined,	

	dtDarah: undefined, /* s : coding_darah */

	dtAll: undefined,	

	configs: {
		count_data: 10,
	},

	init: function() {
		/* init template */
		this.tplListMedicalSupport();

		$('#idRad ul.class_toggle').css('display','none');

		/* init event */
		this.initEvent();

		if ( _MDL ) {
			if ( _ISBACK == 'true' )
				$('#myTab1 #tab'+_MDL+' a').trigger('click');
			else 
				this.getList(_MDL);
		}

		this.showBtnAdd();
	},

	tplListMedicalSupport: function() {
		// MODAL TEMPLATE
		var tplLabResult, tplLabPaResult, tplRadResult, tplDetailMed;

		// MODAL TEMPLATE
		var tplModalImages, tplModalLoading;

		// icons
		var tplDel, tplBtnLabPrint, tplBtnRadPrint, tplBtnRadPrint2, tplStatusDarah, tplSamplingDarah, tplBtnEsignRequest, tplBtnEsignDoc;
	},

	initEvent: function() {
		$(document).off('click', '#idLab button[id^=toggle-note]').on('click', '#idLab button[id^=toggle-note]', function(){
			var data_id = $(this).attr('data-id');			
			$('#med-lab-'+data_id).slideToggle('fast');
			return false;
		});

		$(document).off('click', '#idLabPa button[id^=toggle-note]').on('click', '#idLabPa button[id^=toggle-note]', function(){
			var data_id = $(this).attr('data-id');
			$('#med-lab_pa-'+data_id).slideToggle('fast');
			return false;
		});

		$(document).off('click', '#idRad button[id^=toggle-note]').on('click', '#idRad button[id^=toggle-note]', function(){
			var data_id = $(this).attr('data-id');			
			$('#med-rad-'+data_id).slideToggle('fast');
			return false;
		});

		 $(document).off('click', 'a#bandingkan_hasil').on('click', 'a#bandingkan_hasil', function(){

                        NewWindow('index.php?mod=laboratory_compare_result&cmd=compare_result_new&temp_now=1&result=yes&cmd=lab_order_delete&regpid='+_REGPID+'&pid='+_PID+'&{sid}', 'popup_compare_result_lab', 1000, 600, 'yes'); return false;

    });

		/* tab click */
		$('#myTab1 a').off('click').on('click', function(){
			var id = $(this).attr('data-id');
			_MDL = id;
			MedicalSupport.getList(id);
		});

		$('#bprint a').off('click').on('click', function(){
			window.print();
		});

		$(document).off('click','.gambar_rad_result a').on('click','.gambar_rad_result a', function(){
			openModal('tplModalImages');
			
			var pidfolder = $(this).attr('data-norm_resize_string_width');
			var datafile = $(this).attr('data-file');
			var arrfile = datafile.split('|');
			
			if(datafile != '' && arrfile.length > 0) {
				for (var i = 0; i < arrfile.length; i++) 
				   $('#imgRad').html('<img src="upload_img_rad/'+pidfolder+'/'+arrfile[i]+'" width="100%">');
			} else if(datafile != '') {
				$('#imgRad').html('<img src="upload_img_rad/'+pidfolder+'/'+datafile+'" width="100%">');			
			} else {				
				$('#imgRad').html('<img src="'+_PATH+'/img/no_image_thumb.gif" width="100%">');
			}

		});

		$(document).off('click', '#idRad a.timg').on('click', '#idRad a.timg', function(){
			openModal('tplModalImages');
			
			var pidfolder = $(this).attr('data-norm_resize_string_width');
			var datafile = $(this).attr('data-file');
			var arrfile = datafile.split('|');
			
			if(datafile != '' && arrfile.length > 0) {
				for (var i = 0; i < arrfile.length; i++) 
				  $('#imgRad').html('<img src="upload_img_rad/'+pidfolder+'/'+arrfile[i]+'" width="100%">');
			} else if(datafile != '') {
				$('#imgRad').html('<img src="upload_img_rad/'+pidfolder+'/'+datafile+'" width="100%">');			
			} else {				
				$('#imgRad').html('<img src="'+_PATH+'/img/no_image_thumb.gif" width="100%">');
			}

		});

	// start modal delete lab - isal (31 maret 2020)
    $(document).off('click', 'a#callDelNew').on('click', 'a#callDelNew', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');
			if (confirm("Apakah anda yakin ingin menghapus order laboratorium?")) {
				NewWindow('index.php?mod=laboratory_person&cmd=lab_order_delete&locid='+idorder+'&regpid='+regpid+'&pid='+pid+'&from=pasien&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
			else{
				window.close();
			}
    });
	$(document).off('click', 'a#callViewDocLab').on('click', 'a#callViewDocLab', function(){
		var pid = $(this).attr('data-pid'),
          		regpid = $(this).attr('data-regpid'),
          		regnum = $(this).attr('data-regnum'),
			adlid = $(this).attr('data-adlid');
		NewWindow(_PATH + '/modules/patient/patient_medical_document/?cmd=printAskepForm&pid='+pid+'&regnum='+regnum+'&regpid='+regpid+'&adlid='+adlid+'&darimana=info_regis');
	});
    // end modal delete lab - isal (31 maret 2020)

    // start modal delete rad - isal (31 maret 2020)
    $(document).off('click', 'a#callDelRad').on('click', 'a#callDelRad', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');
		if (confirm("Apakah anda yakin ingin menghapus order radiologi?")) {
				NewWindow('?mod=radiologi_person&cmd=rad_laporan_delete&romid='+idorder+'&regpid='+regpid+'&pid='+pid+'&from=pasien&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
			else{
				window.close();
			}
    });
    // end modal delete rad - isal (31 maret 2020)

    // start Update status sudah di terima darah - isal [18 november 2022]
    $(document).off('click', '#callStatusDarah').on('click', '#callStatusDarah', function()
    {
			var typetab = $(this).attr('data-typetab'),
	      		pid = $(this).attr('data-pid'),
		        regpid = $(this).attr('data-regpid'),
		        regnum = $(this).attr('data-regnum'),
		        idorder = $(this).attr('data-idorder');

			$.SmartMessageBox({
				title : "Apakah Darah Sudah diterima ?",
				// content : "Alasan Hapus Order...",
				buttons : "[Tidak][Ya]",
				// input : "text",
				// inputValue : "",
				// placeholder : "Isi Alasan"
			}, function (ButtonPress, Value)
				{	
					if (ButtonPress == "Tidak") return 0;

					$.SmartMessageBox({
                          		      title : "Apakah Ada Reaksi ?",
		                                // content : "Alasan Hapus Order...",
                		              buttons : "[Tidak][Ya]",
                                // input : "text",
                                // inputValue : "",
                                // placeholder : "Isi Alasan"
			                }, function (ButtonPress, Value)
                        	        {
                                	        //if (ButtonPress == "Tidak") return 0;

						if (ButtonPress == "Tidak"){
							var is_reaksi = 'f';
						}else{
							var is_reaksi = 't';							
						}

						if(is_reaksi=='t'){
							NewWindow('index.php?mod=bank_darah_noheader&cmd=update_alergi&bdid='+idorder+'&regpid='+regpid+'&{sid}', 'regpid', 1024, 768, 'yes'); return false;
						}else{
                                        		MedicalSupport.updateStatusDarah(Value, typetab, pid, regpid, regnum, idorder, is_reaksi);
						}
                                	}
                        );

			//		MedicalSupport.updateStatusDarah(Value, typetab, pid, regpid, regnum, idorder);
				}
			);
    });
    // end Update status sudah di terima darah - isal [18 november 2022]

    $(document).off('click', '#callSamplingDarah').on('click', '#callSamplingDarah', function()
    {
			var typetab = $(this).attr('data-typetab'),
	      		pid = $(this).attr('data-pid'),
		        regpid = $(this).attr('data-regpid'),
		        regnum = $(this).attr('data-regnum'),
		        idorder = $(this).attr('data-idorder');

			$.SmartMessageBox({
				title : "Lanjutkan sampling darah ?",
				// content : "Alasan Hapus Order...",
				buttons : "[Tidak][Ya]",
				// input : "text",
				// inputValue : "",
				// placeholder : "Isi Alasan"
			}, function (ButtonPress, Value)
				{
					if (ButtonPress == "Tidak") return 0;

					MedicalSupport.updateSamplingDarah(Value, typetab, pid, regpid, regnum, idorder);
				}
			);
    });

		// modal lab
    $(document).off('click', 'a#idModalLab').on('click', 'a#idModalLab', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder'),
		  tipe_lab = $(this).attr('data-tipelab'),
		  dir_lab = $(this).attr('data-dirlab'),
		  site = $(this).attr('data-site');

	  type = $(this).attr('data-typetab')

		if(site == '1'){ // Jika site lain
			if(tipe_lab == 'local' || tipe_lab == 'db'){
				if(type == 'LabPa'){
         	 		NewWindow('print.php?mod=laboratory_list_order_search_detail&locid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}else{
					NewWindow('sysmex/pdf/'+idorder+'.pdf', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				NewWindow(dir_lab+'/'+idorder+'.pdf', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		} else {
			// Ini default untuk this site
			if(tipe_lab == 'local' || tipe_lab == 'db'){
				if(type == 'LabPa'){
         	 		NewWindow('print.php?mod=laboratory_list_order_search_detail&locid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}else{
					NewWindow('sysmex/pdf/'+idorder+'.pdf', 'p_prn_lab', 1024, 768, 'yes'); return false;
				}
			} else {
				NewWindow(dir_lab+'/'+idorder+'.pdf', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		}
    });

		 $(document).off('click', 'a#idModalLabPa').on('click', 'a#idModalLabPa', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');

          NewWindow('cetak.php?mod=anatomical_pathology_result&locid='+idorder+'&regpid='+regpid+'&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false; 
    });

		//B: ESIGN
		$(document).off('click', '#btnEsignRequest').on('click', '#btnEsignRequest', EsignModule.SelectSigner);
		$(document).off('click', '#btnEsignSign').on('click', '#btnEsignSign', EsignModule.SignThisDocument);
		$(document).off('click', '#btnEsignCheckStatus').on('click', '#btnEsignCheckStatus', EsignModule.checkStatusDocument);
		//E: ESIGN
		//
	$(document).off('click', '#btnEsignDoc').on('click', '#btnEsignDoc', function(e){
		var pid = $(this).attr('data-pid'),
                regpid = $(this).attr('data-regpid'),
                regnum = $(this).attr('data-regnum'),
                idorder = $(this).attr('data-esign-reff-id'),
                tipe_rad = $(this).attr('data-tiperad'),
                dir_rad = $(this).attr('data-dirrad'),
                site = $(this).attr('data-site');
		source = $(this).attr('data-esign-source')

		if(site == '1'){ // Jika site lain
                        if(tipe_rad == 'local' || tipe_rad == 'db'){
				EsignModule.OpenEsignDocument.call(this, e);
			}else{
				NewWindow(dir_rad+'/index5.php?mod=e_sign_noauth&cmd=open_signed_document&source='+source+'&reff_id='+idorder+'&view_gambar=yes&{SID}', 'p_esign_rad', 1024, 768, 'yes'); return false;
			}
		}else{
			EsignModule.OpenEsignDocument.call(this, e);
		}
	});

		//B: View gambar PACS
	$(document).off('click', 'a#idModalRad3').on('click', 'a#idModalRad3', function(){
		var pid = $(this).attr('data-pid'),
	  regpid = $(this).attr('data-regpid'),
	  regnum = $(this).attr('data-regnum'),
	  idorder = $(this).attr('data-idorder'),
	  tipe_rad = $(this).attr('data-tiperad'),
		dir_rad = $(this).attr('data-dirrad'),
		site = $(this).attr('data-site');

		if(site == '1'){ // Jika site lain
			if(tipe_rad == 'local' || tipe_rad == 'db'){
				NewWindow('?mod=cek_radiologi_resul_nh&romid='+idorder+'&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			} else {
				NewWindow(dir_rad+'/index5.php?mod=cek_radiologi_result_nh&romid='+idorder+'&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		} else {
			// Ini default untuk this site
			NewWindow('?mod=cek_radiologi_result_nh&romid='+idorder+'&view_gambar=yes&{SID}', 'p_prn_lab', 1024, 768, 'yes'); return false;
		}
  });
	//E: View gambar PACS

		$(document).off('click', 'a#idModalRad2').on('click', 'a#idModalRad2', function(){
      	var pid = $(this).attr('data-pid'),
        regpid = $(this).attr('data-regpid'),
        regnum = $(this).attr('data-regnum'),
        idorder = $(this).attr('data-idorder'),
		tipe_rad = $(this).attr('data-tiperad'),
		  dir_rad = $(this).attr('data-dirrad'),
		  site = $(this).attr('data-site');

		  if(site == '1'){ // Jika site lain
			if(tipe_rad == 'local' || tipe_rad == 'db'){
				NewWindow('print.php?mod=radiologi_result_nh&romid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			} else {
				NewWindow(dir_rad+'/print.php?mod=radiologi_result_nh&romid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
			}
		} else {
			// Ini default untuk this site
			NewWindow('print.php?mod=radiologi_result_nh&romid='+idorder+'&prn=f&{sid}', 'p_prn_lab', 1024, 768, 'yes'); return false;
		}
   //       NewWindow('sysmex/pdf/'+idorder+'.pdf', 'p_prn_lab', 1024, 768, 'yes'); return false;
/*
          $("#myModal").modal({
            remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=lab&pid="+pid+"&regnum="+regnum+"&idorder="+idorder,
            backdrop: 'static', keyboard: false
          });
*/
    });


    // modal rad
    $(document).off('click', '#idModalRad').on('click', '#idModalRad', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder'),
		  tipe_rad = $(this).attr('data-tiperad'),
		  dir_rad = $(this).attr('data-dirrad'),
		  site = $(this).attr('data-site');

		if(site == '1'){ // Jika site lain
			if(tipe_rad == 'local' || tipe_rad == 'db'){
				$("#myModal").modal({
					remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=rad&pid="+pid+"&regnum="+regnum+"&idorder="+idorder,
					backdrop: 'static', keyboard: false
				});
			} else {
				$("#myModal").modal({
					remote: dir_rad+"/templates/v5/modules/patient/medical_support?cmd=print_result&mdl=rad&pid="+pid+"&regnum="+regnum+"&idorder="+idorder,
					backdrop: 'static', keyboard: false
				});
			}
		} else {
			// Ini default untuk this site
			$("#myModal").modal({
				remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=rad&pid="+pid+"&regnum="+regnum+"&idorder="+idorder,
				backdrop: 'static', keyboard: false
			});
		}
          

    });

	// PACS
    $(document).off('click', 'a#PACSViewDICOM').on('click', 'a#PACSViewDICOM', function(){
		var datalink = $(this).attr('data-link');

		if(datalink!='null')
			NewWindow(datalink,'pacs_view_image','1024','768','yes');
		else
		{
			$.bigBox({
				title : "Link Not Found",
				content : "Link Not Found",
				color : "#C46A69",
				icon : "fa fa-warning shake animated",
				timeout : 8000
			});
		}

    });

    // delete treatment
    $(document).off('click', 'a#callDel').on('click', 'a#callDel', function(){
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
			}, function(ButtonPress, Value) {
				if (ButtonPress == "Tidak") return 0;
	
				MedicalSupport.delTreat(Value,typetab,pid,regpid,regnum,idorder);
			});

    });

    // Add event listener for opening and closing details
    $(document).off('click', 'td.details-control').on('click', 'td.details-control', function(){
    	var idtab = $(this).attr('data-idtab');
    	var calltd = undefined;
    	if(idtab=='Lab') calltd = MedicalSupport.dtLab.DataTable();
    	else if(idtab=='Rad') calltd = MedicalSupport.dtRad.DataTable();
  		else if(idtab=='Med') calltd = MedicalSupport.dtMed.DataTable();
  		else if(idtab=='Gizi') calltd = MedicalSupport.dtGizi.DataTable();
  		else if(idtab=='Darah') calltd = MedicalSupport.dtDarah.DataTable(); /* s : coding_darah */
	
  		if ( calltd ) {
  			var tr = $(this).closest('tr');
	      var row = calltd.row( tr );
					
	      if ( row.child.isShown() ) {
	          // This row is already open - close it
	          row.child.hide();
	          tr.removeClass('shown');
	      }
	      else {
	          // Open this row 
	          row.child( MedicalSupport.formatDetail(row.data(), idtab) ).show();
	          tr.addClass('shown');
	      }
  		}
      
    });

    // bandingkan hasil
    $(document).off('click', '.bandingkan').on('click', '.bandingkan', function(){
    	/*$("#myModal").modal({
        remote: "http://192.168.0.13:5600/teramedikv36_final/index.php?mod=laboratory_compare_result&result=yes&vpilih[30419]=false&temp_now=1&all=&page=lab&regpid=70153&pid=10223&cmd=compare_result&RSDH56=u06prvkk16uklpribpirpmded5"
      });*/
      NewWindow('index.php?mod=laboratory_compare_result&result=yes&vpilih=&temp_now=1&all=&page=lab&regpid='+_REGPID+'&pid='+_PID+'&cmd=compare_result');
    });

		$(document).off('click', '.arsip_pa').on('click', '.arsip_pa', function(){
        var arsip = $(this).attr('data-arsip');
        if(arsip=='all') {
					$(this).attr('data-arsip', 'regpid');
					$(this).html('Lihat Semua Arsip');
					MedicalSupport.updateDatatable('LabPa', 'regpid');
        } else {
					$(this).attr('data-arsip', 'all');
					$(this).html('Hanya registrasi ini');
					MedicalSupport.updateDatatable('LabPa', 'all');
        }
    });

    // lihat semua arsip
    $(document).off('click', '.arsip').on('click', '.arsip', function(){    	
    	// var tb = MedicalSupport.dtLab.DataTable();
    	//tb.ajax.reload();
    	//$('#myTab1 #tabLab a').trigger('click');
    	// data-arsip
    	var arsip = $(this).attr('data-arsip');
    	if(arsip=='all') {
    		$(this).attr('data-arsip', 'regpid');
    		$(this).html('Lihat Semua Arsip');
    		MedicalSupport.updateDatatable('Lab', 'regpid');
    	} else {
    		$(this).attr('data-arsip', 'all');
    		$(this).html('Hanya registrasi ini');
    		MedicalSupport.updateDatatable('Lab', 'all');
    	}
    	
    });	

    $(document).off('change', '.checkbox-dataSiteLab').on('change', '.checkbox-dataSiteLab', function(){
	$('.arsip_rad').attr('data-arsip','regpid');
	$('#myTab1 #tabLab a').trigger('click');
    });

	$(document).off('change', '.checkbox-dataSiteRad').on('change', '.checkbox-dataSiteRad', function(){
		$('.arsip').attr('data-arsip','regpid');
		$('#myTab1 #tabRad a').trigger('click');
	});

    $(document).off('click', '.arsip_rad').on('click', '.arsip_rad', function(){    	
    	// var tb = MedicalSupport.dtRad.DataTable();
    	var arsip = $(this).attr('data-arsip');
    	if(arsip=='all') {
    		$(this).attr('data-arsip', 'regpid');
    		$(this).html('Lihat Semua Arsip');
    		MedicalSupport.updateDatatable('Rad', 'regpid');
    	} else {
    		$(this).attr('data-arsip', 'all');
    		$(this).html('Hanya registrasi ini');
    		MedicalSupport.updateDatatable('Rad', 'all');
    	}
    	
    });		

    // konfirmasi di tagihan sementara
    $(document).off('click', '.confirmation').on('click', '.confirmation', function(){
    	var count = 0, 
    			arr = [];
    	$("input:checked.is_confirmed").each(function(){
    		arr[count] = $(this).val();
				count++;
			});
    	
			if(count > 0) {
				if(confirm('Konfirmasi ?')) {
					MedicalSupport.saveBillConfirmation(arr);
				}				
			} else alert('First select the checkbox');
    });

    /* ORDER MODAL */
		$(document).off('click', '#ORDER').on('click', '#ORDER', function(){

			if(_MDL=='Pro') var mdl = 'procedure';
			else mdl = _MDL;

			$("#myModal").modal({
        remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_order_form&from=medical_support&mdl='+mdl+'&regpid='+_REGPID,
        backdrop: 'static', keyboard: false
      });

	$('#myModal .modal-dialog').removeAttr('style');
	$('#myModal .modal-dialog').addClass('modal-xl');

      /* masukan data ICD ke tiap2 diagnosa klinik */
      $.ajax({
		    url : _PATH + '/modules/patient/medical_support',
		    data : {'cmd': 'getPatientICD10', regpid: _REGPID},
		    type : 'get',
		    dataType: 'JSON',
		    async: false,
		    success : function(dt) {		    										
					$('#lab_diagnosa_klinik').text(dt.ret);
					$('#rad_diagnosa_klinik').text(dt.ret);
					$('#hemo_diagnosa_klinik').text(dt.ret);
					$('#rehab_diagnosa_klinik').text(dt.ret);
					$('#gizi_diagnosa_klinik').text(dt.ret);
					$('#darah_diagnosa_klinik').text(dt.ret);
					
					$('table[id$=SelectedProcedures]').each(function(){
						if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures' && $(this)[0].id!=null)
						{

							var str = $(this)[0].id;										
							var res = str.replace("SelectedProcedures", "");

							$('#'+res+'Form').find('textarea[id=supportnotes]').text(dt.ret);

						}
					});

		    },
		    error: function() {
		      alert('Failed!');
		    }
		  });

			//var icd = $('textarea[name=DIAGNOSIS]').val().trim();
			/*if( icd.trim() != 'No Diagnosis' && icd.trim() != '' ) {									
				$('#lab_diagnosa_klinik').text(icd);
				$('#rad_diagnosa_klinik').text(icd);
				$('#hemo_diagnosa_klinik').text(icd);
				$('#rehab_diagnosa_klinik').text(icd);
				$('#gizi_diagnosa_klinik').text(icd);
			}*/
		});

		/* INPUT ORDER TO SOAP */
		$(document).off('click', '#inputOrder').on('click', '#inputOrder', function(){

			//COMMENT DULU
			// $(this).text('Please Wait . . .');
			// $(this).prop('disabled',true);
			//COMMENT DULU

			popConfirm('Medical Order akan diproses, pastikan semua order sudah sesuai. Lanjutkan?', function(confirm){
				if ( confirm == 'Yes' ) {

					$('#bot1-Msg1').prop('disabled', true);

					$('.MessageBoxButtonSection button:first').text('Please Wait . . .');
					$('.MessageBoxButtonSection button:first').prop('disabled', true);
					
					var listLab 			= $('#labSelectedProcedures tbody tr');
					var ext_locid 		= $('#ext_locid').val();
					
					var listLabPa     = $('#lab_paSelectedProcedures tbody tr');

					var listRad 			= $('#radSelectedProcedures tbody tr');
					var ext_romid 		= $('#ext_romid').val();

					var listHemo 			= $('#hemoSelectedProcedures tbody tr');
					var listRehab 			= $('#rehabSelectedProcedures tbody tr');
					var listGizi 			= $('#giziSelectedProcedures tbody tr');
					var listProcedure = $('#procedureSelectedProcedures tbody tr');
					var dataTxt = '';
					var dataArr = {};

					/* loop row lab */
					if ( listLab.length > 0 ) {

						if ( $('#cek_perj_lab').prop('checked') == true  && $('#tgl_perj_lab').val()=='' ) {
							
								$.bigBox({
		                  title : "Tanggal Perjanjian Kosong",
						  				content : "Tanggal Perjanjian Wajib Diisi !",
	                  	color : "#C46A69",
	                  	icon : "fa fa-warning shake animated",
	                  	timeout : 8000
	              });

			    			return false;
				    	
				    }
				    	
						var labTxt = '# Lab : \n';
						var dk_lab = $('#lab_diagnosa_klinik').val();
				        var nk_lab = $('#lab_catatan_klinik').val();
						var tgl_sampling = $('#tgl_sampling').val();
						var jam_sampling = $('#jam_sampling').val();
						var tgl_perjanjian = $('#tgl_perj_lab').val();
						var lab_tester = $('#lab_tester_id').val();
						var type_con = $('#type_con_lab').val();
						var finish_note = $(`#finish_note_lab_${type_con}`).val();

						var lab_ids 		= [];
						var lab_citos 	= {};
						var lab_qtys 		= {};
						var lab_lgdids 	= {};

						if(lab_tester=='') {
			    		//alert(dt.msg);
			    		$.bigBox({
							title : "Dokter Laboratorium Belum dipilih",
												content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
							color : "#C46A69",
							icon : "fa fa-warning shake animated",
							timeout : 8000
						});

							return false;
						}
						if(dk_lab=='') {
							//alert(dt.msg);
							$.bigBox({
							title : "Diagnosa Klinis Belum di isi",
							content : "Silahkan di isi Diagnosa Klinis sebelum melanjutkan proses",
							color : "#C46A69",
							icon : "fa fa-warning shake animated",
							timeout : 8000
						});

							return false;
						}
						if(nk_lab=='') {
								//alert(dt.msg);
								$.bigBox({
								title : "Catatan Klinis Belum di isi",
								content : "Silahkan di isi Catatan Klinis sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}

						if (dk_lab )
							labTxt += 'Diagnosa Klinis : ' + dk_lab + '\n';

						$(listLab).each(function(){
							var name  = $(this).find('td:first').html().trim();
							var qty   = $(this).find('input[id=qty]').val();
							var cito  = $(this).find('input[id=cito]').is(':checked');
							var id    = $(this).find('input[id=dataId]').val();
							var lgdid = $(this).find('input[id=lgdid]').val();
							var xname = name.split(' : ');
							labTxt += xname + '\n';

							/* save ke temp table */
							var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'lab', id: id, cito: cito, text: name, qty: qty, diag: dk_lab};
							//$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							lab_ids.push(id);
							lab_qtys[id] 		= qty;
							lab_lgdids[id] 	= lgdid;
							lab_citos[id] 	= cito;
						});

						var data = {
							cmd: 'apiSaveOrderLab',
							regpid: REGPID,
							tester_id: lab_tester,
							diag_klinik: dk_lab,
							pid: PID,
							lpids: lab_ids,
							qtys: lab_qtys,
							lgdids: lab_lgdids,
							cito: '',
							citos: lab_citos,
							tgl_sampling: tgl_sampling,
							jam_sampling: jam_sampling,
							tgl_perjanjian: tgl_perjanjian,
							ext_locid: ext_locid,
							klinotes: nk_lab,
							type_con: type_con,
							finish_note: finish_note,
						};
						var data1 = {
							cmd: 'apiCekOrderLab',
							tester_id: lab_tester,
							pid: PID,
							lpids: lab_ids,
						};

					  $.ajax({
							url : _PATH + '/modules/patient/medical_support',
							data : data1,
							type : 'get',
							dataType: 'JSON',
							async: false,
							success : function(dt) {
								if(dt.success==false && dt.regpid != REGPID) {
									popConfirm(dt.msg + ', Lanjutkan?', function(confirm){
						    		if ( confirm == 'Yes' ) {
											$.ajax({
												url : _PATH + '/modules/patient/patient_notes',
												data : data,
												type : 'get',
												dataType: 'JSON',
												async: false,
												success : function(dt) {
													if(dt.success==false) {
														//alert(dt.msg);
															$.bigBox({
																title : "Error",
																content : dt.msg,
																color : "#C46A69",
																icon : "fa fa-warning shake animated",
																timeout : 8000
															});
													} else MedicalSupport.updateDatatable('Lab', 'reload');
												},
												error: function() {
													alert('Failed!');
												}
											});
										} else return false; 
									});
								}else{
									$.ajax({
										url : _PATH + '/modules/patient/patient_notes',
										data : data,
										type : 'get',
										dataType: 'JSON',
										async: false,
										success : function(dt) {
											if(dt.success==false) {
												//alert(dt.msg);
												$.bigBox({
													title : "Error",
													content : dt.msg,
													color : "#C46A69",
													icon : "fa fa-warning shake animated",
													timeout : 8000
												});
											} else {
												/*
												if ( dt.msg_double_order != '' ) {
													$.bigBox({
														title : "Warning",
														content : dt.msg_double_order+"<br>Tetapi Order Lab masih bisa dilanjutkan",
														color : "#C46A69",
														icon : "fa fa-warning shake animated",
														timeout : 8000
													});
												}
												*/
												MedicalSupport.updateDatatable('Lab', 'reload');
											}
										},
										error: function() {
											alert('Failed!');
										}
									});
								}
							},
							error: function() {
								alert('Failed!');
							}

						});
	
					}	// end if (length)

					      if ( listLabPa.length > 0 ) {
                                                if ( listRad.length > 0 ) {
                                                        var rad_tester = $('#rad_tester_id').val();

                                                        if(rad_tester=='') {
                                                                $.bigBox({
                                                  title : "Dokter Radiologi Belum dipilih",
                                                                  content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
                                                  color : "#C46A69",
                                                  icon : "fa fa-warning shake animated",
                                                  timeout : 8000
                                              });

                                                        return false;
                                                }
                                        }

                                                var labTxt = '# Lab Pa : \n';
                                                var dk_lab = $('#lab_pa_diagnosa_klinik').val();
                                                var nk_lab = $('#lab_pa_catatan_klinik').val();
                                                var tgl_sampling = $('#tgl_perj_lab_pa').val();
                                                var lab_tester = $('#lab_pa_tester_id').val();
						var lab_pa_bahan_berasal = $('input[name="lab_pa_bahan_berasal"]:checked').val();
						var lab_pa_bahan_berasal_lain = $('#lab_pa_bahan_berasal_lain').val();
						var lab_pa_lokasi_sakit = $('#lab_pa_lokasi_sakit').val();
						var lab_pa_mulai_fiksasi = $('input[name="lab_pa_mulai_fiksasi"]:checked').val();
						var lab_pa_reagen_fiksasi = $('input[name="lab_pa_reagen_fiksasi"]:checked').val();
						var lab_pa_reagen_fiksasi_lain = $('#lab_pa_reagen_fiksasi_lain').val();

                                                var lab_ids             = [];
                                                var lab_citos   = {};
                                                var lab_qtys            = {};
                                                var lab_lgdids  = {};

  if(lab_tester=='') {
                                        //alert(dt.msg);
                                        $.bigBox({
                  title : "Dokter Laboratorium Belum dipilih",
                                                                        content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
                  color : "#C46A69",
                  icon : "fa fa-warning shake animated",
                  timeout : 8000
              });

              return false;
                              }

                                                if ( dk_lab )
                                                        labTxt += 'Diagnosa Klinis : ' + dk_lab + '\n';

                                                $(listLabPa).each(function(){
                                                        var name  = $(this).find('td:first').html().trim();
                                                        var qty   = $(this).find('input[id=qty]').val();
                                                        var cito  = $(this).find('input[id=cito]').is(':checked');
                                                        var id    = $(this).find('input[id=dataId]').val();
                                                        var lgdid = $(this).find('input[id=lgdid]').val();
                                                        var xname = name.split(' : ');
                                                        labTxt += xname + '\n';

                                                        /* save ke temp table */
                                                        var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'lab', id: id, cito: cito, text: name, qty: qty, diag: dk_lab};
                                                        //$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

                                                        lab_ids.push(id);
                                                        lab_qtys[id]            = qty;
                                                        lab_lgdids[id]  = lgdid;
                                                        lab_citos[id]   = cito;
                                                });

						var lolos = true;
                                                $.ajax({
                                                        url : _PATH + '/modules/patient/medical_support',
                                                        data : {cmd: 'checkRequiredLpid', lpids: lab_ids},
                                                        type : 'get',
                                                        dataType: 'JSON',
                                                        async: false,
                                                        success : function(dt) {
                                                                if(dt.success==false) {
                                                                        $.bigBox({
                                                                                title : "Error",
                                                                                content : dt.msg,
                                                                                color : "#C46A69",
                                                                                icon : "fa fa-warning shake animated",
                                                                                timeout : 8000
                                                                        });
                                                                        return false;
                                                                } else {
                                                                        if(dt.ada == true){
                                                                                if(lab_pa_bahan_berasal == '' || lab_pa_lokasi_sakit == '' || lab_pa_mulai_fiksasi == '' || lab_pa_reagen_fiksasi == ''){
                                                                                        $.bigBox({
                                                                                                title : "Inputan belum lengkap",
                                                                                                content : "Silahkan lengkapi terlebih dahulu inputan nya.",
                                                                                                color : "#C46A69",
                                                                                                icon : "fa fa-warning shake animated",
                                                                                                timeout : 8000
                                                                                        });
											lolos = false;
                                                                                }
                                                                        }
                                                                }
                                                        },
                                                        error: function() {
                                                                alert('Failed!');
                                                        }
                                                });

						if(lolos == false){
							return false;
						}

                                                var data = {
                                                        cmd: 'apiSaveOrderLab',
                                                        regpid: REGPID,
                                                        tester_id: lab_tester,
                                                        diag_klinik: dk_lab,
                                                        pid: PID,
                                                        lpids: lab_ids,
                                                        qtys: lab_qtys,
                                                        lgdids: lab_lgdids,
                                                        cito: '',
                                                        citos: lab_citos,
                                                        tgl_sampling: tgl_sampling,
                                                        ext_locid: ext_locid,
							lab_pa_bahan_berasal: lab_pa_bahan_berasal,
							lab_pa_bahan_berasal_lain: lab_pa_bahan_berasal_lain,
							lab_pa_lokasi_sakit: lab_pa_lokasi_sakit,
							lab_pa_mulai_fiksasi: lab_pa_mulai_fiksasi,
							lab_pa_reagen_fiksasi: lab_pa_reagen_fiksasi,
							lab_pa_reagen_fiksasi_lain: lab_pa_reagen_fiksasi_lain,
                                            klinotes: nk_lab,
                                            is_pa: 't',
                                                };

                                                $.ajax({
                                            url : _PATH + '/modules/patient/patient_notes',
                                            data : data,
                                            type : 'get',
                                            dataType: 'JSON',
                                            async: false,
                                            success : function(dt) {
                                                if(dt.success==false) {
                                                        //alert(dt.msg);
                                                        $.bigBox({
                      title : "Error",
                      content : dt.msg,
                      color : "#C46A69",
                      icon : "fa fa-warning shake animated",
                      timeout : 8000
                  });
                                              } else MedicalSupport.updateDatatable('LabPa', 'reload');
                                            },
                                            error: function() {
                                              alert('Failed!');
                                            }
                                                });
                                        }       // end if (length)

					/* loop row rad */
					if ( listRad.length > 0 ) {
						var radTxt = '# Rad : \n';
						var dk_rad = $('#rad_diagnosa_klinik').val();
						var nk_rad = $('#rad_catatan_klinik').val();
						var tgl_sampling = $('#tgl_perj_rad').val();
						var rad_tester = $('#rad_tester_id').val();
						var tgl_perj_rad = $('#tgl_perj_rad').val();

						if(rad_tester=='') {
							//alert(dt.msg);
							$.bigBox({
								title : "Dokter Radiologi Belum dipilih",
													content : "Silahkan pilih dokter pemeriksa sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}
						
						if(dk_rad=='') {
							//alert(dt.msg);
							$.bigBox({
								title : "Clinical Diagnosis Belum di isi",
								content : "Silahkan di isi Clinical Diagnosis sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}
						if(nk_rad=='') {
							//alert(dt.msg);
							$.bigBox({
								title : "Clinical Notes Belum di isi",
								content : "Silahkan di isi Clinical Notes sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}

						var rad_ids 		= [];
						var rad_citos 	= {};
						var rad_qtys    = {}; /* fix bug qty rad */

						$(listRad).each(function(){
							var name = $(this).find('td:first').html().trim();
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();
							var cito = $(this).find('input[id=cito]').is(':checked');
							var xname = name.split(' : ');
							radTxt += xname + '\n';

							/* save ke temp table */
							var data = {cmd: 'saveTempDataSoap', regpid: REGPID, tipe: 'rad', id: id, cito: cito, text: name, qty: qty, diag: dk_rad};
							//$.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							rad_ids.push(id);
							rad_citos[id] = cito;
							rad_qtys[id] 	= qty; /* fix bug qty rad */
						});

						var data = {
							cmd: 'apiSaveOrderRad',
							regpid: REGPID,
							tester_id: rad_tester,
							ref_notes: dk_rad,
							pid: PID,
							rsids: rad_ids,
							citos: rad_citos,
							ext_romid: ext_romid,
							tgl_sampling: tgl_sampling,
							tgl_perj_rad: tgl_perj_rad,
              klinotes: nk_rad,
              qtys: rad_qtys, /* fix bug qty rad */
						};

						var data1 = {
							cmd: 'apiCekOrderRad',
							pid: PID,
							rsids: rad_ids,
						};

						$.ajax({
							url : _PATH + '/modules/patient/medical_support',
							data : data1,
							type : 'get',
							dataType: 'JSON',
							async: false,
							success : function(dt) {
								if(dt.success==false && dt.regpid != REGPID) {
									popConfirm(dt.msg + ', Lanjutkan?', function(confirm){
										if ( confirm == 'Yes' ) {
											$.ajax({
												url : _PATH + '/modules/patient/patient_notes',
												data : data,
												type : 'get',
												dataType: 'JSON',
												async: false,
												success : function(dt) {
													if(dt.success==false) {
														//alert(dt.msg);
														$.bigBox({
															title : "Error",
															content : dt.msg,
															color : "#C46A69",
															icon : "fa fa-warning shake animated",
															timeout : 8000
														});
													} else MedicalSupport.updateDatatable('Rad', 'reload');
												},
												error: function() {
													alert('Failed!');
												}
											});
										} else return false; 
									});
								}else{
									$.ajax({
										url : _PATH + '/modules/patient/patient_notes',
										data : data,
										type : 'get',
										dataType: 'JSON',
										async: false,
										success : function(dt) {
											if(dt.success==false) {
												//alert(dt.msg);
												$.bigBox({
													title : "Error",
													content : dt.msg,
													color : "#C46A69",
													icon : "fa fa-warning shake animated",
													timeout : 8000
												});
											} else MedicalSupport.updateDatatable('Rad', 'reload');
										},
										error: function() {
											alert('Failed!');
										}
									});
								}
							},
							error: function() {
								alert('Failed!');
							}

						});

					}	// end if (length)

					$('table[id$=SelectedProcedures]').each(function(){

						if($(this)[0].id!='labSelectedProcedures' && $(this)[0].id!='lab_paSelectedProcedures' && $(this)[0].id!='radSelectedProcedures' && $(this)[0].id!='hemoSelectedProcedures' && $(this)[0].id!='rehabSelectedProcedures' && $(this)[0].id!='giziSelectedProcedures' && $(this)[0].id!='procedureSelectedProcedures' && $(this)[0].id!='equipmentSelectedProcedures')
						{
							/* loop row other medical support .... */
							if ( $(this).find('tbody tr').length > 0 ) {
								var str = $(this)[0].id;
								var res = str.replace("SelectedProcedures", "");
								var supportdid = $('#'+res+'Form').find('input[id=supportdid]').val();
								var srt_doc_id 	= $('div#'+res+'Form').find('select[id=tdk_doc_id]').val();
								var str_notes = $('div#'+res+'Form').find('textarea[id=supportnotes]').val();
                var str_notes_klinik = $('div#'+res+'Form').find('textarea[id=supportnotes_klinik]').val();

								var srt_ids 		= [];
								var srt_qtys 		= {};
								var support_dranastesi = {};

								$($(this).find('tbody tr')).each(function(){							
									var id   = $(this).find('input[id=dataId]').val();
									var qty  = $(this).find('input[id=qty]').val();
									var dranastesi = $(this).find('select[id=dr_anastesi]').val();

									srt_ids.push(id);
									srt_qtys[id] 	= qty;
									support_dranastesi[id] = dranastesi;
								});
								
								var data = {
									cmd: 'apiSaveTindakan',
									regpid: _REGPID,
									doc_id: srt_doc_id,
									dr_anastesi: support_dranastesi,
									pid: _PID,
									did: supportdid,
									notes: str_notes,
									ptiid: srt_ids,
									qtys: srt_qtys,
                  klinotes: str_notes_klinik,
								};								
								
								$.ajax({
							    url : _PATH + '/modules/patient/patient_notes',
							    data : data,
							    type : 'get',
							    dataType: 'JSON',
							    async: false,
							    success : function(dt) {
							    	if(dt.success==false) {
							    		//alert(dt.msg);
							    		$.bigBox({
                          title : "Error",
                          content : dt.msg,
                          color : "#C46A69",
                          icon : "fa fa-warning shake animated",
                          timeout : 8000
                      });
							      } else {
							      	var type = res.charAt(0).toUpperCase() + res.substr(1).toLowerCase();
							      	MedicalSupport.updateDatatable(type, 'reload');
							      }
							    },
							    error: function() {
							      alert('Failed!');
							    }
								});
								
							}	// end if (length)

						}	// end if (support)

					});

					/* loop row hemo */
					/*
					if ( listHemo.length > 0 ) {
						var hemoTxt = '# Hemo : \n';
						var hemoArr = [];
						$(listHemo).each(function(){
							var name = $(this).find('td:first').html().trim();
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();
							hemoTxt += name + ', Qty: ' + qty + '\n';
							hemoArr.push({'id': id, 'qty': qty});
						});
						dataTxt += hemoTxt;
					}

					MedicalSupport.updateDatatable('tabPro', 'reload');
					*/

					/* loop row hemodialisa .... */
					if ( listHemo.length > 0 ) {						
						var srt_doc_id 	= $('#hemoForm').find('select[id=tdk_doc_id]').val();
						var str_notes = $('#hemoForm').find('textarea[id=hemo_diagnosa_klinik]').val();
						var str_notes1 = $('#hemoForm').find('textarea[id=hemo_catatan_klinik]').val();

						if(str_notes=='') {
							//alert(dt.msg);
							$.bigBox({
							title : "Clinical Diagnosis Belum di isi",
							content : "Silahkan di isi Clinical Diagnosis sebelum melanjutkan proses",
							color : "#C46A69",
							icon : "fa fa-warning shake animated",
							timeout : 8000
						});

							return false;
						}
						if(str_notes1=='') {
								//alert(dt.msg);
								$.bigBox({
								title : "Clinical Notes Belum di isi",
								content : "Silahkan di isi Clinical Notes sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}

						var srt_ids 		= [];
						var srt_qtys 		= {};

						$(listHemo).each(function(){							
							var id   = $(this).find('input[id=dataId]').val();
							var qty  = $(this).find('input[id=qty]').val();		

							srt_ids.push(id);
							srt_qtys[id] 	= qty;
						});
						
						var data = {
							cmd: 'apiSaveOrderHemo',
							regpid: _REGPID,
							doc_id: srt_doc_id,
							pid: _PID,							
							notes: str_notes,
							ptiid: srt_ids,
							qtys: srt_qtys
						};

						var data1 = {
							cmd: 'apiCekOrderHemo',
							pid: _PID,			
							ptiid: srt_ids
						};

						$.ajax({
							url : _PATH + '/modules/patient/medical_support',
							data : data1,
							type : 'get',
							dataType: 'JSON',
							async: false,
							success : function(dt) {
								if(dt.success==false && dt.regpid != REGPID) {
									popConfirm(dt.msg + ', Lanjutkan?', function(confirm){
							if ( confirm == 'Yes' ) {
								$.ajax({
									url : _PATH + '/modules/patient/patient_notes',
									data : data,
									type : 'get',
									dataType: 'JSON',
									async: false,
									success : function(dt) {
										if(dt.success==false) {
											//alert(dt.msg);
											$.bigBox({
								  title : "Error",
								  content : dt.msg,
								  color : "#C46A69",
								  icon : "fa fa-warning shake animated",
								  timeout : 8000
							  });
									  } else MedicalSupport.updateDatatable('Hemo', 'reload');
									},
									error: function() {
									  alert('Failed!');
									}
									});
								} else return false; 
						});
						}else{
							$.ajax({
								url : _PATH + '/modules/patient/patient_notes',
								data : data,
								type : 'get',
								dataType: 'JSON',
								async: false,
								success : function(dt) {
									if(dt.success==false) {
										//alert(dt.msg);
										$.bigBox({
							  title : "Error",
							  content : dt.msg,
							  color : "#C46A69",
							  icon : "fa fa-warning shake animated",
							  timeout : 8000
						  });
								  } else MedicalSupport.updateDatatable('Hemo', 'reload');
								},
								error: function() {
								  alert('Failed!');
								}
								});
						}
							},
							error: function() {
							alert('Failed!');
							}

						});

						
					}	// end if (length)

					/* loop row rehab medik .... */
					if ( listRehab.length > 0 ) {
						var srt_doc_id 	= $('#rehabForm').find('select[id=tdk_doc_rehab]').val();
						var countorder = $('input[name="consul_ordered[]"]:checked').length;
						var str_diag = $('#rehabForm').find('textarea[id=rehab_diagnosa_klinik]').val();
						var str_notes = $('#rehabForm').find('textarea[id=rehab_catatan_klinik]').val();
						//var rehab_is_order = $('#rehabForm').find('input[id=is_order_rehab]');	

						if(countorder > 0) {
							if(str_diag=='') {
								//alert(dt.msg);
								$.bigBox({
									title : "Clinical Diagnosis Belum di isi",
									content : "Silahkan di isi Clinical Diagnosis sebelum melanjutkan proses",
									color : "#C46A69",
									icon : "fa fa-warning shake animated",
									timeout : 8000
								});

								return false;
							}
							if(str_notes=='') {
								//alert(dt.msg);
								$.bigBox({
									title : "Clinical Notes Belum di isi",
									content : "Silahkan di isi Clinical Notes sebelum melanjutkan proses",
									color : "#C46A69",
									icon : "fa fa-warning shake animated",
									timeout : 8000
								});

								return false;
							}
							var srt_ids             = [];
							var srt_qtys            = {};

							$(listRehab).each(function(){
								var id   = $(this).find('input[id=dataId]').val();
								var qty  = $(this).find('input[id=qty]').val();

								srt_ids.push(id);
								srt_qtys[id]    = qty;
							});

							var arrorder = new Array(); var i = 0;
							$('input[name="consul_ordered[]').each(function () {
								if(this.checked) {
									arrorder[i] = $(this).val();							    
									i = i + 1;
								}
							});

							var data = {
								cmd: 'apiSaveOrderRehab',
								regpid: _REGPID,
								doc_id: srt_doc_id,
								pid: _PID,							
								diag: str_diag,
								notes: str_notes,
								ptiid: srt_ids,
								qtys: srt_qtys,
								consul_ordered: arrorder
							};

							$.ajax({
								url : _PATH + '/modules/patient/patient_notes',
								data : data,
								type : 'get',
								dataType: 'JSON',
								async: false,
								success : function(dt) {						    	
									if(dt.success==false) {
										//alert(dt.msg);
										$.bigBox({
											title : "Error",
											content : dt.msg,
											color : "#C46A69",
											icon : "fa fa-warning shake animated",
											timeout : 8000
										});
									} else MedicalSupport.updateDatatable('Rehab', 'reload');						      
								},
								error: function() {
									alert('Failed!');
								}
							});

						} // if(countorder == 0)
					}
					var gizi_is_order = $('#giziForm').find('input[id=is_order]');
					var gizi_notes = $('#giziForm').find('textarea[id=gizi_diagnosa_klinik]').val();
					var gizi_catatan_klinik = $('#giziForm').find('textarea[id=gizi_catatan_klinik]').val();

					if(gizi_is_order.is(':checked') && gizi_notes != '') {
						var giziTxt = '# Gizi : \n' + gizi_notes;
						var srt_doc_id 	= $('#giziForm').find('select[id=tdk_doc_id]').val();

						var data = {
							cmd: 'apiSaveGizi',
							regpid: REGPID,
							doc_id: srt_doc_id,
							pid: _PID,							
							diag: gizi_notes,
              gizi_catatan_klinik: gizi_catatan_klinik,
						};
						
						// $.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');
						
						if(gizi_notes=='') {
							//alert(dt.msg);
							$.bigBox({
								title : "Clinical Diagnosis Belum di isi",
								content : "Silahkan di isi Clinical Diagnosis sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}
						if(gizi_catatan_klinik=='') {
							//alert(dt.msg);
							$.bigBox({
								title : "Clinical Notes Belum di isi",
								content : "Silahkan di isi Clinical Notes sebelum melanjutkan proses",
								color : "#C46A69",
								icon : "fa fa-warning shake animated",
								timeout : 8000
							});

							return false;
						}


						$.ajax({
					    url : _PATH + '/modules/patient/patient_notes',
					    data : data,
					    type : 'get',
					    dataType: 'JSON',
					    async: false,
					    success : function(dt) {
					    	if(dt.success==false) {
					    		//alert(dt.msg);
					    		$.bigBox({
										title : "Error",
										content : dt.msg,
										color : "#C46A69",
										icon : "fa fa-warning shake animated",
										timeout : 8000
									});
					      } else MedicalSupport.updateDatatable('Gizi', 'reload');
					    },
					    error: function() {
					      alert('Failed!');
					    }
						});

						dataTxt += giziTxt;
					}

					/* s : coding_darah */
					var vol_darah = $('#darahForm').find('input[id=vol]').val();
					if(vol_darah != ''){
						var kode_jenis_darah 					= $('#darahForm').find('select[id=kode_jenis]').val();
						var diagnosa_klinik_darah 		= $('#darahForm').find('textarea[id=darah_diagnosa_klinik]').val();
						var tgl_order_darah 					= $('#darahForm').find('input[id=tgl_order]').val();
						var tgl_transfusi_sebelum_darah = $('#darahForm').find('input[id=tgl_transfusi_sebelum]').val();
						var transfusi_darah_chk				= $('#darahForm').find('input[id=transfusi_sebelum]');
						var transfusi_darah 					= $('#darahForm').find('input[id=transfusi_sebelum]').val();
						var doc_id_darah 							= $('#darahForm').find('select[id=tdk_doc_id]').val();
						// var diagnosa_klinik_darah 		= $('#darahForm').find('textarea[id=darah_diagnosa_klinik]').val();
						var kadar_hb_darah 						= $('#darahForm').find('input[id=kadar_hb]').val();
						var indikasi_transfusi_darah_chk 	= $('#darahForm').find('input[id=indikasi_transfusi]');
						var indikasi_transfusi_darah 	= $('#darahForm').find('input[id=indikasi_transfusi]:checked').val();
						var gejala_darah 						  = $('#darahForm').find('input[id=gejala]').val();
						var rhesus_darah_chk					= $('#darahForm').find('input[id=rhesus]');
						var rhesus_darah						  = $('#darahForm').find('input[id=rhesus]').val();
						var golongan_darah 					  = $('#darahForm').find('select[id=gol_darah]').val();
						var jumlah_darah 							= $('#darahForm').find('input[id=jumlah]').val();
						var keterangan_darah			 		= $('#darahForm').find('textarea[id=keterangan]').val();
						var kadar_trombosit_darah 		= $('#darahForm').find('input[id=kadar_trombosit]').val();
						var penerimaan_darah			 		= $('#darahForm').find('input[name="penerimaan_darah"]:checked').val();
						var transfusi_ke_darah 				= $('#darahForm').find('input[id=transfusi_ke]').val();
						// if(transfusi_darah_chk.is(':checked') && doc_id_darah != '' && diagnosa_klinik_darah != '' && kadar_hb_darah != '' && indikasi_transfusi_darah_chk.is(':checked') && gejala_darah != '' && kode_jenis_darah != '' && rhesus_darah_chk.is(':checked') && golongan_darah != '' && jumlah_darah != '' && vol_darah != '' && keterangan_darah!='') {
						var tipe_order								= $('#darahForm').find('input[name="tipe_order"]:checked').val();
						if (
							transfusi_darah_chk.is(':checked') && 
							doc_id_darah != '' && 
							diagnosa_klinik_darah != '' && 
							indikasi_transfusi_darah_chk.is(':checked') && 
							kode_jenis_darah != '' && 
							vol_darah != '' && 
							kadar_hb_darah !='' && 
							kadar_trombosit_darah !=''
						) {
							if(indikasi_transfusi_darah == 't' && gejala_darah == ''){
								alert('Harap isi riwayat reaksi transfusi jika ada reaksi transfusi');
								return false;	
							}
							// var giziTxt = '# Gizi : \n' + gizi_notes;
							var data = {
								cmd: 'apiSaveDarah',
								regpid: REGPID,
								pid: _PID,							
								tgl_diperlukan: tgl_order_darah,
								doctor_id: doc_id_darah,
								transfusi_sebelum: transfusi_darah,
								darah_diagnosa_klinik: diagnosa_klinik_darah,
								kadar_hb: kadar_hb_darah,
								indikasi_transfusi: indikasi_transfusi_darah,
								gejala: gejala_darah,
								jenis_darah: kode_jenis_darah,
								rhesus: rhesus_darah,
								gol_darah: golongan_darah,
								jumlah: jumlah_darah,
								vol: vol_darah,
								keterangan: keterangan_darah,
								tgl_transfusi_sebelum: tgl_transfusi_sebelum_darah,
								kadar_trombosit: kadar_trombosit_darah,
								penerimaan: penerimaan_darah,
								tipe_order: tipe_order,
								transfusi_ke : transfusi_ke_darah
							};
							// alert(data);
							// $.get(_PATH + '/modules/patient/patient_notes', data, function(d){}, 'json');

							$.ajax({
								url : _PATH + '/modules/patient/patient_notes',
								data : data,
								type : 'get',
								dataType: 'JSON',
								async: false,
								success : function(dt) {
									if(dt.success==false) {
										alert(dt.msg);
										$.bigBox({
											title : "Error",
											content : dt.msg,
											color : "#C46A69",
											icon : "fa fa-warning shake animated",
											timeout : 8000
										});
									} else MedicalSupport.updateDatatable('Darah', 'reload');
								},
								error: function() {
									alert('Error Inputan Data !');
								}
							});

							// dataTxt += giziTxt;
						}else{
							alert('Harap isi semua inputan !');
							return false;
						}
				 	}
					/* e : coding_darah */

					closeModal();
					$('#myModal .modal-dialog').removeClass('modal-xl');
				} // endif confirm yes
			});
		});

		/*
		    // reload page in tab
		    if ( _MDL ) {
		    	if ( _interval ) {
		    		clearInterval(_interval);
		    	}
					_interval = setInterval(function(){ MedicalSupport.updateDatatable(_MDL, ''); }, 60000); // 30 detik = 30000
		    }
	    */

	},

	getList: function(type, param='') {		
		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiGetResultPatient', type:type, pid:_PID, regpid: _REGPID, regnum:_REGNUM, param:param, site: $('#'+type+' input[name="checkbox-dataSite"]:checked').val(), JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function() {
				MedicalSupport.closeModalLoading();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'MedicalSupport','getList',{type:type,param:param});
										return false;
									} else {								

										if(type=='Pro') {

											if ( ! $.fn.DataTable.isDataTable( '#tblPro' ) ) {
												MedicalSupport.setDatatable(data, type, '#tblPro');
											} else {
												MedicalSupport.updateDatatable('Pro', 'reload');
											}

										} else if(type=='Equ') {

											if ( ! $.fn.DataTable.isDataTable( '#tblEqu' ) ) {
												MedicalSupport.setDatatableEqu(data, type, '#tblEqu');
											} else {
												MedicalSupport.updateDatatable('Equ', 'reload');
											}

										} else if(type=='Med') {

											if ( ! $.fn.DataTable.isDataTable( '#tblMed' ) ) {
												MedicalSupport.setDatatableMed(data, type, '#tblMed');
											} else {
												MedicalSupport.updateDatatable('Med', 'reload');
											}

										} else if(type=='Hemo') {

											if ( ! $.fn.DataTable.isDataTable( '#tblHemo' ) ) {
												MedicalSupport.setDatatableHemo(data, type, '#tblHemo');
											} else {
												MedicalSupport.updateDatatable('Hemo', 'reload');
											}

										} else if(type=='Rehab') {

											if ( ! $.fn.DataTable.isDataTable( '#tblRehab' ) ) {
												MedicalSupport.setDatatableRehab(data, type, '#tblRehab');
											} else {
												MedicalSupport.updateDatatable('Rehab', 'reload');
											}

										} else if(type=='Gizi') {

											if ( ! $.fn.DataTable.isDataTable( '#tblGizi' ) ) {
												MedicalSupport.setDatatableGizi(data, type, '#tblGizi');
											} else {
												MedicalSupport.updateDatatable('Gizi', 'reload');
											}

										} else if(type=='Lab') {
											if ( ! $.fn.DataTable.isDataTable( '#tblLab' ) ) {
												MedicalSupport.setDatatableLab(data, type, '#tblLab');
											} else {
											  MedicalSupport.updateDatatable('Lab', 'reload');
											}
										} else if(type=='LabPa') {
											if ( ! $.fn.DataTable.isDataTable( '#tblLabPa' ) ) {
													MedicalSupport.setDatatableLabPa(data, type, '#tblLabPa');
											} else {
												MedicalSupport.updateDatatable('LabPa', 'reload');
											}
										} else if(type=='Rad') {
											if ( ! $.fn.DataTable.isDataTable( '#tblRad' ) ) {
												MedicalSupport.setDatatableRad(data, type, '#tblRad');
											} else {
												MedicalSupport.updateDatatable('Rad', 'reload');
											}										
										} else if(type=='Darah') { /* coding_darah */
											if ( ! $.fn.DataTable.isDataTable( '#tblDarah' ) ) {
												MedicalSupport.setDatatableDarah(data, type, '#tblDarah');
											} else {
											  MedicalSupport.updateDatatable('Darah', 'reload');
											}
										}else if(type=='All') {
											
											if ( ! $.fn.DataTable.isDataTable( '#tblAll' ) ) {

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
										} else{
											if ( ! $.fn.DataTable.isDataTable( '#tbl' + type ) ) {
												MedicalSupport.setMedicalSupportDatatable(data, type, '#tbl' + type);
											} else {
												MedicalSupport.updateDatatable(type, 'reload');
											}
										}											
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	setDatatableLabPa: function(data, typetab, idname){
		var datatableHelper                     = undefined;
		var datatableFixedColumn        = undefined;
		var datatableColReorder         = undefined;
		var datatableTabletools         = undefined;

		var breakpointDefinition = {
				tablet : 1024,
				phone : 480
		};

		MedicalSupport.dtLab = $(idname).dataTable({
			"aaSorting": [],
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
					{defaultContent:''}
			],

			"columnDefs": [
				{
					"targets": [ 0 ],
					"visible": false
				},

				//24092020
				{
					"targets": [3],
					"render": function(data, type, row, meta) {
						return "";
					}
				},
				//24092020
				{
					"targets": [ 1 ],
					"createdCell":  function (td, cellData, rowData, row, col) {
						$(td).attr('data-idtab', 'LabPa');
					}
				},

				{
					"render": function( data, type, row, meta ) {
						//return tplDel.innerHTML.trim();
						var arrAttr = row[0];
						var arr = arrAttr.split('|');
            let esign_data = row[12].split('|');
            let esignStatus = parseInt(esign_data[0]);
            let dataSigner = esign_data[esign_data.length - 1];	
						let tplRender = '';
						tpl = $.parseHTML(tplBtnLabPrint.innerHTML.trim());
						tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-tipelab':arr[7], 'data-idorder':arr[0], 'data-typetab':typetab});

						// if(arr[5]=='t') return tpl[0].outerHTML;
						// else return 'Belum ada hasil';

						tpl_del = $.parseHTML(tplBtnLabDel.innerHTML.trim());
						tpl_del = $(tpl_del).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab });

						var tpl_view_doc = $.parseHTML(tplBtnLabViewDoc.innerHTML.trim());
						tpl_view_doc = $(tpl_view_doc).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab, 'data-adlid': arr[9] });

            tplEsignDoc = $.parseHTML(tplBtnEsignDoc.innerHTML.trim());
            tplEsignDoc = $(tplEsignDoc).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'laboratorium', 'data-esign-regpid': arr[3] });
						// alert(arr[6]);
            if (arr[6]=='t') {
              tplRender = tpl[0].outerHTML;

              if (esignStatus < 0) {
                //tplRender = tplEsignRequest[0].outerHTML + tplRender;
              } else if (esignStatus < 2) {
                //tplRender = tplEsignSign[0].outerHTML + tplRender;
                //tplRender = tplEsignDel[0].outerHTML + tplRender;
                //tplRender = tplEsignCheckStatus[0].outerHTML + tplRender;
              } else {
                //tplRender = tplEsignDel[0].outerHTML + tplRender;
                tplRender = tplEsignDoc[0].outerHTML + tplRender;
              }

            }else{
              if(arr[5] == 't'){
                tplRender = 'Belum Ada Hasil';
              }else{
                //  return 'Belum Dikonfirmasi' + '   ' + tpl_del[0].outerHTML;
                tplRender =  tpl_del[0].outerHTML;
              }
            }
		if(arr[9]){
			tplRender += tpl_view_doc[0].outerHTML;
		}
						return '<div class="flex-center">'+tplRender+'</div>';

					},
					"targets": [11]
					},
				{
					"targets": [8],
					"render": function(data, type, row, meta) {
						var arrAttr = row[0];
						var arr = arrAttr.split('|');

						if (arr[6]=='t') {
								return row[8]
						}else{
								if(arr[5] == 't'){
										return row[8]
								}else{
										return 'Belum Dikonfirmasi';
								}
						}
					}
				},
	            {
	                "targets": [9],
	                "render": function(data, type, row, meta) {
	                    return row[10]
	                }
	            },
				{
                                        "targets": [10],
                                        "render" : function(data, type, row, meta){
                                                return row[11]
                                        }
                                },
			],
		});
	},
	
	updateDatatable: function(type, param='') {
		console.log('test : ' + type);
		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiGetResultPatient', type:type, pid:_PID, regpid: _REGPID, regnum:_REGNUM, param:param, site: $('#'+type+' input[name="checkbox-dataSite"]:checked').val(), JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			beforeSend: function() {
				//MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function() {
				//MedicalSupport.closeModalLoading();
			},
			success 	: function(data) {										
										if(type=='Lab') {
											$('a.arsip').html('Lihat Semua Arsip');
										}										
											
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

	delTreat: function(val,typetab,pid,regpid,regnum,idorder) {
		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiDelTreatment', val:val, type:typetab, pid:pid, regpid: regpid, regnum:regnum, idorder:idorder, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'MedicalSupport','delTreat',{val:val,typetab:typetab,pid:pid,regpid:regpid,regnum:regnum,idorder:idorder});
										return false;
									} else {
										if ( data.status == 'billConfirm' ) alert('Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan');
										else if ( data.status == 'billPayment' ) alert('Tindakan \\n \\n '+data.ordername+' \\nTidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! Harap konfirmasi dengan bagian keuangan dan bagian kasir');
										else if ( data.status == 'failed' ) alert('Failed!');
										else if ( data.status == 'success' ) alert('Success.');
										else alert('Undefined!');

										MedicalSupport.updateDatatable(typetab, 'reload');
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	updateStatusDarah: function(val,typetab,pid,regpid,regnum,idorder,is_reaksi) {		
    // console.log('typetab: ' + typetab);

		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiUpdateStatusDarah', val:val, type:typetab, pid:pid, regpid: regpid, regnum:regnum, idorder:idorder,is_reaksi:is_reaksi, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.msg == 'Success' ){
										alert('Success.');

										MedicalSupport.updateDatatable(typetab, 'reload');
									} else {
										alert('Error!');

										MedicalSupport.updateDatatable(typetab, 'reload');
									}
						  },
			async 	: false,
			cache		: false
		});
	},

	updateSamplingDarah: function(val,typetab,pid,regpid,regnum,idorder) {		
    // console.log('typetab: ' + typetab);

		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiUpdateSamplingDarah', val:val, type:typetab, pid:pid, regpid: regpid, regnum:regnum, idorder:idorder, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.msg == 'Success' ){
										alert('Success.');

										MedicalSupport.updateDatatable(typetab, 'reload');
									} else {
										alert('Error!');

										MedicalSupport.updateDatatable(typetab, 'reload');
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
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [10] 
	      }
	    ],

		});
	},

	setDatatableEqu: function(data, typetab, idname){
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
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [9] 
	      }
	    ],

		});
	},

	setDatatableLab: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480	
		};

		MedicalSupport.dtLab = $(idname).dataTable({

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
          "targets": [ 11, 12 ],
          "className": 'text-center',
        },
				{
	      	"targets": [ 0 ],
          "visible": false
	      },

		//24092020
		// {
		// 	"targets": [3],
		// 	"render": function(data, type, row, meta) {
		// 		return "";
		// 	}
		// },
		//24092020
	      {
	      	"targets": [ 1 ],
          "createdCell":  function (td, cellData, rowData, row, col) {
          	$(td).attr('data-idtab', 'Lab'); 
        	},
			"render": {
                                display: function (data, type, row) {
                                        return '';
                                },
                                sort: function (data, type, row) {
                                        return row[1];
                                }
                        }
	      },
		{
                        "targets": [2],
                        "render": function( data, type, row, meta ){
				var arrAttr = row[12];
				var arr = arrAttr.split('|');
				return data+'<br><b>'+arr[0]+'</b>';
			}
                },
				{
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');
				var arrSite = row[12];
				var arrS = arrSite.split('|');

            let tplRender = '';

            tpl = $.parseHTML(tplBtnLabPrint.innerHTML.trim());
			tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab, 'data-tipelab':arr[7], 'data-dirlab':arr[8], 'data-site':arrS[1]});
            // tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

            // if(arr[5]=='t') return tpl[0].outerHTML;
            // else return 'Belum ada hasil';

            tpl_del = $.parseHTML(tplBtnLabDel.innerHTML.trim());
            tpl_del = $(tpl_del).attr({ 'data-regpid': arr[3], 'data-regnum': arr[2], 'data-pid': arr[1], 'data-idorder': arr[0], 'data-typetab': typetab });

            let esign_data = row[13].split('|');
            let esignStatus = parseInt(esign_data[0]);
            let dataSigner = esign_data[esign_data.length - 1];
            tplEsignRequest = $.parseHTML(tplBtnEsignRequest.innerHTML.trim());
            tplEsignRequest = $(tplEsignRequest).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign': row[13], 'data-esign-source': 'laboratorium' });

            tplEsignSign = $.parseHTML(tplBtnEsignSign.innerHTML.trim());
            tplEsignSign = $(tplEsignSign).attr({ 'data-regpid': arr[3], 'data-idorder': arr[0], 'data-idsource': 'laboratorium', 'data-signer': dataSigner });

            tplEsignCheckStatus = $.parseHTML(tplBtnEsignCheckStatus.innerHTML.trim());
            tplEsignCheckStatus = $(tplEsignCheckStatus).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'laboratorium' });

            tplEsignDoc = $.parseHTML(tplBtnEsignDoc.innerHTML.trim());
            tplEsignDoc = $(tplEsignDoc).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'laboratorium', 'data-esign-regpid': arr[3] });

            tplEsignDel = $.parseHTML(tplBtnEsignDel.innerHTML.trim());
            tplEsignDel = $(tplEsignDel).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'laboratorium', 'data-esign-regpid': arr[3] });

            // alert(arr[6]);
            if (arr[6]=='t') {
              tplRender = tpl[0].outerHTML;

              if (esignStatus < 0) {
                tplRender = tplEsignRequest[0].outerHTML + tplRender;
              } else if (esignStatus < 2) {
                tplRender = tplEsignSign[0].outerHTML + tplRender;
                tplRender = tplEsignDel[0].outerHTML + tplRender;
                tplRender = tplEsignCheckStatus[0].outerHTML + tplRender;
              } else {
                tplRender = tplEsignDel[0].outerHTML + tplRender;
                tplRender = tplEsignDoc[0].outerHTML + tplRender;
              }

            }else{
              if(arr[5] == 't'){
                tplRender = 'Belum Ada Hasil';
              }else{
                //  return 'Belum Dikonfirmasi' + '   ' + tpl_del[0].outerHTML;
                tplRender =  tpl_del[0].outerHTML;
              }
            }

			if(arrS[1] == '1') { // Jika site lain
				if(arr[6] == 't') {
					return '<div class="flex-center">'+tplRender+'</div>';
				} else if(arr[5] == 't') {
					return 'Belum Ada Hasil';
				} else {
					return '';
				}
			} else {
				return '<div class="flex-center">'+tplRender+'</div>';
			}
	      	}, 
	      	"targets": [12] 
	      },

			//24092020
				{
                        "targets": [8],
                        "render": function(data, type, row, meta) {
				var arrAttr = row[0];
                      		var arr = arrAttr.split('|');

                                if (arr[6]=='t') {
                                        return row[8]
                                }else{
                                        if(arr[5] == 't'){
                                                return row[8]
                                        }else{
						var arrSite = row[12];
						var arrS = arrSite.split('|');
						if(arrS[1] == '1'){ // Jika site lain
							return row[8]
						}else{
							return row[8]
                                                	//return 'Belum Dikonfirmasi';
						}
                                        }
                                }


                        }
                },
                //24092020

		{
                "targets": [10],
                "render": function(data, type, row, meta) {
                    var arrAttr = row[0];
                    var arr = arrAttr.split('|');

                    if (arr[6] != 't' && arr[5] != 't') {
                        return 'Belum Dikonfirmasi';
                    } else {
                        return data || '';
                    }
                }
            },


	    ],
		order: [[1, 'desc']],
		});
	},

	setDatatableRad: function(data, typetab, idname){
		//console.log(data);
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		MedicalSupport.dtRad = $(idname).dataTable({

			"order": [],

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
          "targets": [ 11, 12 ],
          "className": 'text-center',
        },
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
	      {
	      	"targets": [ 1 ],
          "createdCell":  function (td, cellData, rowData, row, col) {
          	$(td).attr('data-idtab', 'Rad'); 
        	},
			"render": {
				display: function (data, type, row) {
					return '';
				},
				sort: function (data, type, row) {
					return row[1];
				}
			}
	      },
		  {
			"targets": [2],
			"render": function( data, type, row, meta ){
				var arrAttr = row[12];
				var arr = arrAttr.split('|');
				return data+'<br><b>'+arr[0]+'</b>';
			}
		},
				{
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

				var arrSite = row[12];
				var arrS = arrSite.split('|');

            let tplRender = '';

	    tpl = $.parseHTML(tplBtnRadPrint.innerHTML.trim());
            tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab, 'data-tiperad':arr[6], 'data-dirrad':arr[7], 'data-site':arrS[1]});
            //tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

            tpl2 = $.parseHTML(tplBtnRadPrint2.innerHTML.trim());
            tpl2 = $(tpl2).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab, 'data-tiperad':arr[6], 'data-dirrad':arr[7], 'data-site':arrS[1]});

			tpl3 = $.parseHTML(tplBtnRadPic.innerHTML.trim());
            tpl3 = $(tpl3).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':row[14], 'data-typetab':typetab, 'data-tiperad':arr[6], 'data-dirrad':arr[7], 'data-site':arrS[1]});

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
            tplEsignDoc = $(tplEsignDoc).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'radiologi', 'data-esign-regpid': arr[3], 'data-typetab':typetab, 'data-tiperad':arr[6], 'data-dirrad':arr[7], 'data-site':arrS[1] });

            tplEsignDel = $.parseHTML(tplBtnEsignDel.innerHTML.trim());
            tplEsignDel = $(tplEsignDel).attr({ 'data-regpid': arr[3], 'data-esign-reff-id': arr[0], 'data-esign-source': 'radiologi', 'data-esign-regpid': arr[3] });

	      		if (arr[5]=='t') {
              tplRender = tpl[0].outerHTML+' '+tpl2[0].outerHTML+' '+tpl3[0].outerHTML;

              if (esignStatus < 0) {
                tplRender = tplEsignRequest[0].outerHTML + tplRender;
              } else if (esignStatus < 2) {
                tplRender = tplEsignSign[0].outerHTML + tplRender;
                tplRender = tplEsignDel[0].outerHTML + tplRender;
                tplRender = tplEsignCheckStatus[0].outerHTML + tplRender;
              } else {
                tplRender = tplEsignDel[0].outerHTML + tplRender;
                tplRender = tplEsignDoc[0].outerHTML + tplRender;
              }
            }else{
				if(arrS[1] == '1') { // Jika site lain
					if(arr[5] == 't'){
						tplRender = 'Belum Ada Hasil';
					}else{
						tplRender = 'Belum Dikonfirmasi';
					}
				} else {
					if(arr[5] == 't'){
						tplRender = 'Belum Ada Hasil';
					}else{
						tplRender = 'Belum Dikonfirmasi' + '   ' + tpl_del[0].outerHTML;
					}
				}
            }

            return '<div class="flex-center">'+tplRender+'</div>';
	      	}, 
	      	"targets": [12] 
	      }
	    ],
		order: [[1, 'desc']],
		});
	},

	setDatatableMed: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		MedicalSupport.dtMed = $(idname).dataTable({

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
				{defaultContent:''}
			],

			"columnDefs": [
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
	      {
	      	"targets": [ 1 ],
          "createdCell":  function (td, cellData, rowData, row, col) {
          	$(td).attr('data-idtab', 'Med'); 
        	}
	      },
	      {
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var status = '';
	      		
	      		if(data=='f') return 'Ditagihkan';
	      		else return 'Tidak ditagihkan';
	      	}, 
	      	"targets": [6] 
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
	      	"targets": [8] 
	      }
	    ],

		});
	},

	setDatatableHemo: function(data, typetab, idname){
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
	      	"render": function( data, type, row, meta ) {	      		
	      		if(data=='t') return 'Confirmed';
	      		else return 'Unconfirmed';
	      	}, 
	      	"targets": [10] 
	      }
	    ],

		});
	},

	setDatatableRehab: function(data, typetab, idname){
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
	      		if(data=='t') return 'Confirmed';
	      		else return 'Unconfirmed';
	      	}, 
	      	"targets": [8] 
	      }
	    ],

		});
	},

	setDatatableGizi: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		MedicalSupport.dtGizi = $(idname).dataTable({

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

	/* s : coding_darah */
	setDatatableDarah: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		MedicalSupport.dtDarah = $(idname).dataTable({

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

			"columnDefs": [
				{
	      	"targets": [ 0 ],
          "visible": false
	      },
				{
          "targets": [ 7 ],
          "visible": false
        },

				{
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		// tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		// tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		// //tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		tpl_status = $.parseHTML(tplStatusDarah.innerHTML.trim());
		      	tpl_status = $(tpl_status).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});

		      	if(row[14]!=''){
		      			return row[14];
		      	}else{
		      			return tpl_status[0].outerHTML;
		      	}
	      	}, 
	      	"targets": [14] 
	      },
	      {
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		// tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		// tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		// //tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		tpl_status = $.parseHTML(tplSamplingDarah.innerHTML.trim());
		      	tpl_status = $(tpl_status).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});

		      	if(row[15]!=''){
		      			return row[15];
		      	}else{
		      			return tpl_status[0].outerHTML;
		      	}
	      	}, 
	      	"targets": [15] 
	      }
	    ],

		});
	},
	/* e : coding_darah */

	setMedicalSupportDatatable: function(data, typetab, idname){
		//console.log('MASUK');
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
	      	"render": function( data, type, row, meta ) {	      		
	      		//return tplDel.innerHTML.trim();
	      		var arrAttr = row[0];
	      		var arr = arrAttr.split('|');

	      		tpl = $.parseHTML(tplDel.innerHTML.trim());
	      		tpl = $(tpl).attr({'data-regpid':arr[3], 'data-regnum':arr[2], 'data-pid':arr[1], 'data-idorder':arr[0], 'data-typetab':typetab});
	      		//tpl = $(tpl).attr({'href':'index5.php#m/patient/patient_dashboard/?pid='+row[0]+'&regnum='+regnum+'&regpid='+regpid});

	      		return tpl[0].outerHTML;
	      	}, 
	      	"targets": [9] 
	      }
	    ],

		});
	},

	setDatatableAll: function(data, typetab, idname){
		var datatableHelper 			= undefined;
		var datatableFixedColumn 	= undefined;
		var datatableColReorder 	= undefined;
		var datatableTabletools 	= undefined;

		var breakpointDefinition = {
			tablet : 1024,
			phone : 480
		};

		MedicalSupport.dtAll = $(idname).dataTable({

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
	      		if(arr[0]=='f') return '<input type="checkbox" class="is_confirmed" name="is_confirmed['+arrfrs[0]+']" id="is_confirmed_'+arrfrs[0]+'" value="'+arrfrs[0]+'">';
	      		else return arr[1];	      		
	      	}, 
	      	"targets": [1] 
	      }
	    ]

		});
	},

	formatDetail: function( d, idtab ) {
		var dtSplit = d[0],
				arr = dtSplit.split('|'),
				ret = '', i = 1;

		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiGetDetail', idorder:arr[0], idtab:idtab, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'MedicalSupport','format',{d:d, idtab:idtab});
										return false;
									} else {										
										switch(idtab) {

											case 'Lab':
									        ret = '<table id="detLab" class="table table-striped table-hover font-xs" width="100%">';
													ret += '<thead><tr><th>Nama Pemeriksaan</th><th>Hasil</th><th>Nilai Rujukan</th><th>Satuan</th></tr></thead><tbody>';
													$.each(data, function(i, item) {											
												    if(item.lpname!=undefined) {
														if(item.print_lis == 't'){
															ret ='<tr><td style="font-size:12pt;font-family:arial;text-align:center;padding:10px;color:red" colspan=5>Hasil Lab berasal dari LIS</td><td>';
														}
														else{
															if(item.is_lis == 't') // jika hasil dari lis sudah ada
							                              {
							                                ret += '<tr><td>'+item.lpname+'</td><td>'+item.result+'</td><td>'+item.nilai_normal+'</td><td>'+item.satuan+'</td></tr>';
							                              }
							                              else
							                              {
							                              
																			    	  if(item.is_header=='t') ret += '<tr><td><b>'+item.lpname+'</b></td><td>'+item.result+' '+item.flag+'</td><td>'+item.nilai_normal+'</td><td>'+item.satuan+'</td></tr>';
							                                else ret += '<tr><td>'+item.lpname+'</td><td>'+item.result+' '+item.flag+'</td><td>'+item.nilai_normal+'</td><td>'+item.satuan+'</td></tr>';
																			    	  var det = item.sub;												    
							                              
																			    	  $.each(det, function(j, subitem) {															  
																						    if(subitem.is_header=='t') ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;<b>'+subitem.lpname+'</b></td><td>'+subitem.result+' '+subitem.flag+'</td><td>'+subitem.nilai_normal+'</td><td>'+subitem.satuan+'</td></tr>';
																						    else ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;'+subitem.lpname+'</td><td>'+subitem.result+' '+subitem.flag+'</td><td>'+subitem.nilai_normal+'</td><td>'+subitem.satuan+'</td></tr>';

																						    var detdet = subitem.subsub;
																						    $.each(detdet, function(k, subsubitem) {
																						  	  if(subsubitem.is_header=='t') ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>'+subsubitem.lpname+'</b></td><td>'+subsubitem.result+' '+subsubitem.flag+'</td><td>'+subsubitem.nilai_normal+'</td><td>'+subsubitem.satuan+'</td></tr>';
																						  	  else ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'+subsubitem.lpname+'</td><td>'+subsubitem.result+' '+subsubitem.flag+'</td><td>'+subsubitem.nilai_normal+'</td><td>'+subsubitem.satuan+'</td></tr>';

																						  	  var detdetdet = subitem.subsubsub;
																						  	  $.each(detdetdet, function(l, subsubsubitem) {
																						  		  if(subsubsubitem.is_header=='t') ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>'+subsubsubitem.lpname+'</b></td><td>'+subsubsubitem.result+' '+subsubsubitem.flag+'</td><td>'+subsubsubitem.nilai_normal+'</td><td>'+subsubsubitem.satuan+'</td></tr>';
																						  		  else ret += '<tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'+subsubsubitem.lpname+'</td><td>'+subsubsubitem.result+' '+subsubsubitem.flag+'</td><td>'+subsubsubitem.nilai_normal+'</td><td>'+subsubsubitem.satuan+'</td></tr>';
																						  	  });
																						    });
																						  });

							                              }
														}
                              
												    }
												  });
													ret += '</tbody></table>';
									        break;
									    case 'Rad':
									        ret = '<table id="detRad" class="table table-striped table-hover font-xs" width="100%">';
													ret += '<thead><tr><th colspan="2">Jenis Pemeriksaan</th></tr></thead><tbody>';
													$.each(data, function(i, item) {														
														if(item.pacs_study_link==null || item.pacs_study_link=='')
															var btndicom = '';
														else
															var btndicom = '<a class="btn btn-default btn-xs" id="PACSViewDICOM" data-link="'+item.pacs_study_link+'" title="PACS : view DICOM"> View DICOM</a>';
														
														if(item.jenis_periksa!=undefined) 
															ret += '<tr><td><b>'+item.jenis_periksa+'</b><br>'+item.diagnosa+'</td><td width="50">'+btndicom+'</td></tr>';
													});
													ret += '</tbody></table>';
									        break;
									    case 'Med':
									        ret = '<table id="detMed" class="table table-striped table-hover font-xs" width="100%">';
													ret += '<thead><tr><th>No</th><th>Kode Item</th><th>Nama Item</th><th>Banyak</th><th>Satuan</th></tr></thead><tbody>';
													$.each(data, function(i, item) {											
												    if(item.kode_brg!=undefined) ret += '<tr><td>'+(parseInt(i)+1)+'</td><td>'+item.kode_brg+'</td><td>'+item.nama_brg+'</td><td>'+item.banyak+'</td><td>'+item.kode_satuan+'</td></tr>';
												  });
													ret += '</tbody></table>';

									        break;
									    default:
									        ret = '';
										} 										

									}
						  },
			async 	: false,
			cache		: false
		});   	

		return ret;
	},

	saveBillConfirmation: function(arr) {	
		$.ajax({
			url			: _PATH+'/modules/patient/medical_support',
			data 		: {cmd:'apiUpdateBillConfirmation', arr:arr, pid:_PID, regpid: _REGPID, regnum:_REGNUM, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				MedicalSupport.openModalLoading(tplModalLoading);
			},
			complete: function() {
				MedicalSupport.closeModalLoading();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'MedicalSupport','saveBillConfirmation',{arr:arr});
										return false;
									} else {					
										//reload 
										MedicalSupport.updateDatatable('All', 'reload');
									}
						  },
			async 	: false,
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

	openModalLoading: function(tpl) {
  	if ( tpl ) {
  		tpl = eval(tpl);
  		// set modal content dari template
			$('#myModalLoading').find('.modal-content').html(tpl.innerHTML.trim());

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModalLoading').modal({backdrop: 'static', keyboard: false});

			// show modal
			$('#myModalLoading').modal('show');
  	} else {
  		alert('Template cannot be null');
  		return false;
  	}
  },

  closeModalLoading: function() {
  	setTimeout(function(){
			$('#myModalLoading').modal('hide');
			$("body.modal-open").removeAttr("style");
  		$("body").removeClass("modal-open");
  	},333);

  	// init tooltip
		$('[rel=tooltip]').tooltip();
  }

};

$(document).ready(function(){
	MedicalSupport.init();
});

