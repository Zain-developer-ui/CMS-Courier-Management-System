<?php
session_start();
include('config.php');
include('includes/csrf.php');

if(isset($_SESSION['loggedin'])){ header("location: dashboard.php"); exit; }

$error = $success = '';

if(isset($_POST['send'])){
    csrf_verify();
    $email = trim($_POST['email']);
    $stmt = mysqli_prepare($con, "SELECT id, name FROM users_tbl WHERE email=?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if($row){
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        mysqli_query($con, "DELETE FROM password_resets WHERE email='".mysqli_real_escape_string($con,$email)."'");
        $ins = mysqli_prepare($con, "INSERT INTO password_resets(email,token,expires_at) VALUES(?,?,?)");
        mysqli_stmt_bind_param($ins, "sss", $email, $token, $expires);
        mysqli_stmt_execute($ins);
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
        $reset_link = (isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].$base.'/reset_password.php?token='.$token;

        // Send real email via PHPMailer
        $mail_sent = false;
        $mail_error = '';
        include_once __DIR__.'/includes/mail_config.php';
        $mail = getMailer();
        if($mail){
            try {
                $mail->addAddress($email, $row['name']);
                $mail->Subject = 'Password Reset - FASTER Courier';
                $mail->Body    = '
                <div style="font-family:Poppins,Arial,sans-serif;max-width:500px;margin:0 auto;background:#1c2128;border-radius:12px;overflow:hidden;">
                    <div style="background:#FF4800;padding:24px;text-align:center;">
                        <h2 style="color:#fff;margin:0;">🚚 FASTER Courier</h2>
                        <p style="color:rgba(255,255,255,.8);margin:6px 0 0;font-size:13px;">Password Reset Request</p>
                    </div>
                    <div style="padding:28px;color:#e6edf3;">
                        <p>Hello <strong>'.$row['name'].'</strong>,</p>
                        <p style="color:#8b949e;">Click the button below to reset your password. This link expires in <strong style="color:#FF4800;">1 hour</strong>.</p>
                        <div style="text-align:center;margin:24px 0;">
                            <a href="'.$reset_link.'" style="background:#FF4800;color:#fff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;">Reset My Password</a>
                        </div>
                        <p style="color:#8b949e;font-size:12px;">If you did not request this, ignore this email.</p>
                    </div>
                </div>';
                $mail->send();
                $mail_sent = true;
            } catch(Exception $e){
                $mail_error = $mail->ErrorInfo;
            }
        }

        $success = $mail_sent ? 'email_sent' : $reset_link;
        if($mail_error) $error = "Email error: $mail_error";
    } else {
        $error = "No account found with this email address.";
    }
}

$page_title = 'Forgot Password - FASTER';
$hero_icon  = 'fa-key';
$hero_title = 'Forgot Password';
$hero_sub   = 'Enter your email to receive a password reset link.';
$hero_breadcrumb = [['Home','index.php'],['Login','login.php'],['Forgot Password','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="shadow-lg rounded p-5" style="background:#1c2128;border:1px solid #30363d;">
                <div class="text-center mb-4">
                    <i class="fa fa-lock fa-3x text-primary mb-3"></i>
                    <h4 style="color:#e6edf3;">Reset Your Password</h4>
                    <p style="color:#8b949e;font-size:13px;">Enter your registered email address below.</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger"><i class="fa fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if($success === 'email_sent'): ?>
                    <div style="background:rgba(63,185,80,.1);border:1px solid rgba(63,185,80,.3);border-radius:10px;padding:20px;text-align:center;">
                        <i class="fa fa-envelope-open-text fa-3x" style="color:#3fb950;margin-bottom:12px;display:block;"></i>
                        <div style="color:#3fb950;font-weight:700;font-size:15px;margin-bottom:6px;">Email Sent!</div>
                        <p style="color:#8b949e;font-size:13px;margin:0;">Password reset link has been sent to your email address. Check your inbox (and spam folder).</p>
                    </div>
                <?php elseif($success): ?>
                    <div style="background:rgba(63,185,80,.1);border:1px solid rgba(63,185,80,.3);border-radius:10px;padding:16px 20px;margin-bottom:16px;">
                        <div style="color:#3fb950;font-weight:600;margin-bottom:8px;"><i class="fa fa-check-circle mr-2"></i>Reset Link Generated!</div>
                        <p style="color:#8b949e;font-size:12px;margin-bottom:8px;">Click the link below to reset your password (valid for 1 hour):</p>
                        <a href="<?= htmlspecialchars($success) ?>" style="color:#2f81f7;font-size:12px;word-break:break-all;"><?= htmlspecialchars($success) ?></a>
                    </div>
                <?php endif; ?>
                <?php if(!$success): ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;">Email Address</label>
                            <input type="email" name="email" class="form-control p-4" placeholder="Enter your registered email" required>
                        </div>
                        <button type="submit" name="send" class="btn btn-primary btn-block py-3">
                            <i class="fa fa-paper-plane mr-2"></i>Send Reset Link
                        </button>
                    </form>
                <?php endif; ?>

                <div class="text-center mt-4">
                    <a href="login.php" style="color:#8b949e;font-size:13px;"><i class="fa fa-arrow-left mr-1"></i>Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
