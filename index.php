<?php
session_start();
include 'config.php';

// Fungsi input aman
if (!function_exists('clean_input')) {
    function clean_input($data) {
        global $koneksi;
        return mysqli_real_escape_string($koneksi, htmlspecialchars($data));
    }
}

if (isset($_POST['login'])) {
    $user = clean_input($_POST['username']);
    $pass = $_POST['password']; 

    $sql = "SELECT * FROM pengguna WHERE username='$user'";
    $result = mysqli_query($koneksi, $sql);
    
    if (mysqli_num_rows($result) == 1) {
        $data = mysqli_fetch_assoc($result);

        // Verifikasi password
        if ($pass == $data['password']) {
            // Set session dasar
            $_SESSION['id_pengguna'] = $data['id_pengguna'];
            $_SESSION['role'] = $data['role'];
            $_SESSION['username'] = $data['username'];

            // 1. Logika Superadmin
            if ($data['role'] == 'superadmin') {
                $_SESSION['nama'] = $data['username'];
                $_SESSION['id_panitia'] = 1; // ID Default
                header("Location: dashboard_panitia.php");
                exit();
            } 
            // 2. Logika Panitia
            elseif ($data['role'] == 'panitia') {
                $q = mysqli_query($koneksi, "SELECT * FROM panitia WHERE id_pengguna='".$data['id_pengguna']."'");
                if ($p = mysqli_fetch_assoc($q)) {
                    $_SESSION['nama'] = $p['nama'];
                    $_SESSION['id_panitia'] = $p['id_panitia'];
                    header("Location: dashboard_panitia.php");
                    exit();
                } else {
                    $error = "Data panitia tidak ditemukan!";
                }
            } 
            // 3. Logika Peserta (PERBAIKAN: Else if, bukan else lalu exit)
            else {
                $q = mysqli_query($koneksi, "SELECT * FROM peserta WHERE id_pengguna='".$data['id_pengguna']."'");
                if ($p = mysqli_fetch_assoc($q)) {
                    $_SESSION['nama'] = $p['nama'];
                    $_SESSION['id_peserta'] = $p['id_peserta'];
                    // Hapus id_panitia agar tidak konflik
                    unset($_SESSION['id_panitia']); 
                    header("Location: dashboard_peserta.php");
                    exit();
                } else {
                    $error = "Data peserta tidak ditemukan!";
                }
            }
        }
    }
    $error = isset($error) ? $error : "Username atau Password salah!";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Poppins',sans-serif;background:#f0f2f5;display:flex;justify-content:center;align-items:center;height:100vh;margin:0}
        .container{background:#fff;padding:30px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);width:350px}
        h2{text-align:center;color:#333;margin-bottom:20px}
        input{width:100%;padding:10px;margin:10px 0;border:1px solid #ddd;border-radius:5px;box-sizing:border-box}
        button{width:100%;padding:10px;background:#667eea;color:#fff;border:none;border-radius:5px;cursor:pointer;font-weight:600}
        button:hover{background:#5a67d8}
        .msg{padding:10px;margin-bottom:15px;border-radius:5px;text-align:center;font-size:14px}
        .error{background:#fed7d7;color:#c53030}
        .nav-link{text-align:center;margin-top:15px;font-size:13px}
        a{color:#667eea;text-decoration:none}
    </style>
</head>
<body>
<div class="container">
    <h2>🔐 Login Sistem</h2>
    <?php if(isset($error)) echo "<div class='msg error'>$error</div>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">MASUK</button>
    </form>
    <div class="nav-link">Belum punya akun? <a href="register.php">Daftar Disini</a></div>
</div>
</body>
</html>