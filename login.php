<?php
session_start();
include('config.php');
include('includes/csrf.php');
include('includes/validation.php');
include('includes/audit.php');

if(isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true){
    header("location: dashboard.php");
    exit;
}

$error = '';
if(isset($_POST['submit'])){
    csrf_verify();

    // Rate limiting — 5 attempts = 15 min block
    $ip = $_SERVER['REMOTE_ADDR'];
    $_SESSION['login_attempts'][$ip] = $_SESSION['login_attempts'][$ip] ?? ['count'=>0,'time'=>time()];
    $att = &$_SESSION['login_attempts'][$ip];
    if($att['count'] >= 5 && (time() - $att['time']) < 900){
        $remaining = ceil((900 - (time() - $att['time'])) / 60);
        $error = "Too many failed attempts. Try again in {$remaining} minute(s).";
    } else {
        if((time() - $att['time']) >= 900) $att = ['count'=>0,'time'=>time()];
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if(!validateEmail($email)){
        $error = "Please enter a valid email address.";
        $att['count']++;
    } elseif(empty($password)){
        $error = "Password is required.";
    } else {

    $stmt = mysqli_prepare($con, "SELECT * FROM users_tbl WHERE email=?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if($row = mysqli_fetch_assoc($result)){
        if(password_verify($password, $row['password'])){
            // Email verification check
            if($row['id_role'] == 2 && isset($row['email_verified']) && $row['email_verified'] == 0){
                $error = "Please verify your email first. Check your inbox for the verification link.";
                $att['count']++;
            }
            // Admin account verification check
            elseif($row['id_role'] == 2 && isset($row['is_verified']) && $row['is_verified'] == 0){
                $error = "Your account is pending verification. Admin will verify within 2 business days.";
                $att['count']++;
            } else {
                $att = ['count'=>0,'time'=>time()]; // reset on success
                $_SESSION['loggedin'] = true;
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role'] = $row['id_role'];
                auditLog($con, 'user_login', 'User logged in: '.$row['email']);
                $role_redirects = [1=>'admin/dashboard.php', 2=>'user/dashboard.php', 3=>'agent/dashboard.php', 4=>'staff/dashboard.php', 5=>'delivery_boy/dashboard.php'];
                $redirect = $role_redirects[$row['id_role']] ?? 'dashboard.php';
                header("location: $redirect");
                exit;
            }
        } else {
            $error = "Invalid email or password.";
            auditLog($con, 'login_failed', 'Failed login attempt for: '.$email);
            $att['count']++; $att['time'] = $att['count']==1 ? time() : $att['time'];
        }
    } else {
        $error = "Invalid email or password.";
        auditLog($con, 'login_failed', 'Failed login attempt for: '.$email);
        $att['count']++; $att['time'] = $att['count']==1 ? time() : $att['time'];
    }
    } // end email/password valid check
    } // end rate limit else
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login - FASTER</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid bg-dark">
        <div class="row py-2 px-lg-5">
            <div class="col-lg-6 text-center text-lg-left mb-2 mb-lg-0">
                <div class="d-inline-flex align-items-center text-white">
                    <small><i class="fa fa-phone-alt mr-2"></i>+92 300 1234567</small>
                    <small class="px-3">|</small>
                    <small><i class="fa fa-envelope mr-2"></i>support@faster.com</small>
                </div>
            </div>
        </div>
    </div>

    <?php include('navbar.php'); ?>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="shadow-lg rounded p-5" style="background:#1c2128;border:1px solid #30363d;">
                    <div class="text-center mb-4">
                        <i class="fa fa-truck fa-3x text-primary mb-3"></i>
                        <h2 class="text-primary">Welcome Back</h2>
                        <p class="text-muted">Login to your FASTER account</p>
                    </div>

                    <?php if($error): ?>
                        <div class="alert alert-danger"><i class="fa fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" id="loginForm" novalidate>
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label>Email Address</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-envelope text-primary"></i></span>
                                </div>
                                <input type="email" name="email" class="form-control p-4" placeholder="Enter your email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                            </div>
                            <div class="invalid-feedback">Please enter a valid email.</div>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fa fa-lock text-primary"></i></span>
                                </div>
                                <input type="password" name="password" id="password" class="form-control p-4" placeholder="Enter your password" required>
                                <div class="input-group-append">
                                    <span class="input-group-text" style="cursor:pointer;" onclick="togglePass()"><i class="fa fa-eye" id="eyeIcon"></i></span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="remember">
                                <label class="custom-control-label" for="remember">Remember me</label>
                            </div>
                            <a href="forgot_password.php" class="text-muted" style="font-size:13px;">Forgot Password?</a>
                        </div>
                        <button type="submit" name="submit" class="btn btn-primary btn-block py-3">
                            <i class="fa fa-sign-in-alt mr-2"></i>Login
                        </button>
                    </form>
                    <div class="text-center mt-4">
                        <p>Don't have an account? <a href="signup.php" class="text-primary font-weight-bold">Sign Up</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container-fluid bg-dark text-white py-4 px-sm-3 px-md-5">
        <div class="row">
            <div class="col-12 text-center">
                <p class="m-0">&copy; FASTER Courier Management. All Rights Reserved.</p>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePass(){
            const p = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if(p.type === 'password'){ p.type = 'text'; icon.classList.replace('fa-eye','fa-eye-slash'); }
            else { p.type = 'password'; icon.classList.replace('fa-eye-slash','fa-eye'); }
        }
    </script>
</body>
</html>
