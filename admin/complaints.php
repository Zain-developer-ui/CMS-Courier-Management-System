<?php
session_start();
include('../config.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1) { header("location: ../login.php"); exit; }

$success = $error = '';

// Reply + status update
if (isset($_POST['update_complaint'])) {
    $cid    = (int)$_POST['complaint_id'];
    $status = $_POST['status'];
    $reply  = mysqli_real_escape_string($con, trim($_POST['admin_reply']));
    $valid  = ['open', 'in_review', 'resolved', 'closed'];
    if (!in_array($status, $valid)) { $error = "Invalid status."; }
    else {
        mysqli_query($con, "UPDATE complaints SET status='$status', admin_reply='$reply' WHERE id=$cid");
        // Notify user
        $comp = mysqli_fetch_assoc(mysqli_query($con, "SELECT user_id, subject FROM complaints WHERE id=$cid"));
        if ($comp) {
            $msg = mysqli_real_escape_string($con, "Your complaint '{$comp['subject']}' status updated to: " . ucwords(str_replace('_', ' ', $status)));
            mysqli_query($con, "INSERT INTO user_notifications(user_id,title,message) VALUES({$comp['user_id']},'Complaint Update','$msg')");
        }
        $success = "Complaint updated successfully.";
    }
}

$sf = isset($_GET['status']) ? mysqli_real_escape_string($con, $_GET['status']) : '';
$sq = isset($_GET['q'])      ? mysqli_real_escape_string($con, $_GET['q'])      : '';
$show_fraud = isset($_GET['fraud']) && $_GET['fraud'] == '1';
$where = "1=1";
if ($show_fraud) $where .= " AND c.is_fraud=1";
else $where .= " AND (c.is_fraud IS NULL OR c.is_fraud=0)";
if ($sf) $where .= " AND c.status='$sf'";
if ($sq) $where .= " AND (c.subject LIKE '%$sq%' OR c.tracking_no LIKE '%$sq%' OR u.name LIKE '%$sq%')";

$complaints = mysqli_query($con, "SELECT c.*, u.name user_name, u.email user_email FROM complaints c JOIN users_tbl u ON c.user_id=u.id WHERE $where ORDER BY FIELD(c.status,'open','in_review','resolved','closed'), c.created_at DESC");

$stats = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) total, SUM(status='open' AND (is_fraud IS NULL OR is_fraud=0)) open_c, SUM(status='in_review' AND (is_fraud IS NULL OR is_fraud=0)) in_review, SUM(status='resolved' AND (is_fraud IS NULL OR is_fraud=0)) resolved, SUM(is_fraud=1) fraud_c FROM complaints"));
$fraud_count = $stats['fraud_c'] ?? 0;

