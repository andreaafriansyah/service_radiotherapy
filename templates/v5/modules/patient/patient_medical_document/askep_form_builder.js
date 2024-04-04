
var FBuild = {

  inot: function () {
          alert('test');
  },



  init: function () {
  var $fbEditor = $(document.getElementById('fb')),
    fbOptions = {
      formData: $('#_DATA').html(),
    },
    formBuilder = $fbEditor.formRender(fbOptions);
  },



  saveAskep: function() {
               alert('test');
  },

  saveAskep: function() {
    var s = '';
    $('.form-control').each(function() {
        s += $(this).val();
    });
    alert('ini:' + s);
    return false;
  },
};

asdasd
$(document).ready(function() {
  FBuild.inot();
  //FBuild.init();
});

