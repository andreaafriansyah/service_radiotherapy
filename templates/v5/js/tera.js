/**
  * root js teraMedikv5
**/

// cara penggunaan fungsi popConfirm & getTOken
// actionEncounter: function(regpid,status) {
//     popConfirm('Patient status will be updated, continue?', function(confirm){
//       if ( confirm == 'Yes' ) {
//         $.ajax({
//           url     : _PATH + '/modules/doctor/doctor_worklist',
//           data    : {cmd:'apiUpdateStatusPatient', JWT:_JWT, status:status, regpid:regpid},
//           type    : 'GET', // typena bisana GET uy ga bisa POST
//           dataType: 'JSON',
//           error   : function (rew, stat, err) {
//                       alert('Patient Status Update Failed!');
//                       return false;
//                   },
//           success : function ( data ) {
//                       // JWT expired
//                       if ( data.status == 'expired' ) {
//                         getToken(_JWT,'DoctorWorklist','actionEncounter',{regpid:regpid,status:status});
//                         return false;
//                       }
//                       if ( data.success ) {
//                         // refresh table + data
//                         DoctorWorklist.updateDatatable('out');
//                       } else {
//                         alert('Patient Status Update Failed ('+status+')!');
//                         return false;
//                       }
//                   },
//           async   : false,
//           cache   : false
//         });
//       }
//     });
//   },

var child_window;

function popConfirm(title,stat){
  $.SmartMessageBox({
      title: title,
      content: '',
      buttons: "[Yes] [No]"
  }, function(t) {
      stat(t);
  });
}

function getFuncArgName(fn) {
  var fstr = fn.toString();
  return fstr.match(/\(.*?\)/)[0].replace(/[()]/gi,'').replace(/\s/gi,'').split(',');
}

function getToken(XJWT,namespace,func_name,param) {
  $.get(_PATH+'/modules/lib/?cmd=cToken&XJWT='+XJWT, function(data){
    // invalid req jika XJWT tidak valid
    if ( data.status == 'Invalid Request' ) {
      alert('Invalid Request! Cannot be processed, please try to Reload your page');
      return false;
    } else {
      // valid request
      _JWT = data.JWT;
      var argv = getFuncArgName(window[namespace.toString()][func_name.toString()]);
      var _param = new Array();
      $.each(argv, function(k,v){
        if ( typeof(param[v.toString()]) !== 'undefined' ) {
          _param.push(param[v.toString()]);
        }
      });
      window[namespace.toString()][func_name.toString()].apply(this,_param);
    }
  },'JSON');
}

function openModal(tpl,param=null,html=false) {
  if ( tpl ) {
    if ( !html ) {
      tpl = eval(tpl);
      tpl = tpl.innerHTML.trim();

      if ( param && typeof(param) == 'object') {
        tpl = $.parseHTML(tpl);
        $.each(param, function(k,v){
          if ( $(tpl).find('#'+k).val() !== undefined )
            $(tpl).find('#'+k).attr({value:v});
        });
        tpl = tpl[0].outerHTML;
      }
    }

    /* set modal content dari template*/
    $('#myModal').find('.modal-content').html(tpl);

     /* setting ini agar modal tidak bisa di close menggunakan keyboard / klik background */
     /* setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada */
    $('#myModal').modal({backdrop: 'static', keyboard: false});

    /* show modal */
    $('#myModal').modal('show');
  } else {
    alert('Template cannot be null');
    return false;
  }
}

function closeModal (idmodal = 'myModal') {
  setTimeout(function(){
    $('#'+idmodal).modal('hide');
    $("body.modal-open").removeAttr("style");
    $("body").removeClass("modal-open");
  },111);

  /* init tooltip */
  $('[rel=tooltip]').tooltip();
}

function NewWindow(mypage, myname, w, h, scroll) 
{
  var winl = (screen.width - w) / 2;
  var wint = (screen.height - h) / 2;
  winprops = 'height='+h+',width='+w+',top='+wint+',left='+winl+',scrollbars='+scroll+',resize=yes'
  win = window.open(mypage, myname, winprops)
  win.onunload = function() { ClearCache(); }

  if (parseInt(navigator.appVersion) >= 4) { win.window.focus(); }
}

function popFullScreen (Url)
{
  w = window.parent.screen.width;
  h = window.parent.screen.height;
  jendela = window.open("", "jendela", "menubar=no, resizable=yes, scrollbars=yes, width=" + (w-15) + ", height=" + (h-60));
  jendela.onunload = function() { ClearCache(); }
  jendela.location.replace(Url);
  jendela.moveTo(0,0);

  if (parseInt(navigator.appVersion) >= 4) { jendela.window.focus(); }
  // window.jendela.moveTo(0,0);
}

function popFullScreen2 (Url)
{
  // erik 21 mei 2010
  child_window = window.open(Url, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
  child_window.onunload = function() { ClearCache(); }
}

function inputan_angka(e,id){
    // hanya angka saja
    var ank=e.charCode? e.charCode : e.keyCode;
    
    if (ank!=8){
        if (ank<47||ank>57){
            return false;
        }
    }
}

function ClearCache ()
{
  $.ajax({
    url     : "",
    context : document.body,
    success : function (s, x) {
      //$("html[manifest='saveappoffline.appcache]'").attr('content', '');
      //$(this).html(s);
    }
  });
}

String.prototype.allReplace = function(obj) {
    var retStr = this;
    for (var x in obj) {
        retStr = retStr.replace(new RegExp(x, 'g'), obj[x]);
    }
    return retStr;
};
