<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 3){ header("location: ../login.php"); exit; }

$success = $error = '';
$courier = null;
if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $cs = mysqli_prepare($con, "SELECT * FROM couriers WHERE id=?");
    mysqli_stmt_bind_param($cs, "i", $id);
    mysqli_stmt_execute($cs);
    $courier = mysqli_fetch_assoc(mysqli_stmt_get_result($cs));
}

if(isset($_POST['update'])){
    $id     = intval($_POST['courier_id']);
    $allowed_statuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
    $status = in_array($_POST['status'], $allowed_statuses) ? $_POST['status'] : '';
    $loc    = trim($_POST['location']);
    $desc   = trim($_POST['description']);
    $agent  = $_SESSION['user_name'];

    if(!$status){
        $error = "Invalid status selected.";
    } else {
    // Authorization: agent sirf apne assigned courier update kar sake
    $auth = mysqli_fetch_assoc(mysqli_query($con,"SELECT id FROM couriers WHERE id=$id AND assigned_agent={$_SESSION['user_id']}"));
    if(!$auth){ $error = "You are not authorized to update this courier."; }
    else {
    $cur_s = mysqli_prepare($con, "SELECT status FROM couriers WHERE id=?");
    mysqli_stmt_bind_param($cur_s, "i", $id);
    mysqli_stmt_execute($cur_s);
    $cur = mysqli_fetch_assoc(mysqli_stmt_get_result($cur_s));

    if(in_array($cur['status'], ['delivered','cancelled'])){
        $error = "Cannot update. Courier is already '{$cur['status']}'.";
    } else {
        // Handle delivery proof upload
        $proof_col = '';
        if($status === 'delivered' && isset($_FILES['delivery_proof']) && $_FILES['delivery_proof']['error'] === 0){
            $ext = strtolower(pathinfo($_FILES['delivery_proof']['name'], PATHINFO_EXTENSION));
            if(in_array($ext, ['jpg','jpeg','png']) && $_FILES['delivery_proof']['size'] <= 5*1024*1024){
                $proof_name = 'proof_'.$id.'_'.time().'.'.$ext;
                move_uploaded_file($_FILES['delivery_proof']['tmp_name'], '../uploads/proofs/'.$proof_name);
                $proof_col = $proof_name;
            }
        }

        if($proof_col){
            $upd = mysqli_prepare($con, "UPDATE couriers SET status=?, delivery_proof=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "ssi", $status, $proof_col, $id);
        } else {
            $upd = mysqli_prepare($con, "UPDATE couriers SET status=? WHERE id=?");
            mysqli_stmt_bind_param($upd, "si", $status, $id);
        }
        mysqli_stmt_execute($upd);

        $full_desc = 'Updated by agent: '.htmlspecialchars($agent).'. '.$desc;
        $ins = mysqli_prepare($con, "INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
        mysqli_stmt_bind_param($ins, "isss", $id, $status, $loc, $full_desc);
        mysqli_stmt_execute($ins);

        $success = "Status updated to '".ucwords(str_replace('_',' ',$status))."' successfully!";
        $cs2 = mysqli_prepare($con, "SELECT * FROM couriers WHERE id=?");
        mysqli_stmt_bind_param($cs2, "i", $id);
        mysqli_stmt_execute($cs2);
        $courier = mysqli_fetch_assoc(mysqli_stmt_get_result($cs2));

        // Send email notification to customer
        include_once '../includes/mail_config.php';
        include_once '../includes/notifications.php';
        sendStatusUpdate($con, $id, $status, $loc);
    }
    } // end auth check
    } // end status check
}

$active_page = 'update'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Update Status - FASTER</title>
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
        <p class="page-title"><i class="fa fa-sync-alt" style="color:var(--warning);margin-right:8px;"></i>Update Status</p>
        <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
    </div>
    <div class="ds-content">
        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i><?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i><?= $error ?></div><?php endif; ?>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
            <!-- Search by tracking -->
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-search" style="color:var(--accent);margin-right:8px;"></i>Find Courier</h6></div>
                <div class="ds-card-body">
                    <form method="GET">
                        <div class="ds-form-group">
                            <label class="ds-label">Tracking Number</label>
                            <input type="text" name="tracking" class="ds-form-control" placeholder="Enter tracking number" value="<?= isset($_GET['tracking'])?htmlspecialchars($_GET['tracking']):'' ?>">
                        </div>
                        <?php
                        if(isset($_GET['tracking'])){
                            $tn_search = trim($_GET['tracking']);
                            $fcs = mysqli_prepare($con, "SELECT * FROM couriers WHERE tracking_no=?");
                            mysqli_stmt_bind_param($fcs, "s", $tn_search);
                            mysqli_stmt_execute($fcs);
                            $fc = mysqli_fetch_assoc(mysqli_stmt_get_result($fcs));
                            if($fc): ?>
                            <div class="ds-alert ds-alert-info" style="margin-bottom:12px;"><i class="fa fa-info-circle"></i>Found: <?= htmlspecialchars($fc['receiver_name']) ?> → <?= htmlspecialchars(substr($fc['receiver_address'],0,30)) ?></div>
                            <a href="update_status.php?id=<?= $fc['id'] ?>" class="btn-ds-primary" style="width:100%;justify-content:center;"><i class="fa fa-edit"></i> Update This Courier</a>
                            <?php else: ?>
                            <div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i>Tracking number not found.</div>
                            <?php endif;
                        } else { ?>
                        <button type="submit" class="btn-ds-primary" style="width:100%;justify-content:center;"><i class="fa fa-search"></i> Search</button>
                        <?php } ?>
                    </form>
                </div>
            </div>

            <!-- Update Form -->
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-sync-alt" style="color:var(--warning);margin-right:8px;"></i>Update Status</h6></div>
                <div class="ds-card-body">
                    <?php if($courier): ?>
                    <div style="background:rgba(47,129,247,.08);border:1px solid rgba(47,129,247,.2);border-radius:8px;padding:12px;margin-bottom:16px;">
                        <div style="font-size:12px;color:var(--text-muted);">Courier</div>
                        <div style="font-weight:600;color:var(--accent);"><?= htmlspecialchars($courier['tracking_no']) ?></div>
                        <div style="font-size:13px;color:var(--text-primary);"><?= htmlspecialchars($courier['receiver_name']) ?></div>
                    </div>
                    <?php
                    $locked = in_array($courier['status'], ['delivered','cancelled']);
                    if($locked): ?>
                    <div style="background:rgba(248,81,73,.08);border:1px solid rgba(248,81,73,.2);border-radius:10px;padding:14px 16px;display:flex;align-items:center;gap:10px;">
                        <i class="fa fa-lock" style="color:#f85149;font-size:18px;"></i>
                        <div>
                            <strong style="color:#f85149;">Status Locked</strong>
                            <p style="color:#8b949e;font-size:12px;margin:4px 0 0;">Courier is <strong style="color:#f85149;"><?= ucwords(str_replace('_',' ',$courier['status'])) ?></strong>. No further updates allowed.</p>
                        </div>
                    </div>
                    <?php else: ?>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="courier_id" value="<?= $courier['id'] ?>">
                        <div class="ds-form-group">
                            <label class="ds-label">New Status *</label>
                            <select name="status" class="ds-form-control" required>
                                <?php
                                $all = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
                                $cur_idx = array_search($courier['status'], $all);
                                foreach($all as $idx => $s):
                                    if($idx < $cur_idx && $s !== 'cancelled') continue;
                                ?>
                                <option value="<?= $s ?>" <?= $courier['status']==$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Location *</label>
                            <input type="text" name="location" class="ds-form-control" placeholder="e.g. Karachi Hub" required>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Notes</label>
                            <textarea name="description" class="ds-form-control" rows="2" placeholder="Additional info..."></textarea>
                        </div>
                        <!-- Delivery Proof — shown only when delivered selected -->
                        <div class="ds-form-group" id="proofDiv" style="display:none;">
                            <label class="ds-label">Delivery Proof Photo</label>
                            <input type="file" name="delivery_proof" class="ds-form-control" accept=".jpg,.jpeg,.png">
                            <small style="color:#8b949e;font-size:11px;">JPG/PNG, max 5MB. Required for delivered status.</small>
                            <?php if(!empty($courier['delivery_proof'])): ?>
                            <div style="margin-top:8px;"><img src="../uploads/proofs/<?= htmlspecialchars($courier['delivery_proof']) ?>" style="max-width:120px;border-radius:6px;border:1px solid var(--border);"></div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" name="update" class="btn-ds-primary" style="width:100%;justify-content:center;"><i class="fa fa-save"></i> Save Update</button>
                    </form>
                    <?php endif; ?>
                    <?php else: ?>
                    <div style="text-align:center;padding:30px;color:var(--text-muted);">
                        <i class="fa fa-search fa-2x" style="margin-bottom:12px;display:block;"></i>
                        Search for a courier first or <a href="my_deliveries.php" style="color:var(--accent);">select from deliveries list</a>.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
<script>
document.querySelector('select[name="status"]')?.addEventListener('change', function(){
    document.getElementById('proofDiv').style.display = this.value === 'delivered' ? 'block' : 'none';
});
</script>
