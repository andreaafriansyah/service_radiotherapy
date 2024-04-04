drawBreadCrumb(["Penjualan Resep"]);
var Apotek = {

	obat: '',	
	oldQty: 0,
	oldIdx: '',
	denyUpdate: false,
	denyObj: null,
	oldCell: null,
	oldSelect: '',
	isSelected: false,
	editorSigna: false,
	editorSatuan: false,

	is_anak_racikan_kali_header: true, //qty anak racikan pe dosis header, jd hrs di kalikan qty header nya

	configs: {
		count_data: 10,
	},

	init: function() {

		/* init template */
		this.templateList();

		/* init event */
		this.initEvent();

		this.initVar();

		if ((_MODE == 'view') && (parseInt(_KODE_TRANS)==_KODE_TRANS)) {
			this.loadResep();
		} else {
			this.initDetailResep();
		}
		



	},

	templateList: function() {
		// MODAL TEMPLATE
		var tplModalLoading;

		// icons
		var tplDel;
	},

	initEvent: function() {

		
  	/* MODAL Popup Pilih Pasien*/
  	//index.php?mod=resep_pasien_noheader&cmd=chooseRegPatient&tipe_rawat=op&tr_asal=op
		$(document).off('click', '#ORDER').on('click', '#ORDER', function()
		{
			mdl = _MDL;

			
			$("#myModal").modal({
    		remote: _PATH + '/modules/apotek/?cmd=popPilihPasien',
    		backdrop: 'static', keyboard: false
  		});

		});		

		//supaya html modal selalu refresh
		$('#myModal').on('hidden.bs.modal', function () {
  		$('#myModal').html('<div class="modal-dialog modal-xl"><div class="modal-content padding-15"><div class="modal-body"></div></div></div>');
		});


		//set set focus di cell
		$("#myModal").on("hidden.bs.modal", function () {
  		//console.log('close modal');
			//set focus
			$.fn.jexcel.current = 'detailResep';			
			$('#detailResep').jexcel('updateSelection', $('#detailResep').jexcel('getCell','C1'), $('#detailResep').jexcel('getCell','C1'));
			$.fn.jexcel.selectedCell = $('#detailResep').jexcel('getCell','C1');
		});

    //======popup add obat
    $(document).off('click','#btnAddRow').on('click','#btnAddRow', function()
    {
			$("#myModal").modal({
    		remote: _PATH + '/modules/apotek/?cmd=popPilihObat',
    		backdrop: 'static', keyboard: false
  		});

		});		

    //tgl resep
    $('#tgl_resep').datepicker( {
    onSelect: function(date) {
        // set ke element hidden
        $('#lbl_tglresep').html($('#tgl_resep').val());
    },
    showOn: "button",
  	buttonImage: "images/mobile/icons/calendar.png",
  	buttonImageOnly: true,
  	buttonText: "change date",
    selectWeek: true,
    inline: true,
    //startDate: '01-01-2019',
    maxDate: '+0D',
    firstDay: 1
		});
		$( "#tgl_resep" ).datepicker( "option", "dateFormat", 'dd-mm-yy');


		//=====EVENT SHORTCUT HALAMAN UTAMA
		$(document).keydown(function (evt) {

			//=====EVENT UNTUK BUKA POPUP SELECT PASIEN
			if (evt.keyCode == 113) { //f2
				$('#ORDER').click();
				evt.preventDefault();
			}
			//f7: save
			else if (evt.keyCode == 118) { //f7
				$('#btnSave').click();
				evt.preventDefault();
			}			
			//ctrl+insert
			else if (evt.keyCode == 45 && evt.ctrlKey && $.fn.jexcel.current == 'detailResep' && $.fn.jexcel.selectedCell) {

				var lineId = $($.fn.jexcel.selectedCell).prop('id'); 
				var colId = $($.fn.jexcel.selectedCell).prop('id').split('-');
				var rowId = parseInt(colId[1]);
				var insertTo = rowId + 1;
				var data = JSON.parse($('#detailResep').jexcel('getValue', 'A'+insertTo));
				//console.log($('#detailResep').find('[id='+lineId+']').html());

				if (Apotek.checkRacikan( $('#detailResep').jexcel('getValue','C'+insertTo)) || data.anak_racikan !== undefined) {					

	     		$.fn.jexcel.defaults[$.fn.jexcel.current].allowInsertRow = true;
	        $('#' + $.fn.jexcel.current).jexcel('insertRow',1, insertTo);
	        $.fn.jexcel.defaults[$.fn.jexcel.current].allowInsertRow = false;				
	        //anak racikan pake random induknya
	        
	        var newdata = JSON.stringify({ "random":data.random, "anak_racikan":"yes"});

	        $('#detailResep').jexcel('setValue', 'A'+(insertTo+1), newdata);
	        $('#detailResep').jexcel('getCell', 'B'+(insertTo+1)).html('<image src="images/tree1.gif">');
	        $('#detailResep').jexcel('getCell', 'E'+(insertTo+1)).addClass('readonly');
	        //data = $('#detailResep').jexcel('getValue', 'A'+(insertTo+1))	;

					//update pos
					var cell0 = $('#detailResep').jexcel('getCell', 'C'+(insertTo+1));
					$('#detailResep').jexcel('updateSelection', cell0, cell0);
					$.fn.jexcel.selectedCell = cell0;		
					
				}
				evt.preventDefault();					
			}
			//ctrl+enter
			else if (_REGPID != '' && evt.keyCode == 13 && evt.ctrlKey && $.fn.jexcel.current == 'detailResep' && $.fn.jexcel.selectedCell) { // ENTER				
				//console.log('key ctrl enter');
				var columnId = $($.fn.jexcel.selectedCell).prop('id').split('-');
				//add row
       	if (columnId[1] == $.fn.jexcel.defaults[$.fn.jexcel.current].data.length - 1 
       	&& Apotek.editorSigna == false /** && columnId[0] != 4 && columnId[0] != map_index.col_waktuberi **/) {

       		$.fn.jexcel.defaults[$.fn.jexcel.current].allowInsertRow = true;
          // New record in case selectedCell in the last row
          $('#' + $.fn.jexcel.current).jexcel('insertRow');
          $.fn.jexcel.defaults[$.fn.jexcel.current].allowInsertRow = false;
          //next line
          var nextId = 'A' + (parseInt(columnId[1]) + 2);
          var rowRnd = { 'random': Math.floor((Math.random() * 100000) + 1) + '-' + Math.floor((Math.random() * 100000) + 1)}
          //set random
          $('#detailResep').jexcel('setValue', nextId, JSON.stringify(rowRnd));
          //var nextline = $($.fn.jexcel.selectedCell).parent().next().find('#A' + '-' + (parseInt(columnId[1]) + 1));
          //auto set dijamin
          if ($('#firm_id').val()!='') {
          	var nextId2 = parseInt(columnId[1]) + 2;
          	$('#detailResep').jexcel('setValue','B' + nextId2, 1);
          }

					//update pos
					var cell0 = $('#detailResep').jexcel('getCell', 'C'+(parseInt(columnId[1]) + 2));
					$('#detailResep').jexcel('updateSelection', cell0, cell0);
					$.fn.jexcel.selectedCell = cell0;		          
        }
        $('.jexcel-header').scrollLeft(0);
				$('.jexcel-content').scrollLeft(0);
				if ((columnId[1]+2) > 10){
					$('#divLuarGrid').scrollTop((columnId[1]+2)*20);	
					//console.log($('#divLuarGrid').scrollTop());
				}
				else{
					$('#divLuarGrid').scrollTop(0);	
				}									
			}			
			//enter di awal page kosong
			else if (evt.keyCode == 13 && _REGPID == '') {

				//console.log("test enter");

				if (!$('#dokter').is(':focus'))
					$('#ORDER').click();
			}
			//=====EVENT UNTUK CHANGE enter bawaaan jexcel
			else if (_REGPID != '' && evt.keyCode == 13 && $.fn.jexcel.current == 'detailResep' && $.fn.jexcel.selectedCell) { // ENTER				

				var columnId = $($.fn.jexcel.selectedCell).prop('id').split('-');

				if (columnId[0] == 2) {
					if ($($.fn.jexcel.selectedCell).hasClass('readonly') || (columnId[1] == 0 && $('#detailResep').jexcel('getValue', $($.fn.jexcel.selectedCell))=='')) {
						$($.fn.jexcel.selectedCell).removeClass('readonly');					
						$('#detailResep').jexcel('openEditor', $($.fn.jexcel.selectedCell));						
					} else {
						//sudah dipilih
						$('#detailResep').jexcel('closeEditor', $($.fn.jexcel.selectedCell), true);
					}
				}				
				evt.preventDefault();					
			} 		
			//ctrl+BACKSPACE delete row
			else if (_REGPID != '' && evt.keyCode == 8 && evt.ctrlKey && $.fn.jexcel.current == 'detailResep' && $.fn.jexcel.selectedCell) {
				var columnId = $($.fn.jexcel.selectedCell).prop('id').split('-');
				var rowId = parseInt(columnId[1])+1;
				var nama = $('#detailResep').jexcel('getValue', 'C'+rowId);

				if (Apotek.checkRacikan(nama)) { //anaknya harus kosong
					var coba = $('#detailResep').jexcel('getValue', 'A'+(rowId+1));
					if (coba.length > 0) {
						coba = JSON.parse(coba);
						if (coba.anak_racikan == 'yes') {
							alert('Harap hapus anak racikan dahulu');		
							return;
						}
					}
				}
				//todo habis hapus cursor ga bisa ke atas
				
				//update subtotal racikan
				var oldval = $('#detailResep').jexcel('getValue', index_grid.col_subtotal+rowId);
				console.log('exec 5');
				Apotek.updateSubtotalRacikan(rowId, oldval, 0);
				//del
				$.fn.jexcel.defaults[$.fn.jexcel.current].allowDeleteRow = true;
				$('#detailResep').jexcel('deleteRow', parseInt(columnId[1]),1);
				$.fn.jexcel.defaults[$.fn.jexcel.current].allowDeleteRow = false;
				//update pos
				var cell0 = $('#detailResep').jexcel('getCell', 'C1');
				$('#detailResep').jexcel('updateSelection', cell0, cell0);
				$.fn.jexcel.selectedCell = cell0;						
				evt.preventDefault();					
			}				
			else if ($.fn.jexcel.current == 'detailResep' && $.fn.jexcel.selectedCell) {

				var columnId = $($.fn.jexcel.selectedCell).prop('id').split('-');
				//console.log('di:'+columnId[0])
				if (columnId[0] == 7){
					$('.jexcel-header').scrollLeft(600);
					$('.jexcel-content').scrollLeft(600);
				}
				else if (columnId[0] == 6){
					$('.jexcel-header').scrollLeft(0);
					$('.jexcel-content').scrollLeft(0);					
				}

				if (columnId[1] > 10){
					$('#divLuarGrid').scrollTop(columnId[1]*20);	
					//console.log($('#divLuarGrid').scrollTop());
				}
				else{
					$('#divLuarGrid').scrollTop(0);	
				}
			}



		});		


		//pilih dokter
		$('#dokter').autocomplete({
          source: _PATH + "/modules/apotek/?cmd=apiCariDokter",
          minLength: 2,
          change: function( event, ui ) {
          	if (ui.item === null) {
          		$('#dr_id').val(''); //dikosongkan
          	}
          },
          select: function( event, ui ) {
          	$('#dr_id').val(ui.item.id); //diset
          }
        });       


	},

	//===========BEGIN FUNGSI2 GRID RELATED=========================

	//====event grid

	onDeleteRow: function (obj, columnNumber, numOfRows, records) {
		//console.log(records);
	},

	gridChangeBefore: function(obj, cell, val) {
		this.oldQty = val;
		this.oldIdx = val;
		//console.log($(cell)[0].childNodes[1]); 	
		//console.log($(obj).jexcel('getColumnNameFromId',$(cell).prop('id')) + '=' + val);
		//console.log("gridChangeBefore: selectedCell: "+ $.fn.jexcel.selectedCell);
	},

	gridChangeAfter: function (obj) {
		//console.log('gridafter '+Date.now());
		if (this.denyUpdate) {
			alert('Invalid');
			this.denyUpdate = false;
			this.denyObj.html(this.oldQty);
		}
		Apotek.setReadWrite();
		$('#detailResep').find('.jexcel_arrow').remove();
		Apotek.updateTotalBawah();
	},

	//====event grid
	gridChange: function(obj, cell, val) {
		//console.log($(obj).jexcel('getColumnNameFromId',$(cell).prop('id')) + '=' + val);		

		this.oldCell = cell;
		var ids = $(cell).prop('id').split('-');
		var rownum = parseInt(ids[1]) + 1;
		var nama = $(obj).jexcel('getValue', 'C'+rownum);

		//yg di skip set disini, pengecualian buat tipe racikan
		if (ids[0] == 0 || (ids[0] == 2 && !Apotek.checkRacikan(val))) {
			return;
		} 

		//bila yg berubah adlah nama obat dan row sebelumnya adalah obat biasa dan val skr adalah header racikan, maka reset subtotal
		if (ids[0] == 2 && !Apotek.checkRacikan(this.oldIdx) && Apotek.checkRacikan(val)) {
			//console.log('masuk ...');
			//console.log('before: '+$(obj).jexcel('getValue', 'F' + rownum));
			var cell6 = $(obj).jexcel('getCell', 'F' + rownum);
			$(cell6).removeClass('readonly');
			$(obj).jexcel('setValue', 'F' + rownum, '0');
			//console.log($(obj).jexcel('getValue', 'F' + rownum));
			var cell7 = $(obj).jexcel('getCell', index_grid.col_subtotal + rownum);
			$(cell7).removeClass('readonly');
			$(obj).jexcel('setValue', index_grid.col_subtotal + rownum, '0');
		}

		//special case utk row header racikan
		if (Apotek.checkRacikan(nama)) {
			if (ids[0] == 2) { //kolom nama racikan
				var cell0 = $(obj).jexcel('getCell', 'E' + rownum);
				$(cell0).removeClass('readonly');
				$(obj).jexcel('setValue', 'E' + rownum, 'BKS');
			}
			else if (ids[0] == map_index.col_tuslah) { //kolom tuslah
				var oldval = parseFloat(this.oldQty);
				if (isNaN(oldval)) oldval = 0;
				var subtotal = parseFloat( $(obj).jexcel('getValue', index_grid.col_subtotal+rownum)) - oldval + val;
				//update
				$(obj).jexcel('getCell', index_grid.col_subtotal+rownum).html(subtotal);
				console.log('exec 0');
				Apotek.updateSubtotalRacikan(rownum, oldval , val);
			}
			else if (ids[0] == 3 && $(obj).jexcel('getValue', 'A'+rownum)!= '') { //qty, update harga, ga boleh 0
				if (val == 0) {			
					this.denyUpdate = true;		
					this.denyObj = $(obj).jexcel('getCell', 'D'+rownum);
					return;
				}
				var oldval = parseFloat(this.oldQty);
				if (isNaN(oldval)) oldval = 0;
				if (oldval==0) {
					$(obj).jexcel('getCell', index_grid.col_subtotal+rownum).html(0);
					return;
				}
				var subtotal = parseFloat( $(obj).jexcel('getValue', index_grid.col_subtotal+rownum));
				var avgval = subtotal / oldval;
				var newsubtot = avgval * val;
				$(obj).jexcel('getCell', index_grid.col_subtotal+rownum).html(newsubtot);
				//todo: check qty available of childs
				var myidx = rownum;
				while (myidx < 999) { //batas maks, hrsnya ga mkn
					myidx++;
					var mydata = JSON.parse($('#detailResep').jexcel('getValue', 'A'+myidx));
					if (mydata == '' || mydata == null) return;
					if (mydata.anak_racikan != 'yes') return;
					//anak racikan update subtotal
					var subtotal_anak = parseFloat($('#detailResep').jexcel('getValue', 'D'+myidx)) * val * parseFloat($('#detailResep').jexcel('getValue', index_grid.col_harga_jual+myidx));
					$(obj).jexcel('getCell', index_grid.col_subtotal+myidx).html(subtotal_anak);
				}
				
			}
		}
		else if (ids[0] == 3 && $(obj).jexcel('getValue', 'A'+rownum)!= '') { //qty, must check qty available
			//var cellname = $(obj).jexcel('getColumnNameFromId',$(cell).prop('id'));
			var hdrqty = 1;
			if ( Apotek.is_anak_racikan_kali_header) {
				hdrqty = Apotek.getHeaderQty(rownum);
			}
			//console.log('hdrqty='+hdrqty);
			var mydata = JSON.parse($('#detailResep').jexcel('getValue', 'A'+rownum));
			if (mydata != '' && mydata != null)
			if (mydata.vstok < (val*hdrqty)) {
				alert('Stock tidak mencukupi, tersedia: ' + mydata.vstok );
				$(cell).html(this.oldQty);
				var cell0 = $(obj).jexcel('getCell', 'C' + rownum);
				$('#detailResep').jexcel('updateSelection', cell0, cell0);
				$.fn.jexcel.selectedCell = cell0;				
			} 
			else {
				//subtotal
				var subtotal = Apotek.hitungSubtotal(rownum, hdrqty);
				var oldsubtotal = $(obj).jexcel('getValue', index_grid.col_subtotal+rownum);
				$(obj).jexcel('getCell', index_grid.col_subtotal+rownum).html(subtotal);						
				//console.log('exec 1 rownum='+rownum+' , oldsubtotal='+oldsubtotal);
				Apotek.updateSubtotalRacikan(rownum, 0, 0);
				////Apotek.updateSubtotalRacikan(rownum, oldsubtotal, subtotal);
			}
		}
		else if (ids[0] == 1 && $('#firm_id').val() == '' ) {
			$(obj).jexcel('getCell', 'B'+rownum).find('input').prop('checked',false);
		}
		else {
			//subtotal				
			var hdrqty = 1;
			if ( Apotek.is_anak_racikan_kali_header) {
				hdrqty = Apotek.getHeaderQty(rownum);
			}			
			var subtotal = Apotek.hitungSubtotal(rownum, hdrqty);
			var oldsubtotal = $(obj).jexcel('getValue', index_grid.col_subtotal+rownum);
			$(obj).jexcel('getCell', index_grid.col_subtotal+rownum).html(subtotal);	
			//console.log('exec 2:'+ids[0]);
			Apotek.updateSubtotalRacikan(rownum, oldsubtotal, subtotal);					
			if (ids[0] == map_index.col_tuslah) { //kolom tuslah
							var oldval = parseFloat(this.oldQty);
							if (isNaN(oldval)) oldval = 0;
			}
		}
	},


	comboSatuan: function (rid) {
		/**
	        	$('#detailResep').jexcel('getCell', 'E' + rid).html('<input type="hidden">');

	        	//console.log('racikan:' + value);        	
	        	var cb = $('<select />');
	        	for (var i=0; i < list_satuan_racikan.length; i++) {
	        		if (list_satuan_racikan[i].toLowerCase() == 'bks') 
		      			$('<option/>').val(list_satuan_racikan[i]).html(list_satuan_racikan[i]).prop('selected',true).appendTo(cb);
	        		else
	        			$('<option/>').val(list_satuan_racikan[i]).html(list_satuan_racikan[i]).appendTo(cb);
	        	}

	        	cb.on('change', function (ev) {
	        		$('#detailResep').jexcel('getCell', 'E'+rid).find('input').val(cb.val());

	        	});

	        	cb.appendTo($('#detailResep').jexcel('getCell', 'E' + rid));
	  **/
	  console.log(list_satuan_racikan);
	  return list_satuan_racikan;
	},

	//====setup table detail resep grid=======

	initVar: function() {		

		//set satuan obat racikan
		$.ajax({
			url			: _PATH+"/modules/apotek/",
			data 		: {cmd:'apiCariSatuanRacikan', JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			success 	: function(data) {										
										list_satuan_racikan = data;
										//tipe[4].source = list_satuan_racikan;
										tipe[4].source = list_satuan_racikan;
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Error while querying item data!');
										return false;
								},
			async			: true,
			cache			: true
		});					

	},
/**
	resetAllVar: function() {
		$('#name_odc').val('');
		no_telp_odc
		asal
		firm_id
		hcid
		rm_peg
		dr_id
		dokter

	},
**/
	loadDailyDose: function(daily_kode_trans) {

		
		//destroy dulu kl ada
		try {
			$('#detailResep').jexcel('destroy');
		} 
		catch (err) {
		}
		$('#detailResep').html('');
		



		var data_resep = data;

		$.ajax({
			url			: _PATH+"/modules/apotek/",
			data 		: {cmd:'apiGetDailyDose', kode_trans:daily_kode_trans , JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			success 	: function(rdata) {										
										//console.log(rdata);
										if (rdata.status == 'not found') {
											//alert('Data tidak ditemukan:'+daily_kode_trans);
											//return Apotek.initDetailResep();
											return 'Data tidak ditemukan:'+daily_kode_trans;
										}

										if (rdata.status == 'error') {
											//alert('Error: ' + rdata.msg);
											//return Apotek.initDetailResep();
											return 'Error: ' + rdata.msg;
										}

										//isi default
										_KODE_TRANS_DAILY = daily_kode_trans;
										Apotek.fillDataPasien(rdata);
										$('#lbl_tgljual').html(rdata.rawdata.tanggalx);
										$('#lbl_tglresep').html(rdata.rawdata.tgl_resepx);
										$('#tgl_resep').val(rdata.rawdata.tgl_resepx);

										//list obat
										var lst = [];
										$.map(rdata.rawdetail, function (val, i) {
											//0: "{"kode_brg":"FAR0002859","vitem":"FAR0002859-PARACETAMOL TAB 500 MG","vstok":"206","sat":"TAB","harga":"360","harga_prsh":null,"kode_satuan":"TAB","list_satuan":"{\"TAB\":[null]}","random":"49323-18173","signaChanged":true,"signa":"12dd1"}"
											var lsat = JSON.stringify([val.kode_satuan]);
											var col0 = {"kode_brg":val.kode_brg, "vitem":val.nama_barang , "vstok":val.detail.vstok, "sat":val.kode_satuan, "harga":val.detail.harga, "kode_satuan":val.kode_satuan, "list_satuan": lsat, "random":val.kode_trans_d, "signa":val.signa};
											var row = [JSON.stringify(col0),0,val.nama_barang, val.banyak, val.kode_satuan, val.detail.harga, 0, (val.banyak*val.detail.harga), val.signa, val.satuan_pakai, val.waktu_minum, val.waktu_minum_tambahan, val.peringatan];
											lst.push(row);
											//anak r acikan
											if (val.child){
												if (val.child.length > 0) {
													var numc = 1;
													var pengali = 1;
													if (Apotek.is_anak_racikan_kali_header) {
														pengali = val.banyak;
													}
													$.map(val.child, function (v,k) {
														var colr = {"kode_brg":v.kode_brg, "vitem":v.nama_barang , "vstok":v.detail.vstok, "sat":v.kode_satuan, "harga":v.detail.harga, "kode_satuan":v.kode_satuan, "list_satuan": lsat, "random":val.kode_trans_d, "signa":v.signa, "anak_racikan":"yes"};
														var rowr = [JSON.stringify(colr),'<image src="images/tree1.gif">',v.nama_barang, v.banyak, v.kode_satuan, v.detail.harga, 0, (pengali*v.banyak*v.detail.harga), v.signa, v.satuan_pakai, v.waktu_minum, v.waktu_minum_tambahan, v.peringatan];
														lst.push(rowr);
														numc++;
													});
												}
											} else {
												//console.log('ga ada anak '+val.nama_barang);
											}
										});
										//console.log(lst);
										data_resep = lst;		
										return;								
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Error while querying resep!');
										return false;
								},
			async			: false,
			cache			: true
		});		

		//====init event grid		
		this.initTableGrid(data_resep);

		Apotek.updateTotalBawah();

		//set focus
		//console.log('set focus');
		$.fn.jexcel.current = 'detailResep';			
		$('#detailResep').jexcel('updateSelection', $('#detailResep').jexcel('getCell','C1'), $('#detailResep').jexcel('getCell','C1'));
		$.fn.jexcel.selectedCell = $('#detailResep').jexcel('getCell','C1');

		/**
		//set random id
		var rowRnd = { 'random': Math.floor((Math.random() * 100000) + 1) + '-' + Math.floor((Math.random() * 100000) + 1)}
		$('#detailResep').jexcel('setValue','A1', JSON.stringify(rowRnd));

		//awal ga ada row
		//Set readonly a specific column
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		            $(cell).addClass('readonly');
		    }
		});
		**/


		return tbl;

	},	

	loadResep: function() {

		//destroy dulu kl ada
		try {
			$('#detailResep').jexcel('destroy');
		} 
		catch (err) {
		}
		$('#detailResep').html('');

		var data_resep = data;

		$.ajax({
			url			: _PATH+"/modules/apotek/",
			data 		: {cmd:'apiGetResep', kode_trans:_KODE_TRANS , JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			success 	: function(rdata) {										
										//console.log(rdata);
										if (rdata.status == 'not found') {
											alert('Data tidak ditemukan:'+_KODE_TRANS);
											return Apotek.initDetailResep();
										}

										//isi default
										Apotek.fillDataPasien(rdata);
										$('#lbl_tgljual').html(rdata.rawdata.tanggalx);
										$('#lbl_tglresep').html(rdata.rawdata.tgl_resepx);
										$('#tgl_resep').val(rdata.rawdata.tgl_resepx);
										$('#edit_kode_trans').html('<b>No. Resep : '+ rdata.rawdata.no_resep+'</b>');
										if (rdata.rawdata.kode_trans_daily != '')
											_KODE_TRANS_DAILY = rdata.rawdata.kode_trans_daily;

										//list obat
										var lst = [];
										$.map(rdata.rawdetail, function (val, i) {
											//console.log(val);
											//0: "{"kode_brg":"FAR0002859","vitem":"FAR0002859-PARACETAMOL TAB 500 MG","vstok":"206","sat":"TAB","harga":"360","harga_prsh":null,"kode_satuan":"TAB","list_satuan":"{\"TAB\":[null]}","random":"49323-18173","signaChanged":true,"signa":"12dd1"}"
											var lsat = JSON.stringify([val.kode_satuan]);
											var col0 = {"kode_brg":val.kode_brg, "vitem":val.nama_barang , "vstok":val.banyak, "sat":val.kode_satuan, "harga":val.harga_satuan, "kode_satuan":val.kode_satuan, "list_satuan": lsat, "random":val.kode_trans_d, "signa":val.signa};
											var row = [JSON.stringify(col0),0,val.nama_barang, val.banyak, val.kode_satuan, val.harga_satuan, val.embalase, val.jumlah, val.signa, val.satuan_pakai, val.waktu_minum, val.waktu_minum_tambahan, val.peringatan];
											lst.push(row);
											//anak r acikan
											if (val.child)
											if (val.child.length > 0) {
												$.map(val.child, function (v,k) {
													var colr = {"kode_brg":v.kode_brg, "vitem":v.nama_barang , "vstok":v.banyak, "sat":v.kode_satuan, "harga":v.harga_satuan, "kode_satuan":v.kode_satuan, "list_satuan": lsat, "random":val.kode_trans_d, "signa":v.signa, "anak_racikan":"yes"};
													var rowr = [JSON.stringify(colr),'<image src="images/tree1.gif">',v.nama_barang, v.banyak, v.kode_satuan, v.harga_satuan, v.embalase, v.jumlah, v.signa, v.satuan_pakai, v.waktu_minum, v.waktu_minum_tambahan, v.peringatan];
													lst.push(rowr);
												});
											}
											//console.log('ke:'+i);
										});
										console.log(lst);
										data_resep = lst;										
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Error while querying resep!');
										return false;
								},
			async			: false,
			cache			: true
		});		

		//====init event grid		
		//console.log('creating grid..');
		tbl = $('#detailResep').jexcel({ 
			onchange: this.gridChange,
			onafterchange: this.gridChangeAfter,
			onbeforechange: this.gridChangeBefore,
			ondeleterow: this.onDeleteRow,
			contextMenu: function(){ return;},
			data:data_resep, 
			colHeaders:hdr, 
			columns:tipe,			
			columnSorting: false,
	  	searching: false, 
	  	info: false,			
	  	allowManualInsertColumn: false,
	  	minSpareRows: 0,
			colWidths: size_grid,
			allowInsertRow: false,
			allowManualInsertRow: false,
			allowDeleteRow: false,
			colAlignments: align_grid,
			csvHeaders: true,
			tableOverflow:true,
			tableHeight:'280px',
		});
		Apotek.updateTotalBawah();

		/**
		//set random id
		var rowRnd = { 'random': Math.floor((Math.random() * 100000) + 1) + '-' + Math.floor((Math.random() * 100000) + 1)}
		$('#detailResep').jexcel('setValue','A1', JSON.stringify(rowRnd));

		//awal ga ada row
		//Set readonly a specific column
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		            $(cell).addClass('readonly');
		    }
		});
		**/


		return tbl;

	},

	initTableGrid: function(gdata) {
		//====init event grid		
		tbl = $('#detailResep').jexcel({ 
			onchange: this.gridChange,
			onafterchange: this.gridChangeAfter,
			onbeforechange: this.gridChangeBefore,
			ondeleterow: this.onDeleteRow,
			contextMenu: function(){ return;},
			data:gdata, 
			colHeaders:hdr, 
			columns:tipe,			
			columnSorting: false,
	  	searching: false, 
	  	info: false,			
	  	allowManualInsertColumn: false,
	  	minSpareRows: 0,
			colWidths: size_grid,
			allowInsertRow: false,
			allowManualInsertRow: false,
			allowDeleteRow: false,
			colAlignments: align_grid,
			csvHeaders:true,
			tableOverflow:true,
			tableHeight:"600px",
			tableWidth:"1100px",
		});

		return tbl;
	},

	initDetailResep: function() {

		//destroy dulu kl ada
		try {
			$('#detailResep').jexcel('destroy');
		} 
		catch (err) {
		}
		$('#detailResep').html('');

		this.initTableGrid(data);

		//set random id
		var rowRnd = { 'random': Math.floor((Math.random() * 100000) + 1) + '-' + Math.floor((Math.random() * 100000) + 1)}
		$('#detailResep').jexcel('setValue','A1', JSON.stringify(rowRnd));

		//awal ga ada row
		//Set readonly a specific column
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		            $(cell).addClass('readonly');
		    }
		});



		return tbl;

	},

	addDetailResep: function (kode_brg) {

	},

	setReadWrite: function () {
		//set maan yg RO mana yg RW
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		    	
		    	var myrow = parseInt( row )+ 1;
		    	if (col == 2 || col == 5 || col == map_index.col_subtotal) //nama barang
		      	$(cell).addClass('readonly');
		      else if (col == 4) {
		      	
		      	if (Apotek.checkRacikan($('#detailResep').jexcel('getValue', 'C' + myrow))) {
		      		//console.log('remove readonly ' + col + '-' + myrow);
		      		$(cell).removeClass('readonly');
		      	} else {
		      		//console.log('add readonly ' + col + '-' + myrow);
		      		$(cell).addClass('readonly');
		      	}
		      }
		      else
		      	$(cell).removeClass('readonly');
		    }
		});
	},


	hitungSubtotal: function (rownum, hdrqty = 1) {
				//subtotal
				rownum = parseInt(rownum);
				var qty = parseFloat($('#detailResep').jexcel('getValue', 'D'+rownum));
				if (isNaN(qty) || qty == '') qty = 0;
				
				var harga = parseFloat($('#detailResep').jexcel('getValue', index_grid.col_harga_jual+rownum));
				if (isNaN(harga) || harga == '') harga = 0;

				var tuslah = parseFloat($('#detailResep').jexcel('getValue', index_grid.col_tuslah+rownum));
				if (isNaN(tuslah) || tuslah == '') tuslah = 0;

				var subtotal = (qty * harga * hdrqty) + tuslah;
				//console.log(qty +"*"+ harga +'+'+ tuslah);
				return subtotal;
	},

	formatMoney: function (n, c, d, t) {
  	var c = isNaN(c = Math.abs(c)) ? 2 : c,
    d = d == undefined ? "." : d,
    t = t == undefined ? "," : t,
    s = n < 0 ? "-" : "",
    i = String(parseInt(n = Math.abs(Number(n) || 0).toFixed(c))),
    j = (j = i.length) > 3 ? j % 3 : 0;

  	return s + (j ? i.substr(0, j) + t : "") + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + t) + (c ? d + Math.abs(n - i).toFixed(c).slice(2) : "");
	},

	updateTotalBawah: function () {
		var data = $('#detailResep').jexcel('getData', false);
		var totalR = 0;
		var totaljamin = 0;
		var totalbayar = 0;
		var totaltuslah = 0;

		$.each(data, function (idx, val) {
			if (val[0] != '') {
				var myidx = JSON.parse(val[0]);
				if (myidx.anak_racikan == 'yes') {
					$('#detailResep').jexcel('getCell', 'B'+(idx+1)).html('<image src="images/tree1.gif">');
					//console.log('subtot 4:'+parseInt(val[map_index.col_subtotal]));
					if (val[map_index.col_tuslah] != '')
						totaltuslah += parseInt(val[map_index.col_tuslah]);

					////var subt = parseInt(val[map_index.col_subtotal]);
					////if (!isNaN(subt))
					////	totalbayar += subt;					
				} 
				else if (val[2] != '') {
					totalR++;
					if (val[1] == 0) { //tidak dijamin
						var subt = parseInt(val[map_index.col_subtotal]);
						if (!isNaN(subt))
							totalbayar += subt;
					} else { //dijamin
						var subt = parseInt(val[map_index.col_subtotal]);
						if (!isNaN(subt))
							totaljamin += subt;
					}
					
					if (val[map_index.col_tuslah] != '')
						totaltuslah += parseInt(val[map_index.col_tuslah]);
				}
			}
		});

		$('#totalR').html(totalR);
		$('#totalBayar').html('<sup>Rp.</sup> ' + this.formatMoney(totalbayar,0,',','.'));
		$('#totalTuslah').html('<sup>Rp.</sup> ' + this.formatMoney(totaltuslah,0,',','.'));
		$('#totalJamin').html('<sup>Rp.</sup> ' + this.formatMoney(totaljamin,0,',','.'));
		$('#vTotalJamin').val(totaljamin);
		$('#vTotalBayar').val(totalbayar);
		$('#vTotalTuslah').val(totaltuslah);
	},

	getHeaderQty: function (rownum) {
		if ( typeof rownum == 'undefined') return 1;

		var data0 = $('#detailResep').jexcel('getValue', 'A'+rownum);
		if (!data0 || data0 == null || data0 == '' || typeof data0 == 'undefined') return 1;

		data0 = JSON.parse($('#detailResep').jexcel('getValue', 'A'+rownum));
		if (typeof data0 == 'undefined' || data0 == null) return 1;

		if (typeof data0.anak_racikan == 'undefined' || data0.anak_racikan != 'yes') {
			//console.log('bukan anak racikan');
			return 1;
		}
		for (var i=rownum-1; i > 0; i--) {
			var data = JSON.parse( $('#detailResep').jexcel('getValue', 'A'+i));
			if (typeof data == 'undefined' || data.anak_racikan == 'yes') continue; //another child
			//ini headernya!
			var hdrqty = $('#detailResep').jexcel('getValue', 'D'+i);
			if (isNaN(hdrqty) || hdrqty == '') hdrqty = 1;	
			return hdrqty;		
		}
		return 1;
	},

	updateSubtotalRacikan: function (rownum, oldval, newval) {		
		if ( typeof rownum == 'undefined') return;
		//console.log('updateSubtotalRacikan rownum='+rownum);

		var data0 = $('#detailResep').jexcel('getValue', 'A'+rownum);
		if (!data0 || data0 == null || data0 == '' || typeof data0 == 'undefined') return;

		data0 = JSON.parse($('#detailResep').jexcel('getValue', 'A'+rownum));
		if (typeof data0 == 'undefined' || data0 == null) return;

		if (typeof data0.anak_racikan == 'undefined' || data0.anak_racikan != 'yes') {
			//console.log('bukan anak racikan');
			return;
		}
		//console.log('im here 2');

		//reply semua nilai1 racikan
		var mysubtotal = 0;
		//1. nyari header racikan		
		for (var i=rownum-1; i > 0; i--) {
			var data999 = $('#detailResep').jexcel('getValue', 'A'+i);
			if (!data999 || data999 == null || data999 == '' || typeof data999 == 'undefined') continue;

			var data = JSON.parse( $('#detailResep').jexcel('getValue', 'A'+i));
			if (typeof data == 'undefined' || data.anak_racikan == 'yes') continue; //another child	

			///sampai disini hedaer ketemu!			
			break;
		}
		var rowhdr = i;

		//cari kebawah, max 1000 row
		for (var j=rowhdr+1; j < 1000; j++) {
			var data999 = $('#detailResep').jexcel('getValue', 'A'+j);
			if (!data999 || data999 == null || data999 == '' || typeof data999 == 'undefined') break; //abis

			var data = JSON.parse( $('#detailResep').jexcel('getValue', 'A'+j));
			if (typeof data == 'undefined' || data.anak_racikan == 'yes') { //anak racikan
				var currsubtotal = $('#detailResep').jexcel('getValue', index_grid.col_subtotal+j);
				if (isNaN(currsubtotal) || currsubtotal == '') currsubtotal = 0;
				currsubtotal = parseFloat(currsubtotal);				
				//ada dua model: subtotal anak racikan x qty racikan (qty per dosis) atau subtotal apa adanya
				//bila qty per dosis maka subtotal sdh di kali qty hdr nya
				/**
				if (	this.is_anak_racikan_kali_header) {
					var qty_hdr = parseFloat($('#detailResep').jexcel('getValue', 'D'+rowhdr)); //qty
					currsubtotal = currsubtotal * qty_hdr;
				} 
				**/				

				//tambah ke subtotal racikan
				mysubtotal += currsubtotal;
			} else {
				break; //habis
			}
		}
		//setval
		$('#detailResep').jexcel('getCell', index_grid.col_subtotal+rowhdr).html(mysubtotal);		

		//gadipake dl, error
		/***
		//nyari header racikan
		for (var i=rownum-1; i > 0; i--) {
			console.log('rownum1:'+i);
			var data999 = $('#detailResep').jexcel('getValue', 'A'+i);
			if (!data999 || data999 == null || data999 == '' || typeof data999 == 'undefined') continue;

			var data = JSON.parse( $('#detailResep').jexcel('getValue', 'A'+i));
			if (typeof data == 'undefined' || data.anak_racikan == 'yes') continue; //another child			

			//row di hedear racikan
			if (isNaN(oldval) || oldval == '') oldval = 0;
			if (isNaN(newval) || newval == '') newval = 0;
			var oldsubtotal = $('#detailResep').jexcel('getValue', index_grid.col_subtotal+i);
			console.log('ori oldsubtotal:'+oldsubtotal);
			if (isNaN(oldsubtotal) || oldsubtotal == '') oldsubtotal = 0;
			//ada dua model: subtotal anak racikan x qty racikan (qty per dosis) atau subtotal apa adanya
			//bila qty per dosis maka subtotal sdh di kali qty hdr nya
			//if (	this.is_anak_racikan_kali_header) {
			//	var qty_hdr = parseFloat($('#detailResep').jexcel('getValue', 'D'+i)); //qty
			//	oldval = oldval * qty_hdr;
			//	newval = newval * qty_hdr;
			//	var newsubtotal = oldsubtotal - oldval + newval;
			//} else {
			//	var newsubtotal = oldsubtotal - oldval + newval;
			//}

			console.log('before:oldval='+oldval+',newval='+newval+'=='+oldsubtotal);
			var newsubtotal = oldsubtotal - oldval + newval;
			console.log('final:'+oldval+','+newval+'=='+newsubtotal);
			//setval
			////$('#detailResep').jexcel('getCell', index_grid.col_subtotal+i).html(newsubtotal);
			return true;
		}
		**/
			

	},

	checkRacikan: function (txt) {
		if (txt === undefined) 
			return false;
		else if (txt == null)
			return false;
		else
			return (txt.toLowerCase().substring(0,5) == 'racik');
	},


	//format return value untuk di kirim supaya standar bila ada perubahan kolom
	formatData: function (arr) {

		//kolom 0-5 fix !!!		
		var ret = new Object;
		var data = JSON.parse(arr[0]);
		ret.kode_brg = data.kode_brg;
		ret.raw = arr[0];
		ret.dijamin = arr[1];
		ret.nama_brg = arr[2];		
		ret.qty = arr[3];
		ret.satuan = arr[4];
		ret.harga_jual = arr[5];
		//bisa diubah sesuai settingan
		ret.tuslah = arr[map_index.col_tuslah];
		ret.subtotal = arr[map_index.col_subtotal];
		ret.signa = arr[map_index.col_signa];
		ret.satuanberi = arr[map_index.col_satuanberi];
		ret.waktuberi = arr[map_index.col_waktuberi];
		ret.acdc = arr[map_index.col_acdc];
		ret.instruksi = arr[map_index.col_instruksi];
		//ret. = arr[];

		return ret;
	},

	setDijamin: function (o) {
		//console.log("DIJAMIN?"+$('#firm_id').val());
		//var totalJamin = $('#vTotalJamin').val();
		//if (totalJamin == '') totalJamin = 0;
		if ($('#firm_id').val() == '') {
			//console.log('bukan jaminan');
			$(o).prop('checked',false);
		} else {
			//console.log('ini jaminan');
			Apotek.updateTotalBawah();
		}
		//console.log($(o).prop('checked'));
	},


	//===========END FUNGSI2 GRID RELATED=========================


	//============Isi detail pasien (bagian kiri)

	fillDataPasien: function (pdata) {
										//data pasien detail
										/**
										var html_pasien = '<b>'+ pdata.name_real +'</b><br/>'
											+ '<u>Sex:</u> ' + pdata.kelamin + '<br>'
											+ '<u>Tgl Lahir:</u> ' + pdata.date_birth + '<br>'
											+ '<u>Umur:</u> ' + pdata.umur + '<br>'+ '==========<br>'
											+'<u>Diag:</u> <br/>'+ pdata.icd + '<br>'
											+ '<u>Alergi:</u> <br/>' + pdata.alergi + '<br>==========<br>'											
											+'<u>No. RM:</u> '+ pdata.norm + '<br>'
											+'<u>No. Reg:</u> '+ pdata.no_reg + '<br>'
											+'<u>Bagian:</u> '+ pdata.dept + '<br>'
											+'<u>Dokter:</u> '+ pdata.dokter + '<br>'
											+'<u>Penjamin:</u> '+ pdata.penjamin + '<br>'
											+ '';
											**/

										if ( pdata.kelamin == 'Perempuan' ) icon_sex = 'images/female.gif';
										else icon_sex = 'images/male.gif';
										/**
										html_pasien = '<div class="col-xs-12 col-md-12"> \
																		<span class="h4"> \
																			<img src="'+icon_sex+'" style="margin-top:-4px;"/> \
																			'+pdata.name_real+', '+pdata.umur+' ( '+pdata.norm+' ) \
																		</span> \
																		<span style="display:block; font-size:.9em;"> <span class="small">ICD</span> <span class="text-danger small">'+pdata.icd+'</span></span> \
																	 	<span style="display:block; font-size:.9em; margin-top:-3px;"> <span class="small">AlERGI</span> <span class="text-danger small">'+pdata.alergi+'</span></span> \
																	 </div> \
										';

										$('#detailPasien').html(html_pasien);
										**/

										//baru
										if ( pdata.kelamin == 'Perempuan' ) img_sex = 'photo/female.jpg';
										else img_sex = 'photo/male.jpeg';
										$('#pat_name').html(pdata.name_real);
										$('#pat_norm').html(pdata.norm);
										$('#pat_sex').html(pdata.kelamin);
										$('#pat_umur').html(pdata.umur);
										$('#pat_alergi').html(pdata.alergi);
										$('#pat_icd').html(pdata.icd);
										$('#pat_img').attr('src',img_sex);

										var realArray = $.makeArray( pdata.gudang );
										$('#dept').empty();
										$.map( realArray, function( val, i ) {
										  $('#dept').append($('<option>').val(val.value).text(val.label));
										});													
										//console.log(data);
										if (realArray.length > 1)
											alert('Pastikan bagian asal obat sudah benar' + realArray.length);

										//data lain
										_REGPID = pdata.regpid;
										_PID = pdata.pid;
										$('#asal').val(pdata.asal);
										$('#firm_id').val(pdata.ifirm_id);
										$('#hcid').val(pdata.hcid);
										$('#dokter').val(pdata.dokter);
										$('#dr_id').val(pdata.doctor_id);										
	},
	//todo: setpasien untuk OTC

	setPatientOTC: function (nama, tgllahir, no_telp) {
		//reset datatable
		//init lagi
		var tbl = this.initDetailResep();

		//Set readonly a specific column		
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		    	if (col <= 3)
		      	$(cell).removeClass('readonly');
		    }
		});

		//cari umur
		dob = new Date(tgllahir);
		var today = new Date();
		var age = Math.floor((today-dob) / (365.25 * 24 * 60 * 60 * 1000));
		
		//dummy data
		$('#name_odc').val(nama);
		$('#no_telp_odc').val(no_telp);
		var data = { asal:'otc', name_real:nama, date_birth:tgllahir, kelamin:'', umur:age+ ' thn', icd:'', alergi:'', norm:'', no_resep:'', dokter:'', penjamin:'', regpid:-1, pid:0, dept:'', no_reg:''};
		Apotek.fillDataPasien(data);
		$('#dept').empty();
		$('#dept').append($('<option>').val(225).text('GDG Instalasi Farmasi'));

	},

	setPatient: function (regpid) {

		
		//reset datatable
		//init lagi
		var tbl = this.initDetailResep();

		//Set readonly a specific column
		
		$('#detailResep').jexcel('updateSettings', {
		    cells: function (cell, col, row) {
		    	if (col <= 3)
		      	$(cell).removeClass('readonly');
		    }
		});
		


		//isi data
		$.ajax({
			url			: _PATH+"/modules/apotek/",
			data 		: {cmd:'apiGetPatient', regpid:regpid, JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			beforeSend: function() {
				//Apotek.openModalLoading(tplModalLoading,'0');
			},
			complete: function() {
				//Apotek.closeModalLoading();
			},
			success 	: function(data) {										
										//console.log(data);

										//data pasien detail
										/**
										$('#detailPasien').html('<b>'+ data.name_real +'</b><br/>'
											+ '<u>Sex:</u> ' + data.kelamin + '<br>'
											+ '<u>Tgl Lahir:</u> ' + data.date_birth + '<br>'
											+ '<u>Umur:</u> ' + data.umur + '<br>'
											+'<u>Diag:</u> '+ data.icd + '<br>'
											+ '<u>Alergi:</u> ' + data.alergi + '<br>==========<br>'											
											+'<u>No. RM:</u> '+ data.norm + '<br>'
											+'<u>No. Reg:</u> '+ data.no_reg + '<br>'
											+'<u>Bagian:</u> '+ data.dept + '<br>'
											+'<u>Dokter:</u> '+ data.dokter + '<br>'
											+'<u>Penjamin:</u> '+ data.penjamin + '<br>'
											+ ''
											);
										**/
										Apotek.fillDataPasien(data);

										//isi bagian / gudang
										//hrs gini, ubah jd array dl
										/**
										var realArray = $.makeArray( data.gudang );
										$('#dept').empty();
										$.map( realArray, function( val, i ) {
										  $('#dept').append($('<option>').val(val.value).text(val.label));
										});													
										//console.log(data);
										if (realArray.length > 1)
											alert('Pastikan bagian asal obat sudah benar' + realArray.length);

										//data lain
										_REGPID = data.regpid;
										_PID = data.pid;
										$('#asal').val(data.asal);
										$('#firm_id').val(data.ifirm_id);
										$('#hcid').val(data.hcid);
										$('#dokter').val(data.dokter);
										$('#dr_id').val(data.doctor_id);
										**/

								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Something wrong while updating patient data!');
										return false;
								},
			async			: false,
			cache			: false
		});

		
	},


	openModalLoading: function(tpl, addID='') {
		alert('load1');
  	if ( tpl ) {
  		tpl = eval(tpl);
  		// set modal content dari template
			$('#myModalLoading'+addID).find('.modal-content').html(tpl.innerHTML.trim());

			// setting ini agar modal tidak bisa di close menggunakan keyboard / klik background
			// setiap halaman mungkin akan beda kebutuhannya, jadi setting ini optional / tidak harus selalu ada
			$('#myModalLoading'+addID).modal({backdrop: 'static', keyboard: false});

			// show modal
			$('#myModalLoading'+addID).modal('show');
  	} else {
  		alert('Template cannot be null');
  		return false;
  	}
  },

  closeModalLoading: function() {
  	setTimeout(function(){
			$('#myModalLoading').modal('hide');
			$('#myModalLoading0').modal('hide');
			$("body.modal-open").removeAttr("style");
  		$("body").removeClass("modal-open");
  	},333);

  	// init tooltip
		$('[rel=tooltip]').tooltip();
		alert('closing ...');
  },

  checkDailyDose: function()
  {
		//isi data
		$.ajax({
			//url			: _PATH+"/../../?mod=resep_pasien_noheader&cmd=newResepIP",
			url			: _PATH+"/modules/apotek/?cmd=checkDailyDose",
			data 		: {JWT:_JWT},
			dataType	: 'JSON',
			type 			: 'GET',
			beforeSend: function() {
				//Apotek.openModalLoading(tplModalLoading,'0');
			},
			complete: function() {
				//Apotek.closeModalLoading();
			},
			success 	: function(data) {										
										//console.log(data);
										if (data.ip > 0)
											$('#checkip').attr('class','notf');
										else
											$('#checkip').attr('class','');

										if (data.op > 0)
											$('#checkop').attr('class','notf');
										else
											$('#checkop').attr('class','');

								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										alert('Something wrong while checking daily dose!');
										return false;
								},
			async			: false,
			cache			: false
		}); 

		setTimeout("Apotek.checkDailyDose()",15000); 	
  	/**
    $.post("?mod=resep_pasien_noheader&cmd=newResepIP", { }, 
      function(data){
        if(document.getElementById('tipe_rawat').value=='ip')
          document.getElementById('autoRefreshResepIP').innerHTML = data;
        else
          document.getElementById('autoRefreshResepIP').innerHTML = '';

        if((data.trim()!='') && (is_sounded) && (document.getElementById('tipe_rawat').value=='ip')){
          $.fn.soundPlay({url: 'assets/alert_resep.mp3', playerId: 'embed_player', command: 'play'});
        }
    });

    if(document.getElementById('tipe_rawat').value=='ip') {
      is_loaded_ip = true;
      is_loaded_op = false;
      setTimeout("setAutoRefreshResepIP()",10000); 
    } 
    **/
  },

};




