<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

// ALTER TABLE lines removed - columns already exist in schema

$success = $error = '';
$me = $_SESSION['user_id'];

// Verify booking
if(isset($_GET['verify']) && is_numeric($_GET['verify'])){
    $cid = (int)$_GET['verify'];
    $vstmt = mysqli_prepare($con, "UPDATE couriers SET booking_verified=1, verified_by=?, booking_verified_at=NOW(), rejection_reason=NULL WHERE id=?");
    mysqli_stmt_bind_param($vstmt, "ii", $me, $cid);
    mysqli_stmt_execute($vstmt);
    $st='pending'; $loc='FASTER Office'; $desc='Booking verified by: '.htmlspecialchars($_SESSION['user_name']);
    $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($h,"isss",$cid,$st,$loc,$desc);
    mysqli_stmt_execute($h);
    $success = "Booking verified successfully.";
}

// Reject booking
if(isset($_POST['reject_booking'])){
    $cid    = (int)$_POST['reject_id'];
    $reason = trim($_POST['reason']);
    $rstmt  = mysqli_prepare($con, "UPDATE couriers SET booking_verified=0, rejection_reason=?, status='cancelled' WHERE id=?");
    mysqli_stmt_bind_param($rstmt, "si", $reason, $cid);
    mysqli_stmt_execute($rstmt);
    $st='cancelled'; $loc='FASTER Office'; $desc='Booking rejected: '.$reason;
    $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,?,?,?)");
    mysqli_stmt_bind_param($h,"isss",$cid,$st,$loc,$desc);
    mysqli_stmt_execute($h);
    $success = "Booking rejected.";
}

// Filter - sirf USER (role=2) ke OTP-verified bookings dikhao
mysqli_query($con, "ALTER TABLE couriers ADD COLUMN IF NOT EXISTS otp_verified TINYINT(1) DEFAULT 0");
$filter = isset($_GET['f']) ? $_GET['f'] : 'pending';
$where  = "u.id_role = 2 AND c.otp_verified = 1"; // ONLY otp-verified user bookings
if($filter === 'pending')  $where .= " AND (c.booking_verified=0 OR c.booking_verified IS NULL) AND c.status != 'cancelled'";
if($filter === 'verified') $where .= " AND c.booking_verified=1";
if($filter === 'rejected') $where .= " AND c.status='cancelled' AND c.rejection_reason IS NOT NULL AND c.rejection_reason != ''";

$couriers = mysqli_query($con, "SELECT c.*, u.name as booked_by, u.email as booked_email FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE $where ORDER BY c.created_at DESC");

