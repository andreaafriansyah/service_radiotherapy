$(function(){
    $('#get_regis_perjanjian').click(function(){
        clear_header();
        clear_form();
        $('#get_regis_perjanjian_wrapper_form').attr('hidden', false);
        $(this).attr('disabled', true);
    });

    $('#form_get_regis_perjanjian').submit(function(e){
        e.preventDefault();
        var value = $('#get_regis_perjanjian').html();
        var cmd = $('#get_regis_perjanjian').val();
        var no_rm = $('#form_get_regis_perjanjian input[name="no_rm"]').val();
        var doc_id = $('#form_get_regis_perjanjian select[name="doc_id"]').val();
        // var did = $('#form_get_regis_perjanjian input[name="did"]').val();
        // var dsid = $('#form_get_regis_perjanjian input[name="dsid"]').val();
        var tgl = $('#form_get_regis_perjanjian input[name="tgl"]').val();
        var request_type = "GET";

        var pathname = window.location.pathname;
        var url = set_url_api(pathname, cmd);

        var parameter_body = '';

        var param_body = {
            'no_rm' : no_rm,
            'doc_id' : doc_id,
            // 'did' : did,
            // 'dsid' : dsid,
            'tgl' : tgl,
            'return_type': return_type,
        };

        param_body = clean_param(param_body);
        
        if(request_type == 'GET') {
            url += set_parameter_get(param_body);
        } else {
            parameter_body = set_parameter_post(param_body);
        }

        var secret_key = get_secret_key('rsummi', 'rsummi');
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
                $("#get_regis_perjanjian").html('loading ...');
                parameter_header.forEach(value => {
                    api.setRequestHeader(value[0], value[1]);
                });
            },
            complete: function() {
                $("#get_regis_perjanjian").html(value);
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