//===========FUNGSI DI POPUP SELECT PASIEN

var modalLoaded = false;


//=====================SETTING UNTUK DETAIL RESEP GRID

//combo waktu pemakain
var comboWaktuBeri = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        $(cell).html(value);
        $(cell).removeClass('edition');
        return value;
    },
    openEditor : function(cell, empty, e) {
    	//console.log(e);
        // Get current content
        var html = $(cell).html();
        //split
        var vals = $(cell).html().split(',');

        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        

        $(cell).addClass('edition');
        
        
        // Create the editor
        var editor = document.createElement('select');        
        //$(editor).prop('class', 'editor');
        $(editor).addClass('editor');
        //$(editor).addClass('chosen-select');
        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
        });

        $(editor).prop('id', 'comboWaktu');
        $(editor).prop('data-placeholder','Pilih waktu beri');
        $(editor).prop('multiple', 'multiple');

        $.each(waktuberi, function (idx, val) {
        	var sel = '';
        	$.each(vals, function (k,v) {
        		if (v == val){ 
        			sel = 'selected';
        			//console.log(v+':'+val);
        		}
        		
        	});
        	$(editor).append($("<option "+sel+"></option>").val(val).html(val));
        });
        //$(editor).val(html);
        //$(editor).chosen({});
        //console.log(editor);
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}

