<?php
session_start();
include('../config.php');
include_once('../includes/mail_config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 3){ header("location: ../login.php"); exit; }

$success = $error = '';
$step = isset($_POST['step']) ? $_POST['step'] : 'form';

// STEP 2: Verify OTP
if($step === 'verify_otp' && isset($_POST['otp'])){
    $pending = $_SESSION['pending_staff'] ?? null;
    if(!$pending){ $error = "Session expired."; $step = 'form'; }
    else {
        if(trim($_POST['otp']) === $pending['otp'] && time() < $pending['otp_expires']){
            $d = $pending;
            $hashed = password_hash($d['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($con, "INSERT INTO users_tbl (name,email,phone,address,password,id_role,is_verified,email_verified,cnic,added_by_admin,staff_otp_verified) VALUES(?,?,?,?,?,4,1,1,?,?,1)");
            mysqli_stmt_bind_param($stmt, "ssssssi", $d['name'],$d['email'],$d['phone'],$d['address'],$hashed,$d['cnic'],$_SESSION['user_id']);
            if(mysqli_stmt_execute($stmt)){
                $uid = mysqli_insert_id($con);
                if(!empty($d['cnic_img'])) mysqli_query($con,"UPDATE users_tbl SET cnic_img='{$d['cnic_img']}' WHERE id=$uid");
                $success = "Staff member <strong>".htmlspecialchars($d['name'])."</strong> added & verified!";
                unset($_SESSION['pending_staff']);
                $step = 'done';
            } else { $error = "DB error. Try again."; $step = 'verify_otp'; }
        } else { $error = "Invalid or expired OTP."; $step = 'verify_otp'; }
    }
}

// STEP 1: Form submit → send OTP
if($step === 'form' && isset($_POST['submit'])){
    $name    = trim($_POST['name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $pass    = $_POST['password'];
    $cnic    = trim($_POST['cnic'] ?? '');

    if(empty($name)||empty($email)||empty($phone)||empty($address)||empty($pass)){
        $error = "All fields are required.";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $error = "Invalid email.";
    } elseif(strlen($pass) < 6){
        $error = "Password min 6 characters.";
    } elseif(empty($cnic) || !preg_match('/^\d{5}-\d{7}-\d$/', $cnic)){
        $error = "Valid CNIC required (12345-1234567-1).";
    } else {
        $chk = mysqli_prepare($con, "SELECT id FROM users_tbl WHERE email=?");
        mysqli_stmt_bind_param($chk, "s", $email);
        mysqli_stmt_execute($chk); mysqli_stmt_store_result($chk);
        if(mysqli_stmt_num_rows($chk) > 0){ $error = "Email already exists."; }
        else {
            $cnic_img = '';
            if(!empty($_FILES['cnic_img']['name'])){
                $ext = strtolower(pathinfo($_FILES['cnic_img']['name'], PATHINFO_EXTENSION));
                if(in_array($ext,['jpg','jpeg','png'])){
                    $cnic_img = 'cnic_'.time().'_'.rand(100,999).'.'.$ext;
                    move_uploaded_file($_FILES['cnic_img']['tmp_name'], '../uploads/docs/'.$cnic_img);
                }
            }
            $otp = str_pad(rand(0,999999), 6, '0', STR_PAD_LEFT);
            $mail = getMailer();
            $sent = false;
            if($mail){ try {
                $mail->addAddress($email, $name);
                $mail->Subject = 'Your OTP - FASTER Staff Account';
                $mail->Body = '<div style="font-family:Poppins,Arial,sans-serif;max-width:480px;margin:0 auto;background:#1c2128;border-radius:12px;overflow:hidden;"><div style="background:#FF4800;padding:20px;text-align:center;"><h2 style="color:#fff;margin:0;">🚚 FASTER Courier</h2></div><div style="padding:28px;color:#e6edf3;"><p>Hello <strong>'.$name.'</strong>,</p><p style="color:#8b949e;">Your staff account OTP:</p><div style="text-align:center;margin:20px 0;"><div style="background:#0f1117;border:2px solid #FF4800;border-radius:12px;padding:20px;display:inline-block;font-size:36px;font-weight:700;letter-spacing:8px;color:#FF4800;">'.$otp.'</div></div><p style="color:#8b949e;font-size:12px;">Expires in 10 minutes. Email: <strong style="color:#e6edf3;">'.$email.'</strong></p></div></div>';
                $mail->send(); $sent = true;
            } catch(Exception $e){} }
            if(!$sent){ $error = "Failed to send OTP email. Check mail config."; }
            else {
                $_SESSION['pending_staff'] = ['name'=>$name,'email'=>$email,'phone'=>$phone,'address'=>$address,'password'=>$pass,'cnic'=>$cnic,'cnic_img'=>$cnic_img,'otp'=>$otp,'otp_expires'=>time()+600];
                $step = 'verify_otp';
            }
        }
    }
}

$active_page = 'add_staff'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Add Staff - Agent</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-user-plus" style="color:var(--success);margin-right:8px;"></i>Add Staff</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <div style="max-width:560px;">

        <?php if($success): ?>
            <div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?>
                <a href="add_staff.php" style="margin-left:12px;color:var(--success);font-weight:600;">Add Another</a>
            </div>

        <?php elseif($step === 'verify_otp'): ?>
            <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <div class="ds-card">
                <div class="ds-card-body" style="text-align:center;padding:32px;">
                    <div style="width:60px;height:60px;background:rgba(47,129,247,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:26px;color:#2f81f7;"><i class="fa fa-envelope-open-text"></i></div>
                    <h5 style="color:var(--text-primary);margin-bottom:8px;">OTP Sent!</h5>
                    <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px;">Enter the 6-digit OTP sent to <strong style="color:var(--text-primary);"><?= htmlspecialchars($_SESSION['pending_staff']['email']??'') ?></strong></p>
                    <form method="POST">
                        <input type="hidden" name="step" value="verify_otp">
                        <div class="ds-form-group" style="max-width:240px;margin:0 auto 16px;">
                            <input type="text" name="otp" class="ds-form-control" placeholder="000000" maxlength="6" required autofocus style="text-align:center;font-size:26px;font-weight:700;letter-spacing:10px;">
                        </div>
                        <div style="display:flex;gap:10px;justify-content:center;">
                            <button type="submit" class="btn-ds-primary"><i class="fa fa-check"></i> Verify & Create</button>
                            <a href="add_staff.php" class="btn-ds-outline"><i class="fa fa-redo"></i> Start Over</a>
                        </div>
                    </form>
                    <p style="color:var(--text-muted);font-size:11px;margin-top:12px;"><i class="fa fa-clock mr-1"></i>Expires in 10 minutes.</p>
                </div>
            </div>

        <?php else: ?>
            <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-id-badge" style="color:var(--warning);margin-right:8px;"></i>New Staff Member</h6>
                </div>
                <div class="ds-card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="step" value="form">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                            <div class="ds-form-group">
                                <label class="ds-label">Full Name *</label>
                                <input type="text" name="name" class="ds-form-control" placeholder="As per CNIC" required value="<?= isset($_POST['name'])?htmlspecialchars($_POST['name']):'' ?>">
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Phone *</label>
                                <input type="text" name="phone" class="ds-form-control" placeholder="03001234567" required value="<?= isset($_POST['phone'])?htmlspecialchars($_POST['phone']):'' ?>">
                            </div>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Email * <small style="color:var(--text-muted);">(OTP will be sent here)</small></label>
                            <input type="email" name="email" class="ds-form-control" placeholder="staff@example.com" required value="<?= isset($_POST['email'])?htmlspecialchars($_POST['email']):'' ?>">
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">CNIC * <small style="color:var(--text-muted);">(12345-1234567-1)</small></label>
                            <input type="text" name="cnic" class="ds-form-control cnic-input" placeholder="12345-1234567-1" maxlength="15" required value="<?= isset($_POST['cnic'])?htmlspecialchars($_POST['cnic']):'' ?>">
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">CNIC Photo <small style="color:var(--text-muted);">(JPG/PNG)</small></label>
                            <input type="file" name="cnic_img" class="ds-form-control" accept=".jpg,.jpeg,.png">
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Address *</label>
                            <textarea name="address" class="ds-form-control" rows="2" required><?= isset($_POST['address'])?htmlspecialchars($_POST['address']):'' ?></textarea>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Password * <small style="color:var(--text-muted);">(min 6 chars)</small></label>
                            <input type="password" name="password" class="ds-form-control" placeholder="Set a password" required>
                        </div>
                        <div class="ds-alert ds-alert-info" style="margin-bottom:16px;">
                            <i class="fa fa-shield-alt mr-1"></i> Account auto-verified after email OTP confirmation.
                        </div>
                        <div style="display:flex;gap:12px;">
                            <button type="submit" name="submit" class="btn-ds-primary"><i class="fa fa-paper-plane"></i> Send OTP & Continue</button>
                            <a href="dashboard.php" class="btn-ds-outline"><i class="fa fa-arrow-left"></i> Back</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script>
document.querySelectorAll('.cnic-input').forEach(function(inp){
    inp.addEventListener('input',function(){
        var v=this.value.replace(/[^0-9]/g,'');
        if(v.length>5) v=v.slice(0,5)+'-'+v.slice(5);
        if(v.length>13) v=v.slice(0,13)+'-'+v.slice(13);
        this.value=v.slice(0,15);
    });
});
</script>
</body>
</html>
