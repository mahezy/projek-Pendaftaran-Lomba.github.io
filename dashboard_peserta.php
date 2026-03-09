<?php
session_start();
include 'config.php';

// PERBAIKAN: Cek session PESERTA, jangan cek Panitia
if (!isset($_SESSION['id_peserta'])) {
    header("Location: index.php");
    exit();
}

 $id_peserta = $_SESSION['id_peserta'];
 $nama_peserta = $_SESSION['nama'];
 $msg = "";
 $error = "";

// Fungsi Helper
if (!function_exists('clean_input')) {
    function clean_input($data) {
        global $koneksi;
        return mysqli_real_escape_string($koneksi, htmlspecialchars($data));
    }
}
// Helper Juri
function get_juri_details($ids_string, $juri_data) { if (empty($ids_string)) return []; $ids = explode(',', $ids_string); $results = []; foreach ($ids as $id) { $id = trim($id); if (isset($juri_data[$id])) { $results[] = $juri_data[$id]; } } return $results; }

// Logika Daftar Lomba
if (isset($_GET['daftar'])) {
    $id_lomba = intval($_GET['daftar']);
    $cek = mysqli_query($koneksi, "SELECT * FROM surat_lomba WHERE id_peserta='$id_peserta' AND id_lomba='$id_lomba'");
    if (mysqli_num_rows($cek) == 0) {
        $tgl_sekarang = date('Y-m-d H:i:s');
        // Ambil ID Panitia default (atau 1)
        $p_def = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT id_panitia FROM panitia LIMIT 1"));
        $id_p = $p_def ? $p_def['id_panitia'] : 1;

        $reg = "INSERT INTO registrasi (id_peserta, id_panitia, tanggal_registrasi) VALUES ('$id_peserta', '$id_p', '$tgl_sekarang')";
        if (mysqli_query($koneksi, $reg)) {
            $id_reg = mysqli_insert_id($koneksi);
            mysqli_query($koneksi, "INSERT INTO surat_lomba (id_peserta, id_lomba, id_registrasi, isi_surat) VALUES ('$id_peserta', '$id_lomba', '$id_reg', 'Pendaftaran Lomba')");
            $msg = "✅ Pendaftaran berhasil!";
        } else { $error = "❌ Gagal mendaftar."; }
    } else { $error = "⚠️ Anda sudah terdaftar di lomba ini."; }
}

// Query Data
 $lomba_list = mysqli_query($koneksi, "SELECT lomba.*, alamat.nama_tempat FROM lomba JOIN alamat ON lomba.id_lokasi = alamat.id_alamat ORDER BY lomba.id_lomba DESC");
 $sql_ikut = "SELECT surat_lomba.id_surat, surat_lomba.id_lomba, peserta.nama as nama_peserta, lomba.nama as nama_lomba, lomba.kategori, registrasi.tanggal_registrasi 
          FROM surat_lomba JOIN peserta ON surat_lomba.id_peserta=peserta.id_peserta 
          JOIN lomba ON surat_lomba.id_lomba=lomba.id_lomba JOIN registrasi ON surat_lomba.id_registrasi=registrasi.id_registrasi WHERE surat_lomba.id_peserta='$id_peserta' ORDER BY registrasi.tanggal_registrasi DESC";
 $pendaftar_list = mysqli_query($koneksi, $sql_ikut);
 $juri_list_q = mysqli_query($koneksi, "SELECT * FROM juri");
 $juri_lookup = [];
