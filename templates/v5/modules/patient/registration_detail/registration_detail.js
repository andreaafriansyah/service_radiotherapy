
var RegistrationDetail = {

	configs: {
		count_data: 10,
	},

	init: function() {
		/* init template */
		this.templateList();
		//this.initModalConfig();

		/* init event */
		this.initEvent();

		/* Registration Information */
		this.getDetail();

		this.fillProfile();
		this.fillRegs();
		this.adminMenu();
	},

	templateList: function() {
		// MODAL TEMPLATE
	},

	initEvent: function() {

		$(document).off('click', '#ssrme_consent_link').on('click', '#ssrme_consent_link', function(e){
			/* tombol ada di dalam header widget, cegah widget ikut ter-collapse */
			e.stopPropagation();

			var btn = $(this);
			btn.prop('disabled', true);

			$.ajax({
				type: "GET",
				url: _PATH+'/modules/patient/registration_detail',
				data: {cmd:'apiRmeNasionalConsentLink', pid:_PID, regpid:_REGPID},
				dataType: "json",
				error: function(){
					btn.prop('disabled', false);
					alert('Gagal menghubungi layanan RME Nasional');
				},
				success: function(data){
					btn.prop('disabled', false);

					if ( data.success ) {
						NewWindow(data.url, 'ssrme_consent', '1200', '800', 'yes');
					} else {
						alert(data.message);
					}
				}
			});
		});

		  //[TID: 57596]>
  $(document).off('click', '#newPatientLabel').on('click', '#newPatientLabel', function(){
        /*$("#myModal").modal({
          remote: 'index.php?mod=wirstband2&pid='+_PID+'&regpid='+_REGPID+'&dept='+_DEPT+'&'+_SID
        });*/
        NewWindow('cetak.php?mod=patient_noheader&pid='+_PID+'&cmd=new_patient_label&'+_SID, '', 600, 400, 'yes');
  });

		$(document).off('click', '#slip_dokter').on('click', '#slip_dokter', function(){
      NewWindow('cetak.php?mod=patient_noheader&cmd=slip_dokter&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
		});

		$(document).off('click', '#catatan_penting_reg').on('click', '#catatan_penting_reg', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=catatan_penting&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
    });

		$(document).off('click', '#label_tracer').on('click', '#label_tracer', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=print_label_rm&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
		});

    $(document).off('click', '#label_tracer_rshb').on('click', '#label_tracer_rshb', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=print_tracer_v2&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
    });

    $(document).off('click', '#label_rm_v2').on('click', '#label_rm_v2', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=print_label_rm_v2&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
    });

		$(document).off('click', '#label_rm_pdf').on('click', '#label_rm_pdf', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=label_rm_pdf&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
		});

		$(document).off('click', '#label_rm_pdf_2').on('click', '#label_rm_pdf_2', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=label_rm_pdf_2&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
		});

    $(document).off('click', '#label_rm_pdf_3').on('click', '#label_rm_pdf_3', function(){
      NewWindow('cetak.php?mod=patient_printpopup&cmd=label_rm_pdf_3&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, '', 600, 400, 'yes');
    });

  //[TID: 57596]<
		$(document).off('click', '#label_rm').on('click', '#label_rm', function(){
			/*$("#myModal").modal({
        remote: 'index.php?mod=wirstband2&pid='+_PID+'&regpid='+_REGPID+'&dept='+_DEPT+'&'+_SID
      });*/
      NewWindow('cetak.php?mod=wirstband2&pid='+_PID+'&regpid='+_REGPID+'&dept='+_DEPT+'&'+_SID, '', 600, 400, 'yes');
		});

		$(document).off('click', 'button#label_gelang').on('click', 'button#label_gelang', function(){
			/*$("#myModal").modal({
        remote: 'index.php?mod=wirstband2&rm=1&pid='+_PID+'&regpid='+_REGPID+'&'+_SID
      });*/

		NewWindow('cetak.php?mod=wirstband2&rm=1&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'wirstband', 600, 400, 'yes');

		});

    /* NEW 26082020 */
    $(document).off('click', 'button#label_gelang_bayi').on('click', 'button#label_gelang_bayi', function(){
      /*$("#myModal").modal({
        remote: 'index.php?mod=wirstband2&rm=1&pid='+_PID+'&regpid='+_REGPID+'&'+_SID
      });*/

    NewWindow('cetak.php?mod=print_gelang_bayi&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'bayigelang', 600, 400, 'yes');

    });

    $(document).off('click', 'button#general_consent').on('click', 'button#general_consent', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=general_consent&pid='+_PID+'&baru=f&regpid='+_REGPID+'&'+_SID, 'wirstband', 'fullscreen=yes,menubar=no,resizable=yes,scrollbars=yes');
    });

    $(document).off('click', 'button#label_gelang_new').on('click', 'button#label_gelang_new', function(){
			NewWindow('cetak.php?mod=patient_printpopup&cmd=label_gelang_new&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'label_gelang_new', 600, 400, 'yes');
    });

    $(document).off('click', 'button#label_gelang_dua').on('click', 'button#label_gelang_dua', function(){
			NewWindow('cetak.php?mod=patient_printpopup&cmd=label_gelang_dua&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'label_gelang_dua', 600, 400, 'yes');
    });

		$(document).off('click', 'button#kartu_pasien').on('click', 'button#kartu_pasien', function(){
			/*
			$("#myModal").modal({
        remote: 'index.php?mod=print_pcard&pid='+_PID+'&regpid='+_REGPID+'&'+_SID
      });
      */
      NewWindow('cetak.php?mod=print_pcard&pid='+_PID+'&'+_SID, 'myname', 320, 210, false); return false;
		});

    $(document).off('click', 'button#cover_rm').on('click', 'button#cover_rm', function(){
      /*
      $("#myModal").modal({
        remote: 'index.php?mod=print_pcard&pid='+_PID+'&regpid='+_REGPID+'&'+_SID
      });
      */
      //18082020: NewWindow('cetak.php?mod=wirstband2&rm=2&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'myname', 600, 225, false); return false;
      NewWindow('cetak.php?mod=wirstband2&rm=4&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'myname', 600, 225, false); return false;
    });

    $(document).off('click', 'button#form_selisih_biaya').on('click', 'button#form_selisih_biaya', function(){
      NewWindow('cetak.php?mod=formulir_patient&cmd=form_selisih_biaya&regpid='+_REGPID+'&pid='+_PID+'&'+_SID,'', 'width=1424,height=600,fullscreen=yes,menubar=no,resizable=yes,scrollbars=yes');
    });

		$(document).off('click', 'button#cetak_sep').on('click', 'button#cetak_sep', function(){
		/*	$("#myModal").modal({
        remote: 'index.php?mod=kasir_controller_popup&cmd=print_bpjs&pid='+_PID+'&regpid='+_REGPID+'&'+_SID
      });*/
      	NewWindow('cetak.php?mod=print_sep&cmd=print_bpjs&pid='+_PID+'&regpid='+_REGPID+'&'+_SID,'','1800','1800','no');

		});

		$(document).off('click', 'button#cetak_tracer').on('click', 'button#cetak_tracer', function(){
			/*$("#myModal").modal({
        remote: 'index.php?mod=print_tracer&pid='+_PID+'&regpid='+_REGPID+'&dari_detail=yes&'+_SID
      });*/
      NewWindow('cetak.php?mod=print_tracer&pid='+_PID+'&regpid='+_REGPID+'&dari_detail=yes&'+_SID, '', 'width=600,height=400,menubar=no,resizable=yes,scrollbars=yes');
		});

		$(document).off('click', '#file_mou').on('click', '#file_mou', function(){
			NewWindow('index.php?mod=patient_noheader&cmd=view_file_mou&regpid='+_REGPID+'&'+_SID, 'file_mou', '600', '400', 'yes');
			/*$("#myModal").modal({
        remote: 'index.php?mod=patient_noheader&cmd=view_file_mou&regpid='+_REGPID+'&'+_SID
      });*/
		});

		$(document).off('click', 'button#formulir_jaminan').on('click', 'button#formulir_jaminan', function(){
			NewWindow('cetak.php?mod=patient_noheader&cmd=formulir_jaminan&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes,menubar=no,resizable=yes,scrollbars=yes');
			// $("#myModal").modal({
   //      remote: 'cetak.php?mod=patient_noheader&cmd=formulir_jaminan&regpid='+_REGPID+'&'+_SID
   //    });
		});
		
		$(document).off('click', 'button#btnpaket').on('click', 'button#btnpaket', function(){
			NewWindow('index.php?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid='+_REGPID+'&'+_SID, '', 'width=800,height=500,menubar=no,resizable=yes,scrollbars=yes');
		});
		
		$(document).off('click', 'button#btnpromo').on('click', 'button#btnpromo', function(){
			NewWindow('index.php?mod=view_bill_controller_popup&cmd=edit_reg_promo&regpid='+_REGPID+'&'+_SID, '', 'width=600,height=400,menubar=no,resizable=yes,scrollbars=yes');
		});

		$(document).off('click', 'button#antrian').on('click', 'button#antrian', function(){
			NewWindow('cetak.php?mod=print_antrian&cmd=print_antrian&regpid='+_REGPID+'&'+_SID, '', 'width=600,height=400,menubar=no,resizable=yes,scrollbars=yes');
		});

		$(document).off('click', 'button#print_single_antrian').on('click', 'button#print_single_antrian', function(){
			NewWindow('cetak.php?mod=patient_printpopup&cmd=print_single_antrian&regpid='+_REGPID+'&'+_SID, '', 800, 600, 'yes');
		});

		$(document).off('click', 'button#edit_prioritas').on('click', 'button#edit_prioritas', function() {
			popFullScreen2('index.php?mod=act_auth_edit_kelas&act=edit_prioritas&myhcid='+_HCID+'&regpid='+_REGPID+'&'+_SID, 'edit_prioritas');
		});

		$(document).off('click', 'button#edit_penjamin').on('click', 'button#edit_penjamin', function(){

			var winl = (screen.width - 800) / 2;
			var wint = (screen.height - 300) / 2;

			NewWindow('index.php?mod=auth_edit_penjamin&regpid='+_REGPID+'&'+_SID, '', 'width=800,height=300,top='+wint+',left='+winl+',menubar=no,resizable=yes,scrollbars=yes');
		});

		$(document).off('click','#edit_perujuk').on('click','#edit_perujuk',function(){
      var id = _REGPID+'_'+_PID;

      NewWindow("index.php?mod=authentifikasi&mode=admin&autgid=21&id="+id+"&description=editrujukan_regpid"+_REGPID+"_pid"+_PID, "ganti_status", 600, 500, "no");
		})

    $(document).off('click','#edit_perusahaan').on('click','#edit_perusahaan',function(){
      var id = _REGPID+'_'+_PID;

      NewWindow("index.php?mod=authentifikasi&mode=admin&autgid=100&id="+id+"&description=editperusahaan_regpid"+_REGPID+"_pid"+_PID, "ganti_perusahaan", 600, 500, "no");
		})

		$(document).off('click','#edit_mom_child').on('click','#edit_mom_child',function(){
			var winl = (screen.width - 800) / 2;
			var wint = (screen.height - 500) / 2;
			NewWindow('index.php?mod=mom_child&cmd=list_mom_child&regpid='+_REGPID+'&pid='+_PID+'&'+_SID,'','width=800,height=500,top='+wint+',left='+winl+',menubar=no,resizable=yes,scrollbars=yes');
    })

		$(document).off('click','#penjamin_tambahan').on('click','#penjamin_tambahan', function ()
		{
			NewWindow('index.php?mod=penjamin_tambahan&cmd=list_penjamin_tambahan&regpid='+_REGPID+'&pid='+_PID+'&from=pasien&'+_SID, 'penjamin_tambahan', 1000, 600, 'yes');
		});
    
    // start hendri 20-05-2018
    $(document).off('click','#form_masuk_keluar').on('click','#form_masuk_keluar',function(){
			NewWindow('cetak.php?mod=formulir_patient&cmd=patient_list_ops_add_r2mk&regpid='+_REGPID+'pid='+_PID+'&'+_SID,'','width='+screen.availWidth+',height='+screen.availHeight+',menubar=no,resizable=yes,scrollbars=yes');
    });
    // end hendri 20-05-2018
  

/*
    $(document).off('click','#edit_dpjp').on('click','#edit_dpjp',function(){
      var dpjp = dpjp_id.innerHTML.trim();
      if ( parseInt(dpjp) ) {
        NewWindow('index.php?mod=edit_kamar_reason&doctor_id='+dpjp+'&regpid='+_REGPID+'&pid='+_PID+'&halo='+edit_dokter_status+'&'+_SID,'','width='+screen.availWidth+',height='+screen.availHeight+',menubar=no,resizable=yes,scrollbars=yes');
      } else {
        alert('ID Dokter DPJP tidak ditemukan');
        return false;
      }
    });
*/

	$(document).off('click','#edit_dpjp').on('click','#edit_dpjp',function(){
      var dpjp = dpjp_id.innerHTML.trim();
      // kalo mcu
      if(_ISMCU == 't') {
        NewWindow('index.php?mod=edit_kamar_reason&doctor_id='+dpjp+'&regpid='+_REGPID+'&pid='+_PID+'&halo=dokter_mcu&'+_SID,'','width='+screen.availWidth+',height='+screen.availHeight+',menubar=no,resizable=yes,scrollbars=yes');
      } else
      if ( parseInt(dpjp) ) {
        NewWindow('index.php?mod=edit_kamar_reason&doctor_id='+dpjp+'&regpid='+_REGPID+'&pid='+_PID+'&halo='+edit_dokter_status+'&'+_SID,'','width='+screen.availWidth+',height='+screen.availHeight+',menubar=no,resizable=yes,scrollbars=yes');
      } else {
        alert('ID Dokter DPJP tidak ditemukan');
        return false;
      }
    });


    $(document).off('click','#edit_reqclass').on('click','#edit_reqclass',function(){
      var winl = (screen.width - 768) / 2;
      var wint = (screen.height - 1024) / 2;
      NewWindow('index.php?mod=patient_noheader&cmd=patient_edit_reqclass&regpid='+_REGPID+'&'+_SID,'p_edit_req', 1024, 768, 'yes');
    });

    $(document).off('click','#editharian_reqclass').on('click','#editharian_reqclass',function(){
      var winl = (screen.width - 800) / 2;
      var wint = (screen.height - 600) / 2;
      NewWindow('index.php?mod=patient_noheader&cmd=patient_edit_harian_reqclass&regpid='+_REGPID+'&'+_SID,'p_editharian_req', 800, 600, 'yes');
    });

    $(document).off('click', 'button#edit_info_otc').on('click', 'button#edit_info_otc', function(){      
      NewWindow('index.php?mod=patient_otc_nh&cmd=edit_info_otc&regpid='+_REGPID+'&'+_SID,'p_edit_otc', 1280, 400, 'yes'); return false;
    });

    $(document).off('click', 'button#cover_mcu').on('click', 'button#cover_mcu', function(){
      // NewWindow('cetak.php?mod=wirstband2&rm=212&pid='+_PID+'&regpid='+_REGPID+'&'+_SID, 'myname', 600, 320, false); return false;
      NewWindow('cetak.php?mod=patient_printpopup&cmd=label_mcu_massal&is_regpid=t&param='+_REGPID+'&'+_SID, 'myname', 600, 320, false); return false;
    });

    $(document).off('click', 'button#verifikasi_bpjs').on('click', 'button#verifikasi_bpjs', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=verifikasi_bpjs&pid='+_PID+'&regpid='+_REGPID+'&userid='+_USERID+'&'+_SID, 'rekam_medis', 800, 1024, 'yes'); return false;
    });

    $(document).off('click', '#edit_diagnosa_awal').on('click', '#edit_diagnosa_awal', function(){
      var winl = (screen.width - 800) / 2;
      var wint = (screen.height - 600) / 2;
      NewWindow('index.php?mod=patient_noheader&cmd=edit_diagnosa_awal&act=tampil&regpid='+_REGPID+'&'+_SID, 'edit_diagnosa', 800, 600, 'yes');
    });

	},

	getDetail: function() {		
		$.ajax({
			url			: _PATH+'/modules/patient/registration_detail',
			data 		: {cmd:'apiGetDetailRegistration', pid:_PID, regpid: _REGPID, regnum:_REGNUM, JWT:_JWT},
			type 		: 'GET', // typena bisana GET uy ga bisa POST
			dataType: 'JSON',
			beforeSend: function() {
				//RegistrationDetail.openModalLoading(tplModalLoading);
			},
			complete: function() {
				//RegistrationDetail.closeModalLoading();
			},
			error		: function(req, stat, err){
									alert('Something wrong while retrieving data');
									return false;
						  },
			success	: function(data, text){
									// expired JWT
									if ( data.status == 'expired' ) {										
										getToken(_JWT,'RegistrationDetail','getDetail',{});
										return false;
									} else {
										$.each(data, function (k,v) {				              
										  	$("#"+k).html(v);
										  });
									}



									// if(_TITLE != 'By.')
									// if(data.detail_mom_child!='' && data.detail_mom_child!=null)
         //          {
                    document.getElementById('edit_mom_child').style.display = '';
                  // }else{
                  //   document.getElementById('edit_mom_child').style.display = 'none';
                  // }
									
						  },
			async 	: false,
			cache		: false
		});
	},

	fillRegs: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: _PATH+'/modules/patient/registration_detail',
      data: {cmd:'apiGetRegMenu', pid:_PID, regpid: _REGPID, regnum:_REGNUM, JWT:_JWT},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          getToken(_JWT,'RegistrationDetail','fillRegs',{});
          return false;
        } else {
          var submenu = "";
          $.each(data.rec, function (k,v) {
						if (v.title_menu === 'Rencana Kontrol') {
							submenu += '<li class="pointer"><a onclick="RegistrationDetail.appointmentPlan();"><i class="fa fa-book side-icons txt-color-orangeDark"></i><span class="data-name font-md txt-color-teal">'+v.title_menu+'</span></a></li>';            
						} else {
							submenu += '<li class="pointer"><a onclick="NewWindow(\''+v.link+'\',\'\',\'800\',\'600\',\'yes\')"><i class="fa fa-book side-icons txt-color-orangeDark"></i><span class="data-name font-md txt-color-teal">'+v.title_menu+'</span></a></li>';            
						}
          });

          $("ul#care_data").html(submenu);

        }
      }
    });
  },

	appointmentPlan: function () {
		$("#myModal").find('.modal-dialog').addClass('modal-xl');
		$("#myModal").modal({
			remote: _PATH + '/modules/patient/patient_notes/?cmd=patientCreateAppointment&from=registration&regpid='+_REGPID+'&pid='+_PID
		});
		$("#myModal").find('.modal-content').addClass('padding-15');
	},

	adminMenu: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: _PATH+'/modules/patient/patient_profile',
      data: {cmd:'apiGetAdminMenu', pid:_PID, regpid: _REGPID, regnum:_REGNUM, JWT:_JWT},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          getToken(_JWT,'RegistrationDetail','adminMenu',{});
          return false;
        } else {
          if(data.tipe=='dead') {
            $('h2.c_select_service').html(data.title_header);
            var submenu = "";
            $.each(data.rec, function (k,v) {
              submenu = '<li><a class="liDead" data-pid="'+v.pid+'" data-regpid="'+v.regpid+'" data-sid="'+v.sid+'" data-link="'+v.onclick+'"><i class="fa fa-home side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';
            });
          } else {

            var submenu = "";
            $.each(data.rec, function (k,v) {

              //buf += "<li><a href=\"#m/patient/patient_dashboard/?regnum="+v.regnum+"\" onclick=""><span class=\"data-name font-md\">" + v.name_short + "</span><div><span class=\"pull-left\">REG#"+ v.regnum +" , " + v.myregdate  +"</span> </div></a></li>";
              submenu += '<li><a onclick="'+v.onclick+'"><i class="fa fa-home side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';            
            });

          }          

          $("ul#select_service").html(submenu);

        }
      }
    });
	},
	
	// start hendri 13-05-2018
	fillProfile: function(myparam='') {
    $.ajax( {
			type: "GET",
			url: _PATH+'/modules/patient/patient_profile',
      data: {cmd:'apiGetProfile', pid:_PID, JWT:_JWT},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {
        // expired JWT
        if ( data.status == 'expired' ) {
					getToken(_JWT,'RegistrationDetail','fillProfile',{});
          return false;
        } else {
          $.each(data, function (k,v) {
            if(k == 'vip_position') {
              $("textarea#"+k).val(v);
            } else {
              $("#"+k).val(v);
            }
          });
        }
			},
			async 	: false,
			cache		: false
    });
	},
	
  confirmUbahData: function (e) {
    $("#confirm").modal('show');
  },

  saveCatatan: function (e) {
    $("#loading").html('<div class="ajax-loading-animation"><div><i class="fa fa-circle-o-notch fa-spin fa-3x fa-fw"></i><span>Please wait a moment</span></div></div>');
      $.ajax( {
        type: "POST",
        url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiUpdateProfile&JWT=' + _JWT + "&pid="+pid,
        dataType: "json",
        contentType: "application/x-www-form-urlencoded",
        data: $('#frmCatatanPenting').serialize(),
        error   : function(req, stat, err){
          $("#loading").html('');
          alert('Something wrong while retrieving data');
          return false;
        },
        success: function( data ) {
          $("#loading").html('');
          // expired JWT
          if ( data.status == 'expired' ) {
            getToken(_JWT,'RegistrationDetail','saveCatatan',{});
            $("#message_result").html('data gagal disimpan');
            return false;
          } else {
            $.each(data, function (k,v) {
              $("#frmCatatanPenting #"+k).val(v);
            });
            $("#message_result").html('Catatan Penting Berhasil Disimpan');
            $("#result").modal('show');
          }
        }
      });
  },
  // end hendri 13-05-2018

};

