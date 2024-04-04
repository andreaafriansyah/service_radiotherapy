var AskepForm = {

  init: function () {
          alert('loaded');
  },

  saveAskep: function(tipe) {
    alert('tes')
    if (tipe == 'final') {
    }
    else {
      if (confirm('Save Draft ?')) {
      var s = $('[myid="check_cara"]').serialize();
      alert('ini:' + s);
         $.post(_PATH+'/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm', s, function (data) {
              //$parent.html("<img src='../images/loader.gif' alt='loading...' />");
              //$('#loading').toggle();
              switch (data.result) {
                  case "ok":
                      alert('Done.');
                      break;
                  default:
                      alert('Error.'+data.result);
              }
          }, 'json');
      }
    }
        return false;
  },

};

$(document).ready(function() {
	AskepForm.init();
});
