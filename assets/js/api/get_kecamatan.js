$(function(){
    $('#get_kecamatan').click(function(){
        clear_header();
        clear_form();
        $('#get_kecamatan_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_get_kecamatan').submit(function(e){
        e.preventDefault();
        var value = $('#get_kecamatan').html();
        var cmd = $('#get_kecamatan').val();
        var kecamatan_id = $('#form_get_kecamatan input[name="kecamatan_id"]').val();
        var city_id = $('#form_get_kecamatan input[name="city_id"]').val();
        var province_id = $('#form_get_kecamatan input[name="province_id"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'kecamatan_id': kecamatan_id,
            'city_id': city_id,
            'province_id': province_id,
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

        set_display(url, request_type, return_type, parameter_body, display_header);

        $.ajax({
            url: url,
            data: parameter_body,
            type: request_type,
            beforeSend: function(api) {
                $("#get_kecamatan").html('loading ...');
                parameter_header.forEach(value => {
                    api.setRequestHeader(value[0], value[1]);
                });
            },
            complete: function() {
                $("#get_kecamatan").html(value);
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