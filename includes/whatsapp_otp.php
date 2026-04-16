<?php
// ============================================================
// FASTER — Email OTP Helper (Gmail via PHPMailer)
// ============================================================

function sendEmailOTP($email, $otp, $name, $tracking_no){
    $dir = __DIR__;
    if(!file_exists($dir.'/PHPMailer/src/PHPMailer.php')) return ['status'=>'error','msg'=>'PHPMailer not found'];
    require_once $dir.'/PHPMailer/src/PHPMailer.php';
    require_once $dir.'/PHPMailer/src/SMTP.php';
    require_once $dir.'/PHPMailer/src/Exception.php';
    require_once $dir.'/mail_config.php';
    try {
        $mail = getMailer();
        $mail->addAddress($email, $name);
        $mail->Subject = 'FASTER Courier — OTP Verification ('.$tracking_no.')';
        $mail->Body = '
        <div style="font-family:Poppins,Arial,sans-serif;max-width:480px;margin:0 auto;background:#0d1117;border:1px solid #30363d;border-radius:16px;padding:36px;">
            <div style="text-align:center;margin-bottom:24px;">
                <h2 style="color:#FF4800;margin:0;">&#128666; FASTER Courier</h2>
            </div>
            <h3 style="color:#e6edf3;text-align:center;">Booking OTP Verification</h3>
            <p style="color:#8b949e;">Hello <strong style="color:#e6edf3;">'.$name.'</strong>,</p>
            <p style="color:#8b949e;">Your OTP for courier booking <strong style="color:#FF4800;">'.$tracking_no.'</strong> is:</p>
            <div style="background:#161b22;border:2px dashed #FF4800;border-radius:12px;padding:24px;text-align:center;margin:20px 0;">
                <span style="font-size:36px;font-weight:900;letter-spacing:12px;color:#FF4800;">'.$otp.'</span>
            </div>
            <p style="color:#8b949e;font-size:13px;">&#9200; Valid for <strong>10 minutes</strong> only. Do NOT share this code.</p>
            <hr style="border-color:#30363d;">
            <p style="color:#8b949e;font-size:11px;text-align:center;">FASTER Courier Management System</p>
        </div>';
        $mail->send();
        return ['status'=>'sent'];
    } catch(Exception $e){
        return ['status'=>'error','msg'=>$e->getMessage()];
    }
}

function sendEmailReceiverNotif($email, $receiver_name, $sender_name, $tracking_no, $service){
    $dir = __DIR__;
    if(!file_exists($dir.'/PHPMailer/src/PHPMailer.php')) return;
    require_once $dir.'/PHPMailer/src/PHPMailer.php';
    require_once $dir.'/PHPMailer/src/SMTP.php';
    require_once $dir.'/PHPMailer/src/Exception.php';
    require_once $dir.'/mail_config.php';
    try {
        $mail = getMailer();
        $mail->addAddress($email, $receiver_name);
        $mail->Subject = 'FASTER Courier — Parcel Booked for You ('.$tracking_no.')';
        $mail->Body = '
        <div style="font-family:Poppins,Arial,sans-serif;max-width:480px;margin:0 auto;background:#0d1117;border:1px solid #30363d;border-radius:16px;padding:36px;">
            <div style="text-align:center;margin-bottom:24px;">
                <h2 style="color:#FF4800;margin:0;">&#128666; FASTER Courier</h2>
            </div>
            <h3 style="color:#e6edf3;text-align:center;">&#128230; Parcel Incoming!</h3>
            <p style="color:#8b949e;">Hello <strong style="color:#e6edf3;">'.$receiver_name.'</strong>,</p>
            <p style="color:#8b949e;">A parcel has been booked for you by <strong style="color:#e6edf3;">'.$sender_name.'</strong>.</p>
            <div style="background:#161b22;border:1px solid #30363d;border-radius:12px;padding:20px;margin:20px 0;">
                <p style="color:#8b949e;margin:4px 0;">&#128203; Tracking No: <strong style="color:#FF4800;">'.$tracking_no.'</strong></p>
                <p style="color:#8b949e;margin:4px 0;">&#128640; Service: <strong style="color:#e6edf3;">'.ucfirst($service).'</strong></p>
            </div>
            <hr style="border-color:#30363d;">
            <p style="color:#8b949e;font-size:11px;text-align:center;">FASTER Courier Management System</p>
        </div>';
        $mail->send();
    } catch(Exception $e){ /* silent fail */ }
}

function saveOTP($con, $phone, $otp, $tracking_no){
    mysqli_query($con,"CREATE TABLE IF NOT EXISTS courier_otps(
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(100) NOT NULL,
        otp VARCHAR(6) NOT NULL,
        tracking_no VARCHAR(30) NOT NULL,
        expires_at DATETIME NOT NULL,
        verified TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($con,"ALTER TABLE courier_otps MODIFY COLUMN phone VARCHAR(100) NOT NULL");

    $del = mysqli_prepare($con,"DELETE FROM courier_otps WHERE phone=?");
    mysqli_stmt_bind_param($del,"s",$phone);
    mysqli_stmt_execute($del);

    // Use MySQL NOW() to avoid PHP/MySQL timezone mismatch
    $ins = mysqli_prepare($con,"INSERT INTO courier_otps(phone,otp,tracking_no,expires_at) VALUES(?,?,?,NOW() + INTERVAL 10 MINUTE)");
    mysqli_stmt_bind_param($ins,"sss",$phone,$otp,$tracking_no);
    mysqli_stmt_execute($ins);
}

function verifyOTP($con, $phone, $otp, $tracking_no){
    $stmt = mysqli_prepare($con,"SELECT id FROM courier_otps WHERE phone=? AND otp=? AND tracking_no=? AND expires_at > NOW() AND verified=0");
    mysqli_stmt_bind_param($stmt,"sss",$phone,$otp,$tracking_no);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if($row){
        $upd = mysqli_prepare($con,"UPDATE courier_otps SET verified=1 WHERE id=?");
        mysqli_stmt_bind_param($upd,"i",$row['id']);
        mysqli_stmt_execute($upd);
        return true;
    }
    return false;
}

function generateOTP(){ return str_pad(rand(0,999999),6,'0',STR_PAD_LEFT); }
