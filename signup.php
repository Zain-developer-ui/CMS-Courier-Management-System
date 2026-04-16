<?php
session_start();
include('config.php');
include('includes/validation.php');
if(isset($_SESSION['loggedin'])){ header("location: dashboard.php"); exit; }

// Email verification helper
function sendVerificationEmail($con, $user_id, $email, $name){
    $token   = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));

    mysqli_query($con, "CREATE TABLE IF NOT EXISTS email_verifications(
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($con, "DELETE FROM email_verifications WHERE user_id=$user_id");
    $ins = mysqli_prepare($con, "INSERT INTO email_verifications(user_id,token,expires_at) VALUES(?,?,?)");
    mysqli_stmt_bind_param($ins, "iss", $user_id, $token, $expires);
    mysqli_stmt_execute($ins);

    $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    $verify_link = (isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].$base.'/verify_email.php?token='.$token;

    include_once __DIR__.'/includes/mail_config.php';
    $mail = getMailer();
    if(!$mail) return false;
    try {
        $mail->addAddress($email, $name);
        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Email - FASTER Courier';
        $mail->Body = '
        <div style="font-family:Poppins,Arial,sans-serif;max-width:500px;margin:0 auto;background:#1c2128;border-radius:12px;overflow:hidden;">
            <div style="background:#FF4800;padding:24px;text-align:center;">
                <h2 style="color:#fff;margin:0;">🚚 FASTER Courier</h2>
                <p style="color:rgba(255,255,255,.8);margin:6px 0 0;font-size:13px;">Email Verification</p>
            </div>
            <div style="padding:28px;color:#e6edf3;">
                <p>Hello <strong>'.$name.'</strong>,</p>
                <p style="color:#8b949e;">Thank you for registering! Please verify your email address to activate your account.</p>
                <div style="text-align:center;margin:24px 0;">
                    <a href="'.$verify_link.'" style="background:#FF4800;color:#fff;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;">Verify My Email</a>
                </div>
                <p style="color:#8b949e;font-size:12px;">This link expires in <strong style="color:#FF4800;">24 hours</strong>.<br>If you did not register, ignore this email.</p>
            </div>
        </div>';
        $mail->send();
        return true;
    } catch(Exception $e){ return false; }
}

$error = $success = '';

