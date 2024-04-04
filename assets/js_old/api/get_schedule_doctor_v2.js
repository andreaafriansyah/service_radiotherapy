$(function(){
    $('#get_schedule_doctor_v2').click(function(){
        clear_header();
        clear_form();
        $('#get_schedule_doctor_v2_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_get_schedule_doctor_v2').submit(function(e){
        e.preventDefault();
        var value = $('#get_schedule_doctor_v2').html();
        var cmd = $('#get_schedule_doctor_v2').val();
        var request_type = "GET";

        var tgl                 = $('#form_get_schedule_doctor_v2 input[name="tgl"]').val();
        var doctor_val          = $('#form_get_schedule_doctor_v2 input[name="doctor"]').val();
        var jadwal_doctor_id    = $('#form_get_schedule_doctor_v2 input[name="jadwal_doctor_id"]').val();

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'tgl': tgl,
            'jadwal_doctor_id': jadwal_doctor_id,
            'return_type': return_type,
        };

        var is_not_number = isNaN(doctor_val);

        if(is_not_number == true) {
            param_body['doctor_name'] = doctor_val;
        } else {
            param_body['doctor_id'] = doctor_val;
        }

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

        set_display(url, request_type, return_type, parameter_body, display_header);

        $.ajax({
            url: url,
            data: parameter_body,
            type: request_type,
            beforeSend: function(api) {
                $("#get_schedule_doctor_v2").html('loading ...');
                parameter_header.forEach(value => {
                    api.setRequestHeader(value[0], value[1]);
                });
            },
            complete: function() {
                $("#get_schedule_doctor_v2").html(value);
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
    });
});