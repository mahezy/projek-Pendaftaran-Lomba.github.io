<?php
include 'config.php';

if (isset($_POST['register'])) {
    $username = clean_input($_POST['username']);
    $password = $_POST['password']; 
    $nama     = clean_input($_POST['nama']);
    $team     = clean_input($_POST['team']);
    $alamat   = clean_input($_POST['alamat']);


    $sql_pengguna = "INSERT INTO pengguna (username, password, role) VALUES ('$username', '$password', 'peserta')";
    
    if (mysqli_query($koneksi, $sql_pengguna)) {
        $id_baru = mysqli_insert_id($koneksi);
        

        $sql_peserta = "INSERT INTO peserta (id_pengguna, nama, team, alamat) VALUES ('$id_baru', '$nama', '$team', '$alamat')";
        
        if (mysqli_query($koneksi, $sql_peserta)) {
            header("Location: index.php?status=registered");
        } else {
            $error = "Gagal menyimpan data peserta.";
        }
    } else {
        $error = "Username sudah digunakan!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Registrasi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h2>👤 Registrasi Peserta</h2>
    </div>
    <?php if(isset($error)) echo "<div class='msg error'>$error</div>"; ?>
    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="nama" required>
        </div>
        <div class="form-group">
            <label>Nama Team</label>
            <input type="text" name="team">
        </div>
        <div class="form-group">
            <label>Alamat</label>
            <textarea name="alamat" rows="2"></textarea>
        </div>
        <button type="submit" name="register" class="btn">DAFTAR</button>
    </form>
    <div class="nav-link"><a href="login.php">Sudah punya akun? Login</a></div>
</div>
</body>
</html>