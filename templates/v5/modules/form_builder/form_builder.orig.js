
var FBuilder = {
  init: function () {
  var $fbEditor = $(document.getElementById('fb-editor')),
    fbOptions = {
      formData: $('#_DATA').val(),
      formData_sample: '[ { "type": "header", "subtype": "h2", "label": "Informasi Pasien" }, { "type": "date", "label": "Tanggal", "className": "form-control", "name": "tanggal" }, { "type": "radio-group", "label": "Alergi", "inline": true, "name": "alergi", "values": [ { "label": "Tidak", "value": "f" }, { "label": "Ya", "value": "t" }, { "label": "", "value": "" } ] }, { "type": "radio-group", "label": "Skrining Nyeri", "inline": true, "name": "skrining", "values": [ { "label": "Tidak", "value": "f", "selected": true }, { "label": "Ya", "value": "t" }, { "label": "", "value": "" } ] } ]', 

      onSave: function() {
         $.ajax({
            url: _PATH + '/modules/form_builder/',
            data: {cmd: 'apiSaveAskepForm', alid: $('#alid').val(), akid: $('#akid').val(), apid: $('#apid').val(), listname: $('#listname').val(), kode: $('#kode').val(), data: formBuilder.actions.getData('json', true)},
            type: 'POST',
            dataType: 'JSON',
            error: function (req, stat, err) {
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
        //alert(formBuilder.actions.getData('json', true));
      }
    },
    formBuilder = $fbEditor.formBuilder(fbOptions);
  }

};

$(document).ready(function() {
  FBuilder.init();
});

