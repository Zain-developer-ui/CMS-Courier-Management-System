<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }

// Auto-add columns - REMOVED (columns already exist in schema)

$success = $error = '';
$me = $_SESSION['user_id'];

// Verify
if(isset($_GET['verify']) && is_numeric($_GET['verify'])){
    $vid = (int)$_GET['verify'];
    $vstmt = mysqli_prepare($con, "UPDATE users_tbl SET is_verified=1, verified_at=NOW(), rejection_reason=NULL WHERE id=? AND id_role != 1");
    mysqli_stmt_bind_param($vstmt, "i", $vid);
    mysqli_stmt_execute($vstmt);
    $success = "User account verified successfully.";
}

// Reject
if(isset($_POST['reject'])){
    $rid    = (int)$_POST['reject_id'];
    $reason = trim($_POST['reason']);
    $rstmt  = mysqli_prepare($con, "UPDATE users_tbl SET is_verified=2, rejection_reason=? WHERE id=? AND id_role != 1");
    mysqli_stmt_bind_param($rstmt, "si", $reason, $rid);
    mysqli_stmt_execute($rstmt);
    $success = "User account rejected with reason.";
}

// Filter
$filter = isset($_GET['f']) ? $_GET['f'] : 'pending';
$where  = "WHERE u.id_role != 1";
if($filter === 'pending')  $where .= " AND (u.is_verified=0 OR u.is_verified IS NULL)";
if($filter === 'verified') $where .= " AND u.is_verified=1";
if($filter === 'rejected') $where .= " AND u.is_verified=2";

$stmt_users = mysqli_prepare($con, "SELECT u.*, r.role_name FROM users_tbl u JOIN roles r ON u.id_role=r.id_role $where ORDER BY u.created_at DESC");
mysqli_stmt_execute($stmt_users);
$users = mysqli_stmt_get_result($stmt_users);

