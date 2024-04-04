$(function () {
    $('#get_list_doctor').click(function () {
        clear_header();
        clear_form();
        $('#get_list_doctor_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_get_list_doctor').submit(function (e) {
        e.preventDefault();
        var value = $('#get_list_doctor').html();
        var cmd = $('#get_list_doctor').val();
        var id = $('#form_get_list_doctor input[name="id"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'id': id,
            'return_type': return_type,
        };

        param_body = clean_param(param_body);

        if (request_type == 'GET') {
            url += set_parameter_get(param_body);
        } else {
            parameter_body = set_parameter_post(param_body);
        }

        var secret_key = get_secret_key('rsai', 'rsai');
        var param_header = {
            'Authorization': 'Basic ' + secret_key
        };
        var display_param_header = {
            'Authorization': 'Basic ******** (hubungi administrator)'
        };

        var parameter_header = set_parameter_header(param_header);
        var display_header = set_parameter_header_display(display_param_header);

        set_display(url, request_type, return_type, parameter_body, display_header);

        $.ajax({
            url: url,
            data: parameter_body,
            type: request_type,
            beforeSend: function (api) {
                $("#get_list_doctor").html('loading ...');
                parameter_header.forEach(value => {
                    api.setRequestHeader(value[0], value[1]);
                });
            },
            complete: function () {
                $("#get_list_doctor").html(value);
            },
            success: function (result) {
                if (return_type == 'xml') {
                    var result = format_xml(result.documentElement.outerHTML);
                    $('#hasil').html(result);
                } else {
                    var html = "<pre>" + JSON.stringify(result, null, 2) + "</pre>";
                    $('#hasil').html(html);
                }
            }
        });
    });
});
