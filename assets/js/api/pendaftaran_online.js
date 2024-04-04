$(function(){
    $('#act_pendaftaran_v2').click(function(){
        clear_header();
        clear_form();
        $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_act_pendaftaran_v2').submit(function(e){
        e.preventDefault();
        var value = $('#act_pendaftaran_v2').html();
        var cmd = $('#act_pendaftaran_v2').val();
        var no_rm = $('#form_act_pendaftaran_v2 input[name="no_rm"]').val();
        var dsid = $('#form_act_pendaftaran_v2 input[name="dsid"]').val();
        var tgl = $('#form_act_pendaftaran_v2 input[name="tgl"]').val();
        var time = $('#form_act_pendaftaran_v2 input[name="time"]').val();
        var debitur_id = $('#form_act_pendaftaran_v2 input[name="debitur_id"]').val();
        var request_type = "POST";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'no_rm': no_rm,
            'dsid': dsid,
            'tgl': tgl,
            'time': time,
            'debitur_id': debitur_id,
            'return_type': return_type,
        };

        param_body = clean_param(param_body);
        
        if(request_type == 'GET') {
            url += set_parameter_get(param_body);
        } else {
            parameter_body = set_parameter_post(param_body);
        }

        var secret_key = get_secret_key('admedika', 'admedika');
        var param_header = {
            'Authorization': 'Basic '+secret_key
        };
        var display_param_header = {
            'Authorization': 'Basic ******** (hubungi administrator)'
        };

        var parameter_header = set_parameter_header(param_header);            
        var display_header = set_parameter_header_display(display_param_header);

        if(debitur_id == 6) {
            var asuransi_id = prompt("Asuransi ID", "");
            if(asuransi_id) {
                param_body['asuransi_id'] = asuransi_id;
                if(request_type == 'GET') {
                    url += set_parameter_get(param_body);
                } else {
                    parameter_body = set_parameter_post(param_body);
                }
            } else {
                alert('Asuransi ID harus di isi');
                return false;
            }
        }

        if(no_rm !== "") {
            if(dsid !== "") {
                if(tgl !== "") {
                    if(time !== "") {
                        if(debitur_id !== "") {
                            var yes = confirm("Pasien akan diregistrasikan, Lanjutkan?");

                            if(yes) {
                                set_display(url, request_type, return_type, parameter_body, display_header);

                                $.ajax({
                                    url: url,
                                    data: parameter_body,
                                    type: request_type,
                                    beforeSend: function(api) {
                                        $("#act_pendaftaran_v2").html('loading ...');
                                        parameter_header.forEach(value => {
                                            api.setRequestHeader(value[0], value[1]);
                                        });
                                    },
                                    complete: function() {
                                        $("#act_pendaftaran_v2").html(value);
                                    },
                                    success: function(result) {
                                        if(return_type == 'xml') {
                                            var result = format_xml(result.documentElement.outerHTML);
                                            $('#hasil').html(result);
                                        } else {
                                            var result = JSON.parse(result);
                                            var html = "<pre>" + JSON.stringify(result, null, 2) + "</pre>";
                                            $('#hasil').html(html);
                                        }
                                    }
                                });
                            }
                        } else {
                            clear_form();
    
                            $('.message_debitur_id').html("* mohon isi debitur id");
                            $('.message_debitur_id').addClass('red');
                            $('#form_act_pendaftaran_v2 input[name="debitur_id"]').addClass('red');
                            $('#form_act_pendaftaran_v2 input[name="debitur_id"]').focus();
                            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
                            $('#get_act_pendaftaran_v2').attr('disabled', true);
                            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
                        }
                    } else {
                        clear_form();
    
                        $('.message_time').html("* mohon isi waktu datang");
                        $('.message_time').addClass('red');
                        $('#form_act_pendaftaran_v2 input[name="time"]').addClass('red');
                        $('#form_act_pendaftaran_v2 input[name="time"]').focus();
                        $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
                        $('#get_act_pendaftaran_v2').attr('disabled', true);
                        $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
                    }
                } else {
                    clear_form();
    
                    $('.message_tgl').html("* mohon isi tanggal datang");
                    $('.message_tgl').addClass('red');
                    $('#form_act_pendaftaran_v2 input[name="tgl"]').addClass('red');
                    $('#form_act_pendaftaran_v2 input[name="tgl"]').focus();
                    $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
                    $('#get_act_pendaftaran_v2').attr('disabled', true);
                    $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
                }
            } else {
                clear_form();

                $('.message_dsid').html("* mohon isi dsid");
                $('.message_dsid').addClass('red');
                $('#form_act_pendaftaran_v2 input[name="dsid"]').addClass('red');
                $('#form_act_pendaftaran_v2 input[name="dsid"]').focus();
                $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
                $('#get_act_pendaftaran_v2').attr('disabled', true);
                $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
            }
        } else {
            clear_form();

            $('.message_pid').html("* mohon isi no rm");
            $('.message_pid').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="no_rm"]').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="no_rm"]').focus();
            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
            $('#get_act_pendaftaran_v2').attr('disabled', true);
            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
        }
    });

    $('#form_act_pendaftaran_v2 input[name="no_rm"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message_pid').html("* mohon isi no rm");
            $('.message_pid').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="no_rm"]').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="no_rm"]').focus();
            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
            $('#get_act_pendaftaran_v2').attr('disabled', true);
            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
        } else {
            $('.message_pid').html("*");
            $('.message_pid').removeClass('red');
            $(this).removeClass('red');
            $('#form_act_pendaftaran_v2 input[type="submit"]').removeClass('disabled');
        }
    });

    $('#form_act_pendaftaran_v2 input[name="dsid"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message_dsid').html("* mohon isi dsid");
            $('.message_dsid').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="dsid"]').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="dsid"]').focus();
            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
            $('#get_act_pendaftaran_v2').attr('disabled', true);
            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
        } else {
            $('.message_dsid').html("*");
            $('.message_dsid').removeClass('red');
            $(this).removeClass('red');
            $('#form_act_pendaftaran_v2 input[type="submit"]').removeClass('disabled');
        }
    });

    $('#form_act_pendaftaran_v2 input[name="tgl"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message_tgl').html("* mohon isi tanggal datang");
            $('.message_tgl').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="tgl"]').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="tgl"]').focus();
            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
            $('#get_act_pendaftaran_v2').attr('disabled', true);
            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
        } else {
            $('.message_tgl').html("*");
            $('.message_tgl').removeClass('red');
            $(this).removeClass('red');
            $('#form_act_pendaftaran_v2 input[type="submit"]').removeClass('disabled');
        }
    });

    // $('#form_act_pendaftaran_v2 input[name="time"]').keyup(function(){
    //     var val = $(this).val();
    //     if(val == '') {
    //         clear_form();
    //         $('.message_time').html("* mohon isi waktu datang");
    //         $('.message_time').addClass('red');
    //         $('#form_act_pendaftaran_v2 input[name="time"]').addClass('red');
    //         $('#form_act_pendaftaran_v2 input[name="time"]').focus();
    //         $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
    //         $('#get_act_pendaftaran_v2').attr('disabled', true);
    //         $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
    //     } else {
    //         $('.message_time').html("*");
    //         $('.message_time').removeClass('red');
    //         $(this).removeClass('red');
    //         $('#form_act_pendaftaran_v2 input[type="submit"]').removeClass('disabled');
    //     }
    // });

    $('#form_act_pendaftaran_v2 input[name="debitur_id"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message_debitur_id').html("* mohon isi debitur id");
            $('.message_debitur_id').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="debitur_id"]').addClass('red');
            $('#form_act_pendaftaran_v2 input[name="debitur_id"]').focus();
            $('#act_pendaftaran_v2_wrapper_form').attr('hidden', false);
            $('#get_act_pendaftaran_v2').attr('disabled', true);
            $('#form_act_pendaftaran_v2 input[type="submit"]').addClass('disabled');
        } else {
            $('.message_debitur_id').html("*");
            $('.message_debitur_id').removeClass('red');
            $(this).removeClass('red');
            $('#form_act_pendaftaran_v2 input[type="submit"]').removeClass('disabled');
        }
    });
});