$counts = mysqli_fetch_assoc(mysqli_query($con, "SELECT
    SUM(id_role!=1) as total,
    SUM(id_role!=1 AND (is_verified=0 OR is_verified IS NULL)) as pending,
    SUM(id_role!=1 AND is_verified=1) as verified,
    SUM(id_role!=1 AND is_verified=2) as rejected
FROM users_tbl"));
$pending_count = $counts['pending']; $verified_count = $counts['verified']; $total_count = $counts['total']; $rejected_count = $counts['rejected'] ?? 0;

$active_page = 'user_verify'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>User Verification - FASTER</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<style>
.modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal-box{background:#1c2128;border:1px solid #30363d;border-radius:16px;width:100%;max-width:600px;max-height:90vh;overflow-y:auto;padding:28px;position:relative;}
.modal-close{position:absolute;top:16px;right:16px;background:none;border:none;color:#8b949e;font-size:20px;cursor:pointer;}
.modal-close:hover{color:#f85149;}
.proof-img{max-width:100%;border-radius:8px;border:1px solid #30363d;margin-top:8px;}
.drow{display:flex;gap:12px;margin-bottom:12px;align-items:flex-start;}
.dlabel{font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;color:#8b949e;min-width:110px;padding-top:2px;}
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
        <p class="page-title"><i class="fa fa-user-check" style="color:var(--accent);margin-right:8px;"></i>User Verification</p>
        <div class="topbar-right">
            <span style="font-size:12px;color:var(--text-muted);"><?= date('D, d M Y') ?></span>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

        <?php if($success): ?><div class="ds-alert ds-alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
        <?php if($error): ?><div class="ds-alert ds-alert-danger"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
            <div class="stat-card stat-blue">
                <div class="stat-icon"><i class="fa fa-users"></i></div>
                <div class="stat-value"><?= $total_count ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-icon"><i class="fa fa-clock"></i></div>
                <div class="stat-value"><?= $pending_count ?></div>
                <div class="stat-label">Pending Verification</div>
            </div>
            <div class="stat-card stat-green">
                <div class="stat-icon"><i class="fa fa-user-check"></i></div>
                <div class="stat-value"><?= $verified_count ?></div>
                <div class="stat-label">Verified Users</div>
            </div>
            <div class="stat-card stat-danger">
                <div class="stat-icon"><i class="fa fa-user-times"></i></div>
                <div class="stat-value"><?= $rejected_count ?></div>
                <div class="stat-label">Rejected Users</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
            <a href="user_verification.php?f=all" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='all'?'border-color:var(--accent);color:var(--accent);':'' ?>"><i class="fa fa-list"></i> All (<?= $total_count ?>)</a>
            <a href="user_verification.php?f=pending" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='pending'?'border-color:var(--warning);color:var(--warning);':'' ?>">
                <i class="fa fa-clock"></i> Pending
                <?php if($pending_count>0): ?><span style="background:var(--warning);color:#000;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $pending_count ?></span><?php endif; ?>
            </a>
            <a href="user_verification.php?f=verified" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='verified'?'border-color:var(--success);color:var(--success);':'' ?>"><i class="fa fa-check-circle"></i> Verified (<?= $verified_count ?>)</a>
            <a href="user_verification.php?f=rejected" class="btn-ds-outline btn-ds-sm" style="<?= $filter=='rejected'?'border-color:var(--danger);color:var(--danger);':'' ?>">
                <i class="fa fa-times-circle"></i> Rejected
                <?php if($rejected_count>0): ?><span style="background:var(--danger);color:#fff;border-radius:10px;padding:1px 7px;font-size:10px;margin-left:4px;"><?= $rejected_count ?></span><?php endif; ?>
            </a>
        </div>

        <div class="ds-card">
            <div class="ds-card-header">
                <h6><i class="fa fa-id-card" style="color:var(--accent);margin-right:8px;"></i>User Accounts</h6>
                <span style="font-size:12px;color:var(--text-muted);"><?= mysqli_num_rows($users) ?> records</span>
            </div>
            <div class="ds-card-body">
            <?php
            $rc=['2'=>'info','3'=>'success','4'=>'warning'];
            $avatar_colors=['2'=>'#58a6ff','3'=>'#3fb950','4'=>'#d29922'];
            if(mysqli_num_rows($users)>0): while($row=mysqli_fetch_assoc($users)):
            $acolor=$avatar_colors[$row['id_role']]??'#8b949e';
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
                        <?php if($row['is_verified']==1): ?>
                            <span class="badge-dark-success"><i class="fa fa-check-circle mr-1"></i>Verified</span>
                        <?php elseif($row['is_verified']==2): ?>
                            <span class="badge-dark-danger"><i class="fa fa-times-circle mr-1"></i>Rejected</span>
                        <?php else: ?>
                            <span class="badge-dark-warning"><i class="fa fa-clock mr-1"></i>Pending</span>
                        <?php endif; ?>
                    </div>
                    <div class="row-info">
                        <div class="info-item">
                            <div class="lbl">Role</div>
                            <div class="val"><span class="badge-dark-<?= $rc[$row['id_role']]??'muted' ?>"><?= ucfirst($row['role_name']) ?></span></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Phone</div>
                            <div class="val"><?= htmlspecialchars($row['phone']) ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">CNIC</div>
                            <div class="val" style="font-family:monospace;"><?= $row['cnic'] ? htmlspecialchars($row['cnic']) : '<span style="color:#f85149;">Not provided</span>' ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Registered</div>
                            <div class="val"><?= $row['created_at'] ? date('d M Y', strtotime($row['created_at'])) : 'N/A' ?></div>
                        </div>
                        <div class="info-item">
                            <div class="lbl">Address Proof</div>
                            <div class="val">
                                <?php if($row['address_proof']): ?>
                                    <a href="#" onclick="viewProof('<?= htmlspecialchars($row['address_proof']) ?>','<?= htmlspecialchars($row['name']) ?>')" style="color:var(--accent);font-size:12px;"><i class="fa fa-file-alt mr-1"></i>View Document</a>
                                <?php else: ?>
                                    <span style="color:#f85149;font-size:12px;"><i class="fa fa-times-circle mr-1"></i>Not uploaded</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if($row['is_verified']==1 && $row['verified_at']): ?>
                        <div class="info-item">
                            <div class="lbl">Verified On</div>
                            <div class="val"><?= date('d M Y', strtotime($row['verified_at'])) ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if($row['is_verified']==2 && $row['rejection_reason']): ?>
                        <div class="info-item">
                            <div class="lbl">Reject Reason</div>
                            <div class="val" style="color:#f85149;"><?= htmlspecialchars(substr($row['rejection_reason'],0,40)) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer">
                        <div style="display:flex;gap:8px;flex-wrap:wrap;">
                            <a href="#" onclick="viewUser(<?= htmlspecialchars(json_encode($row)) ?>)" class="btn-ds-outline btn-ds-sm"><i class="fa fa-eye"></i> View</a>
                            <?php if(!$row['is_verified']): ?>
                            <a href="user_verification.php?verify=<?= $row['id'] ?>&f=<?= $filter ?>" class="btn-ds-primary btn-ds-sm" onclick="return confirm('Verify <?= htmlspecialchars(addslashes($row['name'])) ?>?')"><i class="fa fa-check"></i> Verify</a>
                            <button onclick="openReject(<?= $row['id'] ?>,'<?= htmlspecialchars(addslashes($row['name'])) ?>')" class="btn-ds-danger btn-ds-sm"><i class="fa fa-times"></i> Reject</button>
                            <?php else: ?>
                            <a href="user_verification.php?verify=<?= $row['id'] ?>&unverify=1&f=<?= $filter ?>" class="btn-ds-outline btn-ds-sm" onclick="return confirm('Revoke verification?')"><i class="fa fa-undo"></i> Revoke</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; else: ?>
                <div style="text-align:center;padding:60px;color:#8b949e;">
                    <i class="fa fa-check-double" style="font-size:40px;display:block;margin-bottom:12px;opacity:.3;"></i>
                    No <?= $filter ?> users found.
                </div>
            <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<!-- User Detail Modal -->
<div class="modal-overlay" id="userModal">
    <div class="modal-box">
        <button class="modal-close" onclick="closeModal('userModal')"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:20px;"><i class="fa fa-user-circle" style="color:var(--accent);margin-right:8px;"></i>User Details</h5>
        <div id="userModalContent"></div>
    </div>
</div>

<!-- Proof Modal -->
<div class="modal-overlay" id="proofModal">
    <div class="modal-box" style="max-width:700px;">
        <button class="modal-close" onclick="closeModal('proofModal')"><i class="fa fa-times"></i></button>
        <h5 style="color:#e6edf3;margin-bottom:16px;" id="proofTitle"><i class="fa fa-id-card" style="color:var(--accent);margin-right:8px;"></i>Address Proof</h5>
        <div id="proofContent"></div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal-overlay" id="rejectModal">
    <div class="modal-box" style="max-width:480px;">
        <button class="modal-close" onclick="closeModal('rejectModal')"><i class="fa fa-times"></i></button>
        <h5 style="color:#f85149;margin-bottom:16px;"><i class="fa fa-times-circle mr-2"></i>Reject Account</h5>
        <p style="color:#8b949e;font-size:13px;margin-bottom:16px;">Rejecting account of: <strong style="color:#e6edf3;" id="rejectName"></strong></p>
        <form method="POST">
            <input type="hidden" name="reject_id" id="rejectId">
            <div class="ds-form-group">
                <label class="ds-label">Reason for Rejection *</label>
                <select name="reason" class="ds-form-control" id="rejectReasonSelect" onchange="toggleCustomReason(this)" required>
                    <option value="">-- Select Reason --</option>
                    <option value="Invalid CNIC number provided">Invalid CNIC number</option>
                    <option value="Address proof document is unclear or invalid">Address proof unclear/invalid</option>
                    <option value="Address proof document not uploaded">Address proof not uploaded</option>
                    <option value="Duplicate account detected">Duplicate account</option>
                    <option value="Incomplete information provided">Incomplete information</option>
                    <option value="other">Other (specify below)</option>
                </select>
            </div>
            <div class="ds-form-group" id="customReasonDiv" style="display:none;">
                <label class="ds-label">Custom Reason</label>
                <textarea name="custom_reason" id="customReason" class="ds-form-control" rows="2" placeholder="Enter reason..."></textarea>
            </div>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="submit" name="reject" class="btn-ds-danger"><i class="fa fa-times"></i> Confirm Reject</button>
                <button type="button" onclick="closeModal('rejectModal')" class="btn-ds-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function closeModal(id){ document.getElementById(id).classList.remove('open'); }
document.querySelectorAll('.modal-overlay').forEach(function(m){ m.addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); }); });

function viewUser(u){
    var roles={2:'Customer',3:'Delivery Agent',4:'Staff Member'};
    var rc={2:'#58a6ff',3:'#3fb950',4:'#d29922'};
    var color=rc[u.id_role]||'#8b949e';
    var status=u.is_verified==1
        ?'<span style="background:rgba(63,185,80,.15);color:#3fb950;border:1px solid rgba(63,185,80,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-check-circle"></i> Verified</span>'
        :'<span style="background:rgba(210,153,34,.15);color:#d29922;border:1px solid rgba(210,153,34,.3);padding:3px 10px;border-radius:20px;font-size:12px;"><i class="fa fa-clock"></i> Pending</span>';
    var html='<div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid #30363d;">'
        +'<div style="width:56px;height:56px;border-radius:50%;background:'+color+'22;color:'+color+';display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:700;">'+u.name.charAt(0).toUpperCase()+'</div>'
        +'<div><div style="font-size:17px;font-weight:600;color:#e6edf3;">'+u.name+'</div><div style="font-size:12px;color:'+color+';">'+(roles[u.id_role]||'User')+'</div></div></div>';
    var rows=[['Status',status],['Email',u.email],['Phone',u.phone],['CNIC',u.cnic||'<span style="color:#f85149;">Not provided</span>'],['Address',u.address],['Registered',u.created_at?u.created_at.substring(0,10):'N/A']];
    if(u.verified_at) rows.push(['Verified On',u.verified_at.substring(0,10)]);
    if(u.rejection_reason) rows.push(['Rejection Reason','<span style="color:#f85149;">'+u.rejection_reason+'</span>']);
    rows.forEach(function(r){ html+='<div class="drow"><span class="dlabel">'+r[0]+'</span><span class="dval">'+r[1]+'</span></div>'; });
    if(u.address_proof){
        var ext=u.address_proof.split('.').pop().toLowerCase();
        html+='<div class="drow" style="flex-direction:column;"><span class="dlabel" style="margin-bottom:8px;">Address Proof</span>';
        if(['jpg','jpeg','png'].indexOf(ext)>=0) html+='<img src="../uploads/proofs/'+u.address_proof+'" class="proof-img">';
        else html+='<a href="../uploads/proofs/'+u.address_proof+'" target="_blank" style="color:var(--accent);"><i class="fa fa-file-pdf mr-1"></i>View PDF Document</a>';
        html+='</div>';
    }
    if(u.is_verified==0){
        html+='<div style="margin-top:20px;padding-top:16px;border-top:1px solid #30363d;display:flex;gap:10px;">'
            +'<a href="user_verification.php?verify='+u.id+'" style="background:var(--accent);color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;"><i class="fa fa-check mr-1"></i>Verify Account</a>'
            +'<button onclick="openReject('+u.id+',\''+u.name.replace(/'/g,"\\'")+'\')" style="background:rgba(248,81,73,.15);color:#f85149;border:1px solid rgba(248,81,73,.3);padding:10px 20px;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;"><i class="fa fa-times mr-1"></i>Reject</button>'
            +'</div>';
    }
    document.getElementById('userModalContent').innerHTML=html;
    document.getElementById('userModal').classList.add('open');
    return false;
}

function viewProof(filename, name){
    document.getElementById('proofTitle').innerHTML='<i class="fa fa-id-card" style="color:var(--accent);margin-right:8px;"></i>Address Proof — '+name;
    var ext=filename.split('.').pop().toLowerCase();
    var html='';
    if(['jpg','jpeg','png'].indexOf(ext)>=0) html='<img src="../uploads/proofs/'+filename+'" style="max-width:100%;border-radius:8px;border:1px solid #30363d;">';
    else html='<div style="text-align:center;padding:40px;"><i class="fa fa-file-pdf" style="font-size:60px;color:#f85149;display:block;margin-bottom:16px;"></i><a href="../uploads/proofs/'+filename+'" target="_blank" class="btn-ds-primary"><i class="fa fa-download mr-1"></i>Download / View PDF</a></div>';
    document.getElementById('proofContent').innerHTML=html;
    document.getElementById('proofModal').classList.add('open');
    return false;
}

function openReject(id, name){
    document.getElementById('rejectId').value=id;
    document.getElementById('rejectName').textContent=name;
    document.getElementById('rejectReasonSelect').value='';
    document.getElementById('customReasonDiv').style.display='none';
    closeModal('userModal');
    document.getElementById('rejectModal').classList.add('open');
}

function toggleCustomReason(sel){
    document.getElementById('customReasonDiv').style.display=sel.value==='other'?'block':'none';
    if(sel.value==='other') document.getElementById('customReason').setAttribute('required','required');
    else document.getElementById('customReason').removeAttribute('required');
}

// Handle custom reason on submit
document.querySelector('#rejectModal form').addEventListener('submit',function(e){
    var sel=document.getElementById('rejectReasonSelect');
    if(sel.value==='other'){
        var custom=document.getElementById('customReason').value.trim();
        if(!custom){ e.preventDefault(); alert('Please enter a reason.'); return; }
        sel.value=custom;
    }
});
</script>
<?php include('../includes/toast.php'); ?>
</body>
</html>
