<?php
session_start();
require_once 'config/database.php';

if(isset($_SESSION['id_user'])) {
    $id = $_SESSION['id_user'];
    
    // 1. Update status login
    mysqli_query($koneksi, "UPDATE users SET status_login='0' WHERE id='$id'");
    
    // 2. HAPUS FILE JSON TRANSFER RESPONSE
    $files = glob("logs/TR_" . $id . "_*.json");
    foreach($files as $file){ 
        if(is_file($file)) {
            unlink($file); // Hapus file JSON
        }
    }
}

session_destroy();
header("Location: index.php");
exit;
?>