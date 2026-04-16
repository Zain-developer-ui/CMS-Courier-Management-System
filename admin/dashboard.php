<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

$stats = mysqli_fetch_assoc(mysqli_query($con, "
    SELECT
        COUNT(*) as total,
        SUM(status='pending') as pending,
        SUM(status='in_transit') as transit,
        SUM(status='delivered') as delivered,
        SUM(status='cancelled') as cancelled,
        COALESCE(SUM(CASE WHEN status='delivered' THEN amount ELSE 0 END),0) as revenue
    FROM couriers WHERE otp_verified=1
"));
$total = $stats['total']; $pending = $stats['pending']; $transit = $stats['transit'];
$delivered = $stats['delivered']; $cancelled = $stats['cancelled']; $revenue = $stats['revenue'];

$users_agents = mysqli_fetch_assoc(mysqli_query($con, "SELECT SUM(id_role=2) as users, SUM(id_role=3) as agents FROM users_tbl"));
$users = $users_agents['users']; $agents = $users_agents['agents'];

$msgs  = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM contacts"))['c'];
$recent = mysqli_query($con, "SELECT c.*, u.name uname FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.otp_verified=1 ORDER BY c.created_at DESC LIMIT 8");

// Chart data — last 7 days revenue
$chart_labels = $chart_revenue = $chart_counts = [];
for($i=6;$i>=0;$i--){
    $date = date('Y-m-d', strtotime("-$i days"));
    $label = date('d M', strtotime("-$i days"));
    $row = mysqli_fetch_assoc(mysqli_query($con,"SELECT COALESCE(SUM(amount),0) rev, COUNT(*) cnt FROM couriers WHERE otp_verified=1 AND DATE(created_at)='$date'"));
    $chart_labels[]  = "'$label'";
    $chart_revenue[] = $row['rev'];
    $chart_counts[]  = $row['cnt'];
}
$chart_labels_js  = implode(',', $chart_labels);
$chart_revenue_js = implode(',', $chart_revenue);
$chart_counts_js  = implode(',', $chart_counts);

// Pie chart data
$pie_data = [$pending, $transit, $delivered, $cancelled];

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'dashboard'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Admin Dashboard - FASTER</title>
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
        <div>
            <p class="page-title"><i class="fa fa-tachometer-alt" style="color:var(--accent);margin-right:8px;"></i>Dashboard <span>/ Admin Overview</span></p>
        </div>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="d-none d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>

    <div class="ds-content">
        <!-- Stats Row 1 -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-boxes"></i></div>
                <div class="stat-value"><?= $total ?></div>
                <div class="stat-label">Total Couriers</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-clock"></i></div>
                <div class="stat-value"><?= $pending ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fa fa-truck"></i></div>
                <div class="stat-value"><?= $transit ?></div>
                <div class="stat-label">In Transit</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
                <div class="stat-value"><?= $delivered ?></div>
                <div class="stat-label">Delivered</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fa fa-times-circle"></i></div>
                <div class="stat-value"><?= $cancelled ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
            <div class="stat-card stat-orange">
                <div class="stat-icon"><i class="fa fa-rupee-sign"></i></div>
                <div class="stat-value" style="font-size:20px;"><?= number_format($revenue) ?></div>
                <div class="stat-label">Revenue (Rs.)</div>
            </div>
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-users"></i></div>
                <div class="stat-value"><?= $users ?></div>
                <div class="stat-label">Customers</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-user-tie"></i></div>
                <div class="stat-value"><?= $agents ?></div>
                <div class="stat-label">Agents</div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap;">
            <a href="couriers.php" class="btn-ds-primary"><i class="fa fa-boxes"></i> Manage Couriers</a>
            <a href="users.php" class="btn-ds-outline"><i class="fa fa-users"></i> Manage Users</a>
            <a href="contacts.php" class="btn-ds-outline"><i class="fa fa-envelope"></i> Messages <?php if($msgs>0): ?><span style="background:var(--danger);color:#fff;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $msgs ?></span><?php endif; ?></a>
        </div>

        <!-- Charts Row -->
        <div class="dash-grid-2" style="margin-bottom:24px;">
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-chart-bar" style="color:var(--accent);margin-right:8px;"></i>Last 7 Days — Revenue & Couriers</h6></div>
                <div style="padding:16px;height:260px;"><canvas id="revenueChart"></canvas></div>
            </div>
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-chart-pie" style="color:var(--warning);margin-right:8px;"></i>Status Breakdown</h6></div>
                <div style="padding:16px;height:260px;"><canvas id="statusChart"></canvas></div>
            </div>
        </div>

        <!-- Recent Couriers -->
        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--accent);margin-right:8px;"></i>Recent Couriers</h6>
                <a href="couriers.php" class="btn-ds-outline btn-ds-sm">View All</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Tracking No</th><th>Booked By</th><th>Sender</th><th>Receiver</th>
                            <th>Service</th><th>Amount</th><th>Status</th><th>Date</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(mysqli_num_rows($recent)>0): while($r=mysqli_fetch_assoc($recent)): ?>
                        <tr>
                            <td><code style="color:var(--accent);background:rgba(47,129,247,.1);padding:3px 8px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($r['tracking_no']) ?></code></td>
                            <td><?= htmlspecialchars($r['uname']) ?></td>
                            <td><?= htmlspecialchars($r['sender_name']) ?></td>
                            <td><?= htmlspecialchars($r['receiver_name']) ?></td>
                            <td><span class="badge-dark-muted"><?= ucfirst($r['service_type']) ?></span></td>
                            <td style="color:var(--success);">Rs. <?= number_format($r['amount'],0) ?></td>
                            <td><span class="badge-dark-<?= $sbadge[$r['status']] ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                            <td style="color:var(--text-muted);font-size:12px;"><?= date('d M Y',strtotime($r['created_at'])) ?></td>
                            <td>
                                <a href="edit_courier.php?id=<?= $r['id'] ?>" class="btn-ds-outline btn-ds-sm" style="padding:5px 10px;"><i class="fa fa-edit"></i></a>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--text-muted);">No couriers yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management. All Rights Reserved.</div>
</div>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
// Revenue Chart
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: [<?= $chart_labels_js ?>],
        datasets: [{
            label: 'Revenue (Rs.)',
            data: [<?= $chart_revenue_js ?>],
            backgroundColor: 'rgba(255,72,0,.7)',
            borderColor: '#FF4800',
            borderWidth: 2,
            borderRadius: 6
        },{
            label: 'Couriers',
            data: [<?= $chart_counts_js ?>],
            backgroundColor: 'rgba(47,129,247,.5)',
            borderColor: '#2f81f7',
            borderWidth: 2,
            borderRadius: 6,
            yAxisID: 'y2'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#8b949e' } } },
        scales: {
            x: { ticks: { color: '#8b949e' }, grid: { color: '#30363d' } },
            y: { ticks: { color: '#8b949e' }, grid: { color: '#30363d' } },
            y2: { position: 'right', ticks: { color: '#2f81f7' }, grid: { display: false } }
        }
    }
});
// Status Pie
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Pending','In Transit','Delivered','Cancelled'],
        datasets: [{ data: [<?= implode(',', $pie_data) ?>], backgroundColor: ['#f0a500','#2f81f7','#3fb950','#f85149'], borderWidth: 0 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { color: '#8b949e', padding: 16 } } },
        cutout: '65%'
    }
});
</script>
