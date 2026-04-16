<?php
session_start();
include('../config.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 5) { header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];
$success = $error = '';

// Manual cash record (for cases not auto-recorded)
if (isset($_POST['record_cash'])) {
    $cid    = (int)$_POST['courier_id'];
    $amount = (float)$_POST['amount'];
    $notes  = mysqli_real_escape_string($con, trim($_POST['notes']));

    $c = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM couriers WHERE id=$cid AND assigned_delivery_boy=$uid AND payment_method='cod'"));
    if (!$c) {
        $error = "Courier not found or not a COD order.";
    } elseif ($c['cod_collected']) {
        $error = "Cash already recorded for this courier.";
    } else {
        mysqli_query($con, "INSERT INTO cash_collections(courier_id,delivery_boy_id,amount,notes) VALUES($cid,$uid,$amount,'$notes')");
        mysqli_query($con, "UPDATE couriers SET cod_collected=1 WHERE id=$cid");
        $success = "Cash of Rs. " . number_format($amount, 0) . " recorded successfully!";
    }
}

// Summary
$total_collected = mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(amount),0) t FROM cash_collections WHERE delivery_boy_id=$uid"))['t'];
$today_collected = mysqli_fetch_assoc(mysqli_query($con, "SELECT COALESCE(SUM(amount),0) t FROM cash_collections WHERE delivery_boy_id=$uid AND DATE(collected_at)=CURDATE()"))['t'];
$pending_cod     = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM couriers WHERE assigned_delivery_boy=$uid AND payment_method='cod' AND cod_collected=0 AND status='delivered'"))['c'];

// Collection history
$history = mysqli_query($con, "SELECT cc.*, c.tracking_no, c.receiver_name, c.receiver_city FROM cash_collections cc JOIN couriers c ON cc.courier_id=c.id WHERE cc.delivery_boy_id=$uid ORDER BY cc.collected_at DESC");

// Pending COD couriers
$pending_list = mysqli_query($con, "SELECT * FROM couriers WHERE assigned_delivery_boy=$uid AND payment_method='cod' AND cod_collected=0 AND status='delivered' ORDER BY updated_at DESC");

$active_page = 'cash'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Cash Collection - FASTER</title>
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
        <p class="page-title"><i class="fa fa-money-bill-wave" style="color:var(--success);margin-right:8px;"></i>Cash Collection</p>
        <div class="topbar-right">
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if ($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-money-bill-wave"></i></div>
                <div class="stat-value">Rs.<?= number_format($total_collected, 0) ?></div>
                <div class="stat-label">Total Collected</div>
            </div>
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-calendar-day"></i></div>
                <div class="stat-value">Rs.<?= number_format($today_collected, 0) ?></div>
                <div class="stat-label">Today's Collection</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-exclamation-circle"></i></div>
                <div class="stat-value"><?= $pending_cod ?></div>
                <div class="stat-label">Pending COD Records</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 360px;gap:20px;">

            <!-- Collection History -->
            <div class="ds-card">
                <div class="ds-card-header"><h6><i class="fa fa-history" style="color:var(--success);margin-right:8px;"></i>Collection History</h6></div>
                <div style="overflow-x:auto;">
                    <table class="ds-table">
                        <thead><tr><th>Date</th><th>Tracking No</th><th>Receiver</th><th>City</th><th>Amount</th></tr></thead>
                        <tbody>
                        <?php if (mysqli_num_rows($history) > 0): while ($r = mysqli_fetch_assoc($history)): ?>
                            <tr>
                                <td style="font-size:12px;color:var(--text-muted);"><?= date('d M Y H:i', strtotime($r['collected_at'])) ?></td>
                                <td><code style="color:var(--accent);background:rgba(47,129,247,.1);padding:2px 8px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($r['tracking_no']) ?></code></td>
                                <td><?= htmlspecialchars($r['receiver_name']) ?></td>
                                <td style="color:var(--text-muted);"><?= htmlspecialchars($r['receiver_city'] ?? '') ?></td>
                                <td style="color:var(--success);font-weight:700;">Rs. <?= number_format($r['amount'], 0) ?></td>
                            </tr>
                        <?php endwhile; else: ?>
                            <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted);">No collections yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:20px;">
                <!-- Pending COD -->
                <?php if (mysqli_num_rows($pending_list) > 0): ?>
                <div class="ds-card">
                    <div class="ds-card-header"><h6><i class="fa fa-exclamation-triangle" style="color:var(--warning);margin-right:8px;"></i>Pending COD</h6></div>
                    <div class="ds-card-body" style="padding:12px;">
                    <?php while ($p = mysqli_fetch_assoc($pending_list)): ?>
                        <div style="background:rgba(210,153,34,.08);border:1px solid rgba(210,153,34,.2);border-radius:8px;padding:12px;margin-bottom:8px;">
                            <div style="font-size:12px;font-weight:700;color:var(--accent);"><?= htmlspecialchars($p['tracking_no']) ?></div>
                            <div style="font-size:12px;color:var(--text-primary);"><?= htmlspecialchars($p['receiver_name']) ?></div>
                            <div style="font-size:13px;font-weight:700;color:var(--success);margin-top:4px;">Rs. <?= number_format($p['amount'], 0) ?></div>
                            <form method="POST" style="margin-top:8px;">
                                <input type="hidden" name="courier_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="amount" value="<?= $p['amount'] ?>">
                                <input type="text" name="notes" class="ds-form-control" placeholder="Notes (optional)" style="margin-bottom:6px;font-size:12px;">
                                <button type="submit" name="record_cash" class="btn-ds-primary btn-ds-sm" style="width:100%;justify-content:center;"><i class="fa fa-check"></i> Record Collection</button>
                            </form>
                        </div>
                    <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Manual Entry -->
                <div class="ds-card">
                    <div class="ds-card-header"><h6><i class="fa fa-plus-circle" style="color:var(--accent);margin-right:8px;"></i>Manual Entry</h6></div>
                    <div class="ds-card-body">
                        <form method="POST">
                            <div class="ds-form-group">
                                <label class="ds-label">Courier ID</label>
                                <input type="number" name="courier_id" class="ds-form-control" placeholder="Courier ID" required value="<?= isset($_GET['courier_id']) ? (int)$_GET['courier_id'] : '' ?>">
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Amount (Rs.)</label>
                                <input type="number" name="amount" class="ds-form-control" placeholder="0.00" step="0.01" required>
                            </div>
                            <div class="ds-form-group">
                                <label class="ds-label">Notes</label>
                                <textarea name="notes" class="ds-form-control" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                            <button type="submit" name="record_cash" class="btn-ds-primary" style="width:100%;justify-content:center;"><i class="fa fa-save"></i> Record Cash</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
