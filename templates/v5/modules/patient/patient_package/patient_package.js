var PatientPackage = {

	init: function() {		

		this.initEvent();
		console.log('asdf');
	},

	initEvent: function() {	
		
	    $(document).off('click', '#editPaketRawat').on('click', '#editPaketRawat', function() {
	    	PatientPackage.viewPaket();
		});
		
	},
	
	viewPaket:  function (){
		child_window = window.open('index.php?mod=kasir_paket_detail&cmd=patient_package&regpid='+_REGPID+'&'+_SID, '', 'fullscreen=yes, menubar=no, resizable=yes, scrollbars=yes');
		child_window.onunload = function() { ClearCache(); }
	},
};

$(document).ready(function()
{
	PatientPackage.init();
});