<?php
session_start();
include('../config.php');
include('../includes/audit.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

$id = intval($_GET['id'] ?? 0);
if(!$id){ header("location: couriers.php"); exit; }

$courier = mysqli_fetch_assoc(mysqli_query($con, "SELECT c.*, u.name as booked_by FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$id"));
if(!$courier){ header("location: couriers.php"); exit; }

$success = $error = '';

// Verify booking
if(isset($_POST['verify_booking'])){
    $vid = $_SESSION['user_id'];
    mysqli_query($con, "UPDATE couriers SET booking_verified=1, verified_by=$vid, booking_verified_at=NOW() WHERE id=$id");
    auditLog($con, 'courier_verified', 'Booking verified for courier ID: '.$id);
    $success = "Booking verified successfully!";
    $courier = mysqli_fetch_assoc(mysqli_query($con, "SELECT c.*, u.name as booked_by FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$id"));
}

// Update status
if(isset($_POST['update_status'])){
    $allowed_statuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
    $new_status = in_array($_POST['status'], $allowed_statuses) ? $_POST['status'] : '';
    $location   = trim($_POST['location']);
    $desc       = trim($_POST['description']);

    if(!$new_status){
        $error = "Invalid status selected.";
    } elseif(in_array($courier['status'], ['delivered','cancelled'])){
        $error = "Status cannot be changed. Courier is already '{$courier['status']}'.";
    } else {
        $upd = mysqli_prepare($con, "UPDATE couriers SET status=? WHERE id=?");
        mysqli_stmt_bind_param($upd, "si", $new_status, $id);
        mysqli_stmt_execute($upd);
        $h = mysqli_prepare($con, "INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
        mysqli_stmt_bind_param($h,"isss",$id,$new_status,$location,$desc);
        mysqli_stmt_execute($h);
        auditLog($con, 'courier_status_updated', 'Courier '.$courier['tracking_no'].' status changed to '.$new_status);
        $success = "Status updated to '".ucwords(str_replace('_',' ',$new_status))."' successfully!";
        $courier = mysqli_fetch_assoc(mysqli_query($con, "SELECT c.*, u.name as booked_by FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$id"));
        // Notify user
        $notif_title = "Courier Status Updated";
        $notif_msg   = "Your courier {$courier['tracking_no']} is now: ".ucwords(str_replace('_',' ',$new_status));
        $nstmt = mysqli_prepare($con, "INSERT INTO user_notifications(user_id,title,message) VALUES(?,?,?)");
        mysqli_stmt_bind_param($nstmt, "iss", $courier['user_id'], $notif_title, $notif_msg);
        mysqli_stmt_execute($nstmt);
    }
}

// Assign agent + staff
if(isset($_POST['assign_agent'])){
    $agent_id = intval($_POST['agent_id']);
    $staff_id = intval($_POST['staff_id']);
    $astmt = mysqli_prepare($con, "UPDATE couriers SET assigned_agent=?, assigned_staff=? WHERE id=?");
    mysqli_stmt_bind_param($astmt, "iii", $agent_id, $staff_id, $id);
    mysqli_stmt_execute($astmt);
    auditLog($con, 'courier_assigned', 'Courier '.$courier['tracking_no'].' assigned agent='.$agent_id.' staff='.$staff_id);
    $success = "Assignment updated successfully!";
    $courier = mysqli_fetch_assoc(mysqli_query($con, "SELECT c.*, u.name as booked_by FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$id"));
}

$agents  = mysqli_query($con, "SELECT id, name FROM users_tbl WHERE id_role=3 AND is_verified=1 ORDER BY name");
$staff   = mysqli_query($con, "SELECT id, name FROM users_tbl WHERE id_role=4 AND is_verified=1 ORDER BY name");
$history = mysqli_query($con, "SELECT * FROM tracking_history WHERE courier_id=$id ORDER BY updated_at DESC");
$sbadge  = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'couriers'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Courier - Admin</title>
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
        <div><p class="page-title"><i class="fa fa-edit" style="color:var(--accent);margin-right:8px;"></i>Courier Details <span>/ <?= htmlspecialchars($courier['tracking_no']) ?></span></p></div>
        <div class="topbar-right">
            <a href="couriers.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-arrow-left"></i> Back</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Booking Verification Banner - sirf user (role=2) ke liye -->
        <?php
        $booker_role = mysqli_fetch_assoc(mysqli_query($con,"SELECT id_role FROM users_tbl WHERE id={$courier['user_id']}"))['id_role'] ?? 2;
        ?>
        <?php if($booker_role == 2 && !$courier['booking_verified']): ?>
        <div style="background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.3);border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:12px;">
                <i class="fa fa-exclamation-triangle" style="color:#d29922;font-size:20px;"></i>
                <div>
                    <strong style="color:#d29922;">Booking Pending Verification</strong>
                    <p style="color:#8b949e;font-size:12px;margin:2px 0 0;">This booking has not been verified yet. Verify to allow processing.</p>
                </div>
            </div>
            <form method="POST" style="margin:0;">
                <button type="submit" name="verify_booking" class="btn-ds-primary" style="background:#d29922;">
                    <i class="fa fa-check"></i> Verify This Booking
                </button>
            </form>
        </div>
        <?php else: ?>
        <div style="background:rgba(63,185,80,.08);border:1px solid rgba(63,185,80,.2);border-radius:12px;padding:12px 20px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
            <i class="fa fa-check-circle" style="color:#3fb950;"></i>
            <span style="color:#3fb950;font-size:13px;font-weight:600;">Booking Verified</span>
            <?php if($courier['booking_verified_at']): ?>
            <span style="color:#8b949e;font-size:12px;">on <?= date('d M Y, h:i A', strtotime($courier['booking_verified_at'])) ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <!-- Left Column -->
            <div>
                <!-- Courier Info -->
                <div class="ds-card" style="margin-bottom:20px;">
                    <div class="ds-card-header">
                        <h6><i class="fa fa-info-circle" style="color:var(--accent);margin-right:8px;"></i>Courier Information</h6>
                        <span class="badge-dark-<?= $sbadge[$courier['status']] ?>"><?= ucwords(str_replace('_',' ',$courier['status'])) ?></span>
                    </div>
                    <div class="ds-card-body">
                        <table style="width:100%;border-collapse:collapse;">
                            <?php
                            $rows = [
                                ['Tracking No', '<code style="color:var(--accent);background:rgba(47,129,247,.1);padding:3px 8px;border-radius:4px;">'.$courier['tracking_no'].'</code>'],
                                ['Booked By', htmlspecialchars($courier['booked_by'])],
                                ['Service', ucfirst($courier['service_type'])],
                                ['Parcel Type', ucfirst($courier['parcel_type'] ?? 'General')],
                                ['Weight', $courier['weight'].' kg'],
                                ['Dimensions', $courier['dimensions'] ?: 'N/A'],
                                ['Declared Value', 'Rs. '.number_format($courier['declared_value'] ?? 0, 0)],
                                ['Amount', '<span style="color:var(--success);font-weight:600;">Rs. '.number_format($courier['amount'],0).'</span>'],
                                ['Payment', ucfirst(str_replace('_',' ',$courier['payment_method'] ?? 'cash'))
                                    .(($courier['payment_method']==='online')
                                        ? '<br><small style="color:var(--text-muted);">'.htmlspecialchars($courier['online_bank']??'').' | '.htmlspecialchars($courier['online_account']??'').'<br>Ref: '.htmlspecialchars($courier['online_ref']??'').'</small>'
                                        : '')],
                                ['Date', date('d M Y, h:i A', strtotime($courier['created_at']))],
                            ];
                            foreach($rows as $r): ?>
                            <tr style="border-bottom:1px solid #30363d;">
                                <td style="padding:10px 0;font-size:12px;color:#8b949e;width:130px;"><?= $r[0] ?></td>
                                <td style="padding:10px 0;font-size:13px;color:#e6edf3;"><?= $r[1] ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if($courier['notes']): ?>
                            <tr>
                                <td style="padding:10px 0;font-size:12px;color:#8b949e;">Notes</td>
                                <td style="padding:10px 0;font-size:13px;color:#e6edf3;"><?= htmlspecialchars($courier['notes']) ?></td>
                            </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- Sender & Receiver -->
                <div class="ds-card" style="margin-bottom:20px;">
                    <div class="ds-card-header"><h6><i class="fa fa-exchange-alt" style="color:var(--warning);margin-right:8px;"></i>Sender & Receiver</h6></div>
                    <div class="ds-card-body">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div>
                                <div style="font-size:11px;color:#8b949e;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Sender</div>
                                <div style="font-weight:600;color:#e6edf3;"><?= htmlspecialchars($courier['sender_name']) ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-id-card mr-1"></i><?= htmlspecialchars($courier['sender_cnic'] ?? 'N/A') ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-phone mr-1"></i><?= htmlspecialchars($courier['sender_phone']) ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-city mr-1"></i><?= htmlspecialchars($courier['sender_city'] ?? '') ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-map-marker-alt mr-1"></i><?= htmlspecialchars($courier['sender_address']) ?></div>
                            </div>
                            <div>
                                <div style="font-size:11px;color:#8b949e;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px;">Receiver</div>
                                <div style="font-weight:600;color:#e6edf3;"><?= htmlspecialchars($courier['receiver_name']) ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-id-card mr-1"></i><?= htmlspecialchars($courier['receiver_cnic'] ?? 'N/A') ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-phone mr-1"></i><?= htmlspecialchars($courier['receiver_phone']) ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-city mr-1"></i><?= htmlspecialchars($courier['receiver_city'] ?? '') ?></div>
                                <div style="font-size:12px;color:#8b949e;margin-top:4px;"><i class="fa fa-map-marker-alt mr-1"></i><?= htmlspecialchars($courier['receiver_address']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ds-card" style="margin-bottom:20px;">
                    <div class="ds-card-header"><h6><i class="fa fa-user-tie" style="color:var(--accent);margin-right:8px;"></i>Assign Agent & Staff</h6></div>
                    <div class="ds-card-body">
                        <form method="POST">
                            <div class="ds-form-group">
                                <label class="ds-label">Assign Agent</label>
                                <select name="agent_id" class="ds-form-control">
                                    <option value="0">-- Unassigned --</option>
                                    <?php while($ag=mysqli_fetch_assoc($agents)): ?>
                                    <option value="<?= $ag['id'] ?>" <?= $courier['assigned_agent']==$ag['id']?'selected':'' ?>><?= htmlspecialchars($ag['name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="ds-form-group" style="margin-bottom:16px;">
                                <label class="ds-label">Assign Staff</label>
                                <select name="staff_id" class="ds-form-control">
                                    <option value="0">-- Unassigned --</option>
                                    <?php while($st=mysqli_fetch_assoc($staff)): ?>
                                    <option value="<?= $st['id'] ?>" <?= ($courier['assigned_staff']??0)==$st['id']?'selected':'' ?>><?= htmlspecialchars($st['name']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <button type="submit" name="assign_agent" class="btn-ds-primary"><i class="fa fa-user-check"></i> Save Assignment</button>
                        </form>
                    </div>
                </div>

                    <div class="ds-card">
                    <div class="ds-card-body">
                        <?php
                        $locked_statuses = ['delivered','cancelled'];
                        $is_locked = in_array($courier['status'], $locked_statuses);
                        ?>
                        <?php if($is_locked): ?>
                        <div style="background:rgba(248,81,73,.08);border:1px solid rgba(248,81,73,.2);border-radius:10px;padding:16px 20px;display:flex;align-items:center;gap:12px;">
                            <i class="fa fa-lock" style="color:#f85149;font-size:20px;"></i>
                            <div>
                                <strong style="color:#f85149;">Status Locked</strong>
                                <p style="color:#8b949e;font-size:12px;margin:4px 0 0;">This courier is <strong style="color:#f85149;"><?= ucwords(str_replace('_',' ',$courier['status'])) ?></strong>. Status cannot be changed anymore.</p>
                            </div>
                        </div>
                        <?php else: ?>
                        <form method="POST">
                            <div class="ds-form-group">
                                <label class="ds-label">New Status *</label>
                                <select name="status" class="ds-form-control" required>
                                    <?php
                                    // Sirf aage wale valid statuses dikhao
                                    $all_statuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
                                    $current_idx  = array_search($courier['status'], $all_statuses);
                                    foreach($all_statuses as $idx => $s):
                                        // Current se peeche wale hide karo (sirf aage + cancelled allow)
                                        if($idx < $current_idx && $s !== 'cancelled') continue;
                                    ?>
                                    <option value="<?= $s ?>" <?= $courier['status']==$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Location *</label>
                                <input type="text" name="location" class="ds-form-control" placeholder="e.g. Karachi Hub" required>
                            </div>
                            <div class="ds-form-group" style="margin-bottom:16px;">
                                <label class="ds-label">Description</label>
                                <textarea name="description" class="ds-form-control" rows="2" placeholder="Status update details..."></textarea>
                            </div>
                            <button type="submit" name="update_status" class="btn-ds-primary"><i class="fa fa-save"></i> Update Status</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column - Tracking History -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-history" style="color:var(--purple);margin-right:8px;"></i>Tracking History</h6>
                    <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($history) ?> events</span>
                </div>
                <div class="ds-card-body">
                    <?php if(mysqli_num_rows($history)>0): while($h=mysqli_fetch_assoc($history)): ?>
                    <div style="display:flex;gap:14px;margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #30363d;">
                        <div style="width:36px;height:36px;background:rgba(47,129,247,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--accent);flex-shrink:0;">
                            <i class="fa fa-check" style="font-size:13px;"></i>
                        </div>
                        <div>
                            <div style="font-weight:600;color:#e6edf3;font-size:13px;"><?= ucwords(str_replace('_',' ',htmlspecialchars($h['status']))) ?></div>
                            <div style="font-size:12px;color:#8b949e;margin-top:3px;"><i class="fa fa-map-marker-alt mr-1"></i><?= htmlspecialchars($h['location']) ?></div>
                            <?php if($h['description']): ?><div style="font-size:12px;color:#8b949e;margin-top:3px;"><?= htmlspecialchars($h['description']) ?></div><?php endif; ?>
                            <div style="font-size:11px;color:#8b949e;margin-top:4px;"><i class="fa fa-clock mr-1"></i><?= date('d M Y, h:i A', strtotime($h['updated_at'])) ?></div>
                        </div>
                    </div>
                    <?php endwhile; else: ?>
                    <p style="text-align:center;color:#8b949e;padding:40px 0;">No tracking history yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<?php include('../includes/toast.php'); ?>
</body>
</html>
