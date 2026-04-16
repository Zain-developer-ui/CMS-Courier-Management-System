<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 4){ header("location: ../login.php"); exit; }

$me = $_SESSION['user_id'];
$success = $error = '';

// Verify booking
if(isset($_GET['verify_booking']) && is_numeric($_GET['verify_booking'])){
    $vid = (int)$_GET['verify_booking'];
    $vstmt = mysqli_prepare($con, "UPDATE couriers SET booking_verified=1, verified_by=?, booking_verified_at=NOW() WHERE id=?");
    mysqli_stmt_bind_param($vstmt, "ii", $me, $vid);
    mysqli_stmt_execute($vstmt);
    $loc="FASTER Office"; $desc="Booking verified by staff: ".htmlspecialchars($_SESSION['user_name']);
    $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,'pending',?,?)");
    mysqli_stmt_bind_param($h,"iss",$vid,$loc,$desc);
    mysqli_stmt_execute($h);
    $success = "Booking verified successfully.";
}

// Update status
if(isset($_POST['update_status'])){
    $cid        = (int)$_POST['courier_id'];
    $allowed    = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
    $new_status = in_array($_POST['new_status'], $allowed) ? $_POST['new_status'] : '';
    $location   = trim($_POST['location']);
    $desc       = trim($_POST['description']);
    if(!$new_status || empty($location)){
        $error = "Status and location are required.";
    } else {
        $cur = mysqli_fetch_assoc(mysqli_query($con,"SELECT status,user_id,tracking_no FROM couriers WHERE id=$cid"));
        if(in_array($cur['status'], ['delivered','cancelled'])){
            $error = "Cannot update — courier is already '{$cur['status']}'.";
        } else {
            $upd = mysqli_prepare($con,"UPDATE couriers SET status=? WHERE id=?");
            mysqli_stmt_bind_param($upd,"si",$new_status,$cid);
            mysqli_stmt_execute($upd);
            $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
            mysqli_stmt_bind_param($h,"isss",$cid,$new_status,$location,$desc);
            mysqli_stmt_execute($h);
            $ntitle = "Courier Status Updated";
            $nmsg   = "Your courier {$cur['tracking_no']} is now: ".ucwords(str_replace('_',' ',$new_status));
            $nstmt  = mysqli_prepare($con,"INSERT INTO user_notifications(user_id,title,message) VALUES(?,?,?)");
            mysqli_stmt_bind_param($nstmt,"iss",$cur['user_id'],$ntitle,$nmsg);
            mysqli_stmt_execute($nstmt);
            // Send email notification
            include_once '../includes/mail_config.php';
            include_once '../includes/notifications.php';
            sendStatusUpdate($con, $cid, $new_status, $location);
            $success = "Status updated to '".ucwords(str_replace('_',' ',$new_status))."'.";
        }
    }
}

mysqli_query($con, "ALTER TABLE couriers ADD COLUMN IF NOT EXISTS assigned_staff INT DEFAULT NULL");

$sf = isset($_GET['status']) ? mysqli_real_escape_string($con,$_GET['status']) : '';
$sq = isset($_GET['q'])      ? mysqli_real_escape_string($con,$_GET['q'])      : '';

$where = "(c.assigned_staff = $me OR c.verified_by = $me)";
if($sf) $where .= " AND c.status='$sf'";
if($sq) $where .= " AND (c.tracking_no LIKE '%$sq%' OR c.sender_name LIKE '%$sq%' OR c.receiver_name LIKE '%$sq%')";

$couriers = mysqli_query($con,"SELECT c.*,u.name uname FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE $where ORDER BY c.booking_verified ASC, c.created_at DESC");

