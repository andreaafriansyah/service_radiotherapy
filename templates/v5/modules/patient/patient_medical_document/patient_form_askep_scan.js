var DocsUpload = {
	datatableHelper			: undefined,
	datatableFixedColumn 	: undefined,
	datatableColReorder 	: undefined,
	datatableTabletools 	: undefined,

	breakpointDefinition: {
		tablet : 1024,
		phone : 480
	},

	configs: {
		count_data: 10,
	},

	init: function() {
		this.initEvent();
	},


	initEvent: function() {



                //$("#frmUploadDoc").uploadFile({
                      //url:_PATH + '/modules/patient/patient_medical_document?cmd=apiSaveUploadDocument&pid='+_PID+'&regpid='+_REGPID+'&alid='+_ALID,
                        //fileName:"myfile"
                          //});
               /**

        $('#uploadFile').fileupload({
                    // Uncomment the following to send cross-domain cookies:
                    //xhrFields: {withCredentials: true},
                    url: _PATH + '/modules/patient/patient_medical_document?cmd=apiSaveUploadDocument&pid='+_PID+'&regpid='+_REGPID+'&alid='+_ALID,
                        });

		$("#frmUploadDoc").submit(function(e)
		{
		    e.preventDefault();

		    popConfirm('Apakah Dokumen Yang Diupload Sudah Sesuai ? Lanjutkan Proses Simpan ?', function(c)
		    {
				if ( c == 'Yes' )
				{
					$.ajax({
					    url 		: _PATH + '/modules/patient/patient_medical_document?cmd=apiSaveUploadDocument&pid='+_PID+'&regpid='+_REGPID+'&alid='+_ALID+'&file='+$("#uploadFile")[0].files[0],
					    // data 		: { pid: _PID, regpid: _REGPID, alid: _ALID, file: $("#uploadFile")[0].files[0] },
					    type 		: 'GET', // typena bisana GET uy ga bisa POST
					    dataType	: 'JSON',
					    contentType	: false,
					    processData	: false,

					    error		: function (data) {
										alert(data.msg);
										// $.bigBox({
										// 	title : data.msg,
										// 	content : data.msg,
										// 	color : "#739E73",
										// 	icon : "fa fa-check",
										// });
									},

						success	: function (data) {
									alert(data.msg);
									// $.bigBox({
									// 	title : data.msg,
									// 	content : data.msg,
									// 	color : "#739E73",
									// 	icon : "fa fa-check",
									// });
								},

			      		async   : false,
			      		cache   : false
					});
				}
			});

			return false;
		});
        **/

	}
};

$(document).ready(function() {
	//DocsUpload.init();
});
