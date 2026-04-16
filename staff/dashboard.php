<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 4){ header("location: ../login.php"); exit; }

$me = $_SESSION['user_id'];

$stats = mysqli_fetch_assoc(mysqli_query($con,"SELECT
    COUNT(*) total,
    SUM(status='pending') pending,
    SUM(status='in_transit') transit,
    SUM(status='delivered') delivered,
    SUM(DATE(created_at)=CURDATE()) today
FROM couriers WHERE assigned_staff=$me OR verified_by=$me"));
$recent = mysqli_query($con,"SELECT c.*,u.name uname FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.assigned_staff=$me OR c.verified_by=$me ORDER BY c.created_at DESC LIMIT 8");
$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'dashboard'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Staff Dashboard - FASTER</title>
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
        <p class="page-title"><i class="fa fa-id-badge" style="color:var(--warning);margin-right:8px;"></i>Staff Dashboard <span>/ Operations</span></p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="d-none d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <!-- Welcome -->
        <div style="background:linear-gradient(135deg,rgba(210,153,34,.15),rgba(255,166,87,.08));border:1px solid rgba(210,153,34,.2);border-radius:12px;padding:18px 20px;margin-bottom:20px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <div style="width:48px;height:48px;background:rgba(210,153,34,.2);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--warning);flex-shrink:0;"><i class="fa fa-id-badge"></i></div>
            <div>
                <div style="font-size:15px;font-weight:600;color:var(--text-primary);">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</div>
                <div style="font-size:12px;color:var(--text-muted);"><strong style="color:var(--warning);"><?= $stats['today'] ?></strong> booked today &bull; <strong style="color:var(--danger);"><?= $stats['pending'] ?></strong> pending</div>
            </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:14px;margin-bottom:20px;">
            <div class="stat-card stat-blue"><div class="stat-icon"><i class="fa fa-boxes"></i></div><div class="stat-value"><?= $stats['total'] ?></div><div class="stat-label">Total</div></div>
            <div class="stat-card stat-orange"><div class="stat-icon"><i class="fa fa-calendar-day"></i></div><div class="stat-value"><?= $stats['today'] ?></div><div class="stat-label">Today</div></div>
            <div class="stat-card stat-warning"><div class="stat-icon"><i class="fa fa-clock"></i></div><div class="stat-value"><?= $stats['pending'] ?></div><div class="stat-label">Pending</div></div>
            <div class="stat-card stat-purple"><div class="stat-icon"><i class="fa fa-truck"></i></div><div class="stat-value"><?= $stats['transit'] ?></div><div class="stat-label">In Transit</div></div>
            <div class="stat-card stat-green"><div class="stat-icon"><i class="fa fa-check-circle"></i></div><div class="stat-value"><?= $stats['delivered'] ?></div><div class="stat-label">Delivered</div></div>
        </div>

        <!-- Quick Actions -->
        <div style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="add_courier.php" class="btn-ds-primary btn-ds-sm"><i class="fa fa-plus-circle"></i> Book Courier</a>
            <a href="couriers.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-list"></i> Manage Couriers</a>
            <a href="../tracking.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-search-location"></i> Track</a>
        </div>

        <!-- Recent Couriers -->
        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--warning);margin-right:8px;"></i>Recent Couriers</h6>
                <a href="couriers.php" class="btn-ds-outline btn-ds-sm">View All</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="ds-table">
                    <thead><tr><th>Tracking</th><th>Sender</th><th>Receiver</th><th>Service</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
                    <tbody>
                    <?php if(mysqli_num_rows($recent)>0): while($r=mysqli_fetch_assoc($recent)): ?>
                    <tr>
                        <td><code style="color:var(--accent);background:rgba(47,129,247,.1);padding:2px 7px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($r['tracking_no']) ?></code></td>
                        <td style="font-size:13px;"><?= htmlspecialchars($r['sender_name']) ?></td>
                        <td style="font-size:13px;"><?= htmlspecialchars($r['receiver_name']) ?></td>
                        <td><span class="badge-dark-muted" style="font-size:10px;"><?= ucfirst($r['service_type']) ?></span></td>
                        <td style="color:var(--success);font-size:13px;">Rs.<?= number_format($r['amount'],0) ?></td>
                        <td><span class="badge-dark-<?= $sbadge[$r['status']] ?>" style="font-size:10px;"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                        <td style="color:var(--text-muted);font-size:11px;"><?= date('d M',strtotime($r['created_at'])) ?></td>
                        <td><a href="../admin/edit_courier.php?id=<?= $r['id'] ?>" class="btn-ds-outline btn-ds-sm" style="padding:4px 8px;"><i class="fa fa-edit"></i></a></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--text-muted);">No couriers yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
</body>
</html>
