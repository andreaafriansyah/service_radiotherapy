var ESWLPatients = {
	init: function ()
	{
		this.initEvent();

		this.parsingData();

		this.initDatePicker();
	},

	initEvent: function ()
	{
			$(document).off('click', '#SelectOrder').on('click', '#SelectOrder', function ()
	    {
	        var type = $(this).attr('data-type');
	        var idx = $(this).attr('data-index');
	      // alert(idx);
	        $("#myModal").modal({
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_list_order_form&idx='+idx+'&type='+type+'&regpid=' + _REGPID
	        });
	    });

			$(document).off('click', '#SelectTTV').on('click', '#SelectTTV', function ()
	    {
	        var idx = $(this).attr('data-index');

	        $("#myModal").modal({
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=dokumen_new&idx=' + idx + '&regpid=' + _REGPID
	        });
	    });

	    $(document).off('click', '#inputTtv').on('click', '#inputTtv', function ()
	    {
	        insertToPatientVitalSigns($('input[id=eswl_td1]'), true);
	    });

	    $(document).off('click', '#btnSimpan').on('click', '#btnSimpan', function ()
	    {
	    	ESWLPatients.saveData();
	    });

	    $(document).off('click', '#btnBack').on('click', '#btnBack', function ()
	    {
	    	ESWLPatients.goBack();
	    });
	},

	parsingData: function ()
	{
		console.log(_MYDATA);
		if (typeof _MYDATA !== 'undefined' && _MYDATA != '')
	    {	    	
	    	var mydata = $.parseJSON(_MYDATA);

	      	$.each(mydata, function (idx, val)
	      	{
	      		if (idx != 'alat_terpasang_txt' || idx != 'tgl_terpasang' || idx != 'obat_cairan_txt' || idx != 'jumlah_obat')
	      		{
	      			if (jQuery.isArray(val))
		      		{
		      			$.each(val, function (idx2, val2)
		      			{
		      				$('[name="'+idx+'[]"][value="'+val2+'"]').prop('checked', true).trigger('change');
		      			});
		      		}
		      		else
		      		{
		          		if (val != '')
		          		{
				            val = val.replace(/<br\s*\/?>/mg, "\n");
				            var obj = $('[name="'+idx+'"]');
										
				            if (obj.attr('type').toLowerCase() == 'radio')
				              	$('[name="'+idx+'"][value="'+val+'"]').prop('checked', true).trigger('change');
				            else if (obj.attr('type').toLowerCase() == 'text') {
				            	console.log(idx + ' = ' + val);
				              	$('[name="'+idx+'"]').attr('value', val).trigger('change');
				            } else if (obj.attr('type').toLowerCase() == 'hidden')
				              	$('[name="'+idx+'"]').attr('value', val);
				            else if (obj.attr('type').toLowerCase() == 'textarea')
				              	$('[name="'+idx+'"]').val(val);
				            else if (obj.attr('type').toLowerCase() == 'select')
				              	$('[name="'+idx+'"]').val(val);
		          		}
		        	}
		        }
	      	});
	    }
	},

	initDatePicker: function ()
	{
		if ($.fn.datepicker)
        {
            $('.datepicker').each(function()
            {
                var $this = $(this),
                    dataDateFormat = $this.attr('data-dateformat') || 'dd.mm.yy';

                $this.datepicker({
                    dateFormat  : dataDateFormat,
                    prevText    : '<i class="fa fa-chevron-left"></i>',
                    nextText    : '<i class="fa fa-chevron-right"></i>',
                    todayBtn    : 'linked'
                });
                
                // clear memory reference
                $this = null;
            });
        }
	},

	goBack: function ()
	{
		http://192.168.0.13:5600/teramedikv36_final/index5.php#m/patient/patient_medical_document/?pid=13&regnum=1805100013&regpid=280&rndx66
		window.location.hash = '#m/patient/patient_medical_document/?pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&mdl=transferpatient-tab&back=true';
		window.location.reload();
	},

	saveData: function ()
	{
		popConfirm('Dokumen akan diproses, pastikan semua sudah sesuai. Lanjutkan?', function (confirm)
		{
			if (confirm == 'Yes')
			{
				var data_form = $('[myid="check_cara"]').serialize();

				$.ajax({
					url 		: _PATH + '/modules/patient/patient_medical_document/?cmd=apiSaveAskepForm&pid='+_PID+'&regpid='+_REGPID+'&orderid='+_ORDERID+'&adlid='+_ORDERID,
					data 		: data_form,
					type 		: 'post',
					dataType 	: 'JSON',
					async		: false,

					success 	: function (dt)
								{
						    		if (dt.result == 'ok')
						    		{
						    			$.bigBox({
						    				title : dt.title,
						    				content : dt.msg,
						    				color : "#739E73",
						    				icon : "fa fa-check",
						    				timeout : 5000
						    			});

						    			ESWLPatients.goBack();
						    		}
						    		else
						    		{
						    			$.bigBox({
						    				title : dt.title,
						    				content : dt.msg,
						    				color : "#C46A69",
						    				icon : "fa fa-warning shake animated",
						    				timeout : 5000
						    			});
						    		}
								},

					error 		: function ()
								{
									$.bigBox({
						  				title : dt.title,
						  				content : dt.msg,
						  				color : "#C46A69",
						  				icon : "fa fa-warning shake animated",
						  				timeout : 5000
					  				});
								},

					async 		: false,
					cache		: false
				});
			}
		});
	}
};

