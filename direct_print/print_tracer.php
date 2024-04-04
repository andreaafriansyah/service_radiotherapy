<?php
/* Change to the correct path if you copy this example! */
require 'autoload.php';
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;

/**
 * Install the printer using USB printing support, and the "Generic / Text Only" driver,
 * then share it (you can use a firewall so that it can only be seen locally).
 *
 * Use a WindowsPrintConnector with the share name to print.
 *
 * Troubleshooting: Fire up a command prompt, and ensure that (if your printer is shared as
 * "Receipt Printer), the following commands work:
 *
 *  echo "Hello World" > testfile
 *  copy testfile "\\%COMPUTERNAME%\Receipt Printer"
 *  del testfile
 */
try {
    // Enter the share name for your USB printer here
    //$connector = null;
    // $connector = new WindowsPrintConnector("LX 300");
    // $connector = new WindowsPrintConnector('smb://'.PRINTER_STRUK_USERNAME.':'.PRINTER_STRUK_PASSWORD.'@'.PRINTER_IP.'/'.PRINTER_STRUK_NAME);
    $connector = new WindowsPrintConnector('smb://printer:12345@192.168.0.156/LX 300');

    /* Print a "Hello world" receipt" */
    $printer = new Printer($connector);

    /* Teramedik For Tracer RM */
    // $tracer = urldecode($_GET['tracer']);
    // $tracer = str_replace("&nbsp;"," ",$tracer);
    // $tracer = str_replace("<br>","\n",$tracer);

    // LoadClass('modules.person.patient.printpopup');
    // $tpr = new PrintPopUp($base,'do_nothing');
    // $tpr->post_string_resep($base,urlencode($html),$pid=0);

//     function post_string_resep($base,$html,$pid=0)/*{{{*/
//   {
//     //$html= urlencode($html);
//     $html= str_replace("\n"," ",$html);
//     $html= str_replace(" ","",$html);
//     $cmd = sprintf($base->kcfg['print_tracer_resep_cmd'],$html);
    // /usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null "http://192.168.19.103/print.php?resep=%s
// //die($cmd);
//     $a = array();
//     $ret = 0;
//     @exec($cmd,$a,$ret);
//   }/*}}}*/



    // $printer -> text($tracer);
    $printer -> text("Hello\nWorld!\n");
    $printer -> cut();
    
    /* Close printer */
    $printer -> close();
} catch (Exception $e) {
    echo "Couldn't print to this printer: " . $e -> getMessage() . "\n";
}