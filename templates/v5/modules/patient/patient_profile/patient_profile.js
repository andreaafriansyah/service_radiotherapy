var PatientProfile = {

  init: function() {
    this.fillProfile();

    if ( parseInt(pid) > 0 ) {
      this.fillRegs();
      this.checkBillStatus();
    }

    this.adminMenu();  

    /* init event */
    this.initEvent();
  },

  initEvent: function() {
    $(document).off('click', 'a.liApp').on('click', 'a.liApp', function(){    
      window.location.assign($(this).data('link'))
    });

    $(document).off('click', 'a.liDead').on('click', 'a.liDead', function(){    

      return false;

      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          mysid = $(this).attr('data-sid');

      $("#myModal").modal({
        remote: 'index.php?mod=patient_ops&cmd=select_catper&regpid='+regpid+'&pid='+pid+'&'+mysid
      });
    });

     $(document).off('click', 'button#print_profile').on('click', 'button#print_profile', function(){

       var pid = $(this).attr('data-pid');
       NewWindow("cetak.php?mod=patient_noheader&cmd=print_profile&pid="+pid,"",800,400,"yes");
      // NewWindow("index5.php#m/patient/patient_profile/?cmd=apites&pid="+pid+"&regnum=&regpid=","",800,400,"yes");
     });

    //mobile_jknv2_new (edit_data_pasien_only)
    $(document).off('click', 'button#edit_data_pasien_only').on('click', 'button#edit_data_pasien_only', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=edit_data_pasien_only&mrn='+pid+'&'+_SID, 'myname', 500, 300, false); return false;
    });

    $(document).off('click', 'button#edit_data_pasien_bl').on('click', 'button#edit_data_pasien_bl', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=edit_data_pasien_bl&mrn='+pid+'&'+_SID, 'myname', 500, 300, false); return false;
    });


    $(document).off('click', 'button#kartu_pasien').on('click', 'button#kartu_pasien', function(){
      /*
      $("#myModal").modal({
        remote: 'index.php?mod=print_pcard&pid='+pid
      });
      */
      NewWindow('index.php?mod=print_pcard&pid='+pid+'&{SID}', 'myname', 320, 210, false); return false;
    });

    if (_LAST_REGPID != 0)
    {
      $(document).off('click', '#label_rm').on('click', '#label_rm', function(){
        NewWindow('cetak.php?mod=wirstband2&pid='+pid+'&regpid='+_LAST_REGPID+'&'+_SID, '', 600, 400, 'yes');
      });

      $(document).off('click', '#cover_rm').on('click', '#cover_rm', function(){
        NewWindow('cetak.php?mod=wirstband2&rm=2&pid='+pid+'&regpid='+_LAST_REGPID+'&'+_SID, 'myname', 600, 225, false); return false;
      });
    }
    else
      $('#label_rm, #cover_rm').addClass('hidden');

    $(document).off('click', '#surat_kematian').on('click', '#surat_kematian', function ()
    {
      window.location.hash = '#m/patient/patient_profile/?cmd=form_ringkasan_pasien_pulang_meninggal&pid='+_PID;
      window.location.reload();
    });

    $(document).off('click', '#btn_waconfirm').on('click', '#btn_waconfirm', function ()
    {
      NewWindow('index.php?mod=patient_noheader&cmd=setting_wa&pid=' + _PID, 'setting_wa', 600, 650, 'no');
    });

    $(document).off('click', '#btn_family').on('click', '#btn_family', function ()
    {
      NewWindow('index.php?mod=patient_noheader&cmd=relasi_keluarga&pid=' + _PID, 'relasi_keluarga', 1200, 650, 'no');
    });
   
    $(document).off('click', '#sync_data_konsol').on('click', '#sync_data_konsol', function ()
    {
      if(confirm('Apakah Anda yakin ingin melanjutkan proses ini? Data identitas pasien akan diperbarui sesuai informasi terbaru dari pusat data.')){
        $.ajax({
          type: "GET",
          url: 'index.php?mod=konsol_nh&cmd=updateDataPatient&pid_lokal='+_PID+'&pid='+$("#primary_pid").val(),
          error   : function(req, stat, err){
              alert('Something wrong while retrieving data');
              return false;
          },
          success: function( data ) {
            const res = JSON.parse(data)
            if(res.status=='ok'){
              $.bigBox({
                title : 'Proses berhasil',
                content : `Data Pasien Berhasil Update.`,
                color : "#65B065",
                icon : "fa fa-check",
                timeout: 2000
              });
              setTimeout(function () {
                window.location.reload();
              }, 2200);
            }else{
              $.bigBox({
                title : 'Proses Gagal',
                content : `Data Pasien Gagal Update.`,
                color : "#C46A69",
                icon : "fa fa-warning shake animated",
                timeout: 2000
              });
            }
          }
        });
      }
    });
    
    $(document).off('click', '#btn-info-pusat').on('click', '#btn-info-pusat', function ()
    {
      $.ajax({
        type: "GET",
        url: 'index.php?mod=konsol_nh&cmd=getListSite&pid_lokal='+_PID+'&pid='+$("#primary_pid").val(),
        error   : function(req, stat, err){
            alert('Something wrong while retrieving data');
            return false;
        },
        success: function( data ) {
          const res = JSON.parse(data)
          const list = res.data
          console.log(list)
          let html = ''
          $("#info-list-site").empty()
          list.forEach(row => {
            const date = new Date(row.tgl_lahir);
            const options = { day: '2-digit', month: 'short', year: 'numeric' };
            date_format = isNaN(date.getTime()) ? row.tgl_lahir : date.toLocaleDateString('id-ID', options);

            html += ` <tr>
                        <td>${row.site}</td>
                        <td>${row.no_rm}</td>
                        <td>${row.nik}</td>
                        <td>${row.nama}</td>
                        <td>${date_format}</td>
                        <td>${row.alamat}</td>
                        <td>${row.last_visit}</td>
                      </tr>`
          });
          $("#info-list-site").append(html)
        }
      });
    });

    $(document).off('click', '#send_data_to_konsol').on('click', '#send_data_to_konsol', function ()
    {
      if(confirm('Apakah Anda yakin ingin melanjutkan proses ini? Seluruh data pasien ini akan terupdate dengan Nomor Rekam Medis dari Pusat.')){
        $.ajax({
          type: "GET",
          url: 'index.php?mod=konsol_nh&cmd=updateDataRekamMedisPusat&pid='+_PID,
          error   : function(req, stat, err){
              alert('Something wrong while retrieving data');
              return false;
          },
          success: function( data ) {
            const res = JSON.parse(data)
            
            if(res.status=='ok'){
              $.bigBox({
                title : 'Proses berhasil',
                content : `Data Pasien Berhasil Update.`,
                color : "#65B065",
                icon : "fa fa-check",
                timeout: 2000
              });
              setTimeout(function () {
                let url = window.location.href;
                let newPid = res.pid;
                let updatedUrl = url.replace(/([?&]pid=)(\d+)/, `$1${newPid}`);
                if(_USE_SINGLE_RM == 't'){
                  window.location.replace(updatedUrl);
                }else{
                  window.location.reload();
                }
              }, 2200);
            }else{
              let msg = res.msg;
              if(res.msg.includes('nat id nr')){
                msg = 'NIK Kosong , proses update gagal'
              }
              $.bigBox({
                title : 'Proses Gagal',
                content : msg,
                color : "#C46A69",
                icon : "fa fa-warning shake animated",
                timeout: 2000
              });
            }
          }
        });
      }
    });

     $(document).off('click', 'button#general_consent').on('click', 'button#general_consent', function(){
      let isSend = $(this).data('send');

      if (isSend === true || isSend === 'true') {
          alert('General Consent sudah pernah diinput. Silahkan cek di History.');
          return;
      }
      NewWindow('index.php?mod=patient_noheader&cmd=general_consent&pid='+_PID+'&regpid='+_LAST_REGPID+'&'+_SID, 'general_consent', 1200, 650, 'no');
    });

    $(document).off('click', 'button#general_consent_ranap').on('click', 'button#general_consent_ranap', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=general_consent&is_ranap=yes&pid='+_PID+'&regpid='+_LAST_REGPID+'&'+_SID, 'general_consent_ranap', 1200, 650, 'no');
    });

    $(document).off('click', 'button#history_satusehat').on('click', 'button#history_satusehat', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=history_satusehat&pid='+_PID+'&regpid='+_LAST_REGPID+'&'+_SID, 'history_satusehat', 1200, 650, 'no');
    });

    $(document).off('click', 'button#history_general_consent').on('click', 'button#history_general_consent', function(){
      NewWindow('index.php?mod=patient_noheader&cmd=general_consent&history=yes&pid='+_PID+'&regpid='+_LAST_REGPID+'&'+_SID, 'history_general_consent', 1200, 650, 'no');
    });

  },

  getToken: function(XJWT,func_name,myparam='') {
    $.get(_PATH+'/modules/lib/?cmd=cToken&XJWT='+XJWT, function(data){
      // invalid req jika XJWT tidak valid
      if ( data.status == 'Invalid Request' ) {
        alert('Invalid Request! Cannot be processed, please try to Reload your page');
        return false;
      } else {
        // valid request
        PatientDashboard[funcName](myparam);
      }
    },'JSON');
  },

  fillProfile: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_profile/index.php?cmd=apiGetProfile&JWT=' + token + "&pid="+pid,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'fillProfile');
          return false;
        } else {
          $.each(data, function (k,v) {
              // if (k == 'alergy') {
              //   $("#alergy").css({ 'background-color': 'green' });
              // }
              if (!v) {
                $("#"+k).html('<i class="text-danger">N/A</i>');
              }else{
                $("#"+k).html(v);
              }

              if(k == 'pasien_lama'){
                if(v=='t'){
                  $("#"+k).html('Pasien Lama');   
                }else{
                  $("#"+k).html('Pasien Baru');   
                }
              }

              // info blacklist
              if(k == 'is_blacklist') 
              {
                if(v == 't') {
                  $('#blacklist_status').css('width', '20px');

                  $('#blacklist_status').css('color', 'red');

                  $('#blacklist_status').html('(BLACKLIST)');
                }

                if(v == 'f') {
                  $('#blacklist_status').html('<i class="text-danger">N/A</i>');
                }                

                //$('#patient_status').html('(Blacklist)');
              }

              // foto
              if(k == 'photo') 
              {
                if(v=='')
                {
                  if(data['sex']=='m')
                    v = 'male.jpeg';
                  else
                    v = 'female.jpg';
                }
                
                $('#photo').html('<img src="photo/'+v+'" alt="photo" class="img-thumbnail"  width="320" height="240" >'); 
              }
              if (k == 'photo2') {
                if(v==''){
                  $('#photo2').html('<i class="text-danger">N/A</i>');   
                }else{
                  $('#photo2').html('<a onclick="NewWindow(\'photo/'+v+'\', \'myname\', 900, 900, false);">LIHAT</a>'); 
                }
              }
              
              if (k == 'file_ktp') {
                if(v==''){
                  $('#file_ktp').html('<i class="text-danger">N/A</i>'); 
                }else{
                  $('#file_ktp').html('<a onclick="NewWindow(\'upload_identity_card/'+v+'\', \'myname\', 900, 900, false);">LIHAT</a>'); 
                }
              }

              if(k == 'bscolor') $('#bsname').css('color', v);

              if (k === 'mobile_sync_status') {
                if (v === 't') {
                  $('#status_integrasi').html('TERHUBUNG');
                  $('#status_integrasi').removeClass('label-danger');
                  $('#status_integrasi').addClass('label-primary');
                } else {
                  $('#status_integrasi').html('BELUM TERHUBUNG');
                  $('#status_integrasi').removeClass('label-primary');
                  $('#status_integrasi').addClass('label-danger');
                }
              }

              if (k === 'primary_pidnum') {
                if (v != '' && v != 'null' && v != null) {
                  $('#status_pusat').html('TERHUBUNG : '+v);
                  $('#status_pusat').removeClass('label-danger');
                  $('#status_pusat').addClass('label-primary');
                  $('#btn-info-pusat').show();
                } else {
                  $('#status_pusat').html('BELUM TERHUBUNG');
                  $('#status_pusat').removeClass('label-primary');
                  $('#status_pusat').addClass('label-danger');
                  $('#btn-info-pusat').hide();
                }
              }

	      if (k === 'ihs_pasien') {
                if (v != '' && v != 'null' && v != null) {
                  $('#status_ihs').html(v);
                  $('#status_ihs').removeClass('label-danger');
                  $('#status_ihs').addClass('label-primary');
                  $('#btn-info-ihs').show();
                } else {
                  $('#status_ihs').html('IHS PASIEN BELUM TERISI');
                  $('#status_ihs').removeClass('label-primary');
                  $('#status_ihs').addClass('label-danger');
                  $('#btn-info-ihs').hide();
                }
              }	

	      if (k === 'verifikasi_satusehat') {
                if (v === 't') {
                  $('#status_verifikasi_satusehat').html('TERVERIFIKASI');
                  $('#status_verifikasi_satusehat').removeClass('label-danger');
                  $('#status_verifikasi_satusehat').addClass('label-primary');
                } else {
                  $('#status_verifikasi_satusehat').html('BELUM TERVERIFIKASI');
                  $('#status_verifikasi_satusehat').removeClass('label-primary');
                  $('#status_verifikasi_satusehat').addClass('label-danger');
                }
              }

          });
        }
      }
    });
  },

  fillRegs: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_profile/index.php?cmd=apiGetActiveReg&JWT=' + token + "&pid="+pid,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'fillRegs');
          return false;
        } else {
          var buf = "";
          $.each(data, function (k,v) {
            buf += "<li><a href=\"#m/patient/registration_detail/?pid="+v.pid+"&regpid="+v.regpid+"&regnum="+v.regnum+"\"><span class=\"data-name font-md\">" + v.name_short + "</span><div><span class=\"text-danger\">REG#"+ v.regnum +" , " + v.myregdate  +"</span></div><div><span class=\"font-md\">"+ v.penjamin +"</span></div></a></li>";
          });

          $("#active_reg").html(buf);

        }
      }
    });
  },

  checkBillStatus: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_profile/index.php?cmd=apiCheckBillStatus&JWT=' + token + "&pid="+pid,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data (check bill status)');
                  return false;
      },
      success: function( data ) {

        var notif = "";

        if(data=='t') // jika ada unbill dan unpaid
        {
          notif = '<div class="alert alert-warning text-danger"> <i class="fa fa-warning"></i> Pasien masih memiliki tagihan atau pembayaran yang belum diselesaikan. Silahkan hubungi bagian kasir.</div>';
          alert('Pasien masih memiliki tagihan atau pembayaran yang belum diselesaikan. Silahkan hubungi bagian kasir.');
        }
        
        $("#notif_unpaid").html(notif);
      }
    });
  },

  adminMenu: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_profile/index.php?cmd=apiGetAdminMenu&JWT=' + token + "&pid="+pid,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientProfile.getToken(token,'adminMenu');
          return false;
        } else {

          if(data.tipe=='dead') {
            $('h2.c_select_service').html(data.title_header);
            var submenu = "";
            $.each(data.rec, function (k,v) {
              submenu = '<li><a style="cursor:pointer;" class="liDead" data-pid="'+v.pid+'" data-regpid="'+v.regpid+'" data-sid="'+v.sid+'" data-link="'+v.onclick+'"><i class="fa fa-2x fa-windows side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';
            });
          }else if(data.tipe=='appointment'){
            $('h2.c_select_service').html(data.title_header);
            var submenu = "";
            $.each(data.rec, function (k,v) {
              // submenu += '<li><a style="cursor:pointer;" class="liApp" data-pid="'+v.pid+'" data-regpid="'+v.regpid+'" data-sid="'+v.sid+'" data-link="'+v.onclick+'"><i class="fa fa-2x fa-windows side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';
              submenu += '<li><a style="cursor:pointer;" onclick="'+v.onclick+'"><i class="fa fa-windows side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';            
            });
          } else {

            var submenu = "";
            $.each(data.rec, function (k,v) {

              //buf += "<li><a href=\"#m/patient/patient_dashboard/?regnum="+v.regnum+"\" onclick=""><span class=\"data-name font-md\">" + v.name_short + "</span><div><span class=\"pull-left\">REG#"+ v.regnum +" , " + v.myregdate  +"</span> </div></a></li>";
              submenu += '<li><a style="cursor:pointer;" onclick="'+v.onclick+'"><i class="fa fa-windows side-icons"></i><span class="data-name font-md">'+v.title_menu+'</span></a></li>';            
            });

          }          

          $("ul#select_service").html(submenu);

        }
      }
    });
  },

  // start hendri 13-05-2018
  confirmUbahData: function (e) {
    $("#confirm").modal('show');
  },

  saveCatatan: function (e) {
    $("#loading").html('<div class="ajax-loading-animation"><div><i class="fa fa-circle-o-notch fa-spin fa-3x fa-fw"></i><span>Please wait a moment</span></div></div>');
      $.ajax( {
        type: "POST",
        url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiUpdateProfile&JWT=' + token + "&pid="+pid,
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
            PatientProfile.getToken(token,'saveCatatan');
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

  openDetailIntegrasiMobile: function(e) {
    NewWindow(`index.php?mod=patient_popup&cmd=viewDetailStatusIntegrasi&pid=${pid}`, "detailStatusIntegrasi", 600, 500, "no");
  },

  checkEsign: function(e) {
    if (_DRIVER === 'peruri') {
      const username = $('#esign_name').val();

      if (!username) {
        showAlert('warning', 'Perhatian!', 'Silakan edit identitas dan isi email terlebih dahulu');
        return false;
      }

      showLoadingAlert();

      checkEsignCertificate(username)
        .then(response => {
          if (response.status === 'ok') {
            showAlert('success', 'Berhasil', 'Email atau username e-Sign terdaftar / certified');
          } else {
            showSignUpPrompt(username);
          }
        })
        .catch(() => {
          showAlert('error', 'Gagal', 'Terjadi kesalahan saat memeriksa sertifikat');
        });

      function checkEsignCertificate(username) {
        return $.ajax({
          type: 'POST',
          url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiCheckCertificateEsign',
          data: { esign_name: username },
          dataType: 'json'
        });
      }

      function generateOnboardingLink(username) {
        return $.ajax({
          type: 'POST',
          url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiGenerateOnboardingLink',
          data: { esign_name: username },
          dataType: 'json'
        });
      }

      function showAlert(icon, title, text, options = {}) {
        return Swal.fire({
          icon,
          title,
          text,
          ...options
        });
      }

      function showLoadingAlert() {
        return Swal.fire({
          title: 'Mohon tunggu...',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });
      }

      function showSignUpPrompt(username) {
        showAlert('warning', 'Perhatian!', 'Email atau username e-Sign tidak terdaftar / not certified', {
          showCancelButton: true,
          confirmButtonText: 'Sign Up e-Sign',
          cancelButtonText: 'Cancel',
          confirmButtonColor: "#3085d6",
          cancelButtonColor: "#d33",
        }).then((result) => {
          if (result.isConfirmed) {
            showLoadingAlert();

            generateOnboardingLink(username)
              .then(response => {
                if (response.status === 'ok') {
                  showAlert('success', 'Berhasil', 'Link pendaftaran e-Sign telah dikirim ke email Anda');
                  NewWindow(response.data.data.url, "_blank", "yes");
                } else {
                  showAlert('error', 'Gagal', response.msg);
                }
              })
              .catch(() => {
                showAlert('error', 'Gagal', 'Terjadi kesalahan saat generate link pendaftaran');
              });
          }
        });
      }
    } else if (_DRIVER === 'privy') {
      showLoadingAlert();

      checkPrivyRegistrationStatus()
        .then(response => {
          if (response.status === 'ok' && (response.data.data.status === 'registered' || response.data.data.matched)) {
            showAlert('success', 'Berhasil', 'Email atau username e-Sign terdaftar / certified');
          } else {
            if (_REGISTRATION_URL) {
              showAlert('info', 'Pendaftaran e-Sign', `Akun anda sudah terdaftar di ${_DRIVER}, sedang dalam proses / belum selesai registrasi. Jika ingin melihat status registrasi silahkan klik tombol dibawah ini`, {
                confirmButtonText: 'Link Registrasi',
                preConfirm: () => {
                  NewWindow(_REGISTRATION_URL, "_blank", "yes");
                }
              });
            } else {
              showPrivySignUpPrompt();
            }
          }
        })
        .catch(() => {
          showAlert('error', 'Gagal', 'Terjadi kesalahan saat memeriksa status registrasi');
        });

      function checkPrivyRegistrationStatus() {
        return $.ajax({
          type: 'POST',
          url: 'index.php?mod=e_sign&cmd=check_register_status',
          data: {
            check_status: true,
            pid: _PID
          },
          dataType: 'json'
        });
      }

      function registerPrivyUser(email, phone) {
	      console.log('email:', email, 'phone:', phone);
        return $.ajax({
          type: 'POST',
          url: 'index.php?mod=e_sign&cmd=register_user',
          data: {
            email_esign: email,
            phone_esign: phone,
            pid: _PID
          },
          dataType: 'json'
        });
      }

      function showAlert(icon, title, text, options = {}) {
        return Swal.fire({
          icon,
          title,
          text,
          ...options
        });
      }

      function showLoadingAlert() {
        return Swal.fire({
          title: 'Mohon tunggu...',
          allowOutsideClick: false,
          didOpen: () => {
            Swal.showLoading();
          }
        });
      }

      function showPrivySignUpPrompt() {
        showAlert('warning', 'Perhatian!', 'Email atau username e-Sign tidak terdaftar / not certified', {
          showCancelButton: true,
          showDenyButton: true,
          confirmButtonText: 'Daftar Sekarang',
          denyButtonText: 'Sudah Punya Akun',
          cancelButtonText: 'Batal',
          confirmButtonColor: "#3085d6",
          denyButtonColor: "#3085d6",
          cancelButtonColor: "#d33",
        }).then((result) => {
          if (result.isDenied) {
						PatientProfile.connectPrivySwal();
						return;
          } else if (result.isConfirmed) {
						const email = $('#esign_email').val();
						const phone = $('#esign_phone').val();

						if (!email || !phone) {
							showAlert('warning', 'Perhatian!', 'Silakan lengkapi email dan nomor telepon terlebih dahulu di halaman edit identitas');
							return false;
						}

						if (!phone.startsWith('0')) {
							showAlert('warning', 'Perhatian!', 'Nomor telepon harus diawali dengan angka 0');
							return false;
						}

            showLoadingAlert();

            registerPrivyUser(email, phone)
              .then(response => {
                if (response.status === 'ok') {
                  showAlert('success', 'Berhasil', 'Registrasi user e-Sign berhasil').then(() => {
                    window.location.reload();
                  });
                  NewWindow(response.data.data.registration_url, "_blank", "yes");
                } else {
                  showAlert('error', 'Gagal', response.msg);
                }
              })
              .catch(() => {
                showAlert('error', 'Gagal', 'Terjadi kesalahan saat registrasi user');
              });
          }
        });
      }
    }
  },

	connectPrivySwal: async function () {
		try {
			const { value: esignName } = await Swal.fire({
				icon: "info",
				title: 'Masukkan Privy ID Anda',
				input: "text",
				showCancelButton: true,
				inputValidator: (value) => {
					if (!value) {
						return "Privy ID Harus Diisi!";
					}
				}
			});
			if (!esignName) return false;

			PatientProfile.connectPrivy(esignName);
			return;
		} catch (err) {
			console.error(err);
		}
		return;
	},

	connectPrivy: async function (esignName) {
		Swal.fire ({
			title: 'E-Sign<br>[Checking Privy ID]',
			allowOutsideClick: false,
			didOpen: () => {
				Swal.showLoading();
			},
		});

		let success, message;
		try {
			const nik = $('#nat_id_nr').text();
			const user = await $.ajax({
				type: 'POST',
				url: 'index.php?mod=e_sign&cmd=check_user',
				data: { esign_name: 'privy_id'+'|'+nik+'|'+esignName },
				dataType: 'json',
			});

			success = user.status === 'ok';
			if (!success) throw new Error(user.msg);

			const connect = await $.ajax({
				type: 'POST',
				url: 'index.php?mod=e_sign&cmd=connect_privy_account',
				data: { pid: _PID, esign_name: esignName },
				dataType: 'json',
			});

			success = connect.success;
			if (!success) throw new Error(connect.message);
			message = connect.message;
		} catch (err) {
			console.error(err);
			success = false;
			message = message || err.message;
		}

		await Swal.fire({
			icon: success ? 'info' : 'error',
			title: message || '',
			allowEnterKey: true,
			allowEscapeKey: true,
			timer: 2000,
		}).then(() => window.location.reload());

		return;
	},

  checkEsignRelation: function(e) { // fungsi ini untuk register e-sign keluarga pasien
    if (_DRIVER === 'privy') {
      NewWindow('index.php?mod=e_sign_nh&cmd=redirect_register_user_relation&pid='+_PID+'&'+_SID, "_blank", "yes");
    }
  }
};

$(document).ready(function() {
  PatientProfile.init();

  // start hendri 13-05-2018
  $('#result').on('show.bs.modal', function(){
    var modalResult = $(this);
    clearTimeout(modalResult.data('hideInterval'));
    modalResult.data('hideInterval', setTimeout(function(){
      modalResult.modal('hide');
      $(".modal").modal('hide');
    }, 1500));
  });
  // end hendri 13-05-2018
});