//combo satuan
var comboKodeSatuan = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        $(cell).html(value);
        $(cell).removeClass('edition');
        return value;
    },
    openEditor : function(cell, empty, e) {
    	//console.log(e);
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        

        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        //$(editor).css('width', 80);
        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
        });

        $(editor).prop('id', 'kode_satuan');

        $(editor).autocomplete({
          source: list_satuan_racikan,
          minLength: 1,
                  
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}


//combo acdc
var comboLain = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        $(cell).html(value);
        $(cell).removeClass('edition');
        return value;
    },
    openEditor : function(cell, empty, e) {
    	//console.log(e);
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        

        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        //$(editor).css('width', 80);
        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
        });

        $(editor).prop('id', 'comboLain');

        $(editor).autocomplete({
          source: acdc,
          minLength: 1,
                  
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}

//combo waktuberi
var cbWaktuBeri = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        $(cell).html(value);
        $(cell).removeClass('edition');
        return value;
    },
    openEditor : function(cell, empty, e) {
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	//var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        

        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        $(editor).css('width', 200);
        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
        });

        $(editor).prop('id', 'waktuberi');

        $(editor).autocomplete({
          source: waktuberi_all,
          minLength: 1,
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}

//combo instruksi pemberian
var comboInstruksi = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        $(cell).html(value);
        $(cell).removeClass('edition');
        return value;
    },
    openEditor : function(cell, empty, e) {
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        

        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        $(editor).css('width', 200);
        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
        });

        $(editor).prop('id', 'mysatuan');

        $(editor).autocomplete({
          source: instruksi,
          minLength: 1,
          /*
          select: function( event, ui ) {
          	$(cell).html(ui.item.id);
          } 
          */                     
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}

//combo satuan pakai
var comboSatuanPakai = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();        
        /**        
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	
      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        
      	if (!olddata.signaChanged) {
      		olddata.signa = value;
      		$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));
      	}
      	**/
        
        $(cell).html(value);

        // Close edition
        $(cell).removeClass('edition');
        //Apotek.editorSigna = false;

        // Save history
        return value;
    },
    openEditor : function(cell, empty, e) {
    		//Apotek.editorSigna = true;
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	

      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        
      	//olddata.signaChanged = false;
      	//$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));


        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        $(editor).css('width', 150);

        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
            //console.log('blurred');
        });


        $(editor).prop('id', 'mysatuan');

        $(editor).autocomplete({
          source: _PATH + "/modules/apotek/?cmd=apiCariSatuanPakai&kode_brg="+olddata.kode_brg,
          minLength: 1,
          select: function( event, ui ) {
          	$(cell).html(ui.item.id);
          	//olddata.signa = ui.item.id;
          	//olddata.signaChanged = true;
          	//$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));
          }                      
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value !== "undefined")
    		$(cell).html(value);

        return false;	
    }
}

