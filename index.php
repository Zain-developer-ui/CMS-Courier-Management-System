<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title >FASTER - Courier Management System</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <meta content="Courier Management, Parcel Tracking, Delivery Services" name="keywords">
    <meta content="Professional Courier Management System - Fast, Reliable & Secure Delivery Services" name="description">

    <!-- Favicon -->
    <link href="img/favicon.ico" rel="icon">

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@100;200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">

    <!-- Customized Bootstrap Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
</head>

<body>
    <!-- Topbar Start -->
    <div class="container-fluid bg-dark">
        <div class="row py-2 px-3 px-lg-5">
            <div class="col-lg-6 text-center text-lg-left mb-2 mb-lg-0">
                <div class="d-inline-flex align-items-center text-white">
                    <small><i class="fa fa-phone-alt mr-2"></i>+92 300 1234567</small>
                    <small class="px-3">|</small>
                    <small><i class="fa fa-envelope mr-2"></i>support@faster.com</small>
                </div>
            </div>
            <div class="col-lg-6 text-center text-lg-right">
                <div class="d-inline-flex align-items-center">
                    <a class="text-white px-2" href="">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a class="text-white px-2" href="">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a class="text-white px-2" href="">
                        <i class="fab fa-linkedin-in"></i>
                    </a>
                    <a class="text-white px-2" href="">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a class="text-white pl-2" href="">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <!-- Topbar End -->


    <!-- Navbar Start -->
    
    <!-- Navbar End -->

    <?php include('navbar.php')?>

    <!-- Hero Start -->
    <section class="hero-section">
        <div class="hero-bg-glow"></div>
        <div class="container hero-container">
            <!-- Left: Text + Form -->
            <div class="hero-left">
                <div class="hero-badge"><i class="fa fa-robot mr-2"></i>AI-Powered Courier Platform</div>
                <h1 class="hero-title">Fast & Reliable<br><span class="hero-highlight">Courier Delivery</span><br>Across Pakistan</h1>
                <p class="hero-sub">Track parcels in real-time, manage deliveries with AI-powered routing, and get instant notifications — all in one platform.</p>

                <!-- Tracking Form -->
                <form action="tracking.php" method="POST" class="hero-track-form">
                    <div class="hero-input-wrap">
                        <i class="fa fa-search hero-input-icon"></i>
                        <input type="text" name="tracking_no" placeholder="Enter Tracking Number (e.g. FST1A2B3C4D)" required>
                        <div class="input-group-append">
                            <button type="submit"><i class="fa fa-arrow-right mr-2"></i>Track Now</button>
                        </div>
                    </div>
                    <p class="hero-hint"><i class="fa fa-shield-alt mr-1"></i>Secure & real-time tracking &nbsp;|&nbsp; <i class="fa fa-bolt mr-1"></i>Results in seconds</p>
                </form>

                <!-- Stats Row -->
                <div class="hero-stats">
                    <div class="hero-stat">
                        <span class="hero-stat-num">50K+</span>
                        <span class="hero-stat-label">Parcels Delivered</span>
                    </div>
                    <div class="hero-stat-divider"></div>
                    <div class="hero-stat">
                        <span class="hero-stat-num">99.8%</span>
                        <span class="hero-stat-label">On-Time Rate</span>
                    </div>
                    <div class="hero-stat-divider"></div>
                    <div class="hero-stat">
                        <span class="hero-stat-num">200+</span>
                        <span class="hero-stat-label">Cities Covered</span>
                    </div>
                </div>
            </div>

            <!-- Right: Image -->
            <div class="hero-right">
                <div class="hero-img-wrap">
                    <img src="https://images.unsplash.com/photo-1566576912321-d58ddd7a6088?w=700&q=80" alt="Courier Delivery" class="hero-img">
                    <!-- Floating cards -->
                    <div class="hero-float hero-float-1">
                        <i class="fa fa-check-circle" style="color:#3fb950;font-size:18px;"></i>
                        <div>
                            <div style="color:#e6edf3;font-size:12px;font-weight:700;">Parcel Delivered!</div>
                            <div style="color:#8b949e;font-size:11px;">Order #FST8821 — Just now</div>
                        </div>
                    </div>
                    <div class="hero-float hero-float-2">
                        <i class="fa fa-truck" style="color:#FF4800;font-size:18px;"></i>
                        <div>
                            <div style="color:#e6edf3;font-size:12px;font-weight:700;">In Transit</div>
                            <div style="color:#8b949e;font-size:11px;">3 parcels on the way</div>
                        </div>
                    </div>
                    <div class="hero-float hero-float-3">
                        <i class="fa fa-robot" style="color:#2f81f7;font-size:18px;"></i>
                        <div>
                            <div style="color:#e6edf3;font-size:12px;font-weight:700;">AI Route Optimized</div>
                            <div style="color:#8b949e;font-size:11px;">Saved 42 min today</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- Hero End -->

    <style>
    .hero-section {
        position: relative;
        min-height: 92vh;
        display: flex;
        align-items: center;
        background: #0d1117;
        overflow: hidden;
        padding: 80px 0 60px;
    }
    .hero-bg-glow {
        position: absolute;
        top: -200px; left: -200px;
        width: 700px; height: 700px;
        background: radial-gradient(circle, rgba(255,72,0,.12) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-section::after {
        content: '';
        position: absolute;
        bottom: -100px; right: -100px;
        width: 500px; height: 500px;
        background: radial-gradient(circle, rgba(47,129,247,.07) 0%, transparent 70%);
        pointer-events: none;
    }
    .hero-container {
        display: flex;
        align-items: center;
        gap: 60px;
        position: relative;
        z-index: 1;
    }
    .hero-left { flex: 1; min-width: 0; }
    .hero-right { flex: 1; min-width: 0; }

    .hero-badge {
        display: inline-flex;
        align-items: center;
        background: rgba(255,72,0,.1);
        border: 1px solid rgba(255,72,0,.3);
        color: #FF4800;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1px;
        padding: 8px 18px;
        border-radius: 50px;
        margin-bottom: 24px;
        text-transform: uppercase;
    }
    .hero-title {
        font-size: clamp(2.2rem, 4vw, 3.4rem);
        font-weight: 900;
        line-height: 1.15;
        color: #e6edf3;
        margin-bottom: 20px;
    }
    .hero-highlight {
        background: linear-gradient(135deg, #FF4800, #ff9a00);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    .hero-sub {
        color: #8b949e;
        font-size: 1.05rem;
        line-height: 1.8;
        margin-bottom: 36px;
        max-width: 520px;
    }

    /* Tracking form */
    .hero-track-form { margin-bottom: 36px; }
    .hero-input-wrap {
        display: flex;
        align-items: center;
        background: rgba(255,255,255,.05);
        border: 1.5px solid rgba(255,255,255,.15);
        border-radius: 14px;
        padding: 8px 8px 8px 20px;
        transition: border-color .3s;
        margin-bottom: 10px;
    }
    .hero-input-wrap:focus-within { border-color: #FF4800; box-shadow: 0 0 0 3px rgba(255,72,0,.12); }
    .hero-input-icon { color: #8b949e; font-size: 15px; margin-right: 12px; flex-shrink: 0; }
    .hero-input-wrap input {
        flex: 1;
        background: transparent;
        border: none;
        outline: none;
        color: #e6edf3;
        font-size: 15px;
        font-family: 'Poppins', sans-serif;
        padding: 8px 0;
    }
    .hero-input-wrap input::placeholder { color: rgba(255,255,255,.35); }
    .hero-input-wrap button {
        background: linear-gradient(135deg, #FF4800, #ff6a00);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 13px 26px;
        font-weight: 700;
        font-size: 14px;
        font-family: 'Poppins', sans-serif;
        cursor: pointer;
        white-space: nowrap;
        transition: all .3s;
        box-shadow: 0 4px 15px rgba(255,72,0,.3);
    }
    .hero-input-wrap button:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(255,72,0,.4); }
    .hero-hint { color: #8b949e; font-size: 12px; margin: 0; }
    .hero-hint i { color: #FF4800; }

    /* Stats */
    .hero-stats { display: flex; align-items: center; gap: 24px; }
    .hero-stat { text-align: center; }
    .hero-stat-num { display: block; font-size: 1.8rem; font-weight: 800; color: #e6edf3; line-height: 1; }
    .hero-stat-label { display: block; font-size: 11px; color: #8b949e; margin-top: 4px; text-transform: uppercase; letter-spacing: .5px; }
    .hero-stat-divider { width: 1px; height: 40px; background: #30363d; }

    /* Image */
    .hero-img-wrap { position: relative; }
    .hero-img {
        width: 100%;
        height: 480px;
        object-fit: cover;
        border-radius: 24px;
        border: 1px solid #30363d;
        box-shadow: 0 30px 80px rgba(0,0,0,.5);
    }

    /* Floating cards */
    .hero-float {
        position: absolute;
        display: flex;
        align-items: center;
        gap: 10px;
        background: rgba(22,27,34,.92);
        backdrop-filter: blur(12px);
        border: 1px solid #30363d;
        border-radius: 12px;
        padding: 12px 16px;
        box-shadow: 0 8px 24px rgba(0,0,0,.4);
        animation: floatAnim 3s ease-in-out infinite alternate;
    }
    .hero-float-1 { top: 30px; left: -30px; animation-delay: 0s; }
    .hero-float-2 { bottom: 80px; left: -40px; animation-delay: .8s; }
    .hero-float-3 { top: 50%; right: -20px; transform: translateY(-50%); animation-delay: 1.5s; }
    @keyframes floatAnim {
        from { transform: translateY(0); }
        to   { transform: translateY(-8px); }
    }
    .hero-float-3 { animation: floatAnim3 3s ease-in-out infinite alternate; }
    @keyframes floatAnim3 {
        from { transform: translateY(-50%) translateX(0); }
        to   { transform: translateY(-50%) translateX(-6px); }
    }

    @media (max-width: 991px) {
        .hero-container { flex-direction: column; gap: 40px; padding: 0 20px; }
        .hero-right { width: 100%; }
        .hero-img { height: 300px; }
        .hero-float-1, .hero-float-2, .hero-float-3 { display: none; }
        .hero-title { font-size: 2rem; }
    }
    @media (max-width: 576px) {
        .hero-section { padding: 50px 0 40px; }
        .hero-container { padding: 0 16px; gap: 28px; }
        .hero-title { font-size: 1.7rem; }
        .hero-sub { font-size: 0.9rem; }
        .hero-badge { font-size: 11px; padding: 6px 14px; }
        .hero-stats { gap: 12px; }
        .hero-stat-num { font-size: 1.4rem; }
        .hero-input-wrap { padding: 8px 12px; }
        .hero-input-wrap button { padding: 10px 18px; font-size: 13px; }
    }
    </style>
    <!-- About Start -->
    <div class="container-fluid py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5 pb-4 pb-lg-0">
                    <img class="img-fluid w-100" src="img/about.jpg" alt="">
                    <div class="bg-primary text-dark text-center p-4">
                        <h3 class="m-0">Trusted Courier Partner</h3>
                    </div>
                </div>
                <div class="col-lg-7">
                    <h6 class="text-primary text-uppercase font-weight-bold">About Us</h6>
                    <h1 class="mb-4">Complete Courier Management Solution</h1>
                    <p class="mb-4">FASTER provides a comprehensive courier management system designed to streamline your delivery operations. From parcel tracking to automated dispatch, we offer end-to-end solutions for modern courier businesses.</p>
                    <p class="mb-4">Our platform enables real-time tracking, efficient route optimization, and seamless communication between customers, couriers, and management teams.</p>
                    <a href="about.php" class="btn btn-primary mt-2 py-2 px-4">Learn More</a>
                </div>
            </div>
        </div>
    </div>
    <!-- About End -->


    <!-- Features Start -->
    <div class="container-fluid bg-secondary my-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-5">
                    <img class="img-fluid w-100" src="img/feature.jpg" alt="">
                </div>
                <div class="col-lg-7 py-5 py-lg-0">
                    <h6 class="text-primary text-uppercase font-weight-bold">Why Choose Us</h6>
                    <h1 class="mb-4">Advanced Courier Management Features</h1>
                    <p class="mb-4">Our system is built with cutting-edge technology to provide the most efficient courier management experience. Track every parcel, manage your fleet, and keep customers informed in real-time.</p>
                    <ul class="list-inline">
                        <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Real-Time Parcel Tracking</h6>
                        <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Automated Dispatch System</h6></li>
                        <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>24/7 Customer Support</h6></li>
                        <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Mobile App Integration</h6></li>
                        <li><h6><i class="far fa-dot-circle text-primary mr-3"></i>Route Optimization</h6></li>
                    </ul>
                    <a href="service.php" class="btn btn-primary mt-3 py-2 px-4">View Features</a>
                </div>
            </div>
        </div>
    </div>
    <!-- Features End -->


    <!-- Services Start -->
    <div class="container-fluid pt-5">
        <div class="container">
            <div class="text-center pb-2">
                <h6 class="text-primary text-uppercase font-weight-bold">Our Services</h6>
                <h1 class="mb-4">Comprehensive Courier Solutions</h1>
            </div>
            <div class="row">
                <div class="col-lg-3 col-md-6 text-center mb-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                        <i class="fa fa-2x fa-box text-dark pr-3"></i>
                        <h6 class="text-white font-weight-medium m-0">Parcel Tracking</h6>
                    </div>
                    <p>Real-time tracking system for all your parcels with instant status updates and delivery notifications</p>
                    <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalTracking">Read More</a>
                </div>
                <div class="col-lg-3 col-md-6 text-center mb-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                        <i class="fa fa-2x fa-shipping-fast text-dark pr-3"></i>
                        <h6 class="text-white font-weight-medium m-0">Express Delivery</h6>
                    </div>
                    <p>Same-day and next-day delivery options for urgent shipments with guaranteed time slots</p>
                    <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalExpress">Read More</a>
                </div>
                <div class="col-lg-3 col-md-6 text-center mb-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                        <i class="fa fa-2x fa-route text-dark pr-3"></i>
                        <h6 class="text-white font-weight-medium m-0">Route Management</h6>
                    </div>
                    <p>Intelligent route optimization to reduce delivery time and operational costs efficiently</p>
                    <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalRoute">Read More</a>
                </div>
                <div class="col-lg-3 col-md-6 text-center mb-5">
                    <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                        <i class="fa fa-2x fa-warehouse text-dark pr-3"></i>
                        <h6 class="text-white font-weight-medium m-0">Warehouse System</h6>
                    </div>
                    <p>Complete warehouse management with inventory tracking and automated sorting systems</p>
                    <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalWarehouse">Read More</a>
                </div>
            </div>
        </div>
    </div>
    <!-- Services End -->


    <!-- Contact Start -->
    <?php

include('config.php');
include('includes/validation.php');

$success = $error = '';
if(isset($_POST['send'])){
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if(!validateName($name)){
        $error = "Please enter your full name (min 3 characters).";
    } elseif(!validateEmail($email)){
        $error = "Please enter a valid email address.";
    } elseif(strlen($subject) < 5){
        $error = "Subject must be at least 5 characters.";
    } elseif(strlen($message) < 20){
        $error = "Message must be at least 20 characters.";
    } else {
        $stmt = mysqli_prepare($con, "INSERT INTO contacts(name,email,subject,message) VALUES(?,?,?,?)");
        mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $message);
        if(mysqli_stmt_execute($stmt)){
            $success = "Your message has been sent successfully! We'll get back to you soon.";
        } else {
            $error = "Failed to send message. Please try again.";
        }
    }
}


?>

<div class="container-fluid py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 pb-4 pb-lg-0">
                <div class="bg-primary text-white text-center p-4">
                    <h4 class="m-0"><i class="fa fa-map-marker-alt mr-2"></i>Main Office, City Center</h4>
                </div>
                <iframe style="width:100%;height:520px;"
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3001156.4288297426!2d-78.01371936852176!3d42.72876761954724!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x4ccc4bf0f123a5a9%3A0xddcfc6c1de189567!2sNew%20York%2C%20USA!5e0!3m2!1sen!2sbd!4v1603794290143!5m2!1sen!2sbd"
                    frameborder="0" style="border:0;" allowfullscreen="" aria-hidden="false" tabindex="0"></iframe>
            </div>
            <div class="col-lg-7">
                <h6 class="text-primary text-uppercase font-weight-bold">Contact Us</h6>
                <h1 class="mb-4">Get In Touch With Us</h1>
                <p class="mb-4">Have questions about our courier management system? Need a custom solution for your business? Contact us today.</p>

                <?php if($success): ?>
                    <div class="alert alert-success"><i class="fa fa-check-circle mr-2"></i><?= $success ?></div>
                <?php endif; ?>
                <?php if($error): ?>
                    <div class="alert alert-danger"><i class="fa fa-exclamation-circle mr-2"></i><?= $error ?></div>
                <?php endif; ?>

                <div class="contact-form bg-secondary" style="padding:30px;">
                    <form method="POST" id="contactForm" novalidate>
                        <div class="form-group">
                            <input type="text" name="name" class="form-control border-0 p-4" placeholder="Your Name" required value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" class="form-control border-0 p-4" placeholder="Your Email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <input type="text" name="subject" class="form-control border-0 p-4" placeholder="Subject" required value="<?= isset($_POST['subject']) ? htmlspecialchars($_POST['subject']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <textarea name="message" class="form-control border-0 py-3 px-4" rows="4" placeholder="Your Message" required><?= isset($_POST['message']) ? htmlspecialchars($_POST['message']) : '' ?></textarea>
                        </div>
                        <button class="btn btn-primary py-3 px-5" type="submit" name="send">
                            <i class="fa fa-paper-plane mr-2"></i>Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function(){
    'use strict';
    document.getElementById('contactForm').addEventListener('submit', function(e){
        if(!this.checkValidity()){ e.preventDefault(); e.stopPropagation(); }
        this.classList.add('was-validated');
    }, false);
})();
</script>



    <!-- Contact End -->


    <!-- Blog Start -->
    <div class="container-fluid pt-5">
        <div class="container">
            <div class="text-center pb-2">
                <h6 class="text-primary text-uppercase font-weight-bold">Latest Updates</h6>
                <h1 class="mb-4">News & Insights</h1>
            </div>
            <div class="row">
                <div class="col-md-6 mb-5">
                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/blog-1.jpg" alt="">
                        <div class="position-absolute bg-primary d-flex flex-column align-items-center justify-content-center rounded-circle"
                            style="width: 60px; height: 60px; bottom: -30px; right: 30px;">
                            <h4 class="font-weight-bold mb-n1">05</h4>
                            <small class="text-white text-uppercase">Mar</small>
                        </div>
                    </div>
                    <div class="bg-secondary" style="padding: 30px;">
                        <div class="d-flex mb-3">
                            <div class="d-flex align-items-center">
                                <img class="rounded-circle" style="width: 40px; height: 40px;" src="img/user.jpg" alt="">
                                <a class="text-muted ml-2" href="">Admin</a>
                            </div>
                            <div class="d-flex align-items-center ml-4">
                                <i class="far fa-bookmark text-primary"></i>
                                <a class="text-muted ml-2" href="">Courier Tech</a>
                            </div>
                        </div>
                        <h4 class="font-weight-bold mb-3">How AI is Transforming Courier Management</h4>
                        <p>Discover how artificial intelligence and machine learning are revolutionizing the courier industry with smart routing and predictive analytics</p>
                        <a class="border-bottom border-primary text-uppercase text-decoration-none" href="blog.php">Read More <i class="fa fa-angle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-6 mb-5">
                    <div class="position-relative">
                        <img class="img-fluid w-100" src="img/blog-2.jpg" alt="">
                        <div class="position-absolute bg-primary d-flex flex-column align-items-center justify-content-center rounded-circle"
                            style="width: 60px; height: 60px; bottom: -30px; right: 30px;">
                            <h4 class="font-weight-bold mb-n1">28</h4>
                            <small class="text-white text-uppercase">Feb</small>
                        </div>
                    </div>
                    <div class="bg-secondary" style="padding: 30px;">
                        <div class="d-flex mb-3">
                            <div class="d-flex align-items-center">
                                <img class="rounded-circle" style="width: 40px; height: 40px;" src="img/user.jpg" alt="">
                                <a class="text-muted ml-2" href="">Admin</a>
                            </div>
                            <div class="d-flex align-items-center ml-4">
                                <i class="far fa-bookmark text-primary"></i>
                                <a class="text-muted ml-2" href="">Business Tips</a>
                            </div>
                        </div>
                        <h4 class="font-weight-bold mb-3">5 Ways to Improve Delivery Efficiency</h4>
                        <p>Learn practical strategies to optimize your courier operations, reduce costs, and improve customer satisfaction with proven techniques</p>
                        <a class="border-bottom border-primary text-uppercase text-decoration-none" href="blog.php">Read More <i class="fa fa-angle-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Blog End -->


    <!-- Footer Start -->
    <div class="container-fluid bg-dark text-white mt-5 py-5 px-sm-3 px-md-5">
        <div class="row pt-5">
            <div class="col-lg-7 col-md-6">
                <div class="row">
                    <div class="col-md-6 mb-5">
                        <h3 class="text-primary mb-4">Get In Touch</h3>
                        <p><i class="fa fa-map-marker-alt mr-2"></i>Main Office, City Center</p>
                        <p><i class="fa fa-phone-alt mr-2"></i>+92 300 1234567</p>
                        <p><i class="fa fa-envelope mr-2"></i>support@faster.com</p>
                        <div class="d-flex justify-content-start mt-4">
                            <a class="btn btn-outline-light btn-social mr-2" href="#"><i class="fab fa-twitter"></i></a>
                            <a class="btn btn-outline-light btn-social mr-2" href="#"><i class="fab fa-facebook-f"></i></a>
                            <a class="btn btn-outline-light btn-social mr-2" href="#"><i class="fab fa-linkedin-in"></i></a>
                            <a class="btn btn-outline-light btn-social" href="#"><i class="fab fa-instagram"></i></a>
                        </div>
                    </div>
                    <div class="col-md-6 mb-5">
                        <h3 class="text-primary mb-4">Quick Links</h3>
                        <div class="d-flex flex-column justify-content-start">
                            <a class="text-white mb-2" href="index.php"><i class="fa fa-angle-right mr-2"></i>Home</a>
                            <a class="text-white mb-2" href="about.php"><i class="fa fa-angle-right mr-2"></i>About Us</a>
                            <a class="text-white mb-2" href="service.php"><i class="fa fa-angle-right mr-2"></i>Our Services</a>
                            <a class="text-white mb-2" href="blog.php"><i class="fa fa-angle-right mr-2"></i>Blog</a>
                            <a class="text-white" href="contact.php"><i class="fa fa-angle-right mr-2"></i>Contact Us</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-5 col-md-6 mb-5">
                <h3 class="text-primary mb-4">Newsletter</h3>
                <p>Subscribe to our newsletter to receive the latest updates about our courier management system and industry insights</p>
                <div class="w-100">
                    <div class="input-group">
                        <input type="text" class="form-control border-light" style="padding: 30px;" placeholder="Your Email Address">
                        <div class="input-group-append">
                            <button class="btn btn-primary px-4">Subscribe</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="container-fluid bg-dark text-white border-top py-4 px-sm-3 px-md-5" style="border-color: #3E3E4E !important;">
        <div class="row">
            <div class="col-lg-6 text-center text-md-left mb-3 mb-md-0">
                <p class="m-0 text-white">&copy; <a href="#">FASTER Courier Management</a>. All Rights Reserved.</p>
            </div>
            <div class="col-lg-6 text-center text-md-right">
                <ul class="nav d-inline-flex">
                    <li class="nav-item">
                        <a class="nav-link text-white py-0" href="privacy.php">Privacy</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white py-0" href="terms.php">Terms</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white py-0" href="faqs.php">FAQs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-white py-0" href="help.php">Help</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
    <!-- Footer End -->


    <!-- Back to Top -->
    <a href="#" class="btn btn-lg btn-primary back-to-top"><i class="fa fa-angle-double-up"></i></a>

    <!-- Service Modals -->
    <div class="modal fade" id="modalTracking" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-box mr-2"></i>Parcel Tracking</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p>Our real-time parcel tracking system gives you complete visibility over every shipment from pickup to delivery.</p>
            <ul>
              <li>Live GPS tracking on map</li>
              <li>Instant SMS & WhatsApp notifications</li>
              <li>Full delivery history & proof of delivery</li>
              <li>Customer portal access 24/7</li>
            </ul>
          </div>
          <div class="modal-footer"><a href="tracking.php" class="btn btn-primary">Track a Parcel</a><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalExpress" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-shipping-fast mr-2"></i>Express Delivery</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p>Get your parcels delivered the same day or next day with our express delivery service across Pakistan.</p>
            <ul>
              <li>Same-day delivery in major cities</li>
              <li>Next-day delivery nationwide</li>
              <li>Guaranteed time slots</li>
              <li>Priority handling & packaging</li>
            </ul>
          </div>
          <div class="modal-footer"><a href="login.php" class="btn btn-primary">Book Now</a><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalRoute" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-route mr-2"></i>Route Management</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p>Our AI-powered route optimization engine ensures the fastest and most cost-effective delivery paths.</p>
            <ul>
              <li>AI-based route optimization</li>
              <li>Reduced fuel & operational costs</li>
              <li>Multi-stop delivery planning</li>
              <li>Real-time traffic adjustments</li>
            </ul>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalWarehouse" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-warehouse mr-2"></i>Warehouse System</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p>Complete warehouse management solution with automated sorting, inventory control, and dispatch management.</p>
            <ul>
              <li>Automated parcel sorting</li>
              <li>Inventory tracking & management</li>
              <li>Barcode & QR code scanning</li>
              <li>Dispatch scheduling system</li>
            </ul>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
    <!-- Blog Modals -->
    <div class="modal fade" id="modalBlog1" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white">How AI is Transforming Courier Management</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p class="text-muted"><i class="fa fa-calendar mr-1"></i> March 05 &nbsp;|&nbsp; <i class="far fa-bookmark mr-1"></i> Courier Tech</p>
            <p>Artificial intelligence is revolutionizing the courier industry in ways we never imagined. From smart route optimization to predictive delivery windows, AI is making logistics faster, cheaper, and more reliable.</p>
            <h6>Key AI Applications in Courier Management:</h6>
            <ul>
              <li><strong>Smart Routing:</strong> AI analyzes traffic, weather, and historical data to find the fastest routes.</li>
              <li><strong>Predictive Analytics:</strong> Forecast delivery times and potential delays before they happen.</li>
              <li><strong>Automated Sorting:</strong> Machine learning algorithms sort parcels by destination and priority automatically.</li>
              <li><strong>Customer Chatbots:</strong> 24/7 AI-powered support for tracking queries and complaints.</li>
              <li><strong>Fraud Detection:</strong> AI flags suspicious booking patterns to prevent misuse.</li>
            </ul>
            <p>FASTER integrates AI-powered route optimization to save time and reduce operational costs for every delivery.</p>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>
    <div class="modal fade" id="modalBlog2" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header bg-primary"><h5 class="modal-title text-white">5 Ways to Improve Delivery Efficiency</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
          <div class="modal-body">
            <p class="text-muted"><i class="fa fa-calendar mr-1"></i> February 28 &nbsp;|&nbsp; <i class="far fa-bookmark mr-1"></i> Business Tips</p>
            <p>Improving delivery efficiency is the key to growing your courier business and keeping customers happy. Here are 5 proven strategies:</p>
            <ol>
              <li><strong>Optimize Your Routes:</strong> Use route planning software to minimize travel time and fuel costs.</li>
              <li><strong>Real-Time Tracking:</strong> Give customers live updates to reduce "where is my parcel" calls by up to 70%.</li>
              <li><strong>Automate Notifications:</strong> Send automatic SMS/WhatsApp alerts at every delivery milestone.</li>
              <li><strong>Train Your Agents:</strong> Well-trained delivery agents handle more parcels with fewer errors.</li>
              <li><strong>Analyze Performance Data:</strong> Use dashboards to identify bottlenecks and improve weak areas.</li>
            </ol>
            <p>FASTER provides all these tools in one platform to help you deliver smarter, not harder.</p>
          </div>
          <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
        </div>
      </div>
    </div>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>

    <!-- Template Javascript -->
    <script src="js/main.js"></script>
</body>

</html>
