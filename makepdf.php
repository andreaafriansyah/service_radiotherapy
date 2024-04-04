<?php
    error_reporting(~0);
    ini_set('display_errors', 1);

    // Define relative path from this script to mPDF
    define('_MPDF_PATH', 'classes/mpdf/');

    include(_MPDF_PATH . "mpdf.inc.php");
    $url = urldecode($_REQUEST['url']);
    $url .= '&is_pdf=yes';

    $name_pdf = $_GET['name_pdf'] ? $_GET['name_pdf'] : $_POST['name_pdf'];

    // For $_POST i.e. forms with fields
    if (count($_POST)>0) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt ($ch, CURLOPT_RETURNTRANSFER, 1);

        foreach($_POST AS $name => $post)
            $formvars = array($name => $post." \n");

        curl_setopt($ch, CURLOPT_POSTFIELDS, $formvars);
        $html = curl_exec($ch);
        curl_close($ch);
    } else if (ini_get('allow_url_fopen'))
        $html = file_get_contents($url);
    else {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt ($ch, CURLOPT_RETURNTRANSFER, 1);
        $html = curl_exec($ch);
        curl_close($ch);
    }

    $mpdf = new mPDF('win-1252','A4','','',15,10,16,10,10,10);//A4 page in portrait for landscape add -L.
    $mpdf->useSubstitutions = true; // optional - just as an example
    $mpdf->SetHeader('');  // optional - just as an example
    $mpdf->setBasePath($url);
    #$mpdf->AddPage('L');
    $mpdf->WriteHTML($html);
    $mpdf->Output($name_pdf.'.pdf', 'I');

    exit;
?>
