$(function(){
    $('#check_patient_bpjs_registration').click(function(){
        clear_header();
        clear_form();
        $('#bpjs_patient_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_bpjs_patient').submit(function(e){
        e.preventDefault();
        var value = $('#check_patient_bpjs_registration').html();
        var cmd = $('#check_patient_bpjs_registration').val();
        var no_rm = $('#form_bpjs_patient input[name="no_rm"]').val();
        var debitur_id = $('#form_bpjs_patient input[name="debitur"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'no_rm': no_rm,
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

        if(no_rm !== "") {
            set_display(url, request_type, return_type, parameter_body, display_header);

            $.ajax({
                url: url,
                data: parameter_body,
                type: request_type,
                beforeSend: function(api) {
                    $("#check_patient_bpjs_registration").html('loading ...');
                    parameter_header.forEach(value => {
                        api.setRequestHeader(value[0], value[1]);
                    });
                },
                complete: function() {
                    $("#check_patient_bpjs_registration").html(value);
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

            $('.message').html("* mohon isi no rm");
            $('.message').addClass('red');
            $('#form_bpjs_patient input[name="no_rm"]').addClass('red');
            $('#form_bpjs_patient input[name="no_rm"]').focus();
            $('#bpjs_patient_wrapper_form').attr('hidden', false);
            $('#get_bpjs_patient').attr('disabled', true);
            $('#form_bpjs_patient input[type="submit"]').addClass('disabled');
        }
    });

    $('#form_bpjs_patient input[name="no_rm"]').keyup(function(){
        var val = $(this).val();
        if(val == '') {
            clear_form();
            $('.message').html("* mohon isi no rm");
            $('.message').addClass('red');
            $('#form_bpjs_patient input[name="no_rm"]').addClass('red');
            $('#form_bpjs_patient input[name="no_rm"]').focus();
            $('#bpjs_patient_wrapper_form').attr('hidden', false);
            $('#get_bpjs_patient').attr('disabled', true);
            $('#form_patient input[type="submit"]').addClass('disabled');
        } else {
            $('.message').html("*");
            $('.message').removeClass('red');
            $(this).removeClass('red');
            $('#form_bpjs_patient input[type="submit"]').removeClass('disabled');
        }
    });
});