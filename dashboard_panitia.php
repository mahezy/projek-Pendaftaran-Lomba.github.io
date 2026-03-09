<?php
session_start();
include 'config.php';

if (!isset($_SESSION['id_panitia'])) {
    header("Location: login.php");
    exit();
}

 $id_panitia = $_SESSION['id_panitia'];
 $msg = "";
 $error = "";

// Fungsi Input Aman
if (!function_exists('clean_input')) {
    function clean_input($data) {
        global $koneksi;
        return mysqli_real_escape_string($koneksi, htmlspecialchars($data));
    }
}

// ==========================================================
// AUTO FIX DATABASE: Tambah kolom level jika belum ada
// ==========================================================
 $check_col = mysqli_query($koneksi, "SHOW COLUMNS FROM panitia LIKE 'level'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($koneksi, "ALTER TABLE panitia ADD COLUMN level ENUM('super_admin', 'panitia') DEFAULT 'panitia' AFTER nama");
    mysqli_query($koneksi, "UPDATE panitia SET level='super_admin' WHERE id_panitia=1");
}

// ==========================================================
// CEK LEVEL PENGGUNA
// ==========================================================
 $user_level = 'panitia';
 $q_lev = mysqli_query($koneksi, "SELECT level FROM panitia WHERE id_panitia='$id_panitia'");
if ($r_lev = mysqli_fetch_assoc($q_lev)) { $user_level = $r_lev['level']; }
 $is_super_admin = ($user_level == 'super_admin');

// ==========================================================
// LOGIC PROSES
// ==========================================================

// A. Lokasi
if (isset($_POST['tambah_lokasi'])) { $n = clean_input($_POST['nama_tempat']); $a = clean_input($_POST['alamat_lengkap']); if (mysqli_query($koneksi, "INSERT INTO alamat (nama_tempat, alamat) VALUES ('$n', '$a')")) $msg = "✅ Lokasi ditambahkan!"; }
if (isset($_POST['edit_lokasi'])) { $id = intval($_POST['id_lokasi_edit']); $n = clean_input($_POST['nama_tempat_edit']); $a = clean_input($_POST['alamat_edit']); mysqli_query($koneksi, "UPDATE alamat SET nama_tempat='$n', alamat='$a' WHERE id_alamat='$id'"); $msg = "✅ Lokasi diupdate."; }
if (isset($_GET['hapus_lokasi'])) { $id = intval($_GET['hapus_lokasi']); mysqli_query($koneksi, "DELETE FROM alamat WHERE id_alamat='$id'"); header("Location: dashboard_panitia.php?msg=hlok"); exit(); }

