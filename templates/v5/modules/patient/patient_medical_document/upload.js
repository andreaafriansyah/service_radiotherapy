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
                $("#fileuploader").uploadFile({
                      url:_PATH + '/modules/patient/patient_medical_document/',
                      fileName:"myfile",
                      //autoSubmit:false,
                      //multiple:false,
                      //maxFileCount:1,
                      method:"POST",
                      allowedTypes:"jpg,png,pdf,gif,jpeg,bmp,tiff",
                      showPreview:true,
                      dragDrop:false,
                      formData: { pid: _PID, regpid: _REGPID, alid: _ALID },
						onSubmit: function (e) {
							this.formData.append('file_title', $('#file_title').val());
						},
            onSuccess:function(files,data,xhr,pd)
            {
              //$("#eventsmessage").html($("#eventsmessage").html()+"<br/>Success for: "+JSON.stringify(data));
              location.assign("index5.php#m/patient/patient_notes/?pid="+_PID+"&regnum="+_REGNUM+"&regpid="+_REGPID+"&rnd="+(Math.floor(Math.random() * 10000) + 1));
            },                      
                });

                /**
                $('#btnUplDoc').click(function() {
                    if (confirm('Upload now?')) {
                    
                      $("#fileuploader").uploadFile();
                      //"#fileuploader").startUpload();
                      alert('done');
                    }
                });
                **/

  },
};


$(document).ready(function() {
      DocsUpload.init();
});
