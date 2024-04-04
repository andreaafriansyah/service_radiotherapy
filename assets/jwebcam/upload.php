<?php

$uploaddir = 'uploads/';
$filename = date('YmdHisu') . '.jpg';
$uploadfile = $uploaddir . $filename;

// di write nya pas aksi simpan saja 
//if (move_uploaded_file($_FILES['webcam']['tmp_name'], $uploadfile)) {
    echo $filename;
//} else {
    //echo "Possible file upload attack!\n";
//}

?>