if(isset($_POST['signup'])){
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $cnic     = trim($_POST['cnic'] ?? '');
    $city     = trim($_POST['city'] ?? '');
    $dob      = trim($_POST['dob'] ?? '');

    if(!validateName($name)){
        $error = "Full name must be at least 3 characters.";
    } elseif(!validateEmail($email)){
        $error = "Please enter a valid email address.";
    } elseif(!validatePhone($phone)){
        $error = "Phone number must be 10-13 digits (e.g. 03001234567).";
    } elseif($cnic && !validateCNIC($cnic)){
        $error = "CNIC format invalid. Use: 12345-1234567-1";
    } elseif(empty($address) || strlen($address) < 10){
        $error = "Please enter a complete address (min 10 characters).";
    } elseif(!validatePassword($password)){
        $error = "Password must be at least 8 characters with 1 uppercase letter, 1 number, and 1 symbol.";
    } elseif($password !== $confirm){
        $error = "Passwords do not match.";
    } elseif(!validateFileUpload($_FILES['address_proof'] ?? null)){
        $error = "Address proof required. JPG, PNG or PDF, max 2MB.";
    } else {
        $ext = strtolower(pathinfo($_FILES['address_proof']['name'], PATHINFO_EXTENSION));
            $chk = mysqli_prepare($con, "SELECT id FROM users_tbl WHERE email=?");
            mysqli_stmt_bind_param($chk, "s", $email);
            mysqli_stmt_execute($chk);
            mysqli_stmt_store_result($chk);
            if(mysqli_stmt_num_rows($chk) > 0){
                $error = "This email is already registered.";
            } else {
                $proof_dir = 'uploads/proofs/';
                if(!is_dir($proof_dir)) mkdir($proof_dir, 0755, true);
                $proof_file = 'proof_'.time().'_'.rand(100,999).'.'.$ext;
                if(move_uploaded_file($_FILES['address_proof']['tmp_name'], $proof_dir.$proof_file)){
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    // Add email_verified column if not exists
                    mysqli_query($con, "ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) DEFAULT 0");
                    mysqli_query($con, "ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL");
                    mysqli_query($con, "ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS dob DATE DEFAULT NULL");
                    $stmt = mysqli_prepare($con, "INSERT INTO users_tbl(name,email,phone,address,password,id_role,address_proof,is_verified,email_verified,cnic,city,dob) VALUES(?,?,?,?,?,2,?,0,0,?,?,?)");
                    mysqli_stmt_bind_param($stmt, "sssssssss", $name, $email, $phone, $address, $hashed, $proof_file, $cnic, $city, $dob);
                    if(mysqli_stmt_execute($stmt)){
                        $uid = mysqli_insert_id($con);
                        $mail_sent = sendVerificationEmail($con, $uid, $email, $name);
                        $success = $mail_sent ? 'email_sent' : 'no_email';
                    } else { $error = "Registration failed. Please try again."; }
                } else { $error = "Failed to upload file. Please try again."; }
            }
        }
    }

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sign Up - FASTER</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <style>
    #citySelect{
        display:block;
        width:100%;
        padding:12px 14px;
        font-size:1rem;
        font-family:'Poppins',sans-serif;
        background:#0f1117;
        color:#e6edf3;
        border:1px solid #30363d;
        border-radius:4px;
        appearance:none;
        -webkit-appearance:none;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%238b949e' d='M1 1l5 5 5-5'/%3E%3C/svg%3E");
        background-repeat:no-repeat;
        background-position:right 14px center;
        cursor:pointer;
    }
    #citySelect:focus{
        outline:none;
        border-color:#FF4800;
        box-shadow:0 0 0 3px rgba(255,72,0,.15);
    }
    #citySelect option{
        background:#1c2128;
        color:#e6edf3;
    }
    </style>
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
            <div class="col-lg-6 col-md-8">

                <?php if($success === 'email_sent'): ?>
                <!-- Email Sent State -->
                <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:50px 40px;text-align:center;">
                    <div style="width:80px;height:80px;background:rgba(47,129,247,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;font-size:36px;color:#2f81f7;">
                        <i class="fa fa-envelope-open-text"></i>
                    </div>
                    <h3 style="color:#e6edf3;margin-bottom:12px;">Check Your Email!</h3>
                    <p style="color:#8b949e;margin-bottom:8px;">We've sent a verification link to your email address.</p>
                    <div style="background:rgba(47,129,247,.08);border:1px solid rgba(47,129,247,.2);border-radius:10px;padding:16px 20px;margin:20px 0;">
                        <i class="fa fa-info-circle" style="color:#2f81f7;margin-right:8px;"></i>
                        <strong style="color:#2f81f7;">Two steps remaining:</strong>
                        <ol style="color:#8b949e;font-size:13px;margin:10px 0 0;padding-left:20px;text-align:left;">
                            <li style="margin-bottom:6px;">Click the verification link in your email</li>
                            <li>Wait for admin to verify your account (2 business days)</li>
                        </ol>
                    </div>
                    <a href="login.php" style="display:inline-block;background:#2f81f7;color:#fff;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;margin-top:8px;">
                        <i class="fa fa-sign-in-alt mr-2"></i>Go to Login
                    </a>
                </div>

                <?php elseif($success === 'no_email'): ?>
                <!-- Registered but email failed -->
                <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:50px 40px;text-align:center;">
                    <div style="width:80px;height:80px;background:rgba(63,185,80,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;font-size:36px;color:#3fb950;">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <h3 style="color:#e6edf3;margin-bottom:12px;">Registration Submitted!</h3>
                    <p style="color:#8b949e;margin-bottom:8px;">Your account has been created successfully.</p>
                    <div style="background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.3);border-radius:10px;padding:16px 20px;margin:20px 0;">
                        <i class="fa fa-exclamation-triangle" style="color:#d29922;margin-right:8px;"></i>
                        <strong style="color:#d29922;">Email could not be sent.</strong>
                        <p style="color:#8b949e;font-size:13px;margin:8px 0 0;">Please contact admin to verify your account manually.</p>
                    </div>
                    <a href="login.php" style="display:inline-block;background:#2f81f7;color:#fff;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;margin-top:8px;">
                        <i class="fa fa-sign-in-alt mr-2"></i>Go to Login
                    </a>
                </div>

                <?php elseif($success === 'true'): ?>
                <!-- Success State -->
                <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:50px 40px;text-align:center;">
                    <div style="width:80px;height:80px;background:rgba(63,185,80,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 24px;font-size:36px;color:#3fb950;">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <h3 style="color:#e6edf3;margin-bottom:12px;">Registration Submitted!</h3>
                    <p style="color:#8b949e;margin-bottom:8px;">Your account has been created successfully.</p>
                    <div style="background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.3);border-radius:10px;padding:16px 20px;margin:20px 0;">
                        <i class="fa fa-clock" style="color:#d29922;margin-right:8px;"></i>
                        <strong style="color:#d29922;">Account Verification Pending</strong>
                        <p style="color:#8b949e;font-size:13px;margin:8px 0 0;">Your account is under review. Admin will verify your account within <strong style="color:#d29922;">2 business days</strong>. You will be able to login after verification.</p>
                    </div>
                    <a href="login.php" style="display:inline-block;background:#2f81f7;color:#fff;padding:12px 32px;border-radius:8px;text-decoration:none;font-weight:600;margin-top:8px;">
                        <i class="fa fa-sign-in-alt mr-2"></i>Go to Login
                    </a>
                </div>

                <?php else: ?>
                <!-- Signup Form -->
                <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:40px;">
                    <div class="text-center mb-4">
                        <i class="fa fa-user-plus fa-3x text-primary mb-3"></i>
                        <h3 style="color:#e6edf3;">Create Account</h3>
                        <p style="color:#8b949e;">Join FASTER Courier Management</p>
                    </div>

                    <?php if($error): ?>
                        <div style="background:rgba(248,81,73,.1);border:1px solid rgba(248,81,73,.3);color:#f85149;padding:12px 16px;border-radius:8px;margin-bottom:20px;font-size:13px;">
                            <i class="fa fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="signupForm" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Full Name *</label>
                                    <input type="text" name="name" class="form-control p-3" placeholder="As per CNIC" required value="<?= isset($_POST['name'])?htmlspecialchars($_POST['name']):'' ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">CNIC Number *</label>
                                    <input type="text" name="cnic" class="form-control p-3 cnic-input" placeholder="12345-1234567-1" maxlength="15" required value="<?= isset($_POST['cnic'])?htmlspecialchars($_POST['cnic']):'' ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Email Address *</label>
                                    <input type="email" name="email" class="form-control p-3" placeholder="Enter your email" required value="<?= isset($_POST['email'])?htmlspecialchars($_POST['email']):'' ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Phone Number *</label>
                                    <input type="tel" name="phone" class="form-control p-3" placeholder="03001234567" required value="<?= isset($_POST['phone'])?htmlspecialchars($_POST['phone']):'' ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">City *</label>
                                    <select name="city" id="citySelect" required>
                                        <option value="">-- Select City --</option>
                                        <?php foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Sukkur','Bahawalpur','Sargodha','Other'] as $c): ?>
                                        <option value="<?= $c ?>" <?= (isset($_POST['city'])&&$_POST['city']==$c)?'selected':'' ?>><?= $c ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Date of Birth</label>
                                    <input type="date" name="dob" class="form-control p-3" value="<?= isset($_POST['dob'])?htmlspecialchars($_POST['dob']):'' ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Complete Address *</label>
                            <textarea name="address" class="form-control p-3" rows="2" placeholder="House No, Street, Area" required><?= isset($_POST['address'])?htmlspecialchars($_POST['address']):'' ?></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Password *</label>
                                    <div class="input-group">
                                        <input type="password" name="password" id="password" class="form-control p-3" placeholder="Min 8 chars, 1 uppercase, 1 number, 1 symbol" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text" style="cursor:pointer;" tabindex="0" onclick="togglePass('password','eye1')"><i class="fa fa-eye" id="eye1"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Confirm Password *</label>
                                    <div class="input-group">
                                        <input type="password" name="confirm_password" id="confirm_password" class="form-control p-3" placeholder="Repeat password" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text" style="cursor:pointer;" tabindex="0" onclick="togglePass('confirm_password','eye2')"><i class="fa fa-eye" id="eye2"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Address Proof -->
                        <div class="form-group">
                            <label style="color:#8b949e;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">Address Proof *</label>
                            <div style="border:2px dashed #30363d;border-radius:10px;padding:20px;text-align:center;cursor:pointer;" onclick="document.getElementById('proof_file').click()">
                                <i class="fa fa-id-card fa-2x mb-2" style="color:#2f81f7;"></i>
                                <p style="color:#8b949e;font-size:13px;margin:8px 0 4px;" id="proof_label">Click to upload document</p>
                                <p style="color:#8b949e;font-size:11px;margin:0;">CNIC &bull; Passport &bull; Utility Bill &bull; Bank Statement</p>
                                <p style="color:#8b949e;font-size:11px;margin:4px 0 0;">JPG, PNG, PDF &bull; Max 2MB</p>
                            </div>
                            <input type="file" name="address_proof" id="proof_file" accept=".jpg,.jpeg,.png,.pdf" required style="display:none;">
                        </div>

                        <div class="form-group">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="terms" required>
                                <label class="custom-control-label" for="terms" style="color:#8b949e;">I agree to the <a href="#" class="text-primary">Terms & Conditions</a></label>
                            </div>
                        </div>

                        <button type="submit" name="signup" class="btn btn-primary btn-block py-3" style="border-radius:8px;font-weight:600;">
                            <i class="fa fa-user-plus mr-2"></i>Create Account
                        </button>
                    </form>
                    <div class="text-center mt-4">
                        <p style="color:#8b949e;">Already have an account? <a href="login.php" class="text-primary font-weight-bold">Login</a></p>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <div class="container-fluid bg-dark text-white py-4">
        <div class="col-12 text-center"><p class="m-0">&copy; FASTER Courier Management. All Rights Reserved.</p></div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
    <script src="js/validation.js"></script>
    <script>
        document.getElementById('proof_file').addEventListener('change', function(){
            document.getElementById('proof_label').textContent = this.files[0] ? this.files[0].name : 'Click to upload document';
        });
        function togglePass(id, iconId){
            var f = document.getElementById(id);
            var i = document.getElementById(iconId);
            if(f.type==='password'){ f.type='text'; i.className='fa fa-eye-slash'; }
            else { f.type='password'; i.className='fa fa-eye'; }
        }
        // CNIC auto-format
        document.querySelectorAll('.cnic-input').forEach(function(inp){
            inp.addEventListener('input', function(){
                var v = this.value.replace(/[^0-9]/g,'');
                if(v.length > 5) v = v.slice(0,5)+'-'+v.slice(5);
                if(v.length > 13) v = v.slice(0,13)+'-'+v.slice(13);
                this.value = v.slice(0,15);
            });
        });
        document.getElementById('signupForm').addEventListener('submit', function(e){
            var p = document.getElementById('password').value;
            var c = document.getElementById('confirm_password').value;
            if(p.length < 8){ alert('Password must be at least 8 characters.'); e.preventDefault(); return; }
            if(!/[A-Z]/.test(p)){ alert('Password must contain at least 1 uppercase letter.'); e.preventDefault(); return; }
            if(!/[0-9]/.test(p)){ alert('Password must contain at least 1 number.'); e.preventDefault(); return; }
            if(!/[^A-Za-z0-9]/.test(p)){ alert('Password must contain at least 1 symbol (e.g. @, #, !).'); e.preventDefault(); return; }
            if(p !== c){ alert('Passwords do not match!'); e.preventDefault(); }
        });
    </script>
</body>
</html>
