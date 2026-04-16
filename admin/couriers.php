<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

$success = $error = '';

// Update status (admin)
if(isset($_POST['update_status'])){
    $cid        = (int)$_POST['courier_id'];
    $allowed    = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
    $new_status = in_array($_POST['new_status'],$allowed) ? $_POST['new_status'] : '';
    $location   = trim($_POST['location']);
    $desc       = trim($_POST['description']);
    if($new_status){
        $cur = mysqli_fetch_assoc(mysqli_query($con,"SELECT status,user_id,tracking_no FROM couriers WHERE id=$cid"));
        // Block update if already delivered or cancelled
        if(in_array($cur['status'],['delivered','cancelled'])){
            $error = "Cannot update a courier that is already '".ucwords(str_replace('_',' ',$cur['status']))."'.";
        } else {
            // Handle delivery proof upload
            $proof_col = '';
            if($new_status === 'delivered' && isset($_FILES['delivery_proof']) && $_FILES['delivery_proof']['error'] === 0){
                $allowed_ext = ['jpg','jpeg','png','pdf'];
                $ext = strtolower(pathinfo($_FILES['delivery_proof']['name'], PATHINFO_EXTENSION));
                if(in_array($ext,$allowed_ext) && $_FILES['delivery_proof']['size'] <= 3*1024*1024){
                    $proof_name = 'delivery_'.time().'_'.rand(100,999).'.'.$ext;
                    $proof_dir  = '../uploads/proofs/';
                    if(!is_dir($proof_dir)) mkdir($proof_dir,0755,true);
                    if(move_uploaded_file($_FILES['delivery_proof']['tmp_name'], $proof_dir.$proof_name)){
                        $proof_col = $proof_name;
                    }
                }
            }
            if($proof_col){
                $upd = mysqli_prepare($con,"UPDATE couriers SET status=?, delivery_proof=? WHERE id=?");
                mysqli_stmt_bind_param($upd,"ssi",$new_status,$proof_col,$cid);
            } else {
                $upd = mysqli_prepare($con,"UPDATE couriers SET status=? WHERE id=?");
                mysqli_stmt_bind_param($upd,"si",$new_status,$cid);
            }
            mysqli_stmt_execute($upd);
            $loc2 = $location ?: 'Admin Office';
            $desc2 = ($desc ?: 'Status updated by admin: '.htmlspecialchars($_SESSION['user_name']));
            $ins = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
            mysqli_stmt_bind_param($ins,"isss",$cid,$new_status,$loc2,$desc2);
            mysqli_stmt_execute($ins);
            $ntitle = "Courier Status Updated";
            $nmsg   = "Your courier {$cur['tracking_no']} is now: ".ucwords(str_replace('_',' ',$new_status));
            $nstmt  = mysqli_prepare($con,"INSERT INTO user_notifications(user_id,title,message) VALUES(?,?,?)");
            mysqli_stmt_bind_param($nstmt,"iss",$cur['user_id'],$ntitle,$nmsg);
            mysqli_stmt_execute($nstmt);
            // Send email notification
            include_once '../includes/mail_config.php';
            include_once '../includes/notifications.php';
            sendStatusUpdate($con, $cid, $new_status, $loc2);
            $success = "Status updated to '".ucwords(str_replace('_',' ',$new_status))."'.";
        }
    } else { $error = "Invalid status."; }
}

// Assign agent + staff + delivery boy
if(isset($_POST['quick_assign'])){
    $cid      = (int)$_POST['courier_id'];
    $agent_id = (int)$_POST['agent_id'];
    $staff_id = (int)$_POST['staff_id'];
    $db_id    = (int)$_POST['delivery_boy_id'];
    $cur = mysqli_fetch_assoc(mysqli_query($con,"SELECT status FROM couriers WHERE id=$cid"));
    if($cur && in_array($cur['status'],['delivered','cancelled'])){
        $error = "Cannot assign — courier is already '".ucwords(str_replace('_',' ',$cur['status']))."'.";
    } else {
        $upd = mysqli_prepare($con,"UPDATE couriers SET assigned_agent=?, assigned_staff=?, assigned_delivery_boy=? WHERE id=?");
        mysqli_stmt_bind_param($upd,"iiii",$agent_id,$staff_id,$db_id,$cid);
        mysqli_stmt_execute($upd);
        $success = "Assignment updated successfully.";
    }
}

