var RingkasanPulangDead = {
	init: function ()
	{
		this.initEvent();

		this.parsingData();

		this.initDatePicker();

		this.initTimePicker();
	},

	initEvent: function ()
	{
		$(document).off('click', '#SelectDiag').on('click', '#SelectDiag', function ()
	    {
	        var idx = $(this).attr('data-index');

	        $("#myModal").modal({
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_icd_form_insert_select&from=new_dokumen2&idx=' + idx + '&regpid=' + _LAST_REGPID
	        });
	    });

	    $(document).off('click', '#inputICD').on('click', '#inputICD', function ()
	    {
	        insertToPatientIcd($('textarea[id=table_diagnosa1]'), true);
	    });

	    $(document).off('click', '#btnSimpan').on('click', '#btnSimpan', function ()
	    {
	    	RingkasanPulangDead.saveData();
	    });

	    $(document).off('click', '#btnPrint').on('click', '#btnPrint', function ()
	    {
	    	RingkasanPulangDead.printData();
	    });

	    $(document).off('click', '#btnBack').on('click', '#btnBack', function ()
	    {
	    	RingkasanPulangDead.goBack();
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

			            if (idx != 'no_kematian')
						{
				            var obj = $('[name="' + idx + '"]');

				            console.log('idx ' + idx + ' : ' + val);

				            if (obj.attr('type').toLowerCase() == 'radio')
				              	$('[name="' + idx + '"][value="' + val + '"]').prop('checked', true).trigger('change');
				            else if (obj.attr('type').toLowerCase() == 'checkbox')
				              	$('[name="' + idx + '"][value="' + val + '"]').prop('checked', true).trigger('change');
				            else if (obj.attr('type').toLowerCase() == 'text')
		                        $('[name="' + idx + '"]').attr('value', val).trigger('change');
						    else if (obj.attr('type').toLowerCase() == 'hidden')
						    	$('[name="' + idx + '"]').attr('value', val);
						    else if (obj.attr('type').toLowerCase() == 'textarea')
				              	$('[name="' + idx + '"]').val(val);
				            else if (obj.attr('type').toLowerCase() == 'select')
				              	$('[name="' + idx + '"]').attr("selected", "selected").val(val);
				        }
				        else $('[name^="no_urut_kematian"]').attr('value', val);
	          		}
	        	}
	      	});
	    }
	    else
	    {
	    	$('[name^="nama_rs"]').attr('value', 'Edelweiss Hospital');
	    	$('[name^="kode_rs"]').attr('value', _RSCODE);
	    	$('[name^="tempat_document"]').attr('value', _RSCITY);
	    	$('[name^="no_rm"]').attr('value', _NORM);
	    	$('[name^="nama_lengkap"]').attr('value', _NAMA_PASIEN);
	    	$('[name^="nik"]').attr('value', _NIK);
	    	$('[name^="jenis_kelamin"][value="' + _SEX + '"]').prop('checked', true);
	    	$('[name^="tempat_lahir"]').attr('value', _TEMP_LHR);
	    	$('[name^="tgl_lahir"]').attr('value', _TGL_LHR);
	    	$('[name^="agama"]').attr('value', _RELIGION);
	    	$('[name^="jalan_rumah"]').attr('value', _ADDR);
	    	$('[name^="kelurahan_rumah"]').attr('value', _KEL);
	    	$('[name^="kecamatan_rumah"]').attr('value', _KEC);
	    	$('[name^="kota_rumah"]').attr('value', _KAB);
	    	$('[name^="kode_pos_rumah"]').attr('value', _KODE_POS);
	    	$('[name^="telp_rumah"]').attr('value', _TELP);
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
		window.location.hash = '#m/patient/patient_profile/?pid=' + _PID + '&regnum=' + _LAST_REGNUM + '&regpid=' + _LAST_REGPID;
		window.location.reload();
	},

	printData: function ()
	{
		popFullScreen('templates/v5/modules/patient/patient_profile/?cmd=printRingkasanPulangDead&pid=' + _PID + '&regnum='+ _LAST_REGNUM +'&regpid='+ _LAST_REGPID);
	},

	saveData: function ()
	{
		popConfirm('Dokumen akan diproses, pastikan semua sudah sesuai. Lanjutkan ?', function (confirm)
		{
			if (confirm == 'Yes')
			{
        		var data_form = $("form[id='FormRingkasanPulangDead']").serialize();

				$.ajax({
					url 		: _PATH + '/modules/patient/patient_profile/?cmd=apiInsertRingkasanPulangDead&pid=' + _PID + '&regpid=' + _LAST_REGPID,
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

						    			RingkasanPulangDead.goBack();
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
	RingkasanPulangDead.init();

	NextPage(1);

	// Page 1
    showText(1, 'dead_place1_5', 'dead_place1');
    showText(1, 'status_jenazah1_2', 'status_jenazah1');
    showText(2, 'dasar_diagnosis1', 'dasar_diagnosis_lain_txt1', $('#dasar_diagnosis_lain1').val());

	// Page 2
    showText(1, 'dead_place2_5', 'dead_place2');
    showText(1, 'status_jenazah2_2', 'status_jenazah2');
    showText(2, 'dasar_diagnosis2', 'dasar_diagnosis_lain_txt2', $('#dasar_diagnosis_lain2').val());
});

function NextPage (idx)
{
    $('li[myid^=li_page]').attr('class', '');
    $('[myid=li_page_' + idx + ']').attr('class', 'active');
    $('fieldset[id^=dokumen_page]').hide();
    $('#dokumen_page_' + idx).show();
}

function showText (idx, nama, other_name, val = '')
{
	if (idx == 1)
    {
        if ($('[id="' + nama + '"]').is(':checked'))
        {
            $('[data-name="' + other_name + '"]').removeClass('hidden');
            $('[data-name="' + other_name + '"]').addClass('');
        }
        else
        {
            $('[data-name="' + other_name + '"]').removeClass('');
            $('[data-name="' + other_name + '"]').addClass('hidden');
        }
    }

    if (idx == 2)
    {
        if ($('[name="' + nama + '[]"][value="' + val + '"]').is(':checked'))
        {
            $('[id=' + other_name + ']').removeClass('hidden');
            $('[id=' + other_name + ']').addClass('');
        }
        else
        {
            $('[id=' + other_name + ']').removeClass('');
            $('[id=' + other_name + ']').addClass('hidden');
        }
    }
}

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

function GantiGede (other_name)
{
    var change_nama = $('[id="' + other_name + '"]').val().toUpperCase();

    $('[id="' + other_name + '"]').val(change_nama);
}

function setDiag2 (idx, utama, tambahan)
{
    var diagold = $.trim($('textarea[id=table_diagnosa' + idx + ']').val()),
        enterdata = diagold ? '\n' : '';

    txt_utama = diagold + enterdata + utama;
    $('textarea[id=table_diagnosa' + idx + '').val(txt_utama);
}

function insertICDtoDoc (idx, nama, id, is_utama)
{
    var diagold = $.trim($('textarea[id=table_diagnosa' + idx + ']').val()),
    	msg = is_utama == 't' ? 'Utama' : 'Tambahan',
    	nama_diagnosa = msg + ' : ' + nama;
    	lineEnter = '';

    if (diagold != '') lineEnter = "\n";

    if (!diagold.includes(nama_diagnosa))
        $('textarea[id=table_diagnosa' + idx + ']').val(diagold + lineEnter + nama_diagnosa);
    else
    {
        $.bigBox({
            title : "Diagnosa",
            content : "Sudah ada diagnosa yang sama di list",
            color : "#E43C3A",
            icon : "fa fa-warning shake animated",
            timeout : 3000
        });

        return false;
    }
}
