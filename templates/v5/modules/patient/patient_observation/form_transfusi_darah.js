var TransfusiDarah = {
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
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_icd_form_insert_select&from=new_dokumen2&idx=' + idx + '&regpid=' + _REGPID
	        });
	    });

	    $(document).off('click', '#inputICD').on('click', '#inputICD', function ()
	    {
	        insertToPatientIcd($('textarea[id=diagnosa]'), true);
	    });

	    $(document).off('click', '#SelectTTV').on('click', '#SelectTTV', function ()
	    {
	    	var idx = $(this).attr('data-index');

	        $("#myModal").modal({
	            remote: _PATH + '/modules/patient/?cmd=apiGetTpl&filename=patient_vital_sign_form&from=dokumen_new&is_gabung=t&idx=' + idx + '&regpid=' + _REGPID
	        });
	    });

	    $(document).off('click', '#inputTtv').on('click', '#inputTtv', function ()
	    {
	        insertToPatientVitalSigns($('input[id="td[]"]').eq(0), true);
	    });

	    $(document).off('click', '#AddRow').on('click', '#AddRow', function ()
	    {
	        var type_table  = $(this).attr('data-type');

	        TransfusiDarah.addItem(type_table, '', '', '', '', '', '', '', '', '', '', '');
	    });

	    $(document).off('click', '#DelRow').on('click', '#DelRow', function ()
	    {
	        var type_table  = $(this).attr('data-type');
	        var idx  = $(this).attr('data-index');

	        TransfusiDarah.removeItem(type_table, idx);
	    });

	    $(document).off('click', '#btnSimpan').on('click', '#btnSimpan', function ()
	    {
	    	var is_final = $(this).attr('data-final');

	    	TransfusiDarah.saveData(is_final);
	    });

	    $(document).off('click', '#btnBack').on('click', '#btnBack', function ()
	    {
	    	TransfusiDarah.goBack();
	    });

		$(document).off("click", "#CreateTTD").on("click", "#CreateTTD", function () {
        	var id = $(this).attr("data-id");

        	ttd_paraf(id);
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
            $('.datepicker, [id^=tgl_monitoring]').each(function()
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
		$('.timepicker, [id^=jam_monitoring]').timepicker({
	        minuteStep: 1,
	        showMeridian: false
	    });
	},

	addItem: function (type_table, mtddid, tgl_monitoring, jam_monitoring, no_kantong_darah, td, nadi, suhu, rr, lokasi_insersi, reaksi_alergi, petugas, tes)
	{

		
		var tblList = document.getElementById("tbl_" + type_table);
        var tblBody = tblList.tBodies[0];
        var lastRow = tblBody.rows.length;
        var row     = tblBody.insertRow(lastRow);

        var newCell         	= row.insertCell(0);
        	newCell.innerHTML   = '<label class="input"><i class="icon-append fa fa-calendar"></i><input type="text" name="tgl_monitoring[]" id="tgl_monitoring[' + lastRow + ']" value="' + tgl_monitoring + '" data-dateformat="dd-mm-yy" readonly="" /></label>';
        TransfusiDarah.initDatePicker();

        var newCell         	= row.insertCell(1);
        	newCell.innerHTML   = '<label class="input"><i class="icon-append fa fa-clock-o"></i><input type="text" name="jam_monitoring[]" id="jam_monitoring[' + lastRow + ']" value="' + jam_monitoring + '" readonly="" /></label>';
        TransfusiDarah.initTimePicker();

        var newCell         	= row.insertCell(2);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="no_kantong_darah[]" id="no_kantong_darah[]" value="' + no_kantong_darah + '" /></label><input type="hidden" name="mtddid[]" id="mtddid[]" value="' + mtddid + '" /></label>';

        var newCell         	= row.insertCell(3);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="td[]" id="td[]" value="' + td + '" /></label>';

        var newCell         	= row.insertCell(4);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="nadi[]" id="nadi[]" value="' + nadi + '" /></label>';

        var newCell         	= row.insertCell(5);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="suhu[]" id="suhu[]" value="' + suhu + '" /></label>';

        var newCell         	= row.insertCell(6);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="rr[]" id="rr[]" value="' + rr + '" /></label>';

        var newCell         	= row.insertCell(7);
        	newCell.innerHTML	= '<label class="input"><input type="text" name="lokasi_insersi[]" id="lokasi_insersi[]" value="' + lokasi_insersi + '" /></label>';

        var newCell         	= row.insertCell(8);
        	newCell.innerHTML	= '<label class="checkbox"><input type="checkbox" name="reaksi_alergi[]" id="reaksi_alergi[]" data-name="reaksi_alergi' + lastRow + '" data-id="reaksi_alergi_0[]" onchange="TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + lastRow + ');" value="Tidak Ada" /><i style="margin-left: 10px;"></i></label>';

        var newCell         	= row.insertCell(9);
        	newCell.innerHTML	= '<label class="checkbox"><input type="checkbox" name="reaksi_alergi[]" id="reaksi_alergi[]" data-name="reaksi_alergi' + lastRow + '" data-id="reaksi_alergi_1[]" onchange="TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + lastRow + ');" value="Kategori I" /><i style="margin-left: 20px;"></i></label>';

        var newCell         	= row.insertCell(10);
        	newCell.innerHTML	= '<label class="checkbox"><input type="checkbox" name="reaksi_alergi[]" id="reaksi_alergi[]" data-name="reaksi_alergi' + lastRow + '" data-id="reaksi_alergi_2[]" onchange="TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + lastRow + ');" value="Kategori II" /><i style="margin-left: 20px;"></i></label>';

        var newCell         	= row.insertCell(11);
        	newCell.innerHTML	= '<label class="checkbox"><input type="checkbox" name="reaksi_alergi[]" id="reaksi_alergi[]" data-name="reaksi_alergi' + lastRow + '" data-id="reaksi_alergi_3[]" onchange="TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + lastRow + ');" value="Kategori III" /><i style="margin-left: 20px;"></i></label>';

		$('[data-name="reaksi_alergi' + lastRow + '"][value="' + reaksi_alergi + '"]').prop('checked', true).trigger('change');

        var newCell         	= row.insertCell(12);
        	newCell.innerHTML	= '<label class="label" id="back_img_nurse_'+lastRow+'" style="width: 100px; height: 100px;">paraf</label> <br><img id="image_paraf_nurse_'+lastRow+'" src="" style="display: none; width: 100px; height: 100px;"><input myid="check_cara" type="hidden" name="paraf_nurse" id="paraf_nurse_'+lastRow+'" data-name="paraf" data-id="nurse"><label class="select"><select type="select" name="petugas[]" id="petugas[]"><option></option></select><i></i></label><div class="no-print" style="text-align:center;"><a id="CreateTTD" class="btn btn-default btn-sm ml-40" data-id="nurse_'+lastRow+'"><i class="fa fa-edit"></i>TTD PENTABLET</a></div>';

		$('[name="petugas[]"]').eq(lastRow).append(_OPT_NURSE);
		$('[name="petugas[]"]').eq(lastRow).attr("selected", "selected").val(petugas);

        var newCell         	= row.insertCell(13);
        	newCell.align       = "center";
        	newCell.innerHTML   = '<a id="DelRow" class="btn btn-default btn-xs" data-type="' + type_table + '" data-index="' + lastRow + '"><i class="fa fa-times"></i></a>&nbsp;<a id="SelectTTV" class="btn btn-default btn-sm" data-index="' + lastRow + '"><i class="fa fa-edit"></i>Pilih TTV</a>';
	},

	removeItem: function (type_table, idx)
	{
		var tblList = document.getElementById("tbl_" + type_table);
        var tblBody = tblList.tBodies[0];

        tblBody.deleteRow(idx);
        TransfusiDarah.updateIndex(type_table);
	},

	updateIndex: function (type_table)
	{
		var tblList	= document.getElementById("tbl_" + type_table);
        var tblBody	= tblList.tBodies[0];

        for (var i = 0; i < tblBody.rows.length; i++)
        {
        	// Update Cell 8
        	$('[data-id="reaksi_alergi_0[]"]').eq(i).attr('data-name', 'reaksi_alergi' + i);
        	$('[data-id="reaksi_alergi_0[]"]').eq(i).attr('onchange', 'TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + i + ');');

        	// Update Cell 9
        	$('[data-id="reaksi_alergi_1[]"]').eq(i).attr('data-name', 'reaksi_alergi' + i);
        	$('[data-id="reaksi_alergi_1[]"]').eq(i).attr('onchange', 'TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + i + ');');

        	// Update Cell 10
        	$('[data-id="reaksi_alergi_2[]"]').eq(i).attr('data-name', 'reaksi_alergi' + i);
        	$('[data-id="reaksi_alergi_2[]"]').eq(i).attr('onchange', 'TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + i + ');');

        	// Update Cell 11
        	$('[data-id="reaksi_alergi_3[]"]').eq(i).attr('data-name', 'reaksi_alergi' + i);
        	$('[data-id="reaksi_alergi_3[]"]').eq(i).attr('onchange', 'TransfusiDarah.SetCHK(1, \'reaksi_alergi\', this.value, ' + i + ');');


        	var reaksi_alergi 	= $('[data-name="reaksi_alergi' + i + '"]:checked').val();
        	var petugas			= $('[name="petugas[]"]').eq(i).val();

        	$('[data-name="reaksi_alergi' + i + '"][value="' + reaksi_alergi + '"]').prop('checked', true).trigger('change');

            $('[name="petugas[]"]').eq(i).attr("selected", "selected").val(petugas);

            tblBody.rows[i].cells[13].innerHTML = '<a id="DelRow" class="btn btn-default btn-xs" data-type="' + type_table + '" data-index="' + i + '"><i class="fa fa-times"></i></a>&nbsp;<a id="SelectTTV" class="btn btn-default btn-sm" data-index="' + i + '"><i class="fa fa-edit"></i>Pilih TTV</a>';
        }
	},

	goBack: function ()
	{
		window.location.hash = '#m/patient/patient_observation/?pid='+_PID+'&regnum='+_REGNUM+'&regpid='+_REGPID+'&mdl=transfusidarah-tab&back=true';
		window.location.reload();
	},

	saveData: function (is_final)
	{
		popConfirm('Dokumen akan diproses, pastikan semua sudah sesuai. Lanjutkan ?', function (confirm)
		{
			if (confirm == 'Yes')
			{
        		var data_form = $("form[id='FormTransfusiDarah']").serialize();

				$.ajax({
					url 		: _PATH + '/modules/patient/patient_observation/?cmd=apiInsertTransfusiDarah&pid='+_PID+'&regpid='+_REGPID+'&mtdid='+_MTDID+'&is_final='+is_final,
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

						    			TransfusiDarah.goBack();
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

	SetCHK: function (mode = 2, nama = '', val = '', idx = 0)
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
	},

	showText: function (obj, idx)
	{
		if (idx == 1)
	    {
	        if ($(obj).is(':checked'))
	        {
	            $('[id=tindakan_transfusi_txt]').removeClass('hidden');
	            $('[id=tindakan_transfusi_txt]').addClass('radio');
	        }
	        else
	        {
	            $('[id=tindakan_transfusi_txt]').removeClass('radio');
	            $('[id=tindakan_transfusi_txt]').addClass('hidden');
	        }
	    }
	}
};

$(document).ready(function ()
{
	TransfusiDarah.init();

	TransfusiDarah.showText($('input[id=tindakan_transfusi_lain]'), 1);
});

function setDiag2 (idx, utama, tambahan)
{
    var diagold = $.trim($('textarea[id=diagnosa]').val()),
        enterdata = diagold ? '\n' : '';

    txt_utama = diagold + enterdata + utama;
    $('textarea[id=diagnosa').val(txt_utama);
}

function insertICDtoDoc (idx, nama, id, is_utama)
{
    var diagold = $.trim($('textarea[id=diagnosa]').val()),
    	msg = is_utama == 't' ? 'Utama' : 'Tambahan',
    	nama_diagnosa = msg + ' : ' + nama;
    	lineEnter = '';

    if (diagold != '') lineEnter = "\n";

    if (!diagold.includes(nama_diagnosa))
        $('textarea[id=diagnosa]').val(diagold + lineEnter + nama_diagnosa);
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

  function ttd_paraf(id) {
    var pid = "{PID}";
    var regpid = "{REGPID}";

    PopupCenter(
      "index.php?mod=ttd_pentablet_2&cmd=ttd_pentablet_2&jenis=" +
        id +
        "&pid=" +
        pid +
        "&regpid=" +
        regpid,
      "pop",
      800,
      400
    );
  }

  function tampil_ttd_2(x, y) {
    $("#back_img_" + x).text("");
    $("#back_img_" + x).css("display", y ? "none" : "");
    $("#paraf_" + x).val(y);
    $("#image_paraf_" + x).css("display", y ? "" : "none");
    $("#image_paraf_" + x).attr("src", "" + y + "");
  }

  function SetTTD() {
    $('input[data-name="paraf"]').each(function () {
      var id = $(this).attr("data-id");
      var ttd = $(this).val();
      var def = "paraf";
      if (ttd == "") {
        $("#back_img_" + id).text(def);
        $("#back_img_" + id).css({
          display: "",
          "font-style": "italic",
          width: 200,
          height: 100,
          "text-align": "center",
        });
        $("#image_paraf_" + id).css("display", "none");
      } else {
        $("#back_img_" + id).text("");
        $("#back_img_" + id).css("display", "none");
        $("#image_paraf_" + id).css("display", "");
        $("#image_paraf_" + id).attr("src", "" + ttd + "");
      }
    });
  }

    function PopupCenter(url, title, w, h) {
    var dualScreenLeft =
      window.screenLeft != undefined ? window.screenLeft : screen.left;
    var dualScreenTop =
      window.screenTop != undefined ? window.screenTop : screen.top;
    var width = window.innerWidth
      ? window.innerWidth
      : document.documentElement.clientWidth
      ? document.documentElement.clientWidth
      : screen.width;
    var height = window.innerHeight
      ? window.innerHeight
      : document.documentElement.clientHeight
      ? document.documentElement.clientHeight
      : screen.height;
    var left = width / 2 - w / 2 + dualScreenLeft + 100;
    var top = height / 2 - h / 2 + dualScreenTop + 100;

    var newWindow = window.open(
      url,
      title,
      "scrollbars=yes, width=" +
        w +
        ", height=" +
        h +
        ", top=" +
        top +
        ", left=" +
        left
    );

    if (window.focus) newWindow.focus();
  }

function setTTV (idx, bp, pr, rr, temperature, bmi, weight, height)
{
	document.getElementsByName('td[]')[idx].value = bp;
	document.getElementsByName('nadi[]')[idx].value = pr;
	document.getElementsByName('suhu[]')[idx].value = temperature;
	document.getElementsByName('rr[]')[idx].value = rr;
}
