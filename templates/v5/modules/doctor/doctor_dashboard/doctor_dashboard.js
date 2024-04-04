var DoctorDashboard = 
{

  init: function() 
  {
    this.templates();
    DoctorDashboard.myPatientCount();
    DoctorDashboard.myResultPatient('Lab', 0);
    DoctorDashboard.myPatientChart('weekly');
    DoctorDashboard.bindUIActions();
  },  

  templates: function()
  {
    // MODAL TEMPLATE
    var tplchart, tplLabResult, tplLabEmptyResult, tplRadResult, tplRadEmptyResult, tplWeekly, tplThisMonth, tplLastMonth;
  },

  myPatientCount: function() 
  {
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/doctor/doctor_dashboard', 
      data    : {cmd:'apiGetPatientCount', JWT:_JWT},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {          
          getToken(_JWT,'DoctorDashboard','myPatientCount',{});
          return false;
        } else {
          $.each(data, function (k,v) {
              $("."+k).html(v);
          });
        }        
        
      },
      async   : false,
      cache   : false
    });
  },

  myResultPatient: function(type, offset) 
  { 
    //console.log('offset: ' + offset);
    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/doctor/doctor_dashboard', 
      data    : {cmd:'apiGetResultPatient', JWT:_JWT, type:type, offset:offset},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {
        // expired JWT
        if ( data.status == 'expired' ) {          
          getToken(_JWT,'DoctorDashboard','myResultPatient',{type:type,offset:offset});
          return false;
        } else {

          if(type=='Lab') {
            var channelList = $('#idLab');
            var template = tplLabResult.innerHTML.trim();                     

            //data.myclass = '';          
            $.each(data, function (k,v) {
                $.each(v, function (kk,vv) {
                  if(data[k][kk].modul=='lab') data[k][kk].myclass = 'fa fa-flask background-green';
                  else data[k][kk].myclass = 'fa fa-street-view background-orange';                
                });
            });

            // jika tidak ada hasil pemeriksaan
            if(parseInt(data.LabResult[0].LabCount)==0) {
              var template = tplLabEmptyResult.innerHTML.trim();
              $("button#btnLabLoadMore").css("display", "none");
            } else $("button#btnLabLoadMore").css("display", "");
            
          } else if(type=='Rad') {
            var channelList = $('#idRad');
            var template = tplRadResult.innerHTML.trim();

            // jika tidak ada hasil pemeriksaan
            if(data.RadResult[0].RadCount==0) {
              var template = tplRadEmptyResult.innerHTML.trim();
              $("button#btnRadLoadMore").css("display", "none");
            } else $("button#btnRadLoadMore").css("display", "");
          }

          if(offset==0) {
            var html = Mustache.render(template, data);
            $('#id'+type).html(html)
          } else {
            channelList.append(Mustache.render(template, data))
          }          

        }
      },
      async   : false,
      cache   : false
    });
  },

  myPatientChart: function(flt) 
  {
    $.getScript('templates/v5/js/plugin/moment/moment.min.js');
    $.getScript('templates/v5/js/plugin/chartjs/chart.min.js');
    
    if(flt=='weekly') {
      var title_text = tplWeekly.innerHTML.trim();
    } else if(flt=='this_month') {
      var title_text = tplThisMonth.innerHTML.trim();
    } else if(flt=='last_month') {
      var title_text = tplLastMonth.innerHTML.trim();
    }

    $.ajax( {
      type: "GET",
      url: 'templates/v5/modules/doctor/doctor_dashboard',      
      data: {cmd:'apiGetMyPatientChart', flt: flt, JWT: _JWT},
      dataType: "json",
      error   : function(req, stat, err){
                  alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // expired JWT
        if ( data.status == 'expired' ) {          
          getToken(_JWT,'DoctorDashboard','myPatientChart',{flt:flt});
          return false;
        } else {

          var idChart = $('#bar-chart-grouped');
          var myLineChart = new Chart(idChart, {
              type: 'bar',
              data: {
                labels: data.labels,
                datasets: data.datasets
              },
              options: {                
                title: {
                  display: true,
                  text: title_text
                }
              }
          });        

        }
        
      },
      async   : false,
      cache   : false
    });
  },

  bindUIActions: function() 
  {
    $('.cls_chart_weekly').click(function() {
      $('#charts-disini').remove(); // this is my <canvas> element
      $('#idChart').append(tplchart.innerHTML.trim());
      DoctorDashboard.myPatientChart('weekly');
    });

    $('.cls_chart_this_month').click(function() {
      $('#charts-disini').remove(); // this is my <canvas> element
      $('#idChart').append(tplchart.innerHTML.trim());
      DoctorDashboard.myPatientChart('this_month');
    });

    $('.cls_chart_last_month').click(function() {
      $('#charts-disini').remove(); // this is my <canvas> element
      $('#idChart').append(tplchart.innerHTML.trim());
      DoctorDashboard.myPatientChart('last_month');
    });

    // tab click
    $('#internal-tab-1 a').off('click').on('click', function(){
      var id = $(this).attr('data-id');
      DoctorDashboard.myResultPatient(id, 0);
    });

    // load more
    $(document).off('click', 'button#btnLabLoadMore').on('click', 'button#btnLabLoadMore', function(){    
      var offset = $('ul#idLab li').length;
      DoctorDashboard.myResultPatient('Lab', offset);
      //console.log('LAB 1 => ' + $('ul#idLab li').length + ' => ' + offset);      
    });

    $(document).off('click', 'button#btnRadLoadMore').on('click', 'button#btnRadLoadMore', function(){
      var offset = $('ul#idRad li').length;
      DoctorDashboard.myResultPatient('Rad', offset);
      //console.log('RAD 1 => ' + $('ul#idRad li').length + ' => ' + offset);
    });

    // refresh
    $(document).off('click', 'button#btnResultRefresh').on('click', 'button#btnResultRefresh', function(){
      if($('#internal-tab-1 #tabLab').hasClass('active')) $('#internal-tab-1 #tabLab a').trigger('click');
      else $('#internal-tab-1 #tabRad a').trigger('click');        
    });

    // modal lab
    $(document).off('click', 'a#idModalLab').on('click', 'a#idModalLab', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');

          $("#myModal").modal({
            /*backdrop: 'static', 
            keyboard: false,*/
            remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=lab&pid="+pid+"&regnum="+regnum+"&idorder="+idorder
          });

    });

    // modal rad
    $(document).off('click', 'a#idModalRad').on('click', 'a#idModalRad', function(){
      var pid = $(this).attr('data-pid'),
          regpid = $(this).attr('data-regpid'),
          regnum = $(this).attr('data-regnum'),
          idorder = $(this).attr('data-idorder');

          $("#myModal").modal({
            /*backdrop: 'static', 
            keyboard: false,*/
            remote: "templates/v5/modules/patient/medical_support?cmd=print_result&mdl=rad&pid="+pid+"&regnum="+regnum+"&idorder="+idorder
          });

    });

  },

}; 

$(document).ready(function(){
  DoctorDashboard.init();
});