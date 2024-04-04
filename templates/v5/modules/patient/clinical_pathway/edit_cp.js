var EditCP = {

  vars: {
    tambah: 0,
    cpctype: {"1":"satu", "2":"dua"}
    //fields: ['sort', 'content', 'range' , 'desc' , 'reff_id', 'price']
  },
  

  init: function() {
    this.initEvent();
    //this.vars.SOAP['data'] = {};
    //$.fn.editable.defaults.mode = 'inline';
  },

  submitForm: function() {
    if ($('.row_a_opened').length > 0) {
      alert('You still have unconfirmed row!');
      $('.row_a_opened').css('background-color','#DE5555');
      return;
    }

    if (confirm('Save ?')) $('#cpform').submit();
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
        $("#icdid").val(ui.item.id);
        $(this).removeClass("ui-autocomplete-loading");
      }
    });

    //del icon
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
        //ga ada action
      } else { //munculin edit

        var tipe = $(this).attr('cpctype');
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
          else if ((tipe == 'freeheader') && (i != 1) && (i != 6) && (i != 5)){
            show_icon += 1;
            if (i!=4)            
              var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
            else
              var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';
            $(this).html(inp);
          }
          else if ((tipe == 'visite') && (i != 1) && (i != 6) && (i != 2)){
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
              var kode_brg = $('#xreff_id_'+myid).val();
              var inp = $('<input value_id="'+kode_brg+'" nomor="'+i+'" size="36" type="text" value="'+txt+'" id="it_obat_'+myid+'_'+i+'"/>'); //buat nampung nama obat
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_obat_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_obat_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_obat_'+myid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/inventory',
                    data: {cmd: 'apiGetItemName', kel_brg: 'resep', nama_kode: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $(this).attr('value_id',ui.item.id);
                  //alert(ui.item.id);alert($(this).attr('value_id'));
                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              if (i!=4)            
                var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              else
                var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';

             //var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              $(this).html(inp);

            }
          }
          else if((tipe == 'lab')&& (i != 1) && (i != 6)){
            show_icon += 1;
            if (i == 2) {
              var oldval = $('#xreff_id_'+myid).val();
              var inp = $('<input value_id="'+oldval+'" nomor="'+i+'" size="36" type="text" value="'+txt+'" id="it_lab_'+myid+'_'+i+'"/>');
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_lab_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_lab_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 3,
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
                  //$('#it_lab_'+myid+'_'+i).val(ui.item.value);
                  $(this).attr('value_id',ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              if (i!=4)            
                var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              else
                var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';

              //var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              $(this).html(inp);

            }
          }
          else if((tipe == 'rad')&& (i != 1) && (i != 6)){
            show_icon += 1;
            if (i == 2) {
              var oldval = $('#xreff_id_'+myid).val();
              var inp = $('<input value_id="'+oldval+'" nomor="'+i+'" size="36" type="text" value="'+txt+'" id="it_rad_'+myid+'_'+i+'"/>');
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_rad_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_rad_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_rad_'+myid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/radiology',
                    data: {cmd: 'apiGetParamRad', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  //$('#it_lab_'+myid+'_'+i).val(ui.item.value);
                  $(this).attr('value_id',ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              if (i!=4)            
                var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              else
                var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';

              //var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              $(this).html(inp);

            }
          }
          else if((tipe == 'tindakan')&& (i != 1) && (i != 6)){
            show_icon += 1;
            if (i == 2) {
              var oldval = $('#xreff_id_'+myid).val();
              var inp = $('<input value_id="'+oldval+'" nomor="'+i+'" size="45" type="text" value="'+txt+'" id="it_tdk_'+myid+'_'+i+'"/>');
              var div1 = $('<div class="row col-xs-12" />');
              var div0 = $('<div id="div_tdk_'+myid+'" class="row col-xs-12" />');
              div1.append(inp);
              div1.append(div0);
              $(this).html(div1);
              $('#it_tdk_'+myid+'_'+i).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_tdk_'+myid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/tindakan',
                    data: {cmd: 'apiGetParamTdk', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  //$('#it_lab_'+myid+'_'+i).val(ui.item.value);
                  $(this).attr('value_id',ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                }
              });
            }
            else {
              if (i!=4)            
                var inp = '<input nomor="'+i+'" type="text" value="'+txt+'" />';
              else
                var inp = '<textarea nomor="'+i+'" cols="40">'+txt+'</textarea>';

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
      //tandai yg berubah
      $('#updated_'+myid).val('');
      $('#tr_'+myid).removeClass('row_a_opened');
      $('#tr_'+myid).css('background-color','');
      $(this).css('display','none');
      $('#rowdel_'+myid).css('display','');
      $('#rowsave_'+myid).css('display','none');
      //balikin nilai awal
      $('#tr_'+myid).find('td').each(function(){        
        var iddata = $(this).attr('id');
        if (typeof iddata != 'undefined') {
          var rowdata = $('#x'+iddata);
          $(this).html(rowdata.attr('orig_txt'));
          if (rowdata.attr('orig_id') != '') { //reff
            rowdata.val(rowdata.attr('orig_id'));
            //console.log('SET '+rowdata.attr('orig_id')+'::'+iddata+':'+rowdata.val());
          }
          else {
            rowdata.val(rowdata.attr('orig_txt'));
          }
          //console.log(iddata+':'+rowdata.val());
        }
      }); 
    });

    //save icon
    $('.row_save').off('click').on('click', function() {
      var myid = $(this).attr('cpdid');
      //tandai yg berubah
      $('#updated_'+myid).val('yes');

      $('#tr_'+myid).find('td').each(function(){
        var iddata = $(this).attr('id');
        var ob = $(this).find('input');
        if (ob.length == 0) {
          ob = $(this).find('textarea');
        }
        var txt = ob.val();
        $(this).html(txt);
        if (typeof iddata != 'undefined') {
          var rowdata = $('#x'+iddata);
          if (typeof ob.attr('value_id') != 'undefined') { //reff
            rowdata.val(ob.attr('value_id'));
          }
          else {
            rowdata.val(txt);
          }
          //console.log(iddata+':'+rowdata.val());
        }
      }); //$('#tr_'+myid).find('td')

      $('#tr_'+myid).removeClass('row_a_opened');
      $('#tr_'+myid).css('background-color','');
      $(this).css('display','none');
      //$('#rowdel_'+myid).css('display','');
    });


    //add row
    $('tr[class=addRow]').off('click').on('click', function(){
      //isi dulu param, cpctypes sdh ada di html utama di set via php
      var sels = '';
      $.each(cpctypes, function (key,value)
      {
        sels += '<<option value="'+key+'">'+value+'</option>';
      });
      EditCP.vars.tambah = EditCP.vars.tambah + 1;
      var cpdid = EditCP.vars.tambah;
      var el = '<tr id="new_'+cpdid+'">';
          el+= '<td><input name="nsort['+cpdid+']" type="text" id="nsort_'+cpdid+'" size="4" class="nclass_'+cpdid+'"/></td>';
          el+= '<td><select name="ntype['+cpdid+']" id="ntype_'+cpdid+'">';
          el+= sels;
          el+= '</select></td>';
          el+= '<td><input name="nid['+cpdid+']" type="hidden" id="nid_'+cpdid+'"/> <input name="nreff_id['+cpdid+']" type="text" id="nreff_id_'+cpdid+'" class="nclass_'+cpdid+'"  size="32"/> <div class="row col-xs-12 nclass_'+cpdid+'" id="div_nreff_id_'+cpdid+'"></div></td>';
          el+= '<td><input name="nrange['+cpdid+']" type="text" id="nrange_'+cpdid+'" class="nclass_'+cpdid+'"  size="16"/></td>';
          el+= '<td><textarea name="ndesc['+cpdid+']" id="ndesc_'+cpdid+'" cols="45" class="nclass_'+cpdid+'" /></td>';
          el+= '<td><input name="nprice['+cpdid+']" type="text" id="nprice_'+cpdid+'" class="nclass_'+cpdid+'"  size="7" /></td>';
          el+= '<td><i class="row_a row_del fa fa-trash" ncpdid="'+cpdid+'" id="nrowdel_'+cpdid+'"> &nbsp; </i></td>';
          el+= '</tr>';
      $(el).insertBefore(this);
      //add event
      $('#nrowdel_'+cpdid).off('click').on('click', function() {
        var myid = $(this).attr('ncpdid');
        if (confirm('Delete this row ? ')) {
          $('#new_'+myid).remove();
        }
      });
      //onchange event
      $('#ntype_'+cpdid).change(function() {
          var tipe = $('#ntype_'+cpdid +' option:selected').text();
          //reset dulu semua
          $('.nclass_'+cpdid).css('display','');
          //alert('before: '+$('#nid_'+cpdid).val());
          $('#nid_'+cpdid).val('');
          $('#div_nreff_id_'+cpdid).html('');
          $('#nreff_id_'+cpdid).remove();
          var nref = '<input name="nreff_id['+cpdid+']" type="text" id="nreff_id_'+cpdid+'" class="nclass_'+cpdid+'"  size="32"/>';
          $(nref).insertAfter($('#div_nreff_id_'+cpdid));
          //baru isi
          if (tipe.search(' header') >= 0) {
            $('#nreff_id_'+cpdid).css('display','none');
            $('#div_nreff_id_'+cpdid).html('<b>'+tipe+'<b>');
            $('#nrange_'+cpdid).css('display','none');
            $('#nprice_'+cpdid).css('display','none');
          }
          else if (tipe.search('freeheader') >= 0) {
            $('#nrange_'+cpdid).css('display','none');
            $('#nprice_'+cpdid).css('display','none');
          }
          else if (tipe.search(' visite') >= 0) {
            $('#nreff_id_'+cpdid).css('display','none');
            $('#div_nreff_id_'+cpdid).html(tipe);
          }
          else if (tipe.search(' lab') >= 0) {
              $('#nreff_id_'+cpdid).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_nreff_id_'+cpdid,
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
                  $('#nid_'+cpdid).val(ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                  //alert($('#nid_'+cpdid).val());
                }
              });
          }
          else if (tipe.search(' rad') >= 0) {
              $('#nreff_id_'+cpdid).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_nreff_id_'+cpdid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/radiology',
                    data: {cmd: 'apiGetParamRad', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $('#nid_'+cpdid).val(ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                  //alert($('#nid_'+cpdid).val());
                }
              });
          }
          else if (tipe.search(' obat') >= 0) {
              $('#nreff_id_'+cpdid).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_nreff_id_'+cpdid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/inventory',
                    data: {cmd: 'apiGetItemName', kel_brg: 'resep', nama_kode: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $('#nid_'+cpdid).val(ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                  //alert($('#nid_'+cpdid).val());
                }
              });
          }
          else if (tipe.search(' tindakan') >= 0) {
              $('#nreff_id_'+cpdid).autocomplete({
                autoFocus: true,
                minLength: 3,
                appendTo: '#div_nreff_id_'+cpdid,
                source: function(req, res) {
                  $.ajax({
                    url: _PATH + '/modules/tindakan',
                    data: {cmd: 'apiGetParamTdk', param: req.term, JWT: _JWT},
                    dataType: 'JSON',
                    success: function(data) {
                      res(data);
                    }
                  });
                },
                select: function(ev, ui) {
                  ev.preventDefault();
                  $('#nid_'+cpdid).val(ui.item.id);
                  $(this).removeClass("ui-autocomplete-loading");
                  //alert($('#nid_'+cpdid).val());
                }
              });
          }

      });


    });
  }

};

$(document).ready(function(){
  if (typeof _NOSAVE !== 'undefined')
  {
  //
  } else {
  //alert('test');
    EditCP.init();
  }
});
