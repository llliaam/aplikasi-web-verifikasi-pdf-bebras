<?php
session_start();
header('Content-Type: application/json');

// rate limiting per IP (simple)
$ip = $_SERVER['REMOTE_ADDR'];
if(!isset($_SESSION['attempts'])) $_SESSION['attempts'] = [];
if(!isset($_SESSION['attempts'][$ip])) $_SESSION['attempts'][$ip] = ['count'=>0, 'first_ts'=>time()];

$limit = 5;
$window = 300; // 5 minutes
$now = time();
$att = &$_SESSION['attempts'][$ip];

if($now - $att['first_ts'] > $window){
    $att['count']=0; $att['first_ts']=$now;
}
if($att['count'] >= $limit){
    http_response_code(429);
    echo json_encode(['status'=>'error','message'=>'Terlalu banyak percobaan. Coba lagi nanti.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
if(!$data || !isset($data['pdf_file']) || !isset($data['code'])){
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Bad request']);
    exit;
}

$pdf_file = basename($data['pdf_file']); // sanitize
$code = trim($data['code']);

// validate code format: exactly 4 digits
if(!preg_match('/^\d{4}$/', $code)){
    $att['count']++;
    http_response_code(400);
    echo json_encode(['status'=>'error','message'=>'Kode harus 4 digit angka']);
    exit;
}

// load secure codes (path outside webroot recommended)
$codes_path = __DIR__ . '/secure_data/verification_codes.json';
if(!file_exists($codes_path)){
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Server config error']);
    exit;
}
$codes_all = json_decode(file_get_contents($codes_path), true);
$valid_codes = isset($codes_all[$pdf_file]) ? $codes_all[$pdf_file] : [];

if(in_array($code, $valid_codes)){
    // success: generate token
    $token = bin2hex(random_bytes(16));
    // store token temporary (file or session). Here session:
    if(!isset($_SESSION['tokens'])) $_SESSION['tokens'] = [];
    $_SESSION['tokens'][$token] = [
        'pdf_file' => $pdf_file,
        'expires' => time() + 300, // 5 minutes
        'used' => false
    ];
    // reset attempts for IP on success
    $att['count'] = 0;
    echo json_encode(['status'=>'ok','token'=>$token,'expires'=>$_SESSION['tokens'][$token]['expires']]);
    exit;
} else {
    // failure
    $att['count']++;
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'Kode verifikasi salah']);
    exit;
}