//signa
var myComboBox = {
    closeEditor : function(cell, save) {    		
        var value = $(cell).find('.editor').val();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	
      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        
      	if (!olddata.signaChanged) {
      		olddata.signa = value;
      		$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));
      	}
        
        $(cell).html(value);

        // Close edition
        $(cell).removeClass('edition');
        Apotek.editorSigna = false;

        // Save history
        return value;
    },
    openEditor : function(cell, empty, e) {
    		Apotek.editorSigna = true;
        // Get current content
        var html = $(cell).html();
        var rownum = $(cell).prop('id').split('-');
        rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1          	
      	var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));        
      	olddata.signaChanged = false;
      	$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));

        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        //$(editor).prop('class', 'ac_input ainput_kodebrg');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        //$(editor).css('width', $(cell).width());        
        $(editor).css('width', 150);

        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
            //console.log('blurred');
        });


        $(editor).prop('id', 'mysigna');

        $(editor).autocomplete({
          source: signa,
          minLength: 1,
          select: function( event, ui ) {
          	$(cell).html(ui.item.id);
          	olddata.signa = ui.item.id;
          	olddata.signaChanged = true;
          	$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(olddata));
          }                      
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {        
    	if ( value === "undefined") {    		
    		//console.log(value);
    	} else {
    		$(cell).html(value);
    		//console.log('ada nilainya?');
    		//console.log(typeof value);
    	}
    	//console.log($(cell));
    	
        return false;	
    }
}


