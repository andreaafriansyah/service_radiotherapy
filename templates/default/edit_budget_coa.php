<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<!-- start detail.html -->
<html>
<head>
<title>teraMedik : Healthcare Informatics</title>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
 <!-- start head.html -->

    <!-- B: V3 -->
	<style type="text/css">
      @import url("assets/styles/reset.css");
      @import url("assets/styles/frame.css");
    </style>
	<style type="text/css" media="print">
      @import url("assets/styles/print.css");
    </style>
    <link title=win2k-1 media=all href="images/calendar2-blue.css" type=text/css rel=stylesheet>
    
	<script src="images/calendar2.js" type="text/javascript"></script>
    <script src="images/calendar2-en.js" type="text/javascript"></script>
    <script src="images/calendar2-start.js" type="text/javascript"></script>
    <script src="images/adm.js"></script>
    <script language="JavaScript" src="images/popUp.js"></script>
    
    <script type="text/javascript" src="assets/scripts/jquery.js" language="javascript"></script>
    <!--script type="text/javascript" src="assets/scripts/jquery-1.4.2.min.js" language="javascript"></script-->
    <script type="text/javascript" src="assets/scripts/freezetables.js" language="javascript"></script>
    <script type="text/javascript" src="assets/scripts/droppy.js" language="javascript"></script>
    <script type="text/javascript" src="assets/scripts/jquery.json-2.2.js"></script>
	<script type="text/javascript" src="assets/scripts/jquery.hotkeys.js"></script>
	<!--script type="text/javascript" src="assets/scripts/shortcut.js" language="javascript"></script-->
	<script type="text/javascript" src="assets/scripts/jquery.validate.js"></script>
		
	<!-- auto complete text box -->
    <script src="assets/scripts/bsn.AutoSuggest_2.1.3.js"></script>
    <link rel="stylesheet" type="text/css" href="assets/styles/autosuggest_inquisitor.css">
	
    <link rel="stylesheet" href="assets/styles/autocomplete_cx.css" type="text/css" />
    <script type="text/javascript" src="assets/scripts/autocomplete_custom_by_cx.js"></script>
    <script type="text/javascript">
    
      window.onload = function(){
        $("tr:nth-child(even)").addClass("even");
        $("tr:nth-child(odd)").addClass("odd");
      };
    
      $(document).ready(function() {
        $('.submenu').droppy();
            $("#listing tr:odd").addClass("odd"); 
            $("#listing tr:even").addClass("even"); 	
      });
    </script>
    <!-- E: V3 -->
    
<!-- end head.html -->

</head>
<body>

  

 <!-- start one_var -->
<!-- start module_name -->
<!-- end module_name -->

<!-- end one_var --><!-- start one_var -->
<!-- start top_menu -->
<!-- end top_menu -->
<!-- end one_var -->
<!-- start one_var -->
<!-- start one_var -->
<h1>Edit Budget COA</h1>
<!-- end one_var --><!-- start one_var -->

		<script language="javascript">
		function do_submit_form(frm)
		{
		if (!checkBlankText(frm.coaid)) return false;
if (!checkBlankText(frm.bmonth)) return false;
if (!checkBlankText(frm.bval)) return false;

		  
			if (confirm('Save Data ?')) frm.submit();
		}
		</script>
		<center><FORM METHOD=POST ACTION="" ENCTYPE="multipart/form-data" name="auto_frm">
		<TABLE bordercolor='#8CACBB' CELLPADDING='3' cellspacing='1' width="50%" id="normaltext" >
