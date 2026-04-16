<?php
$page_title = 'FAQs - FASTER';
$hero_icon  = 'fa-question-circle';
$hero_title = 'Frequently Asked Questions';
$hero_sub   = 'Find answers to the most common questions about our services.';
$hero_breadcrumb = [['Home','index.php'],['FAQs','']];
include('includes/header.php');
include('includes/page_hero.php');
?>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div id="faqAccordion">

                <?php
                $faqs = [
                    ['How do I track my parcel?', 'Go to the <a href="tracking.php">Track Parcel</a> page and enter your tracking number to get real-time status updates.'],
                    ['How do I book a courier?', 'Register or login to your account, then go to "Book Courier" from your dashboard and fill in the sender and receiver details.'],
                    ['What areas do you deliver to?', 'We deliver across all major cities in Pakistan. Enter your destination at booking to check availability.'],
                    ['How long does delivery take?', 'Standard delivery takes 2-4 business days. Express delivery is available within 24 hours for select cities.'],
                    ['What if my parcel is lost or damaged?', 'Contact us immediately via the <a href="contact.php">Contact</a> page with your tracking number. We will investigate and resolve within 5 business days.'],
                    ['How do I cancel a booking?', 'You can cancel a booking from "My Couriers" in your dashboard before it is picked up by our agent.'],
                    ['What payment methods are accepted?', 'We accept cash on delivery (COD) and online bank transfers. More payment options coming soon.'],
                    ['How do I reset my password?', 'Click "Forgot Password" on the login page and follow the instructions sent to your registered email.'],
                ];
                foreach($faqs as $i => $faq): ?>
                <div class="card mb-3 border-0 shadow-sm">
                    <div class="card-header bg-white" id="faq<?= $i ?>">
                        <h6 class="mb-0">
                            <button class="btn btn-link text-dark font-weight-bold text-left w-100 p-0 <?= $i>0?'collapsed':'' ?>"
                                data-toggle="collapse" data-target="#collapse<?= $i ?>" aria-expanded="<?= $i==0?'true':'false' ?>">
                                <i class="fa fa-chevron-right text-primary mr-2 faq-icon"></i><?= $faq[0] ?>
                            </button>
                        </h6>
                    </div>
                    <div id="collapse<?= $i ?>" class="collapse <?= $i==0?'show':'' ?>" data-parent="#faqAccordion">
                        <div class="card-body text-muted"><?= $faq[1] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>

            </div>

            <div class="text-center mt-5">
                <p class="text-muted">Still have questions?</p>
                <a href="contact.php" class="btn btn-primary px-5">Contact Us</a>
            </div>
        </div>
    </div>
</div>
<style>
.btn-link:focus { box-shadow: none; text-decoration: none; }
.collapse.show ~ .card-header .faq-icon,
.collapsing ~ .card-header .faq-icon { transform: rotate(90deg); }
.faq-icon { transition: transform .2s; }
</style>
<?php include('includes/footer.php'); ?>
