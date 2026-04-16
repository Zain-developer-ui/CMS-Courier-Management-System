<?php
// ============================================================
// FASTER — Mail Configuration
// Ek jagah se sab email settings manage karo
// ============================================================

define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_USERNAME', 'gamerzain131@gmail.com');
define('MAIL_PASSWORD', 'qbpk tgqi chnz wytd');
define('MAIL_FROM',     'gamerzain131@gmail.com');
define('MAIL_NAME',     'FASTER Courier');

function getMailer(){
    if(!file_exists(__DIR__.'/PHPMailer/src/PHPMailer.php')) return null;
    require_once __DIR__.'/PHPMailer/src/PHPMailer.php';
    require_once __DIR__.'/PHPMailer/src/SMTP.php';
    require_once __DIR__.'/PHPMailer/src/Exception.php';
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = 'tls';
    $mail->Port       = MAIL_PORT;
    $mail->setFrom(MAIL_FROM, MAIL_NAME);
    $mail->isHTML(true);
    return $mail;
}
