<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 2){ header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

// Cancel courier
if(isset($_POST['cancel_courier'])){
    $cid = (int)$_POST['courier_id'];
    // Sirf apna courier cancel kar sake, aur sirf pending/picked_up tak
    $c = mysqli_fetch_assoc(mysqli_query($con,"SELECT status FROM couriers WHERE id=$cid AND user_id=$uid"));
    if(!$c){
        $error = "Courier not found.";
    } elseif(!in_array($c['status'], ['pending','picked_up'])){
        $error = "Courier cannot be cancelled after it is In Transit.";
    } else {
        $upd = mysqli_prepare($con,"UPDATE couriers SET status='cancelled' WHERE id=? AND user_id=?");
        mysqli_stmt_bind_param($upd,"ii",$cid,$uid);
        mysqli_stmt_execute($upd);
        $h = mysqli_prepare($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES(?,'cancelled','Customer Request','Cancelled by customer')");
        mysqli_stmt_bind_param($h,"i",$cid);
        mysqli_stmt_execute($h);
        $success = "Courier cancelled successfully.";
    }
}

$couriers = mysqli_query($con, "SELECT * FROM couriers WHERE user_id=$uid ORDER BY created_at DESC");
$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$cancellable = ['pending','picked_up']; // sirf in statuses pe cancel button dikhao
$active_page = 'couriers'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Couriers - FASTER</title>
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
.courier-card .row-info{display:flex;gap:24px;flex-wrap:wrap;margin:10px 0;}
.courier-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.courier-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.courier-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
</style>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-box" style="color:var(--accent);margin-right:8px;"></i>My Couriers <span>/ Shipment History</span></p>
        <div class="topbar-right">
            <a href="book_courier.php" class="btn-ds-primary btn-ds-sm"><i class="fa fa-plus"></i> Book New</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--accent);margin-right:8px;"></i>All My Bookings</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($couriers) ?> total</span>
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
                            <div class="lbl">Receiver</div>
                            <div class="val"><?= htmlspecialchars($r['receiver_name']) ?></div>
                            <div class="meta"><?= htmlspecialchars($r['receiver_phone']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">City</div>
                            <div class="val"><?= htmlspecialchars($r['receiver_city'] ?? '-') ?></div>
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
                            <div class="lbl">Booking</div>
                            <div class="val"><?= $r['booking_verified'] ? '<span style="color:var(--success);"><i class="fa fa-check"></i> Verified</span>' : '<span style="color:var(--warning);"><i class="fa fa-clock"></i> Pending</span>' ?></div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <a href="../tracking.php?no=<?= urlencode($r['tracking_no']) ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-search-location"></i> Track</a>
                            <a href="receipt.php?id=<?= $r['id'] ?>" class="btn-ds-outline btn-ds-sm" target="_blank"><i class="fa fa-receipt"></i> Receipt</a>
                            <?php if(in_array($r['status'], $cancellable)): ?>
                            <form method="POST" style="margin:0;" onsubmit="return confirm('Cancel this courier?')">
                                <input type="hidden" name="courier_id" value="<?= $r['id'] ?>">
                                <button type="submit" name="cancel_courier" class="btn-ds-danger btn-ds-sm"><i class="fa fa-times"></i> Cancel</button>
                            </form>
                            <?php endif; ?>
                        </div>
                        <span class="badge-dark-muted" style="font-size:10px;"><?= ucfirst($r['parcel_type'] ?? 'general') ?></span>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-box-open" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No couriers booked yet. <a href="book_courier.php" style="color:var(--accent);">Book your first courier</a>
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