$status_badge = ['open' => 'danger', 'in_review' => 'warning', 'resolved' => 'success', 'closed' => 'muted'];
$type_labels  = ['late_delivery' => 'Late Delivery', 'damaged' => 'Damaged Parcel', 'wrong_address' => 'Wrong Address', 'missing_item' => 'Missing Item', 'rude_behavior' => 'Rude Behavior', 'other' => 'Other'];
$active_page = 'complaints'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Complaints - Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:560px;padding:28px;position:relative;max-height:90vh;overflow-y:auto;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-exclamation-circle" style="color:var(--danger);margin-right:8px;"></i>Customer Complaints</p>
        <div class="topbar-right">
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if ($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if ($error):   ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-list"></i></div>
                <div class="stat-value"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Complaints</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fa fa-exclamation-circle"></i></div>
                <div class="stat-value"><?= $stats['open_c'] ?></div>
                <div class="stat-label">Open</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-clock"></i></div>
                <div class="stat-value"><?= $stats['in_review'] ?></div>
                <div class="stat-label">In Review</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-check-circle"></i></div>
                <div class="stat-value"><?= $stats['resolved'] ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <a href="complaints.php?fraud=1" style="text-decoration:none;">
            <div class="stat-card stat-danger" style="<?= $fraud_count>0?'border-color:#f85149;':'' ?>">
                <div class="stat-icon"><i class="fa fa-ban"></i></div>
                <div class="stat-value"><?= $fraud_count ?></div>
                <div class="stat-label">Fraud Flagged</div>
            </div></a>
        </div>
        <?php if($show_fraud): ?>
        <div class="ds-alert ds-alert-danger" style="margin-bottom:16px;">
            <i class="fa fa-ban mr-2"></i><strong>Showing Fraud-Flagged Complaints</strong> — These were blocked automatically.
            <a href="complaints.php" style="margin-left:12px;color:var(--danger);font-weight:600;">Show Normal</a>
        </div>
        <?php endif; ?>

        <!-- Filter -->
        <div class="ds-card" style="margin-bottom:20px;">
            <div class="ds-card-body" style="padding:14px 20px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div>
                        <label class="ds-label">Search</label>
                        <input type="text" name="q" class="ds-form-control" placeholder="Subject, tracking, customer..." value="<?= htmlspecialchars($sq) ?>" style="width:220px;">
                    </div>
                    <div>
                        <label class="ds-label">Status</label>
                        <select name="status" class="ds-form-control" style="width:160px;">
                            <option value="">All</option>
                            <?php foreach (['open', 'in_review', 'resolved', 'closed'] as $s): ?>
                            <option value="<?= $s ?>" <?= $sf == $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-ds-primary"><i class="fa fa-search"></i> Filter</button>
                    <a href="complaints.php" class="btn-ds-outline">Reset</a>
                </form>
            </div>
        </div>

        <!-- Table -->
        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--danger);margin-right:8px;"></i>All Complaints</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($complaints) ?> records</span>
            </div>
            <div style="overflow-x:auto;">
                <table class="ds-table">
                    <thead>
                        <tr><th>Date</th><th>Customer</th><th>Type</th><th>Subject</th><th>Tracking</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($complaints) > 0): while ($r = mysqli_fetch_assoc($complaints)): ?>
                        <tr>
                            <td style="font-size:12px;color:var(--text-muted);"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                            <td>
                                <div style="font-size:13px;font-weight:500;"><?= htmlspecialchars($r['user_name']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars($r['user_email']) ?></div>
                            </td>
                            <td><span class="badge-dark-muted" style="font-size:11px;"><?= $type_labels[$r['complaint_type']] ?? $r['complaint_type'] ?></span></td>
                            <td style="max-width:200px;">
                                <div style="font-size:13px;font-weight:500;"><?= htmlspecialchars($r['subject']) ?></div>
                                <div style="font-size:11px;color:var(--text-muted);"><?= htmlspecialchars(substr($r['description'], 0, 50)) ?>...</div>
                                <?php if(!empty($r['fraud_reason'])): ?>
                                <div style="font-size:11px;color:#f85149;margin-top:3px;"><i class="fa fa-ban mr-1"></i><?= htmlspecialchars($r['fraud_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['tracking_no']): ?>
                                <code style="color:var(--accent);background:rgba(47,129,247,.1);padding:2px 8px;border-radius:4px;font-size:11px;"><?= htmlspecialchars($r['tracking_no']) ?></code>
                                <?php else: ?><span style="color:var(--text-muted);">—</span><?php endif; ?>
                            </td>
                            <td><span class="badge-dark-<?= $status_badge[$r['status']] ?>"><?= ucwords(str_replace('_', ' ', $r['status'])) ?></span></td>
                            <td>
                                <button onclick="openReply(<?= $r['id'] ?>,'<?= htmlspecialchars(addslashes($r['subject'])) ?>','<?= $r['status'] ?>','<?= htmlspecialchars(addslashes($r['admin_reply'] ?? '')) ?>','<?= htmlspecialchars(addslashes($r['description'])) ?>')" class="btn-ds-primary btn-ds-sm">
                                    <i class="fa fa-reply"></i> Reply
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted);">No complaints found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Reply Modal -->
<div class="modal-overlay" id="replyModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:4px;"><i class="fa fa-reply" style="color:var(--accent);margin-right:8px;"></i>Reply to Complaint</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:16px;" id="modalSubject"></p>
        <div id="modalDesc" style="background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:8px;padding:12px;font-size:12px;color:var(--text-muted);margin-bottom:16px;max-height:100px;overflow-y:auto;"></div>
        <form method="POST">
            <input type="hidden" name="complaint_id" id="modalCid">
            <div class="ds-form-group">
                <label class="ds-label">Update Status</label>
                <select name="status" id="modalStatus" class="ds-form-control" required>
                    <option value="open">Open</option>
                    <option value="in_review">In Review</option>
                    <option value="resolved">Resolved</option>
                    <option value="closed">Closed</option>
                </select>
            </div>
            <div class="ds-form-group">
                <label class="ds-label">Admin Reply</label>
                <textarea name="admin_reply" id="modalReply" class="ds-form-control" rows="4" placeholder="Write your reply to the customer..."></textarea>
            </div>
            <div style="display:flex;gap:10px;">
                <button type="submit" name="update_complaint" class="btn-ds-primary"><i class="fa fa-save"></i> Save & Notify</button>
                <button type="button" onclick="closeModal()" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openReply(id, subject, status, reply, desc) {
    document.getElementById('modalCid').value = id;
    document.getElementById('modalSubject').textContent = subject;
    document.getElementById('modalStatus').value = status;
    document.getElementById('modalReply').value = reply;
    document.getElementById('modalDesc').textContent = desc;
    document.getElementById('replyModal').classList.add('open');
}
function closeModal() { document.getElementById('replyModal').classList.remove('open'); }
document.getElementById('replyModal').addEventListener('click', function(e) { if (e.target === this) closeModal(); });
</script>
</body>
</html>
