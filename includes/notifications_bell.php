<?php
// Notifications Bell — include in dashboard topbar
// Requires: $con, $_SESSION['user_id'], $sidebar_depth

// Create table if not exists
mysqli_query($con, "CREATE TABLE IF NOT EXISTS user_notifications(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    message TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$uid = $_SESSION['user_id'] ?? 0;
$depth = $sidebar_depth ?? '';

// Mark all read
if(isset($_GET['mark_notif_read'])){
    mysqli_query($con, "UPDATE user_notifications SET is_read=1 WHERE user_id=$uid");
    header("Location: ".$_SERVER['HTTP_REFERER']);
    exit;
}

$notifs = mysqli_query($con, "SELECT * FROM user_notifications WHERE user_id=$uid ORDER BY created_at DESC LIMIT 8");
$unread = mysqli_fetch_assoc(mysqli_query($con, "SELECT COUNT(*) c FROM user_notifications WHERE user_id=$uid AND is_read=0"))['c'];
$notif_rows = [];
while($n = mysqli_fetch_assoc($notifs)) $notif_rows[] = $n;
?>
<div style="position:relative;display:inline-block;" id="notifWrap">
    <button onclick="toggleNotif()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:18px;padding:6px 10px;position:relative;" title="Notifications">
        <i class="fa fa-bell"></i>
        <?php if($unread > 0): ?>
        <span style="position:absolute;top:2px;right:4px;background:var(--danger);color:#fff;border-radius:50%;width:16px;height:16px;font-size:9px;display:flex;align-items:center;justify-content:center;font-weight:700;"><?= $unread > 9 ? '9+' : $unread ?></span>
        <?php endif; ?>
    </button>
    <div id="notifDropdown" style="display:none;position:absolute;right:0;top:42px;width:320px;background:var(--card);border:1px solid var(--border);border-radius:12px;box-shadow:0 8px 32px rgba(0,0,0,.5);z-index:9999;">
        <div style="padding:14px 18px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
            <span style="font-weight:600;font-size:13px;color:var(--text-primary);">Notifications <?php if($unread): ?><span style="background:var(--danger);color:#fff;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $unread ?></span><?php endif; ?></span>
            <?php if($unread > 0): ?>
            <a href="?mark_notif_read=1" style="font-size:11px;color:var(--accent);">Mark all read</a>
            <?php endif; ?>
        </div>
        <div style="max-height:320px;overflow-y:auto;">
            <?php if(empty($notif_rows)): ?>
            <div style="padding:30px;text-align:center;color:var(--text-muted);font-size:13px;">
                <i class="fa fa-bell-slash" style="font-size:28px;display:block;margin-bottom:8px;opacity:.4;"></i>No notifications yet.
            </div>
            <?php else: foreach($notif_rows as $n): ?>
            <div style="padding:12px 18px;border-bottom:1px solid var(--border);<?= !$n['is_read'] ? 'background:rgba(47,129,247,.05);' : '' ?>">
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div style="width:32px;height:32px;border-radius:50%;background:<?= $n['is_read'] ? 'rgba(139,148,158,.1)' : 'rgba(47,129,247,.15)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fa fa-bell" style="font-size:12px;color:<?= $n['is_read'] ? 'var(--text-muted)' : 'var(--accent)' ?>;"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:12px;font-weight:600;color:var(--text-primary);"><?= htmlspecialchars($n['title']) ?></div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;"><?= htmlspecialchars($n['message']) ?></div>
                        <div style="font-size:10px;color:var(--text-muted);margin-top:4px;"><?= date('d M, h:i A', strtotime($n['created_at'])) ?></div>
                    </div>
                    <?php if(!$n['is_read']): ?><div style="width:7px;height:7px;border-radius:50%;background:var(--accent);flex-shrink:0;margin-top:4px;"></div><?php endif; ?>
                </div>
            </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<script>
function toggleNotif(){
    var d = document.getElementById('notifDropdown');
    d.style.display = d.style.display === 'none' ? 'block' : 'none';
}
document.addEventListener('click', function(e){
    if(!document.getElementById('notifWrap').contains(e.target))
        document.getElementById('notifDropdown').style.display = 'none';
});
</script>
