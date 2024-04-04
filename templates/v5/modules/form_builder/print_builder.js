var PrintBuilder = {

  vars: {
    myparam: "",
  },

  init: function() {
    //$('#summernote').summernote('code',$('#_PRINT').val());
    var ss = $("[myid='check_cara']");
    var p = {};
    var tmp;

    $.each(ss, function (k,v) {
        //console.log($(v).attr('name'));
        tmp = $(v).attr('label');
        if (typeof tmp == 'undefined') {
          tmp = $(v).attr('name');
        } 
        p[$(v).attr('name')] = tmp;
    });
    var s = "";
    /*
    $.each(this.vars.myjson, function(k,v) {
    if (v.type == 'header') {
          s += "<b>[ " + v.label + " ]</b><br/>";
        } 
        else if (v.name != '') {
          s += "<div class='col-xs-12 col-sm-4 col-lg4'><b>"+v.label+"</b> ("+v.type+")</div><div class='col-xs-12 col-sm-8 col-lg8'>{"+v.name+"}</div>";
        }
    });
    */
    $.each(p, function(k,v) {
        s += v + " = {" + k + "} <br/>";
    });
    $('#myModal p').html(s);

    $('#summernote').summernote();
  },
  
  showVar: function() {
    $('#myModal').toggle();
  },

  save: function() {
    //alert($('#summernote').summernote('code'));
         $.ajax({
            url: _PATH + '/modules/form_builder/',
            data: {cmd: 'apiSaveAskepPrint', alid: $('#alid').val(), data: $('#summernote').summernote('code')},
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

  },

};

$(document).ready(function(){
    PrintBuilder.init();
});
