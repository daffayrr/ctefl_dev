<?php
// admin/upload_image.php
if ($_FILES['file']['name']) {
    if (!$_FILES['file']['error']) {
        $name = md5(rand(100, 200));
        $ext = explode('.', $_FILES['file']['name']);
        $filename = $name . '.' . $ext[1];
        $destination = '../assets/img/reading/' . $filename;
        
        $location = $_FILES["file"]["tmp_name"];
        move_uploaded_file($location, $destination);
        
        // Return URL gambar agar bisa dibaca Summernote
        // Sesuaikan 'http://localhost/ctefl_app/' dengan base_url Anda jika perlu manual
        // Tapi kita gunakan relative path agar aman
        echo '../assets/img/reading/' . $filename;
    } else {
        echo  $message = 'Ooops!  Your upload triggered the following error:  '.$_FILES['file']['error'];
    }
}
?>