$(function(){
    $('#print_confirm_reservation').click(function(){
        clear_header();
        clear_form();
        $('#print_confirm_reservation_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_print_confirm_reservation').submit(function(e){
        e.preventDefault();
        var value = $('#print_confirm_reservation').html();
        var cmd = $('#print_confirm_reservation').val();
        var regpid = $('#form_print_confirm_reservation input[name="regpid"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'regpid': regpid,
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

        if(regpid !== "") {
            set_display(url, request_type, return_type, parameter_body, display_header);

            $.ajax({
                url: url,
                data: parameter_body,
                type: request_type,
                beforeSend: function(api) {
                    $("#print_confirm_reservation").html('loading ...');
                    parameter_header.forEach(value => {
                        api.setRequestHeader(value[0], value[1]);
                    });
                },
                complete: function() {
                    $("#print_confirm_reservation").html(value);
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
        } else {
            clear_form();
            
            $('.message').html("* mohon isi regpid");
            $('.message').addClass('red');
            $('#form_print_confirm_reservation input[name="regpid"]').addClass('red');
            $('#form_print_confirm_reservation input[name="regpid"]').focus();                
            $('#print_confirm_reservation_wrapper_form').attr('hidden', false);
            $('#check_print_confirm_reservation').attr('disabled', true);
            $('#form_print_confirm_reservation input[type="submit"]').addClass('disabled');
        }
    });

    $('#form_print_confirm_reservation input[name="regpid"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message').html("* mohon isi regpid");
            $('.message').addClass('red');
            $('#form_print_confirm_reservation input[name="regpid"]').addClass('red');
            $('#form_print_confirm_reservation input[name="regpid"]').focus();
            $('#print_confirm_reservation_wrapper_form').attr('hidden', false);
            $('#check_print_confirm_reservation').attr('disabled', true);
            $('#form_patient input[type="submit"]').addClass('disabled');
        } else {
            $('.message').html("*");
            $('.message').removeClass('red');
            $(this).removeClass('red');
            $('#form_print_confirm_reservation input[type="submit"]').removeClass('disabled');
        }
    });
});