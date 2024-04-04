$(function(){
    $('#verify_rm').click(function(){
        clear_header();
        clear_form();
        $('#verify_rm_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_verify_rm').submit(function(e){
        e.preventDefault();
        var value = $('#verify_rm').html();
        var cmd = $('#verify_rm').val();
        var no_rm = $('#form_verify_rm input[name="no_rm"]').val();
        var birth_date = $('#form_verify_rm input[name="birth_date"]').val();
        
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'no_rm': no_rm,
            'birth_date': birth_date,
            'return_type': return_type
        };

        param_body = clean_param(param_body);
        
        if(request_type == 'GET') {
            url += set_parameter_get(param_body);
        } else {
            parameter_body = set_parameter_post(param_body);
        }

        var secret_key = get_secret_key('rsai', 'rsai');
        var param_header = {
            'Authorization': 'Basic '+secret_key
        };
        var display_param_header = {
            'Authorization': 'Basic ******** (hubungi administrator)'
        };

        var parameter_header = set_parameter_header(param_header);            
        var display_header = set_parameter_header_display(display_param_header);

        if( no_rm !== "" ) { //&& birth_date !== "" ) {
            set_display(url, request_type, return_type, parameter_body, display_header);

            $.ajax({
                url: url,
                data: parameter_body,
                type: request_type,
                beforeSend: function(api) {
                    $("#verify_rm").html('loading ...');
                    parameter_header.forEach(value => {
                        api.setRequestHeader(value[0], value[1]);
                    });
                },
                complete: function() {
                    $("#verify_rm").html(value);
                },
                success: function(result) {
                    if(return_type == 'xml') {
                        var result = format_xml(result.documentElement.outerHTML);
                        $('#hasil').html(result);
                    } else {
                        var html = "<pre>" + JSON.stringify(result, null, 2) + "</pre>";
                        $('#hasil').html(html);
                    }
                }
            });
        } else {
            clear_form();

            $('.message').html("* mohon isi no rm dan tanggal lahir");
            $('.message').addClass('red');
            $('#form_verify_rm input[name="no_rm"]').addClass('red');
            $('#form_verify_rm input[name="no_rm"]').focus();
            $('#verify_rm_wrapper_form').attr('hidden', false);
            $('#verify_rm').attr('disabled', true);
            $('#form_verify_rm input[type="submit"]').addClass('disabled');
        }
    });

    $('#form_verify_rm input[name="no_rm"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message').html("* mohon isi no rm");
            $('.message').addClass('red');
            $('#form_verify_rm input[name="no_rm"]').addClass('red');
            $('#form_verify_rm input[name="no_rm"]').focus();
            $('#verify_rm_wrapper_form').attr('hidden', false);
            $('#verify_rm').attr('disabled', true);
            $('#form_verify_rm input[type="submit"]').addClass('disabled');
        } else {
            $('.message').html("*");
            $('.message').removeClass('red');
            $(this).removeClass('red');
            $('#form_verify_rm input[type="submit"]').removeClass('disabled');
        }
    });
});