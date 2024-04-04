/* Japar [01/09/2020]: Function Untuk Validasi Agar Tidak Mengganggu Function Utama (patient_notes.js) */

var validation = {
	checkVisitRate: function() {
		var doc_pid = $('select#soap_doc_id > option:selected').val();
		$.ajax({
			url: _PATH + '/modules/patient/patient_notes',
			data: 'cmd=checkVisitRate&doc_pid='+doc_pid+'&regpid='+REGPID,
			type: 'GET',
			dataType: 'json',
			success: function(res) {
				if(res['status'] == "error" && INP == 't') {
					$.bigBox({
		                title : "Informasi",
		                content : res['msg'],
		                color : "#daff46;",
		                icon : "fa fa-info shake animated"
		              });
					$('.bigBox').css('color', 'black');
				}
			}
		});
	},

	eventList: function() {
		$('#soap-tab').click(function() {
			is_soap_clicked = 1;
			validation.checkVisitRate();
		});

		$(document).on('change', 'select#soap_doc_id', function() {
				if(is_soap_clicked == 1) {
					validation.checkVisitRate();
				}
		});
	}
};

$(document).ready(function() {

	var is_soap_clicked = 0;
	validation.eventList();
	
});
