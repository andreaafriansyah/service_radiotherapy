//drawBreadCrumb(["Patient", "Medication Chart"]);

var MedicationChart = {

    myobj: null,

    action_reject: function () {
        $('#menolak').toggle();
        $('.alasan').toggle();
    },

    ttd_pentablet: function (x) {
        MedicationChart.PopupCenter('index.php?mod=ranap_pengkajian_noheader&cmd=ttd_pentablet&jenis=' + x + '', 'pop', 800, 400);
    },
    PopupCenter: function (url, title, w, h) {
        var dualScreenLeft = window.screenLeft != undefined ? window.screenLeft : screen.left;
        var dualScreenTop = window.screenTop != undefined ? window.screenTop : screen.top;
        var width = window.innerWidth ? window.innerWidth : document.documentElement.clientWidth ? document.documentElement.clientWidth : screen.width;
        var height = window.innerHeight ? window.innerHeight : document.documentElement.clientHeight ? document.documentElement.clientHeight : screen.height;
        var left = ((width / 2) - (w / 2)) + dualScreenLeft + 100;
        var top = ((height / 2) - (h / 2)) + dualScreenTop + 100;

        var newWindow = window.open(url, title, 'scrollbars=yes, width=' + w + ', height=' + h + ', top=' + top + ', left=' + left);

        if (window.focus) {
            newWindow.focus();
        }
    },

    tampil_ttd: function (x, y) {
        console.log("AWOOOGA");
        $("#pt" + x).val(y);
        $("#image_ttd_" + x).css("display", "");
        $("#image_ttd_" + x).attr("src", "" + y + "");
        $("#back_img_" + x).css("display", "none");
    },

    getDispense: function (regpid, tgl, jam, kode_brg, kode_trans) {
        if (typeof kode_brg == 'undefined') {
            alert('Medication Stopped');
            return;
        }
        $.ajax({
            url: _PATH + '/modules/patient/patient_medication/medication_chart_new/',
            data: { cmd: 'apiGetDispense', regpid: regpid, tgl: tgl, jam: jam, kode_brg: kode_brg, kode_trans: kode_trans, JWT: _JWT, mytime: new Date().getTime() },
            type: 'GET', // typena bisana GET uy ga bisa POST
            dataType: 'JSON',

            beforeSend: function () {
                MedicationChart.openModalLoading(tplModalLoading);
            },

            complete: function () {
                MedicationChart.closeModalLoading();
            },

            error: function (req, stat, err) {
                alert('Something wrong while retrieving data');
                return false;
            },

            success: function (data, text) {
                // expired JWT
                if (data.status == 'expired') {
                    getToken(_JWT, 'MedicationChart', 'getDispense', { type: type, param: param });
                    return false;
                }
                else {
                    if (typeof data.createby !== 'undefined') {
                        alert('Obat sudah diberikan!');
                        $('#jml').val(data.qty);
                        if (data.ttd_petugas != '') {
                            $('#ptmed_chart1').val(data.ttd_petugas);
                            $('#image_ttd_med_chart1').attr('src', data.ttd_petugas);
                            $('#image_ttd_med_chart1').show();
                        }
                        if (data.ttd_pasienkel != '') {
                            $('#ptmed_chart2').val(data.ttd_pasienkel);
                            $('#image_ttd_med_chart2').attr('src', data.ttd_pasienkel);
                            $('#image_ttd_med_chart2').show();
                        }
                        $('#mynotes').html('Realisasi Waktu: ' + data.modify_time + '<br>Create By: ' + data.createby + ' , ' + data.create_time + '<br>Modify By: ' + data.modifyby + ' , ' + data.modify_time);
                        if (data.is_reject == 't') {
                            $('#is_reject').prop('checked', true);
                            $('#menolak').attr('style', 'display:none');
                            $('.alasan').attr('style', 'display:');
                            $('#alasan').val(data.alasan);
                        }
                        else {
                        }

                        if (data.allow_update == 't') {
                            $("#jamku").val('(auto)');
                            $("#currtime").html('(current : ' + data.realisasi + ' )');
                        } else {
                            $("#jamku").val(data.realisasi);
                            $("#currtime").html('');
                        }

                    }
                    else {
                        $("#currtime").html('');
                        if (data.allow_update == 't') {
                            $('#btnSave').attr('style', 'display:');
                            $("#jamku").val('(auto)');
                        } else {
                            $('#btnSave').attr('style', 'display:none');
                            $("#jamku").val('');
                            $("#jml").val(0);
                        }

                    }

                    $("#myModal").modal();
                }
            },

            async: false,
            cache: false
        });

    },

    saveDispense: function () {
        var myparam = $('#myfrmsave').serialize();
        $.ajax({
            url: _PATH + '/modules/patient/patient_medication/medication_chart_new/',
            data: { cmd: 'apiSaveDispense', myparam, JWT: _JWT },
            type: 'POST', // typena bisana GET uy ga bisa POST
            dataType: 'JSON',

            beforeSend: function () {
                MedicationChart.openModalLoading(tplModalLoading);
            },

            complete: function () {
                MedicationChart.closeModalLoading();
            },

            error: function (req, stat, err) {
                alert('Something wrong while retrieving data');
                return false;
            },

            success: function (data, text) {
                // expired JWT
                if (data.status == 'expired') {
                    getToken(_JWT, 'MedicationChart', 'saveDispense', { myparam });
                    return false;
                }
                else {
                    var o = MedicationChart.myobj;
                    MedicationChart.closeModalLoading();
                    if (data.status == 'ok') {
                        $(o).attr('style', 'background-color: green');
                    } else if (data.status == 'reject') {
                        $(o).attr('style', 'background-color: red');
                    }

                }
            },

            async: false,
            cache: false
        });

    },

    saveNote: function () {

        $.ajax({
            url: _PATH + '/modules/patient/patient_medication/medication_chart_new/',
            data: { cmd: 'apiSaveNote', regpid: _REGPID, kode_brg: $('#obat').attr('value_id'), nama_obat: $('#obat').val(), JWT: _JWT },
            type: 'POST', // typena bisana GET uy ga bisa POST
            dataType: 'JSON',

            beforeSend: function () {
                MedicationChart.openModalLoading(tplModalLoading);
            },

            complete: function () {
                MedicationChart.closeModalLoading();
            },

            error: function (req, stat, err) {
                alert('Something wrong while retrieving data');
                return false;
            },

            success: function (data, text) {
                if (data.status == 'ok') {
                    $('#pat_notes').append('<div mydelid="' + data.myid + '"><i><b>' + $('#obat').val() + '</b></i> &nbsp; <i class="fa fa-trash" myid="' + data.myid + '"></i><br/></div>');
                }
            },

            async: false,
            cache: false
        });
        //alert('done');
        $('#obat').val('');
        //reinit event
        $('.fa-trash').off('click').on('click', function () {
            if (confirm('Delete note?')) {
                MedicationChart.delNote($(this).attr('myid'));
            }
        });

        return;

    },

    delNote: function (myid) {

        $.ajax({
            url: _PATH + '/modules/patient/patient_medication/medication_chart_new/',
            data: { cmd: 'apiDelNote', regpid: _REGPID, cposid: myid, JWT: _JWT },
            type: 'POST', // typena bisana GET uy ga bisa POST
            dataType: 'JSON',

            beforeSend: function () {
                MedicationChart.openModalLoading(tplModalLoading);
            },

            complete: function () {
                MedicationChart.closeModalLoading();
            },

            error: function (req, stat, err) {
                alert('Something wrong while retrieving data');
                return false;
            },

            success: function (data, text) {
                if (data.status == 'ok') {
                    $('[mydelid="' + myid + '"]').remove();
                }
            },

            async: false,
            cache: false
        });

        return;

    },


    init: function () {
        $('[act="yes"]').click(function () {
            $("#tanggalku").val($(this).attr('tgl'));
            $("#jamku0").val($(this).attr('jam'));
            $("#kode_brg").val($(this).attr('kode_brg'));
            $("#kode_trans").val($(this).attr('kode_trans'));
            $("#jml").val($(this).html());
            $("#regpid").val(_REGPID);
            //reset
            $('#is_reject').prop('checked', false);
            $('#menolak').attr('style', 'display:');
            $('.alasan').attr('style', 'display:none');
            $('#mynotes').html('');

            MedicationChart.myobj = this;
            MedicationChart.getDispense(_REGPID, $(this).attr('tgl'), $(this).attr('jam'), $(this).attr('kode_brg'), $(this).attr('kode_trans'));
            //alert($(this).attr('tgl'));
        });

        $('#btnSave').off('click').on('click', function () {
            $("#myModal").modal('hide');
            //console.log($('#myfrmsave').serialize());
            //console.log(MedicationChart.myobj);
            MedicationChart.saveDispense();
        });

        $('#btnNote').off('click').on('click', function () {
            if (confirm('Add Item?'))
                MedicationChart.saveNote();
        });

        $('#obat').autocomplete({
            autoFocus: true,
            minLength: 3,
            appendTo: '#div_obat',
            source: function (req, res) {
                $.ajax({
                    url: _PATH + '/modules/inventory',
                    data: { cmd: 'apiGetItemName', kel_brg: 'resep', nama_kode: req.term, JWT: _JWT },
                    dataType: 'JSON',
                    success: function (data) {
                        res(data);
                    }
                });
            },
            select: function (ev, ui) {
                ev.preventDefault();
                $(this).val(ui.item.value);
                $(this).attr('value_id', ui.item.id);
                console.log('selected: ' + $(this).attr('value_id'));
                $(this).removeClass("ui-autocomplete-loading");
            }
        });

        $('.fa-trash').off('click').on('click', function () {
            if (confirm('Delete note?')) {
                MedicationChart.delNote($(this).attr('myid'));
            }
        });

        $('#myfilter').off('change').on('change', function (val) {
            $('.dokter').hide();
            $('.tgl00').hide();
            $('.tgl01').hide();

            if (($('#myfilter').val() == 'All') || ($('#myfilter').val() == 'outstanding')) {
                location.href = '?mod=v5_only#m/patient/patient_medication/medication_chart_new/?pid=' + _PID + '&regpid=' + _REGPID + '&mode=' + $('#myfilter').val() + '&';
            }
            else if ($('#myfilter').val() == 'dokter') {
                $('.dokter').show();
            }
            else if ($('#myfilter').val() == 'bydate') {
                $('.tgl0').show();
                $('.tgl00').show();
                $('.tgl01').show();
            }
            else if ($('#myfilter').val() == 'bydate0') {
                $('.tgl0').show();
                $('.tgl00').show();
            }
            else if ($('#myfilter').val() == 'bydate1') {
                $('.tgl0').show();
                $('.tgl01').show();
            }
            else {

                //console.log('ini0:' + $('#myfilter').val());
            }
        });

        $('#filter_dokter').off('click').on('click', function () {
            location.href = '?mod=v5_only#m/patient/patient_medication/medication_chart_new/?pid=' + _PID + '&regpid=' + _REGPID + '&mode=' + $('#myfilter').val() + '&filter=' + $('#val_dokter').val() + '&';
        });

        $('#filter_tanggal').off('click').on('click', function () {
            location.href = '?mod=v5_only#m/patient/patient_medication/medication_chart_new/?pid=' + _PID + '&regpid=' + _REGPID + '&mode=' + $('#myfilter').val() + '&tgl0=' + $('#tgl0').val() + '&tgl1=' + $('#tgl1').val() + '&';
        });

        //show hide
        if ($('#myfilter').val() == 'dokter') {
            $('.dokter').show();
        }
        else if ($('#myfilter').val() == 'bydate') {
            $('.tgl0').show();
            $('.tgl00').show();
            $('.tgl01').show();
        }
        else if ($('#myfilter').val() == 'bydate0') {
            $('.tgl00').show();
            $('.tgl0').show();
        }
        else if ($('#myfilter').val() == 'bydate1') {
            $('.tgl0').show();
            $('.tgl01').show();
        }

        $('#tgl0').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            /**      
                  onSelect : function(selectedDate) {
                    if ( Date.parse(selectedDate) <= Date.now() ) {
                      alert('Tanggal harus lebih besar dari sekarang');
                      $(this).val('');
                    }
                  }        
            **/

        });

        $('#tgl1').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
        });

    },

    isNumber: function (evt) {
        evt = (evt) ? evt : window.event;
        var charCode = (evt.which) ? evt.which : evt.keyCode;
        if (((charCode > 31 && charCode < 48) || charCode > 57) && charCode != ':'.charCodeAt(0)) {
            return false;
        }
        return true;
    },


    openModalLoading: function (tpl) {
        if (tpl) {
            tpl = eval(tpl);

            // set modal content dari template
            $('#myModalLoading').find('.modal-content').html(tpl.innerHTML.trim());

            // setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
            // setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
            $('#myModalLoading').modal({ backdrop: 'static', keyboard: false });

            // show modal
            $('#myModalLoading').modal('show');
        }
        else {
            alert('Template cannot be null');
            return false;
        }
    },

    closeModalLoading: function () {
        setTimeout(function () {
            $('#myModalLoading').modal('hide');
            $("body.modal-open").removeAttr("style");
            $("body").removeClass("modal-open");
        }, 333);

        // init tooltip
        //$('[rel=tooltip]').tooltip();
    }


};

$(document).ready(function () {
    MedicationChart.init();
    //hilangin yg ga perlu
    $('#left-panel').toggle();
    $('.page-footer').toggle();
    $('#shortcut').attr('display:none');
    $("body").removeClass("fixed-header");
    $("body").removeClass("fixed-navigation");
    $("body").removeClass("fixed-ribbon");
    //freeze
    //$('#tblNotBill').CongelarFilaColumna({Columnas:2});

});

