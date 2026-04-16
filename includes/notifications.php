<?php
// ============================================================
// FASTER - Notification Helper
// WhatsApp via UltraMsg API + Email via PHP mail()
// ============================================================

// ---- CONFIGURATION ----
// UltraMsg WhatsApp API (free tier available at ultramsg.com)
define('ULTRAMSG_INSTANCE', 'instance12345');   // Replace with your UltraMsg instance ID
define('ULTRAMSG_TOKEN',    'your_token_here'); // Replace with your UltraMsg token
define('ULTRAMSG_ENABLED',  false);             // Set true when you have real credentials

// Email config
if(!defined('MAIL_ENABLED')) define('MAIL_ENABLED', true);

// ---- WHATSAPP ----
function sendWhatsApp($phone, $message){
    if(!ULTRAMSG_ENABLED) return ['status'=>'disabled','msg'=>'WhatsApp disabled in config'];

    // Format phone: remove spaces, add 92 if starts with 0
    $phone = preg_replace('/\s+/','',$phone);
    if(substr($phone,0,1)==='0') $phone = '92'.substr($phone,1);
    if(substr($phone,0,1)!=='+') $phone = '+'.$phone;

    $url = "https://api.ultramsg.com/".ULTRAMSG_INSTANCE."/messages/chat";
    $data = http_build_query(['token'=>ULTRAMSG_TOKEN,'to'=>$phone,'body'=>$message,'priority'=>10]);

    $ch = curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_POST=>true,
        CURLOPT_POSTFIELDS=>$data,
        CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_TIMEOUT=>10,
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if($err) return ['status'=>'error','msg'=>$err];
    return json_decode($res,true) ?: ['status'=>'sent'];
}

// ---- EMAIL ----
function sendEmail($to_email, $to_name, $subject, $html_body){
    if(!MAIL_ENABLED) return false;
    include_once __DIR__.'/mail_config.php';
    $mail = getMailer();
    if(!$mail) return false;
    try {
        $mail->addAddress($to_email, $to_name);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;
        $mail->send();
        return true;
    } catch(Exception $e){ return false; }
}

