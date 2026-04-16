<?php
session_start();
include('../config.php');
include('../includes/validation.php');
if(!isset($_SESSION['loggedin'])){ header("location: ../login.php"); exit; }

// Remove ALTER TABLE - column already in schema
$uid  = $_SESSION['user_id'];
$role = $_SESSION['user_role'];
$user = mysqli_fetch_assoc(mysqli_query($con,"SELECT * FROM users_tbl WHERE id=$uid"));
$success = $error = '';

if(isset($_POST['update_profile'])){
    $name    = trim($_POST['name']);
    $phone   = trim($_POST['phone']);
    $cnic    = trim($_POST['cnic']);
    $address = trim($_POST['address']);
    $city    = trim($_POST['city'] ?? '');
    $dob     = trim($_POST['dob'] ?? '');

    if(!validateName($name)){
        $error = "Full name must be at least 3 characters.";
    } elseif(!validatePhone($phone)){
        $error = "Phone number must be 10-13 digits (e.g. 03001234567).";
    } elseif($cnic && !validateCNIC($cnic)){
        $error = "CNIC format invalid. Use: 12345-1234567-1";
    } elseif(strlen($address) < 10){
        $error = "Please enter a complete address (min 10 characters).";
    } else {
        $upd = mysqli_prepare($con, "UPDATE users_tbl SET name=?,phone=?,cnic=?,address=?,city=?,dob=? WHERE id=?");
        $dob_val = $dob ?: null;
        mysqli_stmt_bind_param($upd, "ssssssi", $name, $phone, $cnic, $address, $city, $dob_val, $uid);
        mysqli_stmt_execute($upd);
        $_SESSION['user_name'] = $name;
        $user = mysqli_fetch_assoc(mysqli_query($con,"SELECT * FROM users_tbl WHERE id=$uid"));
        $success = "Profile updated successfully!";
    }
}

if(isset($_POST['change_password'])){
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    if(!password_verify($current,$user['password'])){ $error = "Current password is incorrect."; }
    elseif(!validatePassword($new)){ $error = "New password must be at least 8 characters, include 1 uppercase letter, 1 number, and 1 special character."; }
    elseif($new!==$confirm){ $error = "Passwords do not match."; }
    else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $ps = mysqli_prepare($con, "UPDATE users_tbl SET password=? WHERE id=?");
        mysqli_stmt_bind_param($ps, "si", $hashed, $uid);
        mysqli_stmt_execute($ps);
        $success = "Password changed successfully!";
    }
}

// Depth based on role
$depth_map = [1=>'../admin/',2=>'../user/',3=>'../agent/',4=>'../staff/'];
$back_url  = $depth_map[$role].'dashboard.php';
$sidebar_depth = '../';

