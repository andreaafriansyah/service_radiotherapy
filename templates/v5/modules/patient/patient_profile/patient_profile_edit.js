var PatientProfileEdit = {
  init: function() {
    this.fillProfile();
  },

  getToken: function(XJWT,func_name,myparam='') {
    $.get(_PATH+'/modules/lib/?cmd=cToken&XJWT='+XJWT, function(data){
      // invalid req jika XJWT tidak valid
      if ( data.status == 'Invalid Request' ) {
        alert('Invalid Request! Cannot be processed, please try to Reload your page');
        return false;
      } else {
        // valid request
        PatientProfileEdit[funcName](myparam);
      }
    },'JSON');
  },

  fillProfile: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiGetProfile&JWT=' + token + "&pid="+pid,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {
        // expired JWT
        if ( data.status == 'expired' ) {
          PatientProfileEdit.getToken(token,'fillProfile');
          return false;
        } else {
          $.each(data, function (k,v) {
              //$("#"+k).html(v);
            $("#frmEditPatient #"+k).val(v);
          });

        }
      }
    });
  },

  saveEdit: function (e) {
    if (confirm('Save Data ?')) {
      $("#loading").html('<div class="ajax-loading-animation"><div><i class="fa fa-circle-o-notch fa-spin fa-3x fa-fw"></i><span>Please wait a moment</span></div></div>');
        $.ajax( {
          type: "POST",
          url: _PATH+'/modules/patient/patient_profile/index.php?cmd=apiUpdateProfile&JWT=' + token + "&pid="+pid,
          dataType: "json",
          contentType: "application/x-www-form-urlencoded",
          data: $('#frmEditPatient').serialize(),
          error   : function(req, stat, err){
            $("#loading").html('');
            alert('Something wrong while retrieving data');
            return false;
          },
          success: function( data ) {
            $("#loading").html('');
            // expired JWT
            if ( data.status == 'expired' ) {
              PatientProfileEdit.getToken(token,'fillProfile');
              return false;
            } else {
              $.each(data, function (k,v) {
                $("#frmEditPatient #"+k).val(v);
              });
              alert('saved.');
            }
          }
        });
    }
  },

};

$(document).ready(function() {
  PatientProfileEdit.init();
});

