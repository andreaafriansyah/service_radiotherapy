jQuery(function($) {
  var $fbEditor = $(document.getElementById('fb-editor')),
    fbOptions = {
      formData: '[ { "type": "header", "subtype": "h2", "label": "Informasi Pasien" }, { "type": "date", "label": "Tanggal", "className": "form-control", "name": "tanggal" }, { "type": "radio-group", "label": "Alergi", "inline": true, "name": "alergi", "values": [ { "label": "Tidak", "value": "f" }, { "label": "Ya", "value": "t" }, { "label": "", "value": "" } ] }, { "type": "radio-group", "label": "Skrining Nyeri", "inline": true, "name": "skrining", "values": [ { "label": "Tidak", "value": "f", "selected": true }, { "label": "Ya", "value": "t" }, { "label": "", "value": "" } ] } ]', 

      onSave: function() {
        alert(formBuilder.actions.getData('json', true));
      }
    },
    formBuilder = $fbEditor.formBuilder(fbOptions);

});
