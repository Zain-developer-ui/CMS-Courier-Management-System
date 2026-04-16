<?php
if(session_status() === PHP_SESSION_NONE) session_start();
$loggedin = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$page_title = $page_title ?? 'FASTER - Courier Management System';
$page_desc  = $page_desc  ?? 'Professional Courier Management System - Fast, Reliable & Secure Delivery Services';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?= $page_title ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $page_desc ?>">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="<?= $base_path ?? '' ?>css/style.css" rel="stylesheet">
</head>
<body>

<!-- Topbar -->
<div class="container-fluid" style="background:#060810;border-bottom:1px solid #30363d;">
    <div class="row py-2 px-3 px-lg-5">
        <div class="col-lg-6 text-center text-lg-left mb-1 mb-lg-0">
            <div class="d-inline-flex align-items-center">
                <small style="color:#8b949e;"><i class="fa fa-phone-alt mr-2" style="color:#FF4800;"></i>+92 300 1234567</small>
                <small class="px-3" style="color:#30363d;">|</small>
                <small style="color:#8b949e;"><i class="fa fa-envelope mr-2" style="color:#FF4800;"></i>support@faster.com</small>
            </div>
        </div>
        <div class="col-lg-6 text-center text-lg-right">
            <div class="d-inline-flex align-items-center" style="gap:4px;">
                <a class="topbar-social" href="#"><i class="fab fa-facebook-f"></i></a>
                <a class="topbar-social" href="#"><i class="fab fa-twitter"></i></a>
                <a class="topbar-social" href="#"><i class="fab fa-linkedin-in"></i></a>
                <a class="topbar-social" href="#"><i class="fab fa-instagram"></i></a>
                <a class="topbar-social" href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </div>
</div>

<style>
.topbar-social { color:#8b949e; padding:4px 8px; font-size:12px; transition:color .2s; }
.topbar-social:hover { color:#FF4800; text-decoration:none; }
</style>

<?php include_once(($base_path ?? '') . 'navbar.php'); ?>
