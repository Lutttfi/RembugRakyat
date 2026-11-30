<?php
session_start();
require "../validasi.php";

// Mengecek apakah user sudah login
if (!isset($_SESSION["login"]) && !isset($_SESSION["Id_User"]) && !isset($_SESSION["id_user"])) {
    header("Location: ../auth/masuk.php");
    exit();
}

// Mengambil ID user dari session yang aktif
$id_user = $_SESSION["Id_User"] ?? $_SESSION["id_user"];

// Mengambil data user yang login
$query_user = mysqli_query($connect, "SELECT * FROM user WHERE Id_User = '$id_user'");
$data_user  = mysqli_fetch_assoc($query_user);

if (!$data_user) {
    session_destroy();
    header("Location: ../auth/masuk.php");
    exit();
}

// Mengambil username untuk ditampilkan
$nama_user = $data_user["Username"] ?? $data_user["username"] ?? "Pengguna";

// Mengambil semua laporan dari client
$query_laporan = mysqli_query($connect, "
    SELECT topik.Judul_Topik, topik.Isi_Diskusi, topik.Status, topik.Created_At,
           user.Username AS nama_pelapor, kategori.Nama_Kategori
    FROM topik
    JOIN user ON topik.Id_User = user.Id_User
    JOIN kategori ON topik.Id_Kategori = kategori.Id_Kategori
    ORDER BY topik.Id_Topik DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RembugRakyat - Beranda</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="../css/beranda.css">
    <style>
        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background-color: #e8effd;
            color: #2563eb;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            transition: background-color 0.2s ease;
        }
        .avatar:hover {
            background-color: #dbe6fc;
        }
    </style>
</head>
<body>

<!-- wadah paling luar untuk membungkus seluruh isi halaman -->
<div class="bungkus-utama">

    <!-- kotak menu samping sebelah kiri -->
    <div class="sidebar">
        <a class="logo"><span class="ikon-logo">R</span> Rembug<b>Rakyat</b></a>

        <!-- daftar menu untuk berpindah-pindah halaman -->
        <div class="daftar-menu">
            <a href="beranda.php" class="aktif">Beranda</a>
            <a href="diskusi.php">Laporan</a>
            <a href="riwayat.php">Riwayat Laporan</a>
            <a href="profil.php">Profil Saya</a>
        </div>
        <a href="../auth/logout.php" class="tombol-keluar">Keluar</a>
    </div>

    <!-- wadah utama bagian kanan -->
    <div class="konten-kanan">

        <!-- bar putih paling atas untuk profil -->
        <div class="topbar">
            <div class="judul-atas"></div>

            <div class="profil-user" style="display: flex; align-items: center; gap: 12px;">
                <span style="font-size: 14px; font-weight: 600; color: #1e293b;">
                    <?= htmlspecialchars($nama_user); ?>
                </span>
                <a href="profil.php" class="avatar" title="Lihat Profil">
                    <?= strtoupper(substr(htmlspecialchars($nama_user), 0, 1)); ?>
                </a>
            </div>
        </div>

        <!-- wadah isi konten tengah -->
        <div class="isi-halaman">

            <!-- kotak judul halaman "Beranda" dan sapaan selamat datang -->
            <div class="header-beranda">
                <h1>Beranda</h1>
                <p>Selamat Datang <?= htmlspecialchars($nama_user); ?>!</p>
            </div>

            <!-- kotak putih besar untuk menampilkan semua laporan -->
            <div class="kotak-laporan">
                <div class="list-item">
                    <!-- mengambil semua laporan dari database -->
                    <?php while ($row = mysqli_fetch_assoc($query_laporan)) : ?>
                        <div class="item-laporan-lengkap">
                            <div class="atas-laporan">
                                <div class="teks-laporan">
                                    <!-- menampilkan judul laporannya -->
                                    <h3><?= htmlspecialchars($row["Judul_Topik"]); ?></h3>
                                    
                                    <!-- menampilkan info dari pelapor, kategori, dan kapan dibuat -->
                                    <span class="tanggal">
                                        Oleh <b><?= htmlspecialchars($row["nama_pelapor"]); ?></b> • 
                                        Kategori: <?= htmlspecialchars($row["Nama_Kategori"]); ?> • 
                                        <?= htmlspecialchars($row["Created_At"]); ?>
                                    </span>
                                    
                                    <!-- menampilkan isi laporannya -->
                                    <p class="isi-singkat"><?= nl2br(htmlspecialchars($row["Isi_Diskusi"])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

        </div>

    </div>

</div>

</body>
</html>