//autocomplete nama obat, custom cell grid
var spectrumEditor = {
    // Methods
    closeEditor : function(cell, save) {    		
        // Get value
        var value = $('#ainput_kodebrg').val();        

        //console.log('closing:' + value);
        
        // Set visual value
        if ((save && Apotek.isSelected) || Apotek.checkRacikan(value)) {
          $(cell).html(value);
          Apotek.isSelected = false;
          //console.log('closed: changed');
        } else {
        	value = Apotek.oldSelect;
        	$(cell).html(value);
        	//console.log('closed: not changed'+ save + ':' + Apotek.isSelected);
        }

        // Close edition
        $(cell).removeClass('edition');
        $(cell).removeClass('ac_input ainput_kodebrg');



        // Save history
        return value;
    },
    openEditor : function(cell, empty, e) {
        // Get current content
        var html = $(cell).html();
        Apotek.oldSelect = html;
        Apotek.isSelected = false;
       
        $(cell).addClass('edition');
        // Create the editor
        var editor = document.createElement('input');
        $(editor).prop('class', 'ac_input ainput_kodebrg');
        $(editor).val(html);
        $(editor).prop('class', 'editor');
        $(editor).css('width', $(cell).width());        

        
        // Close editor handler
        $(editor).blur(function () {
            $('#' + $.fn.jexcel.current).jexcel('closeEditor', $(cell), true);
            $(cell).html(html);
            //console.log('editor blurred.')
        });


        $(editor).attr('id', 'ainput_kodebrg');

        $(editor).autocomplete({
          source: _PATH + "/modules/apotek/?cmd=apiCariObat&regpid="+_REGPID+"&kode_gk="+$("#dept").val(),
          minLength: 3,
          select: function( event, ui ) {
            //console.log( "Selected: " + ui.item.value + " aka " + ui.item.id );
						//check user select
						Apotek.isSelected = true;            
            //set kode_brg
            rownum = $(cell).prop('id').split('-');
            rownum[1] = parseInt(rownum[1]) + 1; //mulai dari 1
            //set kode_satuan
            //$('#detailResep').jexcel('getCell','E'+rownum[1]).html('<input type="hidden" value="'+ui.item.satuan+'">'+ui.item.satuan);
            $('#detailResep').jexcel('getCell','E'+rownum[1]).html(ui.item.satuan);
            //cari detail data obat
						$.ajax({
							url			: _PATH+"/modules/apotek/",
							data 		: {cmd:'apiCariObatDetail',kode_brg:ui.item.id, regpid:_REGPID, dept:$('#dept').val(), asal:$('#asal').val(), firm_id:$('#firm_id').val(), hcid:$('#hcid').val(), JWT:_JWT},
							dataType	: 'JSON',
							type 			: 'GET',
							beforeSend: function() {
								//Apotek.openModalLoading(tplModalLoading,'0');
							},
							complete: function() {
								//Apotek.closeModalLoading();
							},
							success 	: function(data) {										
														//console.log(data);
														//console.log('ini data:'+ $('#detailResep').jexcel('getValue','A'+rownum[1]));
														var olddata = JSON.parse($('#detailResep').jexcel('getValue','A'+rownum[1]));
														//copy
														data[0].random = olddata.random;
														if (olddata.anak_racikan == 'yes') data[0].anak_racikan = olddata.anak_racikan;
														//raw data
														$('#detailResep').jexcel('setValue','A'+rownum[1], JSON.stringify(data[0]));
														//isi kolom lain
														$('#detailResep').jexcel('getCell',index_grid.col_harga_jual+rownum[1]).html(data[0].harga);
														var hdrqty = 1;
														if ( Apotek.is_anak_racikan_kali_header) {
															hdrqty = Apotek.getHeaderQty(rownum[1]);
															if (hdrqty ==0) hdrqty = 1;
														}																	
														//update subtotal
														var subtotal = Apotek.hitungSubtotal(rownum[1], hdrqty);
														var oldsubtotal = $('#detailResep').jexcel('getValue', index_grid.col_subtotal+rownum[1]);
														$('#detailResep').jexcel('getCell', index_grid.col_subtotal+rownum[1]).html(subtotal);						
														////Apotek.updateSubtotalRacikan(rownum[i], oldsubtotal, subtotal);
														//otomatis dijamin
														if ($('#firm_id').val() != '') {
															//console.log('ada penjamin');
															$('#detailResep').jexcel('setValue','B'+rownum[1], 1);
														}


												},
							error 		: function(xhr, ajaxOptions, thrownError) {														
														alert('Error while querying item data!');
														return false;
												},
							async			: true,
							cache			: false
						});			


          }                      
        });                    
        $(editor).autocomplete("option","appendTo", "#"+($(cell).parent()).attr('id'));
        
        //$(editor).prop('type', 'text');
        $(cell).html(editor);
        $(editor).focus();        
    },
    getValue : function(cell) {
        return $(cell).html();
    },
    setValue : function(cell, value) {
        $(cell).html(value);
        //console.log('set: '+ value);
        
        return false;
    }
}

