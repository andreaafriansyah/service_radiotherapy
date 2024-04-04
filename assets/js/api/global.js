var return_type = "json";

function get_secret_key(user, pass) {
    user = 'test';
    pass = 'test';
    var secret_key = btoa(user + ':' + pass);
    return secret_key;
}

function set_display(url, request_type, return_type, parameter_body, display_header) {
    $('#url').html(url + ' <br>type (' + request_type + ')');
    $('#return_type').html(return_type);
    if(parameter_body != "") {
        $('#parameter_body').html('<pre>' + JSON.stringify(parameter_body, null, 2) + '</pre>');
    }
    $('#parameter_header').html('<pre>' + JSON.stringify(display_header, null, 2) + '</pre>');
}

function set_url_api(pathname, cmd) {
    var ip_address = location.host;
    var res_pathname = "";
    var explode = pathname.split('/');
    explode.forEach(val => {
        if(val.search(".php") == -1) {
            res_pathname += val + "/";
        }
    });

    var ip = ip_address.split('.');
    if(ip[0] == '192') {
        var url  = window.location.protocol + "//" + window.location.hostname + "" + res_pathname + "api.php?mod=api&cmd="+cmd;
    } else {
        var url  = window.location.protocol + "//" + window.location.host + "/devel/api.php?mod=api&cmd=" + cmd;
    }

    return url;
}

function set_parameter_get(param_body) {
    var url = "";
    for (var key in param_body) {
        if (param_body.hasOwnProperty(key)) {
            url += "&" + key + "=" + param_body[key];
        }
    }
    return url;
}

function set_parameter_post(param_body) {
    var parameter_body = {};
    for (var key in param_body) {
        if (param_body.hasOwnProperty(key)) {
            parameter_body[key] = param_body[key];
        }
    }
    return parameter_body;
}

function set_parameter_header(param_header) {
    var result = [];
    for (var key in param_header) {
        if (param_header.hasOwnProperty(key)) {
            var arr = [key, param_header[key]];
            result.push(arr);
        }
    }
    return result;
}

function set_parameter_header_display(param_header) {
    var result = [];
    for (var key in param_header) {
        if (param_header.hasOwnProperty(key)) {
            var arr = [key, param_header[key]];
            result.push(arr);
        }
    }
    return result;
}

function clear_form() {
    $('#parameter_body').html("");
    $('#parameter_header').html("");
    $('#url').html("");
    $('#return_type').html("");
    $('#hasil').html("");
}

function clear_header() {
    $('input[type="text"]').val("");
    $('input[type="text"]').removeClass('red');
    $('input[type="submit"]').removeClass('disabled');
    $('.message').html("*");
    $('.message').removeClass('red');
    $('.field_wrapper').attr("hidden", true);
    $("#wrapper_api button").attr('disabled', false);
}

function clean_param(obj) {
    var result = {};
    for (var key in obj) {
        if (obj.hasOwnProperty(key)) {
            if(obj[key] != '') {
                result[key] = obj[key];
            }
        }
    }
    return result;
}

function format_xml(xml) {
    var formatted = '';
    var reg = /(>)(<)(\/*)/g;
    xml = xml.replace(reg, '$1\r\n$2$3');
    var pad = 0;
    $.each(xml.split('\r\n'), function(index, node) {
        var indent = 0;
        if (node.match( /.+<\/\w[^>]*>$/ )) {
            indent = 0;
        } else if (node.match( /^<\/\w/ )) {
            if (pad != 0) {
                pad -= 1;
            }
        } else if (node.match( /^<\w([^>]*[^\/])?>.*$/ )) {
            indent = 1;
        } else {
            indent = 0;
        }

        var padding = '';
        for (var i = 0; i < pad; i++) {
            padding += '  ';
        }

        formatted += padding + node + '\r\n';
        pad += indent;
    });

    var result = formatted.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/ /g, '&nbsp;').replace(/\n/g,'<br />');

    return result;
}

function show_modal(title, message, type_text) {
    $("#modal-title").html(title);
    $("#modal-title").addClass(type_text);
    $(".modal-body").html(message);
    $("#modal-message").modal("show");
}

function clear_modal() {
    $("#modal-title").html("");
    $("#modal-title").removeClass();
    $(".modal-body").html("");
}

$(function(){
    var min_date = moment().format('YYYY-MM-DD');
    // var max_date = moment(min_date, "YYYY-MM-DD").add(7, 'days').format('YYYY-MM-DD');
    
    $("input[type='date']").prop("min", min_date);

    $('#modal-message').on('show.bs.modal', function(){
        var myModal = $(this);
        clearTimeout(myModal.data('hideInterval'));
        myModal.data('hideInterval', setTimeout(function(){
            myModal.modal('hide');
            clear_modal();
        }, 3000));
    });

    $('.set_type:not(disabled)').click(function(){
        return_type = $(this).val();        
        var message = "Return type berhasil diganti menjadi " + return_type.toUpperCase();
        var title = "info";
        var type_text = "text-info";

        show_modal(title, message, type_text);

        if(return_type == 'xml') {
            $('#button_json').prop('disabled', false);
            $('#button_xml').prop('disabled', true);
        } else {
            $('#button_json').prop('disabled', true);
            $('#button_xml').prop('disabled', false);
        }

        $('#get_start_pm').prop('disabled', false);
        
        clear_form();
    });

    $('#close').click(function(){
        clear_header();
        clear_form();
    });

    $('input[type="submit"]').click(function(e){
        var disabled = $(this).hasClass('disabled');
        if(disabled) {
            e.preventDefault();
        }
    });
});