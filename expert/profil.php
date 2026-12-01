<?php
// Memanggil validasi, koneksi database, dan fungsi autentikasi.
require_once __DIR__ . "/../validasi.php";

// Memastikan pengguna sudah login dengan role yang sesuai.
$user = wajibLogin($connect, "expert");

// Menyiapkan pesan error dan status modal.
$error = "";
$modal_aktif = "";

// Memproses perubahan password dari formulir.
if (isset($_POST["ubah_password"])) {
    if (prosesUbahPassword($connect, $user["Id_User"], $error)) {
        header("Location: profil.php?berhasil=password");
        exit();
    }
    $modal_aktif = "ubah-password";
}

// Menentukan notifikasi berdasarkan parameter URL.
$berhasil_profil = ($_GET["berhasil"] ?? "") === "profil";
$berhasil_password = ($_GET["berhasil"] ?? "") === "password";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - RembugRakyat</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
    <!-- Navigasi utama untuk pengguna expert. -->
    <aside class="sidebar">
        <a class="logo">
            <span class="ikon-logo">R</span> Rembug<b>Rakyat</b>
        </a>
        <nav class="menu">
            <a href="beranda.php">
                <span>Beranda</span>
            </a>
            <!-- Diberi class 'active' untuk menandai halaman yang sedang dibuka -->
            <a href="diskusi.php">
                <span>Laporan</span>
            </a>
            <a href="riwayat.php">
                <span>Riwayat Tanggapan</span>
            </a>
            <a href="profil.php" class="active">
                <span>Profil Saya</span>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout">
            <span>Keluar</span>
        </a>
    </aside>

    <!-- Area utama untuk menampilkan informasi profil. -->
    <main class="main-content">
        <section class="content">
            <div class="profile-header">
                <h1>Profil Saya</h1>
                <p>Lihat dan kelola informasi akun RembugRakyat kamu.</p>
            </div>
            <!-- Kartu informasi akun pengguna. -->
            <div class="profile-card">
                <div class="profile-avatar"><?= strtoupper(substr(htmlspecialchars($user["username"], ENT_QUOTES, "UTF-8"), 0, 1)); ?></div>
                <h2><?= htmlspecialchars($user["username"], ENT_QUOTES, "UTF-8"); ?></h2>
                <span class="role"><?= htmlspecialchars(ucfirst($user["role"]), ENT_QUOTES, "UTF-8"); ?></span>

                <!-- Notifikasi hasil edit profil atau password. -->
                <?php if ($berhasil_profil): ?>
                    <div class="success">Profil berhasil diperbarui.</div>
                <?php endif; ?>
                <?php if ($berhasil_password): ?>
                    <div class="success">Password berhasil diubah.</div>
                <?php endif; ?>

                <!-- Menampilkan detail profil yang tersimpan di database. -->
                <div class="profile-info">
                    <div class="info-group">
                        <label>Username</label>
                        <p><?= htmlspecialchars($user["username"], ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                    <div class="info-group">
                        <label>Email</label>
                        <p><?= htmlspecialchars($user["email"], ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                    <div class="info-group">
                        <label>Nomor Telepon</label>
                        <p><?= htmlspecialchars($user["nomor"], ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                    <div class="info-group">
                        <label>Role</label>
                        <p><?= htmlspecialchars(ucfirst($user["role"]), ENT_QUOTES, "UTF-8"); ?></p>
                    </div>
                </div>

                <!-- Tombol menuju pengelolaan profil dan password. -->
                <div class="profile-buttons">
                    <a href="edit_profil.php" class="btn-save">Edit Profil</a>
                    <a href="#ubah-password" class="btn-password">Ubah Password</a>
                </div>
            </div>
        </section>
    </main>
</div>

<!-- Modal password: tampil kembali jika validasi PHP gagal. -->
<div id="ubah-password" class="modal <?= $modal_aktif === "ubah-password" ? "tampil" : ""; ?>">
    <div class="password-modal">
        <div class="modal-head">
            <h2>Ubah Password</h2>
            <a href="profil.php" class="btn-close" aria-label="Tutup modal">&times;</a>
        </div>
        <p>Masukkan password baru untuk akun kamu.</p>
        <?php if ($modal_aktif === "ubah-password" && !empty($error)): ?>
            <!-- Pesan error telah di-escape oleh fungsi validasi. -->
            <div class="error"><?= $error; ?></div>
        <?php endif; ?>
        <form method="POST" action="profil.php#ubah-password">
            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="password" placeholder="Masukkan password baru">
            </div>
            <div class="form-group">
                <label>Konfirmasi Password</label>
                <input type="password" name="confirm_password" placeholder="Ulangi password baru">
            </div>
            <div class="form-buttons">
                <button type="submit" name="ubah_password" class="btn-save">Simpan Password</button>
                <a href="profil.php" class="btn-back">Batal</a>
            </div>
        </form>
    </div>
</div>

<!-- Modal konfirmasi logout yang ditampilkan melalui CSS :target. -->
<div id="konfirmasi-logout" class="modal">
    <div class="modal-content">
        <h2>Konfirmasi Logout</h2>
        <p>Apakah kamu yakin ingin keluar dari akun RembugRakyat?</p>
        <div class="modal-buttons">
            <a href="profil.php" class="btn-batal">Batal</a>
            <a href="../auth/logout.php" class="btn-keluar">Ya, Keluar</a>
        </div>
    </div>
</div>
</body>
</html>
