<?php $bp = $base_path ?? ''; ?>
<!-- Footer -->
<footer style="background:linear-gradient(180deg,#0a0d12 0%,#060810 100%);border-top:1px solid #30363d;margin-top:60px;">
    <div class="container-fluid py-5 px-sm-3 px-md-5">
        <div class="row pt-4">
            <!-- Brand -->
            <div class="col-lg-3 col-md-6 mb-5">
                <a href="<?= $bp ?>index.php" style="text-decoration:none;">
                    <h3 style="color:#FF4800;font-weight:800;letter-spacing:2px;"><i class="fa fa-truck mr-2"></i>FASTER</h3>
                </a>
                <p style="color:#8b949e;font-size:13px;margin-top:12px;line-height:1.8;">Pakistan's leading courier management platform. Fast, reliable & AI-powered delivery solutions for modern businesses.</p>
                <div class="d-flex mt-3" style="gap:8px;">
                    <a class="footer-social" href="#"><i class="fab fa-twitter"></i></a>
                    <a class="footer-social" href="#"><i class="fab fa-facebook-f"></i></a>
                    <a class="footer-social" href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a class="footer-social" href="#"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 mb-5">
                <h6 style="color:#e6edf3;font-weight:700;letter-spacing:1px;text-transform:uppercase;font-size:12px;margin-bottom:20px;">Quick Links</h6>
                <div class="d-flex flex-column" style="gap:10px;">
                    <a class="footer-link" href="<?= $bp ?>index.php"><i class="fa fa-angle-right mr-2"></i>Home</a>
                    <a class="footer-link" href="<?= $bp ?>about.php"><i class="fa fa-angle-right mr-2"></i>About Us</a>
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-angle-right mr-2"></i>Services</a>
                    <a class="footer-link" href="<?= $bp ?>tracking.php"><i class="fa fa-angle-right mr-2"></i>Track Parcel</a>
                    <a class="footer-link" href="<?= $bp ?>blog.php"><i class="fa fa-angle-right mr-2"></i>Blog</a>
                    <a class="footer-link" href="<?= $bp ?>contact.php"><i class="fa fa-angle-right mr-2"></i>Contact</a>
                </div>
            </div>
            <!-- Services -->
            <div class="col-lg-3 col-md-6 mb-5">
                <h6 style="color:#e6edf3;font-weight:700;letter-spacing:1px;text-transform:uppercase;font-size:12px;margin-bottom:20px;">Our Services</h6>
                <div class="d-flex flex-column" style="gap:10px;">
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-box mr-2" style="color:#FF4800;"></i>Parcel Tracking</a>
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-shipping-fast mr-2" style="color:#FF4800;"></i>Express Delivery</a>
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-route mr-2" style="color:#FF4800;"></i>Route Management</a>
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-warehouse mr-2" style="color:#FF4800;"></i>Warehouse System</a>
                    <a class="footer-link" href="<?= $bp ?>service.php"><i class="fa fa-robot mr-2" style="color:#FF4800;"></i>AI Analytics</a>
                </div>
            </div>
            <!-- Contact + Newsletter -->
            <div class="col-lg-4 col-md-6 mb-5">
                <h6 style="color:#e6edf3;font-weight:700;letter-spacing:1px;text-transform:uppercase;font-size:12px;margin-bottom:20px;">Get In Touch</h6>
                <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:24px;">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:rgba(255,72,0,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa fa-map-marker-alt" style="color:#FF4800;font-size:12px;"></i></div>
                        <span style="color:#8b949e;font-size:13px;">Main Office, City Center, Pakistan</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:rgba(255,72,0,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa fa-phone-alt" style="color:#FF4800;font-size:12px;"></i></div>
                        <span style="color:#8b949e;font-size:13px;">+92 300 1234567</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:32px;height:32px;background:rgba(255,72,0,.1);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"><i class="fa fa-envelope" style="color:#FF4800;font-size:12px;"></i></div>
                        <span style="color:#8b949e;font-size:13px;">support@faster.com</span>
                    </div>
                </div>
                <h6 style="color:#e6edf3;font-weight:700;letter-spacing:1px;text-transform:uppercase;font-size:12px;margin-bottom:12px;">Newsletter</h6>
                <div class="input-group">
                    <input type="email" class="form-control" style="padding:14px 16px;border-radius:10px 0 0 10px!important;" placeholder="Your email address">
                    <div class="input-group-append">
                        <button class="btn btn-primary" style="border-radius:0 10px 10px 0!important;padding:14px 20px;font-weight:600;">Subscribe</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Bottom bar -->
    <div style="border-top:1px solid #30363d;padding:16px 40px;">
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-left">
                <p style="margin:0;color:#8b949e;font-size:13px;">&copy; <?= date('Y') ?> <strong style="color:#FF4800;">FASTER</strong> Courier Management. All Rights Reserved.</p>
            </div>
            <div class="col-md-6 text-center text-md-right">
                <ul class="nav d-inline-flex" style="gap:4px;">
                    <li class="nav-item"><a class="footer-link nav-link py-0" href="<?= $bp ?>privacy.php">Privacy</a></li>
                    <li class="nav-item"><a class="footer-link nav-link py-0" href="<?= $bp ?>terms.php">Terms</a></li>
                    <li class="nav-item"><a class="footer-link nav-link py-0" href="<?= $bp ?>faqs.php">FAQs</a></li>
                    <li class="nav-item"><a class="footer-link nav-link py-0" href="<?= $bp ?>help.php">Help</a></li>
                </ul>
            </div>
        </div>
    </div>
</footer>

<a href="#" class="btn btn-primary back-to-top" style="width:48px;height:48px;padding:0;display:flex;align-items:center;justify-content:center;border-radius:12px;"><i class="fa fa-angle-double-up"></i></a>

<style>
.footer-social { width:36px;height:36px;border:1px solid #30363d;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:#8b949e;font-size:13px;transition:all .3s; }
.footer-social:hover { background:#FF4800;border-color:#FF4800;color:#fff;transform:translateY(-3px);text-decoration:none; }
.footer-link { color:#8b949e;font-size:13px;transition:color .2s; }
.footer-link:hover { color:#FF4800;text-decoration:none; }
</style>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="<?= $bp ?>js/validation.js"></script>
<script>
$(function(){
    $(window).scroll(function(){ $('.back-to-top').toggle($(this).scrollTop()>100); });
    $('.back-to-top').click(function(e){ e.preventDefault(); $('html,body').animate({scrollTop:0},600); });
});
</script>
</body>
</html>
