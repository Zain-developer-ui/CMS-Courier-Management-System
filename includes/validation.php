<?php
// FASTER — Server-side Validation Helper

function validateName($v){ return strlen(trim($v)) >= 3; }
function validateEmail($v){ return filter_var(trim($v), FILTER_VALIDATE_EMAIL); }
function validatePhone($v){
    $p = preg_replace('/[^0-9]/','',$v);
    return strlen($p) >= 10 && strlen($p) <= 13;
}
function validateCNIC($v){ return preg_match('/^\d{5}-\d{7}-\d{1}$/', trim($v)); }
function validatePassword($v){ 
    // Min 8 chars, 1 uppercase, 1 number, 1 symbol
    return strlen($v) >= 8 
        && preg_match('/[A-Z]/', $v) 
        && preg_match('/[0-9]/', $v) 
        && preg_match('/[^A-Za-z0-9]/', $v);
}
function validateWeight($v){ return is_numeric($v) && floatval($v) > 0 && floatval($v) <= 500; }
function validateRequired($v){ return trim($v) !== ''; }
function validateDate($v){ 
    if(empty($v)) return true; // optional
    $d = DateTime::createFromFormat('Y-m-d', $v);
    return $d && $d->format('Y-m-d') === $v;
}
function validateFileUpload($file, $allowed=['jpg','jpeg','png','pdf'], $maxMB=2){
    if(!isset($file) || $file['error'] !== 0) return false;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    return in_array($ext, $allowed) && $file['size'] <= $maxMB*1024*1024;
}
