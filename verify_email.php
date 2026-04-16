<?php
session_start();
include('config.php');

$token = trim($_GET['token'] ?? '');
$status = 'invalid';

if($token){
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_verifications(
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Add email_verified column if not exists
    mysqli_query($con, "ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) DEFAULT 0");

    $chk = mysqli_prepare($con, "SELECT user_id, expires_at FROM email_verifications WHERE token=?");
    mysqli_stmt_bind_param($chk, "s", $token);
    mysqli_stmt_execute($chk);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

    if($row){
        if(strtotime($row['expires_at']) > time()){
            $uid = $row['user_id'];
            // Mark email as verified
            $upd = mysqli_prepare($con, "UPDATE users_tbl SET email_verified=1 WHERE id=?");
            mysqli_stmt_bind_param($upd, "i", $uid);
            mysqli_stmt_execute($upd);
            // Delete token
            mysqli_query($con, "DELETE FROM email_verifications WHERE user_id=$uid");
            $status = 'success';
        } else {
            $status = 'expired';
        }
    }
}

$page_title = 'Email Verification - FASTER';
$hero_icon  = 'fa-envelope-open-text';
$hero_title = 'Email Verification';
$hero_breadcrumb = [['Home','index.php'],['Verify Email','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="shadow-lg rounded p-5 text-center" style="background:#1c2128;border:1px solid #30363d;">

                <?php if($status === 'success'): ?>
                    <div style="width:80px;height:80px;background:rgba(63,185,80,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:36px;color:#3fb950;">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <h4 style="color:#e6edf3;margin-bottom:10px;">Email Verified!</h4>
                    <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Your email has been verified successfully.</p>
                    <div style="background:rgba(210,153,34,.08);border:1px solid rgba(210,153,34,.25);border-radius:10px;padding:14px 18px;margin-bottom:20px;">
                        <i class="fa fa-clock" style="color:#d29922;margin-right:8px;"></i>
                        <strong style="color:#d29922;">Account Verification Pending</strong>
                        <p style="color:#8b949e;font-size:12px;margin:6px 0 0;">Admin will verify your account within 2 business days. You'll be able to login after that.</p>
                    </div>
                    <a href="login.php" class="btn btn-primary px-5 py-2">Go to Login</a>

                <?php elseif($status === 'expired'): ?>
                    <div style="width:80px;height:80px;background:rgba(210,153,34,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:36px;color:#d29922;">
                        <i class="fa fa-clock"></i>
                    </div>
                    <h4 style="color:#e6edf3;margin-bottom:10px;">Link Expired</h4>
                    <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">This verification link has expired (valid for 24 hours).</p>
                    <a href="signup.php" class="btn btn-primary px-5 py-2">Register Again</a>

                <?php else: ?>
                    <div style="width:80px;height:80px;background:rgba(248,81,73,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:36px;color:#f85149;">
                        <i class="fa fa-times-circle"></i>
                    </div>
                    <h4 style="color:#e6edf3;margin-bottom:10px;">Invalid Link</h4>
                    <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">This verification link is invalid or has already been used.</p>
                    <a href="signup.php" class="btn btn-primary px-5 py-2">Register Again</a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
