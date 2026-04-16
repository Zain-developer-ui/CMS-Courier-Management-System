<?php
// ============================================================
// FASTER - Audit Log Helper
// Include this file and call auditLog() anywhere
// ============================================================

function auditLog($con, $action, $description=''){
    $uid   = $_SESSION['user_id']   ?? 0;
    $uname = $_SESSION['user_name'] ?? 'System';
    $urole = $_SESSION['user_role'] ?? 0;
    $ip    = $_SERVER['REMOTE_ADDR'] ?? '';

    $stmt = mysqli_prepare($con, "INSERT INTO audit_log(user_id,user_name,user_role,action,description,ip_address) VALUES(?,?,?,?,?,?)");
    mysqli_stmt_bind_param($stmt, "isisss", $uid, $uname, $urole, $action, $description, $ip);
    mysqli_stmt_execute($stmt);
}