$stats = mysqli_fetch_assoc(mysqli_query($con,"SELECT
    COUNT(*) total,
    SUM(status='pending') pending,
    SUM(status='in_transit') in_transit,
    SUM(status='delivered') delivered,
    SUM(booking_verified=0 OR booking_verified IS NULL) unverified
FROM couriers WHERE assigned_staff=$me OR verified_by=$me"));

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'couriers'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Couriers - Staff</title>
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
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:460px;padding:28px;position:relative;max-height:90vh;overflow-y:auto;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
.modal-close:hover{color:#f85149;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-boxes" style="color:var(--warning);margin-right:8px;"></i>Manage Couriers</p>
        <div class="topbar-right">
            <a href="add_courier.php" class="btn-ds-primary btn-ds-sm"><i class="fa fa-plus"></i> Add New</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-boxes"></i></div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Couriers</div>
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
        </div>

        <?php if($stats['unverified'] > 0): ?>
        <div style="background:rgba(210,153,34,.1);border:1px solid rgba(210,153,34,.3);border-radius:10px;padding:12px 18px;margin-bottom:16px;display:flex;align-items:center;gap:10px;">
            <i class="fa fa-exclamation-triangle" style="color:#d29922;"></i>
            <span style="color:#d29922;font-size:13px;font-weight:600;"><?= $stats['unverified'] ?> booking(s) pending verification</span>
        </div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-body" style="padding:14px 20px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div>
                        <label class="ds-label">Search</label>
                        <input type="text" name="q" class="ds-form-control" placeholder="Tracking, sender, receiver..." value="<?= htmlspecialchars($sq) ?>" style="width:240px;">
                    </div>
                    <div>
                        <label class="ds-label">Status</label>
                        <select name="status" class="ds-form-control" style="width:180px;">
                            <option value="">All</option>
                            <?php foreach(['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $sf==$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-ds-primary"><i class="fa fa-search"></i> Filter</button>
                    <a href="couriers.php" class="btn-ds-outline">Reset</a>
                </form>
            </div>
        </div>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--accent);margin-right:8px;"></i>All Couriers</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($couriers)>0): while($r=mysqli_fetch_assoc($couriers)): ?>
                <div class="courier-card" style="<?= (!$r['booking_verified'])?'border-left:3px solid #d29922;':'' ?>">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div>
                            <span class="track-no"><?= htmlspecialchars($r['tracking_no']) ?></span>
                            <div class="meta"><i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($r['created_at'])) ?> &bull; <i class="fa fa-user mr-1"></i><?= htmlspecialchars($r['uname']) ?></div>
                        </div>
                        <span class="badge-dark-<?= $sbadge[$r['status']] ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Sender</div>
                            <div class="val"><?= htmlspecialchars($r['sender_name']) ?></div>
                            <div class="meta"><?= htmlspecialchars($r['sender_city']??'') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Receiver</div>
                            <div class="val"><?= htmlspecialchars($r['receiver_name']) ?></div>
                            <div class="meta"><?= htmlspecialchars($r['receiver_city']??'') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Service</div>
                            <div class="val"><?= ucfirst($r['service_type']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Amount</div>
                            <div class="val" style="color:var(--success);font-weight:700;">Rs. <?= number_format($r['amount'],0) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Payment</div>
                            <div class="val">
                                <?php $pm=$r['payment_method']??'cash'; ?>
                                <?php if($pm==='cod'): ?><span style="color:var(--warning);font-size:12px;"><i class="fa fa-money-bill-wave mr-1"></i>COD</span>
                                <?php elseif($pm==='online'): ?><span style="color:var(--accent);font-size:12px;"><i class="fa fa-credit-card mr-1"></i>Online<?= !empty($r['online_ref'])?' <small style="color:var(--text-muted);">('.htmlspecialchars($r['online_ref']).')</small>':'' ?></span>
                                <?php else: ?><span style="color:var(--text-muted);font-size:12px;"><i class="fa fa-building mr-1"></i>Cash</span><?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Booking</div>
                            <div class="val">
                                <?php if($r['booking_verified']): ?>
                                <span style="color:var(--success);"><i class="fa fa-check"></i> Verified</span>
                                <?php else: ?>
                                <span style="color:var(--warning);"><i class="fa fa-clock"></i> Pending</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <?php if(!$r['booking_verified']): ?>
                            <a href="couriers.php?verify_booking=<?= $r['id'] ?><?= $sf?'&status='.$sf:'' ?><?= $sq?'&q='.urlencode($sq):'' ?>" class="btn-ds-primary btn-ds-sm" style="background:#d29922;border-color:#d29922;" onclick="return confirm('Verify this booking?')"><i class="fa fa-check"></i> Verify</a>
                            <?php endif; ?>
                            <?php if(!in_array($r['status'],['delivered','cancelled'])): ?>
                            <button onclick="openStatus(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['tracking_no'])) ?>','<?= $r['status'] ?>')" class="btn-ds-outline btn-ds-sm" style="color:var(--warning);border-color:var(--warning);"><i class="fa fa-sync-alt"></i> Status</button>
                            <?php endif; ?>
                            <a href="../tracking.php?no=<?= urlencode($r['tracking_no']) ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-search-location"></i> Track</a>
                        </div>
                        <span class="badge-dark-muted" style="font-size:10px;"><?= ucfirst($r['parcel_type']??'general') ?></span>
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
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="statusModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:6px;"><i class="fa fa-sync-alt" style="color:var(--warning);margin-right:8px;"></i>Update Status</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Tracking: <strong style="color:var(--accent);" id="statusTracking"></strong></p>
        <form method="POST">
            <input type="hidden" name="courier_id" id="statusCid">
            <div class="ds-form-group">
                <label class="ds-label">New Status *</label>
                <select name="new_status" id="statusSelect" class="ds-form-control" required></select>
            </div>
            <div class="ds-form-group">
                <label class="ds-label">Location *</label>
                <input type="text" name="location" class="ds-form-control" placeholder="e.g. Karachi Hub" required>
            </div>
            <div class="ds-form-group" style="margin-bottom:20px;">
                <label class="ds-label">Description</label>
                <textarea name="description" class="ds-form-control" rows="2" placeholder="Optional details..."></textarea>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="update_status" class="btn-ds-primary"><i class="fa fa-save"></i> Update</button>
                <button type="button" onclick="closeModal()" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
const allStatuses = ['pending','picked_up','in_transit','out_for_delivery','delivered','cancelled'];
const statusLabels = {pending:'Pending',picked_up:'Picked Up',in_transit:'In Transit',out_for_delivery:'Out for Delivery',delivered:'Delivered',cancelled:'Cancelled'};

function closeModal(){ document.getElementById('statusModal').classList.remove('open'); }
document.getElementById('statusModal').addEventListener('click',function(e){ if(e.target===this) closeModal(); });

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
    document.getElementById('statusModal').classList.add('open');
}
</script>
</body>
</html>
