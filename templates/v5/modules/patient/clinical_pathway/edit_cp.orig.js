var EditCP = {

  vars: {
    labs: undefined,
    rads: undefined,
    fields: ['sort', 'content', 'range' , 'desc' , 'reff_id', 'price']
  },
  

  init: function() {
    this.initEvent();
    //this.vars.SOAP['data'] = {};
    //$.fn.editable.defaults.mode = 'inline';
  },

  initEvent: function() {
    $('#icd10txt').autocomplete({
      autoFocus: true,
      minLength: 2,
      appendTo: '#icdAcRes',
      source: function(req, res) {
        $.ajax({
          url: _PATH + '/modules/patient/patient_notes',
          data: {cmd: 'apiGetIcd', param: req.term, JWT: _JWT},
          dataType: 'JSON',
          success: function(data) {
            res(data);
          }
        });
      },
      select: function(ev, ui) {
        $("#icdid").val(ui.item.value);
        $(this).removeClass("ui-autocomplete-loading");
      }
    });

    //mau hapus event
    $('.row_del').click(function(){
      var myid = $(this).attr('cpdid');
      var mytr = $('tr[cpdid='+myid+']');
      if ( mytr.hasClass('row_a_del') ) {
        mytr.css('background-color','');
        mytr.removeClass('row_a_del');
        $(this).removeClass('fa-undo');
        $(this).addClass('fa-trash');
        $('#del_'+myid).remove(); //hilangkan param del[xxx]
      }
      else {
        mytr.css('background-color','grey');
        mytr.addClass('row_a_del');
        $(this).addClass('fa-undo');
        $(this).removeClass('fa-trash');
        var inp = '<input type="hidden" value="yes" name="del['+myid+']" id="del_'+myid+'"/>';
        $('#tr_'+myid).append(inp);
      }
    });


    //event inline edit

    $('tr[class=row_a]').dblclick(function(){
      var myid = $(this).attr('cpdid');
      var mycpcid = $(this).attr('cpcid');
      if ( $(this).hasClass('row_a_opened') ) {

      /**
        //alert($('#xsort_'+myid).val());
        $(this).find('td').each(function(){
          var ob = $(this).find('input');
          if (ob.length == 0) {
            ob = $(this).find('textarea');
          }
          var txt = ob.val();
          $(this).html(txt);

          //looping untuk set values
          var idid = $(this).attr('id');
          $.each(EditCP.vars.fields , function (index, value) {            
            var vv = value+'_'+myid;
            if (idid == vv) {
              $('#x'+vv).val(txt); //set hidden input value
            }
          });

        });
        $(this).removeClass('row_a_opened');
        //alert($('#xsort_'+myid).val());
    **/

      } else { //munculin edit

        var tipe = $(this).attr('cpctype');

        //backup original value
        if ($('#xsort_'+myid).length == 0)
        {
          var aa = '';
          $.each(EditCP.vars.fields , function (index, value) {            
            var vid = value + '_' + myid;
            var vname = value + '[' + myid + ']';
            if ($('#'+vid).length > 0)
              aa = aa + '<input type="hidden" id="x'+vid+'" name="'+vname+'" orig="'+$('#'+vid).html().trim() +'" value="'+$('#'+vid).html().trim() +'"/>';
          });
          $(this).append(aa);
        }
        var thistr = $(this);

        //baru show input
        var show_icon = 0;
        var i = 0;
        $(this).find('td').each(function(){
          var txt = $(this).html().trim();

          if (((tipe == 'ft:boolean') || tipe == 'ft:+/-') && (i != 1) && (i != 6)){
            show_icon += 1;
            if (i!=4)            
              var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
            else
              var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';
            $(this).html(inp);
          }
          else if((tipe == 'obat')&& (i != 1) && (i != 6)){

            show_icon += 1;
            if (i == 2) { //khusus, ada kode obat
              var inp = $('<input nomor="'+i+'" type="text" value="'+txt+'" id="it_obat_'+myid+'_'+i+'"/>'); //buat nampung nama obat
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_obat_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_obat_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 2,
                appendTo: '#div_obat_'+myid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/patient/patient_notes',
                    data: {cmd: 'apiGetIcd', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $('#it_obat_'+myid+'_'+i).val(ui.item.value);
                  if ($('#obat_kodebrg_'+myid).length == 0) {
                    var kd = $('<input type="hidden" name="obat_kodebrg['+myid+']" value="'+ui.item.id+'" id="obat_kodebrg_'+myid+'"/>');
                  }
                  else {
                    $('#obat_kodebrg_'+myid).val(ui.item.id);
                  }

                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              $(this).html(inp);

            }
          }
          else if((tipe == 'lab')&& (i != 1) && (i != 6)){
            show_icon += 1;
            if (i == 2) {
              var inp = $('<input nomor="'+i+'" type="text" value="'+txt+'" id="it_lab_'+myid+'_'+i+'"/>');
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_lab_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_lab_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 2,
                appendTo: '#div_lab_'+myid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/laboratory',
                    data: {cmd: 'apiGetParamLab', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $('#it_lab_'+myid+'_'+i).val(ui.item.value);
                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              $(this).html(inp);

            }
          }

          i = i + 1;
        });

        if (show_icon > 0) {
         //hide&show icon cmd
          $('#rowdel_'+myid).css('display','none');
          $('#rowsave_'+myid).css('display','');
          $('#rowundo_'+myid).css('display','');
          //$(this).off('dblclick');
        }
        $(this).addClass('row_a_opened');
      }
    });

    //undo icon
    $('.row_undo').off('click').on('click', function() {
      var myid = $(this).attr('cpdid');
      $('#tr_'+myid).removeClass('row_a_opened');

      $('#tr_'+myid).find('td').each(function(){
        var ob = $(this).find('input');
        if (ob.length == 0) {
          ob = $(this).find('textarea');
        }
        var txt = ob.val();
        $(this).html(txt);


      }); 

    });

    //save icon
    $('.row_save').off('click').on('click', function() {
      var myid = $(this).attr('cpdid');
      $('#tr_'+myid).removeClass('row_a_opened');

      $('#tr_'+myid).find('td').each(function(){
        var ob = $(this).find('input');
        if (ob.length == 0) {
          ob = $(this).find('textarea');
        }
        var txt = ob.val();
        $(this).html(txt);

        //looping untuk set values
        var idid = $(this).attr('id');
        $.each(EditCP.vars.fields , function (index, value) {            
          var vv = value+'_'+myid;
          if (idid == vv) {
            $('#x'+vv).val(txt); //set hidden input value
          }
        });

      }); //$('#tr_'+myid).find('td')

    });



    $('tr[class=addRow]').off('click').on('click', function(){
      var el = '<tr>';
          el+= '<td><input type="text" /></td>';
          el+= '<td><input type="text" /></td>';
          el+= '<td><input type="text" /></td>';
          el+= '<td><input type="text" /></td>';
          el+= '<td><input type="text" /></td>';
          el+= '<td><input type="text" /></td>';
          el+= '</tr>';
      $(el).insertBefore(this);
    });
  }

};

$(document).ready(function(){
  EditCP.init();
});
