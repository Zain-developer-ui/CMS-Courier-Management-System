<?php
$page_title = 'Terms & Conditions - FASTER';
$hero_icon  = 'fa-file-contract';
$hero_title = 'Terms & Conditions';
$hero_sub   = 'Please read these terms carefully before using our services.';
$hero_breadcrumb = [['Home','index.php'],['Terms & Conditions','']];
include('includes/header.php');
include('includes/page_hero.php');
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <p class="text-muted">Last updated: <?= date('d F Y') ?></p>

            <h5 class="text-primary mt-4">1. Acceptance of Terms</h5>
            <p>By registering or using FASTER Courier Management System, you agree to these terms. If you do not agree, please do not use our services.</p>

            <h5 class="text-primary mt-4">2. Account Registration & Verification</h5>
            <ul>
                <li>All users must provide a valid CNIC number during registration.</li>
                <li>Email verification is mandatory before account activation.</li>
                <li>Admin verification is required before booking couriers or submitting complaints.</li>
                <li>Staff accounts (Agent, Staff Member, Delivery Boy) are created by admin only and require email OTP verification.</li>
                <li>Delivery Boys must provide a valid driving license and vehicle number.</li>
                <li>Providing false identity documents will result in permanent account suspension.</li>
            </ul>

            <h5 class="text-primary mt-4">3. User Responsibilities</h5>
            <ul>
                <li>Provide accurate sender and receiver information for all bookings.</li>
                <li>Do not ship prohibited or illegal items.</li>
                <li>Keep your account credentials confidential.</li>
                <li>Report any unauthorized account access immediately.</li>
                <li>Do not attempt to submit fraudulent or duplicate complaints.</li>
            </ul>

            <h5 class="text-primary mt-4">4. Complaint Policy</h5>
            <ul>
                <li>Only verified users may submit complaints.</li>
                <li>Maximum 3 open/unresolved complaints allowed at any time.</li>
                <li>Maximum 2 complaints per courier shipment.</li>
                <li>Maximum 5 complaints per user per 7-day period.</li>
                <li>Duplicate complaints (same subject within 24 hours) are automatically flagged as fraud.</li>
                <li>Fraudulent complaint attempts are logged and may result in account suspension.</li>
                <li>We aim to respond to all complaints within 24 hours.</li>
            </ul>

            <h5 class="text-primary mt-4">5. Prohibited Items</h5>
            <p>The following items are strictly prohibited: illegal substances, weapons, flammable materials, counterfeit goods, and any items banned by Pakistani law.</p>

            <h5 class="text-primary mt-4">6. Liability</h5>
            <p>FASTER is not liable for delays caused by natural disasters, government actions, or incorrect address information provided by the user. Maximum liability for lost parcels is limited to the declared value.</p>

            <h5 class="text-primary mt-4">7. Staff & Delivery Boy Conduct</h5>
            <ul>
                <li>Staff must handle all parcels with care and professionalism.</li>
                <li>Delivery Boys must carry their CNIC and driving license at all times during delivery.</li>
                <li>Cash-on-delivery amounts must be reported and submitted accurately.</li>
                <li>Any misconduct may result in immediate termination and legal action.</li>
            </ul>

            <h5 class="text-primary mt-4">8. Account Termination</h5>
            <p>We reserve the right to suspend or terminate accounts that violate these terms, submit fraudulent complaints, or provide false identity documents, without prior notice.</p>

            <h5 class="text-primary mt-4">9. Changes to Terms</h5>
            <p>We may update these terms at any time. Continued use of the platform after changes constitutes acceptance of the new terms.</p>

            <h5 class="text-primary mt-4">10. Contact</h5>
            <p>Questions about these terms? <a href="contact.php">Contact us</a> or email <strong>support@faster.com</strong>.</p>
        </div>
    </div>
</div>
<?php include('includes/footer.php'); ?>