$(document).ready(function ()
{
	ESWLPatients.init();
/*
	showText(1, $('input[name=atas_permintaan]'));
    showText(2, $('input[name=riwayat_alergi]'));
    showText(3, $('input[id=pemeriksaan_lab]'));
    showText(4, $('input[id=pemeriksaan_rad]'));
    showText(5, $('input[id=pemeriksaan_ekg]'));
    showText(6, $('input[id=pemeriksaan_lain]'));
    showText(7, $('input[name=cacat_bawaan]'));
*/
});

function showText (idx, obj)
{
    if (idx == 1)
    {
        if (obj.value == 'lainnya')
            $('#atas_permintaan_lain_txt').show();
        else
            $('#atas_permintaan_lain_txt').hide();
    }

    if (idx == 2)
    {
        if (obj.value == 't')
            $('#riwayat_alergi_ya_txt').show();
        else
            $('#riwayat_alergi_ya_txt').hide();
    }

    if (idx == 3)
    {
        if (obj.checked == true)
            $('#penunjang_lab').show();
        else
            $('#penunjang_lab').hide();
    }

    if (idx == 4)
    {
        if (obj.checked == true)
            $('#penunjang_rad').show();
        else
            $('#penunjang_rad').hide();
    }

    if (idx == 5)
    {
        if (obj.checked == true)
            $('#penunjang_ekg').show();
        else
            $('#penunjang_ekg').hide();
    }

    if (idx == 6)
    {
        if (obj.checked == true)
            $('#penunjang_lain').show();
        else
            $('#penunjang_lain').hide();
    }

    if (idx == 7)
    {
        if (obj.value == 't')
            $('#cacat_bawaan_ya_txt').show();
        else
            $('#cacat_bawaan_ya_txt').hide();
    }
}

function SetOrder(nama,is_utama,idx,id)
{
    var diag = $('textarea[id=eswl_diagnosa_akhir]').text();
    var lab = $('textarea[id=laboratorium_penunjang]').text();
    var rad_thorax = $('textarea[id=thorax_penunjang]').text();
    var rad_ekg = $('textarea[id=ekg_penunjang]').text();
    var lineEnter = '';
//    var namas = nama+ "s";
    if(id==3)
    {   
        if(diag!='')
        {
            lineEnter = "\n";
        }
        

        if(!diag.includes(nama))
        {
            $('textarea[id=eswl_diagnosa_akhir]').text(diag+lineEnter+nama);
        }
        else
        {
            alert('Sudah ada diagnosa yang sama di list');
            return false;
        }
    
    }
    else if(id==1)
    {
        if(lab!='')
        {
            lineEnter = "\n";
        }
        

        if(!lab.includes(nama))
        {
            $('textarea[id=laboratorium_penunjang]').text(lab+lineEnter+nama);
        }
        else
        {
            alert('Sudah ada Pemeriksaan Lab yang sama di list');
            return false;
        }
    }
    else if(id==2)
    {
        if(idx==1)
        {
             if(rad_thorax!='')
            {
                lineEnter = "\n";
            }
            

            if(!rad_thorax.includes(nama))
            {
                $('textarea[id=thorax_penunjang]').text(rad_thorax+lineEnter+nama);
            }
            else
            {
                alert('Sudah ada Pemeriksaan Foto Thorax yang sama di list');
                return false;
            }
        }
        else if (idx==2)
        {
            if(rad_ekg!='')
            {
                lineEnter = "\n";
            }
            

            if(!rad_ekg.includes(nama))
            {
                $('textarea[id=ekg_penunjang]').text(rad_ekg+lineEnter+nama);
            }
            else
            {
                alert('Sudah ada Pemeriksaan Ekg yang sama di list');
                return false;
            }
        }
    }

    
}

function setTTV (idx, bp, pr, rr, temperature, bmi, weight, height)
{	
	var bp = bp.split(' / ');	
	
	if(idx==1) {
		$('input[id=eswl_td1]').val(bp[0]);
		$('input[id=eswl_td2]').val(bp[1]);
	  $('input[id=eswl_tb_bb_cm]').val(height);
	  $('input[id=eswl_nd]').val(pr);
	  $('input[id=eswl_rr]').val(rr);
	  $('input[id=eswl_tb_bb_kg]').val(weight);
	  $('input[id=eswl_sh]').val(temperature);  
	} else if(idx==2) {
		$('input[id=eswl_pasca_td1]').val(bp[0]);
		$('input[id=eswl_pasca_td2]').val(bp[1]);
	  //$('input[id=eswl_tb_bb_cm]').val(height);
	  $('input[id=eswl_pasca_nd]').val(pr);
	  $('input[id=eswl_pasca_rr]').val(rr);
	  //$('input[id=eswl_tb_bb_kg]').val(weight);
	  $('input[id=eswl_pasca_sh]').val(temperature);  
	}
}