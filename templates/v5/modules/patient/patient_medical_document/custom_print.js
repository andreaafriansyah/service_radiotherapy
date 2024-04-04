function meh_alus(){

  $("input,textarea").each(function(){MWJ_findObj($(this).attr("readonly","readonly"))});

  $("input,textarea").each(function(){MWJ_findObj($(this).css("border","none"))});

  $("input,textarea").each(function(){MWJ_findObj($(this).css("background-color","white"))});

  $("input[type='radio'],input[type='checkbox']").each(function(){MWJ_findObj($(this).attr("disabled","disabled"))});

  $('input[type=radio]').each(function () {

      var sThisVal = (this.checked ? $(this).removeAttr("disabled") : "");

  });

  $('input[type=radio]').each(function () {

      var sThisVal = (this.checked ? $(this).removeAttr("disabled") : "");

  });

  $('input[type=checkbox]').each(function () {

      var sThisVal = (this.checked ? $(this).replaceWith("<img src='/images/ceklist.gif'></img>") : "");

  });

  $('input[type=text]').each(function () {

      $(this).replaceWith("&nbsp;"+$(this).val()+"");

  });

  var nama_dok = [];

  var x = 1;

  var y = 1;

  x = parseInt(x);

  y = parseInt(y);

  $("select").each(function(){

    //alert(this.options[this.selectedIndex].text);

    var isiNama = this.options[this.selectedIndex].text;

    $(this).replaceWith(isiNama);

  });

  $("input[type='button'],button,input[src='/images/mark1.gif']").each(function(){MWJ_findObj($(this).css("display",""))});

}

$(document).ready(function(){
 setTimeout(function() {
  meh_alus();
 }, 3000);

});
