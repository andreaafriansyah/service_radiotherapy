<?php
	// require('code128.php');
	// require('fpdf/fpdf.php'); 
	require('rotation.php');
class PDF extends PDF_Rotate
{
	function RotatedText($x,$y,$txt,$angle)
	{
	    //Text rotated around its origin
	    $this->Rotate($angle,$x,$y);
	    $this->Text($x,$y,$txt);
	    $this->Rotate(0);
	}

	function RotatedImage($file,$x,$y,$w,$h,$angle)
	{
	    //Image rotated around its upper-left corner
	    $this->Rotate($angle,$x,$y);
	    $this->Image($file,$x,$y,$w,$h);
	    $this->Rotate(0);
	}
}
	$type=$_GET['type'];
	if($type == 'kartu_pasien_'){
		$pdf=new PDF();
		$pdf->AddPage();
 		$code='764110';
		$pdf->Code128(20,85,$code,30,8);

		$pdf->SetFont('Arial', 'B', 11);
		$pdf->SetAutoPageBreak(false);

		$pdf->RotatedText(35,80,'ROHMAN KECE DARI LAHIR',90);
		$pdf->RotatedText(40,80,'07-07-07',90);
		$pdf->RotatedText(45,80,'PRIA SEJATI    17/08/1945',90);
		$pdf->RotatedText(50,80,'LOS ANGELES, CALIFORNIA',90);

		$pdf->Output();
	}
	if($type == 'kartu_pasien'){
		$pdf=new PDF_Rotate();
		$pdf->AddPage();
 		$code='764110';
		$pdf->Code128(20,85,$code,30,8);

		$pdf->SetFont('Arial', 'B', 11);
		$pdf->SetAutoPageBreak(false);

		$pdf->Rotate(90,35,80);
	    $pdf->Text(35,80,'ROHMAN KECE DARI LAHIR');
	    $pdf->Rotate(0);

	    $pdf->Rotate(90,40,80);
	    $pdf->Text(40,80,'07-07-07');
	    $pdf->Rotate(0);

	    $pdf->Rotate(90,45,80);
	    $pdf->Text(45,80,'PRIA SEJATI    17/08/1945');
	    $pdf->Rotate(0);

	    $pdf->Rotate(90,50,80);
	    $pdf->Text(50,80,'LOS ANGELES, CALIFORNIA');
	    $pdf->Rotate(0);

		$pdf->Output();
	}
	elseif($type=='resume_medis'){


		$txt_lab = "Hasil Laboratorium : ini hasil lab da.. ini hasil lab da.. ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da..ini hasil lab da.. ini hasil lab da.. ini hasil lab da.. ini hasil lab da.. ini hasil lab da.. ini hasil lab da.. ini hasil lab da.. ini hasil lab da..




Hasil Radiologi : ini hasil rad da.. ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..ini hasil rad da..";

		$txt_anamnesa = "tertelan peluit";
		$txt_fisik 	= "bunyi peluit di ekspirasi";
		$txt_diag 	= "- B42.1.Lymphocutaneous sporotrichosis; - B42.7.Disseminated sporotrichosis; - B42.8.Other forms of sporotrichosis; - B42.9.Sporotrichosis, unspecified; BENER EURYYY";
		$txt_peng 	= "rontgen soft tissue leher ap lateral rontgen thorax";
		$txt_anjuran 	= "nama saya rohman nama panjang saya rohman nurwahidin nama panggilan saya itihaw coy";
		$txt_keadaan 	= "Ini test keadaan waktu pulang";
		$nama_dok = 'DOKTER JAGA';
		$max_txt_penunjang = 70;

		// $pdf = new FPDF('P', 'mm', 'A5');
		$pdf=new PDF_MC_Table();
	  	$pdf->AddPage(); 
		$pdf->SetFont('Arial', '', 9);
		$pdf->SetAutoPageBreak(false);
		// $pdf->Cell(-10, 0, "");
		// $pdf->Cell(80, -15, "09-09-09");
		// $pdf->ln(10);

		$pdf->SetFont('Arial', 'B', 5);
		$pdf->Cell(0,0,"");
	    $pdf->Image('images/logoRSDH.jpg',65,3,12);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((210-$w)/2);
    	$pdf->Cell($w,-7,"INSTALASI FARMASI RS Al Islam Bandung");
	    $pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((210-$w)/2);
    	$pdf->Cell($w,-7,"Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat");
    	$pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((210-$w)/2);
    	$pdf->Cell($w,-7,"Telp: (022)7510583-88 Ext. 705");

		$pdf->SetFillColor(224, 224, 209);
		$pdf->SetFont( 'Arial', 'B', 5);
		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->Cell(203,4,'Setelah dilakukan pemeriksaan pada :','LTRB',10,'L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Nama Pasien','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->Cell(153,5,'SYAHDAN AQILAH','LTRB',0,'L',0);

		$pdf->ln(5);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Tangguhan Perusahaan','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->Cell(153,5,'BPJS KESEHATAN','LTRB',0,'L',0);

		$pdf->ln(5);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Tanggal Berobat','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->Cell(153,5,'04-08-2018','LTRB',0,'L',0);

		$pdf->ln(5);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Anamnesa','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_anamnesa,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Pemeriksaan Fisik','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_fisik,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Pemeriksaan Penunjang','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_lab,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Diagnosa','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_diag,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Pengobatan / Tindakan','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_peng,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Anjuran','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_anjuran,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'Keadaan Waktu Pulang','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$txt_keadaan,'LTRB','L',0);

		$pdf->ln(0);
		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'','LTRB',0,'L',1);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,'TTD','LTRB','C',0);

		$pdf->ln(10);

		$pdf->Cell(-7,0,'');
		$pdf->SetFont( 'Arial', 'B', 6);
		$pdf->Cell(50,5,'','',0,'L',0);
		$pdf->SetFont( 'Arial', 'B', 7);
		$pdf->MultiCell(153,5,$nama_dok,'','C',0);

		$pdf->output();
	}
	elseif($type=='label_lab'){
		$pdf = new FPDF('P', 'mm', array(50,20));
	  	$pdf->AddPage(); 
		$pdf->SetFont('Arial', '', 9);
		$pdf->SetAutoPageBreak(false);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "09-09-09");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "MUHAMMAD DAFFA A");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "01/01/1900");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "118 Thn 7 Bln 1 Hr");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "Laki-laki");

		$pdf->AddPage(); 
		$pdf->SetFont('Arial', '', 9);
		$pdf->SetAutoPageBreak(false);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "09-09-09");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "MUHAMMAD DAFFA A");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "01/01/1900");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "118 Thn 7 Bln 1 Hr");
		$pdf->ln(3.5);
		$pdf->Cell(-10, 0, "");
		$pdf->Cell(80, -15, "Laki-laki");
		$pdf->Output(); 
	}
 	elseif($type=='gelang'){
		$pdf=new PDF_Code128();
		$pdf->AddPage();
 		$code='764110';
		$pdf->Code128(160,16,$code,40,12);

		$pdf->SetFont('Arial', 'B', 14);
		$pdf->SetAutoPageBreak(false);
		$pdf->Cell(170, 0, "");
		$pdf->Cell(80, -15, "FEIYAZ ASMAUL A.");
		$pdf->SetFont('Arial', '', 9);
		$pdf->Cell(15, -15, "Alert");
		$pdf->Cell(15, -15, "Risk");
		$pdf->ln(1.5);

		$pdf->SetFont('Arial', '', 12);
		$pdf->Cell(170, -10, "");
		$pdf->Cell(20, -10, "764110");
		$pdf->Cell(10, -10, "|");
		$pdf->Cell(30, -10, "14 NOV 2017");

		$pdf->SetFont('Arial', 'B', 14);
		$pdf->Cell(30, -10, "(L)");

		$pdf->ln(1);        
		$pdf->SetFont('Arial', '', 10);
		$pdf->Cell(130, -10, "");
		$pdf->Cell(40, -10, "Tgl. Daftar :");

		$pdf->Cell(0, 0, "( 0 Th 8 Bln 18 Hr )");

		$pdf->ln(1);		
		$pdf->SetFont('Arial', '', 10);
		$pdf->Cell(130, -10, "");
		$pdf->Cell(50, 0, "30 JUL 10:50");

		$pdf->Output();

 	}elseif($type == 'etiket'){
 		$pdf = new FPDF('P', 'mm', array(105,70));

 		$pdf->AddPage(); 
	  	$pdf->SetAutoPageBreak(false);
	  	$pdf->SetLeftMargin(15);
	  	$pdf->Ln(7);
		$pdf->SetFont('Arial', 'B', 7);
		$pdf->Cell(0,0,"");
	    $pdf->Image('images/logoRSDH.jpg',15,8,7);
	    $w = $pdf->GetStringWidth("INSTALASI FARMASI RS Al Islam Bandung")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"INSTALASI FARMASI RS Al Islam Bandung");
	    $pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat");
    	$pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Telp: (022)7510583–88 Ext. 705")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Telp: (022)7510583–88 Ext. 705");
    	$pdf->Ln(3);
    	$pdf->Cell(-10,0,"");
    	$pdf->Cell(-10,-18,"______________________________________________________________________________________________________________________________");
	    
	    $pdf->Ln(1);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"02 Agust 2018");
	    $pdf->Cell(30,-10,"M. Agus Thosin H. A. T., H. dr., Sp.Jp.");

	    $pdf->Ln(3);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"[49-36-43]");
	    $pdf->Cell(10,-10,"- 01-01-1960");

	    $pdf->SetFont('Arial', 'B', 10);
		$pdf->Ln(2);
	    $w = $pdf->GetStringWidth("YATI ROHAYATI, NY")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-6,"YATI ROHAYATI, NY");
    	
    	$pdf->SetFont('Arial', 'B', 8);
    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("Sehari 1 kali sendok takar 5 ml")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,0,"Sehari 1 kali sendok takar 5 ml");

    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,7,"SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU");
	    
	    $pdf->SetFont('Arial', '', 7);
	    $pdf->Ln(4);
	    $pdf->Cell(60,0,"");
	    $pdf->Cell(20,5,"ED :");

	    $nama_brg = 'CENTRAL VENA CATHETER 2 LUMEN 12 FR X 20 CM (CS-15122-F)ARROW';
	    $ln_brg = strlen($nama_brg);
	    if($ln_brg > 35){
			$max_jm = ceil($ln_brg / 35);
			$pdf->SetFont('Arial', 'B', 9);
			$pdf->Ln(3);
			for ($xx=1; $xx <= $max_jm ; $xx++) { 
				$pdf->Cell(-7,-10,"");
			    $pdf->Cell(80,7,substr($nama_brg,(($xx-1)*35),($xx*35)));

			    if($xx != $max_jm) {
			    	$pdf->Cell(10,7,"7 TAB");
			    	$pdf->Ln(3);
			    }
			}
				
		    $pdf->Ln(2);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', 'B', 7);
		    $pdf->Ln(3);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((115-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,11,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");


		    	
	    }else{
	    	$pdf->SetFont('Arial', '', 9);
		    $pdf->Ln(3);
		    $pdf->Cell(-7,-10,"");
		    $pdf->Cell(80,7,$nama_brg);
		    $pdf->Cell(10,7,"7 TAB");

		    $pdf->Ln(2);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', '', 7);
		    $pdf->Ln(2);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((83.5-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,15,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");
	    }
 		
	  	$pdf->AddPage(); 
	  	$pdf->SetAutoPageBreak(false);
	  	$pdf->SetLeftMargin(15);
	  	$pdf->Ln(7);
		$pdf->SetFont('Arial', 'B', 7);
		$pdf->Cell(0,0,"");
	    $pdf->Image('images/logoRSDH.jpg',15,8,7);
	    $w = $pdf->GetStringWidth("INSTALASI FARMASI RS Al Islam Bandung")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"INSTALASI FARMASI RS Al Islam Bandung");
	    $pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat");
    	$pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Telp: (022)7510583–88 Ext. 705")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Telp: (022)7510583–88 Ext. 705");
    	$pdf->Ln(3);
    	$pdf->Cell(-10,0,"");
    	$pdf->Cell(-10,-18,"______________________________________________________________________________________________________________________________");
	    
	    $pdf->Ln(1);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"02 Agust 2018");
	    $pdf->Cell(30,-10,"M. Agus Thosin H. A. T., H. dr., Sp.Jp.");

	    $pdf->Ln(3);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"[49-36-43]");
	    $pdf->Cell(10,-10,"- 01-01-1960");

	    $pdf->SetFont('Arial', 'B', 10);
		$pdf->Ln(2);
	    $w = $pdf->GetStringWidth("YATI ROHAYATI, NY")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-6,"YATI ROHAYATI, NY");
    	
    	$pdf->SetFont('Arial', 'B', 8);
    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("Sehari 1 kali sendok takar 5 ml")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,0,"Sehari 1 kali sendok takar 5 ml");

    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,7,"SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU");
	    
	    $pdf->SetFont('Arial', '', 7);
	    $pdf->Ln(4);
	    $pdf->Cell(60,0,"");
	    $pdf->Cell(20,5,"ED :");

	    $nama_brg = 'CENTRAL VENA CATHETER 2 LUMEN 12 FR X 20 CM (CS-15122-F)ARROW';
	    $ln_brg = strlen($nama_brg);
	    if($ln_brg > 35){
			$max_jm = ceil($ln_brg / 35);
			$pdf->SetFont('Arial', 'B', 9);
			$pdf->Ln(3);
			for ($xx=1; $xx <= $max_jm ; $xx++) { 
				$pdf->Cell(-7,-10,"");
			    $pdf->Cell(80,7,substr($nama_brg,(($xx-1)*35),($xx*35)));

			    if($xx != $max_jm) {
			    	$pdf->Cell(10,7,"7 TAB");
			    	$pdf->Ln(3);
			    }
			}
				
		    $pdf->Ln(2);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', 'B', 7);
		    $pdf->Ln(3);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((115-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,11,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");


		    	
	    }else{
	    	$pdf->SetFont('Arial', '', 9);
		    $pdf->Ln(3);
		    $pdf->Cell(-7,-10,"");
		    $pdf->Cell(80,7,$nama_brg);
		    $pdf->Cell(10,7,"7 TAB");

		    $pdf->Ln(3);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', '', 7);
		    $pdf->Ln(3);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((83.5-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,15,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");
	    }

	    //Ranap
		    

	    $pdf->AddPage(); 
	  	$pdf->SetAutoPageBreak(false);
	  	$pdf->SetLeftMargin(15);
	  	$pdf->Ln(7);
		$pdf->SetFont('Arial', 'B', 7);
		$pdf->Cell(0,0,"");
	    $pdf->Image('images/logoRSDH.jpg',15,8,7);
	    $w = $pdf->GetStringWidth("INSTALASI FARMASI RS Al Islam Bandung")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"INSTALASI FARMASI RS Al Islam Bandung");
	    $pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Jl. Soekarno Hatta No. 644, Bandung - Jawa Barat");
    	$pdf->Ln(3);
	    $w = $pdf->GetStringWidth("Telp: (022)7510583–88 Ext. 705")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-15,"Telp: (022)7510583–88 Ext. 705");
    	$pdf->Ln(3);
    	$pdf->Cell(-10,0,"");
    	$pdf->Cell(-10,-18,"______________________________________________________________________________________________________________________________");
	    
	    $pdf->Ln(1);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"02 Agust 2018");
	    $pdf->Cell(30,-10,"M. Agus Thosin H. A. T., H. dr., Sp.Jp.");

	    $pdf->Ln(3);
	    $pdf->Cell(-7,-10,"");
	    $pdf->Cell(45,-10,"[49-36-43]");
	    $pdf->Cell(10,-10,"- 01-01-1960");

	    $pdf->SetFont('Arial', 'B', 10);
		$pdf->Ln(2);
	    $w = $pdf->GetStringWidth("YATI ROHAYATI, NY")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,-6,"YATI ROHAYATI, NY");
    	
    	$pdf->SetFont('Arial', 'B', 8);
    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("Sehari 1 kali sendok takar 5 ml")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,0,"Sehari 1 kali sendok takar 5 ml");

    	$pdf->Ln(1);
    	$w = $pdf->GetStringWidth("SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU")+6;
    	$pdf->SetX((115-$w)/2);
    	$pdf->Cell($w,7,"SESUDAH MAKAN-HABISKAN SESUAI ATURAN-KOCOK DAHULU");
	    
	    $pdf->SetFont('Arial', '', 7);
	    $pdf->Ln(4);
	    $pdf->Cell(60,0,"");
	    $pdf->Cell(20,5,"ED :");

	    $nama_brg = 'CENTRAL VENA CATHETER 2 LUMEN 12 FR X 20 CM (CS-15122-F)ARROW';
	    $ln_brg = strlen($nama_brg);
	    if($ln_brg > 35){
			$max_jm = ceil($ln_brg / 35);
			$pdf->SetFont('Arial', 'B', 9);
			$pdf->Ln(3);
			for ($xx=1; $xx <= $max_jm ; $xx++) { 
				$pdf->Cell(-7,-10,"");
			    $pdf->Cell(80,7,substr($nama_brg,(($xx-1)*35),($xx*35)));

			    if($xx != $max_jm) {
			    	$pdf->Cell(10,7,"7 TAB");
			    	$pdf->Ln(3);
			    }
			}
				
		    $pdf->Ln(2);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', 'B', 7);
		    $pdf->Ln(3);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((115-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,11,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");


		    	
	    }else{
	    	$pdf->SetFont('Arial', '', 9);
		    $pdf->Ln(3);
		    $pdf->Cell(-7,-10,"");
		    $pdf->Cell(80,7,$nama_brg);
		    $pdf->Cell(10,7,"7 TAB");

		    $pdf->Ln(3);
		    $pdf->Cell(-10,0,"");
		    $pdf->Cell(-10,6,"___________________________________________________________");

		    $pdf->SetFont('Arial', '', 7);
		    $pdf->Ln(3);
		    $w = $pdf->GetStringWidth("Semoga Lekas Sembuh")+6;
	    	$pdf->SetX((83.5-$w)/2);
	    	$pdf->Cell($w,10,"Semoga Lekas Sembuh");
		    
	    	$pdf->Ln(3);
		    $pdf->Cell(-7,5,"");
		    $pdf->Cell(40,15,"Dan jika aku sakit, Allah lah yang menyembuhkan aku (QS As Syu'aro:80)");
	    }

	    //End Ranap

		$pdf->Output();
 	}else{
 		$pdf = new FPDF('P', 'mm', array(240,130));
	  	$pdf->AddPage(); 
		$pdf->SetFont('Arial', '', 10);
		$pdf->SetAutoPageBreak(false);
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(15, -10, "RUMAH SAKIT AL ISLAM BANDUNG");
		$pdf->ln(4);
		
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(15, -10, "Jl. Soekarno Hatta 644 Bandung");
		$pdf->ln(4);
		
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(15, -10, "Telp. (022)7563231, 7565588, fax. (022)7563233 ");
		$pdf->ln(6);
		
		$pdf->SetFont('Arial', 'U', 13);
		$pdf->Cell(65, -10, "");
		$pdf->Cell(50, -10, "BUKTI PELAYANAN PASIEN PERUSAHAAN");
		$pdf->ln(4.5);
		
		$pdf->SetFont('Arial', 'I', 12);
		$pdf->Cell(92.5, -10, "");
		$pdf->Cell(85, -10, "No. 1808020027");
		$pdf->SetFont('Arial', '', 14);
		$pdf->Cell(50, -10, "No. Urut :");
		$pdf->ln(7);

		$pdf->SetFont('Arial', '', 9);
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Tgl. Berobat");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "02-08-2018");

		$pdf->Cell(28, -10, "Biaya Pendaftaran");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(65, -10, "Rp. 0 ");

		$pdf->SetFont('Arial', '', 40);
		$pdf->Cell(20, 0, "100");
		$pdf->ln(5);

		$pdf->SetFont('Arial', '', 9);
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Tgl. Daftar");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "02-08-2018 08:51:55 ");

		$pdf->Cell(36, -10, "Co/ Pemeriksaan Dokter");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(100, -10, "Rp. 0 ");
		$pdf->ln(5);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "No. RM");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "00-11-04");

		$pdf->Cell(32, -10, "Jaminan Perusahaan");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(100, -10, "Rp. 0 ");
		$pdf->ln(5);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Nama Pasien");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "SUGENG ADIMULYO");

		$pdf->Cell(28, -10, "Diskon");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "Rp. 0 ");

		$pdf->Cell(60, -10, "Dokter : Andi Fauziah, dr., Sp.KK . ");

		$pdf->ln(5);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Klinik/Instalasi ");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "Rawat Inap");

		$pdf->Cell(28, -10, "Total Biaya");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(63, -10, "Rp. 0 ");

		$pdf->Cell(60, -13, "Jam Awal Praktek : 08:51:55");

		$pdf->ln(5);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Persh./Asuransi ");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(150, -10, "Umum ");

		$pdf->Cell(60, -15, "BANDUNG, 02-Aug-2018 11:07:44");

		$pdf->ln(5);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(85, -10, "");
		$pdf->Cell(22, -10, "Pasien");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(60, -10, "Petugas ");

		$pdf->Cell(22, -10, "Pasien");
		$pdf->Cell(4, -10, "");
		$pdf->Cell(22, -10, "Petugas ");

		$pdf->ln(10);
		$pdf->Cell(-7, -10, "");
		$pdf->Cell(30, -10, "Laboratorium");
		$pdf->Cell(49, -10, "......................................");

		$pdf->Cell(24, -10, "............................");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(30, -10, "............................");

		$pdf->ln(7);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(30, -10, "Radiologi");
		$pdf->Cell(49, -10, "......................................");

		$pdf->Cell(24, -10, "............................");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(60, -10, "............................");

		$pdf->Cell(24, -10, "(........................)");
		$pdf->Cell(3, -10, "");
		$pdf->Cell(30, -10, "(........................)");

		$pdf->ln(7);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(30, -10, "Rehab Medik");
		$pdf->Cell(49, -10, "......................................");

		$pdf->Cell(24, -10, "............................");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(60, -10, "............................");

		$pdf->Cell(15, -10, "Diagnosa");
		$pdf->Cell(3, -10, " : ");
		$pdf->Cell(30, -10, ".............................");

		$pdf->ln(7);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(30, -10, "Diagnostik");
		$pdf->Cell(49, -10, "......................................");

		$pdf->Cell(24, -10, "............................");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(60, -10, "............................");

		$pdf->Cell(15, -15, "Dokter");
		$pdf->Cell(3, -15, " : ");
		$pdf->Cell(30, -15, ".............................");

		$pdf->ln(7);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(30, -10, "Farmasi");
		$pdf->Cell(49, -10, "......................................");

		$pdf->Cell(24, -10, "............................");
		$pdf->Cell(10, -10, "");
		$pdf->Cell(60, -10, "............................");

		$pdf->Cell(30, 0, "(................................................................)");

		$pdf->ln(10);

		$pdf->Cell(-7, -10, "");
		$pdf->Cell(22, -10, "Petugas");
		$pdf->Cell(3, -10, ":");
		$pdf->Cell(60, -10, "Admin");

		// $pdf->SetLineWidth(100);
		// $pdf->SetAutoPageBreak(false);
		// $pdf->SetLeftMargin(-10); 
		// $pdf->SetFillColor(36, 96, 84); 
		// $pdf->SetTextColor(255);
		$pdf->Output();
 	}
	  	
?>
