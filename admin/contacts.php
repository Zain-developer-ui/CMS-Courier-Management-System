<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

if(isset($_GET['delete']) && is_numeric($_GET['delete'])){
    mysqli_query($con, "DELETE FROM contacts WHERE id=".(int)$_GET['delete']);
}

$contacts = mysqli_query($con, "SELECT * FROM contacts ORDER BY created_at DESC");
$active_page = 'contacts'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Messages - Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.contact-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.contact-card:hover{border-color:var(--accent);}
.contact-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.contact-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:10px 0;}
.contact-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.contact-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.contact-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <div><p class="page-title"><i class="fa fa-envelope" style="color:var(--accent);margin-right:8px;"></i>Contact Messages</p></div>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">
        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-envelope" style="color:var(--accent);margin-right:8px;"></i>All Messages</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($contacts) ?> messages</span>
            </div>
            <div class="ds-card-body">
            <?php if(mysqli_num_rows($contacts)>0): while($row=mysqli_fetch_assoc($contacts)): ?>
                <div class="contact-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div>
                            <div style="font-weight:600;color:#e6edf3;font-size:14px;"><?= htmlspecialchars($row['name']) ?></div>
                            <div class="meta"><i class="fa fa-envelope mr-1"></i><?= htmlspecialchars($row['email']) ?> &bull; <i class="fa fa-calendar-alt mr-1"></i><?= date('d M Y',strtotime($row['created_at'])) ?></div>
                        </div>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Subject</div>
                            <div class="val"><?= htmlspecialchars($row['subject']) ?></div>
                        </div>
                        <div class="info-item" style="flex:1;min-width:200px;">
                            <div class="lbl">Message</div>
                            <div class="val" style="color:var(--text-muted);font-weight:400;"><?= htmlspecialchars($row['message']) ?></div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div></div>
                        <a href="contacts.php?delete=<?= $row['id'] ?>" class="btn-ds-danger btn-ds-sm" onclick="return confirm('Delete this message?')"><i class="fa fa-trash"></i> Delete</a>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-envelope-open" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No messages yet.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management. All Rights Reserved.</div>
</div>
<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/js/bootstrap.bundle.min.js"></script>
</body>
</html>
