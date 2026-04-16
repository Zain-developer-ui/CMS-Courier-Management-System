<?php
$page_title = 'Help Center - FASTER';
$hero_icon  = 'fa-life-ring';
$hero_title = 'Help Center';
$hero_sub   = 'We are here to help you get the most out of FASTER.';
$hero_breadcrumb = [['Home','index.php'],['Help','']];
include('includes/header.php');
include('includes/page_hero.php');
?>
<div class="container py-5">
    <div class="row justify-content-center mb-5">
        <div class="col-lg-8 text-center">
            <h2 class="mb-3">How can we help you?</h2>
            <p class="text-muted">Browse the topics below or contact our support team directly.</p>
        </div>
    </div>

    <div class="row justify-content-center mb-5">
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm text-center p-4 h-100">
                <i class="fa fa-search-location fa-3x text-primary mb-3"></i>
                <h5>Track a Parcel</h5>
                <p class="text-muted small">Enter your tracking number to get live status updates on your shipment.</p>
                <a href="tracking.php" class="btn btn-outline-primary btn-sm mt-auto">Track Now</a>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm text-center p-4 h-100">
                <i class="fa fa-question-circle fa-3x text-primary mb-3"></i>
                <h5>FAQs</h5>
                <p class="text-muted small">Find answers to the most common questions about bookings, delivery, and accounts.</p>
                <a href="faqs.php" class="btn btn-outline-primary btn-sm mt-auto">View FAQs</a>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card border-0 shadow-sm text-center p-4 h-100">
                <i class="fa fa-envelope fa-3x text-primary mb-3"></i>
                <h5>Contact Support</h5>
                <p class="text-muted small">Can't find what you need? Send us a message and we'll get back to you shortly.</p>
                <a href="contact.php" class="btn btn-outline-primary btn-sm mt-auto">Contact Us</a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="mb-4 font-weight-bold">Quick Guides</h5>
            <div class="list-group">
                <div class="list-group-item border-0 shadow-sm mb-2 rounded">
                    <h6 class="mb-1"><i class="fa fa-user-plus text-primary mr-2"></i>How to Create an Account</h6>
                    <p class="mb-0 text-muted small">Click <a href="signup.php">Sign Up</a>, fill in your details, verify your email, and you're ready to book couriers.</p>
                </div>
                <div class="list-group-item border-0 shadow-sm mb-2 rounded">
                    <h6 class="mb-1"><i class="fa fa-box text-primary mr-2"></i>How to Book a Courier</h6>
                    <p class="mb-0 text-muted small">Login → Dashboard → Book Courier → Fill sender/receiver details → Submit. You'll receive a tracking number instantly.</p>
                </div>
                <div class="list-group-item border-0 shadow-sm mb-2 rounded">
                    <h6 class="mb-1"><i class="fa fa-key text-primary mr-2"></i>Forgot Your Password?</h6>
                    <p class="mb-0 text-muted small">Go to <a href="forgot_password.php">Forgot Password</a>, enter your email, and follow the reset link sent to your inbox.</p>
                </div>
                <div class="list-group-item border-0 shadow-sm mb-2 rounded">
                    <h6 class="mb-1"><i class="fa fa-phone-alt text-primary mr-2"></i>Contact Us Directly</h6>
                    <p class="mb-0 text-muted small">Call us at <strong>+92 300 1234567</strong> or email <strong>support@faster.com</strong> — available Mon–Sat, 9am–6pm.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include('includes/footer.php'); ?>
