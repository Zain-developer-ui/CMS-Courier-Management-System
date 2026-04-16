<?php
session_start();
include('../config.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 2) { header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

// ── Fraud / Verification Checks ─────────────────────────────────────────────
$user = mysqli_fetch_assoc(mysqli_query($con, "SELECT is_verified, email_verified FROM users_tbl WHERE id=$uid"));

if (!$user['is_verified'] || !$user['email_verified']) {
    $blocked = true;
    $blocked_msg = "Your account must be fully verified before submitting complaints. Please wait for admin verification.";
} else {
    $blocked = false;
}

// Submit complaint
if (!$blocked && isset($_POST['submit_complaint'])) {
    $tracking   = mysqli_real_escape_string($con, trim($_POST['tracking_no']));
    $type       = $_POST['complaint_type'];
    $subject    = mysqli_real_escape_string($con, trim($_POST['subject']));
    $desc       = mysqli_real_escape_string($con, trim($_POST['description']));
    $valid_types = ['late_delivery', 'damaged', 'wrong_address', 'missing_item', 'rude_behavior', 'other'];

    if (!in_array($type, $valid_types) || empty($subject) || empty($desc)) {
        $error = "Please fill all required fields.";
    } elseif (strlen(trim($_POST['description'])) < 20) {
        $error = "Description must be at least 20 characters.";
    } else {
        $fraud = false;
        $fraud_reason = '';
        $tn_val = $tracking ? "'$tracking'" : 'NULL';

        // Fraud check 1: Max 3 open complaints at a time
        $open_count = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM complaints WHERE user_id=$uid AND status IN('open','in_review') AND (is_fraud IS NULL OR is_fraud=0)"));
        if ($open_count['c'] >= 3) {
            $fraud = true;
            $fraud_reason = "User has 3+ unresolved complaints";
            $error = "You already have 3 open complaints. Please wait for them to be resolved before submitting new ones.";
        }

        // Fraud check 2: Max 2 complaints per courier
        if (!$fraud && $tracking) {
            $per_courier = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM complaints WHERE user_id=$uid AND tracking_no='$tracking' AND (is_fraud IS NULL OR is_fraud=0)"));
            if ($per_courier['c'] >= 2) {
                $fraud = true;
                $fraud_reason = "Duplicate complaint for same courier";
                $error = "You have already submitted 2 complaints for this courier. No more complaints allowed for the same shipment.";
            }
        }

        // Fraud check 3: Max 5 complaints in last 7 days
        if (!$fraud) {
            $week_count = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM complaints WHERE user_id=$uid AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND (is_fraud IS NULL OR is_fraud=0)"));
            if ($week_count['c'] >= 5) {
                $fraud = true;
                $fraud_reason = "Excessive complaints in 7 days";
                $error = "You have submitted too many complaints this week. Please contact support directly.";
            }
        }

        // Fraud check 4: Duplicate subject in last 24h
        if (!$fraud) {
            $dup = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM complaints WHERE user_id=$uid AND subject='$subject' AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"));
            if ($dup['c'] > 0) {
                $fraud = true;
                $fraud_reason = "Duplicate subject within 24 hours";
                $error = "A complaint with the same subject was already submitted recently.";
            }
        }

        if (!$fraud) {
            $courier_id = null;
            if ($tracking) {
                $c = mysqli_fetch_assoc(mysqli_query($con, "SELECT id FROM couriers WHERE tracking_no='$tracking' AND user_id=$uid"));
                if ($c) { $courier_id = $c['id']; }
                else { $error = "Tracking number not found in your orders."; goto end_complaint; }
            }
            $cid_val = $courier_id ? $courier_id : 'NULL';
            mysqli_query($con, "INSERT INTO complaints(user_id,courier_id,tracking_no,complaint_type,subject,description) VALUES($uid,$cid_val,$tn_val,'$type','$subject','$desc')");
            mysqli_query($con, "INSERT INTO user_notifications(user_id,title,message) VALUES($uid,'Complaint Submitted','Your complaint has been received. We will respond within 24 hours.')");
            $success = "Complaint submitted successfully! We will respond within 24 hours.";
        } else {
            // Log fraud attempt silently
            $fr = mysqli_real_escape_string($con, $fraud_reason);
            mysqli_query($con, "INSERT INTO complaints(user_id,tracking_no,complaint_type,subject,description,is_fraud,fraud_reason) VALUES($uid,$tn_val,'$type','$subject','$desc',1,'$fr')");
        }
    }
    end_complaint:;
}

$complaints = mysqli_query($con, "SELECT * FROM complaints WHERE user_id=$uid AND (is_fraud IS NULL OR is_fraud=0) ORDER BY created_at DESC");
$my_couriers = mysqli_query($con, "SELECT tracking_no, receiver_name FROM couriers WHERE user_id=$uid ORDER BY created_at DESC LIMIT 20");

$status_badge = ['open'=>'warning','in_review'=>'info','resolved'=>'success','closed'=>'muted'];
$type_labels  = ['late_delivery'=>'Late Delivery','damaged'=>'Damaged Parcel','wrong_address'=>'Wrong Address','missing_item'=>'Missing Item','rude_behavior'=>'Rude Behavior','other'=>'Other'];
$active_page = 'complaints'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Complaints - FASTER</title>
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
        <p class="page-title"><i class="fa fa-exclamation-circle" style="color:var(--danger);margin-right:8px;"></i>Complaints <span>/ Submit & Track</span></p>
        <div class="topbar-right">
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if ($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <?php if ($blocked): ?>
        <div class="ds-alert ds-alert-warning">
            <i class="fa fa-lock mr-2"></i><strong>Account Not Verified</strong> — <?= $blocked_msg ?>
        </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr <?= $blocked ? '' : '380px' ?>;gap:20px;">

            <!-- Complaint History -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-list" style="color:var(--danger);margin-right:8px;"></i>My Complaints</h6>
                    <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($complaints) ?> total</span>
                </div>
                <div class="ds-card-body">
                <?php if (mysqli_num_rows($complaints) > 0): while ($r = mysqli_fetch_assoc($complaints)): ?>
                    <div style="background:var(--bg-main);border:1px solid var(--border);border-radius:10px;padding:14px 16px;margin-bottom:10px;">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                            <div>
                                <span style="font-size:13px;font-weight:600;color:var(--text-primary);"><?= htmlspecialchars($r['subject']) ?></span>
                                <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
                                    <i class="fa fa-tag mr-1"></i><?= $type_labels[$r['complaint_type']] ?? $r['complaint_type'] ?>
                                    <?php if ($r['tracking_no']): ?> &nbsp;|&nbsp; <i class="fa fa-barcode mr-1"></i><?= htmlspecialchars($r['tracking_no']) ?><?php endif; ?>
                                    &nbsp;|&nbsp; <i class="fa fa-calendar mr-1"></i><?= date('d M Y', strtotime($r['created_at'])) ?>
                                </div>
                            </div>
                            <span class="badge-dark-<?= $status_badge[$r['status']] ?>"><?= ucwords(str_replace('_', ' ', $r['status'])) ?></span>
                        </div>
                        <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;"><?= nl2br(htmlspecialchars($r['description'])) ?></div>
                        <?php if ($r['admin_reply']): ?>
                        <div style="background:rgba(63,185,80,.08);border:1px solid rgba(63,185,80,.2);border-radius:8px;padding:10px 12px;margin-top:8px;">
                            <div style="font-size:11px;font-weight:600;color:var(--success);margin-bottom:4px;"><i class="fa fa-reply mr-1"></i>Admin Reply</div>
                            <div style="font-size:12px;color:var(--text-primary);"><?= nl2br(htmlspecialchars($r['admin_reply'])) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; else: ?>
                    <div style="text-align:center;padding:60px;color:var(--text-muted);">
                        <i class="fa fa-smile" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                        No complaints submitted yet.
                    </div>
                <?php endif; ?>
                </div>
            </div>

            <!-- Submit Form (only if verified) -->
            <?php if (!$blocked): ?>
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-plus-circle" style="color:var(--danger);margin-right:8px;"></i>Submit New Complaint</h6></div>
                <div class="ds-card-body">
                    <div class="ds-alert ds-alert-info" style="margin-bottom:14px;font-size:12px;">
                        <i class="fa fa-shield-alt mr-1"></i> Max 3 open complaints at a time &bull; Max 2 per courier &bull; Fraudulent complaints are flagged.
                    </div>
                    <form method="POST">
                        <div class="ds-form-group">
                            <label class="ds-label">Related Courier (Optional)</label>
                            <select name="tracking_no" class="ds-form-control">
                                <option value="">-- Select Courier --</option>
                                <?php mysqli_data_seek($my_couriers, 0); while ($c = mysqli_fetch_assoc($my_couriers)): ?>
                                <option value="<?= htmlspecialchars($c['tracking_no']) ?>"><?= htmlspecialchars($c['tracking_no']) ?> — <?= htmlspecialchars($c['receiver_name']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Complaint Type *</label>
                            <select name="complaint_type" class="ds-form-control" required>
                                <option value="">-- Select Type --</option>
                                <?php foreach ($type_labels as $val => $lbl): ?>
                                <option value="<?= $val ?>"><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Subject *</label>
                            <input type="text" name="subject" class="ds-form-control" placeholder="Brief subject" required maxlength="200">
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Description * <small style="color:var(--text-muted);">(min 20 chars)</small></label>
                            <textarea name="description" class="ds-form-control" rows="5" placeholder="Describe your issue in detail..." required minlength="20"></textarea>
                        </div>
                        <button type="submit" name="submit_complaint" class="btn-ds-primary" style="width:100%;justify-content:center;">
                            <i class="fa fa-paper-plane"></i> Submit Complaint
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