// Bulk status update
if(isset($_POST['bulk_update']) && !empty($_POST['selected'])){
    $allowed    = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
    $new_status = in_array($_POST['bulk_status'],$allowed) ? $_POST['bulk_status'] : '';
    if($new_status){
        $ids = array_map('intval',$_POST['selected']);
        $updated = 0;
        foreach($ids as $cid){
            // Skip already delivered or cancelled
            $cur = mysqli_fetch_assoc(mysqli_query($con,"SELECT status FROM couriers WHERE id=$cid"));
            if(!$cur || in_array($cur['status'],['delivered','cancelled'])) continue;
            $upd = mysqli_prepare($con,"UPDATE couriers SET status=? WHERE id=?");
            mysqli_stmt_bind_param($upd,"si",$new_status,$cid);
            mysqli_stmt_execute($upd);
            $loc='Admin Office'; $desc='Bulk update by admin: '.htmlspecialchars($_SESSION['user_name']);
            $ins = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
            mysqli_stmt_bind_param($ins,"isss",$cid,$new_status,$loc,$desc);
            mysqli_stmt_execute($ins);
            $updated++;
        }
        $skipped = count($ids) - $updated;
        $success = "$updated courier(s) updated to '".ucwords(str_replace('_',' ',$new_status))."'.".($skipped>0?" $skipped skipped (already delivered/cancelled).": "");
    } else { $error = "Please select a status."; }
}

$search        = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$allowed_statuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];

$where = "c.otp_verified = 1";
if($search){
    $s = mysqli_real_escape_string($con,$search);
    $where .= " AND (c.tracking_no LIKE '%$s%' OR c.sender_name LIKE '%$s%' OR c.receiver_name LIKE '%$s%' OR c.sender_phone LIKE '%$s%')";
}
if($status_filter && in_array($status_filter,$allowed_statuses))
    $where .= " AND c.status='".mysqli_real_escape_string($con,$status_filter)."'";

