<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 1){ header("location: ../login.php"); exit; }
header("location: dashboard.php"); exit;
