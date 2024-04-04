$(document).ready(function() {
	$('#get_lab_registration').click(function() {
		$('#lab_regis_form').toggle();
	});

	$('#form_search_lab').submit(function (e) {
        e.preventDefault();

        var locid = $('[name="lab_locid"]').val();
        var reg_from = $('[name="lab_reg_from"]').val();
        var reg_to = $('[name="lab_reg_to"]').val();
        var no_rm = $('[name="lab_no_rm"]').val();
        var request_type = "GET";
        var cmd = "get_laboratory_registration";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd).replace('192.168.0.13','192.168.0.13:5600');
        var parameter_body = '';

        var param_body = {
            'locid': locid,
            'reg_from': reg_from,
            'reg_to': reg_to,
            'return_type': return_type,
            'pid': no_rm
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