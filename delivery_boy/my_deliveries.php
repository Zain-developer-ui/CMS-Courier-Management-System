<?php
session_start();
include('../config.php');
include('../includes/delivery_time.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 5) { header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

// Status update by delivery boy
if (isset($_POST['update_status'])) {
    $cid    = (int)$_POST['courier_id'];
    $status = $_POST['new_status'];
    $loc    = mysqli_real_escape_string($con, trim($_POST['location']));
    $allowed = ['out_for_delivery', 'delivered', 'cancelled'];

    $c = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM couriers WHERE id=$cid AND assigned_delivery_boy=$uid"));
    if (!$c) {
        $error = "Courier not found or not assigned to you.";
    } elseif (in_array($c['status'], ['delivered', 'cancelled'])) {
        $error = "Courier already {$c['status']}.";
    } elseif (!in_array($status, $allowed)) {
        $error = "Invalid status.";
    } else {
        // Handle delivery proof
        $proof_col = '';
        if ($status === 'delivered' && isset($_FILES['proof']) && $_FILES['proof']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['proof']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png']) && $_FILES['proof']['size'] <= 5 * 1024 * 1024) {
                $proof_name = 'delivery_' . $cid . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['proof']['tmp_name'], '../uploads/proofs/' . $proof_name);
                $proof_col = $proof_name;
            }
        }

        if ($proof_col) {
            mysqli_query($con, "UPDATE couriers SET status='$status', delivery_proof='$proof_col' WHERE id=$cid");
        } else {
            mysqli_query($con, "UPDATE couriers SET status='$status' WHERE id=$cid");
        }

        $desc = "Updated by delivery boy: " . htmlspecialchars($_SESSION['user_name']);
        mysqli_query($con, "INSERT INTO tracking_history(courier_id,status,location,description) VALUES($cid,'$status','$loc','$desc')");

        // Auto-record payment on delivery based on payment method
        if ($status === 'delivered' && !$c['cod_collected']) {
            if ($c['payment_method'] === 'cod') {
                // COD: physical cash collected from receiver
                mysqli_query($con, "UPDATE couriers SET cod_collected=1 WHERE id=$cid");
                mysqli_query($con, "INSERT INTO cash_collections(courier_id,delivery_boy_id,amount,notes) VALUES($cid,$uid,{$c['amount']},'COD - cash collected on delivery')");
            } else {
                // cash/online: already paid, just mark collected, no cash entry
                mysqli_query($con, "UPDATE couriers SET cod_collected=1 WHERE id=$cid");
            }
        }

        include_once '../includes/mail_config.php';
        include_once '../includes/notifications.php';
        sendStatusUpdate($con, $cid, $status, $loc);

        $success = "Status updated to '" . ucwords(str_replace('_', ' ', $status)) . "' successfully!";
    }
}

$sf = isset($_GET['status']) ? mysqli_real_escape_string($con, $_GET['status']) : '';
$sq = isset($_GET['q'])      ? mysqli_real_escape_string($con, $_GET['q'])      : '';
$where = "assigned_delivery_boy=$uid AND status='out_for_delivery'";
if ($sf) $where = "assigned_delivery_boy=$uid AND status='$sf'";
if ($sq) $where .= " AND (tracking_no LIKE '%$sq%' OR receiver_name LIKE '%$sq%')";

$couriers = mysqli_query($con, "SELECT * FROM couriers WHERE $where ORDER BY FIELD(status,'out_for_delivery','in_transit','pending','delivered','cancelled'), created_at DESC");

