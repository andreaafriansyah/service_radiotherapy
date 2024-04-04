var PatientDashboard = {

  init: function() {
        this.fillRegData();
        this.showIcd(false);
        this.showMedicine(false);
        this.fillOperation();
        this.fillLabRad();
        this.ShowHideTreatment();
        this.fillAllergy(false);
  },

  openModal: function(id) {
    var data = PatientDashboard.items.get(id);
    if ( data.start ) {
      $('#myModal').find('.modal-title').html(data.start);
      $('#myModal').find('.modal-body').html(data.desc);
      $('#myModal').modal('show');
    } else {
      alert('Data cannot be null');
      return false;
    }
  },

  closeModal: function() {
    setTimeout(function(){
      $('#myModal').modal('hide');
    },333);
  },

  getToken: function(XJWT,func_name,myparam='') {
    $.get(_PATH+'/modules/lib/?cmd=cToken&XJWT='+XJWT, function(data){
      // invalid req jika XJWT tidak valid
      if ( data.status == 'Invalid Request' ) {
        alert('Invalid Request! Cannot be processed, please try to Reload your page');
        return false;
      } else {
        // valid request
        PatientDashboard[funcName](myparam);
      }
    },'JSON');
  },

  fillRegData: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetRegdata&JWT='+token + '&regnum='+regnum + '&pid='+pid, 
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'fillRegData');
          return false;
        } else {
          $.each(data, function (k,v) {
              $("#"+k).html(v);
          });
          var i=1;
          for (i=1; i<5; i++){
            $("#check_date"+i).html(data.check_date);
          }

        }
        
      }
    });    
  },

  fillLabRad: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetLabRad&JWT=' + token + '&regnum='+regnum+'&pid='+pid ,
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'fillLabRad');
          return false;
        } else {
          var buf = "";
          $.each(data, function (k,v) {
            buf += "<li><img src=\"templates/v5/img/icons/" + v.type + ".png\" class=\"img-icons\"><span class=\"data-name txt-color-blue\">"+v.lpname+"</span><div><small>Result : <strong>"+v.result+"</strong> {UNIT}</small></div></li>";
          });

          $("#labrad").html(buf);

        }
        
      }
    });    
  },

  fillOperation: function(myparam='') {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetOperation&JWT=' + token + '&pid='+pid, 
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'fillOperation');
          return false;
        } else {
          var buf = "";
          $.each(data, function (k,v) {
            buf += "<li><img src=\"templates/v5/img/icons/scalpel.png\" class=\"img-icons\"><span class=\"data-name txt-color-blue\">" + v.tdkname + "</span><div class=\"text-success\"><small>"+ v.tgl  +"</small></div></li>";
          });

          $("#operation").html(buf);

        }
        
      }
    });    
  },
              
  showIcd: function (showall) {
    var param = "&pid="+pid;
    if (!showall) {
      param = "&regnum="+regnum;
    }

    $.ajax( {
      type: "GET",
      url: "templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetPatientIcd&JWT=" + token + param, 
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'showIcd',showall);
          return false;
        } else {

          var buf = "";
          $.each(data, function (k,v) {
            buf += "<li><img src=\"templates/v5/img/icons/analyze.png\" class=\"img-icons\"><span class=\"data-name txt-color-blue\">" + v.kode + " - " + v.diagnosa_name + "  " + v.icd_type + "</span><div class=\"text-success\"><span class=\"pull-right\"><small>"+ v.doctor_name +"</small></span><span class=\"pull-left\"><small>"+ v.regdate  +"</small></span></div></li>";
          });

                      

          $("#icd").html(buf);

          if (!showall) {
            $('#icdstat').html('Current Registration ');
          }
          else {
            $('#icdstat').html('All Registration ');
          }

        }
        
      }
    });    

  },

  //api obat, pakai cache biar yg sudah di query ga diulang lagi
  cache_medcurr : '-',
  cache_medall  : '-',

  showMedicine: function(showall) {

    var param = "&pid="+pid;
    if (!showall) {
      $('#obatstat').html('Current Registration ');
      param = "&regnum="+regnum;
      if (this.cache_medcurr != '-') { $("#obat").html(cache_medcurr);}
    }
    else {
      $('#obatstat').html('All Registration ');
      if (this.cache_medall != '-') { $("#obat").html(cache_medall);}
    }

    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetMedicine&JWT=' + token + param, 
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'showMedicine',showall);
          return false;
        } else {
            var buf = "";
            $.each(data, function (k,v) {
              buf += "<li><span class=\"data-name\"><img src=\"templates/v5/img/icons/pill.png\" class=\"img-icons\"><span class=\"data-name txt-color-blue\">" + v.obat + "</span><div class=\"text-success\"><span class=\"pull-right\"><small>" + v.signa  + "</small></span><span class=\"pull-left\"><small>" + v.tgl + "</small></span></div></li>";
            });

            $("#obat").html(buf);
            if (showall) { this.cache_medall = buf;}
            else { this.cache_medcurr = buf;}

        }
        
      }
    });    
  },

  showTimeline: function() {
        var additionalOptions = {
              timeline_height: 110,
              height: 120
        }
        timeline = new TL.Timeline('tl', 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetTimeline&JWT=' + token + '&regnum='+regnum, additionalOptions);
    
  },

  items: null,

  showTimelineVis: function() {
      // DOM element where the Timeline will be attached
      var container = document.getElementById('tl');

    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetTimeline&JWT=' + token+'&regnum='+regnum, 
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data'+this.url);
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {
          PatientDashboard.getToken(token,'showTimelineVis');
          return false;
        } else {
          PatientDashboard.items = new vis.DataSet(data);
           // Configuration for the Timeline
          var options = {};

          // Create a Timeline
          var timeline = new vis.Timeline(container, PatientDashboard.items, options);
         
            //$.each(data[1], function (k,v) {
//alert(v);
            //});
        }
        
      }
    });    

      /**
      // Create a DataSet (allows two way data-binding)
      PatientDashboard.items = new vis.DataSet([
        {id: 1, content: 'item 1', start: '2013-04-20', desc: 'huhuy <br>hehehe<br>1. aaaaa'},
        {id: 2, content: 'aa', start: '2013-04-14'}, // ini row testingnya
        {id: 3, content: '<a onCLick="PatientDashboard.openModal(PatientDashboard.items.get(1).desc);return false;">Hehuy</a>', start: '2013-04-18'},
        {id: 4, content: '<a onClick="PatientDashboard.openModal(\'<div>HUHUY<br>hehehe<br>1. aaaaa<br>2. ggggg<br></div>\');return false;">item 4</a>', start: '2013-04-16', end: '2013-04-19'},
        {id: 5, content: 'item 5', start: '2013-04-25'},
        {id: 6, content: 'item 6', start: '2013-04-27'}
      ]);

      // Configuration for the Timeline
      var options = {};

      // Create a Timeline
      var timeline = new vis.Timeline(container, PatientDashboard.items, options);
      **/

    
  },

  viewTimeline: function(id) {
    PatientDashboard.openModal(PatientDashboard.items.get(1).desc);
    return false;
  },

  ShowHideTreatment: function ()
  {
    if (is_inpatient == 'f') $('#timeline_row').hide();
    else $('#timeline_row').show();
  },

  fillAllergy: function (showall)
  {
    var param = "&pid="+pid;

    if (!showall)
      param = "&regnum="+regnum;

    $.ajax( {
      type      : "GET",
      url       : "templates/v5/modules/patient/patient_dashboard/index.php?cmd=apiGetAllergy&JWT=" + token + param,
      dataType  : "json",

      error     : function (req, stat, err)
                {
                  alert('Something wrong while retrieving data');
                  return false;
                },

      success   : function (data)
                {
                  // expired JWT
                  if ( data.status == 'expired' )
                  {
                    PatientDashboard.getToken(token, 'fillAllergy');
                    return false;
                  }
                  else
                  {
                    var buf = "";
                    $.each(data, function (k,v)
                    {
                      buf += "<li><img src=\"templates/v5/img/icons/blood.png\" class=\"img-icons\"><span class=\"data-name txt-color-blue\"><span class=\"pull-right\"><strong class=\"txt-color-orange\"><i class=\"text-danger\">" + v.tgl_entry +"</i></strong></span>" + v.allergy + "</span><div class=\"text-success\"><span><i class=\"text-danger\">" + v.nature_of_reaction + "</i></span></div></li>";
                    });

                    $("#allergies").html(buf);

                    if (!showall)
                      $('#allergystat').html('Current');
                    else
                      $('#allergystat').html('All');
                  }
                }
    });
  }
};

$(document).ready(function() {
  PatientDashboard.init();
  //PatientDashboard.showTimeline();
  PatientDashboard.showTimelineVis();
});