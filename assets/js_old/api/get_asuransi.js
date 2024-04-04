$(function(){
    $('#get_asuransi').click(function(){
        clear_header();
        clear_form();
        $('#asuransi_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_asuransi').submit(function(e){
        e.preventDefault();
        var value = $('#get_asuransi').html();
        var cmd = $('#get_asuransi').val();
        var asuransi_id = $('#form_asuransi input[name="asuransi"]').val();
        var gperid = $('#form_asuransi input[name="gperid"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);
        var parameter_body = '';

        var param_body = {
            'asuransi_id': asuransi_id,
            'gperid': gperid,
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
                $("#get_asuransi").html('loading ...');
                parameter_header.forEach(value => {
                    api.setRequestHeader(value[0], value[1]);
                });
            },
            complete: function() {
                $("#get_asuransi").html(value);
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