<?php
session_start();
include('../config.php');
include('../includes/whatsapp_otp.php');
include('../includes/validation.php');

if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 2){ 
    header("location: ../login.php"); 
    exit; 
}

$error = $success_data = $otp_step = $form_data = null;
$uid = $_SESSION['user_id'];

// Get user's registered phone
$user = mysqli_fetch_assoc(mysqli_query($con,"SELECT email,name FROM users_tbl WHERE id=$uid"));

// STEP 2: Verify OTP and then insert into DB
if(isset($_POST['verify_otp'])){
    $otp_input   = trim($_POST['otp_input']);
    $tracking_no = $_POST['pending_tracking'];
    $s_phone     = $_POST['pending_email'] ?? $_POST['pending_phone'];
    
    if(verifyOTP($con, $s_phone, $otp_input, $tracking_no)){
        // OTP verified - NOW insert into database
        $form_data = json_decode($_POST['form_data'], true);
        
        if($form_data) {
            // Extract form data
            $s_name    = $form_data['sender_name'];
            $s_cnic    = $form_data['sender_cnic'];
            $s_email   = $form_data['sender_email'];
            $s_phone   = $form_data['sender_phone'];
            $s_city    = $form_data['sender_city'];
            $s_address = $form_data['sender_address'];
            $r_name    = $form_data['receiver_name'];
            $r_cnic    = $form_data['receiver_cnic'];
            $r_email   = $form_data['receiver_email'];
            $r_phone   = $form_data['receiver_phone'];
            $r_city    = $form_data['receiver_city'];
            $r_address = $form_data['receiver_address'];
            $parcel_type    = $form_data['parcel_type'];
            $weight         = floatval($form_data['weight']);
            $dimensions     = $form_data['dimensions'];
            $declared_value = floatval($form_data['declared_value']);
            $service        = $form_data['service_type'];
            $payment        = $form_data['payment_method'];
            $notes          = $form_data['notes'];
            $s_cnic_img     = $form_data['sender_cnic_img'];
            $s_bill_img     = $form_data['sender_bill_img'];
            $r_cnic_img     = $form_data['receiver_cnic_img'];
            $r_bill_img     = $form_data['receiver_bill_img'];
            $online_bank    = mysqli_real_escape_string($con, $form_data['online_bank'] ?? '');
            $online_account = mysqli_real_escape_string($con, $form_data['online_account'] ?? '');
            $online_ref     = mysqli_real_escape_string($con, $form_data['online_ref'] ?? '');

            // Add online payment columns if not exist
            mysqli_query($con, "ALTER TABLE couriers ADD COLUMN IF NOT EXISTS online_bank varchar(100) DEFAULT NULL");
            mysqli_query($con, "ALTER TABLE couriers ADD COLUMN IF NOT EXISTS online_account varchar(100) DEFAULT NULL");
            mysqli_query($con, "ALTER TABLE couriers ADD COLUMN IF NOT EXISTS online_ref varchar(100) DEFAULT NULL");
            
            // Calculate amount from DB pricing table
            $pr = mysqli_fetch_assoc(mysqli_query($con,"SELECT base_rate,per_kg_rate FROM pricing WHERE service_type='".mysqli_real_escape_string($con,$service)."'"));
            $amount = floatval($pr['base_rate'] ?? 150) + ($weight * floatval($pr['per_kg_rate'] ?? 50));
            
            $stmt = mysqli_prepare($con,"INSERT INTO couriers(tracking_no,sender_name,sender_phone,sender_address,receiver_name,receiver_phone,receiver_address,weight,service_type,amount,notes,user_id,parcel_type,dimensions,declared_value,payment_method,booking_verified,otp_verified,sender_cnic,sender_email,sender_cnic_img,sender_bill_img,receiver_cnic,receiver_email,receiver_cnic_img,receiver_bill_img,sender_city,receiver_city,status,online_bank,online_account,online_ref) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,0,1,?,?,?,?,?,?,?,?,?,?,'pending',?,?,?)");
            
            if($stmt){
                mysqli_stmt_bind_param($stmt,"ssssssssdsissdssssssssssssss",
                    $tracking_no,$s_name,$s_phone,$s_address,
                    $r_name,$r_phone,$r_address,
                    $weight,$service,$amount,$notes,$uid,
                    $parcel_type,$dimensions,$declared_value,$payment,
                    $s_cnic,$s_email,$s_cnic_img,$s_bill_img,
                    $r_cnic,$r_email,$r_cnic_img,$r_bill_img,
                    $s_city,$r_city,
                    $online_bank,$online_account,$online_ref
                );
                
                if(mysqli_stmt_execute($stmt)){
                    $cid = mysqli_insert_id($con);
                    
                    // Add tracking history
                    $loc = "FASTER Main Office"; 
                    $desc = "Booking submitted and verified";
                    $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,'pending',?,?)");
                    mysqli_stmt_bind_param($h,"iss",$cid,$loc,$desc);
                    mysqli_stmt_execute($h);

                    // Send booking confirmation emails to sender & receiver
                    include_once '../includes/mail_config.php';
                    include_once '../includes/notifications.php';
                    sendBookingConfirmation($con, $cid);
                    
                    $success_data = ['tracking_no'=>$tracking_no,'amount'=>$amount,'service'=>$service];
                } else { 
                    $error = "Booking failed: ".mysqli_error($con);
                    $otp_step = ['tracking_no'=>$tracking_no,'form_data'=>json_encode($form_data)];
                }
            } else { 
                $error = "DB Error: ".mysqli_error($con);
                $otp_step = ['tracking_no'=>$tracking_no,'form_data'=>json_encode($form_data)];
            }
        } else {
            $error = "Invalid form data";
        }
    } else {
        $error = "Invalid or expired OTP. Please try again.";
        $otp_step = ['tracking_no'=>$tracking_no, 'form_data'=>$_POST['form_data']];
    }
}

