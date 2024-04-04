var TransferPatients = {
	init: function ()
	{
		this.initEvent();

		this.parsingData();

		this.initDatePicker();

		this.initTimePicker();
	},

	initEvent: function ()
	{
		$(document).off('click', '#SelectTTV').on('click', '#SelectTTV', function ()
	    {
	        var idx = $(this).attr('data-index');

	        $("#myModal").modal({
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=dokumen_new&idx=' + idx + '&regpid=' + _REGPID
	        });
	    });

	    $(document).off('click', '#inputTtv').on('click', '#inputTtv', function ()
	    {
	        insertToPatientVitalSigns($('input[id=tekanan_darah1]'), true);
	    });

	    $(document).off('click', '#AddRow').on('click', '#AddRow', function ()
	    {
	        var type_table  = $(this).attr('data-type');

	        TransferPatients.addItem(type_table, '', '', '');
	    });

	    $(document).off('click', '#DelRow').on('click', '#DelRow', function ()
	    {
	        var type_table  = $(this).attr('data-type');
	        var idx  = $(this).attr('data-index');

	        TransferPatients.removeItem(type_table, idx);
	    });

	    $(document).off('click', '#btnSimpan').on('click', '#btnSimpan', function ()
	    {
	    	TransferPatients.saveData();
	    });

	    $(document).off('click', '#btnBack').on('click', '#btnBack', function ()
	    {
	    	TransferPatients.goBack();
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
				            else if (obj.attr('type').toLowerCase() == 'text')
                    {
                        val = TransferPatients.SpecialCharDecode(val);
				              	$('[name="'+idx+'"]').attr('value', val).trigger('change');
                    }
				            else if (obj.attr('type').toLowerCase() == 'hidden')
				              	$('[name="'+idx+'"]').attr('value', val);
				            else if (obj.attr('type').toLowerCase() == 'textarea')
                    {
                        val = TransferPatients.SpecialCharDecode(val);
				              	$('[name="'+idx+'"]').val(val);
                    }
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

	initTimePicker: function ()
	{
		$('.timepicker').timepicker({
	        minuteStep: 1,
	        showMeridian: false
	    });
	},

	addItem: function (type_table, otpdid, kolom1, kolom2)
	{
		var tblList = document.getElementById("tbl_" + type_table);
        var tblBody = tblList.tBodies[0];
        var lastRow = tblBody.rows.length;
        var row     = tblBody.insertRow(lastRow);

        var newCell         = row.insertCell(0);
        $(newCell).addClass('text-center');
        newCell.innerHTML   = lastRow + 1;

        var newCell         = row.insertCell(1);
        newCell.innerHTML   = '<input type="hidden" myid="check_cara" name="' + type_table + '_id[]" id="' + type_table + '_id[' + lastRow + ']" value="' + otpdid + '" /><label class="input"><input type="text" myid="check_cara" name="' + type_table + '_txt[]" id="' + type_table + '_txt[' + lastRow + ']" value="' + kolom1 + '" /></label>';

        var newCell = row.insertCell(2);

        if (type_table == 'alat_terpasang')
        {
            newCell.innerHTML = '<label class="input"><i class="icon-append fa fa-calendar"></i><input type="text" myid="check_cara" name="tgl_terpasang[]" id="tgl_terpasang[' + lastRow + ']" value="' + kolom2 + '" class="datepicker input-sm" data-dateformat="dd-mm-yy" readonly="" /></label>';
            TransferPatients.initDatePicker();
        }
        else
            newCell.innerHTML = '<label class="input"><input type="text" myid="check_cara" name="jumlah_obat[]" id="jumlah_obat[' + lastRow + ']" value="' + kolom2 + '" /></label>';

        var newCell         = row.insertCell(3);
        newCell.align       = "center";
        newCell.innerHTML   = '<a id="DelRow" class="btn btn-default btn-xs" data-type="' + type_table + '" data-index="' + lastRow + '"><i class="fa fa-times"></i></a>';
	},

	removeItem: function (type_table, idx)
	{
		var tblList = document.getElementById("tbl_" + type_table);
        var tblBody = tblList.tBodies[0];

        tblBody.deleteRow(idx);
        TransferPatients.updateIndex(type_table);
	},

	updateIndex: function (type_table)
	{
		var tblList = document.getElementById("tbl_" + type_table);
        var tblBody = tblList.tBodies[0];
        var id = document.getElementsByName(type_table + '_id[]');

        if (type_table == 'alat_terpasang')
        {
            var kolom1 = document.getElementsByName('alat_terpasang_txt[]');
            var kolom2 = document.getElementsByName('tgl_terpasang[]');
        }
        else
        {
            var kolom1 = document.getElementsByName('obat_cairan_txt[]');
            var kolom2 = document.getElementsByName('jumlah_obat[]');
        }

        for (var i = 0; i < tblBody.rows.length; i++)
        {
            tblBody.rows[i].cells[0].innerHTML = i + 1;
            tblBody.rows[i].cells[1].innerHTML = '<input type="hidden" myid="check_cara" name="' + type_table + '_id[]" id="' + type_table + '_id[' + i + ']" value="' + id[i].value + '" /><label class="input"><input type="text" myid="check_cara" name="' + type_table + '_txt[]" id="' + type_table + '_txt[' + i + ']" value="' + kolom1[i].value + '" /></label>';

            if (type_table == 'alat_terpasang')
            {
                tblBody.rows[i].cells[2].innerHTML = '<label class="input"><i class="icon-append fa fa-calendar"></i><input type="text" myid="check_cara" name="tgl_terpasang[]" id="tgl_terpasang[' + i + ']" value="' + kolom2[i].value + '" class="datepicker input-sm" data-dateformat="dd-mm-yy" readonly="" /></label>';
                TransferPatients.initDatePicker();
            }
            else
                tblBody.rows[i].cells[2].innerHTML = '<label class="input"><input type="text" myid="check_cara" name="jumlah_obat[]" id="jumlah_obat[' + i + ']" value="' + kolom2[i].value + '" /></label>';

            tblBody.rows[i].cells[3].innerHTML = '<a id="DelRow" class="btn btn-default btn-xs" data-type="' + type_table + '" data-index="' + i + '"><i class="fa fa-times"></i></a>';
        }
	},

	goBack: function ()
	{
		window.location.hash = '#m/patient/patient_observation/?pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&mdl=transferpatient-tab&back=true';
		window.location.reload();
	},

  SpecialCharEncode: function (obj)
  {
    $.each(obj, function (k, v)
    {
        var nilai = $(this).val();

        if (nilai != '')
        {
          var str = nilai.replace(/&/g, "&amp;")
                          .replace(/</g, "&lt;")
                          .replace(/>/g, "&gt;")
                          .replace(/"/g, "")
                          .replace(/'/g, "");

          $(this).val(str);
        }
    });
  },

  SpecialCharDecode: function (str)
    {
      var nilai = str.replace("&amp;", '&')
              .replace("&lt;", '<')
              .replace("&gt;", '>')
              .replace("&quot;", '')
              .replace("&#039;", '');

      return nilai;
    },

	saveData: function ()
	{
		popConfirm('Dokumen akan diproses, pastikan semua sudah sesuai. Lanjutkan?', function (confirm)
		{
			if (confirm == 'Yes')
			{
        var form_data = $("form[id='FormTransferPatients']");

        TransferPatients.SpecialCharEncode(form_data);

        var data_form = $(form_data).serialize();

				$.ajax({
					url 		: _PATH + '/modules/patient/patient_observation/?cmd=apiInsertTransferPatients&pid='+_PID+'&regpid='+_REGPID+'&orderid='+_ORDERID,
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

						    			TransferPatients.goBack();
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
	TransferPatients.init();

	showText(1, $('input[name=atas_permintaan]'));
    showText(2, $('input[name=riwayat_alergi]'));
    showText(3, $('input[id=pemeriksaan_lab]'));
    showText(4, $('input[id=pemeriksaan_rad]'));
    showText(5, $('input[id=pemeriksaan_ekg]'));
    showText(6, $('input[id=pemeriksaan_lain]'));
    showText(7, $('input[name=cacat_bawaan]'));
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

function setTTV (idx, bp, pr, rr, temperature, bmi, weight, height)
{
	$('input[id=tekanan_darah' + idx + ']').val(bp);
    $('input[id=tinggi_badan' + idx + ']').val(height);
    $('input[id=nadi' + idx + ']').val(pr);
    $('input[id=pernafasan' + idx + ']').val(rr);
    $('input[id=berat_badan' + idx + ']').val(weight);
    $('input[id=suhu' + idx + ']').val(temperature);
}

function HitungSkor (idx)
{
	var total_skor = 0;

	$('input[mygcs=yes]').each(function ()
    {
    	var index = $(this).attr('data-index');
		var skor = isNaN(parseInt($(this).val())) ? 0 : parseFloat($(this).val());

        skor = index == idx ? skor : 0;
        total_skor = parseInt(total_skor) + parseInt(skor);
    });

    $('#gcs' + idx).val(total_skor);
}
