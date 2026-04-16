<?php
$page_title = 'Privacy Policy - FASTER';
$hero_icon  = 'fa-shield-alt';
$hero_title = 'Privacy Policy';
$hero_sub   = 'How we collect, use and protect your personal information.';
$hero_breadcrumb = [['Home','index.php'],['Privacy Policy','']];
include('includes/header.php');
include('includes/page_hero.php');
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <p class="text-muted">Last updated: <?= date('d F Y') ?></p>

            <h5 class="text-primary mt-4">1. Information We Collect</h5>
            <p>We collect information you provide when registering, booking a courier, or contacting us — including:</p>
            <ul>
                <li>Full name, email address, phone number, and home address</li>
                <li>CNIC number and CNIC photo (for identity verification)</li>
                <li>Driving license number and photo (for Delivery Boys only)</li>
                <li>Address proof documents (utility bill, bank statement, etc.)</li>
                <li>Date of birth and city</li>
                <li>Courier booking details (sender/receiver info, parcel details)</li>
            </ul>

            <h5 class="text-primary mt-4">2. How We Use Your Information</h5>
            <ul>
                <li>To verify your identity and activate your account</li>
                <li>To process and deliver your courier bookings</li>
                <li>To send tracking updates and OTP codes via email</li>
                <li>To detect and prevent fraudulent activity</li>
                <li>To respond to complaints and support requests</li>
                <li>To improve our platform and services</li>
            </ul>

            <h5 class="text-primary mt-4">3. Identity Verification & Document Storage</h5>
            <p>CNIC images, license photos, and address proof documents are stored securely on our servers. They are used solely for identity verification by our admin team and are never shared with third parties. Documents are retained for the duration of your account and deleted upon account closure.</p>

            <h5 class="text-primary mt-4">4. Fraud Detection</h5>
            <p>We automatically monitor complaint submissions and booking activity for fraudulent patterns. Flagged activity is reviewed by our admin team. Repeated fraud attempts may result in account suspension and reporting to relevant authorities.</p>

            <h5 class="text-primary mt-4">5. Data Security</h5>
            <p>We use industry-standard encryption and security measures to protect your personal data. Passwords are hashed using bcrypt. Your information is never sold to third parties.</p>

            <h5 class="text-primary mt-4">6. Cookies</h5>
            <p>We use cookies to maintain your session and improve your experience. You can disable cookies in your browser settings, though some features may not work properly.</p>

            <h5 class="text-primary mt-4">7. Your Rights</h5>
            <p>You have the right to access, update, or request deletion of your personal information at any time by contacting us at <strong>support@faster.com</strong>. Note that identity documents may be retained for legal compliance purposes.</p>

            <h5 class="text-primary mt-4">8. Contact Us</h5>
            <p>For any privacy-related questions, please <a href="contact.php">contact us</a> or email <strong>support@faster.com</strong>.</p>
        </div>
    </div>
</div>
<?php include('includes/footer.php'); ?>