$role_labels=[1=>'Administrator',2=>'Customer',3=>'Delivery Agent',4=>'Staff Member'];
$role_colors=[1=>'#f85149',2=>'#2f81f7',3=>'#3fb950',4=>'#d29922'];
$active_page='profile';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Profile - FASTER</title>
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
        <p class="page-title"><i class="fa fa-user-circle" style="color:var(--accent);margin-right:8px;"></i>My Profile</p>
        <div class="topbar-right">
            <a href="<?= $back_url ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div style="display:grid;grid-template-columns:280px 1fr;gap:20px;">

            <!-- Profile Card -->
            <div>
                <div class="ds-card" style="text-align:center;padding:28px 20px;">
                    <div style="width:80px;height:80px;border-radius:50%;background:<?= $role_colors[$role] ?>22;color:<?= $role_colors[$role] ?>;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:700;margin:0 auto 16px;">
                        <?= strtoupper(substr($user['name'],0,1)) ?>
                    </div>
                    <div style="font-size:18px;font-weight:700;color:#e6edf3;"><?= htmlspecialchars($user['name']) ?></div>
                    <div style="font-size:12px;color:<?= $role_colors[$role] ?>;margin-top:4px;"><?= $role_labels[$role] ?></div>
                    <div style="font-size:12px;color:#8b949e;margin-top:8px;"><?= htmlspecialchars($user['email']) ?></div>
                    <hr style="border-color:#30363d;margin:16px 0;">
                    <div style="text-align:left;">
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #30363d;font-size:12px;">
                            <span style="color:#8b949e;">Phone</span>
                            <span style="color:#e6edf3;"><?= htmlspecialchars($user['phone']) ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #30363d;font-size:12px;">
                            <span style="color:#8b949e;">CNIC</span>
                            <span style="color:#e6edf3;font-family:monospace;"><?= $user['cnic'] ?: '<span style="color:#f85149;">Not set</span>' ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #30363d;font-size:12px;">
                            <span style="color:#8b949e;">City</span>
                            <span style="color:#e6edf3;"><?= htmlspecialchars($user['city'] ?? '') ?: '<span style="color:#f85149;">Not set</span>' ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #30363d;font-size:12px;">
                            <span style="color:#8b949e;">Date of Birth</span>
                            <span style="color:#e6edf3;"><?= !empty($user['dob']) ? date('d M Y', strtotime($user['dob'])) : '<span style="color:#f85149;">Not set</span>' ?></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #30363d;font-size:12px;">
                            <span style="color:#8b949e;">Status</span>
                            <?php if($user['is_verified']??0): ?>
                            <span style="color:#3fb950;"><i class="fa fa-check-circle mr-1"></i>Verified</span>
                            <?php else: ?>
                            <span style="color:#d29922;"><i class="fa fa-clock mr-1"></i>Pending</span>
                            <?php endif; ?>
                        </div>
                        <div style="padding:6px 0;font-size:12px;">
                            <span style="color:#8b949e;">Joined</span><br>
                            <span style="color:#e6edf3;"><?= $user['created_at'] ? date('d M Y',strtotime($user['created_at'])) : 'N/A' ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Forms -->
            <div>
                <!-- Update Profile -->
                <div class="ds-card" style="margin-bottom:20px;">
                    <div class="ds-card-header"><h6><i class="fa fa-edit" style="color:var(--accent);margin-right:8px;"></i>Update Profile</h6></div>
                    <div class="ds-card-body">
                        <form method="POST">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                                <div class="ds-form-group">
                                    <label class="ds-label">Full Name *</label>
                                    <input type="text" name="name" class="ds-form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                                </div>
                                <div class="ds-form-group">
                                    <label class="ds-label">Phone Number *</label>
                                    <input type="tel" name="phone" class="ds-form-control" value="<?= htmlspecialchars($user['phone']) ?>" required>
                                </div>
                                <div class="ds-form-group">
                                    <label class="ds-label">CNIC Number</label>
                                    <input type="text" name="cnic" class="ds-form-control cnic-input" placeholder="12345-1234567-1" maxlength="15" value="<?= htmlspecialchars($user['cnic'] ?? '') ?>">
                                    <small style="color:#8b949e;font-size:11px;">Format: 12345-1234567-1</small>
                                </div>
                                <div class="ds-form-group">
                                    <label class="ds-label">City</label>
                                    <select name="city" class="ds-form-control">
                                        <option value="">-- Select City --</option>
                                        <?php foreach(['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Sukkur','Bahawalpur','Sargodha','Other'] as $c): ?>
                                        <option value="<?= $c ?>" <?= ($user['city']??'')==$c?'selected':'' ?>><?= $c ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ds-form-group">
                                    <label class="ds-label">Date of Birth</label>
                                    <input type="date" name="dob" class="ds-form-control" value="<?= htmlspecialchars($user['dob'] ?? '') ?>">
                                </div>
                                <div class="ds-form-group">
                                    <label class="ds-label">Email Address</label>
                                    <input type="email" class="ds-form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:.5;">
                                    <small style="color:#8b949e;font-size:11px;">Email cannot be changed</small>
                                </div>
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Address *</label>
                                <textarea name="address" class="ds-form-control" rows="2" required><?= htmlspecialchars($user['address']) ?></textarea>
                            </div>
                            <button type="submit" name="update_profile" class="btn-ds-primary"><i class="fa fa-save"></i> Save Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="ds-card">
                    <div class="ds-card-header"><h6><i class="fa fa-lock" style="color:var(--warning);margin-right:8px;"></i>Change Password</h6></div>
                    <div class="ds-card-body">
                        <form method="POST">
                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
                                <div class="ds-form-group" style="margin-bottom:0;">
                                    <label class="ds-label">Current Password *</label>
                                    <input type="password" name="current_password" class="ds-form-control" required>
                                </div>
                                <div class="ds-form-group" style="margin-bottom:0;">
                                    <label class="ds-label">New Password *</label>
                                    <input type="password" name="new_password" class="ds-form-control" required minlength="6">
                                </div>
                                <div class="ds-form-group" style="margin-bottom:0;">
                                    <label class="ds-label">Confirm Password *</label>
                                    <input type="password" name="confirm_password" class="ds-form-control" required>
                                </div>
                            </div>
                            <button type="submit" name="change_password" class="btn-ds-primary" style="margin-top:16px;"><i class="fa fa-key"></i> Change Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script>
document.querySelectorAll('.cnic-input').forEach(function(inp){
    inp.addEventListener('input',function(){
        let v=this.value.replace(/[^0-9]/g,'');
        if(v.length>5) v=v.slice(0,5)+'-'+v.slice(5);
        if(v.length>13) v=v.slice(0,13)+'-'+v.slice(13);
        this.value=v.slice(0,15);
    });
});
</script>
<?php include('../includes/toast.php'); ?>
</body>
</html>
