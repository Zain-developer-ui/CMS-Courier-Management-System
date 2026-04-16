<?php
if(session_status() === PHP_SESSION_NONE) session_start();
include_once('config.php');

$loggedin = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$current = basename($_SERVER['PHP_SELF']);
?>
<div class="container-fluid p-0">
<nav class="navbar navbar-expand-lg bg-light navbar-light py-3 py-lg-0 px-3 px-lg-5">
    <a href="index.php" class="navbar-brand ml-lg-3">
        <h1 class="m-0 display-5 text-uppercase text-primary">
            <i class="fa fa-truck mr-2"></i>FASTER
        </h1>
    </a>
    <button type="button" class="navbar-toggler" data-toggle="collapse" data-target="#navbarCollapse">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-between px-lg-3" id="navbarCollapse">
        <div class="navbar-nav m-auto py-0">
            <a href="index.php" class="nav-item nav-link <?= $current=='index.php'?'active':'' ?>">Home</a>
            <a href="about.php" class="nav-item nav-link <?= $current=='about.php'?'active':'' ?>">About</a>
            <a href="service.php" class="nav-item nav-link <?= $current=='service.php'?'active':'' ?>">Services</a>
            <a href="tracking.php" class="nav-item nav-link <?= $current=='tracking.php'?'active':'' ?>">Track</a>
            <a href="contact.php" class="nav-item nav-link <?= $current=='contact.php'?'active':'' ?>">Contact</a>
        </div>
        <div class="d-flex">
            <?php if($loggedin): ?>
                <a href="dashboard.php" class="btn btn-outline-primary py-2 px-4 mr-2">
                    <i class="fa fa-tachometer-alt mr-1"></i>Dashboard
                </a>
                <a href="logout.php" class="btn btn-outline-danger py-2 px-4">
                    <i class="fa fa-sign-out-alt mr-1"></i>Logout
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-primary py-2 px-4 mr-2">Login</a>
                <a href="signup.php" class="btn btn-primary py-2 px-4">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
</div>
