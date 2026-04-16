<?php
session_start();
include('../config.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 5) { header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];

$stats = mysqli_fetch_assoc(mysqli_query($con, "SELECT
    COUNT(*) total,
    SUM(status='out_for_delivery') out_for_delivery,
    SUM(status='delivered') delivered,
    SUM(status='in_transit') in_transit
    FROM couriers WHERE assigned_delivery_boy=$uid"));

$cash_total = mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(amount),0) total FROM cash_collections WHERE delivery_boy_id=$uid"))['total'];
$today_cash = mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(amount),0) total FROM cash_collections WHERE delivery_boy_id=$uid AND DATE(collected_at)=CURDATE()"))['total'];

$today_deliveries = mysqli_query($con, "SELECT * FROM couriers WHERE assigned_delivery_boy=$uid AND status IN ('out_for_delivery','in_transit') ORDER BY created_at DESC LIMIT 8");

$chart_labels = $chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $r = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_delivery_boy=$uid AND status='delivered' AND DATE(updated_at)='$d'"));
    $chart_labels[] = "'" . date('d M', strtotime("-$i days")) . "'";
    $chart_data[]   = $r['c'];
}

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'dashboard'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Dashboard - FASTER Delivery</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
/* Mobile-first responsive */
.db-stats { display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-bottom:20px; }
.db-grid  { display:grid; grid-template-columns:1fr; gap:16px; }
.quick-actions { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; }
@media(min-width:640px){
    .db-stats { grid-template-columns:repeat(3,1fr); }
}
@media(min-width:900px){
    .db-stats { grid-template-columns:repeat(5,1fr); }
    .db-grid  { grid-template-columns:1fr 300px; }
}
.qa-btn { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px; padding:16px 10px; border-radius:10px; text-decoration:none; font-size:12px; font-weight:600; transition:all .2s; border:1px solid var(--border); color:var(--text-primary); background:var(--bg-card); }
.qa-btn i { font-size:20px; }
.qa-btn:hover { border-color:var(--orange); color:var(--orange); }
.qa-btn.primary { background:var(--orange); color:#fff; border-color:var(--orange); }
.qa-btn.primary:hover { opacity:.9; }
.delivery-row { background:var(--bg-card); border:1px solid var(--border); border-radius:10px; padding:14px; margin-bottom:10px; }
.delivery-row:hover { border-color:var(--orange); }
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-motorcycle" style="color:var(--orange);margin-right:8px;"></i>Dashboard</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="d-none d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <!-- Welcome Banner -->
        <div style="background:linear-gradient(135deg,rgba(255,166,87,.15),rgba(47,129,247,.1));border:1px solid rgba(255,166,87,.25);border-radius:12px;padding:16px 20px;margin-bottom:20px;display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
            <div style="width:46px;height:46px;background:rgba(255,166,87,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:20px;color:var(--orange);flex-shrink:0;">
                <i class="fa fa-motorcycle"></i>
            </div>
            <div style="flex:1;min-width:0;">
                <div style="font-size:15px;font-weight:600;color:var(--text-primary);">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</div>
                <div style="font-size:12px;color:var(--text-muted);">
                    <strong style="color:var(--orange);"><?= (int)$stats['out_for_delivery'] + (int)$stats['in_transit'] ?></strong> active &nbsp;|&nbsp;
                    Today: <strong style="color:var(--success);">Rs. <?= number_format($today_cash, 0) ?></strong> collected
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="db-stats">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-boxes"></i></div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Assigned</div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fa fa-motorcycle"></i></div>
                <div class="stat-value"><?= $stats['out_for_delivery'] ?></div>
                <div class="stat-label">Out for Delivery</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-truck"></i></div>
                <div class="stat-value"><?= $stats['in_transit'] ?></div>
                <div class="stat-label">In Transit</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
                <div class="stat-value"><?= $stats['delivered'] ?></div>
                <div class="stat-label">Delivered</div>
            </div>
            <div class="stat-card stat-orange" style="grid-column:span 2;">
                <div class="stat-icon"><i class="fa fa-money-bill-wave"></i></div>
                <div class="stat-value" style="font-size:18px;">Rs.<?= number_format($cash_total, 0) ?></div>
                <div class="stat-label">Total Cash Collected</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-header"><h6><i class="fa fa-bolt" style="color:var(--warning);margin-right:8px;"></i>Quick Actions</h6></div>
            <div class="ds-card-body">
                <div class="quick-actions">
                    <a href="my_deliveries.php" class="qa-btn primary"><i class="fa fa-list"></i>My Deliveries</a>
                    <a href="route_map.php" class="qa-btn"><i class="fa fa-map-marked-alt" style="color:var(--orange);"></i>Route Map</a>
                    <a href="cash_collection.php" class="qa-btn"><i class="fa fa-money-bill-wave" style="color:var(--success);"></i>Cash Collection</a>
                    <a href="../tracking.php" class="qa-btn"><i class="fa fa-search-location" style="color:var(--accent);"></i>Track Parcel</a>
                </div>
            </div>
        </div>

        <div class="db-grid">
            <!-- Chart -->
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-chart-bar" style="color:var(--orange);margin-right:8px;"></i>Deliveries This Week</h6></div>
                <div style="padding:16px;height:200px;"><canvas id="dbChart"></canvas></div>
            </div>

            <!-- Active Deliveries (mobile: below chart) -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-shipping-fast" style="color:var(--orange);margin-right:8px;"></i>Active Now</h6>
                    <a href="my_deliveries.php" class="btn-ds-outline btn-ds-sm">View All</a>
                </div>
                <div class="ds-card-body">
                <?php if (mysqli_num_rows($today_deliveries) > 0): while ($r = mysqli_fetch_assoc($today_deliveries)): ?>
                    <div class="delivery-row">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                            <code style="color:var(--accent);background:rgba(47,129,247,.1);padding:2px 8px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($r['tracking_no']) ?></code>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <?php if($r['payment_method']==='cod'): ?><span class="badge-dark-warning" style="font-size:10px;">COD</span><?php elseif($r['payment_method']==='online'): ?><span class="badge-dark-info" style="font-size:10px;">Online</span><?php endif; ?>
                                <span class="badge-dark-<?= $sbadge[$r['status']] ?>" style="font-size:10px;"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span>
                            </div>
                        </div>
                        <div style="font-size:13px;font-weight:500;"><?= htmlspecialchars($r['receiver_name']) ?></div>
                        <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($r['receiver_city']??'') ?></div>
                        <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
                            <a href="my_deliveries.php?id=<?= $r['id'] ?>" class="btn-ds-primary btn-ds-sm"><i class="fa fa-sync-alt"></i> Update</a>
                            <a href="route_map.php?id=<?= $r['id'] ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-map-marker-alt"></i> Map</a>
                            <a href="tel:<?= htmlspecialchars($r['receiver_phone']) ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-phone"></i></a>
                        </div>
                    </div>
                <?php endwhile; else: ?>
                    <div style="text-align:center;padding:40px;color:var(--text-muted);">
                        <i class="fa fa-check-circle" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3;"></i>
                        No active deliveries right now.
                    </div>
                <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
new Chart(document.getElementById('dbChart'), {
    type: 'bar',
    data: {
        labels: [<?= implode(',', $chart_labels) ?>],
        datasets: [{ label: 'Delivered', data: [<?= implode(',', $chart_data) ?>], backgroundColor: 'rgba(255,166,87,.7)', borderColor: '#ffa657', borderWidth: 1, borderRadius: 6 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#8b949e', font: { size: 11 } } } },
        scales: {
            x: { ticks: { color: '#8b949e', font: { size: 10 } }, grid: { color: '#30363d' } },
            y: { ticks: { color: '#8b949e', stepSize: 1, font: { size: 10 } }, grid: { color: '#30363d' }, beginAtZero: true }
        }
    }
});
</script>
</body>
</html>
