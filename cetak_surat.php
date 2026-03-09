<?php
include 'config.php';

// Validasi ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID Surat tidak ditemukan.");
}

$id_surat = intval($_GET['id']);


$sql = "SELECT 
            peserta.nama as nama_peserta, 
            peserta.team, 
            peserta.alamat as alamat_peserta,
            lomba.nama as nama_lomba, 
            lomba.gambar as gambar_lomba,
            lomba.tanggal_lomba,
            alamat.nama_tempat, 
            alamat.alamat as alamat_lokasi, 
            surat_lomba.isi_surat,
            registrasi.tanggal_registrasi
        FROM surat_lomba
        JOIN peserta ON surat_lomba.id_peserta = peserta.id_peserta
        JOIN lomba ON surat_lomba.id_lomba = lomba.id_lomba
        JOIN alamat ON lomba.id_lokasi = alamat.id_alamat
        JOIN registrasi ON surat_lomba.id_registrasi = registrasi.id_registrasi
        WHERE surat_lomba.id_surat = '$id_surat'";

$result = mysqli_query($koneksi, $sql);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Data surat tidak ditemukan.");
}


$background_image = "";
if (!empty($data['gambar_lomba'])) {
    $file_path = "uploads/" . $data['gambar_lomba'];
    if (file_exists($file_path)) {
        $background_image = $file_path;
    }
}


function tgl_indo($tanggal){
    $bulan = array (1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
    $pecahkan = explode('-', $tanggal);
    return $pecahkan[2] . ' ' . $bulan[ (int)$pecahkan[1] ] . ' ' . $pecahkan[0];
}

$tanggal_sekarang = tgl_indo(date('Y-m-d'));
$tanggal_lomba = tgl_indo($data['tanggal_lomba']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Keterangan - <?php echo $data['nama_peserta']; ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background-color: #f0f0f0;
            margin: 0;
            padding: 20px;
            font-size: 12pt;
            color: #000;
        }
        
        .paper {
            background: white;
            width: 21cm;
            min-height: 29.7cm;
            padding: 2cm;
            margin: 0 auto;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            position: relative; 
            overflow: hidden;
            z-index: 1;
        }


        .paper::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('<?php echo $background_image; ?>');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            opacity: 0.15; 
            z-index: -1; 
            filter: grayscale(20%); 
        }

        @media print {
            body { background: none; padding: 0; margin: 0; }
            .paper { 
                box-shadow: none; 
                width: 100%; 
                height: auto; 
                border: none; 
                margin: 0; 
                padding: 0;
                -webkit-print-color-adjust: exact; 
                print-color-adjust: exact; 
            }
            .print-btn { display: none; }
        }

        .header-surat {
            text-align: center;
            border-bottom: 3px double #000;
            padding-bottom: 15px;
            margin-bottom: 30px;
            position: relative; z-index: 2;
        }
        .header-surat h1 {
            margin: 0;
            font-size: 18pt;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .header-surat h2 {
            margin: 5px 0 0 0;
            font-size: 14pt;
            font-weight: normal;
        }
        .judul-surat {
            text-align: center;
            margin: 40px 0;
            position: relative; z-index: 2;
        }
        .judul-surat h3 {
            margin: 0;
            font-size: 14pt;
            text-decoration: underline;
            font-weight: bold;
        }
        .judul-surat p {
            margin: 5px 0 0 0;
            font-size: 12pt;
        }
        .isi-surat {
            line-height: 1.8;
            text-align: justify;
            position: relative; z-index: 2;
        }
        .data-peserta {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            position: relative; z-index: 2;
        }
        .data-peserta td {
            padding: 3px 0;
            vertical-align: top;
        }
        .data-peserta .label {
            width: 120px;
        }
        .tanda-tangan {
            margin-top: 60px;
            width: 50%;
            float: right;
            text-align: center;
            position: relative; z-index: 2;
        }
        .tanda-tangan .nama {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 80px;
        }
        .tanda-tangan .jabatan {
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        @media screen {
            .print-btn {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 10px 20px;
                background: #667eea;
                color: white;
                border: none;
                border-radius: 5px;
                cursor: pointer;
                font-family: sans-serif;
                z-index: 999;
            }
            .print-btn:hover { background: #5a67d8; }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()">🖨️ Cetak Surat</button>

    <div class="paper">
        <!-- Kop Surat -->
        <div class="header-surat">
            <h1>SANGGAR SENI BAGUS PANGUS</h1>
            <h2>PENDAFTARAN LOMBA ONLINE</h2>
            <p>Website: www.sanggarbaguspangus.com | Email: sanggarbaguspangus@gmail.com</p>
        </div>

        <!-- Judul Surat -->
        <div class="judul-surat">
            <h3>SURAT KETERANGAN LOMBA</h3>
            <p>Nomor: <strong><?php echo sprintf("%03d", $id_surat); ?>/SKL/SSBP/<?php echo date('Y'); ?></strong></p>
        </div>

        <!-- Isi Surat -->
        <div class="isi-surat">
            <p>Yang bertanda tangan di bawah ini, Panitia Lomba, menerangkan dengan sesungguhnya bahwa:</p>

            <table class="data-peserta">
                <tr>
                    <td class="label">Nama</td>
                    <td>: <strong><?php echo strtoupper($data['nama_peserta']); ?></strong></td>
                </tr>
                <tr>
                    <td class="label">Team / Grup</td>
                    <td>: <?php echo $data['team'] ? $data['team'] : '-'; ?></td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td>: <?php echo $data['alamat_peserta']; ?></td>
                </tr>
            </table>

            <p style="margin-top: 20px;">
                Adalah benar-benar telah terdaftar sebagai peserta dalam kegiatan :
            </p>

            <table class="data-peserta">
                <tr>
                    <td class="label">Nama Lomba</td>
                    <td>: <strong><?php echo $data['nama_lomba']; ?></strong></td>
                </tr>
                <tr>
                    <td class="label">Hari / Tanggal</td>
                    <td>: <?php echo $tanggal_lomba; ?></td>
                </tr>
                <tr>
                    <td class="label">Lokasi</td>
                    <td>: <?php echo $data['nama_tempat'] . " - " . $data['alamat_lokasi']; ?></td>
                </tr>
            </table>

            <p style="margin-top: 20px;">
                <?php 
                if(!empty($data['isi_surat'])) {
                    echo "<strong>Keterangan Tambahan:</strong><br>";
                    echo $data['isi_surat'];
                } else {
                    echo "Demikian surat keterangan ini dibuat untuk dapat dipergunakan sebagaimana mestinya.";
                }
                ?>
            </p>
        </div>

        <!-- Tanda Tangan -->
        <div class="tanda-tangan">
            <p class="jabatan">Panitia Pelaksana,</p>
            <br><br><br><br>
            <p class="nama">Ttd. Panitia</p>
        </div>
    </div>
</body>
</html>