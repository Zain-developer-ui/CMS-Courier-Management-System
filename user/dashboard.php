<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 2){ header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];
$stats = mysqli_fetch_assoc(mysqli_query($con,"SELECT
    COUNT(*) total,
    SUM(status='pending') pending,
    SUM(status IN ('in_transit','out_for_delivery','picked_up')) transit,
    SUM(status='delivered') delivered,
    SUM(status='cancelled') cancelled
FROM couriers WHERE user_id=$uid"));
$recent = mysqli_query($con,"SELECT * FROM couriers WHERE user_id=$uid ORDER BY created_at DESC LIMIT 6");
$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'dashboard'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>My Dashboard - FASTER</title>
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
        <p class="page-title"><i class="fa fa-home" style="color:var(--accent);margin-right:8px;"></i>Dashboard <span>/ Overview</span></p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="d-none d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <!-- Welcome Banner -->
        <div style="background:linear-gradient(135deg,rgba(47,129,247,.15),rgba(88,166,255,.08));border:1px solid rgba(47,129,247,.2);border-radius:12px;padding:18px 20px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <div style="width:48px;height:48px;background:rgba(47,129,247,.2);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--accent);flex-shrink:0;"><i class="fa fa-user"></i></div>
                <div>
                    <div style="font-size:15px;font-weight:600;color:var(--text-primary);">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</div>
                    <div style="font-size:12px;color:var(--text-muted);"><strong style="color:var(--warning);"><?= $stats['pending'] ?></strong> pending &bull; <strong style="color:var(--accent);"><?= $stats['transit'] ?></strong> in transit</div>
                </div>
            </div>
            <a href="book_courier.php" class="btn-ds-primary btn-ds-sm"><i class="fa fa-plus-circle"></i> Book Courier</a>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px;margin-bottom:20px;">
            <div class="stat-card stat-blue"><div class="stat-icon"><i class="fa fa-box"></i></div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total</div></div>
            <div class="stat-card stat-warning"><div class="stat-icon"><i class="fa fa-clock"></i></div><div class="stat-value"><?= $stats['pending'] ?></div><div class="stat-label">Pending</div></div>
            <div class="stat-card stat-purple"><div class="stat-icon"><i class="fa fa-truck"></i></div><div class="stat-value"><?= $stats['transit'] ?></div><div class="stat-label">In Transit</div></div>
            <div class="stat-card stat-green"><div class="stat-icon"><i class="fa fa-check-circle"></i></div><div class="stat-value"><?= $stats['delivered'] ?></div><div class="stat-label">Delivered</div></div>
        </div>

        <div class="dash-grid-2">
            <!-- Recent Shipments -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-box" style="color:var(--accent);margin-right:8px;"></i>Recent Shipments</h6>
                    <a href="my_couriers.php" class="btn-ds-outline btn-ds-sm">View All</a>
                </div>
                <div style="overflow-x:auto;">
                    <table class="ds-table">
                        <thead><tr><th>Tracking</th><th>Receiver</th><th>Status</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                        <?php if(mysqli_num_rows($recent)>0): while($r=mysqli_fetch_assoc($recent)): ?>
                        <tr>
                            <td><code style="color:var(--accent);background:rgba(47,129,247,.1);padding:2px 7px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($r['tracking_no']) ?></code></td>
                            <td style="font-size:13px;"><?= htmlspecialchars($r['receiver_name']) ?></td>
                            <td><span class="badge-dark-<?= $sbadge[$r['status']] ?>" style="font-size:10px;"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                            <td style="color:var(--text-muted);font-size:11px;"><?= date('d M',strtotime($r['created_at'])) ?></td>
                            <td><a href="../tracking.php?no=<?= $r['tracking_no'] ?>" class="btn-ds-outline btn-ds-sm" style="padding:4px 8px;"><i class="fa fa-search"></i></a></td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text-muted);font-size:13px;">No shipments yet. <a href="book_courier.php" style="color:var(--accent);">Book first courier</a></td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Actions -->
            <div style="display:flex;flex-direction:column;gap:14px;">
                <div class="ds-card">
                    <div class="ds-card-header"><h6><i class="fa fa-search-location" style="color:var(--accent);margin-right:8px;"></i>Quick Track</h6></div>
                    <div class="ds-card-body">
                        <form method="GET" action="../tracking.php">
                            <div class="ds-form-group"><input type="text" name="no" class="ds-form-control" placeholder="Enter tracking number" required></div>
                            <button type="submit" class="btn-ds-primary" style="width:100%;justify-content:center;"><i class="fa fa-search"></i> Track</button>
                        </form>
                    </div>
                </div>
                <div class="ds-card">
                    <div class="ds-card-header"><h6><i class="fa fa-bolt" style="color:var(--warning);margin-right:8px;"></i>Quick Actions</h6></div>
                    <div class="ds-card-body" style="display:flex;flex-direction:column;gap:8px;">
                        <a href="book_courier.php" class="btn-ds-primary" style="justify-content:center;"><i class="fa fa-plus-circle"></i> Book New Courier</a>
                        <a href="my_couriers.php" class="btn-ds-outline" style="justify-content:center;"><i class="fa fa-list"></i> My Shipments</a>
                        <a href="profile.php" class="btn-ds-outline" style="justify-content:center;"><i class="fa fa-user-circle"></i> My Profile</a>
                        <a href="../contact.php" class="btn-ds-outline" style="justify-content:center;"><i class="fa fa-headset"></i> Support</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
</body>
</html>
