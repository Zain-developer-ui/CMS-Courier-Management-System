<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

// Create audit log table
mysqli_query($con,"CREATE TABLE IF NOT EXISTS audit_log(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    user_name VARCHAR(100),
    user_role TINYINT,
    action VARCHAR(100),
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY user_id(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Create notifications log table
mysqli_query($con,"CREATE TABLE IF NOT EXISTS notifications_log(
    id INT AUTO_INCREMENT PRIMARY KEY,
    courier_id INT DEFAULT NULL,
    type VARCHAR(50),
    phone VARCHAR(20),
    email VARCHAR(100),
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$filter = isset($_GET['f']) ? $_GET['f'] : 'all';
$where  = "1=1";
if($filter === 'courier') $where .= " AND action LIKE '%courier%'";
if($filter === 'user')    $where .= " AND action LIKE '%user%'";
if($filter === 'login')   $where .= " AND action LIKE '%login%'";

$logs  = mysqli_query($con,"SELECT * FROM audit_log WHERE $where ORDER BY created_at DESC LIMIT 200");
$total = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM audit_log"))['c'];

$role_colors=[1=>'#f85149',2=>'#2f81f7',3=>'#3fb950',4=>'#d29922'];
$role_labels=[1=>'Admin',2=>'User',3=>'Agent',4=>'Staff'];
$active_page='audit'; $sidebar_depth='../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Audit Log - FASTER</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.log-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:14px 18px;margin-bottom:10px;transition:border-color .2s;}
.log-card:hover{border-color:var(--accent);}
.log-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.log-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:8px 0;}
.log-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.log-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-history" style="color:var(--accent);margin-right:8px;"></i>Audit Log <span>/ System Activity</span></p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= $total ?> total records</span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <!-- Filter -->
        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="audit_log.php?f=all"     class="btn-ds-outline btn-ds-sm" style="<?= $filter=='all'?'border-color:var(--accent);color:var(--accent);':'' ?>"><i class="fa fa-list"></i> All</a>
            <a href="audit_log.php?f=courier" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='courier'?'border-color:var(--warning);color:var(--warning);':'' ?>"><i class="fa fa-box"></i> Courier Actions</a>
            <a href="audit_log.php?f=user"    class="btn-ds-outline btn-ds-sm" style="<?= $filter=='user'?'border-color:var(--success);color:var(--success);':'' ?>"><i class="fa fa-user"></i> User Actions</a>
            <a href="audit_log.php?f=login"   class="btn-ds-outline btn-ds-sm" style="<?= $filter=='login'?'border-color:var(--info);color:var(--info);':'' ?>"><i class="fa fa-sign-in-alt"></i> Login Activity</a>
        </div>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-history" style="color:var(--accent);margin-right:8px;"></i>Activity Log</h6>
                <span style="font-size:12px;color:var(--text-muted);">Last 200 records</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($logs)>0): while($r=mysqli_fetch_assoc($logs)):
                $ac = $r['action'];
                $ac_color = str_contains($ac,'login')?'#58a6ff':(str_contains($ac,'verify')?'#3fb950':(str_contains($ac,'reject')||str_contains($ac,'delete')?'#f85149':'#d29922'));
                $rcolor = $role_colors[$r['user_role']] ?? '#8b949e';
            ?>
                <div class="log-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:36px;height:36px;border-radius:50%;background:<?= $rcolor ?>22;color:<?= $rcolor ?>;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;">
                                <i class="fa fa-user"></i>
                            </div>
                            <div>
                                <div style="font-weight:600;color:#e6edf3;font-size:13px;"><?= htmlspecialchars($r['user_name'] ?? 'System') ?></div>
                                <div class="meta">
                                    <?php if($r['user_role']): ?>
                                    <span style="background:<?= $rcolor ?>22;color:<?= $rcolor ?>;padding:1px 7px;border-radius:10px;font-size:10px;font-weight:600;"><?= $role_labels[$r['user_role']] ?? 'Unknown' ?></span>
                                    <?php endif; ?>
                                    &bull; <i class="fa fa-clock mr-1"></i><?= date('d M Y, h:i A',strtotime($r['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                        <span style="color:<?= $ac_color ?>;font-size:12px;font-weight:600;background:<?= $ac_color ?>18;padding:3px 10px;border-radius:20px;"><?= htmlspecialchars($ac) ?></span>
                    </div>
                    <div class="row-info">
                        <?php if($r['description']): ?>
                        <div class="info-item" style="flex:1;min-width:200px;">
                            <div class="lbl">Description</div>
                            <div class="val" style="color:var(--text-muted);font-weight:400;"><?= htmlspecialchars($r['description']) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($r['ip_address']): ?>
                        <div class="info-item">
                            <div class="lbl">IP Address</div>
                            <div class="val" style="font-family:monospace;font-size:12px;"><?= htmlspecialchars($r['ip_address']) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-history" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No activity logged yet.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>
</body>
</html>