$(document).ready(function(){
	RegistrationDetail.init();

	// start hendri 13-05-2018
  $('#result').on('show.bs.modal', function(){
    var modalResult = $(this);
    clearTimeout(modalResult.data('hideInterval'));
    modalResult.data('hideInterval', setTimeout(function(){
      modalResult.modal('hide');
      $(".modal").modal('hide');
      var catatan = $("textarea#vip_position").val();
      $("#vip_position").html(catatan);
    }, 1500));
  });
  // end hendri 13-05-2018
});


function ReloadPage ()
{
	RegistrationDetail.init();
}

function set_val (id)
{
  var winl = (screen.width - 800) / 2;
  var wint = (screen.height - 600) / 2;

  NewWindow('index.php?mod=patient_edit_perujuk&regpid='+_REGPID+'&'+_SID,'','width=800,height=600,top='+wint+',left='+winl+',menubar=no,resizable=yes,scrollbars=yes');
}


function set_val_perusahaan (id)
{
  var winl = (screen.width - 800) / 2;
  var wint = (screen.height - 600) / 2;

  NewWindow('index.php?mod=patient_edit_perusahaan&regpid='+_REGPID+'&'+_SID,'','width=800,height=600,top='+wint+',left='+winl+',menubar=no,resizable=yes,scrollbars=yes');
}