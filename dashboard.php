<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: login.php"); exit;
}
$role = $_SESSION['user_role'];
if($role == 1)      { header("location: admin/dashboard.php"); }
elseif($role == 3)  { header("location: agent/dashboard.php"); }
elseif($role == 4)  { header("location: staff/dashboard.php"); }
elseif($role == 5)  { header("location: delivery_boy/dashboard.php"); }
else                { header("location: user/dashboard.php"); }
exit;