$cv_counts = mysqli_fetch_assoc(mysqli_query($con, "SELECT
    SUM(u.id_role=2 AND c.otp_verified=1 AND (c.booking_verified=0 OR c.booking_verified IS NULL) AND c.status!='cancelled') as pending,
    SUM(u.id_role=2 AND c.otp_verified=1 AND c.booking_verified=1) as verified,
    SUM(u.id_role=2 AND c.otp_verified=1 AND c.status='cancelled' AND c.rejection_reason IS NOT NULL AND c.rejection_reason!='') as rejected
FROM couriers c JOIN users_tbl u ON c.user_id=u.id"));
$pending_count = $cv_counts['pending']; $verified_count = $cv_counts['verified']; $rejected_count = $cv_counts['rejected'];

$sbadge=['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'courier_verify'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Courier Verification - FASTER</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:640px;max-height:90vh;overflow-y:auto;padding:28px;position:relative;}
.modal-close{position:absolute;top:16px;right:16px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
.modal-close:hover{color:#f85149;}
.drow{display:flex;gap:12px;margin-bottom:10px;}
.dlabel{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8b949e;min-width:120px;padding-top:2px;}
.dval{font-size:13px;color:#e6edf3;flex:1;}
.section-title{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#8b949e;margin:16px 0 10px;padding-bottom:6px;border-bottom:1px solid #30363d;}
.courier-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.courier-card:hover{border-color:var(--accent);}
.courier-card .track-no{font-family:monospace;color:var(--accent);background:rgba(47,129,247,.1);padding:3px 10px;border-radius:4px;font-size:12px;font-weight:700;}
.courier-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.courier-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:10px 0;}
.courier-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.courier-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.courier-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-clipboard-check" style="color:var(--accent);margin-right:8px;"></i>Courier Verification</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-hourglass-half"></i></div>
                <div class="stat-value"><?= $pending_count ?></div>
                <div class="stat-label">Pending Verification</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-clipboard-check"></i></div>
                <div class="stat-value"><?= $verified_count ?></div>
                <div class="stat-label">Verified Bookings</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fa fa-times-circle"></i></div>
                <div class="stat-value"><?= $rejected_count ?></div>
                <div class="stat-label">Rejected Bookings</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="courier_verification.php?f=pending" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='pending'?'border-color:var(--warning);color:var(--warning);':'' ?>">
                <i class="fa fa-clock"></i> Pending
                <?php if($pending_count>0): ?><span style="background:var(--warning);color:#000;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $pending_count ?></span><?php endif; ?>
            </a>
            <a href="courier_verification.php?f=verified" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='verified'?'border-color:var(--success);color:var(--success);':'' ?>"><i class="fa fa-check-circle"></i> Verified (<?= $verified_count ?>)</a>
            <a href="courier_verification.php?f=rejected" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='rejected'?'border-color:var(--danger);color:var(--danger);':'' ?>"><i class="fa fa-times-circle"></i> Rejected (<?= $rejected_count ?>)</a>
            <a href="courier_verification.php?f=all" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='all'?'border-color:var(--accent);color:var(--accent);':'' ?>"><i class="fa fa-list"></i> All</a>
        </div>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-boxes" style="color:var(--accent);margin-right:8px;"></i>Courier Bookings</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($couriers)>0): while($r=mysqli_fetch_assoc($couriers)): ?>
                <div class="courier-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div>
                            <span class="track-no"><?= htmlspecialchars($r['tracking_no']) ?></span>
                            <div class="meta"><i class="fa fa-user mr-1"></i><?= htmlspecialchars($r['booked_by']) ?> &bull; <i class="fa fa-envelope mr-1"></i><?= htmlspecialchars($r['booked_email']) ?> &bull; <i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                        </div>
                        <?php if($r['booking_verified']): ?>
                            <span class="badge-dark-success"><i class="fa fa-check-circle mr-1"></i>Verified</span>
                        <?php elseif($r['status']==='cancelled' && $r['rejection_reason']): ?>
                            <span class="badge-dark-danger"><i class="fa fa-times-circle mr-1"></i>Rejected</span>
                        <?php else: ?>
                            <span class="badge-dark-warning"><i class="fa fa-clock mr-1"></i>Pending</span>
                        <?php endif; ?>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Sender</div>
                            <div class="val"><?= htmlspecialchars($r['sender_name']) ?></div>
                            <div class="meta" style="font-family:monospace;"><?= $r['sender_cnic'] ? htmlspecialchars($r['sender_cnic']) : '<span style="color:#f85149;">No CNIC</span>' ?></div>
                            <div class="meta"><?= htmlspecialchars($r['sender_city'] ?? '') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Receiver</div>
                            <div class="val"><?= htmlspecialchars($r['receiver_name']) ?></div>
                            <div class="meta" style="font-family:monospace;"><?= $r['receiver_cnic'] ? htmlspecialchars($r['receiver_cnic']) : '<span style="color:#f85149;">No CNIC</span>' ?></div>
                            <div class="meta"><?= htmlspecialchars($r['receiver_city'] ?? '') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Parcel</div>
                            <div class="val"><span class="badge-dark-muted"><?= ucfirst($r['parcel_type'] ?? 'general') ?></span></div>
                            <div class="meta"><?= $r['weight'] ?> kg</div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Amount</div>
                            <div class="val" style="color:var(--success);font-weight:700;">Rs. <?= number_format($r['amount'],0) ?></div>
                            <div class="meta"><?= ucfirst($r['payment_method'] ?? 'cash') ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Service</div>
                            <div class="val"><?= ucfirst($r['service_type']) ?></div>
                        </div>
                        <?php if($r['rejection_reason']): ?>
                        <div class="info-item">
                            <div class="lbl">Reject Reason</div>
                            <div class="val" style="color:#f85149;"><?= htmlspecialchars(substr($r['rejection_reason'],0,40)) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <a href="#" onclick="viewCourier(<?= htmlspecialchars(json_encode($r)) ?>)" class="btn-ds-outline btn-ds-sm"><i class="fa fa-eye"></i> View</a>
                            <?php if(!$r['booking_verified'] && $r['status']!='cancelled'): ?>
                            <a href="courier_verification.php?verify=<?= $r['id'] ?>&f=<?= $filter ?>" class="btn-ds-primary btn-ds-sm" onclick="return confirm('Verify this booking?')"><i class="fa fa-check"></i> Verify</a>
                            <button onclick="openReject(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['tracking_no'])) ?>')" class="btn-ds-danger btn-ds-sm"><i class="fa fa-times"></i> Reject</button>
                            <?php endif; ?>
                        </div>
                        <span class="badge-dark-<?= $sbadge[$r['status']] ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-clipboard-check" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No <?= $filter ?> bookings found.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Courier Detail Modal -->
<div class="modal-overlay" id="courierModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('courierModal')"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:20px;"><i class="fa fa-box" style="color:var(--accent);margin-right:8px;"></i>Booking Details</h5>
        <div id="courierModalContent"></div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal-box" style="max-width:480px;">
        <button class="modal-close" onclick="closeModal('rejectModal')"><i class="fa fa-times"></i></button>
        <h5 style="color:#f85149;margin-bottom:16px;"><i class="fa fa-times-circle mr-2"></i>Reject Booking</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:16px;">Tracking: <strong style="color:var(--accent);" id="rejectTracking"></strong></p>
        <form method="POST">
            <input type="hidden" name="reject_id" id="rejectId">
            <div class="ds-form-group">
                <label class="ds-label">Reason for Rejection *</label>
                <select name="reason" class="ds-form-control" id="rejectReasonSelect" onchange="toggleCustom(this)" required>
                    <option value="">-- Select Reason --</option>
                    <option value="Invalid or missing CNIC information">Invalid/missing CNIC</option>
                    <option value="Incomplete sender or receiver information">Incomplete sender/receiver info</option>
                    <option value="Prohibited item type">Prohibited item type</option>
                    <option value="Incorrect weight or dimensions declared">Incorrect weight/dimensions</option>
                    <option value="Duplicate booking detected">Duplicate booking</option>
                    <option value="Suspicious activity detected">Suspicious activity</option>
                    <option value="other">Other (specify)</option>
                </select>
            </div>
            <div class="ds-form-group" id="customDiv" style="display:none;">
                <label class="ds-label">Custom Reason</label>
                <textarea name="custom_reason" id="customReason" class="ds-form-control" rows="2" placeholder="Enter reason..."></textarea>
            </div>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="submit" name="reject_booking" class="btn-ds-danger"><i class="fa fa-times"></i> Confirm Reject</button>
                <button type="button" onclick="closeModal('rejectModal')" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function closeModal(id){ document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(function(m){ m.addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); }); });

function viewCourier(c){
    var bv=c.booking_verified==1
        ?'<span style="background:rgba(63,185,80,.15);color:#3fb950;border:1px solid rgba(63,185,80,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-check-circle"></i> Verified</span>'
        :(c.status==='cancelled'&&c.rejection_reason
            ?'<span style="background:rgba(248,81,73,.15);color:#f85149;border:1px solid rgba(248,81,73,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-times-circle"></i> Rejected</span>'
            :'<span style="background:rgba(210,153,34,.15);color:#d29922;border:1px solid rgba(210,153,34,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-clock"></i> Pending</span>');
    var html='<div style="background:#0f1117;border:1px solid #30363d;border-radius:10px;padding:14px 18px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;">'
        +'<div><div style="font-size:11px;color:#8b949e;margin-bottom:4px;">Tracking Number</div><div style="font-size:18px;font-weight:700;color:var(--accent);letter-spacing:2px;">'+c.tracking_no+'</div></div>'
        +'<div>'+bv+'</div></div>';

    html+='<div class="section-title">Booking Info</div>';
    html+='<div class="drow"><span class="dlabel">Booked By</span><span class="dval">'+c.booked_by+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Service</span><span class="dval">'+c.service_type.charAt(0).toUpperCase()+c.service_type.slice(1)+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Parcel Type</span><span class="dval">'+(c.parcel_type||'General').charAt(0).toUpperCase()+(c.parcel_type||'general').slice(1)+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Weight</span><span class="dval">'+c.weight+' kg</span></div>';
    if(c.dimensions) html+='<div class="drow"><span class="dlabel">Dimensions</span><span class="dval">'+c.dimensions+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Declared Value</span><span class="dval">Rs. '+(parseFloat(c.declared_value||0)).toLocaleString()+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Amount</span><span class="dval" style="color:var(--success);font-weight:600;">Rs. '+parseFloat(c.amount).toLocaleString()+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Payment</span><span class="dval">'+(c.payment_method||'cash').toUpperCase()+'</span></div>';
    if(c.payment_method==='online'){
        if(c.online_bank) html+='<div class="drow"><span class="dlabel">Bank</span><span class="dval">'+c.online_bank+'</span></div>';
        if(c.online_account) html+='<div class="drow"><span class="dlabel">Account/IBAN</span><span class="dval" style="font-family:monospace;">'+c.online_account+'</span></div>';
        if(c.online_ref) html+='<div class="drow"><span class="dlabel">Txn Ref</span><span class="dval" style="color:#3fb950;font-weight:600;">'+c.online_ref+'</span></div>';
    }
    if(c.notes) html+='<div class="drow"><span class="dlabel">Notes</span><span class="dval">'+c.notes+'</span></div>';

    html+='<div class="section-title">Sender</div>';
    html+='<div class="drow"><span class="dlabel">Name</span><span class="dval">'+c.sender_name+'</span></div>';
    html+='<div class="drow"><span class="dlabel">CNIC</span><span class="dval" style="font-family:monospace;">'+(c.sender_cnic||'<span style="color:#f85149;">Not provided</span>')+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Phone</span><span class="dval">'+c.sender_phone+'</span></div>';
    html+='<div class="drow"><span class="dlabel">City</span><span class="dval">'+(c.sender_city||'N/A')+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Address</span><span class="dval">'+c.sender_address+'</span></div>';

    html+='<div class="section-title">Receiver</div>';
    html+='<div class="drow"><span class="dlabel">Name</span><span class="dval">'+c.receiver_name+'</span></div>';
    html+='<div class="drow"><span class="dlabel">CNIC</span><span class="dval" style="font-family:monospace;">'+(c.receiver_cnic||'<span style="color:#f85149;">Not provided</span>')+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Phone</span><span class="dval">'+c.receiver_phone+'</span></div>';
    html+='<div class="drow"><span class="dlabel">City</span><span class="dval">'+(c.receiver_city||'N/A')+'</span></div>';
    html+='<div class="drow"><span class="dlabel">Address</span><span class="dval">'+c.receiver_address+'</span></div>';

    if(c.rejection_reason) html+='<div style="background:rgba(248,81,73,.08);border:1px solid rgba(248,81,73,.2);border-radius:8px;padding:12px 16px;margin-top:16px;"><div style="font-size:11px;color:#f85149;font-weight:600;margin-bottom:4px;">REJECTION REASON</div><div style="color:#e6edf3;font-size:13px;">'+c.rejection_reason+'</div></div>';

    if(c.booking_verified==0 && c.status!=='cancelled'){
        html+='<div style="margin-top:20px;padding-top:16px;border-top:1px solid #30363d;display:flex;gap:10px;">'
            +'<a href="courier_verification.php?verify='+c.id+'" style="background:var(--accent);color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;" onclick="return confirm(\'Verify this booking?\')"><i class="fa fa-check mr-1"></i>Verify Booking</a>'
            +'<button onclick="openReject('+c.id+',\''+c.tracking_no+'\')" style="background:rgba(248,81,73,.15);color:#f85149;border:1px solid rgba(248,81,73,.3);padding:10px 20px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;"><i class="fa fa-times mr-1"></i>Reject</button>'
            +'</div>';
    }
    document.getElementById('courierModalContent').innerHTML=html;
    document.getElementById('courierModal').classList.add('open');
    return false;
}

function openReject(id, tracking){
    document.getElementById('rejectId').value=id;
    document.getElementById('rejectTracking').textContent=tracking;
    document.getElementById('rejectReasonSelect').value='';
    document.getElementById('customDiv').style.display='none';
    closeModal('courierModal');
    document.getElementById('rejectModal').classList.add('open');
}

function toggleCustom(sel){
    document.getElementById('customDiv').style.display=sel.value==='other'?'block':'none';
}

document.querySelector('#rejectModal form').addEventListener('submit',function(e){
    var sel=document.getElementById('rejectReasonSelect');
    if(sel.value==='other'){
        var custom=document.getElementById('customReason').value.trim();
        if(!custom){ e.preventDefault(); alert('Please enter a reason.'); return; }
        sel.value=custom;
    }
    if(!sel.value){ e.preventDefault(); alert('Please select a reason.'); }
});
</script>
</body>
</html>
