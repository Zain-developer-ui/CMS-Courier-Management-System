<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 3){ header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];

// Chart data — last 7 days deliveries
$chart_labels = $chart_data = [];
for($i=6;$i>=0;$i--){
    $d = date('Y-m-d', strtotime("-$i days"));
    $r = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM couriers WHERE assigned_agent=$uid AND DATE(updated_at)='$d'"));
    $chart_labels[] = "'".date('d M', strtotime("-$i days"))."'";
    $chart_data[]   = $r['c'];
}

$my_total     = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_agent=$uid"))['c'];
$my_pending   = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_agent=$uid AND status='picked_up'"))['c'];
$my_transit   = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_agent=$uid AND status='in_transit'"))['c'];
$my_delivered = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_agent=$uid AND status='delivered'"))['c'];

$active_deliveries = mysqli_query($con, "SELECT * FROM couriers WHERE assigned_agent=$uid AND status IN ('picked_up','in_transit','out_for_delivery') ORDER BY created_at DESC LIMIT 10");

$sbadge = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'purple','delivered'=>'success','cancelled'=>'danger'];
$active_page = 'dashboard'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Agent Dashboard - FASTER</title>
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
            <p class="page-title"><i class="fa fa-truck" style="color:var(--success);margin-right:8px;"></i>Agent Dashboard <span>/ Delivery Overview</span></p>
        </div>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);" class="d-none d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon" title="Logout"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>

    <div class="ds-content">
        <!-- Welcome Banner -->
        <div style="background:linear-gradient(135deg,rgba(63,185,80,.15),rgba(47,129,247,.1));border:1px solid rgba(63,185,80,.2);border-radius:12px;padding:20px 24px;margin-bottom:24px;display:flex;align-items:center;gap:16px;">
            <div style="width:52px;height:52px;background:rgba(63,185,80,.2);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;color:var(--success);">
                <i class="fa fa-truck"></i>
            </div>
            <div>
                <div style="font-size:16px;font-weight:600;color:var(--text-primary);">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>!</div>
                <div style="font-size:13px;color:var(--text-muted);">You have <strong style="color:var(--warning);"><?= mysqli_num_rows($active_deliveries) ?></strong> active deliveries today.</div>
            </div>
        </div>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-boxes"></i></div>
                <div class="stat-value"><?= $my_total ?></div>
                <div class="stat-label">Total Assigned</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-box"></i></div>
                <div class="stat-value"><?= $my_pending ?></div>
                <div class="stat-label">Picked Up</div>
            </div>
            <div class="stat-card stat-purple">
                <div class="stat-icon"><i class="fa fa-truck"></i></div>
                <div class="stat-value"><?= $my_transit ?></div>
                <div class="stat-label">In Transit</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
                <div class="stat-value"><?= $my_delivered ?></div>
                <div class="stat-label">Delivered</div>
            </div>
        </div>

        <div class="dash-grid-2">
            <!-- Chart -->
            <div class="ds-card" style="margin-bottom:20px;grid-column:1/-1;">
                <div class="ds-card-header"><h6><i class="fa fa-chart-line" style="color:var(--success);margin-right:8px;"></i>My Deliveries — Last 7 Days</h6></div>
                <div style="padding:16px;height:220px;"><canvas id="agentChart"></canvas></div>
            </div>
        </div>

        <div class="dash-grid-2">
            <!-- Active Deliveries -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-shipping-fast" style="color:var(--success);margin-right:8px;"></i>Active Deliveries</h6>
                    <a href="my_deliveries.php" class="btn-ds-outline btn-ds-sm">View All</a>
                </div>
                <div style="overflow-x:auto;">
                    <table class="ds-table">
                        <thead>
                            <tr><th>Tracking No</th><th>Receiver</th><th>Destination</th><th>Status</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                        <?php if(mysqli_num_rows($active_deliveries)>0): while($r=mysqli_fetch_assoc($active_deliveries)): ?>
                            <tr>
                                <td><code style="color:var(--accent);background:rgba(47,129,247,.1);padding:3px 8px;border-radius:4px;font-size:12px;"><?= htmlspecialchars($r['tracking_no']) ?></code></td>
                                <td><?= htmlspecialchars($r['receiver_name']) ?></td>
                                <td style="color:var(--text-muted);font-size:12px;"><?= htmlspecialchars(substr($r['receiver_address'],0,28)) ?>...</td>
                                <td><span class="badge-dark-<?= $sbadge[$r['status']] ?>"><?= ucwords(str_replace('_',' ',$r['status'])) ?></span></td>
                                <td><a href="update_status.php?id=<?= $r['id'] ?>" class="btn-ds-primary btn-ds-sm"><i class="fa fa-sync-alt"></i> Update</a></td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted);">No active deliveries.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Quick Status Update -->
            <div class="ds-card">
                <div class="ds-card-header">
                    <h6><i class="fa fa-sync-alt" style="color:var(--warning);margin-right:8px;"></i>Quick Update</h6>
                </div>
                <div class="ds-card-body">
                    <?php
                    $qu_success = $qu_error = '';
                    if(isset($_POST['quick_update'])){
                        $tno = mysqli_real_escape_string($con, trim($_POST['tracking_no']));
                        $ns  = $_POST['new_status'];
                        $loc = trim($_POST['location']);
                        $c = mysqli_fetch_assoc(mysqli_query($con,"SELECT id,status FROM couriers WHERE tracking_no='$tno'"));
                        if($c){
                            if(in_array($c['status'],['delivered','cancelled'])){
                                $qu_error = "Cannot update — courier is already '{$c['status']}'.";
                            } else {
                                mysqli_query($con,"UPDATE couriers SET status='$ns' WHERE id={$c['id']}");
                                $desc = "Updated by agent: ".htmlspecialchars($_SESSION['user_name']);
                                $loc_e = mysqli_real_escape_string($con,$loc);
                                mysqli_query($con,"INSERT INTO tracking_history(courier_id,status,location,description) VALUES({$c['id']},'$ns','$loc_e','$desc')");
                                include_once '../includes/mail_config.php';
                                include_once '../includes/notifications.php';
                                sendStatusUpdate($con, $c['id'], $ns, $loc);
                                $qu_success = "Status updated for <strong>$tno</strong>!";
                            }
                        } else { $qu_error = "Tracking number not found."; }
                    }
                    ?>
                    <?php if($qu_success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i><?= $qu_success ?></div><?php endif; ?>
                    <?php if($qu_error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i><?= $qu_error ?></div><?php endif; ?>

                    <form method="POST">
                        <div class="ds-form-group">
                            <label class="ds-label">Tracking Number</label>
                            <input type="text" name="tracking_no" class="ds-form-control" placeholder="e.g. FST1A2B3C4D" required>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">New Status</label>
                            <select name="new_status" class="ds-form-control" required>
                                <option value="picked_up">Picked Up</option>
                                <option value="in_transit">In Transit</option>
                                <option value="out_for_delivery">Out for Delivery</option>
                                <option value="delivered">Delivered</option>
                            </select>
                        </div>
                        <div class="ds-form-group">
                            <label class="ds-label">Current Location</label>
                            <input type="text" name="location" class="ds-form-control" placeholder="e.g. Karachi Hub" required>
                        </div>
                        <button type="submit" name="quick_update" class="btn-ds-primary" style="width:100%;justify-content:center;">
                            <i class="fa fa-sync-alt"></i> Update Status
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management. All Rights Reserved.</div>
</div>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
<script>
new Chart(document.getElementById('agentChart'), {
    type: 'line',
    data: {
        labels: [<?= implode(',', $chart_labels) ?>],
        datasets: [{
            label: 'Deliveries Updated',
            data: [<?= implode(',', $chart_data) ?>],
            borderColor: '#3fb950',
            backgroundColor: 'rgba(63,185,80,.1)',
            borderWidth: 2, pointRadius: 5,
            pointBackgroundColor: '#3fb950', fill: true, tension: 0.4
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#8b949e' } } },
        scales: {
            x: { ticks: { color: '#8b949e' }, grid: { color: '#30363d' } },
            y: { ticks: { color: '#8b949e', stepSize: 1 }, grid: { color: '#30363d' }, beginAtZero: true }
        }
    }
});
</script>