//=================================================================
//kalau merubah kolom grid sesuaikan dengan settingan dibawah ini

function onChangeSat(obj, index, oldval, newval) {
	//console.log(obj);
}

//Type kolom Resep
var tipe = [								
          {type:'hidden'}, //data
          {type:'checkbox', onChange: 'Apotek.setDijamin(this)'},
          {type: 'text', editor:spectrumEditor},
          {type:'numeric'},
          {type:'text', editor:comboKodeSatuan},
          {type:'numeric'},
          {type:'numeric'},
          {type:'numeric'},
          {type:'text', editor:myComboBox},
          {type:'text', editor:comboSatuanPakai},
          {type:'text', editor:cbWaktuBeri},
          {type:'text', editor:comboLain},
          {type:'text', editor:comboInstruksi }
      ];        

//lebar kolom, sesuaikan dgn diatas
var size_grid = [ 60, 260, 50, 50, 70, 60, 80, 90, 70, 100, 110, 200 ];
//var size_grid = [ '5%', '15%', '10%', '10%', '10%', '10%', '10%', '10%', '10%', '10%', '10%', '10%' ];
var align_grid = [ '', '', 'left', 'right', '', 'right', 'right', 'right','', '', '', 'left', 'left' ];


var index_grid = {
	'col_harga_jual' : 'F', //nomor kolom harga jual
	'col_tuslah' : 'G',
	'col_subtotal' : 'H',
	'col_signa' : 'I',
	'col_satuanberi' : "J",
	'col_waktuberi' : "K",
	'col_acdc' : "L",
	'col_instruksi' : "M",

};

