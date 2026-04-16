<?php
$page_title = 'About Us - FASTER';
$hero_icon  = 'fa-info-circle';
$hero_title = 'About Us';
$hero_sub   = 'Pakistan\'s trusted courier management platform — fast, reliable & secure.';
$hero_breadcrumb = [['Home','index.php'],['About','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<!-- About Start -->
<div class="container-fluid py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 pb-4 pb-lg-0">
                <img class="img-fluid w-100" src="img/about.jpg" alt="">
                <div class="bg-primary text-dark text-center p-4">
                    <h3 class="m-0">25+ Years Experience</h3>
                </div>
            </div>
            <div class="col-lg-7">
                <h6 class="text-primary text-uppercase font-weight-bold">About Us</h6>
                <h1 class="mb-4">Trusted & Faster Logistic Service Provider</h1>
                <p class="mb-4">FASTER provides a comprehensive courier management system designed to streamline your delivery operations. From parcel tracking to automated dispatch, we offer end-to-end solutions for modern courier businesses.</p>
                <a href="service.php" class="btn btn-primary mt-2 py-2 px-4">Our Services</a>
            </div>
        </div>
    </div>
</div>
<!-- About End -->

<!-- Features Start -->
<div class="container-fluid bg-secondary mt-5" style="margin-bottom:6rem;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5">
                <img class="img-fluid w-100" src="img/feature.jpg" alt="">
            </div>
            <div class="col-lg-7 py-5 py-lg-0">
                <h6 class="text-primary text-uppercase font-weight-bold">Why Choose Us</h6>
                <h1 class="mb-4">Faster, Safe and Trusted Logistics Services</h1>
                <p class="mb-4">Our platform enables real-time tracking, efficient route optimization, and seamless communication between customers, couriers, and management teams.</p>
                <ul class="list-inline">
                    <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Real-Time Parcel Tracking</h6></li>
                    <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Emergency Services</h6></li>
                    <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>24/7 Customer Support</h6></li>
                </ul>
                <a href="contact.php" class="btn btn-primary mt-3 py-2 px-4">Contact Us</a>
            </div>
        </div>
    </div>
</div>
<!-- Features End -->

<?php include('includes/footer.php'); ?>
