var Bartop = 
{

  init: function() 
  {
    this.templates();
    this.myNotification();
    this.bindUIActions();
  },  

  templates: function()
  {
    // MODAL TEMPLATE    
  },

  myNotification: function() 
  {
    /** not yet
    $.ajax({
      type: "GET",
      url: 'templates/v5/modules/notification/countNotification', 
      data    : {cmd:'apiGetCountNotification'},
      dataType: "json",
      error   : function(req, stat, err){
                  //alert('Something wrong while retrieving data');
                  return false;
      },
      success: function( data ) {

        // masih kosong
        
      },
      async   : false,
      cache   : false
    });
    **/
  },

  bindUIActions: function() 
  {
    
    // refresh
    $(document).off('click', 'div#logout a').on('click', 'div#logout a', function(){

      $.ajax({
        url: 'templates/v5/modules/patient/',
        data: {cmd:'apiCekTempData'},
        dataType: 'JSON',
        success: function(d) {
          if ( d ) {
            if ( confirm("Anda memiliki data temporary ( SOAP ) yang belum diproses, proses logout akan menghapus data temporary tersebut, lanjutkan?") ) {
              window.top.location.replace('?mod=logout');
              window.location.replace('?mod=logout');
            } else {
              return false;
            }
          } else {
            window.location.replace('?mod=logout');
          }
        }
      });

    });

	 $(document).off('click', 'div#chpass a').on('click', 'div#chpass a', function(){

      NewWindow('index.php?mod=masterdata_userpass&login_id=','',600,300,'yes');

    });  


  }

}

$(document).ready(function(){
  Bartop.init();
});
