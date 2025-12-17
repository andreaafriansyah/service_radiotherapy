var FormBuilder = {

  vars: {
    myjson: "",
  },

  init: function() {
    $('#summernote').summernote();
    //$('#summernote').summernote('code',$('#_PRINT').html());
    /*
    $("#fileuploader").uploadFile({
                      url:_PATH + '/modules/form_builder/',
                      fileName:"myfile",
                      //autoSubmit:false,
                      //multiple:false,
                      //maxFileCount:1,
                      method:"POST",
                      allowedTypes:"jpg,png,pdf,gif,jpeg,bmp,tiff",
                      showPreview:true,
                      dragDrop:false,
                      formData: { alid: $('#alid').val() },
            onSuccess:function(files,data,xhr,pd)
            {
              //$("#eventsmessage").html($("#eventsmessage").html()+"<br/>Success for: "+JSON.stringify(data));
              //location.assign("index5.php#m/patient/patient_medical_document/?pid="+_PID+"&regpid="+_REGPID+"&rnd="+(Math.floor(Math.random() * 10000) + 1));
              alert('OK');
            },
    });
    */

  },

  showVar: function() {
    $('#myModal').toggle();
  },

  save: function() {
    // alert($('#summernote').summernote('code'));
    var prov_mod = $('#prov_mod').serializeArray();//add cv 160421
    $.ajax({
      url: _PATH + '/modules/form_builder/',
      data: {
        cmd: 'apiSaveAskepForm',
        alid: $('#alid').val(),
        akid: $('#akid').val(),
        apid: $('#apid').val(),
        listname: $('#listname').val(),
        kode: $('#kode').val(),
        is_inpatient: $('#is_inpatient').val(),
        iform: $('#iform').val(),
        kode_satusehat: $('#kode_satusehat').val(),
        dokumen_satusehat: $('#dokumen_satusehat').is(':checked'),
        data: $('#summernote').summernote('code'),
        prov_mod: prov_mod
      },
      type: 'POST',
      dataType: 'JSON',
      error: function(req, stat, err) {
        alert('Something wrong while retrieving data');
        return false;
      },
      success: function(data) {
        if (data.ret == 'ok') {
          alert('data saved');
        } else {
          alert('error save: ' + data.ret + '::' + data.msg);
        }
      }
    });

  },

};

$(document).ready(function() {
  FormBuilder.init();
});