<TR ><TD align=left class="rowB" width="1%" nowrap="nowrap">COA :</TD><TD align=left class="rowA"> <select name="coaid" class=formfield>
<option></option>
<option value='4284'>100000 AKTIVA</option>
<option value='4285'>110000 AKTIVA LANCAR</option>
<option value='4286'>111000 KAS DAN BANK</option>
<option value='4287'>111100 BANK MANDIRI IDR (7789)</option>
<option value='4288'>111101 CHEQUE CTRL A/C MANDIRI IDR (7789)</option>
<option value='4802'>111102 BANK MANDIRI TBM (779)</option>
<option value='4830'>111103 CHEQUE CTRL A/C MANDIRI TBM (779)</option>
<option value='4289'>111120 BANK MUTIARA IDR (7001)</option>
<option value='4831'>111121 CHEQUE CTRL A/C MUTIARA IDR (7001)</option>
<option value='4291'>111122 BANK MUTIARA USD (0002)</option>
<option value='4836'>111123 CHEQUE CTRL A/C MUTIARA USD (0002)</option>
<option value='4290'>111130 BANK BCA IDR (781-8)</option>
<option value='4834'>111131 CHEQUE CTRL A/C  BCA IDR (781-8)</option>
<option value='4294'>111132 BANK BCA USD (088-8)</option>
<option value='4832'>111133 CHEQUE CTRL A/C  BCA USD (088-8)</option>
<option value='4293'>111134 BANK BCA IDR (6588)</option>
<option value='4815'>111135 CHEQUE CTRL A/C  BCA IDR (6588)</option>
<option value='4835'>111136 BANK BCA IDR (8858)</option>
<option value='4841'>111137 CHEQUE CTRL A/C  BCA IDR (8858)</option>
<option value='4905'>111140 BANK BNI IDR (4446)</option>
<option value='4908'>111141 CHEQUE CRTL A/C BNI IDR (4446)</option>
<option value='4909'>111142 BANK BNI IDR (4466)</option>
<option value='4910'>111143 CHEQUE CRTL A/C BNI IDR (4466)</option>
<option value='4911'>111144 BANK BNI IDR (4447)</option>
<option value='4912'>111145 CHEQUE CRTL A/C BCA IDR (4447)</option>
<option value='4296'>111190 KAS KECIL</option>
<option value='4297'>111200 PETTY CASH-GENERAL AFFAIR</option>
<option value='4295'>111202 PETTY CASH-RADIOLOGI</option>
<option value='4833'>111204 PETTY CASH-LABORATORIUM</option>
<option value='4298'>111210 PETTY CASH-PHARMACY</option>
<option value='4299'>111220 PETTY CASH-HOUSE KEEPING</option>
<option value='4300'>111230 PETTY CASH-MARKETING</option>
<option value='4301'>111240 KASIR BILLING PASIEN</option>
<option value='4302'>111250 KASIR LAIN</option>
<option value='4303'>112000 DEPOSIT</option>
<option value='4304'>112100 DEPOSIT REGULAR</option>
<option value='4305'>112110 DEPOSIT ON CALL</option>
<option value='4306'>112120 DEPOSIT PAYMENT EQUIPMENT</option>
<option value='4307'>113000 SUPPLY DAN PERSEDIAAN</option>
<option value='4308'>113100 PERSEDIAAN - FARMASI</option>
<option value='4309'>113110 PERSEDIAAN - BARANG HABIS PAKAI</option>
<option value='4310'>113120 PERSEDIAAN - LAB</option>
<option value='4311'>113130 PERSEDIAAN - RADIOLOGY</option>
<option value='4813'>113140 PERSEDIAAN - BARANG UMUM</option>
<option value='4846'>113150 PERSEDIAAN - RETURN TO SUPPLIER</option>
<option value='4312'>114000 PIUTANG</option>
<option value='4313'>114100 PIUTANG PERUSAHAAN PENJAMIN</option>
<option value='4765'>114105 PIUTANG BELUM DITAGIH</option>
<option value='4314'>114110 PIUTANG PASIEN PRIBADI</option>
<option value='4860'>114112 PIUTANG DOKTER</option>
<option value='4861'>114114 PIUTANG KARYAWAN</option>
<option value='4892'>114116 PINJAMAN SEMENTARA</option>
<option value='4893'>114118 ACCOUNT  RECEIVABLE IDR - PEMEGANG SAHAM</option>
<option value='4898'>114120 PIUTANG TENANT</option>
<option value='4317'>114140 TEMPORARY CLEARING</option>
<option value='4318'>114150 CREDIT CARD CTRL  A/CS</option>
<option value='4320'>115000 PIUTANG LAIN DAN UANG MUKA</option>
<option value='4321'>115100 UANG MUKA PEMBELIAN</option>
<option value='4323'>115120 PIUTANG PEGAWAI</option>
<option value='4862'>115130 UANG MUKA LAIN</option>
<option value='4327'>116000 PEMBAYARAN DI MUKA</option>
<option value='4328'>116100 ADVANCE-CONSTRUCTION</option>
<option value='4335'>116110 ADVANCE-OPERATION</option>
<option value='4337'>117000 BIAYA DIBAYAR DI MUKA</option>
<option value='4338'>117100 BIAYA DIBAYAR DI MUKA - ASURANSI</option>
<option value='4339'>117110 PREPAID-RENTAL</option>
<option value='4340'>117120 BIAYA DIBAYAR DI MUKA LAINNYA</option>
<option value='4341'>118000 PAJAK DIBAYAR DI MUKA</option>
<option value='4342'>118100 PPN MASUKKAN</option>
<option value='4343'>118110 VAT IN-BUILDING</option>
<option value='4344'>118120 VAT IN-MECHANICAL/ELECTRICAL</option>
<option value='4345'>118130 VAT IN-APPLIANCES</option>
<option value='4348'>118160 PPH PASAL 23/26</option>
<option value='4899'>118170 PPH FINAL</option>
<option value='4350'>120000 AKTIVA TETAP</option>
<option value='4351'>121000 TANAH DAN GEDUNG</option>
<option value='4863'>121105 TANAH</option>
<option value='4352'>121110 GEDUNG</option>
<option value='4353'>121120 AKM PENYUSUTAN GEDUNG</option>
<option value='4864'>121130 CONSTRUCTION IN PROGRESS</option>
<option value='4354'>122000 FURNITURE DAN PERALATAN &amp; KENDARAAN</option>
<option value='4355'>122100 PERALATAN MEDIS</option>
<option value='4356'>122110 AKM PENYUSUTAN PERALATAN MEDIS</option>
<option value='4357'>122120 PERALATAN UMUM</option>
<option value='4358'>122130 AKM PENYUSUTAN PERALATAN UMUM</option>
<option value='4359'>122140 FURNITURE &amp; FIXTURES</option>
<option value='4360'>122150 AKM PENYUSUTAN FURNITURE &amp; FIXTURE</option>
<option value='4361'>122160 OFFICE  EQUIPMENT</option>
<option value='4362'>122170 AKM PENYUSUTAN OFFICE  EQUIPMENT</option>
<option value='4363'>122180 KITCHEN EQUIPMENT</option>
<option value='4364'>122190 ACCUM. DEPN - KITCHEN EQUIPMENT</option>
<option value='4365'>122200 HOUSEKEEPING EQUIPMENT</option>
<option value='4366'>122210 ACCUM. DEPN - HOUSE KEEPING EQUIPMENT</option>
<option value='4367'>122220 KENDARAAN BERMOTOR</option>
<option value='4368'>122230 AKM PENYUSUTAN KENDARAAN BERMOTOR</option>
<option value='4369'>122240 HARDWARES</option>
<option value='4370'>122250 AKM PENYUSUTAN HARDWARES</option>
<option value='4371'>123000 ASSET LAIN</option>
<option value='4373'>123110 AKTIVA TETAP LAIN</option>
<option value='4374'>123120 AKM PENYUSUTAN AKTIVA TETAP LAIN</option>
<option value='4392'>200000 HUTANG</option>
<option value='4393'>210000 CURRENT LIABILITIES</option>
<option value='4394'>211000 HUTANG LANCAR</option>
<option value='4395'>211100 HUTANG DAGANG UMUM</option>
<option value='4396'>211110 HUTANG DAGANG ALAT MEDIS</option>
<option value='4767'>211120 HUTANG DAGANG BELUM DIAKUI</option>
<option value='4865'>211140 ACCOUNT PAYABLE IDR</option>
<option value='4866'>211150 ACCOUNT PAYABLE USD</option>
<option value='4397'>212000 A/P - TAX</option>
<option value='4398'>212100 HUTANG PAJAK PPN KELUARAN</option>
<option value='4400'>212120 HUT PAJAK PPH PASAL 21</option>
<option value='4401'>212130 A/P - INCOME TAX 21 DOKTER</option>
<option value='4402'>212140 HUT PAJAK PPH PASAL 23/26</option>
<option value='4867'>212150 HUT PPh 19</option>
<option value='4405'>212170 HUT PAJAK FINAL</option>
<option value='4407'>212190 HUT PAJAK LAIN-LAIN</option>
<option value='4430'>215000 BIAYA YANG MASIH HARUS DIBAYAR</option>
<option value='4431'>215100 BIAYA YANG MASIH HARUS DIBAYAR</option>
<option value='4432'>216000 DUES TO CORPORATE SHAREHOLDERS</option>
<option value='4433'>216100 DUE TO SHAREHOLDER  IDR</option>
<option value='4868'>216105 DUE TO SHAREHOLDER USD</option>
<option value='4434'>216110 DUES TO CORPORATE GROUP</option>
<option value='4436'>217000 HUTANG LANCAR LAIN</option>
<option value='4437'>217100 UANG MUKA PASIEN / DEPOSITO PERAWATAN</option>
<option value='4438'>217110 HUTANG JAMINAN ASURANSI</option>
<option value='4423'>217112 HUTANG DANA PENSIUN</option>
<option value='4424'>217114 HUTANG JANGKA PENDEK LAIN-LAIN</option>
<option value='4439'>217120 HUTANG DAGANG LAIN-LAIN</option>
<option value='4440'>217130 HUTANG KONSINYASI OBAT</option>
<option value='4441'>217140 HUTANG JASA DOKTER</option>
<option value='4416'>217145 HUTANG JASA DOKTER BELUM DIAKUI</option>
<option value='4442'>217150 HUTANG GAJI KARYAWAN</option>
<option value='4773'>217155 HUTANG PINJAMAN KARYAWAN</option>
<option value='4820'>217160 PENDAPATAN YANG DITANGGUHKAN</option>
<option value='4853'>217170 HUTANG JAMSOSTEK</option>
<option value='4803'>218000 HUTANG JANGKA PANJANG</option>
<option value='4804'>218100 HUTANG BANK I</option>
<option value='4821'>218110 HUTANG BANK II</option>
<option value='4771'>218120 HUTANG KMK I</option>
<option value='4425'>218130 HUTANG KMK II</option>
<option value='4427'>218140 HUTANG KMK III</option>
<option value='4772'>218150 HUTANG KMK IV</option>
<option value='4443'>300000 MODAL</option>
<option value='4444'>310000 MODAL</option>
<option value='4445'>311000 MODAL SAHAM</option>
<option value='4447'>311110 MODAL DISETOR</option>
<option value='4448'>311120 CAPITAL STOCK GROUP B</option>
<option value='4449'>311130 CAPITAL STOCK-DOCTOR GROUP</option>
<option value='4450'>311140 CAPITAL STOCK A</option>
<option value='4452'>314000 SUBSCRIPTION STOCK</option>
<option value='4456'>315000 LABA/RUGI</option>
<option value='4457'>315100 LABA/RUGI TAHUN LALU</option>
<option value='4459'>315200 LABA/RUGI TAHUN BERJALAN</option>
<option value='4460'>400000 PENDAPATAN</option>
<option value='4461'>410000 PENDAPATAN RAWAT JALAN</option>
<option selected='selected' value='4463'>410010 CONSULTANT.FEE-OUTPATIENT</option>
<option value='4486'>410020 TINDAKAN MEDIS - OUTPATIENT</option>
<option value='4509'>410030 TINDAKAN OPERASI - OUTPATIENT</option>
<option value='4533'>410040 PENDAPATAN KAMAR PERAWATAN - OUTPATIENT</option>
<option value='4536'>410050 SEWA INCUBATOR-OUTPATIENT</option>
<option value='4539'>410060 SEWA KAMAR OPERASI - OUTPATIENT</option>
<option value='4541'>410070 SEWA KAMAR BERSALIN - OUTPATIENT</option>
<option value='4543'>410080 INTENSIVE CARE CHARGES - OUTPATIENT</option>
<option value='4545'>410090 EMERGENCY ROOM - OUTPATIENT</option>
<option value='4553'>410100 MEDICAL OFFICER CONSULTATION - OUTPATIENT</option>
<option value='4776'>410110 OTHER INCOME-OUT PATIENT</option>
<option value='4778'>410120 CONSULTATION SPECIALIST - O/PATIENT</option>
<option value='4781'>410130 MEDICAL REPORT - O/PATIENT</option>
<option value='4558'>410140 MEDICINE - OUTPATIENT</option>
<option value='4560'>410150 CONSUMABLE - OUTPATIENT</option>
<option value='4563'>410160 NURSING SERVICES - OUTPATIENT</option>
<option value='4566'>410170 EQUIPMENT CHARGES - OUTPATIENT</option>
<option value='4569'>410180 LABORATORY TESTS - OUTPATIENT</option>
<option value='4571'>410185 RADIOLOGY - OUTPATIENT</option>
<option value='4576'>410190 AMBULANCE - OUTPATIENT</option>
<option value='4578'>410200 FOOD AND BEVERAGES - OUTPATIENT</option>
<option value='4580'>410210 MISCELLANOUS CHARGES - OUTPATIENT</option>
<option value='4555'>410220 MEDICAL OFFICER TREATMENT - OUTPATIENT</option>
<option value='4769'>410230 HOSPITAL PACKAGES - OUTPATIENT</option>
<option value='4550'>410240 OUTPATIENT ADMINISTRATION</option>
<option value='4551'>410250 ODC ADMINISTRATION</option>
<option value='4900'>410260 ROOM SERVICE - OUTPATIENT</option>
<option value='4531'>420000 PENDAPATAN RAWAT INAP</option>
<option value='4464'>420010 CONSULTANT.FEE-INPATIENT</option>
<option value='4487'>420020 TINDAKAN MEDIS - INPATIENT</option>
<option value='4510'>420030 TINDAKAN OPERASI - INPATIENT</option>
<option value='4534'>420040 PENDAPATAN KAMAR PERAWATAN - INPATIENT</option>
<option value='4538'>420050 SEWA INCUBATOR-INPATIENT</option>
<option value='4540'>420060 SEWA KAMAR OPERASI - INPATIENT</option>
<option value='4542'>420070 SEWA KAMAR BERSALIN - INPATIENT</option>
<option value='4544'>420080 INTENSIVE CARE CHARGES - INPATIENT</option>
<option value='4546'>420090 EMERGENCY ROOM - INPATIENT</option>
<option value='4554'>420100 MEDICAL OFFICER CONSULTATION - INPATIENT</option>
<option value='4777'>420110 OTHER INCOME-INPATIENT</option>
<option value='4779'>420120 CONSULTATION SPECIALIST - I/PATIENT</option>
<option value='4782'>420130 MEDICAL REPORT - I/PATIENT</option>
<option value='4559'>420140 MEDICINE - INPATIENT</option>
<option value='4561'>420150 CONSUMABLE - INPATIENT</option>
<option value='4564'>420160 NURSING SERVICES - INPATIENT</option>
<option value='4567'>420170 EQUIPMENT CHARGES - INPATIENT</option>
<option value='4570'>420180 LABORATORY TESTS - INPATIENT</option>
<option value='4572'>420185 RADIOLOGY - INPATIENT</option>
<option value='4577'>420190 AMBULANCE - INPATIENT</option>
<option value='4579'>420200 FOOD AND BEVERAGES - INPATIENT</option>
<option value='4581'>420210 MISCELLANOUS CHARGES - INPATIENT</option>
<option value='4556'>420220 MEDICAL OFFICER TREATMENT - INPATIENT</option>
<option value='4768'>420230 HOSPITAL PACKAGES - INPATIENT</option>
<option value='4549'>420240 INPATIENT ADMINISTRATION</option>
<option value='4575'>420250 TELEPHONE INPATIENT</option>
<option value='4902'>420260 ROOM SERVICE-INPATIENT</option>
<option value='4583'>430000 MEDICAL CHECK UP</option>
<option value='4766'>430010 MEDICAL CHECK UP INCOME</option>
<option value='4586'>440000 OTHER INCOME</option>
<option value='4582'>440010 HOMECARE SERVICES</option>
<option value='4588'>440020 RENTAL RECEIVED</option>
<option value='4805'>440030 UMBILICAL CORD BLOOD FEE</option>
<option value='4590'>440040 DISCOUNT RECEIVED</option>
<option value='4591'>440050 INTEREST INCOME</option>
<option value='4592'>440060 PENDAPATAN LAIN-LAIN</option>
<option value='4825'>440070 F&amp;B INCOME NON PATIENT</option>
<option value='4848'>440080 DONATION</option>
<option value='4548'>440090 NEW CARD REGISTRATION</option>
<option value='4869'>440100 EVALUATION OF FIXED ASSET</option>
<option value='4593'>500000 BEBAN</option>
<option value='4594'>510000 BIAYA LANGSUNG</option>
<option value='4595'>511000 COST OF SALES - OUTPATIENT</option>
<option value='4596'>511100 COST OF SALES - MEDICINE</option>
<option value='4597'>511110 COST OF SALES - CONSUMABLES</option>
<option value='4598'>511120 COST OF SALES - LABORATORY</option>
<option value='4599'>511130 COST OF SALES - RADIOLOGY</option>
<option value='4600'>511140 COST OF SALES- HEMODIALISYS</option>
<option value='4601'>511150 COST OF SALES - MISCELLANOUS</option>
<option value='4854'>511155 COST OF SALES - FOODS AND BEVERAGES</option>
<option value='4602'>511160 COST OF SALES  -DISCOUNT ALLOWED</option>
<option value='4603'>511170 COST OF SALES - KONSULTASI-OUTPATIENT</option>
<option value='4604'>511180 COST OF SALES - TINDAKAN MEDIS</option>
<option value='4851'>511190 COST OF SALES - CONSIGNEE</option>
<option value='4857'>511200 COST OF SALES - TINDAKAN OPERASI</option>
<option value='4897'>511210 COST OF SALES - MEDICAL CHECK UP</option>
<option value='4903'>511220 COST OF SALES - MAKANAN TAMBAHAN</option>
<option value='4605'>512000 COST OF SALES - INPATIENT</option>
<option value='4827'>512100 COST OF SALES - MEDICINE - INPATIENT</option>
<option value='4828'>512110 COST OF SALES - CONSUMABLES - INPATIENT</option>
<option value='4783'>512170 COST OF SALES - KONSULTASI-INPATIENT</option>
<option value='4856'>512180 COST OF SALES - TINDAKAN MEDIS - INPATIENT</option>
<option value='4615'>512190 COST OF SALES - CONSIGNEE - INPATIENT</option>
<option value='4858'>512200 COST OF SALES - TINDAKAN OPERASI - INPATIENT</option>
<option value='4621'>512250 COST OF SALES MISCELLANOUS - INPATIENT</option>
<option value='4891'>512255 COST OF SALES - FOODS AND BEVERAGES - INPATIENT</option>
<option value='4622'>512260 COST OF SALES  -DISCOUNT ALLOWED - INPATIENT</option>
<option value='4894'>512270 COST OF SALES - RADIOLOGY - INPATIENT</option>
<option value='4895'>512280 COST OF SALES - LABORATORY - INPATIENT</option>
<option value='4904'>512290 COST OF SALES - MAKANAN TAMBAHAN INPATIENT</option>
<option value='4785'>513000 DIRECT LABOUR COST</option>
<option value='4608'>513010 SALARIES - MEDICAL STAFF</option>
<option value='4609'>513020 OVERTIME - MEDICAL STAFF</option>
<option value='4870'>513030 JAMSOSTEK - MEDICAL STAFF</option>
<option value='4906'>514000 BIAYA LANGSUNG LAIN - LAIN</option>
<option value='4907'>514100 BIAYA DISKON PENJAMIN</option>
<option value='4636'>520000 BIAYA TIDAK LANGSUNG</option>
<option value='4637'>521000 INDIRECT LABOUR COST</option>
<option value='4885'>521010 SALARIES - NON MEDICAL STAFF</option>
<option value='4886'>521020 OVERTIME - NON MEDICAL STAFF</option>
<option value='4887'>521030 JAMSOSTEK - NON MEDICAL STAFF</option>
<option value='4888'>521040 SHAREHOLDER HEALTH REIMBURSEMENT</option>
<option value='4889'>521050 EMPLOYEE HEALTH REIMBURSEMENT</option>
<option value='4890'>521060 TAX EXPENSE - NON MEDICAL STAFF</option>
<option value='4656'>530000 OPERATING EXPENSES</option>
<option value='4657'>531000 OFFICE RUNNING EXPENSES</option>
<option value='4658'>531100 TRAVELLING - LOCAL</option>
<option value='4659'>531110 TRAVELLING - OVERSEAS</option>
<option value='4660'>531120 TRANSPORTATION EXPENSE</option>
<option value='4661'>531130 STAFF REFRESHMENT</option>
<option value='4662'>531140 STAFF RECRUITMENT</option>
<option value='4663'>531150 TRAINING LOCAL EXPENSE</option>
<option value='4664'>531160 ENTERTAINMENT</option>
<option value='4829'>531165 INTERNAL MEETING EXPENSES</option>
<option value='4665'>531170 INVESTOR RELATIONSHIP</option>
<option value='4666'>531180 COMPANY VEHICLES - PETROL</option>
<option value='4667'>531190 MAINTENANCE-MOTOR VEHICLES</option>
<option value='4668'>531200 MAINTENANCE - INVENTORY MEDICAL</option>
<option value='4669'>531210 MAINTENANCE-INVENTORY OFFICE</option>
<option value='4670'>531220 MAINTENANCE - FACILITY EQUIPMENT</option>
<option value='4671'>531230 MAINTENACE - BUILDINGS</option>
<option value='4672'>531240 TELEPHONE, TELEX, FAX &amp; INTERNET</option>
<option value='4673'>531250 COURIER SERVICES &amp; POSTAGES</option>
<option value='4674'>531260 STAMP DUTY</option>
<option value='4675'>531270 PRINTING, STATIONERY &amp; POSTAGE</option>
<option value='4676'>531280 REFERENCE - BOOKS</option>
<option value='4677'>531290 PRINTING &amp; STATIONERIES - COMPUTER PERIPHERALS</option>
<option value='4678'>531300 PRINTING &amp; STATIONERIES - FORMS</option>
<option value='4679'>531310 MAINTENANCE-KITCHEN</option>
<option value='4680'>531320 UNIFORM</option>
<option value='4681'>531330 COMPUTER SOFTWARE MAINTENANCE (CONTRACT)</option>
<option value='4682'>531340 COMPUTER SOFTWARE MAINTENANCE (NON-CONTRACT)</option>
<option value='4684'>531360 CREDIT CARD COMMISSION</option>
<option value='4685'>531370 BANK COMMISSIONS AND CHARGES</option>
<option value='4686'>531380 MANAGEMENT FEES</option>
<option value='4687'>531390 LICENCE FEES</option>
<option value='4690'>531420 GROUND &amp; GARDENING</option>
<option value='4692'>531440 ROUNDING UP DIFFERENCE</option>
<option value='4693'>531450 MISCELLANEOUS EXPENSES</option>
<option value='4694'>531460 MINOR ASSETS EXPENSE</option>
<option value='4871'>531470 OFFICE TAX EXPENSES</option>
<option value='4872'>531480 RETRIBUTION &amp; CHARITY EXPENSES</option>
<option value='4873'>531490 CERTIFICATE EXPENSES</option>
<option value='4874'>531500 EDUCATION &amp; TRAINING EXPESES</option>
<option value='4875'>531510 IT EXPENSES</option>
<option value='4876'>531520 HOUSEHOLD EXPENSES</option>
<option value='4877'>531530 OFFICE OPERATIONAL EXPENSES</option>
<option value='4695'>532000 STOCK ADJUSTMENT</option>
<option value='4696'>532100 STOCK ADJUSTMENT - CONSUMABLES</option>
<option value='4697'>532110 STOCK ADJUSTMENT - PHARMACY</option>
<option value='4698'>532120 STOCK ADJUSTMENT - LABORATORY</option>
<option value='4699'>532130 STOCK ADJUSTMENT - RADIOLOGY</option>
<option value='4850'>532140 STOCK ADJUSTMENT - CONSIGNEE</option>
<option value='4704'>533000 PROPERTY AND RENT</option>
<option value='4705'>533100 ELECTRICITY</option>
<option value='4706'>533110 RENT - OFFICE</option>
<option value='4707'>533120 RENT - EQUIPMENT</option>
<option value='4708'>533130 RENT - HOUSE</option>
<option value='4710'>533150 RENT - MOTOR VEHICLES</option>
<option value='4711'>533160 RENT - OTHERS</option>
<option value='4712'>533170 INSURANCE - BUILDINGS</option>
<option value='4713'>533180 INSURANCE - EQUIPMENT</option>
<option value='4715'>533200 INSURANCE - OTHERS</option>
<option value='4716'>533210 RENT - LAND</option>
<option value='4717'>533220 RENT - BUILDING</option>
<option value='4718'>534000 MARKETING SPENT</option>
<option value='4719'>534100 ADVERTISEMENTS &amp; PROMOTIONS</option>
<option value='4720'>534110 CONFERENCE, SEMINARS &amp; MEETINGS</option>
<option value='4721'>534120 DONATIONS</option>
<option value='4722'>535000 PURCHASED SERVICES</option>
<option value='4723'>535100 CONSULTANCY &amp; ADVISORY FEES</option>
<option value='4725'>535120 PROF. FEES - NON ADVISORY</option>
<option value='4726'>535130 PEST CONTROL</option>
<option value='4727'>535140 WASTE DISPOSAL - NON - CLINICAL</option>
<option value='4728'>535150 WASTE DISPOSAL-CLINICAL</option>
<option value='4729'>535160 SECURITY SERVICES</option>
<option value='4823'>535165 HOUSE KEEPING SERVICE</option>
<option value='4730'>535170 AUDIT FEES</option>
<option value='4733'>540000 NON-OPERATING EXPENSES</option>
<option value='4734'>541000 NON-OPERATING EXPENSES</option>
<option value='4735'>541100 LOSS ON VALUATION OF ASSETS</option>
<option value='4736'>541110 P/L ON DISPOSAL OF FA (LOSS)</option>
<option value='4737'>541120 WRITE-OFF FIXED ASSET</option>
<option value='4738'>541130 LOSS ON REVENUE</option>
<option value='4822'>541135 SUBSCRIPTIONS</option>
<option value='4878'>541140 UNREALIZE GAIN OR LOSS USD</option>
<option value='4879'>541150 REALIZE GAIN OR LOSS USD</option>
<option value='4880'>541160 REALIZE GAIN OR LOSS IDR</option>
<option value='4881'>541170 REALIZE GAIN OR LOSS SGD</option>
<option value='4808'>541180 PURCHASE PRICE VARIANCE</option>
<option value='4840'>541190 R/E EXPENSE</option>
<option value='4882'>541200 TEMPORARY EXPENSE CLEARING</option>
<option value='4896'>541210 CURRENCY GAIN / LOSS</option>
<option value='4739'>542000 NON-CAPITALIZED EXPENSE</option>
<option value='4740'>542100 LAND LICENSE &amp; PREPARATION - NON CAPITALIZED</option>
<option value='4741'>542110 PERMIT &amp; LICENSING - NON CAPITALIZED</option>
<option value='4742'>550000 DEPRECIATION AND AMORTISATION</option>
<option value='4743'>551000 DEPN - ALL FIXED ASSET</option>
<option value='4744'>551100 DEPN -INVENTORY MEDICAL</option>
<option value='4745'>551110 DEPN - FACILITY EQUIPMENT</option>
<option value='4746'>551120 DEPN - MACHINE</option>
<option value='4747'>551130 DEPN -INVENTORY-OFFICE</option>
<option value='4748'>551140 DEPN - KITCHEN EQUIPMENT</option>
<option value='4749'>551150 DEPN - HOUSEKEEPING EQUIPMENT</option>
<option value='4750'>551160 DEPN - MOTOR VEHICLES</option>
<option value='4751'>551170 DEPN - HARDWARES</option>
<option value='4784'>551180 DEPN - BUILDING</option>
<option value='4883'>551190 DEPN - FURNITURE &amp; FIXTURE</option>
<option value='4752'>552000 AMORTIZATION- PRELIMINARY EXPENSES</option>
<option value='4753'>552100 AMORTIZATION-PREOPERATING EXPENSE</option>
<option value='4754'>560000 BORROWING COSTS</option>
<option value='4755'>561000 INTEREST EXPENSE</option>
<option value='4756'>561100 BANK INTEREST EXPENSE</option>
<option value='4884'>561105 BANK ADMIN AND CHEQUE</option>
<option value='4757'>561110 BANK OTHER EXPENSE</option>
<option value='4758'>570000 TAXATION CHARGE</option>
<option value='4759'>571000 TAXATION CHARGE</option>
<option value='4762'>571120 DEFERRED TAXATION</option>
<option value='4763'>571130 PRIOD YEARS TAXATION</option>
<option value='4764'>571140 TAX ADMINISTRATIVE</option>
<option value='4814'>571150 FINAL TAX EXPENSE</option>
<option value='4807'>590000 OTHER EXPENSE</option>
</select>
 </TD></TR>
<TR ><TD align=left class="rowB" width="1%" nowrap="nowrap">Year :</TD><TD align=left class="rowA"> <input type='text' name='byear' class=formfield value="2010" size="40"> </TD></TR>
<TR ><TD align=left class="rowB" width="1%" nowrap="nowrap">Month :</TD><TD align=left class="rowA"> <input type='text' name='bmonth' class=formfield value="9" size="40"> </TD></TR>
<TR ><TD align=left class="rowB" width="1%" nowrap="nowrap">Budget :</TD><TD align=left class="rowA"> <input type='text' name='bval' class=formfield value="10000" size="40"> </TD></TR>
<input type=hidden name='bcid' value='1'>
</TABLE><br>
						<div id="fm-submit">
						<div align="center">
						  <input type='button' value='Save' class='buttons' onClick="do_submit_form(auto_frm);" style="width: 80px"> &nbsp;&nbsp;&nbsp;
						  <input type='button' value='Cancel' class='buttons' onClick="window.history.back(-1);" style="width: 80px">
		    		</div>
						</div>  
			</form>
		</center>
		
		
<!-- end one_var -->
<!-- end one_var --> 

  

</body>
</html>
<!-- end detail.html -->
