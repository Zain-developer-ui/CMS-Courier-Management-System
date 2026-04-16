<?php
session_start();
include('../config.php');
include_once('../includes/mail_config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

$success = $error = '';
$step = isset($_POST['step']) ? $_POST['step'] : 'form';

// ── STEP 2: Verify OTP ──────────────────────────────────────────────────────
if($step === 'verify_otp' && isset($_POST['otp'])){
    $pending = $_SESSION['pending_staff'] ?? null;
    if(!$pending){ $error = "Session expired. Please start again."; $step = 'form'; }
    else {
        $entered = trim($_POST['otp']);
        if($entered === $pending['otp'] && time() < $pending['otp_expires']){
            // Insert user
            $d = $pending;
            $hashed = password_hash($d['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($con,
                "INSERT INTO users_tbl (name,email,phone,address,password,id_role,is_verified,email_verified,cnic,added_by_admin,staff_otp_verified) VALUES(?,?,?,?,?,?,1,1,?,?,1)");
            mysqli_stmt_bind_param($stmt, "sssssisi", $d['name'],$d['email'],$d['phone'],$d['address'],$hashed,$d['role'],$d['cnic'],$_SESSION['user_id']);
            if(mysqli_stmt_execute($stmt)){
                $uid = mysqli_insert_id($con);
                // Save extra docs
                if(!empty($d['cnic_img'])){
                    mysqli_query($con,"UPDATE users_tbl SET cnic_img='{$d['cnic_img']}' WHERE id=$uid");
                }
                if(!empty($d['license_no'])){
                    mysqli_query($con,"UPDATE users_tbl SET license_no='{$d['license_no']}', license_img='{$d['license_img']}', vehicle_no='{$d['vehicle_no']}', emergency_contact='{$d['emergency_contact']}' WHERE id=$uid");
                }
                $role_names = [3=>'Delivery Agent', 4=>'Staff Member', 5=>'Delivery Boy'];
                $success = $role_names[$d['role']]." <strong>".htmlspecialchars($d['name'])."</strong> added & verified successfully!";
                unset($_SESSION['pending_staff']);
                $step = 'done';
            } else {
                $error = "Database error. Try again.";
                $step = 'verify_otp';
            }
        } else {
            $error = "Invalid or expired OTP. Please try again.";
            $step = 'verify_otp';
        }
    }
}

// ── STEP 1: Form Submit → Send OTP ─────────────────────────────────────────
if($step === 'form' && isset($_POST['submit'])){
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $role    = (int)$_POST['role'];
    $pass    = $_POST['password'];
    $cnic    = trim($_POST['cnic'] ?? '');
    $license_no = trim($_POST['license_no'] ?? '');
    $vehicle_no = trim($_POST['vehicle_no'] ?? '');
    $emergency  = trim($_POST['emergency_contact'] ?? '');

    if(!in_array($role, [3, 4, 5])){
        $error = "Invalid role selected.";
    } elseif(empty($name)||empty($email)||empty($phone)||empty($address)||empty($pass)){
        $error = "All basic fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email format.";
    } elseif(strlen($pass) < 6){
        $error = "Password must be at least 6 characters.";
    } elseif(empty($cnic) || !preg_match('/^\d{5}-\d{7}-\d$/', $cnic)){
        $error = "Valid CNIC is required (format: 12345-1234567-1).";
    } elseif($role == 5 && empty($license_no)){
        $error = "Driving license number is required for Delivery Boy.";
    } else {
        // Check email unique
        $chk = mysqli_prepare($con, "SELECT id FROM users_tbl WHERE email=?");
        mysqli_stmt_bind_param($chk, "s", $email);
        mysqli_stmt_execute($chk); mysqli_stmt_store_result($chk);
        if(mysqli_stmt_num_rows($chk) > 0){
            $error = "Email already exists.";
        } else {
            // Handle file uploads
            $upload_dir = '../uploads/docs/';
            if(!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

            $cnic_img = '';
            if(!empty($_FILES['cnic_img']['name'])){
                $ext = strtolower(pathinfo($_FILES['cnic_img']['name'], PATHINFO_EXTENSION));
                if(!in_array($ext,['jpg','jpeg','png'])){ $error = "CNIC image must be JPG or PNG."; goto end_form; }
                $cnic_img = 'cnic_'.time().'_'.rand(100,999).'.'.$ext;
                move_uploaded_file($_FILES['cnic_img']['tmp_name'], $upload_dir.$cnic_img);
            }

            $license_img = '';
            if($role == 5 && !empty($_FILES['license_img']['name'])){
                $ext = strtolower(pathinfo($_FILES['license_img']['name'], PATHINFO_EXTENSION));
                if(!in_array($ext,['jpg','jpeg','png'])){ $error = "License image must be JPG or PNG."; goto end_form; }
                $license_img = 'lic_'.time().'_'.rand(100,999).'.'.$ext;
                move_uploaded_file($_FILES['license_img']['tmp_name'], $upload_dir.$license_img);
            }

            // Generate OTP
            $otp = str_pad(rand(0,999999), 6, '0', STR_PAD_LEFT);
            $otp_expires = time() + 600; // 10 min

            // Send OTP email
            $mail = getMailer();
            $mail_sent = false;
            if($mail){
                try {
                    $mail->addAddress($email, $name);
                    $mail->Subject = 'Your OTP - FASTER Courier Staff Account';
                    $mail->Body = '
                    <div style="font-family:Poppins,Arial,sans-serif;max-width:480px;margin:0 auto;background:#1c2128;border-radius:12px;overflow:hidden;">
                        <div style="background:#FF4800;padding:20px;text-align:center;">
                            <h2 style="color:#fff;margin:0;">🚚 FASTER Courier</h2>
                            <p style="color:rgba(255,255,255,.8);margin:4px 0 0;font-size:13px;">Staff Account Verification</p>
                        </div>
                        <div style="padding:28px;color:#e6edf3;">
                            <p>Hello <strong>'.$name.'</strong>,</p>
                            <p style="color:#8b949e;">Admin has created a staff account for you. Use the OTP below to verify:</p>
                            <div style="text-align:center;margin:24px 0;">
                                <div style="background:#0f1117;border:2px solid #FF4800;border-radius:12px;padding:20px;display:inline-block;">
                                    <div style="font-size:36px;font-weight:700;letter-spacing:8px;color:#FF4800;">'.$otp.'</div>
                                </div>
                            </div>
                            <p style="color:#8b949e;font-size:12px;">This OTP expires in <strong style="color:#FF4800;">10 minutes</strong>.<br>Your login email: <strong style="color:#e6edf3;">'.$email.'</strong></p>
                        </div>
                    </div>';
                    $mail->send();
                    $mail_sent = true;
                } catch(Exception $e){ $mail_sent = false; }
            }

            if(!$mail_sent){
                $error = "Failed to send OTP email. Check mail config.";
            } else {
                // Store in session
                $_SESSION['pending_staff'] = [
                    'name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,
                    'password'=>$pass,'role'=>$role,'cnic'=>$cnic,
                    'cnic_img'=>$cnic_img,'license_no'=>$license_no,
                    'license_img'=>$license_img,'vehicle_no'=>$vehicle_no,
                    'emergency_contact'=>$emergency,
                    'otp'=>$otp,'otp_expires'=>$otp_expires
                ];
                $step = 'verify_otp';
            }
        }
    }
    end_form:;
}

$active_page = 'add_user'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Add User - Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.role-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:20px;}
.role-card{border:2px solid var(--border);border-radius:10px;padding:14px 12px;text-align:center;cursor:pointer;transition:all .2s;}
.role-card:hover{border-color:var(--accent);}
.role-card.selected-3{border-color:var(--success);background:rgba(63,185,80,.08);}
.role-card.selected-4{border-color:var(--warning);background:rgba(210,153,34,.08);}
.role-card.selected-5{border-color:var(--orange);background:rgba(255,166,87,.08);}
.role-card i{font-size:22px;display:block;margin-bottom:8px;}
.role-card .rtitle{font-size:13px;font-weight:600;color:var(--text-primary);}
.role-card .rdesc{font-size:11px;color:var(--text-muted);margin-top:3px;}
.section-divider{border:none;border-top:1px solid var(--border);margin:20px 0;}
.otp-input{font-size:28px;letter-spacing:12px;text-align:center;font-weight:700;font-family:monospace;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>

<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-user-plus" style="color:var(--accent);margin-right:8px;"></i>Add Staff User</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>

    <div class="ds-content">
        <div style="max-width:660px;">

        <?php if($success): ?>
        <div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?>
            <a href="add_user.php" style="margin-left:12px;color:var(--success);font-weight:600;">Add Another</a>
            &nbsp;|&nbsp;
            <a href="users.php" style="color:var(--success);font-weight:600;">View All Users</a>
        </div>

        <?php elseif($step === 'verify_otp'): ?>
        <!-- OTP Verification Step -->
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-envelope-open-text" style="color:var(--accent);margin-right:8px;"></i>Verify Email OTP</h6>
            </div>
            <div class="ds-card-body" style="text-align:center;padding:32px;">
                <div style="width:64px;height:64px;background:rgba(47,129,247,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:28px;color:#2f81f7;">
                    <i class="fa fa-envelope-open-text"></i>
                </div>
                <h5 style="color:var(--text-primary);margin-bottom:8px;">OTP Sent!</h5>
                <p style="color:var(--text-muted);font-size:13px;margin-bottom:24px;">
                    A 6-digit OTP has been sent to <strong style="color:var(--text-primary);"><?= htmlspecialchars($_SESSION['pending_staff']['email'] ?? '') ?></strong><br>
                    Enter it below to create the account. Expires in 10 minutes.
                </p>
                <form method="POST">
                    <input type="hidden" name="step" value="verify_otp">
                    <div class="ds-form-group" style="max-width:260px;margin:0 auto 20px;">
                        <input type="text" name="otp" class="ds-form-control otp-input" placeholder="000000" maxlength="6" required autofocus autocomplete="off">
                    </div>
                    <div style="display:flex;gap:12px;justify-content:center;">
                        <button type="submit" class="btn-ds-primary"><i class="fa fa-check"></i> Verify & Create Account</button>
                        <a href="add_user.php" class="btn-ds-outline"><i class="fa fa-redo"></i> Start Over</a>
                    </div>
                </form>
            </div>
        </div>

        <?php else: ?>
        <!-- Main Form -->
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-user-plus" style="color:var(--accent);margin-right:8px;"></i>New Staff Account</h6>
                <a href="users.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-list"></i> All Users</a>
            </div>
            <div class="ds-card-body">
                <form method="POST" enctype="multipart/form-data" id="addUserForm">
                    <input type="hidden" name="step" value="form">

                    <!-- Role Selection -->
                    <div class="ds-form-group">
                        <label class="ds-label">Select Role <span style="color:var(--danger);">*</span></label>
                        <div class="role-cards">
                            <div class="role-card <?= (isset($_POST['role'])&&$_POST['role']==3)?'selected-3':'' ?>" onclick="selectRole(3)" id="card-3">
                                <i class="fa fa-user-tie" style="color:var(--success);"></i>
                                <div class="rtitle">Delivery Agent</div>
                                <div class="rdesc">Manages couriers & staff</div>
                            </div>
                            <div class="role-card <?= (isset($_POST['role'])&&$_POST['role']==4)?'selected-4':'' ?>" onclick="selectRole(4)" id="card-4">
                                <i class="fa fa-id-badge" style="color:var(--warning);"></i>
                                <div class="rtitle">Staff Member</div>
                                <div class="rdesc">Books & processes couriers</div>
                            </div>
                            <div class="role-card <?= (isset($_POST['role'])&&$_POST['role']==5)?'selected-5':'' ?>" onclick="selectRole(5)" id="card-5">
                                <i class="fa fa-motorcycle" style="color:var(--orange);"></i>
                                <div class="rtitle">Delivery Boy</div>
                                <div class="rdesc">Delivers & collects cash</div>
                            </div>
                        </div>
                        <input type="hidden" name="role" id="roleInput" value="<?= isset($_POST['role'])?(int)$_POST['role']:'' ?>" required>
                        <div id="roleError" style="color:var(--danger);font-size:12px;display:none;"><i class="fa fa-exclamation-circle mr-1"></i>Please select a role.</div>
                    </div>

                    <div id="roleInfo" style="display:none;border-radius:8px;padding:10px 14px;margin-bottom:16px;font-size:12px;"></div>

                    <!-- Basic Info -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                        <div class="ds-form-group">
                            <label class="ds-label">Full Name <span style="color:var(--danger);">*</span></label>
                            <input type="text" name="name" class="ds-form-control" placeholder="As per CNIC" required value="<?= isset($_POST['name'])?htmlspecialchars($_POST['name']):'' ?>">
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Phone Number <span style="color:var(--danger);">*</span></label>
                            <input type="text" name="phone" class="ds-form-control" placeholder="03001234567" required value="<?= isset($_POST['phone'])?htmlspecialchars($_POST['phone']):'' ?>">
                        </div>
                    </div>

                    <div class="ds-form-group">
                        <label class="ds-label">Email Address <span style="color:var(--danger);">*</span></label>
                        <input type="email" name="email" class="ds-form-control" placeholder="OTP will be sent here" required value="<?= isset($_POST['email'])?htmlspecialchars($_POST['email']):'' ?>">
                        <small style="color:var(--text-muted);font-size:11px;"><i class="fa fa-info-circle mr-1"></i>An OTP will be sent to this email for verification.</small>
                    </div>

                    <div class="ds-form-group">
                        <label class="ds-label">Address <span style="color:var(--danger);">*</span></label>
                        <textarea name="address" class="ds-form-control" rows="2" placeholder="Complete address" required><?= isset($_POST['address'])?htmlspecialchars($_POST['address']):'' ?></textarea>
                    </div>

                    <div class="ds-form-group">
                        <label class="ds-label">Password <span style="color:var(--danger);">*</span></label>
                        <div style="position:relative;">
                            <input type="password" name="password" id="passInput" class="ds-form-control" placeholder="Min 6 characters" required style="padding-right:44px;">
                            <button type="button" onclick="togglePass()" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:14px;">
                                <i class="fa fa-eye" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <hr class="section-divider">

                    <!-- CNIC — All Roles -->
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Number <span style="color:var(--danger);">*</span></label>
                        <input type="text" name="cnic" class="ds-form-control cnic-input" placeholder="12345-1234567-1" maxlength="15" required value="<?= isset($_POST['cnic'])?htmlspecialchars($_POST['cnic']):'' ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Photo <small style="color:var(--text-muted);">(JPG/PNG)</small></label>
                        <input type="file" name="cnic_img" class="ds-form-control" accept=".jpg,.jpeg,.png">
                    </div>

                    <!-- Delivery Boy Extra Fields -->
                    <div id="deliveryBoyFields" style="display:none;">
                        <hr class="section-divider">
                        <div class="ds-alert ds-alert-info" style="margin-bottom:16px;">
                            <i class="fa fa-motorcycle mr-2"></i><strong>Delivery Boy</strong> — Additional documents required
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div class="ds-form-group">
                                <label class="ds-label">Driving License No <span style="color:var(--danger);">*</span></label>
                                <input type="text" name="license_no" id="license_no" class="ds-form-control" placeholder="e.g. LHR-2023-12345" value="<?= isset($_POST['license_no'])?htmlspecialchars($_POST['license_no']):'' ?>">
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Vehicle Number</label>
                                <input type="text" name="vehicle_no" class="ds-form-control" placeholder="e.g. ABC-123" value="<?= isset($_POST['vehicle_no'])?htmlspecialchars($_POST['vehicle_no']):'' ?>">
                            </div>
                        </div>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div class="ds-form-group">
                                <label class="ds-label">License Photo <small style="color:var(--text-muted);">(JPG/PNG)</small></label>
                                <input type="file" name="license_img" id="license_img" class="ds-form-control" accept=".jpg,.jpeg,.png">
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Emergency Contact</label>
                                <input type="text" name="emergency_contact" class="ds-form-control" placeholder="03001234567" value="<?= isset($_POST['emergency_contact'])?htmlspecialchars($_POST['emergency_contact']):'' ?>">
                            </div>
                        </div>
                    </div>

                    <div class="ds-alert ds-alert-info" style="margin:16px 0;">
                        <i class="fa fa-shield-alt mr-2"></i>Account will be <strong>auto-verified</strong> after email OTP confirmation.
                    </div>

                    <div style="display:flex;gap:12px;">
                        <button type="submit" name="submit" class="btn-ds-primary" onclick="return validateForm()">
                            <i class="fa fa-paper-plane"></i> Send OTP & Continue
                        </button>
                        <a href="users.php" class="btn-ds-outline"><i class="fa fa-arrow-left"></i> Back</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Role Permissions -->
        <div class="ds-card" style="margin-top:20px;">
            <div class="ds-card-header"><h6><i class="fa fa-info-circle" style="color:var(--accent);margin-right:8px;"></i>Role Permissions & Required Documents</h6></div>
            <div style="overflow-x:auto;">
                <table class="ds-table">
                    <thead><tr><th>Feature</th><th style="color:var(--success);">Agent</th><th style="color:var(--warning);">Staff</th><th style="color:var(--orange);">Delivery Boy</th></tr></thead>
                    <tbody>
                        <tr><td>Add Couriers</td><td style="color:var(--success);">✓</td><td style="color:var(--success);">✓</td><td style="color:var(--danger);">✗</td></tr>
                        <tr><td>Assign Staff</td><td style="color:var(--success);">✓</td><td style="color:var(--danger);">✗</td><td style="color:var(--danger);">✗</td></tr>
                        <tr><td>Deliver Parcels</td><td style="color:var(--danger);">✗</td><td style="color:var(--danger);">✗</td><td style="color:var(--success);">✓</td></tr>
                        <tr><td>Cash Collection</td><td style="color:var(--danger);">✗</td><td style="color:var(--danger);">✗</td><td style="color:var(--success);">✓</td></tr>
                        <tr><td>Required: CNIC</td><td style="color:var(--success);">✓</td><td style="color:var(--success);">✓</td><td style="color:var(--success);">✓</td></tr>
                        <tr><td>Required: License</td><td style="color:var(--danger);">✗</td><td style="color:var(--danger);">✗</td><td style="color:var(--success);">✓</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management. All Rights Reserved.</div>
</div>

<script>
const roleInfo = {
    3:{color:'var(--success)',bg:'rgba(63,185,80,.08)',border:'rgba(63,185,80,.2)',icon:'fa-user-tie',text:'Delivery Agent — Requires CNIC. Manages couriers and assigns staff.'},
    4:{color:'var(--warning)',bg:'rgba(210,153,34,.08)',border:'rgba(210,153,34,.2)',icon:'fa-id-badge',text:'Staff Member — Requires CNIC. Books couriers and verifies OTPs.'},
    5:{color:'var(--orange)',bg:'rgba(255,166,87,.08)',border:'rgba(255,166,87,.2)',icon:'fa-motorcycle',text:'Delivery Boy — Requires CNIC + Driving License. Delivers parcels and collects COD cash.'}
};

function selectRole(r){
    document.getElementById('roleInput').value=r;
    [3,4,5].forEach(function(n){
        document.getElementById('card-'+n).className='role-card'+(n==r?' selected-'+n:'');
    });
    var info=roleInfo[r];
    var div=document.getElementById('roleInfo');
    div.style.display='block';
    div.style.background=info.bg;
    div.style.border='1px solid '+info.border;
    div.style.color=info.color;
    div.innerHTML='<i class="fa '+info.icon+' mr-2"></i>'+info.text;
    document.getElementById('roleError').style.display='none';
    // Show/hide delivery boy fields
    document.getElementById('deliveryBoyFields').style.display=(r==5)?'block':'none';
    document.getElementById('license_no').required=(r==5);
    document.getElementById('license_img').required=(r==5);
}

function validateForm(){
    var r=document.getElementById('roleInput').value;
    if(!r){document.getElementById('roleError').style.display='block';document.getElementById('card-3').scrollIntoView({behavior:'smooth'});return false;}
    return true;
}

function togglePass(){
    var p=document.getElementById('passInput'),i=document.getElementById('eyeIcon');
    if(p.type==='password'){p.type='text';i.className='fa fa-eye-slash';}
    else{p.type='password';i.className='fa fa-eye';}
}

// CNIC auto-format
document.querySelectorAll('.cnic-input').forEach(function(inp){
    inp.addEventListener('input',function(){
        var v=this.value.replace(/[^0-9]/g,'');
        if(v.length>5) v=v.slice(0,5)+'-'+v.slice(5);
        if(v.length>13) v=v.slice(0,13)+'-'+v.slice(13);
        this.value=v.slice(0,15);
    });
});

<?php if(isset($_POST['role'])&&in_array((int)$_POST['role'],[3,4,5])): ?>
selectRole(<?= (int)$_POST['role'] ?>);
<?php endif; ?>
</script>
</body>
</html>