$sbadge = ['pending' => 'warning', 'picked_up' => 'info', 'in_transit' => 'primary', 'out_for_delivery' => 'purple', 'delivered' => 'success', 'cancelled' => 'danger'];
$active_page = 'deliveries'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Deliveries - FASTER</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.courier-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.courier-card:hover{border-color:var(--orange);}
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:460px;padding:28px;position:relative;max-height:90vh;overflow-y:auto;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-motorcycle" style="color:var(--orange);margin-right:8px;"></i>My Deliveries</p>
        <div class="topbar-right">
            <a href="route_map.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-map-marked-alt"></i> Route Map</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if ($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Filter -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-body" style="padding:14px 20px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div>
                        <label class="ds-label">Search</label>
                        <input type="text" name="q" class="ds-form-control" placeholder="Tracking or receiver..." value="<?= htmlspecialchars($sq) ?>" style="width:200px;">
                    </div>
                    <div>
                        <label class="ds-label">Status</label>
                        <select name="status" class="ds-form-control" style="width:180px;">
                            <option value="">All</option>
                            <?php foreach (['in_transit', 'out_for_delivery', 'delivered', 'cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= $sf == $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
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
                <h6><i class="fa fa-list" style="color:var(--orange);margin-right:8px;"></i>Assigned Couriers</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if (mysqli_num_rows($couriers) > 0): while ($r = mysqli_fetch_assoc($couriers)):
                $eta = getETALabel($r['service_type'] ?: 'standard', $r['sender_city'], $r['receiver_city']);
                $locked = in_array($r['status'], ['delivered', 'cancelled']);
            ?>
                <div class="courier-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div>
                            <code style="color:var(--accent);background:rgba(47,129,247,.1);padding:3px 10px;border-radius:4px;font-size:12px;font-weight:700;"><?= htmlspecialchars($r['tracking_no']) ?></code>
                            <div style="font-size:11px;color:var(--text-muted);margin-top:3px;"><i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($r['created_at'])) ?></div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if ($r['payment_method'] === 'cod'): ?>
                            <span class="badge-dark-warning"><i class="fa fa-money-bill-wave mr-1"></i>COD</span>
                            <?php endif; ?>
                            <span class="badge-dark-<?= $sbadge[$r['status']] ?>"><?= ucwords(str_replace('_', ' ', $r['status'])) ?></span>
                        </div>
                    </div>

                    <div style="display:flex;gap:20px;flex-wrap:wrap;margin:12px 0;">
                        <div>
                            <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Receiver</div>
                            <div style="font-size:13px;font-weight:500;"><?= htmlspecialchars($r['receiver_name']) ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($r['receiver_phone']) ?></div>
                        </div>
                        <div>
                            <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Address</div>
                            <div style="font-size:12px;color:var(--text-primary);"><?= htmlspecialchars($r['receiver_city'] ?? '') ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars(substr($r['receiver_address'], 0, 40)) ?>...</div>
                        </div>
                        <div>
                            <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">Amount</div>
                            <div style="font-size:14px;font-weight:700;color:var(--success);">Rs. <?= number_format($r['amount'], 0) ?></div>
                        </div>
                        <div>
                            <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;">ETA</div>
                            <div style="font-size:12px;color:var(--orange);font-weight:600;"><i class="fa fa-clock mr-1"></i><?= $eta['label'] ?></div>
                            <div style="font-size:11px;color:var(--text-muted);"><?= $eta['days'] ?> working day(s)</div>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;padding-top:10px;border-top:1px solid var(--border);">
                        <?php if (!$locked): ?>
                        <button onclick="openUpdate(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['tracking_no'])) ?>','<?= $r['payment_method'] ?>','<?= $r['status'] ?>')" class="btn-ds-primary btn-ds-sm"><i class="fa fa-sync-alt"></i> Update Status</button>
                        <?php endif; ?>
                        <a href="tel:<?= htmlspecialchars($r['receiver_phone']) ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-phone"></i> Call</a>
                        <a href="route_map.php?id=<?= $r['id'] ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-map-marker-alt"></i> Map</a>
                        <?php if ($r['payment_method'] === 'cod' && $r['status'] === 'delivered' && !$r['cod_collected']): ?>
                        <a href="cash_collection.php?courier_id=<?= $r['id'] ?>" class="btn-ds-danger btn-ds-sm"><i class="fa fa-money-bill-wave"></i> Collect Cash</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-motorcycle" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No deliveries assigned to you yet.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="updateModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:6px;"><i class="fa fa-sync-alt" style="color:var(--orange);margin-right:8px;"></i>Update Delivery Status</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:20px;">Tracking: <strong style="color:var(--accent);" id="modalTracking"></strong></p>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="courier_id" id="modalCid">
            <div class="ds-form-group">
                <label class="ds-label">New Status</label>
                <select name="new_status" id="modalStatus" class="ds-form-control" required onchange="toggleProof(this.value)">
                    <option value="out_for_delivery">Out for Delivery</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
            <div class="ds-form-group">
                <label class="ds-label">Current Location</label>
                <input type="text" name="location" class="ds-form-control" placeholder="e.g. Near Main Chowk, Karachi" required>
            </div>
            <div class="ds-form-group" id="proofDiv" style="display:none;">
                <label class="ds-label">Delivery Proof Photo</label>
                <input type="file" name="proof" class="ds-form-control" accept=".jpg,.jpeg,.png">
                <small style="color:#8b949e;font-size:11px;">JPG/PNG max 5MB</small>
            </div>
            <div id="codNotice" style="display:none;margin-bottom:12px;"></div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="update_status" class="btn-ds-primary"><i class="fa fa-save"></i> Save</button>
                <button type="button" onclick="closeModal()" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUpdate(cid, tracking, payMethod, curStatus) {
    document.getElementById('modalCid').value = cid;
    document.getElementById('modalTracking').textContent = tracking;
    var notice = document.getElementById('codNotice');
    if (payMethod === 'cod') {
        notice.style.display = 'block';
        notice.innerHTML = '<div class="ds-alert ds-alert-warning"><i class="fa fa-money-bill-wave mr-1"></i><strong>COD Order</strong> — Collect cash from receiver on delivery. Auto-recorded.</div>';
    } else if (payMethod === 'online') {
        notice.style.display = 'block';
        notice.innerHTML = '<div class="ds-alert ds-alert-info"><i class="fa fa-credit-card mr-1"></i><strong>Online Payment</strong> — Pre-paid. No cash to collect.</div>';
    } else {
        notice.style.display = 'none';
        notice.innerHTML = '';
    }
    document.getElementById('updateModal').classList.add('open');
}
function closeModal() { document.getElementById('updateModal').classList.remove('open'); }
function toggleProof(v) { document.getElementById('proofDiv').style.display = v === 'delivered' ? 'block' : 'none'; }
document.getElementById('updateModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
</script>
</body>
</html>
