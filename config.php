<?php
 $host = "sql111.infinityfree.com";
 $user = "if0_41331340";
 $pass = "otb90laLsE6";
 $db   = "if0_41331340_pendaftaran_lomba"; 

 $koneksi = mysqli_connect($host, $user, $pass, $db);

if (!$koneksi) {
    die("Koneksi Gagal: " . mysqli_connect_error());
}

function clean_input($data) {
    global $koneksi;
    // Tambahan: cek jika data string, untuk menghindari error pada array
    if (is_string($data)) {
        return mysqli_real_escape_string($koneksi, htmlspecialchars($data));
    }
    return $data;
}
?>