// B. Lomba
if (isset($_POST['tambah_lomba'])) {
    $nama = clean_input($_POST['nama_lomba']); $kategori = clean_input($_POST['kategori']); $deskripsi = clean_input($_POST['deskripsi']); $tanggal = $_POST['tanggal_lomba']; $id_lokasi = intval($_POST['id_lokasi']);
    $juri_array = isset($_POST['id_juri']) ? $_POST['id_juri'] : []; $juri_string = implode(",", $juri_array);
    $gambar_nama = 'default.jpg';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) { $target_dir = "uploads/"; if (!is_dir($target_dir)) mkdir($target_dir); $nama_baru = "lomba_" . time() . "_" . basename($_FILES['gambar']['name']); if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_dir . $nama_baru)) $gambar_nama = $nama_baru; }
    $sql = "INSERT INTO lomba (nama, kategori, deskripsi, tanggal_lomba, id_lokasi, id_panitia, gambar, id_juri) VALUES ('$nama', '$kategori', '$deskripsi', '$tanggal', '$id_lokasi', '$id_panitia', '$gambar_nama', '$juri_string')";
    if (mysqli_query($koneksi, $sql)) { $msg = "✅ Lomba berhasil ditambahkan!"; } else $error = "❌ Gagal: ".mysqli_error($koneksi);
}
if (isset($_POST['edit_lomba'])) {
    $id = intval($_POST['id_lomba_edit']); $nama = clean_input($_POST['nama_lomba_edit']); $kategori = clean_input($_POST['kategori_edit']); $deskripsi = clean_input($_POST['deskripsi_edit']); $tanggal = $_POST['tanggal_edit']; $id_lokasi = intval($_POST['id_lokasi_edit']);
    $juri_array = isset($_POST['id_juri_edit']) ? $_POST['id_juri_edit'] : []; $juri_string = implode(",", $juri_array);
    if (!empty($_FILES['gambar_edit']['name'])) { $g_old = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT gambar FROM lomba WHERE id_lomba='$id'")); if ($g_old && $g_old['gambar'] != 'default.jpg' && file_exists("uploads/".$g_old['gambar'])) unlink("uploads/".$g_old['gambar']); $target_dir = "uploads/"; $nama_baru = "lomba_" . time() . "_" . basename($_FILES['gambar_edit']['name']); move_uploaded_file($_FILES['gambar_edit']['tmp_name'], $target_dir . $nama_baru); mysqli_query($koneksi, "UPDATE lomba SET gambar='$nama_baru' WHERE id_lomba='$id'"); }
    mysqli_query($koneksi, "UPDATE lomba SET nama='$nama', kategori='$kategori', deskripsi='$deskripsi', tanggal_lomba='$tanggal', id_lokasi='$id_lokasi', id_juri='$juri_string' WHERE id_lomba='$id'"); $msg = "✅ Lomba berhasil diupdate.";
}
if (isset($_GET['hapus_lomba'])) { $id = intval($_GET['hapus_lomba']); mysqli_query($koneksi, "DELETE FROM surat_lomba WHERE id_lomba='$id'"); $g = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT gambar FROM lomba WHERE id_lomba='$id'")); if ($g && $g['gambar'] != 'default.jpg' && file_exists("uploads/".$g['gambar'])) unlink("uploads/".$g['gambar']); mysqli_query($koneksi, "DELETE FROM lomba WHERE id_lomba='$id'"); header("Location: dashboard_panitia.php?msg=hl"); exit(); }

// C. Surat
if (isset($_POST['tambah_surat'])) { $id_peserta = intval($_POST['id_peserta']); $id_lomba = intval($_POST['id_lomba']); $isi_surat = clean_input($_POST['isi_surat']); $tgl = date('Y-m-d H:i:s'); $cek = mysqli_query($koneksi, "SELECT * FROM surat_lomba WHERE id_peserta='$id_peserta' AND id_lomba='$id_lomba'"); if (mysqli_num_rows($cek) > 0) { $error = "⚠️ Peserta sudah terdaftar!"; } else { $reg = "INSERT INTO registrasi (id_peserta, id_panitia, tanggal_registrasi) VALUES ('$id_peserta', '$id_panitia', '$tgl')"; if (mysqli_query($koneksi, $reg)) { $id_reg = mysqli_insert_id($koneksi); mysqli_query($koneksi, "INSERT INTO surat_lomba (id_peserta, id_lomba, id_registrasi, isi_surat) VALUES ('$id_peserta', '$id_lomba', '$id_reg', '$isi_surat')"); $msg = "✅ Surat berhasil dibuat!"; } } }
if (isset($_POST['edit_surat'])) { $id = intval($_POST['id_surat_edit']); $id_lomba_baru = intval($_POST['id_lomba_surat_edit']); $isi = clean_input($_POST['isi_surat_edit']); mysqli_query($koneksi, "UPDATE surat_lomba SET id_lomba='$id_lomba_baru', isi_surat='$isi' WHERE id_surat='$id'"); $msg = "✅ Surat berhasil diupdate."; }
if (isset($_GET['hapus_surat'])) { $id = intval($_GET['hapus_surat']); mysqli_query($koneksi, "DELETE FROM surat_lomba WHERE id_surat='$id'"); header("Location: dashboard_panitia.php?msg=hs"); exit(); }

// D. Juri
if (isset($_POST['tambah_juri'])) { $n = clean_input($_POST['nama_juri_baru']); $s = clean_input($_POST['spesialisasi_baru']); mysqli_query($koneksi, "INSERT INTO juri (nama, spesialisasi) VALUES ('$n', '$s')"); $msg = "✅ Juri ditambahkan!"; }
if (isset($_POST['edit_juri'])) { $id=intval($_POST['id_juri_edit']); $n=clean_input($_POST['nama_juri_edit']); $s=clean_input($_POST['spesialisasi_edit']); mysqli_query($koneksi, "UPDATE juri SET nama='$n', spesialisasi='$s' WHERE id_juri='$id'"); $msg = "✅ Juri diupdate."; }
if (isset($_GET['hapus_juri'])) { $id=intval($_GET['hapus_juri']); mysqli_query($koneksi, "DELETE FROM juri WHERE id_juri='$id'"); header("Location: dashboard_panitia.php?msg=hj"); exit(); }

// E. Peserta
if (isset($_POST['edit_peserta'])) { $id = intval($_POST['id_peserta_edit']); $nama = clean_input($_POST['nama_peserta_edit']); $team = clean_input($_POST['team_edit']); $email = clean_input($_POST['email_edit']); mysqli_query($koneksi, "UPDATE peserta SET nama='$nama', team='$team', email='$email' WHERE id_peserta='$id'"); $msg = "✅ Peserta diupdate."; }
if (isset($_GET['hapus_peserta'])) { $id = intval($_GET['hapus_peserta']); mysqli_query($koneksi, "DELETE FROM surat_lomba WHERE id_peserta='$id'"); mysqli_query($koneksi, "DELETE FROM registrasi WHERE id_peserta='$id'"); mysqli_query($koneksi, "DELETE FROM peserta WHERE id_peserta='$id'"); header("Location: dashboard_panitia.php?msg=hps"); exit(); }

// F. Panitia (Super Admin Only) - FIXED LOGIC
if (isset($_POST['tambah_panitia']) && $is_super_admin) {
    $nama_p = clean_input($_POST['nama_panitia_baru']); $user_p = clean_input($_POST['username_baru']); $pass_p = clean_input($_POST['password_baru']); $level_p = clean_input($_POST['level_baru']);
    $cek_u = mysqli_query($koneksi, "SELECT id_pengguna FROM pengguna WHERE username='$user_p'");
    if(mysqli_num_rows($cek_u) > 0){ $error = "❌ Username sudah ada!"; } else {
        if(mysqli_query($koneksi, "INSERT INTO pengguna (username, password, role) VALUES ('$user_p', '$pass_p', 'panitia')")){
            $id_u = mysqli_insert_id($koneksi);
            mysqli_query($koneksi, "INSERT INTO panitia (id_pengguna, nama, level) VALUES ('$id_u', '$nama_p', '$level_p')");
            $msg = "✅ Panitia ditambahkan!";
        }
    }
}
if (isset($_POST['edit_panitia'])) {
    $id = intval($_POST['id_panitia_edit']); $nama = clean_input($_POST['nama_panitia_edit']);
    if($is_super_admin) { $level = clean_input($_POST['level_edit']); mysqli_query($koneksi, "UPDATE panitia SET nama='$nama', level='$level' WHERE id_panitia='$id'"); } 
    else { if($id == $id_panitia) { mysqli_query($koneksi, "UPDATE panitia SET nama='$nama' WHERE id_panitia='$id'"); } }
    $msg = "✅ Data Panitia diupdate.";
}

// FIX: Hapus Panitia (Urutan Benar)
if (isset($_GET['hapus_panitia']) && $is_super_admin) {
    $id_hapus = intval($_GET['hapus_panitia']);
    if($id_hapus == $id_panitia) {
        $error = "⚠️ Tidak bisa menghapus akun yang sedang login!";
    } else {
        // 1. Ambil id_pengguna
        $q = mysqli_query($koneksi, "SELECT id_pengguna FROM panitia WHERE id_panitia='$id_hapus'");
        $data = mysqli_fetch_assoc($q);
        
        if ($data) {
            $id_user = $data['id_pengguna'];

            // 2. Putuskan FK (Set NULL)
            mysqli_query($koneksi, "UPDATE lomba SET id_panitia=NULL WHERE id_panitia='$id_hapus'");
            mysqli_query($koneksi, "UPDATE registrasi SET id_panitia=NULL WHERE id_panitia='$id_hapus'");

            // 3. Hapus Anak (panitia)
            mysqli_query($koneksi, "DELETE FROM panitia WHERE id_panitia='$id_hapus'");

            // 4. Hapus Induk (pengguna)
            mysqli_query($koneksi, "DELETE FROM pengguna WHERE id_pengguna='$id_user'");

            header("Location: dashboard_panitia.php?msg=hpa"); exit();
        }
    }
}

// Pesan Notifikasi
if (isset($_GET['msg'])) { if($_GET['msg']=='hl') $msg="✅ Lomba dihapus."; if($_GET['msg']=='hs') $msg="✅ Surat dihapus."; if($_GET['msg']=='hj') $msg="✅ Juri dihapus."; if($_GET['msg']=='hlok') $msg="✅ Lokasi dihapus."; if($_GET['msg']=='hps') $msg="✅ Peserta dihapus."; if($_GET['msg']=='hpa') $msg="✅ Panitia berhasil dihapus."; }

// Query Data
 $filter_kategori_lomba = isset($_GET['filter_kategori']) ? clean_input($_GET['filter_kategori']) : 'semua';
 $where_lomba = ($filter_kategori_lomba != 'semua') ? "WHERE lomba.kategori = '$filter_kategori_lomba'" : "";
 $lokasi_list = mysqli_query($koneksi, "SELECT * FROM alamat");
 $peserta_list = mysqli_query($koneksi, "SELECT * FROM peserta ORDER BY nama ASC");
 $juri_list = mysqli_query($koneksi, "SELECT id_juri, nama as nama_juri, spesialisasi FROM juri ORDER BY nama ASC");
 $panitia_list = mysqli_query($koneksi, "SELECT * FROM panitia ORDER BY nama ASC");
 $lomba_list = mysqli_query($koneksi, "SELECT lomba.*, alamat.nama_tempat FROM lomba JOIN alamat ON lomba.id_lokasi = alamat.id_alamat $where_lomba ORDER BY lomba.id_lomba DESC");
 $sql_p = "SELECT surat_lomba.id_surat, surat_lomba.id_lomba, peserta.nama as nama_peserta, lomba.nama as nama_lomba, lomba.kategori, registrasi.tanggal_registrasi FROM surat_lomba JOIN peserta ON surat_lomba.id_peserta=peserta.id_peserta JOIN lomba ON surat_lomba.id_lomba=lomba.id_lomba JOIN registrasi ON surat_lomba.id_registrasi=registrasi.id_registrasi ORDER BY registrasi.tanggal_registrasi DESC";
 $pendaftar_list = mysqli_query($koneksi, $sql_p);

function get_juri_details($ids_string, $juri_data) { if (empty($ids_string)) return []; $ids = explode(',', $ids_string); $results = []; foreach ($ids as $id) { $id = trim($id); if (isset($juri_data[$id])) { $results[] = $juri_data[$id]; } } return $results; }
 $juri_lookup = []; while($j = mysqli_fetch_assoc($juri_list)) { $juri_lookup[$j['id_juri']] = $j; } mysqli_data_seek($juri_list, 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Panitia</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#f5f7fa 0%,#c3cfe2 100%);margin:0;padding:0;color:#444;min-height:100vh}.main-wrapper{max-width:1400px;margin:0 auto;padding:15px}.header{background:rgba(255,255,255,0.95);backdrop-filter:blur(10px);padding:15px 20px;border-radius:15px;box-shadow:0 4px 20px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;border:1px solid rgba(255,255,255,0.5);flex-wrap:wrap;gap:10px}.header-text{flex:1;min-width:200px}.header h2{margin:0;font-size:20px;color:#2d3748;font-weight:700}.btn-logout{background:#fff;color:#e53e3e;border:1px solid #fed7d7;padding:8px 15px;border-radius:8px;text-decoration:none;font-weight:600;font-size:12px}.alert{padding:12px 15px;border-radius:8px;margin-bottom:15px;font-size:13px}.success{background:#c6f6d5;color:#22543d;border-left:4px solid #48bb78}.error{background:#fed7d7;color:#822727;border-left:4px solid #f56565}.dashboard-grid{display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start}.sidebar{position:sticky;top:15px;display:flex;flex-direction:column;gap:15px;max-height:90vh;overflow-y:auto}.card{background:rgba(255,255,255,0.98);border-radius:12px;padding:20px;box-shadow:0 4px 15px rgba(0,0,0,0.05)}.card-title{font-size:15px;font-weight:700;color:#2d3748;margin-bottom:15px;border-bottom:2px solid #edf2f7;padding-bottom:8px}.form-group{margin-bottom:12px}.form-group label{display:block;font-size:11px;font-weight:600;color:#718096;margin-bottom:4px;text-transform:uppercase}.form-input{width:100%;padding:8px 10px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;background:#f7fafc}.form-input:focus{border-color:#667eea;outline:none}
        .checkbox-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; max-height: 150px; overflow-y: auto; border: 1px solid #e2e8f0; padding: 10px; border-radius: 6px; background: #fff; }
        .checkbox-item { display: flex; align-items: center; gap: 8px; font-size: 12px; cursor: pointer; }
        .btn-action{width:100%;padding:10px;border:none;border-radius:6px;font-weight:600;font-size:13px;cursor:pointer;color:white}.btn-blue{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%)}.btn-green{background:linear-gradient(135deg,#38b2ac 0%,#319795 100%)}.btn-orange{background:linear-gradient(135deg,#ed8936 0%,#dd6b20 100%)}.btn-purple{background:linear-gradient(135deg,#9f7aea 0%,#805ad5 100%)}.btn-red{background:linear-gradient(135deg,#e53e3e 0%,#c53030 100%)}.content-area{display:flex;flex-direction:column;gap:20px}.section-title{font-size:16px;font-weight:700;color:#2d3748;margin-bottom:10px}
        .lomba-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:15px}.lomba-item{background:white;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:1px solid #eee;display:flex;flex-direction:column}.lomba-img{height:120px;width:100%;object-fit:cover;background:#f0f0f0}.lomba-body{padding:12px;flex:1;display:flex;flex-direction:column}.lomba-name{font-size:14px;font-weight:700;margin-bottom:4px}.lomba-meta{font-size:11px;color:#718096;margin-bottom:4px}
        .juri-badge { display: inline-block; background: #e9d8fd; color: #553c9a; padding: 2px 6px; border-radius: 4px; font-size: 9px; margin-right: 3px; margin-bottom: 3px; }
        .lomba-footer{margin-top:auto;padding-top:8px;border-top:1px solid #f0f0f0;text-align:right}.btn-sm{padding:4px 10px;border-radius:4px;text-decoration:none;font-size:10px;font-weight:600;display:inline-block;margin-left:4px;cursor:pointer;border:1px solid transparent}.btn-delete{background:#fff5f5;color:#c53030;border-color:#feb2b2}.btn-edit{background:#fffaf0;color:#dd6b20;border-color:#fbd38d}.table-card{background:white;border-radius:12px;padding:15px;box-shadow:0 4px 15px rgba(0,0,0,0.05)}.responsive-table{overflow-x:auto; -webkit-overflow-scrolling: touch;}
        table{width:100%;border-collapse:collapse;min-width:600px}thead{background:#f7fafc}th{padding:10px 12px;text-align:left;font-size:11px;font-weight:700;color:#718096;border-bottom:2px solid #edf2f7}td{padding:10px 12px;border-bottom:1px solid #f1f1f1;font-size:12px}.btn-cetak{background:#ebf8ff;color:#2b6cb0;border:1px solid #bee3f8}.modal{display:none;position:fixed;z-index:1000;left:0;top:0;width:100%;height:100%;background-color:rgba(0,0,0,0.5);overflow:auto;padding-top:50px}.modal-content{background-color:#fefefe;margin:3% auto;padding:20px;border:1px solid #888;width:90%;max-width:500px;border-radius:12px;animation:animatetop 0.4s}.close{color:#aaa;float:right;font-size:28px;font-weight:700;cursor:pointer}.modal-title{font-size:18px;font-weight:700;margin-bottom:15px;color:#2d3748;border-bottom:2px solid #edf2f7;padding-bottom:10px}.list-item{display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid #eee}.list-info strong{display:block;font-size:12px;color:#2d3748}.list-info small{color:#718096;font-size:10px}
        .filter-select { padding: 6px 10px; border-radius: 6px; border: 1px solid #e2e8f0; background: white; font-size: 12px; color: #4a5568; cursor: pointer; }
        .badge-level { padding: 2px 8px; border-radius: 10px; font-size: 9px; font-weight: 700; text-transform: uppercase; }
        .badge-super { background: #ffd700; color: #744210; }
        .badge-std { background: #e2e8f0; color: #4a5568; }
        @media(max-width:768px){.dashboard-grid{grid-template-columns:1fr}.sidebar{position:relative;top:0;max-height:none}}
    </style>
</head>
<body>

<!-- MODAL LOKASI -->
<div id="modalLokasi" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalLokasi').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Lokasi</div><form method="POST"><input type="hidden" name="id_lokasi_edit" id="id_lokasi_edit"><div class="form-group"><label>Nama Tempat</label><input type="text" name="nama_tempat_edit" id="nama_tempat_edit" class="form-input" required></div><div class="form-group"><label>Alamat</label><input type="text" name="alamat_edit" id="alamat_edit" class="form-input" required></div><button type="submit" name="edit_lokasi" class="btn-action btn-green">UPDATE</button></form></div></div>
<!-- MODAL JURI -->
<div id="modalJuri" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalJuri').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Juri</div><form method="POST"><input type="hidden" name="id_juri_edit" id="id_juri_edit"><div class="form-group"><label>Nama Juri</label><input type="text" name="nama_juri_edit" id="nama_juri_edit" class="form-input" required></div><div class="form-group"><label>Spesialisasi</label><input type="text" name="spesialisasi_edit" id="spesialisasi_edit" class="form-input"></div><button type="submit" name="edit_juri" class="btn-action btn-purple">UPDATE</button></form></div></div>
<!-- MODAL LOMBA -->
<div id="modalLomba" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalLomba').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Lomba</div><form method="POST" enctype="multipart/form-data"><input type="hidden" name="id_lomba_edit" id="id_lomba_edit"><div class="form-group"><label>Nama Lomba</label><input type="text" name="nama_lomba_edit" id="nama_lomba_edit" class="form-input" required></div><div class="form-group"><label>Kategori</label><select name="kategori_edit" id="kategori_edit" class="form-input"><option value="Akademik">Akademik</option><option value="Seni">Seni</option><option value="Olahraga">Olahraga</option><option value="Teknologi">Teknologi</option><option value="Umum">Umum</option></select></div><div class="form-group"><label>Tanggal</label><input type="date" name="tanggal_edit" id="tanggal_edit" class="form-input" required></div><div class="form-group"><label>Lokasi</label><select name="id_lokasi_edit" id="id_lokasi_edit" class="form-input" required><?php mysqli_data_seek($lokasi_list, 0); while ($l = mysqli_fetch_assoc($lokasi_list)): ?><option value="<?php echo $l['id_alamat']; ?>"><?php echo $l['nama_tempat']; ?></option><?php endwhile; ?></select></div><div class="form-group"><label>Juri</label><div class="checkbox-grid" id="edit-juri-container"><?php mysqli_data_seek($juri_list, 0); while ($j = mysqli_fetch_assoc($juri_list)): ?><label class="checkbox-item"><input type="checkbox" name="id_juri_edit[]" value="<?php echo $j['id_juri']; ?>"> <?php echo $j['nama_juri']; ?></label><?php endwhile; ?></div></div><div class="form-group"><label>Ganti Poster</label><input type="file" name="gambar_edit" class="form-input" style="padding: 6px;"></div><button type="submit" name="edit_lomba" class="btn-action btn-blue">UPDATE</button></form></div></div>
<!-- MODAL SURAT -->
<div id="modalSurat" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalSurat').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Surat</div><form method="POST"><input type="hidden" name="id_surat_edit" id="id_surat_edit"><div class="form-group"><label>Ganti Lomba</label><select name="id_lomba_surat_edit" id="id_lomba_surat_edit" class="form-input" required><?php mysqli_data_seek($lomba_list, 0); while ($l = mysqli_fetch_assoc($lomba_list)): ?><option value="<?php echo $l['id_lomba']; ?>"><?php echo $l['nama']; ?></option><?php endwhile; ?></select></div><div class="form-group"><label>Keterangan</label><textarea name="isi_surat_edit" id="isi_surat_edit" class="form-input" rows="3" required></textarea></div><button type="submit" name="edit_surat" class="btn-action btn-orange">UPDATE</button></form></div></div>
<!-- MODAL PESERTA -->
<div id="modalPeserta" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalPeserta').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Peserta</div><form method="POST"><input type="hidden" name="id_peserta_edit" id="id_peserta_edit"><div class="form-group"><label>Nama</label><input type="text" name="nama_peserta_edit" id="nama_peserta_edit" class="form-input" required></div><div class="form-group"><label>Team</label><input type="text" name="team_edit" id="team_edit" class="form-input"></div><div class="form-group"><label>Email</label><input type="email" name="email_edit" id="email_edit" class="form-input"></div><button type="submit" name="edit_peserta" class="btn-action btn-blue">UPDATE</button></form></div></div>
<!-- MODAL PANITIA -->
<div id="modalPanitia" class="modal"><div class="modal-content"><span class="close" onclick="document.getElementById('modalPanitia').style.display='none'">&times;</span><div class="modal-title">✏️ Edit Panitia</div><form method="POST"><input type="hidden" name="id_panitia_edit" id="id_panitia_edit"><div class="form-group"><label>Nama</label><input type="text" name="nama_panitia_edit" id="nama_panitia_edit" class="form-input" required></div><?php if($is_super_admin): ?><div class="form-group"><label>Level</label><select name="level_edit" id="level_edit" class="form-input"><option value="panitia">Panitia</option><option value="super_admin">Super Admin</option></select></div><?php endif; ?><button type="submit" name="edit_panitia" class="btn-action btn-green">UPDATE</button></form></div></div>

<!-- KONTEN -->
<div class="main-wrapper">
    <div class="header">
        <div class="header-text">
            <h2>👨‍💼 Dashboard Panitia</h2>
            <p>Login sebagai: <strong><?php echo $_SESSION['nama']; ?></strong> <span class="badge-level <?php echo $is_super_admin ? 'badge-super' : 'badge-std'; ?>"><?php echo strtoupper($user_level); ?></span></p>
        </div>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
    <?php if ($msg) echo "<div class='alert success'>$msg</div>"; ?><?php if ($error) echo "<div class='alert error'>$error</div>"; ?>
    <div class="dashboard-grid">
        <div class="sidebar">
            <!-- Surat --><div class="card"><div class="card-title">📝 Surat</div><form method="POST"><div class="form-group"><label>Peserta</label><select name="id_peserta" class="form-input" required><?php mysqli_data_seek($peserta_list, 0); while ($p = mysqli_fetch_assoc($peserta_list)): ?><option value="<?php echo $p['id_peserta']; ?>"><?php echo $p['nama']; ?></option><?php endwhile; ?></select></div><div class="form-group"><label>Lomba</label><select name="id_lomba" class="form-input" required><?php mysqli_data_seek($lomba_list, 0); while ($l = mysqli_fetch_assoc($lomba_list)): ?><option value="<?php echo $l['id_lomba']; ?>"><?php echo $l['nama']; ?></option><?php endwhile; ?></select></div><div class="form-group"><label>Keterangan</label><textarea name="isi_surat" class="form-input" rows="2"></textarea></div><button type="submit" name="tambah_surat" class="btn-action btn-orange">BUAT SURAT</button></form></div>
            <!-- Lomba --><div class="card"><div class="card-title">➕ Lomba</div><form method="POST" enctype="multipart/form-data"><div class="form-group"><label>Nama</label><input type="text" name="nama_lomba" class="form-input" required></div><div class="form-group"><label>Kategori</label><select name="kategori" class="form-input" required><option value="Akademik">Akademik</option><option value="Seni">Seni</option><option value="Olahraga">Olahraga</option><option value="Teknologi">Teknologi</option><option value="Umum">Umum</option></select></div><div class="form-group"><label>Tanggal</label><input type="date" name="tanggal_lomba" class="form-input" required></div><div class="form-group"><label>Lokasi</label><select name="id_lokasi" class="form-input" required><?php mysqli_data_seek($lokasi_list, 0); while ($l = mysqli_fetch_assoc($lokasi_list)): ?><option value="<?php echo $l['id_alamat']; ?>"><?php echo $l['nama_tempat']; ?></option><?php endwhile; ?></select></div>
            <div class="form-group"><label>Juri</label><div class="checkbox-grid"><?php mysqli_data_seek($juri_list, 0); while ($j = mysqli_fetch_assoc($juri_list)): ?><label class="checkbox-item"><input type="checkbox" name="id_juri[]" value="<?php echo $j['id_juri']; ?>"> <?php echo $j['nama_juri']; ?></label><?php endwhile; ?></div></div>
            <div class="form-group"><label>Poster</label><input type="file" name="gambar" class="form-input" style="padding: 6px;"></div><button type="submit" name="tambah_lomba" class="btn-action btn-blue">SIMPAN</button></form></div>
            <!-- Juri --><div class="card"><div class="card-title">⚖️ Juri</div><form method="POST"><div class="form-group"><label>Nama</label><input type="text" name="nama_juri_baru" class="form-input" required></div><div class="form-group"><label>Spesialisasi</label><input type="text" name="spesialisasi_baru" class="form-input"></div><button type="submit" name="tambah_juri" class="btn-action btn-purple">SIMPAN</button></form><div style="margin-top:15px;border-top:1px solid #eee;padding-top:10px"><?php mysqli_data_seek($juri_list, 0); while($j = mysqli_fetch_assoc($juri_list)): ?><div class="list-item"><div class="list-info"><strong><?php echo $j['nama_juri']; ?></strong><small><?php echo $j['spesialisasi']; ?></small></div><button class="btn-sm btn-edit" data-id="<?php echo $j['id_juri']; ?>" data-nama="<?php echo htmlspecialchars($j['nama_juri']); ?>" data-sp="<?php echo htmlspecialchars($j['spesialisasi']); ?>" onclick="openEditJuri(this)">Edit</button></div><?php endwhile; ?></div></div>
            
            <!-- SUPER ADMIN: Form Tambah Panitia -->
            <?php if($is_super_admin): ?>
            <div class="card" style="border: 2px solid #d69e2e;">
                <div class="card-title" style="color: #975a16;">👑 Tambah Akun Panitia</div>
                <form method="POST">
                    <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama_panitia_baru" class="form-input" required></div>
                    <div class="form-group"><label>Username</label><input type="text" name="username_baru" class="form-input" required></div>
                    <div class="form-group"><label>Password</label><input type="text" name="password_baru" class="form-input" required></div>
                    <div class="form-group"><label>Level</label>
                        <select name="level_baru" class="form-input"><option value="panitia">Panitia</option><option value="super_admin">Super Admin</option></select>
                    </div>
                    <button type="submit" name="tambah_panitia" class="btn-action btn-red">BUAT AKUN</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Lokasi --><div class="card"><div class="card-title">📍 Lokasi</div><form method="POST"><div class="form-group"><label>Nama</label><input type="text" name="nama_tempat" class="form-input" required></div><div class="form-group"><label>Alamat</label><input type="text" name="alamat_lengkap" class="form-input" required></div><button type="submit" name="tambah_lokasi" class="btn-action btn-green">SIMPAN</button></form></div>
        </div>

        <div class="content-area">
            <!-- Lomba Grid -->
            <div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;"><div class="section-title" style="margin:0">🏆 Lomba Aktif</div><form method="GET"><select name="filter_kategori" class="filter-select" onchange="this.form.submit()"><option value="semua">Semua</option><option value="Akademik" <?php echo $filter_kategori_lomba=='Akademik'?'selected':''; ?>>Akademik</option><option value="Seni" <?php echo $filter_kategori_lomba=='Seni'?'selected':''; ?>>Seni</option><option value="Olahraga" <?php echo $filter_kategori_lomba=='Olahraga'?'selected':''; ?>>Olahraga</option></select></form></div>
                <div class="lomba-grid">
                    <?php mysqli_data_seek($lomba_list, 0); while ($l = mysqli_fetch_assoc($lomba_list)) { $img = "uploads/".$l['gambar']; if(!file_exists($img)) $img = "https://via.placeholder.com/400x200?text=Lomba"; $juri_details = get_juri_details($l['id_juri'], $juri_lookup); ?>
                    <div class="lomba-item">
                        <img src="<?php echo $img; ?>" class="lomba-img">
                        <div class="lomba-body">
                            <div class="lomba-name"><?php echo $l['nama']; ?></div>
                            <div class="lomba-meta">📍 <?php echo $l['nama_tempat']; ?></div>
                            <div style="margin: 5px 0; min-height: 25px;"><?php if(!empty($juri_details)): foreach($juri_details as $jd): ?><span class="juri-badge"><?php echo $jd['nama_juri']; ?></span><?php endforeach; endif; ?></div>
                            <div class="lomba-footer">
                                <button class="btn-sm btn-edit" data-id="<?php echo $l['id_lomba']; ?>" data-nama="<?php echo htmlspecialchars($l['nama']); ?>" data-kat="<?php echo $l['kategori']; ?>" data-tgl="<?php echo $l['tanggal_lomba']; ?>" data-lok="<?php echo $l['id_lokasi']; ?>" data-juri="<?php echo $l['id_juri']; ?>" onclick="openEditLomba(this)">Edit</button>
                                <a href="?hapus_lomba=<?php echo $l['id_lomba']; ?>" onclick="return confirm('Hapus?')" class="btn-sm btn-delete">Hapus</a>
                            </div>
                        </div>
                    </div>
                    <?php } ?>
                </div>
            </div>

            <!-- Tabel Surat -->
            <div class="table-card"><div class="section-title">📊 Data Surat</div><div class="responsive-table"><table><thead><tr><th>Peserta</th><th>Lomba</th><th>Tgl</th><th>Aksi</th></tr></thead><tbody><?php if (mysqli_num_rows($pendaftar_list) > 0): ?><?php while ($p = mysqli_fetch_assoc($pendaftar_list)): ?><tr><td><strong><?php echo $p['nama_peserta']; ?></strong></td><td><?php echo $p['nama_lomba']; ?></td><td><?php echo date('d M Y', strtotime($p['tanggal_registrasi'])); ?></td><td style="text-align: center;"><button class="btn-sm btn-edit" data-id="<?php echo $p['id_surat']; ?>" data-idlomba="<?php echo $p['id_lomba']; ?>" data-isi="<?php echo htmlspecialchars($p['isi_surat']); ?>" onclick="openEditSurat(this)">Edit</button><a href="cetak_surat.php?id=<?php echo $p['id_surat']; ?>" class="btn-sm btn-cetak" target="_blank">Cetak</a><a href="?hapus_surat=<?php echo $p['id_surat']; ?>" onclick="return confirm('Hapus?')" class="btn-sm btn-delete">Hapus</a></td></tr><?php endwhile; ?><?php else: ?><tr><td colspan="4" style="text-align:center; color:#999;">Tidak ada data.</td></tr><?php endif; ?></tbody></table></div></div>

            <!-- Tabel Peserta -->
            <div class="table-card"><div class="section-title">👥 Data Peserta</div><div class="responsive-table"><table><thead><tr><th>Nama</th><th>Team</th><th>Aksi</th></tr></thead><tbody><?php mysqli_data_seek($peserta_list, 0); while ($p = mysqli_fetch_assoc($peserta_list)): ?><tr><td><strong><?php echo $p['nama']; ?></strong></td><td><?php echo $p['team']; ?></td><td style="text-align: center;"><button class="btn-sm btn-edit" data-id="<?php echo $p['id_peserta']; ?>" data-nama="<?php echo htmlspecialchars($p['nama']); ?>" data-team="<?php echo htmlspecialchars($p['team']); ?>" data-email="<?php echo htmlspecialchars($p['email']); ?>" onclick="openEditPeserta(this)">Edit</button><a href="?hapus_peserta=<?php echo $p['id_peserta']; ?>" onclick="return confirm('Hapus?')" class="btn-sm btn-delete">Hapus</a></td></tr><?php endwhile; ?></tbody></table></div></div>

            <!-- Tabel Panitia -->
            <div class="table-card"><div class="section-title">👨‍💻 Daftar Panitia</div><div class="responsive-table"><table><thead><tr><th>Nama</th><th>Level</th><th>Aksi</th></tr></thead><tbody><?php mysqli_data_seek($panitia_list, 0); while ($p = mysqli_fetch_assoc($panitia_list)): ?><tr><td><strong><?php echo $p['nama']; ?></strong> <?php if($p['id_panitia'] == $id_panitia) echo "<small>(Anda)</small>"; ?></td><td><span class="badge-level <?php echo $p['level']=='super_admin' ? 'badge-super' : 'badge-std'; ?>"><?php echo strtoupper($p['level']); ?></span></td><td style="text-align: center;">
            <?php if($is_super_admin): ?>
            <button class="btn-sm btn-edit" data-id="<?php echo $p['id_panitia']; ?>" data-nama="<?php echo htmlspecialchars($p['nama']); ?>" data-level="<?php echo $p['level']; ?>" onclick="openEditPanitia(this)">Edit</button>
            <?php if($p['id_panitia'] != $id_panitia): ?><a href="?hapus_panitia=<?php echo $p['id_panitia']; ?>" onclick="return confirm('Hapus?')" class="btn-sm btn-delete">Hapus</a><?php endif; ?>
            <?php elseif($p['id_panitia'] == $id_panitia): ?>
            <button class="btn-sm btn-edit" data-id="<?php echo $p['id_panitia']; ?>" data-nama="<?php echo htmlspecialchars($p['nama']); ?>" data-level="<?php echo $p['level']; ?>" onclick="openEditPanitia(this)">Edit Profil</button>
            <?php else: ?>
            <span style="color:#aaa">-</span>
            <?php endif; ?>
            </td></tr><?php endwhile; ?></tbody></table></div></div>

        </div>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).style.display = "block"; }
function openEditLokasi(btn) { document.getElementById('id_lokasi_edit').value = btn.getAttribute('data-id'); document.getElementById('nama_tempat_edit').value = btn.getAttribute('data-nama'); document.getElementById('alamat_edit').value = btn.getAttribute('data-alamat'); openModal('modalLokasi'); }
function openEditJuri(btn) { document.getElementById('id_juri_edit').value = btn.getAttribute('data-id'); document.getElementById('nama_juri_edit').value = btn.getAttribute('data-nama'); document.getElementById('spesialisasi_edit').value = btn.getAttribute('data-sp'); openModal('modalJuri'); }
function openEditSurat(btn) { document.getElementById('id_surat_edit').value = btn.getAttribute('data-id'); document.getElementById('id_lomba_surat_edit').value = btn.getAttribute('data-idlomba'); document.getElementById('isi_surat_edit').value = btn.getAttribute('data-isi'); openModal('modalSurat'); }
function openEditLomba(btn) { document.getElementById('id_lomba_edit').value = btn.getAttribute('data-id'); document.getElementById('nama_lomba_edit').value = btn.getAttribute('data-nama'); document.getElementById('kategori_edit').value = btn.getAttribute('data-kat'); document.getElementById('tanggal_edit').value = btn.getAttribute('data-tgl'); document.getElementById('id_lokasi_edit').value = btn.getAttribute('data-lok'); var juriString = btn.getAttribute('data-juri') || ""; var juriIds = juriString.split(','); var checkboxes = document.querySelectorAll('#edit-juri-container input[type="checkbox"]'); checkboxes.forEach(function(cb) { if (juriIds.includes(cb.value.trim())) { cb.checked = true; } else { cb.checked = false; } }); openModal('modalLomba'); }
function openEditPeserta(btn) { document.getElementById('id_peserta_edit').value = btn.getAttribute('data-id'); document.getElementById('nama_peserta_edit').value = btn.getAttribute('data-nama'); document.getElementById('team_edit').value = btn.getAttribute('data-team'); document.getElementById('email_edit').value = btn.getAttribute('data-email'); openModal('modalPeserta'); }
function openEditPanitia(btn) { document.getElementById('id_panitia_edit').value = btn.getAttribute('data-id'); document.getElementById('nama_panitia_edit').value = btn.getAttribute('data-nama'); var levelSelect = document.getElementById('level_edit'); if(levelSelect) levelSelect.value = btn.getAttribute('data-level'); openModal('modalPanitia'); }
</script>
</body>
</html>