//kolom name to index name, mulai dari 0
var map_index = {
	'col_harga_jual' : '5', //nomor kolom harga jual
	'col_tuslah' : '6',
	'col_subtotal' : '7',
	'col_signa' : '8',
	'col_satuanberi' : '9',
	'col_waktuberi' : '10',
	'col_acdc' : '11',
	'col_instruksi' : '12',
};

var data = [];

//=============================GENERAL


$(document).ready(function(){
	Apotek.init();

	$(document).on('mousedown', function(ev){
		//console.log('mousedown');
		//ev.preventDefault();
	})

	//save sekalian check
	$('#btnSave').click(function (){
		var ret = new Object;
		var data = $('#detailResep').jexcel('getData', false);
		var okay = true;
		var cek = new Object;

		//fungsi formatData untuk membaut format data sesuai std
		$.each(data, function (idx,val) {
			//console.log(val);
			if (val[0] != '') {
				var myidx = JSON.parse(val[0]);
				if (typeof cek[myidx.kode_brg] !== 'undefined') { //sudah ada?
					alert('Item obat tidak boleh double ('+val[2]+')');
					okay = false;
					return false;
				}
				cek[myidx.kode_brg] = myidx.kode_brg;

				if (myidx.anak_racikan == 'yes') {
					if (typeof ret[myidx.random]["child"] === 'undefined') {
						ret[myidx.random] = new Object;
						ret[myidx.random]["child"] = [];
					}
					ret[myidx.random]["child"].push(Apotek.formatData(val));
				} 
				else {
					//check signa
					if (val[map_index.col_signa] == '') {
						alert('Harap mengisi signa ' + val[2]);
						okay = false;
						return false;
					}
					//check qty
					if (val[3] == '') {
						alert('Harap mengisi Jumlah ' + val[2]);
						okay = false;
						return false;						
					}
					var data2 = new Object;
					data2["header"] = Apotek.formatData(val);
					data2["child"] = [];						
					if (Apotek.checkRacikan(val[2])) {
						data2.is_racikan = true;
					}
					else {
						data2.is_racikan = false;	
					} 					
					ret[myidx.random] = data2;
				}
			}
			
		});

		if (!okay) {
			return;
		}

		if (!confirm('Save ?')) {
			return;
		}
		//console.log(ret);



		//main data, obat,pasien etc
		var maindata = new Object;
		maindata.hcid = $('#hcid').val();
		maindata.firm_id = $('#firm_id').val();
		maindata.nama_pasien = $('#name_odc').val();
		maindata.no_telp = $('#no_telp_odc').val();
		maindata.asal = $('#asal').val();
		maindata.dept = $('#dept').val();
		maindata.tgl_resep = $('#lbl_tglresep').html();
		maindata.pid = _PID;
		maindata.regpid = _REGPID;
		maindata.jwt = _JWT;
		maindata.kode_trans_daily = _KODE_TRANS_DAILY;
		maindata.totalbayar = $('#vTotalBayar').val();
		maindata.totaljamin = $('#vTotalJamin').val();
		maindata.totaltuslah = $('#vTotalTuslah').val();
		maindata.dr_id = $('#dr_id').val();
		maindata.dokter = $('#dokter').val();
		maindata.item = ret;
		maindata.rawdata = data;
		//console.log($('#tgl_resep'));

		//var jsondata = JSON.stringify(maindata);

		//console.log(maindata);alert('test');return;
		$.ajax({
			url			: _PATH+"/modules/apotek/",
			data 		: {cmd:'apiSave', JWT:_JWT, data: maindata},
			dataType	: 'JSON',
			type 			: 'POST',
			success 	: function(data) {
										//console.log(data);
										if (data.status != 'ok') {
											alert(data.msg);
										} else {
											alert('Saved.');
											window.open(data.url+'cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='+data.id,'popUpWindow','height=500,width=400,left=100,top=100,resizable=yes,scrollbars=yes,toolbar=yes,menubar=no,location=no,directories=no, status=yes');
											//location.replace(data.url+'cetak.php?mod=resep_pasien_noheader&cmd=print_penjualan_resep&kode_trans='+data.id);
											//location.replace("#templates/v5/modules/apotek/?rnd="+Math.floor((Math.random() * 100000) + 1));
											//location.replace("#templates/v5/modules/apotek/");
											location.reload();
											//Apotek.initDetailResep();
											//Apotek.updateTotalBawah();

											/**
											this.initTableGrid(data_resep);

											Apotek.updateTotalBawah();

											//set focus
											//console.log('set focus');
											$.fn.jexcel.current = 'detailResep';			
											$('#detailResep').jexcel('updateSelection', $('#detailResep').jexcel('getCell','C1'), $('#detailResep').jexcel('getCell','C1'));
											$.fn.jexcel.selectedCell = $('#detailResep').jexcel('getCell','C1');
											*/

										}
										
								},
			error 		: function(xhr, ajaxOptions, thrownError) {
										//console.log(xhr);
										alert('Error while save data!');
										return false;
								},
			async			: true,
			cache			: true
		});			



	});

	Apotek.checkDailyDose();

});
