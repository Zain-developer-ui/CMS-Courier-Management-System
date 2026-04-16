<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 3){ header("location: ../login.php"); exit; }

$me = $_SESSION['user_id'];
$success = $error = '';

// Assign staff
if(isset($_POST['assign_staff'])){
    $cid      = (int)$_POST['courier_id'];
    $staff_id = (int)$_POST['staff_id'];
    $check = mysqli_fetch_assoc(mysqli_query($con,"SELECT id FROM couriers WHERE id=$cid AND assigned_agent=$me"));
    if($check){
        $upd = mysqli_prepare($con,"UPDATE couriers SET assigned_staff=? WHERE id=?");
        mysqli_stmt_bind_param($upd,"ii",$staff_id,$cid);
        mysqli_stmt_execute($upd);
        $success = $staff_id ? "Staff assigned successfully." : "Staff unassigned.";
    } else {
        $error = "You can only assign staff to your own couriers.";
    }
}

$sf = isset($_GET['status']) ? mysqli_real_escape_string($con,$_GET['status']) : '';
$sq = isset($_GET['q'])      ? mysqli_real_escape_string($con,$_GET['q'])      : '';

$where = "c.assigned_agent = $me";
if($sf) $where .= " AND c.status='$sf'";
if($sq) $where .= " AND (c.tracking_no LIKE '%$sq%' OR c.sender_name LIKE '%$sq%' OR c.receiver_name LIKE '%$sq%')";

$couriers = mysqli_query($con,"SELECT c.*, st.name staff_name FROM couriers c
    LEFT JOIN users_tbl st ON c.assigned_staff=st.id
    WHERE $where ORDER BY c.created_at DESC");

$stats = mysqli_fetch_assoc(mysqli_query($con,"SELECT
    COUNT(*) total,
    SUM(status='pending') pending,
    SUM(status='in_transit') in_transit,
    SUM(status='delivered') delivered
    FROM couriers WHERE assigned_agent=$me"));

$staff_list = mysqli_query($con,"SELECT id,name FROM users_tbl WHERE id_role=4 AND is_verified=1 ORDER BY name");
$staff_arr = [];
while($r=mysqli_fetch_assoc($staff_list)) $staff_arr[] = $r;

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'deliveries'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Deliveries - Agent</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.courier-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.courier-card:hover{border-color:var(--success);}
.courier-card .track-no{font-family:monospace;color:var(--accent);background:rgba(47,129,247,.1);padding:3px 10px;border-radius:4px;font-size:12px;font-weight:700;}
.courier-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.courier-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:10px 0;}
.courier-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.courier-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.courier-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:440px;padding:28px;position:relative;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
.modal-close:hover{color:#f85149;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-truck" style="color:var(--success);margin-right:8px;"></i>My Deliveries</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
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
                <div class="stat-label">Assigned to Me</div>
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

        <!-- Filter -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-body" style="padding:14px 20px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div>
                        <label class="ds-label">Search</label>
                        <input type="text" name="q" class="ds-form-control" placeholder="Tracking, sender, receiver..." value="<?= htmlspecialchars($sq) ?>" style="width:220px;">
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
                    <a href="my_deliveries.php" class="btn-ds-outline">Reset</a>
                </form>
            </div>
        </div>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-truck" style="color:var(--success);margin-right:8px;"></i>Assigned Couriers</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($couriers)>0): while($r=mysqli_fetch_assoc($couriers)): ?>
                <div class="courier-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div>
                            <span class="track-no"><?= htmlspecialchars($r['tracking_no']) ?></span>
                            <div class="meta"><i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($r['created_at'])) ?></div>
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
                            <div class="lbl">Staff</div>
                            <div class="val">
                                <?php if($r['staff_name']): ?>
                                <span style="color:#58a6ff;"><i class="fa fa-user mr-1"></i><?= htmlspecialchars($r['staff_name']) ?></span>
                                <?php else: ?>
                                <span style="color:#8b949e;">— Unassigned</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button onclick="openAssignStaff(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['tracking_no'])) ?>',<?= (int)$r['assigned_staff'] ?>)" class="btn-ds-outline btn-ds-sm"><i class="fa fa-user-plus"></i> Assign Staff</button>
                            <a href="update_status.php?id=<?= $r['id'] ?>" class="btn-ds-primary btn-ds-sm"><i class="fa fa-sync-alt"></i> Update Status</a>
                            <a href="../tracking.php?no=<?= urlencode($r['tracking_no']) ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-search-location"></i> Track</a>
                        </div>
                        <span class="badge-dark-muted" style="font-size:10px;"><?= ucfirst($r['parcel_type']??'general') ?></span>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-truck" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No couriers assigned to you yet.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Assign Staff Modal -->
<div class="modal-overlay" id="staffModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:6px;"><i class="fa fa-user-plus" style="color:var(--accent);margin-right:8px;"></i>Assign Staff</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Tracking: <strong style="color:var(--accent);" id="staffTracking"></strong></p>
        <form method="POST">
            <input type="hidden" name="courier_id" id="staffCid">
            <div class="ds-form-group" style="margin-bottom:20px;">
                <label class="ds-label">Select Staff Member</label>
                <select name="staff_id" id="staffSelect" class="ds-form-control">
                    <option value="0">-- Unassigned --</option>
                    <?php foreach($staff_arr as $st): ?>
                    <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="assign_staff" class="btn-ds-primary"><i class="fa fa-save"></i> Save</button>
                <button type="button" onclick="closeModal()" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAssignStaff(cid, tracking, staffId){
    document.getElementById('staffCid').value = cid;
    document.getElementById('staffTracking').textContent = tracking;
    document.getElementById('staffSelect').value = staffId || 0;
    document.getElementById('staffModal').classList.add('open');
}
function closeModal(){ document.getElementById('staffModal').classList.remove('open'); }
document.getElementById('staffModal').addEventListener('click',function(e){ if(e.target===this) closeModal(); });
</script>
</body>
</html>
