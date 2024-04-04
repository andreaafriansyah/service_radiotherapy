var ChkTransfusiDarah = {
	init: function ()
	{
		this.initEvent();

		this.parsingData();

		this.initDatePicker();

		this.initTimePicker();
	},

	initEvent: function ()
	{
	    $(document).off('click', '#btnSimpan').on('click', '#btnSimpan', function ()
	    {
	    	var is_final = $(this).attr('data-final');

	    	ChkTransfusiDarah.saveData(is_final);
	    });

	    $(document).off('click', '#btnBack').on('click', '#btnBack', function ()
	    {
	    	ChkTransfusiDarah.goBack();
	    });
	},

	parsingData: function ()
	{
		if (typeof _MYDATA !== 'undefined')
	    {
        	_MYDATA = _MYDATA.replace(/\r\n|\r|\n/g, '<br />');
	    	var mydata = $.parseJSON(_MYDATA);

	      	$.each(mydata, function (idx, val)
	      	{
      			if (jQuery.isArray(val))
	      		{
	      			$.each(val, function (idx2, val2)
	      			{
	      				$('[name="' + idx + '[]"][value="' + val2 + '"]').prop('checked', true).trigger('change');
	      			});
	      		}
	      		else
	      		{
	          		if (val != '')
	          		{
			            val = val.replace(/<br\s*\/?>/mg, "\n");
			            var obj = $('[name="' + idx + '"]');

			            if (obj.attr('type').toLowerCase() == 'radio')
			              	$('[name="' + idx + '"][value="'+val+'"]').prop('checked', true).trigger('change');
			            else if (obj.attr('type').toLowerCase() == 'checkbox')
			              	$('[name="' + idx + '"][value="'+val+'"]').prop('checked', true).trigger('change');
			            else if (obj.attr('type').toLowerCase() == 'text')
	                        $('[name="' + idx + '"]').attr('value', val).trigger('change');
					    else if (obj.attr('type').toLowerCase() == 'hidden')
					    	$('[name="' + idx + '"]').attr('value', val);
					    else if (obj.attr('type').toLowerCase() == 'textarea')
			              	$('[name="' + idx + '"]').val(val);
			            else if (obj.attr('type').toLowerCase() == 'select')
			              	$('[name="' + idx + '"]').attr("selected", "selected").val(val);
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

	initTimePicker: function ()
	{
		$('.timepicker').timepicker({
	        minuteStep: 1,
	        showMeridian: false
	    });
	},

	goBack: function ()
	{
		window.location.hash = '#m/patient/patient_observation/?pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&mdl=chktransfusidarah-tab&back=true';
		window.location.reload();
	},

	saveData: function (is_final)
	{
		if(document.getElementById('tgl_pengambilan').value==''){
			alert('Tanggal pengambilan belum diisi');
			return false;
		}

		if(document.getElementById('tgl_kadaluarsa').value==''){
			alert('Tanggal kadaluarsa belum diisi');
			return false;
		}

		popConfirm('Dokumen akan diproses, pastikan semua sudah sesuai. Lanjutkan ?', function (confirm)
		{
			if (confirm == 'Yes')
			{
        		var data_form = $("form[id='FormChkTransfusiDarah']").serialize();

				$.ajax({
					url 		: _PATH + '/modules/patient/patient_observation/?cmd=apiInsertChkTransfusiDarah&pid='+_PID+'&regpid='+_REGPID+'&ctdid='+_CTDID+'&is_final='+is_final,
					data 		: data_form,
					type 		: 'post',
					dataType 	: 'JSON',
					async		: false,

					success 	: function (dt)
								{
						    		if (dt.success)
						    		{
						    			$.bigBox({
						    				title : dt.title,
						    				content : dt.msg,
						    				color : "#739E73",
						    				icon : "fa fa-check",
						    				timeout : 5000
						    			});

						    			ChkTransfusiDarah.goBack();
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
	},
};

$(document).ready(function ()
{
	ChkTransfusiDarah.init();

	showText(1, 'reaksi_transfusi_ya', 'reaksi_transfusi_ya_txt');
	showText(1, 'faktor_pembekuan_lain', 'faktor_pembekuan_lain_txt');
	showText(1, 'kondisi_kantong_darah_rusak', 'kondisi_kantong_darah_rusak_txt');
	showText(1, 'darah_transfusi_tidak', 'darah_transfusi_tidak_txt');
});

function SetCHK (nama = '', val = '', mode = 2, idx = 0)
{
	if (mode == 1) // Untuk Object Array
	{
		var mychk = $('[data-name="' + nama + idx + '"][value="' + val + '"]').is(':checked');

		// Reset Dahulu
		$('[data-name="' + nama + idx + '"]').prop('checked', false);

		// Set kemudian
		if (mychk == true) $('[data-name="' + nama + idx + '"][value="' + val + '"]').prop('checked', true);
	}
	else  // Untuk Object Bukan Array
	{
		var mychk = $('[name="' + nama + '"][value="' + val + '"]').is(':checked');

		// Reset Dahulu
		$('[name="' + nama + '"]').prop('checked', false);

		// Set kemudian
		if (mychk == true) $('[name="' + nama + '"][value="' + val + '"]').prop('checked', true);
	}
}

function showText (idx, nama, other_txt, val)
{
	if (idx == 1)
    {
        if ($('[id="' + nama + '"]').is(':checked'))
        {
            $('[id=' + other_txt + ']').removeClass('hidden');
            $('[id=' + other_txt + ']').addClass('radio');
        }
        else
        {
            $('[id=' + other_txt + ']').removeClass('radio');
            $('[id=' + other_txt + ']').addClass('hidden');
        }
    }

    if (idx == 2)
    {
        if ($('[name="' + nama + '"][value="' + val + '"]').is(':checked'))
        {
        	// kondisi_kantong_darah
            $('[id=' + other_txt + ']').removeClass('hidden');
            $('[id=' + other_txt + ']').addClass('radio');
        }
        else
        {
            $('[id=' + other_txt + ']').removeClass('radio');
            $('[id=' + other_txt + ']').addClass('hidden');
        }
    }
}