$couriers = mysqli_query($con,"SELECT c.*, u.name uname,
    ag.name agent_name, st.name staff_name, db.name delivery_boy_name, vb.name added_by_name, vb.id_role added_by_role
    FROM couriers c
    JOIN users_tbl u ON c.user_id=u.id
    LEFT JOIN users_tbl ag ON c.assigned_agent=ag.id
    LEFT JOIN users_tbl st ON c.assigned_staff=st.id
    LEFT JOIN users_tbl db ON c.assigned_delivery_boy=db.id
    LEFT JOIN users_tbl vb ON c.verified_by=vb.id
    WHERE $where ORDER BY c.created_at DESC");

// Stats
$stats = mysqli_fetch_assoc(mysqli_query($con,"SELECT
    COUNT(*) total,
    SUM(status='pending') pending,
    SUM(status='in_transit') in_transit,
    SUM(status='delivered') delivered,
    SUM(status='cancelled') cancelled
FROM couriers WHERE otp_verified=1"));

// Agents, Staff & Delivery Boys for modal dropdowns
$agents_arr = $staff_arr = $db_arr = [];
$ar  = mysqli_query($con,"SELECT id,name FROM users_tbl WHERE id_role=3 AND is_verified=1 ORDER BY name");
$sr  = mysqli_query($con,"SELECT id,name FROM users_tbl WHERE id_role=4 AND is_verified=1 ORDER BY name");
$dbr = mysqli_query($con,"SELECT id,name FROM users_tbl WHERE id_role=5 AND is_verified=1 ORDER BY name");
while($r=mysqli_fetch_assoc($ar))  $agents_arr[] = $r;
while($r=mysqli_fetch_assoc($sr))  $staff_arr[]  = $r;
while($r=mysqli_fetch_assoc($dbr)) $db_arr[]     = $r;

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'couriers'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>All Couriers - Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.courier-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.courier-card:hover{border-color:var(--accent);}
.courier-card .track-no{font-family:monospace;color:var(--accent);background:rgba(47,129,247,.1);padding:3px 10px;border-radius:4px;font-size:12px;font-weight:700;}
.courier-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.courier-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:10px 0;}
.courier-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.courier-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.courier-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
.assign-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;}
.assign-agent{background:rgba(63,185,80,.12);color:#3fb950;border:1px solid rgba(63,185,80,.25);}
.assign-staff{background:rgba(88,166,255,.12);color:#58a6ff;border:1px solid rgba(88,166,255,.25);}
.assign-none{background:rgba(139,148,158,.1);color:#8b949e;border:1px solid rgba(139,148,158,.2);}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.78);z-index:9999;align-items:center;justify-content:center;padding:16px;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:500px;padding:28px;position:relative;max-height:90vh;overflow-y:auto;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;line-height:1;}
.modal-close:hover{color:#f85149;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-boxes" style="color:var(--accent);margin-right:8px;"></i>All Couriers</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="hide-mobile"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-boxes"></i></div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-hourglass-half"></i></div>
                <div class="stat-value"><?= $stats['pending'] ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fa fa-truck"></i></div>
                <div class="stat-value"><?= $stats['in_transit'] ?></div>
                <div class="stat-label">In Transit</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
                <div class="stat-value"><?= $stats['delivered'] ?></div>
                <div class="stat-label">Delivered</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fa fa-times-circle"></i></div>
                <div class="stat-value"><?= $stats['cancelled'] ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Filter -->
        <div class="ds-card" style="margin-bottom:16px;">
            <div class="ds-card-body" style="padding:14px 18px;">
                <form method="GET" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
                    <div style="flex:1;min-width:200px;">
                        <label class="ds-label">Search</label>
                        <input type="text" name="search" class="ds-form-control" placeholder="Tracking no, sender, receiver, phone..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div style="display:flex;gap:8px;align-items:flex-end;">
                        <button type="submit" class="btn-ds-primary btn-ds-sm"><i class="fa fa-search"></i> Filter</button>
                        <a href="couriers.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-times"></i> Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <form method="POST" id="bulkForm">

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--accent);margin-right:8px;"></i>Couriers List</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($couriers)>0): $i=1; while($row=mysqli_fetch_assoc($couriers)): ?>
                <div class="courier-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div>
                                <span class="track-no"><?= htmlspecialchars($row['tracking_no']) ?></span>
                                <div class="meta"><i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($row['created_at'])) ?> &bull; <i class="fa fa-user mr-1"></i><?= htmlspecialchars($row['uname']) ?>
                                <?php if($row['added_by_name'] && $row['added_by_role'] != 2): ?>
                                    &bull; <span style="background:<?= $row['added_by_role']==1?'rgba(248,81,73,.15)':($row['added_by_role']==3?'rgba(63,185,80,.15)':'rgba(210,153,34,.15)') ?>;color:<?= $row['added_by_role']==1?'#f85149':($row['added_by_role']==3?'#3fb950':'#d29922') ?>;padding:1px 7px;border-radius:10px;font-size:10px;font-weight:600;">
                                    <i class="fa fa-<?= $row['added_by_role']==1?'shield-alt':($row['added_by_role']==3?'user-tie':'id-badge') ?> mr-1"></i><?= htmlspecialchars($row['added_by_name']) ?></span>
                                <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <span class="badge-dark-<?= $sbadge[$row['status']] ?>"><?= ucwords(str_replace('_',' ',$row['status'])) ?></span>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Sender</div>
                            <div class="val"><?= htmlspecialchars($row['sender_name']) ?></div>
                            <div class="meta"><?= htmlspecialchars($row['sender_city']??'') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Receiver</div>
                            <div class="val"><?= htmlspecialchars($row['receiver_name']) ?></div>
                            <div class="meta"><?= htmlspecialchars($row['receiver_city']??'') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Service</div>
                            <div class="val"><?= ucfirst($row['service_type']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Amount</div>
                            <div class="val" style="color:var(--success);font-weight:700;">Rs. <?= number_format($row['amount'],0) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Payment</div>
                            <div class="val">
                                <?php
                                $pm = $row['payment_method'] ?? 'cash';
                                $pm_badge = ['cod'=>'warning','online'=>'info','cash'=>'muted'];
                                $pm_label = ['cod'=>'COD','online'=>'Online','cash'=>'Cash'];
                                ?>
                                <span class="badge-dark-<?= $pm_badge[$pm]??'muted' ?>"><?= $pm_label[$pm]??ucfirst($pm) ?></span>
                                <?php if($pm==='online' && !empty($row['online_ref'])): ?>
                                <div style="font-size:10px;color:var(--text-muted);margin-top:2px;">Ref: <?= htmlspecialchars($row['online_ref']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Agent</div>
                            <div class="val">
                                <?php if($row['agent_name']): ?>
                                <span class="assign-badge assign-agent"><i class="fa fa-user-tie"></i><?= htmlspecialchars($row['agent_name']) ?></span>
                                <?php else: ?>
                                <span class="assign-badge assign-none">No Agent</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Staff</div>
                            <div class="val">
                                <?php if($row['staff_name']): ?>
                                <span class="assign-badge assign-staff"><i class="fa fa-user"></i><?= htmlspecialchars($row['staff_name']) ?></span>
                                <?php else: ?>
                                <span class="assign-badge assign-none">No Staff</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Delivery Boy</div>
                            <div class="val">
                                <?php if(!empty($row['delivery_boy_name'])): ?>
                                <span class="assign-badge" style="background:rgba(255,166,87,.12);color:#ffa657;border:1px solid rgba(255,166,87,.25);"><i class="fa fa-motorcycle"></i><?= htmlspecialchars($row['delivery_boy_name']) ?></span>
                                <?php else: ?>
                                <span class="assign-badge assign-none">No D-Boy</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button type="button" onclick="openAssign(<?= $row['id'] ?>,'<?= htmlspecialchars(addslashes($row['tracking_no'])) ?>',<?= (int)$row['assigned_agent'] ?>,<?= (int)$row['assigned_staff'] ?>,<?= (int)($row['assigned_delivery_boy']??0) ?>)" class="btn-ds-primary btn-ds-sm"><i class="fa fa-user-plus"></i> Assign</button>
                            <?php if(!in_array($row['status'],['delivered','cancelled'])): ?>
                            <button type="button" onclick="openStatus(<?= $row['id'] ?>,'<?= htmlspecialchars(addslashes($row['tracking_no'])) ?>','<?= $row['status'] ?>')" class="btn-ds-outline btn-ds-sm" style="color:var(--warning);border-color:var(--warning);"><i class="fa fa-sync-alt"></i> Status</button>
                            <?php endif; ?>
                            <a href="edit_courier.php?id=<?= $row['id'] ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-edit"></i> Edit</a>
                            <a href="invoice.php?id=<?= $row['id'] ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-file-invoice"></i> Invoice</a>
                            <a href="courier_label.php?id=<?= $row['id'] ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-tag"></i> Label</a>
                        </div>
                        <span class="badge-dark-muted" style="font-size:10px;"><?= ucfirst($row['service_type']) ?></span>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-box-open" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No couriers found.
                </div>
            <?php endif; ?>
            </div>
        </div>
        </form>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Assign Modal -->
<div class="modal-overlay" id="assignModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeAssign()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:4px;"><i class="fa fa-user-plus" style="color:var(--accent);margin-right:8px;"></i>Assign Courier</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Tracking: <strong style="color:var(--accent);" id="assignTracking"></strong></p>

        <form method="POST" id="assignForm">
            <input type="hidden" name="courier_id" id="assignCid">

            <div class="ds-form-group">
                <label class="ds-label"><i class="fa fa-user-tie" style="color:#3fb950;margin-right:6px;"></i>Assign Agent</label>
                <select name="agent_id" id="assignAgent" class="ds-form-control">
                    <option value="0">-- Unassigned --</option>
                    <?php foreach($agents_arr as $ag): ?>
                    <option value="<?= $ag['id'] ?>"><?= htmlspecialchars($ag['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if(empty($agents_arr)): ?>
                <small style="color:#d29922;font-size:11px;"><i class="fa fa-exclamation-triangle mr-1"></i>No verified agents available.</small>
                <?php endif; ?>
            </div>

            <div class="ds-form-group">
                <label class="ds-label"><i class="fa fa-user" style="color:#58a6ff;margin-right:6px;"></i>Assign Staff</label>
                <select name="staff_id" id="assignStaff" class="ds-form-control">
                    <option value="0">-- Unassigned --</option>
                    <?php foreach($staff_arr as $st): ?>
                    <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if(empty($staff_arr)): ?>
                <small style="color:#d29922;font-size:11px;"><i class="fa fa-exclamation-triangle mr-1"></i>No verified staff available.</small>
                <?php endif; ?>
            </div>

            <div class="ds-form-group" style="margin-bottom:24px;">
                <label class="ds-label"><i class="fa fa-motorcycle" style="color:#ffa657;margin-right:6px;"></i>Assign Delivery Boy</label>
                <select name="delivery_boy_id" id="assignDB" class="ds-form-control">
                    <option value="0">-- Unassigned --</option>
                    <?php foreach($db_arr as $db): ?>
                    <option value="<?= $db['id'] ?>"><?= htmlspecialchars($db['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if(empty($db_arr)): ?>
                <small style="color:#d29922;font-size:11px;"><i class="fa fa-exclamation-triangle mr-1"></i>No delivery boys available. Add one from Add User.</small>
                <?php endif; ?>
            </div>

            <div style="display:flex;gap:10px;">
                <button type="submit" name="quick_assign" class="btn-ds-primary"><i class="fa fa-save"></i> Save Assignment</button>
                <button type="button" onclick="closeAssign()" class="btn-ds-outline"><i class="fa fa-times"></i> Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal-box" style="max-width:460px;">
        <button class="modal-close" onclick="closeStatus()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:6px;"><i class="fa fa-sync-alt" style="color:var(--warning);margin-right:8px;"></i>Update Status</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Tracking: <strong style="color:var(--accent);" id="statusTracking"></strong></p>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="courier_id" id="statusCid">
            <div class="ds-form-group">
                <label class="ds-label">New Status *</label>
                <select name="new_status" id="statusSelect" class="ds-form-control" required onchange="toggleDeliveryProof(this)"></select>
            </div>
            <div class="ds-form-group" id="deliveryProofDiv" style="display:none;">
                <label class="ds-label">Delivery Proof <small style="color:#8b949e;">(Photo/PDF, max 3MB)</small></label>
                <input type="file" name="delivery_proof" id="deliveryProofInput" class="ds-form-control" accept=".jpg,.jpeg,.png,.pdf">
                <small style="color:#8b949e;font-size:11px;margin-top:4px;display:block;"><i class="fa fa-info-circle mr-1"></i>Upload photo of delivered parcel or signature</small>
            </div>
            <div class="ds-form-group">
                <label class="ds-label">Location</label>
                <input type="text" name="location" class="ds-form-control" placeholder="e.g. Karachi Hub">
            </div>
            <div class="ds-form-group" style="margin-bottom:20px;">
                <label class="ds-label">Description</label>
                <textarea name="description" class="ds-form-control" rows="2" placeholder="Optional notes..."></textarea>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="update_status" class="btn-ds-primary"><i class="fa fa-save"></i> Update</button>
                <button type="button" onclick="closeStatus()" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
const allStatuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
const statusLabels = {pending:'Pending',picked_up:'Picked Up',in_transit:'In Transit',out_for_delivery:'Out for Delivery',delivered:'Delivered',cancelled:'Cancelled'};

function openStatus(cid, tracking, currentStatus){
    document.getElementById('statusCid').value = cid;
    document.getElementById('statusTracking').textContent = tracking;
    var sel = document.getElementById('statusSelect');
    sel.innerHTML = '';
    var curIdx = allStatuses.indexOf(currentStatus);
    allStatuses.forEach(function(s, idx){
        if(idx < curIdx && s !== 'cancelled') return;
        var opt = document.createElement('option');
        opt.value = s; opt.textContent = statusLabels[s];
        if(s === currentStatus) opt.selected = true;
        sel.appendChild(opt);
    });
    // Show/hide proof based on current selection
    toggleDeliveryProof(sel);
    document.getElementById('statusModal').classList.add('open');
}
function closeStatus(){ document.getElementById('statusModal').classList.remove('open'); }
function toggleDeliveryProof(sel){
    var div = document.getElementById('deliveryProofDiv');
    var inp = document.getElementById('deliveryProofInput');
    if(sel.value === 'delivered'){
        div.style.display = 'block';
    } else {
        div.style.display = 'none';
        if(inp) inp.value = '';
    }
}
document.getElementById('statusModal').addEventListener('click',function(e){ if(e.target===this) closeStatus(); });

function openAssign(cid, tracking, agentId, staffId, dbId){
    document.getElementById('assignCid').value    = cid;
    document.getElementById('assignTracking').textContent = tracking;
    document.getElementById('assignAgent').value  = agentId || 0;
    document.getElementById('assignStaff').value  = staffId || 0;
    document.getElementById('assignDB').value     = dbId || 0;
    document.getElementById('assignModal').classList.add('open');
}
function closeAssign(){
    document.getElementById('assignModal').classList.remove('open');
}
document.getElementById('assignModal').addEventListener('click', function(e){
    if(e.target === this) closeAssign();
});

</script>
</body>
</html>
