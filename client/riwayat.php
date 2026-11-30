<?php
// Mulai session untuk mengecek status login user
session_start();
// Hubungkan ke file koneksi database
include '../database/koneksi.php';
// Cek apakah user sudah login
if (!isset($_SESSION['Id_User']) && !isset($_SESSION['id_user'])) {
    // Jika belum login, arahkan ke halaman masuk
    header("Location: ../auth/masuk.php");
    exit;
}
// Ambil ID user dari session
$id_user = $_SESSION['Id_User'] ?? $_SESSION['id_user'];
// Ambil data profil user yang sedang login dari database
$query_user = mysqli_query($connect, "SELECT * FROM user WHERE Id_User = '$id_user'");
$data_user  = mysqli_fetch_assoc($query_user);
// Jika data user tidak ditemukan, hapus session dan kembalikan ke halaman login
if (!$data_user) {
    session_destroy();
    header("Location: ../auth/masuk.php");
    exit;
}
// Pastikan hanya role 'client' yang bisa mengakses halaman ini
$role = strtolower($data_user['Role'] ?? $data_user['role'] ?? '');
if ($role !== 'client') {
    header("Location: ../expert/beranda.php");
    exit;
}
// Ambil username untuk ditampilkan di topbar
$nama_tampil = $data_user['Username'] ?? $data_user['username'] ?? 'Pengguna';
// Ambil pesan sukses atau error dari session (hasil proses sebelumnya)
$pesan_sukses = $_SESSION['pesan_sukses'] ?? '';
$errors       = $_SESSION['errors'] ?? [];
// Hapus pesan dari session agar tidak muncul berulang saat di-refresh
unset($_SESSION['pesan_sukses'], $_SESSION['errors']);
// Ambil ID topik dari parameter URL (?edit=ID) jika user menekan tombol edit, ubah ke integer
$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
// Siapkan array untuk menampung semua data kategori (dipakai di dropdown form edit)
$daftar_kategori = [];
$q_kat = mysqli_query($connect, "SELECT * FROM kategori ORDER BY Id_Kategori ASC");
while ($k = mysqli_fetch_assoc($q_kat)) {
    $daftar_kategori[] = $k;
}
// Ambil semua topik milik user ini, gabungkan dengan tabel kategori dan user, urutkan dari yang terbaru
$query_topik = mysqli_query($connect, "
    SELECT t.*, k.Nama_Kategori, u.Username 
    FROM topik t
    LEFT JOIN kategori k ON t.Id_Kategori = k.Id_Kategori
    LEFT JOIN user u ON t.Id_User = u.Id_User
    WHERE t.Id_User = '$id_user'
    ORDER BY t.Created_At DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rembug Rakyat - Riwayat Diskusi</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <a href="beranda.php" class="logo">
           <span class="ikon-logo">R</span> Rembug<b>Rakyat</b>
        </a>
        <nav class="menu">
            <a href="beranda.php">
                <span>Beranda</span>
            </a>
            <a href="diskusi.php">
                <span>Laporan</span>
            </a>
            <!-- Diberi class 'active' untuk menandai halaman yang sedang dibuka -->
            <a href="riwayat.php" class="active">
                <span>Riwayat Laporan</span>
            </a>
            <a href="profil.php">
                <span>Profil Saya</span>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout">
            <span>Keluar</span>
        </a>
    </aside>
    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-title">
                <a href="beranda.php" class="logo logo-dark">
                    <span class="ikon-logo">R</span> Rembug<b>Rakyat</b>
                </a>
            </div>
            <div class="profile flex-center">
                <span class="profile-name">
                    <?= htmlspecialchars($nama_tampil); ?>
                </span>
                <a href="profil.php" class="avatar" title="Lihat Profil">
                    <?= strtoupper(substr(htmlspecialchars($nama_tampil), 0, 1)); ?>
                </a>
            </div>
        </header>
        <section class="content">
            <!-- Tampilkan alert hijau jika ada pesan sukses -->
            <?php if (!empty($pesan_sukses)) : ?>
                <div class="alert-success">
                    <?= htmlspecialchars($pesan_sukses); ?>
                </div>
            <?php endif; ?>
            <!-- Tampilkan alert merah jika ada error database -->
            <?php if (!empty($errors['database'])) : ?>
                <div class="alert-error">
                    <?= htmlspecialchars($errors['database']); ?>
                </div>
            <?php endif; ?>
            <!-- HEADER & TOMBOL BUAT TOPIK BARU -->
            <div class="discussion-heading heading-bar">
                <h2>Riwayat Laporan & Diskusi Saya</h2>
                <a href="diskusi.php" class="btn no-underline">+ Buat Topik Baru</a>
            </div>
            <div class="topic-list">
                <!-- Cek apakah user memiliki riwayat topik -->
                <?php if (mysqli_num_rows($query_topik) > 0) : ?>
                    <!-- Looping setiap topik milik user -->
                    <?php while ($topik = mysqli_fetch_assoc($query_topik)) : ?>
                        <?php
                        // Simpan ID topik saat ini
                        $id_topik = $topik['Id_Topik'];
                        // Ambil daftar tanggapan dari Expert untuk topik ini
                        $query_respon = mysqli_query($connect, "
                            SELECT r.*, u.Username AS Nama_Expert 
                            FROM respon r
                            LEFT JOIN user u ON r.Id_User = u.Id_User
                            WHERE r.Id_Topik = '$id_topik'
                            ORDER BY r.Id_Respon ASC
                        ");
                        // Hitung jumlah tanggapan yang masuk
                        $jumlah_respon    = mysqli_num_rows($query_respon);
                        // Cek status apakah sudah ditanggapi (ada respon atau statusnya 'Selesai')
                        $sudah_ditanggapi = ($jumlah_respon > 0 || ($topik['Status'] ?? '') === 'Selesai');
                        ?>
                        <!-- TOPIC CARD DINAMIS -->
                        <div class="topic-card">
                            <div class="topic-top">
                                <span class="topic-category"><?= htmlspecialchars($topik['Nama_Kategori'] ?? 'Umum'); ?></span>
                                <div class="flex-center">
                                    <!-- Jika sudah ditanggapi, tampilkan status selesai -->
                                    <?php if ($sudah_ditanggapi) : ?>
                                        <span class="topic-status sudah-ditanggapi">Sudah Ditanggapi</span>
                                    <!-- Jika belum ditanggapi, tampilkan status menunggu dan tombol Edit -->
                                    <?php else : ?>
                                        <span class="topic-status menunggu-tanggapan">Menunggu Tanggapan</span>
                                        <a href="riwayat.php?edit=<?= $id_topik; ?>" class="link-edit">
                                            Edit Laporan
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <!-- Jika user sedang mengedit topik ini dan statusnya belum ditanggapi, tampilkan form edit -->
                            <?php if ($edit_id == $id_topik && !$sudah_ditanggapi) : ?>
                                <!-- FORM EDIT LAPORAN CLIENT -->
                                <form action="validasi.php" method="POST" class="edit-form">
                                    <!-- Input tersembunyi untuk mengirim ID topik yang diedit -->
                                    <input type="hidden" name="id_topik" value="<?= $id_topik; ?>">
                                    <div class="field-group">
                                        <label class="field-label">Judul Laporan / Topik</label>
                                        <input type="text" name="judul" value="<?= htmlspecialchars($topik['Judul_Topik']); ?>" class="input-edit <?= !empty($errors['judul']) ? 'input-error' : ''; ?>">
                                        <?php if (!empty($errors['judul'])) : ?>
                                            <small class="error-text-sm">
                                                <?= htmlspecialchars($errors['judul']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="field-group">
                                        <label class="field-label">Kategori</label>
                                        <select name="kategori" class="input-edit <?= !empty($errors['kategori']) ? 'input-error' : ''; ?>">
                                            <!-- Looping array kategori untuk opsi pilihan -->
                                            <?php foreach ($daftar_kategori as $kat) : ?>
                                                <option value="<?= $kat['Id_Kategori']; ?>" <?= ($topik['Id_Kategori'] == $kat['Id_Kategori']) ? 'selected' : ''; ?>>
                                                    <?= htmlspecialchars($kat['Nama_Kategori']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (!empty($errors['kategori'])) : ?>
                                            <small class="error-text-sm">
                                                <?= htmlspecialchars($errors['kategori']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="field-group">
                                        <label class="field-label">Isi Laporan / Diskusi</label>
                                        <textarea name="isi" rows="4" class="input-edit <?= !empty($errors['isi']) ? 'input-error' : ''; ?>"><?= htmlspecialchars($topik['Isi_Diskusi']); ?></textarea>
                                        <?php if (!empty($errors['isi'])) : ?>
                                            <small class="error-text-sm">
                                                <?= htmlspecialchars($errors['isi']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="row-gap-10">
                                        <button type="submit" name="update_topik" class="btn">Simpan Perubahan</button>
                                        <a href="riwayat.php" class="btn btn-outline-cancel no-underline">Batal</a>
                                    </div>
                                </form>
                            <!-- Jika tidak sedang mode edit, tampilkan detail topik seperti biasa -->
                            <?php else : ?>
                                <h3><?= htmlspecialchars($topik['Judul_Topik']); ?></h3>
                                <div class="topic-info">
                                    Oleh <strong><?= htmlspecialchars($topik['Username'] ?? 'Saya'); ?></strong> · <?= date('d M Y H:i', strtotime($topik['Created_At'])); ?>
                                </div>
                                <!-- nl2br mengubah baris baru menjadi tag <br> agar rapi -->
                                <p class="topic-content"><?= nl2br(htmlspecialchars($topik['Isi_Diskusi'])); ?></p>
                            <?php endif; ?>
                            <!-- AREA TANGGAPAN EXPERT -->
                            <div class="response-area">
                                <h4>Tanggapan Expert</h4>
                                <!-- Jika sudah ada tanggapan yang masuk -->
                                <?php if ($jumlah_respon > 0) : ?>
                                    <!-- Looping semua tanggapan dari Expert -->
                                    <?php while ($respon = mysqli_fetch_assoc($query_respon)) : ?>
                                        <div class="response-card">
                                            <div class="expert-name">
                                                <span class="expert-avatar"><?= strtoupper(substr(htmlspecialchars($respon["Nama_Expert"] ?? "E"), 0, 1)); ?></span>
                                                <strong><?= htmlspecialchars($respon['Nama_Expert'] ?? 'Expert'); ?></strong>
                                                <span class="expert-label">Expert</span>
                                            </div>
                                            <p><?= nl2br(htmlspecialchars($respon['Isi_Respon'] ?? $respon['Respon'] ?? '')); ?></p>
                                            <!-- Tampilkan waktu tanggapan dikirim jika tersedia -->
                                            <?php if (!empty($respon['Created_At'])) : ?>
                                                <small><?= date('d M Y H:i', strtotime($respon['Created_At'])); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    <?php endwhile; ?>
                                    <p class="note-muted">
                                        Topik ini telah ditanggapi dan ditutup. Punya pembahasan lain? <a href="diskusi.php" class="link-strong">Buat Topik Baru</a>.
                                    </p>
                                <!-- Jika belum ada tanggapan sama sekali -->
                                <?php else : ?>
                                    <p class="empty-response">Belum ada tanggapan dari Expert.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <!-- Jika user belum pernah membuat topik sama sekali -->
                <?php else : ?>
                    <div class="topic-card empty-card">
                        <p>Anda belum pernah membuat topik diskusi.</p>
                        <a href="diskusi.php" class="btn btn-inline">Mulai Topik Pertama</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
</body>
</html>