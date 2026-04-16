<?php
session_start();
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

$page_title = 'Contact Us - FASTER';
$hero_icon  = 'fa-envelope';
$hero_title = 'Contact Us';
$hero_sub   = 'Have a question? We\'d love to hear from you.';
$hero_breadcrumb = [['Home','index.php'],['Contact','']];
include('includes/header.php');
include('includes/page_hero.php');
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

<?php include('includes/footer.php'); ?>
