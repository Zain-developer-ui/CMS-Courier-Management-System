<?php
// includes/sidebar.php
$role = $_SESSION['user_role'] ?? 2;
$uname = $_SESSION['user_name'] ?? 'User';
$active = $active_page ?? '';

$role_labels = [1=>'Administrator', 2=>'Customer', 3=>'Delivery Agent', 4=>'Staff Member', 5=>'Delivery Boy'];
$role_colors = [1=>'#f85149', 2=>'#2f81f7', 3=>'#3fb950', 4=>'#d29922', 5=>'#ffa657'];
$role_label = $role_labels[$role] ?? 'User';
$role_color = $role_colors[$role] ?? '#2f81f7';
$depth = isset($sidebar_depth) ? $sidebar_depth : '';
?>
<!-- Mobile Overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
<aside class="ds-sidebar" id="dsSidebar">
    <div class="brand">
        <div class="logo-icon"><i class="fa fa-truck"></i></div>
        <div>
            <h5>FASTER</h5>
            <small>Courier Management</small>
        </div>
    </div>

    <div class="ds-user-info">
        <div class="avatar" style="background:<?= $role_color ?>22; color:<?= $role_color ?>; font-size:15px; font-weight:700;">
            <?= strtoupper(substr($uname,0,1)) ?>
        </div>
        <div>
            <div class="uname"><?= htmlspecialchars($uname) ?></div>
            <div class="urole" style="color:<?= $role_color ?>"><?= $role_label ?></div>
        </div>
    </div>

    <nav class="ds-nav">
        <?php if($role == 1): // ADMIN ?>
        <div class="nav-section">Main</div>
        <a href="<?= $depth ?>admin/dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= $depth ?>admin/couriers.php" class="<?= $active=='couriers'?'active':'' ?>"><i class="fa fa-boxes"></i> All Couriers</a>
        <a href="<?= $depth ?>admin/add_courier.php" class="<?= $active=='add'?'active':'' ?>"><i class="fa fa-plus-circle"></i> Add Courier</a>
        <div class="nav-section">Verification</div>
        <a href="<?= $depth ?>admin/user_verification.php" class="<?= $active=='user_verify'?'active':'' ?>"><i class="fa fa-user-check"></i> User Verification</a>
        <a href="<?= $depth ?>admin/courier_verification.php" class="<?= $active=='courier_verify'?'active':'' ?>"><i class="fa fa-clipboard-check"></i> Courier Verification</a>
        <div class="nav-section">User Management</div>
        <a href="<?= $depth ?>admin/users.php" class="<?= $active=='users'?'active':'' ?>"><i class="fa fa-users"></i> Manage Users</a>
        <a href="<?= $depth ?>admin/users.php?role=5" class="<?= ($active=='delivery_boys')?'active':'' ?>"><i class="fa fa-motorcycle"></i> Delivery Boys</a>
        <a href="<?= $depth ?>admin/add_user.php" class="<?= $active=='add_user'?'active':'' ?>"><i class="fa fa-user-plus"></i> Add Agent / Staff</a>
        <div class="nav-section">Operations</div>
        <a href="<?= $depth ?>admin/pricing.php" class="<?= $active=='pricing'?'active':'' ?>"><i class="fa fa-tags"></i> Pricing</a>
        <a href="<?= $depth ?>admin/contacts.php" class="<?= $active=='contacts'?'active':'' ?>"><i class="fa fa-envelope"></i> Messages</a>
        <a href="<?= $depth ?>admin/complaints.php" class="<?= $active=='complaints'?'active':'' ?>"><i class="fa fa-exclamation-circle"></i> Complaints</a>
        <a href="<?= $depth ?>admin/audit_log.php" class="<?= $active=='audit'?'active':'' ?>"><i class="fa fa-history"></i> Audit Log</a>
        <a href="<?= $depth ?>tracking.php" class="<?= $active=='tracking'?'active':'' ?>"><i class="fa fa-search-location"></i> Track Parcel</a>

        <?php elseif($role == 3): // AGENT ?>
        <div class="nav-section">Main</div>
        <a href="<?= $depth ?>agent/dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= $depth ?>agent/my_deliveries.php" class="<?= $active=='deliveries'?'active':'' ?>"><i class="fa fa-truck"></i> My Deliveries</a>
        <a href="<?= $depth ?>agent/add_courier.php" class="<?= $active=='add'?'active':'' ?>"><i class="fa fa-plus-circle"></i> Add Courier</a>
        <a href="<?= $depth ?>agent/update_status.php" class="<?= $active=='update'?'active':'' ?>"><i class="fa fa-sync-alt"></i> Update Status</a>
        <div class="nav-section">Staff Management</div>
        <a href="<?= $depth ?>agent/add_staff.php" class="<?= $active=='add_staff'?'active':'' ?>"><i class="fa fa-user-plus"></i> Add Staff</a>
        <div class="nav-section">Tools</div>
        <a href="<?= $depth ?>tracking.php" class="<?= $active=='tracking'?'active':'' ?>"><i class="fa fa-search-location"></i> Track Parcel</a>

        <?php elseif($role == 4): // STAFF ?>
        <div class="nav-section">Main</div>
        <a href="<?= $depth ?>staff/dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= $depth ?>staff/couriers.php" class="<?= $active=='couriers'?'active':'' ?>"><i class="fa fa-boxes"></i> Manage Couriers</a>
        <a href="<?= $depth ?>staff/add_courier.php" class="<?= $active=='add'?'active':'' ?>"><i class="fa fa-plus-circle"></i> Add Courier</a>
        <div class="nav-section">Tools</div>
        <a href="<?= $depth ?>tracking.php" class="<?= $active=='tracking'?'active':'' ?>"><i class="fa fa-search-location"></i> Track Parcel</a>

        <?php elseif($role == 5): // DELIVERY BOY ?>
        <div class="nav-section">Main</div>
        <a href="<?= $depth ?>delivery_boy/dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= $depth ?>delivery_boy/my_deliveries.php" class="<?= $active=='deliveries'?'active':'' ?>"><i class="fa fa-motorcycle"></i> My Deliveries</a>
        <a href="<?= $depth ?>delivery_boy/route_map.php" class="<?= $active=='map'?'active':'' ?>"><i class="fa fa-map-marked-alt"></i> Route Map</a>
        <a href="<?= $depth ?>delivery_boy/cash_collection.php" class="<?= $active=='cash'?'active':'' ?>"><i class="fa fa-money-bill-wave"></i> Cash Collection</a>
        <div class="nav-section">Tools</div>
        <a href="<?= $depth ?>tracking.php" class="<?= $active=='tracking'?'active':'' ?>"><i class="fa fa-search-location"></i> Track Parcel</a>

        <?php else: // USER (role 2) ?>
        <div class="nav-section">Main</div>
        <a href="<?= $depth ?>user/dashboard.php" class="<?= $active=='dashboard'?'active':'' ?>"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
        <a href="<?= $depth ?>user/book_courier.php" class="<?= $active=='book'?'active':'' ?>"><i class="fa fa-plus-circle"></i> Book Courier</a>
        <a href="<?= $depth ?>user/my_couriers.php" class="<?= $active=='couriers'?'active':'' ?>"><i class="fa fa-box"></i> My Couriers</a>
        <div class="nav-section">Tools</div>
        <a href="<?= $depth ?>user/complaints.php" class="<?= $active=='complaints'?'active':'' ?>"><i class="fa fa-exclamation-circle"></i> Complaints</a>
        <a href="<?= $depth ?>tracking.php" class="<?= $active=='tracking'?'active':'' ?>"><i class="fa fa-search-location"></i> Track Parcel</a>
        <?php endif; ?>

        <hr class="nav-divider">
        <a href="<?= $depth ?>user/profile.php" class="<?= $active=='profile'?'active':'' ?>"><i class="fa fa-user-circle"></i> My Profile</a>
        <a href="<?= $depth ?>index.php"><i class="fa fa-home"></i> Main Website</a>
        <a href="<?= $depth ?>logout.php" style="color:#f85149;"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </nav>
</aside>
<script>
function openSidebar(){
    document.getElementById('dsSidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('show');
}
function closeSidebar(){
    document.getElementById('dsSidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
}
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeSidebar(); });
// Auto-inject hamburger button into topbar
document.addEventListener('DOMContentLoaded', function(){
    var topbar = document.querySelector('.ds-topbar');
    if(topbar){
        var btn = document.createElement('button');
        btn.className = 'sidebar-toggle';
        btn.innerHTML = '<i class="fa fa-bars"></i>';
        btn.onclick = openSidebar;
        topbar.insertBefore(btn, topbar.firstChild);
    }
});
</script>
