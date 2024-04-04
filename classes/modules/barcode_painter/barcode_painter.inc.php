<?php
/**
  * generate barcode for teramedik
  * Luki R
  * last Fri Dec 26 19:28:12 WIT 2003
*/

loadclass('mybarcode');

class barcode_painter extends modules
{
  function barcode_painter($base,$submenu='')
  {
    if (!defined("BASE_LOADED")) die("patient: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("patient: no submenu '$submenu' function");
    return $this;

  }

  function sub_show_patient_id($base)
  {
    $pid  = $this->get_var('pid');
    $norm = $this->get_medical_record_id($pid);
    $num = str_replace('-','',$norm);
    //$num = 2003500002;

	// nebeng untuk bikin barcodenya FIXED ASSETS
    $facode  = $this->get_var('facode');	

    loadclass('barcode128');

    //echo bar128(stripslashes('123'));

    die;

    $style  = BCS_ALIGN_LEFT;
    ///$style |= 0;
    $style |= BCS_IMAGE_PNG;
    //$style |= BCS_IMAGE_JPEG;
    ///$style |= 0;
    ///$style |= 0;
    //$style |= BCS_STRETCH_TEXT;
    ///$style |= 0;
    //$style |= BCS_DRAW_TEXT;

    //$obj = new C128AObject(115, 57, $style, $num);
    //$obj = new C128CObject(145, 45, $style, $num);
	//$obj = new C128AObject(210, 45, $style, $num);
	if($facode!='')	
		$obj = new C128CObject(180, 45, $style, $facode);
	else
		$obj = new C128AObject(180, 45, $style, $pid);
    //$obj = new C39Object(145, 45, $style, $pid);
	//I25Object($Width, $Height, $Style, $Value)
    if (!$obj) return;


    ///header('Content-Type: image/gif');

    //$obj->SetFont(BCD_DEFAULT_FONT);
    $obj->SetFont(7);
    //$obj->DrawText(BCD_DEFAULT_FONT,15,15,$num);
    $obj->SetFont(5);
    //$obj->DrawObject(BCD_DEFAULT_XRES);
    $obj->DrawObject(2);
    $obj->FlushObject();
    exit;
  }
  
  function sub_show_patient_id_label($base)
  {
    $pid  = $this->get_var('pid');
    $norm = $this->get_medical_record_id($pid);
    $num = str_replace('-','',$norm);
    //$num = 2003500002;

    $style  = BCS_ALIGN_CENTER;
    ///$style |= 0;
    //$style |= BCS_IMAGE_PNG;
    $style |= BCS_IMAGE_JPEG;
    ///$style |= 0;
    ///$style |= 0;
    //$style |= BCS_STRETCH_TEXT;
    ///$style |= 0;
    //$style |= BCS_DRAW_TEXT;

    //$obj = new C128AObject(115, 57, $style, $num);
    //$obj = new C128CObject(25, 145, $style, $num);
    $obj = new C39Object(145, 37, BCD_DEFAULT_STYLE, $pid);
    if (!$obj) return;

    ///header('Content-Type: image/gif');

    //$obj->SetFont(BCD_DEFAULT_FONT);
    $obj->SetFont(7);
    //$obj->DrawText(BCD_DEFAULT_FONT,15,15,$num);
    $obj->SetFont(5);
    //$obj->DrawObject(BCD_DEFAULT_XRES);
    $obj->DrawObject(2);
    $obj->FlushObject();
    exit;
  }
  
  
  function sub_show_barcode_obat($base)
  {
    $pid  = $this->get_var('pid');
   // $norm = $this->get_medical_record_id($pid);
    $num = str_replace('-','',$pid);
    //$num = 10;
		
    $style  = BCS_ALIGN_CENTER;
    ///$style |= 0;
    //$style |= BCS_IMAGE_PNG;
    $style |= BCS_IMAGE_JPEG;
    ///$style |= 0;
    ///$style |= 0;
    //$style |= BCS_STRETCH_TEXT;
    ///$style |= 0;
    //$style |= BCS_DRAW_TEXT;

    //$obj = new C128AObject(115, 57, $style, $num);
    $obj = new C128AObject(180, 45, $style, $pid);
    //$obj = new C39Object(100, 35, $style, $pid);
    //$obj = new C39Object(170, 45, $style, $pid);
	
    if (!$obj) return;

    ///header('Content-Type: image/gif');

    //$obj->SetFont(BCD_DEFAULT_FONT);
    $obj->SetFont(7);
    //$obj->DrawText(BCD_DEFAULT_FONT,15,15,$num);
    $obj->SetFont(5);
    //$obj->DrawObject(BCD_DEFAULT_XRES);
    $obj->DrawObject(2);
    $obj->FlushObject();
    exit;
  }
  
  function sub_show_barcode_obat_new($base)
  {
    	$pid  = $this->get_var('pid');
   		// $norm = $this->get_medical_record_id($pid);
    	$num = str_replace('-','',$pid);
  		$direktori=$base->kcfg['basedir'];
		
  }
  
}

?>
