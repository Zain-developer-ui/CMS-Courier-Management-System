<?php
session_start();
include('../config.php');
include('../includes/audit.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

$success = $error = '';

// Delete
if(isset($_GET['delete']) && is_numeric($_GET['delete'])){
    $did = (int)$_GET['delete'];
    if($did != $_SESSION['user_id']){
        $dc = mysqli_prepare($con, "DELETE FROM couriers WHERE user_id=?");
        mysqli_stmt_bind_param($dc,"i",$did); mysqli_stmt_execute($dc);
        $d = mysqli_prepare($con, "DELETE FROM users_tbl WHERE id=? AND id_role != 1");
        mysqli_stmt_bind_param($d,"i",$did); mysqli_stmt_execute($d);
        auditLog($con, 'user_deleted', 'Deleted user ID: '.$did);
        $success = "User deleted.";
    } else { $error = "You cannot delete your own account."; }
}

// Verify / Unverify
if (isset($_GET['verify']) && is_numeric($_GET['verify'])) {

    $id = (int) $_GET['verify']; // 👈 variable mein store (important)

    $v = mysqli_prepare($con, "UPDATE users_tbl SET is_verified=1, verified_at=NOW() WHERE id=? AND id_role != 1");

    if ($v) {
        mysqli_stmt_bind_param($v, "i", $id);
        mysqli_stmt_execute($v);

        if (mysqli_stmt_affected_rows($v) > 0) {
            auditLog($con, 'user_verified', 'Verified user ID: '.$id);
            $success = "User verified successfully.";
        } else {
            $error = "User not found or already verified.";
        }

        mysqli_stmt_close($v);
    } else {
        $error = "Query preparation failed.";
    }
}
if (isset($_GET['unverify']) && is_numeric($_GET['unverify'])) {

    $id = (int) $_GET['unverify']; // 👈 variable mein store

    $uv = mysqli_prepare($con, "UPDATE users_tbl SET is_verified=0, verified_at=NULL WHERE id=? AND id_role != 1");

    if ($uv) {
        mysqli_stmt_bind_param($uv, "i", $id);
        mysqli_stmt_execute($uv);

        if (mysqli_stmt_affected_rows($uv) > 0) {
            auditLog($con, 'user_unverified', 'Unverified user ID: '.$id);
            $success = "User unverified.";
        } else {
            $error = "User not found or already unverified.";
        }

        mysqli_stmt_close($uv);
    } else {
        $error = "Query preparation failed.";
    }
}

// Change role
if(isset($_POST['change_role'])){
    $uid  = (int)$_POST['uid'];
    $role = (int)$_POST['new_role'];
    if(in_array($role,[2,3,4,5]) && $uid != $_SESSION['user_id']){
        $cr = mysqli_prepare($con, "UPDATE users_tbl SET id_role=? WHERE id=? AND id_role != 1");
        mysqli_stmt_bind_param($cr,"ii",$role,$uid); mysqli_stmt_execute($cr);
        $success = "Role updated successfully.";
    }
}

// Filter
$filter  = isset($_GET['role']) && is_numeric($_GET['role']) ? (int)$_GET['role'] : 0;
$vfilter = isset($_GET['vf']) ? $_GET['vf'] : '';
$where   = "WHERE u.id_role != 1";
if($filter) $where .= " AND u.id_role=$filter";
if($vfilter === 'pending')  $where .= " AND (u.is_verified=0 OR u.is_verified IS NULL)";
if($vfilter === 'verified') $where .= " AND u.is_verified=1";

$users = mysqli_query($con, "SELECT u.*, r.role_name FROM users_tbl u JOIN roles r ON u.id_role=r.id_role $where ORDER BY u.created_at DESC");
$pending_count = mysqli_fetch_assoc(mysqli_query($con,"SELECT COUNT(*) c FROM users_tbl WHERE (is_verified=0 OR is_verified IS NULL) AND id_role != 1"))['c'];

$active_page = 'users'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Manage Users - Admin</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;padding:16px;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:540px;max-height:90vh;overflow-y:auto;padding:24px;position:relative;}
.modal-close{position:absolute;top:14px;right:14px;background:none;border:none;color:#8b949e;font-size:18px;cursor:pointer;}
.drow{display:flex;gap:10px;margin-bottom:12px;align-items:flex-start;}
.dlbl{font-size:11px;font-weight:600;text-transform:uppercase;color:#8b949e;min-width:110px;padding-top:2px;flex-shrink:0;}
.dval{font-size:13px;color:#e6edf3;flex:1;word-break:break-word;}
.user-card{background:var(--bg-card);border:1px solid var(--border);border-radius:12px;padding:16px 18px;margin-bottom:12px;transition:border-color .2s;}
.user-card:hover{border-color:var(--accent);}
.user-card .meta{font-size:11px;color:var(--text-muted);margin-top:2px;}
.user-card .row-info{display:flex;gap:20px;flex-wrap:wrap;margin:10px 0;}
.user-card .info-item .lbl{font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;}
.user-card .info-item .val{font-size:13px;color:var(--text-primary);font-weight:500;}
.user-card .card-footer{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--border);margin-top:10px;}
.user-avatar{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:700;flex-shrink:0;}
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>

<div class="ds-main">
    <div class="ds-topbar">
        <div><p class="page-title"><i class="fa fa-users" style="color:var(--accent);margin-right:8px;"></i>Manage Users</p></div>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);display:none;" class="d-md-inline"><?= date('D, d M Y') ?></span>
            <?php include('../includes/notifications_bell.php'); ?>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>

    <div class="ds-content">
        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

        <!-- Filters + Add Button -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;gap:6px;flex-wrap:wrap;">
                <a href="users.php" class="btn-ds-outline btn-ds-sm" style="<?= (!$filter&&!$vfilter)?'border-color:var(--accent);color:var(--accent);':'' ?>">All</a>
                <a href="users.php?role=2" class="btn-ds-outline btn-ds-sm" style="<?= $filter==2?'border-color:var(--info);color:var(--info);':'' ?>"><i class="fa fa-user mr-1"></i>Customers</a>
                <a href="users.php?role=3" class="btn-ds-outline btn-ds-sm" style="<?= $filter==3?'border-color:var(--success);color:var(--success);':'' ?>"><i class="fa fa-user-tie mr-1"></i>Agents</a>
                <a href="users.php?role=4" class="btn-ds-outline btn-ds-sm" style="<?= $filter==4?'border-color:var(--warning);color:var(--warning);':'' ?>"><i class="fa fa-id-badge mr-1"></i>Staff</a>
                <a href="users.php?role=5" class="btn-ds-outline btn-ds-sm" style="<?= $filter==5?'border-color:var(--orange);color:var(--orange);':'' ?>"><i class="fa fa-motorcycle mr-1"></i>Delivery Boys</a>
                <a href="users.php?vf=pending" class="btn-ds-outline btn-ds-sm" style="<?= $vfilter=='pending'?'border-color:var(--warning);color:var(--warning);':'' ?>">
                    <i class="fa fa-clock mr-1"></i>Pending<?php if($pending_count>0): ?> <span style="background:var(--warning);color:#000;border-radius:10px;padding:1px 6px;font-size:10px;"><?= $pending_count ?></span><?php endif; ?>
                </a>
                <a href="users.php?vf=verified" class="btn-ds-outline btn-ds-sm" style="<?= $vfilter=='verified'?'border-color:var(--success);color:var(--success);':'' ?>"><i class="fa fa-check-circle mr-1"></i>Verified</a>
            </div>
            <a href="add_user.php" class="btn-ds-primary btn-ds-sm"><i class="fa fa-user-plus"></i> Add User</a>
        </div>

        <?php
        $rows = [];
        while($row = mysqli_fetch_assoc($users)) $rows[] = $row;
        $rc_map = ['2'=>'info','3'=>'success','4'=>'warning','5'=>'orange'];
        $role_colors = ['2'=>'#58a6ff','3'=>'#3fb950','4'=>'#d29922','5'=>'#ffa657'];
        ?>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-list" style="color:var(--accent);margin-right:8px;"></i>Users List</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= count($rows) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php if(count($rows)>0): foreach($rows as $row):
                $acolor = $role_colors[$row['id_role']] ?? '#8b949e';
            ?>
                <div class="user-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div class="user-avatar" style="background:<?= $acolor ?>22;color:<?= $acolor ?>;"><?= strtoupper(substr($row['name'],0,1)) ?></div>
                            <div>
                                <div style="font-weight:600;color:#e6edf3;font-size:14px;"><?= htmlspecialchars($row['name']) ?></div>
                                <div class="meta"><i class="fa fa-envelope mr-1"></i><?= htmlspecialchars($row['email']) ?></div>
                            </div>
                        </div>
                        <?php if($row['is_verified']): ?>
                            <span class="badge-dark-success"><i class="fa fa-check-circle mr-1"></i>Verified</span>
                        <?php else: ?>
                            <span class="badge-dark-warning"><i class="fa fa-clock mr-1"></i>Pending</span>
                        <?php endif; ?>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Role</div>
                            <div class="val"><span class="badge-dark-<?= $rc_map[$row['id_role']]??'muted' ?>"><?= ucfirst($row['role_name']) ?></span></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Phone</div>
                            <div class="val"><?= htmlspecialchars($row['phone']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Joined</div>
                            <div class="val"><?= $row['created_at'] ? date('d M Y',strtotime($row['created_at'])) : 'N/A' ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Change Role</div>
                            <div class="val">
                                <form method="POST" style="display:flex;gap:6px;align-items:center;">
                                    <input type="hidden" name="uid" value="<?= $row['id'] ?>">
                                    <select name="new_role" class="ds-form-control" style="padding:4px 8px;font-size:12px;width:auto;">
                                        <option value="2" <?= $row['id_role']==2?'selected':'' ?>>Customer</option>
                                        <option value="3" <?= $row['id_role']==3?'selected':'' ?>>Agent</option>
                                        <option value="4" <?= $row['id_role']==4?'selected':'' ?>>Staff</option>
                                        <option value="5" <?= $row['id_role']==5?'selected':'' ?>>Delivery Boy</option>
                                    </select>
                                    <button type="submit" name="change_role" class="btn-ds-outline btn-ds-sm"><i class="fa fa-save"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <button onclick="showDetail(<?= htmlspecialchars(json_encode($row)) ?>)" class="btn-ds-outline btn-ds-sm"><i class="fa fa-eye"></i> View</button>
                            <?php if(!$row['is_verified']): ?>
                            <a href="users.php?verify=<?= $row['id'] ?>&role=<?= $filter ?>&vf=<?= $vfilter ?>" class="btn-ds-primary btn-ds-sm"><i class="fa fa-check"></i> Verify</a>
                            <?php else: ?>
                            <a href="users.php?unverify=<?= $row['id'] ?>&role=<?= $filter ?>&vf=<?= $vfilter ?>" class="btn-ds-outline btn-ds-sm"><i class="fa fa-times"></i> Unverify</a>
                            <?php endif; ?>
                            <a href="users.php?delete=<?= $row['id'] ?>" class="btn-ds-danger btn-ds-sm" onclick="return confirm('Delete <?= htmlspecialchars(addslashes($row['name'])) ?>?')"><i class="fa fa-trash"></i> Delete</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-users" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No users found.
                </div>
            <?php endif; ?>
            </div>
        </div>

    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- Detail Modal -->
<div class="modal-overlay" id="userModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal()"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:20px;"><i class="fa fa-user-circle" style="color:var(--accent);margin-right:8px;"></i>User Details</h5>
        <div id="modalContent"></div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
<?php include('../includes/toast.php'); ?>
<script>
function showDetail(u){
    var roles={2:'Customer',3:'Delivery Agent',4:'Staff Member',5:'Delivery Boy'};
    var rc={2:'#58a6ff',3:'#3fb950',4:'#d29922',5:'#ffa657'};
    var color=rc[u.id_role]||'#8b949e';
    var vstatus=u.is_verified==1
        ?'<span style="background:rgba(63,185,80,.15);color:#3fb950;border:1px solid rgba(63,185,80,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-check-circle"></i> Verified</span>'
        :'<span style="background:rgba(210,153,34,.15);color:#d29922;border:1px solid rgba(210,153,34,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-clock"></i> Pending</span>';

    var html='<div style="display:flex;align-items:center;gap:14px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #30363d;">'
        +'<div style="width:52px;height:52px;border-radius:50%;background:'+color+'22;color:'+color+';display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:700;flex-shrink:0;">'+u.name.charAt(0).toUpperCase()+'</div>'
        +'<div><div style="font-size:16px;font-weight:600;color:#e6edf3;">'+u.name+'</div><div style="font-size:12px;color:'+color+';">'+(roles[u.id_role]||'User')+'</div></div></div>';

    [['Status',vstatus],['Email',u.email],['Phone',u.phone],['CNIC',u.cnic||'<span style="color:#f85149;">Not provided</span>'],['Address',u.address||'N/A'],
     ['City',u.city||'N/A'],['Joined',u.created_at?u.created_at.substring(0,10):'N/A']].forEach(function(r){
        html+='<div class="drow"><span class="dlbl">'+r[0]+'</span><span class="dval">'+r[1]+'</span></div>';
    });
    if(u.verified_at) html+='<div class="drow"><span class="dlbl">Verified On</span><span class="dval">'+u.verified_at.substring(0,10)+'</span></div>';
    // Staff extra fields
    if(u.license_no) html+='<div class="drow"><span class="dlbl">License No</span><span class="dval" style="font-family:monospace;">'+u.license_no+'</span></div>';
    if(u.vehicle_no) html+='<div class="drow"><span class="dlbl">Vehicle No</span><span class="dval">'+u.vehicle_no+'</span></div>';
    if(u.emergency_contact) html+='<div class="drow"><span class="dlbl">Emergency</span><span class="dval">'+u.emergency_contact+'</span></div>';

    // CNIC image
    if(u.cnic_img){
        html+='<div class="drow" style="flex-direction:column;"><span class="dlbl" style="margin-bottom:8px;">CNIC Photo</span>';
        html+='<img src="../uploads/docs/'+u.cnic_img+'" style="max-width:100%;border-radius:8px;border:1px solid #30363d;">';
        html+='</div>';
    }
    // License image
    if(u.license_img){
        html+='<div class="drow" style="flex-direction:column;"><span class="dlbl" style="margin-bottom:8px;">License Photo</span>';
        html+='<img src="../uploads/docs/'+u.license_img+'" style="max-width:100%;border-radius:8px;border:1px solid #30363d;">';
        html+='</div>';
    }

    if(u.address_proof){
        var ext=u.address_proof.split('.').pop().toLowerCase();
        html+='<div class="drow" style="flex-direction:column;"><span class="dlbl" style="margin-bottom:8px;">Address Proof</span>';
        if(['jpg','jpeg','png'].indexOf(ext)>=0) html+='<img src="../uploads/proofs/'+u.address_proof+'" style="max-width:100%;border-radius:8px;border:1px solid #30363d;">';
        else html+='<a href="../uploads/proofs/'+u.address_proof+'" target="_blank" style="color:var(--accent);"><i class="fa fa-file-pdf mr-1"></i>View PDF</a>';
        html+='</div>';
    }

    html+='<div style="margin-top:16px;padding-top:16px;border-top:1px solid #30363d;display:flex;gap:8px;flex-wrap:wrap;">';
    if(u.is_verified==0) html+='<a href="users.php?verify='+u.id+'" style="background:var(--accent);color:#fff;padding:9px 18px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><i class="fa fa-check mr-1"></i>Verify</a>';
    else html+='<a href="users.php?unverify='+u.id+'" style="background:rgba(210,153,34,.15);color:#d29922;border:1px solid rgba(210,153,34,.3);padding:9px 18px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><i class="fa fa-times mr-1"></i>Unverify</a>';
    html+='<a href="users.php?delete='+u.id+'" onclick="return confirm(\'Delete this user?\')" style="background:rgba(248,81,73,.15);color:#f85149;border:1px solid rgba(248,81,73,.3);padding:9px 18px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><i class="fa fa-trash mr-1"></i>Delete</a>';
    html+='</div>';

    document.getElementById('modalContent').innerHTML=html;
    document.getElementById('userModal').classList.add('open');
    return false;
}
function closeModal(){ document.getElementById('userModal').classList.remove('open'); }
document.getElementById('userModal').addEventListener('click',function(e){ if(e.target===this) closeModal(); });
</script>
</body>
</html>