// ---- EMAIL TEMPLATE ----
function emailTemplate($title, $body_html, $color='#2f81f7'){
    return '<!DOCTYPE html><html><head><meta charset="UTF-8">
    <style>body{margin:0;padding:0;background:#0f1117;font-family:Poppins,Arial,sans-serif;}
    .wrap{max-width:580px;margin:30px auto;background:#1c2128;border-radius:12px;overflow:hidden;border:1px solid #30363d;}
    .header{background:'.$color.';padding:28px 32px;text-align:center;}
    .header h1{color:#fff;margin:0;font-size:22px;letter-spacing:1px;}
    .header p{color:rgba(255,255,255,.8);margin:6px 0 0;font-size:13px;}
    .body{padding:28px 32px;color:#e6edf3;}
    .footer{background:#161b22;padding:16px 32px;text-align:center;font-size:11px;color:#8b949e;border-top:1px solid #30363d;}
    .btn{display:inline-block;background:'.$color.';color:#fff;padding:12px 28px;border-radius:8px;text-decoration:none;font-weight:600;font-size:14px;margin:16px 0;}
    .info-box{background:#0f1117;border:1px solid #30363d;border-radius:8px;padding:16px 20px;margin:16px 0;}
    .info-row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #21262d;font-size:13px;}
    .info-row:last-child{border-bottom:none;}
    .label{color:#8b949e;}
    .value{color:#e6edf3;font-weight:500;}
    .tracking{font-size:24px;font-weight:700;color:'.$color.';letter-spacing:3px;text-align:center;padding:16px;background:#0f1117;border-radius:8px;border:1px solid #30363d;margin:16px 0;}
    </style></head><body>
    <div class="wrap">
    <div class="header"><h1><span style="margin-right:8px;">🚚</span>FASTER Courier</h1><p>'.$title.'</p></div>
    <div class="body">'.$body_html.'</div>
    <div class="footer">&copy; '.date('Y').' FASTER Courier Management &bull; All Rights Reserved<br>This is an automated message, please do not reply.</div>
    </div></body></html>';
}

// ---- OTP GENERATE ----
if(!function_exists('generateOTP')){
    function generateOTP(){ return str_pad(rand(0,999999),6,'0',STR_PAD_LEFT); }
}

// ============================================================
// SEND BOOKING CONFIRMATION (Sender)
// ============================================================
function sendBookingConfirmation($con, $courier_id){
    // Get courier + sender info
    $c = mysqli_fetch_assoc(mysqli_query($con,"SELECT c.*,u.email,u.name as user_name FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$courier_id"));
    if(!$c) return;

    $tracking   = $c['tracking_no'];
    $sender     = $c['sender_name'];
    $receiver   = $c['receiver_name'];
    $r_city     = $c['receiver_city'] ?? '';
    $service    = ucfirst($c['service_type']);
    $amount     = 'Rs. '.number_format($c['amount'],0);
    $payment    = strtoupper($c['payment_method'] ?? 'CASH');
    $date       = date('d M Y, h:i A');

    // --- WhatsApp to Sender ---
    $wa_msg = "🚚 *FASTER Courier - Booking Confirmed!*\n\n"
        ."Hello *{$sender}*,\n\n"
        ."Your courier has been booked successfully.\n\n"
        ."📦 *Tracking No:* {$tracking}\n"
        ."👤 *Receiver:* {$receiver}\n"
        ."📍 *Destination:* {$r_city}\n"
        ."🚀 *Service:* {$service}\n"
        ."💰 *Amount:* {$amount}\n"
        ."💳 *Payment:* {$payment}\n"
        ."📅 *Date:* {$date}\n\n"
        ."Track your parcel at: http://localhost/Faster/tracking.php?no={$tracking}\n\n"
        ."_FASTER Courier Management_";

    sendWhatsApp($c['sender_phone'], $wa_msg);

    // --- Email to Sender (user's registered email) ---
    if($c['email']){
        $body = "<p>Hello <strong>{$sender}</strong>,</p>
        <p>Your courier booking has been received and is pending verification by our team.</p>
        <div class='tracking'>{$tracking}</div>
        <div class='info-box'>
            <div class='info-row'><span class='label'>Receiver</span><span class='value'>{$receiver}</span></div>
            <div class='info-row'><span class='label'>Destination</span><span class='value'>{$r_city}</span></div>
            <div class='info-row'><span class='label'>Service</span><span class='value'>{$service}</span></div>
            <div class='info-row'><span class='label'>Amount</span><span class='value'>{$amount}</span></div>
            <div class='info-row'><span class='label'>Payment</span><span class='value'>{$payment}</span></div>
            <div class='info-row'><span class='label'>Date</span><span class='value'>{$date}</span></div>
        </div>
        <p style='color:#8b949e;font-size:13px;'>You will be notified once your booking is verified and processing begins.</p>
        <a href='http://localhost/Faster/tracking.php?no={$tracking}' class='btn'>Track Your Parcel</a>";
        $html = emailTemplate('Booking Confirmation', $body);
        sendEmail($c['email'], $sender, "Booking Confirmed - {$tracking} | FASTER Courier", $html);
    }

    // --- Email to Receiver ---
    $r_email = $c['receiver_email'] ?? '';
    $s_city  = $c['sender_city'] ?? '';
    if($r_email){
        $body_r = "<p>Hello <strong>{$receiver}</strong>,</p>
        <p>A courier has been sent to you. Here are the details:</p>
        <div class='tracking'>{$tracking}</div>
        <div class='info-box'>
            <div class='info-row'><span class='label'>From</span><span class='value'>{$sender}</span></div>
            <div class='info-row'><span class='label'>Origin</span><span class='value'>{$s_city}</span></div>
            <div class='info-row'><span class='label'>Service</span><span class='value'>{$service}</span></div>
            <div class='info-row'><span class='label'>Date</span><span class='value'>{$date}</span></div>
        </div>
        <p style='color:#8b949e;font-size:13px;'>You can track your parcel using the tracking number above.</p>
        <a href='http://localhost/Faster/tracking.php?no={$tracking}' class='btn'>Track Your Parcel</a>";
        $html_r = emailTemplate('Parcel On The Way!', $body_r, '#3fb950');
        sendEmail($r_email, $receiver, "Parcel Coming Your Way - {$tracking} | FASTER Courier", $html_r);
    }

    // Log notification
    logNotification($con, $courier_id, 'booking_confirmed', $c['sender_phone'], $c['email']);
}

// ============================================================
// SEND STATUS UPDATE (Sender)
// ============================================================
function sendStatusUpdate($con, $courier_id, $new_status, $location=''){
    $c = mysqli_fetch_assoc(mysqli_query($con,"SELECT c.*,u.email,u.name as user_name FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$courier_id"));
    if(!$c) return;

    $tracking  = $c['tracking_no'];
    $sender    = $c['sender_name'];
    $receiver  = $c['receiver_name'];
    $status_label = ucwords(str_replace('_',' ',$new_status));
    $icons = ['pending'=>'⏳','picked_up'=>'📦','in_transit'=>'🚚','out_for_delivery'=>'🛵','delivered'=>'✅','cancelled'=>'❌'];
    $icon  = $icons[$new_status] ?? '📦';

    // WhatsApp
    $wa_msg = "{$icon} *FASTER Courier - Status Update*\n\n"
        ."Hello *{$sender}*,\n\n"
        ."Your courier status has been updated.\n\n"
        ."📦 *Tracking:* {$tracking}\n"
        ."📍 *Status:* *{$status_label}*\n"
        .($location ? "🗺️ *Location:* {$location}\n" : "")
        ."👤 *Receiver:* {$receiver}\n"
        ."🕐 *Updated:* ".date('d M Y, h:i A')."\n\n"
        ."Track: http://localhost/Faster/tracking.php?no={$tracking}\n\n"
        ."_FASTER Courier Management_";

    sendWhatsApp($c['sender_phone'], $wa_msg);

    // Email to Sender
    if($c['email']){
        $color = $new_status==='delivered'?'#3fb950':($new_status==='cancelled'?'#f85149':'#2f81f7');
        $body = "<p>Hello <strong>{$sender}</strong>,</p>
        <p>Your courier status has been updated to <strong style='color:{$color};'>{$status_label}</strong>.</p>
        <div class='tracking'>{$tracking}</div>
        <div class='info-box'>
            <div class='info-row'><span class='label'>Status</span><span class='value' style='color:{$color};'>{$icon} {$status_label}</span></div>
            ".($location?"<div class='info-row'><span class='label'>Location</span><span class='value'>{$location}</span></div>":"")."
            <div class='info-row'><span class='label'>Receiver</span><span class='value'>{$receiver}</span></div>
            <div class='info-row'><span class='label'>Updated</span><span class='value'>".date('d M Y, h:i A')."</span></div>
        </div>
        <a href='http://localhost/Faster/tracking.php?no={$tracking}' class='btn' style='background:{$color};'>Track Parcel</a>";
        $html = emailTemplate("Status: {$status_label}", $body, $color);
        sendEmail($c['email'], $sender, "Courier {$status_label} - {$tracking} | FASTER", $html);
    }

    // Email to Receiver
    $r_email = $c['receiver_email'] ?? '';
    if($r_email){
        $color = $new_status==='delivered'?'#3fb950':($new_status==='cancelled'?'#f85149':'#2f81f7');
        $body_r = "<p>Hello <strong>{$receiver}</strong>,</p>
        <p>Your incoming parcel status is now <strong style='color:{$color};'>{$status_label}</strong>.</p>
        <div class='tracking'>{$tracking}</div>
        <div class='info-box'>
            <div class='info-row'><span class='label'>Status</span><span class='value' style='color:{$color};'>{$icon} {$status_label}</span></div>
            ".($location?"<div class='info-row'><span class='label'>Location</span><span class='value'>{$location}</span></div>":"")."
            <div class='info-row'><span class='label'>From</span><span class='value'>{$sender}</span></div>
            <div class='info-row'><span class='label'>Updated</span><span class='value'>".date('d M Y, h:i A')."</span></div>
        </div>
        <a href='http://localhost/Faster/tracking.php?no={$tracking}' class='btn' style='background:{$color};'>Track Parcel</a>";
        $html_r = emailTemplate("Your Parcel: {$status_label}", $body_r, $color);
        sendEmail($r_email, $receiver, "Parcel {$status_label} - {$tracking} | FASTER", $html_r);
    }

    logNotification($con, $courier_id, 'status_'.$new_status, $c['sender_phone'], $c['email']);
}

// ============================================================
// SEND OTP (WhatsApp + Email)
// ============================================================
function sendOTP($con, $user_id, $phone, $email, $name){
    $otp = generateOTP();
    $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Save OTP in DB
    mysqli_query($con,"ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS otp_code VARCHAR(6) DEFAULT NULL");
    mysqli_query($con,"ALTER TABLE users_tbl ADD COLUMN IF NOT EXISTS otp_expires DATETIME DEFAULT NULL");
    mysqli_query($con,"UPDATE users_tbl SET otp_code='$otp', otp_expires='$expires' WHERE id=$user_id");

    // WhatsApp
    $wa_msg = "🔐 *FASTER Courier - OTP Verification*\n\n"
        ."Hello *{$name}*,\n\n"
        ."Your OTP code is:\n\n"
        ."*{$otp}*\n\n"
        ."⏰ Valid for 10 minutes only.\n"
        ."Do not share this code with anyone.\n\n"
        ."_FASTER Courier Management_";
    sendWhatsApp($phone, $wa_msg);

    // Email
    if($email){
        $body = "<p>Hello <strong>{$name}</strong>,</p>
        <p>Your OTP verification code is:</p>
        <div style='text-align:center;font-size:40px;font-weight:700;color:#2f81f7;letter-spacing:10px;padding:24px;background:#0f1117;border-radius:8px;border:1px solid #30363d;margin:20px 0;'>{$otp}</div>
        <p style='color:#8b949e;font-size:13px;text-align:center;'>⏰ This code expires in <strong style='color:#d29922;'>10 minutes</strong>.<br>Do not share this code with anyone.</p>";
        $html = emailTemplate('OTP Verification', $body);
        sendEmail($email, $name, "Your OTP Code: {$otp} | FASTER Courier", $html);
    }
    return $otp;
}

// ============================================================
// LOG NOTIFICATION
// ============================================================
function logNotification($con, $courier_id, $type, $phone='', $email=''){
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS notifications_log(
        id INT AUTO_INCREMENT PRIMARY KEY,
        courier_id INT DEFAULT NULL,
        type VARCHAR(50),
        phone VARCHAR(20),
        email VARCHAR(100),
        sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $type  = mysqli_real_escape_string($con,$type);
    $phone = mysqli_real_escape_string($con,$phone);
    $email = mysqli_real_escape_string($con,$email);
    mysqli_query($con,"INSERT INTO notifications_log(courier_id,type,phone,email) VALUES($courier_id,'$type','$phone','$email')");
}