// Resend OTP
if(isset($_POST['resend_otp'])){
    $tracking_no = $_POST['pending_tracking'];
    $s_email     = $_POST['pending_email'];
    $s_name      = $_POST['pending_s_name'];
    $form_data   = $_POST['form_data'];
    
    $otp = generateOTP();
    saveOTP($con, $s_email, $otp, $tracking_no);
    sendEmailOTP($s_email, $otp, $s_name, $tracking_no);
    
    $otp_step = ['tracking_no'=>$tracking_no, 's_email'=>$s_email, 's_name'=>$s_name, 'form_data'=>$form_data];
    $error = "<i class='fa fa-check-circle' style='color:#3fb950;'></i> OTP resent to your email.";
}

// STEP 1: Validate form, upload images, generate tracking, send OTP (NO DB INSERT)
if(isset($_POST['submit'])){
    $s_name    = trim($_POST['sender_name']);
    $s_cnic    = trim($_POST['sender_cnic']);
    $s_email   = trim($_POST['sender_email']);
    $s_phone   = trim($_POST['sender_phone']);
    $s_city    = trim($_POST['sender_city']);
    $s_address = trim($_POST['sender_address']);
    $r_name    = trim($_POST['receiver_name']);
    $r_cnic    = trim($_POST['receiver_cnic']);
    $r_email   = trim($_POST['receiver_email']);
    $r_phone   = trim($_POST['receiver_phone']);
    $r_city    = trim($_POST['receiver_city']);
    $r_address = trim($_POST['receiver_address']);
    $parcel_type    = $_POST['parcel_type'];
    $weight         = floatval($_POST['weight']);
    $dimensions     = trim($_POST['dimensions']);
    $declared_value = floatval($_POST['declared_value']);
    $service        = $_POST['service_type'];
    $payment        = $_POST['payment_method'];
    $notes          = trim($_POST['notes']);

    // Image upload helper
    function uploadDoc($file, $prefix){
        if(empty($file['name'])) return null;
        $allowed = ['jpg','jpeg','png','pdf'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if(!in_array($ext,$allowed) || $file['size'] > 3*1024*1024) return false;
        $name = $prefix.'_'.time().'_'.rand(100,999).'.'.$ext;
        $dest = '../uploads/docs/'.$name;
        return move_uploaded_file($file['tmp_name'], $dest) ? $name : false;
    }

    // Upload images
    $s_cnic_img = uploadDoc($_FILES['sender_cnic_img'] ?? [], 'scnic');
    $s_bill_img = uploadDoc($_FILES['sender_bill_img'] ?? [], 'sbill');
    $r_cnic_img = uploadDoc($_FILES['receiver_cnic_img'] ?? [], 'rcnic');
    $r_bill_img = uploadDoc($_FILES['receiver_bill_img'] ?? [], 'rbill');

    // Validation checks
    $validation_error = null;
    if(!validateName($s_name)){
        $validation_error = "Sender name must be at least 3 characters.";
    } elseif(!validateCNIC($s_cnic)){
        $validation_error = "Sender CNIC format invalid. Use: 12345-1234567-1";
    } elseif(!validateEmail($s_email)){
        $validation_error = "Sender email address is invalid.";
    } elseif(!validatePhone($s_phone)){
        $validation_error = "Sender phone must be 10-13 digits (e.g. 03001234567).";
    } elseif(empty($s_city)){
        $validation_error = "Sender city is required.";
    } elseif(strlen($s_address) < 10){
        $validation_error = "Sender address too short (min 10 characters).";
    } elseif($s_cnic_img === false){
        $validation_error = "Sender CNIC image invalid. Allowed: JPG, PNG, PDF (max 3MB).";
    } elseif($s_bill_img === false){
        $validation_error = "Sender bill image invalid. Allowed: JPG, PNG, PDF (max 3MB).";
    } elseif(!validateName($r_name)){
        $validation_error = "Receiver name must be at least 3 characters.";
    } elseif(!validateCNIC($r_cnic)){
        $validation_error = "Receiver CNIC format invalid. Use: 12345-1234567-1";
    } elseif(!validateEmail($r_email)){
        $validation_error = "Receiver email address is invalid.";
    } elseif(!validatePhone($r_phone)){
        $validation_error = "Receiver phone must be 10-13 digits.";
    } elseif(empty($r_city)){
        $validation_error = "Receiver city is required.";
    } elseif(strlen($r_address) < 10){
        $validation_error = "Receiver address too short (min 10 characters).";
    } elseif($r_cnic_img === false){
        $validation_error = "Receiver CNIC image invalid. Allowed: JPG, PNG, PDF (max 3MB).";
    } elseif($r_bill_img === false){
        $validation_error = "Receiver bill image invalid. Allowed: JPG, PNG, PDF (max 3MB).";
    } elseif(!validateWeight($weight)){
        $validation_error = "Weight must be between 0.1 and 500 kg.";
    } elseif(empty($service)){
        $validation_error = "Please select a service type.";
    } elseif(empty($parcel_type)){
        $validation_error = "Please select a parcel type.";
    }
    
    if($validation_error) {
        $error = $validation_error;
    } else {
        // Generate tracking number
        $tracking_no = 'FST-'.strtoupper(substr(md5(uniqid(rand(),true)),0,4)).'-'.strtoupper(substr(md5(uniqid(rand(),true)),0,4));
        
        // Prepare form data for OTP step (excluding file uploads which are already saved)
        $form_data = [
            'sender_name' => $s_name,
            'sender_cnic' => $s_cnic,
            'sender_email' => $s_email,
            'sender_phone' => $s_phone,
            'sender_city' => $s_city,
            'sender_address' => $s_address,
            'sender_cnic_img' => $s_cnic_img,
            'sender_bill_img' => $s_bill_img,
            'receiver_name' => $r_name,
            'receiver_cnic' => $r_cnic,
            'receiver_email' => $r_email,
            'receiver_phone' => $r_phone,
            'receiver_city' => $r_city,
            'receiver_address' => $r_address,
            'receiver_cnic_img' => $r_cnic_img,
            'receiver_bill_img' => $r_bill_img,
            'parcel_type' => $parcel_type,
            'weight' => $weight,
            'dimensions' => $dimensions,
            'declared_value' => $declared_value,
            'service_type' => $service,
            'payment_method' => $payment,
            'notes' => $notes,
            'online_bank' => trim($_POST['online_bank'] ?? ''),
            'online_account' => trim($_POST['online_account'] ?? ''),
            'online_ref' => trim($_POST['online_ref'] ?? ''),
        ];
        
        // Send OTP to sender's email
        $otp = generateOTP();
        saveOTP($con, $s_email, $otp, $tracking_no);
        $res = sendEmailOTP($s_email, $otp, $s_name, $tracking_no);
        
        if(isset($res['status']) && $res['status'] === 'error'){
            $error = "Email send failed: ".($res['msg'] ?? 'Unknown error')." — Contact support.";
            // Clean up uploaded files if OTP fails
            @unlink('../uploads/docs/'.$s_cnic_img);
            @unlink('../uploads/docs/'.$s_bill_img);
            @unlink('../uploads/docs/'.$r_cnic_img);
            @unlink('../uploads/docs/'.$r_bill_img);
        } else {
            // Store form data and tracking info for OTP verification step
            $otp_step = [
                'tracking_no' => $tracking_no,
                's_email' => $s_email,
                's_name' => $s_name,
                'form_data' => json_encode($form_data)
            ];
        }
    }
}

$active_page = 'book'; 
$sidebar_depth = '../';
$cities = ['Karachi','Lahore','Islamabad','Rawalpindi','Faisalabad','Multan','Peshawar','Quetta','Sialkot','Gujranwala','Hyderabad','Abbottabad','Sukkur','Larkana','Bahawalpur','Sargodha','Sheikhupura','Jhang','Rahim Yar Khan','Gujrat'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Book Courier - FASTER</title>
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
        <p class="page-title"><i class="fa fa-plus-circle" style="color:var(--accent);margin-right:8px;"></i>Book Courier <span>/ New Shipment</span></p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

    <?php if($error): ?>
        <div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <?php if($success_data): ?>
    <!-- SUCCESS - Booking completed -->
    <div style="max-width:580px;margin:20px auto;text-align:center;">
        <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:40px;">
            <div style="width:80px;height:80px;background:rgba(63,185,80,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:36px;color:#3fb950;"><i class="fa fa-check-circle"></i></div>
            <h3 style="color:#e6edf3;margin-bottom:8px;">Booking Verified!</h3>
            <p style="color:#8b949e;margin-bottom:20px;">OTP verified successfully. Your booking has been completed and sent to admin for final verification.</p>
            <div style="background:#0f1117;border:1px solid #30363d;border-radius:12px;padding:20px;margin-bottom:20px;">
                <div style="font-size:11px;color:#8b949e;text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;">Tracking Number</div>
                <div style="font-size:24px;font-weight:700;color:var(--accent);letter-spacing:3px;"><?= $success_data['tracking_no'] ?></div>
                <div style="margin-top:12px;display:flex;justify-content:center;gap:24px;">
                    <div><div style="font-size:11px;color:#8b949e;">Service</div><div style="color:#e6edf3;font-weight:600;"><?= ucfirst($success_data['service']) ?></div></div>
                    <div><div style="font-size:11px;color:#8b949e;">Amount</div><div style="color:var(--success);font-weight:600;">Rs. <?= number_format($success_data['amount'],0) ?></div></div>
                </div>
            </div>
            <div style="display:flex;gap:12px;justify-content:center;">
                <a href="my_couriers.php" class="btn-ds-primary"><i class="fa fa-box"></i> My Couriers</a>
                <a href="book_courier.php" class="btn-ds-outline"><i class="fa fa-plus"></i> Book Another</a>
            </div>
        </div>
    </div>

    <?php elseif($otp_step): ?>
    <!-- OTP VERIFICATION STEP -->
    <div style="max-width:460px;margin:20px auto;">
        <div style="background:#1c2128;border:1px solid #30363d;border-radius:16px;padding:36px;text-align:center;">
            <div style="width:72px;height:72px;background:rgba(47,129,247,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:30px;color:var(--accent);"><i class="fa fa-envelope"></i></div>
            <h4 style="color:#e6edf3;margin-bottom:8px;">Verify Your Booking</h4>
            <p style="color:#8b949e;font-size:13px;margin-bottom:4px;">A 6-digit OTP has been sent to your email:</p>
            <div style="font-size:15px;font-weight:700;color:var(--accent);margin-bottom:24px;"><?= htmlspecialchars($otp_step['s_email']) ?></div>

            <form method="POST">
                <input type="hidden" name="pending_tracking" value="<?= htmlspecialchars($otp_step['tracking_no']) ?>">
                <input type="hidden" name="pending_email" value="<?= htmlspecialchars($otp_step['s_email']) ?>">
                <input type="hidden" name="pending_s_name" value="<?= htmlspecialchars($otp_step['s_name']) ?>">
                <input type="hidden" name="form_data" value="<?= htmlspecialchars($otp_step['form_data']) ?>">
                <div class="ds-form-group" style="margin-bottom:20px;">
                    <input type="text" name="otp_input" class="ds-form-control"
                        placeholder="Enter OTP"
                        maxlength="6" pattern="\d{6}"
                        style="text-align:center;font-size:28px;font-weight:700;letter-spacing:10px;padding:16px;"
                        required autofocus>
                </div>
                <button type="submit" name="verify_otp" class="btn-ds-primary" style="width:100%;justify-content:center;padding:14px;font-size:15px;">
                    <i class="fa fa-check-circle"></i> Verify & Complete Booking
                </button>
            </form>
            <form method="POST" style="margin-top:12px;">
                <input type="hidden" name="pending_tracking" value="<?= htmlspecialchars($otp_step['tracking_no']) ?>">
                <input type="hidden" name="pending_email" value="<?= htmlspecialchars($otp_step['s_email']) ?>">
                <input type="hidden" name="pending_s_name" value="<?= htmlspecialchars($otp_step['s_name']) ?>">
                <input type="hidden" name="form_data" value="<?= htmlspecialchars($otp_step['form_data']) ?>">
                <button type="submit" name="resend_otp" class="btn-ds-outline" style="width:100%;justify-content:center;"><i class="fa fa-redo"></i> Resend OTP</button>
            </form>
            <p style="color:#8b949e;font-size:11px;margin-top:12px;"><i class="fa fa-clock mr-1"></i>OTP expires in 10 minutes. Check spam folder if not received.</p>
        </div>
    </div>

    <?php else: ?>
    <!-- BOOKING FORM - Step 1 -->
    <form method="POST" id="bookForm" enctype="multipart/form-data">

        <!-- Step indicator -->
        <div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap;">
            <div style="background:rgba(47,129,247,.1);border:1px solid rgba(47,129,247,.3);border-radius:8px;padding:8px 16px;font-size:12px;color:var(--accent);font-weight:600;"><i class="fa fa-user mr-1"></i> Sender Info</div>
            <div style="color:#8b949e;display:flex;align-items:center;"><i class="fa fa-chevron-right" style="font-size:10px;"></i></div>
            <div style="background:rgba(63,185,80,.1);border:1px solid rgba(63,185,80,.3);border-radius:8px;padding:8px 16px;font-size:12px;color:var(--success);font-weight:600;"><i class="fa fa-user-check mr-1"></i> Receiver Info</div>
            <div style="color:#8b949e;display:flex;align-items:center;"><i class="fa fa-chevron-right" style="font-size:10px;"></i></div>
            <div style="background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.3);border-radius:8px;padding:8px 16px;font-size:12px;color:var(--warning);font-weight:600;"><i class="fa fa-box mr-1"></i> Parcel Details</div>
        </div>

        <!-- Sender & Receiver -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">

            <!-- SENDER -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-user" style="color:var(--accent);margin-right:8px;"></i>Sender Information</h6>
                </div>
                <div class="ds-card-body">
                    <div class="ds-form-group">
                        <label class="ds-label">Full Name *</label>
                        <input type="text" name="sender_name" class="ds-form-control" placeholder="As per CNIC" required value="<?= htmlspecialchars($_SESSION['user_name']) ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Number *</label>
                        <input type="text" name="sender_cnic" class="ds-form-control cnic-input" placeholder="12345-1234567-1" maxlength="15" required value="<?= isset($_POST['sender_cnic'])?htmlspecialchars($_POST['sender_cnic']):'' ?>">
                        <small style="color:#8b949e;font-size:11px;">Format: 12345-1234567-1</small>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Email Address *</label>
                        <input type="email" name="sender_email" class="ds-form-control" placeholder="sender@example.com" required value="<?= isset($_POST['sender_email'])?htmlspecialchars($_POST['sender_email']):htmlspecialchars($user['email']) ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Image * <small style="color:#8b949e;">(JPG/PNG/PDF, max 3MB)</small></label>
                        <input type="file" name="sender_cnic_img" class="ds-form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Utility Bill Image * <small style="color:#8b949e;">(JPG/PNG/PDF, max 3MB)</small></label>
                        <input type="file" name="sender_bill_img" class="ds-form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Phone Number *</label>
                        <input type="tel" name="sender_phone" class="ds-form-control" placeholder="03001234567" required value="<?= isset($_POST['sender_phone'])?htmlspecialchars($_POST['sender_phone']):'' ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">City *</label>
                        <select name="sender_city" class="ds-form-control" required>
                            <option value="">-- Select City --</option>
                            <?php foreach($cities as $c): ?>
                            <option value="<?= $c ?>" <?= (isset($_POST['sender_city'])&&$_POST['sender_city']==$c)?'selected':'' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Complete Address *</label>
                        <textarea name="sender_address" class="ds-form-control" rows="2" placeholder="House/Shop No, Street, Area" required><?= isset($_POST['sender_address'])?htmlspecialchars($_POST['sender_address']):'' ?></textarea>
                    </div>
                </div>
            </div>

            <!-- RECEIVER -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-user-check" style="color:var(--success);margin-right:8px;"></i>Receiver Information</h6>
                </div>
                <div class="ds-card-body">
                    <div class="ds-form-group">
                        <label class="ds-label">Full Name *</label>
                        <input type="text" name="receiver_name" class="ds-form-control" placeholder="As per CNIC" required value="<?= isset($_POST['receiver_name'])?htmlspecialchars($_POST['receiver_name']):'' ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Number *</label>
                        <input type="text" name="receiver_cnic" class="ds-form-control cnic-input" placeholder="12345-1234567-1" maxlength="15" required value="<?= isset($_POST['receiver_cnic'])?htmlspecialchars($_POST['receiver_cnic']):'' ?>">
                        <small style="color:#8b949e;font-size:11px;">Format: 12345-1234567-1</small>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Email Address *</label>
                        <input type="email" name="receiver_email" class="ds-form-control" placeholder="receiver@example.com" required value="<?= isset($_POST['receiver_email'])?htmlspecialchars($_POST['receiver_email']):'' ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">CNIC Image * <small style="color:#8b949e;">(JPG/PNG/PDF, max 3MB)</small></label>
                        <input type="file" name="receiver_cnic_img" class="ds-form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Utility Bill Image * <small style="color:#8b949e;">(JPG/PNG/PDF, max 3MB)</small></label>
                        <input type="file" name="receiver_bill_img" class="ds-form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">Phone Number *</label>
                        <input type="tel" name="receiver_phone" class="ds-form-control" placeholder="03001234567" required value="<?= isset($_POST['receiver_phone'])?htmlspecialchars($_POST['receiver_phone']):'' ?>">
                    </div>
                    <div class="ds-form-group">
                        <label class="ds-label">City *</label>
                        <select name="receiver_city" class="ds-form-control" required>
                            <option value="">-- Select City --</option>
                            <?php foreach($cities as $c): ?>
                            <option value="<?= $c ?>" <?= (isset($_POST['receiver_city'])&&$_POST['receiver_city']==$c)?'selected':'' ?>><?= $c ?></option>
                            <?php endforeach; ?>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Complete Address *</label>
                        <textarea name="receiver_address" class="ds-form-control" rows="2" placeholder="House/Shop No, Street, Area" required><?= isset($_POST['receiver_address'])?htmlspecialchars($_POST['receiver_address']):'' ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- PARCEL DETAILS -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-header">
                <h6><i class="fa fa-box" style="color:var(--warning);margin-right:8px;"></i>Parcel Details</h6>
            </div>
            <div class="ds-card-body">
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;margin-bottom:16px;">
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Parcel Type *</label>
                        <select name="parcel_type" class="ds-form-control" required>
                            <option value="">-- Select --</option>
                            <option value="documents">Documents / Papers</option>
                            <option value="electronics">Electronics</option>
                            <option value="clothing">Clothing / Fabric</option>
                            <option value="food">Food Items</option>
                            <option value="medicine">Medicine / Medical</option>
                            <option value="fragile">Fragile Items</option>
                            <option value="jewelry">Jewelry / Valuables</option>
                            <option value="books">Books / Stationery</option>
                            <option value="general">General Goods</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Weight (kg) *</label>
                        <input type="number" name="weight" id="wt" class="ds-form-control" placeholder="e.g. 1.5" min="0.1" max="500" step="0.1" required value="<?= isset($_POST['weight'])?$_POST['weight']:'' ?>">
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Dimensions (cm)</label>
                        <input type="text" name="dimensions" class="ds-form-control" placeholder="L x W x H e.g. 30x20x15" value="<?= isset($_POST['dimensions'])?htmlspecialchars($_POST['dimensions']):'' ?>">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;">
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Service Type *</label>
                        <select name="service_type" id="svc" class="ds-form-control" required>
                            <option value="">-- Select --</option>
                            <option value="standard" <?= (isset($_POST['service_type'])&&$_POST['service_type']=='standard')?'selected':'' ?>>Standard (Rs.150 base)</option>
                            <option value="express"  <?= (isset($_POST['service_type'])&&$_POST['service_type']=='express')?'selected':'' ?>>Express (Rs.300 base)</option>
                            <option value="overnight"<?= (isset($_POST['service_type'])&&$_POST['service_type']=='overnight')?'selected':'' ?>>Overnight (Rs.500 base)</option>
                        </select>
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Declared Value (Rs.)</label>
                        <input type="number" name="declared_value" class="ds-form-control" placeholder="e.g. 5000" min="0" step="100" value="<?= isset($_POST['declared_value'])?$_POST['declared_value']:'' ?>">
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Payment Method *</label>
                        <select name="payment_method" class="ds-form-control" required onchange="toggleOnlineFields(this.value)">
                            <option value="cash" <?= (!isset($_POST['payment_method'])||$_POST['payment_method']=='cash')?'selected':'' ?>>Cash (Pay at Office)</option>
                            <option value="cod"  <?= (isset($_POST['payment_method'])&&$_POST['payment_method']=='cod')?'selected':'' ?>>Cash on Delivery (COD)</option>
                            <option value="online" <?= (isset($_POST['payment_method'])&&$_POST['payment_method']=='online')?'selected':'' ?>>Online Transfer</option>
                        </select>
                    </div>
                    <div class="ds-form-group" style="margin-bottom:0;">
                        <label class="ds-label">Estimated Amount</label>
                        <input type="text" id="amt" class="ds-form-control" readonly placeholder="Auto calculated" style="color:var(--success);font-weight:700;font-size:15px;">
                    </div>
                </div>
                <!-- Online payment details — shown only when Online Transfer selected -->
                <div id="onlineFields" style="display:<?= (isset($_POST['payment_method'])&&$_POST['payment_method']=='online')?'block':'none' ?>;margin-top:12px;background:rgba(47,129,247,.06);border:1px solid rgba(47,129,247,.2);border-radius:8px;padding:16px;">
                    <div style="font-size:12px;font-weight:600;color:var(--accent);margin-bottom:12px;"><i class="fa fa-university mr-1"></i>Online Transfer Details</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                        <div class="ds-form-group" style="margin-bottom:0;">
                            <label class="ds-label">Bank Name</label>
                            <input type="text" name="online_bank" class="ds-form-control" placeholder="e.g. HBL, Meezan, JazzCash" value="<?= isset($_POST['online_bank'])?htmlspecialchars($_POST['online_bank']):'' ?>">
                        </div>
                        <div class="ds-form-group" style="margin-bottom:0;">
                            <label class="ds-label">Account / IBAN</label>
                            <input type="text" name="online_account" class="ds-form-control" placeholder="Account or IBAN number" value="<?= isset($_POST['online_account'])?htmlspecialchars($_POST['online_account']):'' ?>">
                        </div>
                        <div class="ds-form-group" style="margin-bottom:0;">
                            <label class="ds-label">Transaction Reference No</label>
                            <input type="text" name="online_ref" class="ds-form-control" placeholder="e.g. TXN123456789" value="<?= isset($_POST['online_ref'])?htmlspecialchars($_POST['online_ref']):'' ?>">
                        </div>
                    </div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:8px;"><i class="fa fa-info-circle mr-1"></i>Transfer to: <strong style="color:var(--text-primary);">FASTER Courier — HBL 0123-456789-01</strong></div>
                </div>

        <!-- NOTES -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-header"><h6><i class="fa fa-sticky-note" style="color:var(--purple);margin-right:8px;"></i>Special Instructions</h6></div>
            <div class="ds-card-body">
                <textarea name="notes" class="ds-form-control" rows="3" placeholder="Fragile — handle with care, Deliver before 5pm, Do not bend, Keep dry..."><?= isset($_POST['notes'])?htmlspecialchars($_POST['notes']):'' ?></textarea>
            </div>
        </div>

        <!-- INFO NOTICE -->
        <div style="background:rgba(47,129,247,.06);border:1px solid rgba(47,129,247,.2);border-radius:10px;padding:14px 18px;margin-bottom:20px;display:flex;gap:12px;">
            <i class="fa fa-shield-alt" style="color:var(--accent);font-size:18px;margin-top:2px;"></i>
            <div>
                <strong style="color:var(--accent);font-size:13px;">Documents Required</strong>
                <p style="color:#8b949e;font-size:12px;margin:4px 0 0;">CNIC image and utility bill of both sender and receiver are required for verification. An OTP will be sent to your registered email to confirm the booking.</p>
            </div>
        </div>

        <div style="display:flex;gap:12px;">
            <button type="submit" name="submit" class="btn-ds-primary" style="padding:12px 32px;font-size:14px;"><i class="fa fa-paper-plane"></i> Submit for Verification</button>
            <a href="dashboard.php" class="btn-ds-outline"><i class="fa fa-times"></i> Cancel</a>
        </div>
    </form>
    <?php endif; ?>

    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management. All Rights Reserved.</div>
</div>
<script src="../js/validation.js"></script>
<script>
const rates = {standard:150, express:300, overnight:500};
function calcAmount(){
    const w = parseFloat(document.getElementById('wt')?.value) || 0;
    const s = document.getElementById('svc')?.value;
    const el = document.getElementById('amt');
    if(el) el.value = (s && w > 0) ? 'Rs. ' + (rates[s] + w * 50).toFixed(0) : '';
}
document.getElementById('wt')?.addEventListener('input', calcAmount);
document.getElementById('svc')?.addEventListener('change', calcAmount);
function toggleOnlineFields(v) {
    var el = document.getElementById('onlineFields');
    if(el) el.style.display = v === 'online' ? 'block' : 'none';
}

document.querySelectorAll('.cnic-input').forEach(function(inp){
    inp.addEventListener('input', function(){
        let v = this.value.replace(/[^0-9]/g,'');
        if(v.length > 5) v = v.slice(0,5) + '-' + v.slice(5);
        if(v.length > 13) v = v.slice(0,13) + '-' + v.slice(13);
        this.value = v.slice(0,15);
    });
});
</script>
</body>
</html>