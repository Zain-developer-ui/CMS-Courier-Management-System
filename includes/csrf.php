<?php
// CSRF Helper — include config.php pehle
if(session_status() === PHP_SESSION_NONE) session_start();

function csrf_token() {
    if(empty($_SESSION['csrf_token'])){
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="'.csrf_token().'">';
}

function csrf_verify() {
    if(!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])){
        http_response_code(403);
        die('<div style="font-family:sans-serif;padding:40px;text-align:center;"><h2 style="color:#f85149;">403 — Invalid Request</h2><p>CSRF token mismatch. <a href="javascript:history.back()">Go Back</a></p></div>');
    }
}
