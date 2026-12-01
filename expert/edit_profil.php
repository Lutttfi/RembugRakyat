<?php
// Memanggil fungsi validasi dan koneksi database.
require_once __DIR__ . "/../validasi.php";

// Memastikan pengguna login dengan role expert.
$user = wajibLogin($connect, "expert");

// Menyimpan pesan error dan nilai awal formulir.
$error = "";
$form = [
    "username" => $user["username"],
    "email" => $user["email"],
    "nomor" => $user["nomor"]
];

// Memproses perubahan profil dan kembali ke halaman profil jika berhasil.
if (isset($_POST["ubah_profil"])) {
    if (prosesEditProfil($connect, $user["Id_User"], $form, $error)) {
        header("Location: profil.php?berhasil=profil");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - RembugRakyat</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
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

    <!-- Area utama halaman edit profil. -->
    <main class="main-content">
        <header class="topbar">
            <div class="topbar-title"><a class="logo logo-dark"></a></div>
            <div class="profile">
                <a href="profil.php" class="avatar"><?= strtoupper(substr(htmlspecialchars($user["username"], ENT_QUOTES, "UTF-8"), 0, 1)); ?></a>
            </div>
        </header>
        <section class="content">
            <div class="profile-header">
                <h1>Edit Profil</h1>
                <p>Perbarui informasi akun RembugRakyat kamu.</p>
            </div>
        </section>
    </main>
</div>

<!-- Modal edit profil; pesan kesalahan berasal dari validasi PHP. -->
<div class="modal tampil">
    <div class="password-modal">
        <div class="modal-head">
            <h2>Edit Profil</h2>
            <a href="profil.php" class="btn-close" aria-label="Kembali ke profil">&times;</a>
        </div>
        <p>Perbarui informasi akun RembugRakyat kamu.</p>
        <?php if (!empty($error)): ?>
            <div class="error">
                <?= $error; ?>
            </div>
        <?php endif; ?>
        <form method="POST" action="edit_profil.php">
            <div class="form-group">
                <label>Username:</label>
                <input type="text" name="username" value="<?= htmlspecialchars($form["username"], ENT_QUOTES, "UTF-8"); ?>">
            </div>
            <div class="form-group">
                <label>Email:</label>
                <input type="text" name="email" value="<?= htmlspecialchars($form["email"], ENT_QUOTES, "UTF-8"); ?>">
            </div>
            <div class="form-group">
                <label>Nomor Telepon:</label>
                <input type="text" name="nomor" value="<?= htmlspecialchars($form["nomor"], ENT_QUOTES, "UTF-8"); ?>">
            </div>
            <div class="form-buttons">
                <button type="submit" name="ubah_profil" class="btn-save">Simpan</button>
                <a href="profil.php" class="btn-back">Batal</a>
            </div>
        </form>
    </div>
</div>

<!-- Dialog logout dapat dibuka tanpa JavaScript melalui CSS :target. -->
<div id="konfirmasi-logout" class="modal">
    <div class="modal-content">
        <h2>Konfirmasi Logout</h2>
        <p>Apakah kamu yakin ingin keluar dari akun RembugRakyat?</p>
        <div class="modal-buttons">
            <a href="edit_profil.php" class="btn-batal">Batal</a>
            <a href="../auth/logout.php" class="btn-keluar">Ya, Keluar</a>
        </div>
    </div>
</div>
</body>
</html>
