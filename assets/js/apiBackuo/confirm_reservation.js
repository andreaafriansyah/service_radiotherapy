$(function(){
    $('#confirm_reservation').click(function(){
        clear_header();
        clear_form();
        $('#confirm_reservation_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_confirm_reservation').submit(function(e){
        e.preventDefault();
        var value = $('#confirm_reservation').html();
        var cmd = $('#confirm_reservation').val();
        var no_rm = $('#form_confirm_reservation input[name="no_rm"]').val();
        var dsid = $('#form_confirm_reservation input[name="dsid"]').val();
        var debitur_id = $('#form_confirm_reservation input[name="debitur"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'no_rm': no_rm,
            'dsid': dsid,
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

        // if(dsid !== "") {
            if(debitur_id == 6) {
                var asuransi_id = prompt("Asuransi ID", "");
                param_body['asuransi_id'] = asuransi_id;
                if(request_type == 'GET') {
                    url += set_parameter_get(param_body);
                } else {
                    parameter_body = set_parameter_post(param_body);
                }
            }
            set_display(url, request_type, return_type, parameter_body, display_header);

            $.ajax({
                url: url,
                data: parameter_body,
                type: request_type,
                beforeSend: function(api) {
                    $("#confirm_reservation").html('loading ...');
                    parameter_header.forEach(value => {
                        api.setRequestHeader(value[0], value[1]);
                    });
                },
                complete: function() {
                    $("#confirm_reservation").html(value);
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
        // } else {
        //     clear_form();
            
        //     $('.message').html("* mohon isi dsid");
        //     $('.message').addClass('red');
        //     $('#form_confirm_reservation input[name="dsid"]').addClass('red');
        //     $('#form_confirm_reservation input[name="dsid"]').focus();                
        //     $('#confirm_reservation_wrapper_form').attr('hidden', false);
        //     $('#check_confirm_reservation').attr('disabled', true);
        //     $('#form_confirm_reservation input[type="submit"]').addClass('disabled');
        // }
    });

    $('#form_confirm_reservation input[name="dsid"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message').html("* mohon isi dsid");
            $('.message').addClass('red');
            $('#form_confirm_reservation input[name="dsid"]').addClass('red');
            $('#form_confirm_reservation input[name="dsid"]').focus();
            $('#confirm_reservation_wrapper_form').attr('hidden', false);
            $('#check_confirm_reservation').attr('disabled', true);
            $('#form_patient input[type="submit"]').addClass('disabled');
        } else {
            $('.message').html("*");
            $('.message').removeClass('red');
            $(this).removeClass('red');
            $('#form_confirm_reservation input[type="submit"]').removeClass('disabled');
        }
    });
});