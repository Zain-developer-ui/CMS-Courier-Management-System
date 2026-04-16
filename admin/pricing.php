<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

// Create pricing table
mysqli_query($con,"CREATE TABLE IF NOT EXISTS pricing(
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_type VARCHAR(50) NOT NULL,
    base_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
    per_kg_rate DECIMAL(10,2) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Insert defaults if empty
$check = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM pricing"));
if($check['c']==0){
    mysqli_query($con,"INSERT INTO pricing(service_type,base_rate,per_kg_rate) VALUES('standard',150,50),('express',300,50),('overnight',500,50)");
}

$success = $error = '';

if(isset($_POST['save_pricing'])){
    foreach(['standard','express','overnight'] as $svc){
        $base   = floatval($_POST['base_'.$svc]);
        $per_kg = floatval($_POST['pkg_'.$svc]);
        if($base < 0 || $per_kg < 0){ $error = "Rates cannot be negative."; break; }
        mysqli_query($con,"UPDATE pricing SET base_rate=$base, per_kg_rate=$per_kg WHERE service_type='$svc'");
    }
    if(!$error) $success = "Pricing updated successfully!";
}

$pricing = [];
$res = mysqli_query($con,"SELECT * FROM pricing ORDER BY id");
while($r = mysqli_fetch_assoc($res)) $pricing[$r['service_type']] = $r;

$active_page = 'pricing'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Pricing Management - FASTER</title>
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
        <p class="page-title"><i class="fa fa-tags" style="color:var(--accent);margin-right:8px;"></i>Pricing Management</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <div style="max-width:700px;">
            <div class="ds-card" style="margin-bottom:20px;">
                <div class="ds-card-header">
                    <h6><i class="fa fa-info-circle" style="color:var(--accent);margin-right:8px;"></i>How Pricing Works</h6>
                </div>
                <div class="ds-card-body" style="color:#8b949e;font-size:13px;">
                    <strong style="color:#e6edf3;">Formula:</strong> Total Amount = Base Rate + (Weight × Per KG Rate)<br>
                    <span style="color:#8b949e;">Example: Standard 2kg = Rs.150 + (2 × Rs.50) = Rs.250</span>
                </div>
            </div>

            <form method="POST">
                <?php
                $services = [
                    'standard'  => ['label'=>'Standard Delivery', 'icon'=>'fa-truck', 'color'=>'var(--accent)'],
                    'express'   => ['label'=>'Express Delivery',  'icon'=>'fa-shipping-fast', 'color'=>'var(--warning)'],
                    'overnight' => ['label'=>'Overnight Delivery','icon'=>'fa-moon', 'color'=>'var(--purple)'],
                ];
                foreach($services as $key => $svc):
                    $p = $pricing[$key] ?? ['base_rate'=>0,'per_kg_rate'=>0];
                ?>
                <div class="ds-card" style="margin-bottom:16px;">
                    <div class="ds-card-header">
                        <h6><i class="fa <?= $svc['icon'] ?>" style="color:<?= $svc['color'] ?>;margin-right:8px;"></i><?= $svc['label'] ?></h6>
                        <span style="font-size:12px;color:var(--text-muted);">
                            Total = Rs.<?= number_format($p['base_rate'],0) ?> + (kg × Rs.<?= number_format($p['per_kg_rate'],0) ?>)
                        </span>
                    </div>
                    <div class="ds-card-body">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                            <div class="ds-form-group" style="margin-bottom:0;">
                                <label class="ds-label">Base Rate (Rs.) *</label>
                                <input type="number" name="base_<?= $key ?>" class="ds-form-control" value="<?= $p['base_rate'] ?>" min="0" step="10" required>
                            </div>
                            <div class="ds-form-group" style="margin-bottom:0;">
                                <label class="ds-label">Per KG Rate (Rs.) *</label>
                                <input type="number" name="pkg_<?= $key ?>" class="ds-form-control" value="<?= $p['per_kg_rate'] ?>" min="0" step="5" required>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <button type="submit" name="save_pricing" class="btn-ds-primary" style="padding:12px 32px;">
                    <i class="fa fa-save"></i> Save Pricing
                </button>
            </form>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
