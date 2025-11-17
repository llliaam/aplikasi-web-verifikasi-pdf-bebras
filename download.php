<?php
session_start();

// require token param
if(!isset($_GET['token'])){
    http_response_code(400);
    exit('Bad request');
}
$token = $_GET['token'];
if(!isset($_SESSION['tokens'][$token])){
    http_response_code(403);
    exit('Token tidak valid atau kadaluarsa');
}
$rec = &$_SESSION['tokens'][$token];
// check expiry and used flag
if($rec['used'] || time() > $rec['expires']){
    http_response_code(403);
    exit('Token tidak valid atau kadaluarsa');
}

// validate that pdf_file is in public whitelist
$data_public = json_decode(file_get_contents(__DIR__ . '/data_public.json'), true);
$allowed = array_column($data_public, 'pdf_file');
if(!in_array($rec['pdf_file'], $allowed)){
    http_response_code(403);
    exit('File tidak diizinkan');
}

$file_path = __DIR__ . '/pdf_files/' . basename($rec['pdf_file']);
if(!file_exists($file_path)){
    http_response_code(404);
    exit('File tidak ditemukan');
}

// mark token used
$rec['used'] = true;

// serve file safely
header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="'.basename($file_path).'"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit;
