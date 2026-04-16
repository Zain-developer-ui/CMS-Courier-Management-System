<?php 
    $con = mysqli_connect("localhost","root","","cms_db");
    if (!$con) {
        die("Connection failed: " . mysqli_connect_error());
    }
?>