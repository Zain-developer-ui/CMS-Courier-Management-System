<?php
session_start();
include('config.php');
include('includes/csrf.php');

if(isset($_SESSION['loggedin'])){ header("location: dashboard.php"); exit; }

$token = trim($_GET['token'] ?? '');
$error = $success = '';
$valid = false;
$reset_email = '';

if($token){
    // Ensure table exists
    mysqli_query($con, "CREATE TABLE IF NOT EXISTS password_resets(id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(100), token VARCHAR(64), expires_at DATETIME, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");

    $chk = mysqli_prepare($con, "SELECT email, expires_at FROM password_resets WHERE token=?");
    mysqli_stmt_bind_param($chk, "s", $token);
    mysqli_stmt_execute($chk);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

    if($row){
        // Manual expiry check to avoid timezone issues
        if(strtotime($row['expires_at']) > time()){
            $valid = true;
            $reset_email = $row['email'];
        } else {
            $error = "This reset link has expired. Please request a new one.";
        }
    } else {
        $error = "This reset link is invalid or has already been used.";
    }
}

if(isset($_POST['reset']) && $valid){
    csrf_verify();
    $new = $_POST['password'];
    $con2 = $_POST['confirm'];
    if(strlen($new) < 8 || !preg_match('/[A-Z]/',$new) || !preg_match('/[0-9]/',$new) || !preg_match('/[^A-Za-z0-9]/',$new)){
        $error = "Password must be at least 8 characters with 1 uppercase, 1 number, and 1 symbol.";
    } elseif($new !== $con2){ $error = "Passwords do not match."; }
    else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $upd = mysqli_prepare($con, "UPDATE users_tbl SET password=? WHERE email=?");
        mysqli_stmt_bind_param($upd, "ss", $hashed, $reset_email);
        mysqli_stmt_execute($upd);
        mysqli_query($con, "DELETE FROM password_resets WHERE email='".mysqli_real_escape_string($con,$reset_email)."'");
        $success = "Password reset successfully! You can now login.";
        $valid = false;
    }
}

$page_title = 'Reset Password - FASTER';
$hero_icon  = 'fa-lock';
$hero_title = 'Reset Password';
$hero_breadcrumb = [['Home','index.php'],['Login','login.php'],['Reset Password','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-7">
            <div class="shadow-lg rounded p-5" style="background:#1c2128;border:1px solid #30363d;">
                <div class="text-center mb-4">
                    <i class="fa fa-shield-alt fa-3x text-primary mb-3"></i>
                    <h4 style="color:#e6edf3;">Set New Password</h4>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger"><i class="fa fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><i class="fa fa-check-circle mr-2"></i><?= $success ?></div>
                    <div class="text-center mt-3"><a href="login.php" class="btn btn-primary px-5">Go to Login</a></div>
                <?php elseif($valid): ?>
                    <form method="POST">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;">New Password</label>
                            <input type="password" name="password" id="password" class="form-control p-4" placeholder="Min 8 chars, 1 uppercase, 1 number, 1 symbol" required>
                        </div>
                        <div class="form-group">
                            <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;">Confirm Password</label>
                            <input type="password" name="confirm" id="confirm_password" class="form-control p-4" placeholder="Repeat password" required>
                        </div>
                        <button type="submit" name="reset" class="btn btn-primary btn-block py-3">
                            <i class="fa fa-save mr-2"></i>Reset Password
                        </button>
                    </form>
                <?php elseif(!$success): ?>
                    <div class="text-center">
                        <p style="color:#8b949e;">This link is invalid or expired.</p>
                        <a href="forgot_password.php" class="btn btn-primary">Request New Link</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include('includes/footer.php'); ?>