while($j = mysqli_fetch_assoc($juri_list_q)) { $juri_lookup[$j['id_juri']] = $j; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Peserta</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS Ringkas */
        *{box-sizing:border-box}body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#f5f7fa 0%,#c3cfe2 100%);margin:0;padding:0;color:#444;min-height:100vh}.main-wrapper{max-width:1200px;margin:0 auto;padding:15px}.header{background:rgba(255,255,255,0.95);backdrop-filter:blur(10px);padding:15px 20px;border-radius:15px;box-shadow:0 4px 20px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border:1px solid rgba(255,255,255,0.5);flex-wrap:wrap;gap:10px}.header-text{flex:1;min-width:200px}.header h2{margin:0;font-size:20px;color:#2d3748;font-weight:700}.btn-logout{background:#fff;color:#e53e3e;border:1px solid #fed7d7;padding:8px 15px;border-radius:8px;text-decoration:none;font-weight:600;font-size:12px}.alert{padding:12px 15px;border-radius:8px;margin-bottom:15px;font-size:13px}.success{background:#c6f6d5;color:#22543d;border-left:4px solid #48bb78}.error{background:#fed7d7;color:#822727;border-left:4px solid #f56565}
        .lomba-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:25px;margin-bottom:40px}.lomba-card{background:white;border-radius:15px;overflow:hidden;box-shadow:0 10px 30px rgba(0,0,0,0.05);transition:transform 0.3s ease;border:1px solid #eee;display:flex;flex-direction:column}.lomba-img{height:180px;width:100%;object-fit:cover;background:#f0f0f0}.lomba-body{padding:15px;flex:1;display:flex;flex-direction:column}.lomba-name{font-size:16px;font-weight:700;margin-bottom:5px}.lomba-meta{font-size:12px;color:#718096;margin-bottom:8px}.juri-badge{display:inline-block;background:#e9d8fd;color:#553c9a;padding:2px 6px;border-radius:4px;font-size:9px;margin-right:3px;margin-bottom:3px}.lomba-footer{margin-top:auto;padding-top:10px;border-top:1px solid #f0f0f0;text-align:right}.btn-sm{padding:6px 15px;border-radius:6px;text-decoration:none;font-size:11px;font-weight:600;display:inline-block;cursor:pointer;border:1px solid transparent}.btn-daftar{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white}.btn-daftar:hover{opacity:0.9}.btn-disabled{background:#e2e8f0;color:#a0aec0;cursor:not-allowed}
        .history-container{background:white;border-radius:15px;padding:20px;box-shadow:0 4px 15px rgba(0,0,0,0.05)}.responsive-table{overflow-x:auto}table{width:100%;border-collapse:collapse;min-width:500px}th{padding:10px 12px;text-align:left;font-size:11px;font-weight:700;color:#718096;border-bottom:2px solid #edf2f7}td{padding:10px 12px;border-bottom:1px solid #f1f1f1;font-size:13px}
        @media(max-width:768px){.lomba-grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<div class="main-wrapper">
    <div class="header">
        <div class="header-text"><h2>👋 Halo, <?php echo $nama_peserta; ?></h2></div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>

    <?php if ($msg) echo "<div class='alert success'>$msg</div>"; ?>
    <?php if ($error) echo "<div class='alert error'>$error</div>"; ?>

    <div class="section-title">🏆 Lomba Tersedia</div>
    <div class="lomba-grid">
        <?php
        mysqli_data_seek($lomba_list, 0);
        while ($l = mysqli_fetch_assoc($lomba_list)) {
            $img = "uploads/".$l['gambar']; if(!file_exists($img)) $img = "https://via.placeholder.com/400x250?text=Lomba";
            $juri_details = get_juri_details($l['id_juri'], $juri_lookup);
            $q_cek = mysqli_query($koneksi, "SELECT id_surat FROM surat_lomba WHERE id_peserta='$id_peserta' AND id_lomba='".$l['id_lomba']."'");
            $sudah_ikut = mysqli_num_rows($q_cek) > 0;
        ?>
        <div class="lomba-card">
            <img src="<?php echo $img; ?>" class="lomba-img">
            <div class="lomba-body">
                <div class="lomba-name"><?php echo $l['nama']; ?></div>
                <div class="lomba-meta">📍 <?php echo $l['nama_tempat']; ?> | 📅 <?php echo date('d M Y', strtotime($l['tanggal_lomba'])); ?></div>
                <div style="margin: 8px 0; min-height: 20px;">
                    <?php if(!empty($juri_details)): foreach($juri_details as $jd): ?>
                        <span class="juri-badge"><?php echo $jd['nama']; ?></span>
                    <?php endforeach; endif; ?>
                </div>
                <p style="font-size:12px; color:#888; margin-bottom:10px; flex-grow:1"><?php echo $l['deskripsi']; ?></p>
                <div class="lomba-footer">
                    <?php if($sudah_ikut): ?>
                        <button class="btn-sm btn-disabled">Sudah Terdaftar</button>
                    <?php else: ?>
                        <a href="?daftar=<?php echo $l['id_lomba']; ?>" class="btn-sm btn-daftar" onclick="return confirm('Yakin mendaftar lomba ini?')">Daftar Sekarang</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="history-container">
        <div class="section-title">📊 Riwayat Pendaftaran Saya</div>
        <div class="responsive-table">
            <table>
                <thead><tr><th>Lomba</th><th>Kategori</th><th>Tanggal Daftar</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php if(mysqli_num_rows($pendaftar_list) > 0): ?>
                        <?php while($p = mysqli_fetch_assoc($pendaftar_list)): ?>
                        <tr>
                            <td><strong><?php echo $p['nama_lomba']; ?></strong></td>
                            <td><?php echo $p['kategori']; ?></td>
                            <td><?php echo date('d F Y', strtotime($p['tanggal_registrasi'])); ?></td>
                            <td><a href="cetak_surat.php?id=<?php echo $p['id_surat']; ?>" class="btn-sm btn-daftar" target="_blank">Cetak Bukti</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align:center; color:#999;">Anda belum mengikuti lomba apapun.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>