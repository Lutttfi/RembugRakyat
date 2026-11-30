<?php
// Panggil file validasi.php yang berisi koneksi database dan fungsi cek login
require_once __DIR__ . "/../validasi.php";
// Pastikan user sudah login dan punya role 'expert', lalu ambil datanya
$user = wajibLogin($connect, "expert");
// Simpan ID dan nama expert yang sedang login
$id_expert = (int) $user["Id_User"];
$nama_expert = $user["Username"] ?? $user["username"] ?? "Expert";
// Siapkan variabel penampung pesan error validasi dan ID topik/respon yang bermasalah
$error_respon = "";
$error_topik_id = 0;
$error_edit_respon = "";
$error_edit_id = 0;
// Cek apakah tombol kirim tanggapan baru ditekan
if (isset($_POST["kirim_respon"])) {
    // Ambil ID topik dan isi tanggapan dari form
    $id_topik   = (int) ($_POST["id_topik"] ?? 0);
    $isi_respon = trim($_POST["isi_respon"] ?? "");
    // Validasi: pastikan isi tanggapan tidak kosong
    if ($isi_respon === "") {
        $error_respon   = "Gagal mengirim: Isi tanggapan tidak boleh kosong.";
        $error_topik_id = $id_topik;
    } elseif ($id_topik > 0) {
        // Simpan tanggapan baru ke tabel respon menggunakan prepared statement
        $stmt_ins = mysqli_prepare($connect, "INSERT INTO respon (Id_User, Id_Topik, Isi_Respon) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt_ins, "iis", $id_expert, $id_topik, $isi_respon);
        mysqli_stmt_execute($stmt_ins);
        // Otomatis ubah status topik menjadi 'Selesai' setelah ditanggapi
        $status_baru = "Selesai";
        $stmt_status = mysqli_prepare($connect, "UPDATE topik SET Status = ? WHERE Id_Topik = ?");
        mysqli_stmt_bind_param($stmt_status, "si", $status_baru, $id_topik);
        mysqli_stmt_execute($stmt_status);
        // Arahkan kembali ke halaman diskusi dan fokus langsung ke topik yang baru dibalas
        header("Location: diskusi.php?berhasil=tambah#topik-" . $id_topik);
        exit();
    }
}
// Cek apakah tombol simpan edit tanggapan ditekan
if (isset($_POST["simpan_edit_respon"])) {
    // Ambil ID respon, ID topik, dan isi tanggapan yang baru
    $id_respon  = (int) ($_POST["id_respon"] ?? 0);
    $id_topik   = (int) ($_POST["id_topik"] ?? 0);
    $isi_respon = trim($_POST["isi_respon"] ?? "");
    // Validasi: isi tanggapan yang diedit tidak boleh kosong
    if ($isi_respon === "") {
        $error_edit_respon = "Gagal memperbarui: Isi tanggapan tidak boleh kosong.";
        $error_edit_id     = $id_respon;
    } elseif ($id_respon > 0) {
        // Update isi tanggapan di database (dibatasi hanya milik expert yang sedang login)
        $stmt_upd = mysqli_prepare($connect, "UPDATE respon SET Isi_Respon = ? WHERE Id_Respon = ? AND Id_User = ?");
        mysqli_stmt_bind_param($stmt_upd, "sii", $isi_respon, $id_respon, $id_expert);
        mysqli_stmt_execute($stmt_upd);
        // Arahkan kembali ke halaman diskusi dengan notifikasi berhasil edit
        header("Location: diskusi.php?berhasil=edit#topik-" . $id_topik);
        exit();
    }
}
// Cek apakah tombol hapus tanggapan ditekan
if (isset($_POST["hapus_respon"])) {
    // Ambil ID respon dan ID topik terkait
    $id_respon = (int) ($_POST["id_respon"] ?? 0);
    $id_topik  = (int) ($_POST["id_topik"] ?? 0);
    if ($id_respon > 0) {
        // Hapus tanggapan dari database (hanya jika milik expert yang sedang login)
        $stmt_del = mysqli_prepare($connect, "DELETE FROM respon WHERE Id_Respon = ? AND Id_User = ?");
        mysqli_stmt_bind_param($stmt_del, "ii", $id_respon, $id_expert);
        mysqli_stmt_execute($stmt_del);
        // Cek apakah masih ada sisa tanggapan lain di topik ini
        if ($id_topik > 0) {
            $stmt_cek = mysqli_prepare($connect, "SELECT COUNT(*) AS total FROM respon WHERE Id_Topik = ?");
            mysqli_stmt_bind_param($stmt_cek, "i", $id_topik);
            mysqli_stmt_execute($stmt_cek);
            $res_cek  = mysqli_stmt_get_result($stmt_cek);
            $data_cek = mysqli_fetch_assoc($res_cek);
            // Kalau tanggapannya sudah habis (0), kembalikan status topik menjadi 'Terbuka'
            if ((int) ($data_cek["total"] ?? 0) === 0) {
                $status_kembali = "Terbuka";
                $stmt_status = mysqli_prepare($connect, "UPDATE topik SET Status = ? WHERE Id_Topik = ?");
                mysqli_stmt_bind_param($stmt_status, "si", $status_kembali, $id_topik);
                mysqli_stmt_execute($stmt_status);
            }
        }
        // Arahkan kembali ke halaman diskusi dengan notifikasi berhasil hapus
        header("Location: diskusi.php?berhasil=hapus#topik-" . $id_topik);
        exit();
    }
}
// Tentukan ID tanggapan yang sedang diedit (prioritaskan ID dari error validasi jika ada, kalau tidak ambil dari parameter URL ?edit)
$edit_id = $error_edit_id > 0 ? $error_edit_id : (isset($_GET["edit"]) ? (int) $_GET["edit"] : 0);
// Ambil semua data topik diskusi beserta nama pengirim dan kategorinya, urutkan dari yang terbaru
$query_topik = mysqli_query($connect, "
    SELECT t.*, u.Username, k.Nama_Kategori 
    FROM topik t
    LEFT JOIN user u ON t.Id_User = u.Id_User
    LEFT JOIN kategori k ON t.Id_Kategori = k.Id_Kategori
    ORDER BY t.Id_Topik DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rembug Rakyat - Laporan & Tanggapan Expert</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="layout">
    <!-- SIDEBAR NAVIGASI -->
    <aside class="sidebar">
        <a class="logo">
            <span class="ikon-logo">R</span> Rembug<b>Rakyat</b>
        </a>
        <nav class="menu">
            <a href="beranda.php">
                <span>Beranda</span>
            </a>
            <!-- Diberi class 'active' untuk menandai halaman yang sedang dibuka -->
            <a href="diskusi.php" class="active">
                <span>Laporan</span>
            </a>
            <a href="riwayat.php">
                <span>Riwayat Tanggapan</span>
            </a>
            <a href="profil.php">
                <span>Profil Saya</span>
            </a>
        </nav>
        <a href="../auth/logout.php" class="logout">
            <span>Keluar</span>
        </a>
    </aside>
    <!-- KONTEN UTAMA -->
    <main class="main-content">
        <!-- TOPBAR -->
        <header class="topbar">
            <div class="topbar-title"></div>

            <div class="profile flex-center">
                <span class="profile-name">
                    <?= htmlspecialchars($nama_expert); ?>
                </span>
                <a href="profil.php" class="avatar" title="Lihat Profil">
                    <?= strtoupper(substr(htmlspecialchars($nama_expert), 0, 1)); ?>
                </a>
            </div>
        </header>
        <section class="content">
            <!-- HEADER HALAMAN -->
            <div class="form-header mb-20">
                <div class="header-icon">
                </div>
                <div class="header-text">
                    <h1>Laporan & Diskusi Masuk</h1>
                    <p>Tinjau laporan dari masyarakat dan berikan tanggapan resmi.</p>
                </div>
            </div>
            <!-- Tampilkan notifikasi hijau sesuai aksi yang berhasil dilakukan (tambah/edit/hapus) -->
            <?php if (isset($_GET['berhasil'])): ?>
                <?php
                    $pesan_sukses = "Tanggapan berhasil dikirim.";
                    if ($_GET['berhasil'] === 'edit')  $pesan_sukses = "Tanggapan berhasil diperbarui.";
                    if ($_GET['berhasil'] === 'hapus') $pesan_sukses = "Tanggapan berhasil dihapus.";
                ?>
                <div class="alert-success">
                    <?= $pesan_sukses; ?>
                </div>
            <?php endif; ?>
            <!-- Cek apakah ada topik masuk di database -->
            <?php if ($query_topik && mysqli_num_rows($query_topik) > 0): ?>
                <!-- Looping setiap topik masuk -->
                <?php while ($topik = mysqli_fetch_assoc($query_topik)): ?>
                    <?php
                        $id_topik_cur  = (int) $topik['Id_Topik'];
                        $status_cur    = $topik['Status'] ?? 'Terbuka';
                        $sudah_dijawab = ($status_cur === 'Selesai');
                        // Ambil semua tanggapan dari seluruh expert untuk topik ini, urutkan dari yang terlama
                        $stmt_resp = mysqli_prepare($connect, "
                            SELECT r.*, u.Username 
                            FROM respon r
                            LEFT JOIN user u ON r.Id_User = u.Id_User
                            WHERE r.Id_Topik = ?
                            ORDER BY r.Created_At ASC
                        ");
                        mysqli_stmt_bind_param($stmt_resp, "i", $id_topik_cur);
                        mysqli_stmt_execute($stmt_resp);
                        $query_respon = mysqli_stmt_get_result($stmt_resp);
                    ?>
                    <!-- Kartu masing-masing topik dengan ID anchor untuk scroll otomatis -->
                    <div id="topik-<?= $id_topik_cur; ?>" class="form-container topic-block">
                        <!-- HEADER TOPIK -->
                        <div class="topic-head">
                            <div>
                                <span class="meta-small">
                                    Oleh: <b><?= htmlspecialchars($topik['Username'] ?? 'Anonim'); ?></b> &bull;
                                    Kategori: <b><?= htmlspecialchars($topik['Nama_Kategori'] ?? '-'); ?></b> &bull;
                                    Dibuat: <?= date('d M Y, H:i', strtotime($topik['Created_At'])); ?>
                                </span>
                                <h3 class="topic-title">
                                    <?= htmlspecialchars($topik['Judul_Topik']); ?>
                                </h3>
                            </div>
                            <!-- Badge status topik: hijau jika 'Selesai', biru jika masih 'Terbuka' -->
                            <span class="badge-status <?= $sudah_dijawab ? 'badge-selesai' : 'badge-terbuka'; ?>">
                                <?= $sudah_dijawab ? 'Telah Ditanggapi' : htmlspecialchars($status_cur); ?>
                            </span>
                        </div>
                        <!-- ISI DISKUSI -->
                        <p class="topic-text">
                            <?= nl2br(htmlspecialchars($topik['Isi_Diskusi'])); ?>
                        </p>
                        <!-- Cek apakah topik memiliki file lampiran -->
                        <?php if (!empty($topik['Lampiran'])): ?>
                            <?php
                                $nama_file = $topik['Lampiran'];
                                // Daftar kemungkinan lokasi folder tempat file lampiran disimpan
                                $lokasi_cek = [
                                    "../uploads/" . $nama_file,
                                    "../client/uploads/" . $nama_file,
                                    "../assets/uploads/" . $nama_file,
                                    "../img/" . $nama_file,
                                    "../images/" . $nama_file
                                ];
                                // Cari lokasi file yang benar-benar ada di server
                                $url_lampiran = "../uploads/" . $nama_file;
                                foreach ($lokasi_cek as $path) {
                                    if (file_exists(__DIR__ . "/" . $path)) {
                                        $url_lampiran = $path;
                                        break;
                                    }
                                }
                            ?>
                            <div class="attach-wrap">
                                <a href="<?= htmlspecialchars($url_lampiran); ?>" target="_blank" class="attach-link">
                                    Lihat Lampiran (<?= htmlspecialchars($nama_file); ?>)
                                </a>
                            </div>
                        <?php endif; ?>
                        <!-- Tampilkan daftar tanggapan jika sudah ada yang membalas -->
                        <?php if ($query_respon && mysqli_num_rows($query_respon) > 0): ?>
                            <div class="respon-box">
                                <strong class="respon-box-title">
                                    Tanggapan Expert (<?= mysqli_num_rows($query_respon); ?>):
                                </strong>
                                <!-- Looping setiap tanggapan yang ada -->
                                <?php while ($resp = mysqli_fetch_assoc($query_respon)): ?>
                                    <?php
                                        $id_resp_cur   = (int) $resp['Id_Respon'];
                                        // Cek apakah tanggapan ini ditulis oleh expert yang sedang login
                                        $milik_sendiri = ((int) $resp['Id_User'] === $id_expert);
                                        // Cek apakah tanggapan pernah diedit (Updated_At berbeda dengan Created_At)
                                        $sudah_diedit  = (!empty($resp['Updated_At']) && $resp['Updated_At'] !== $resp['Created_At']);
                                    ?>
                                    <div class="respon-item <?= $milik_sendiri ? 'respon-milik' : 'respon-lain'; ?>">
                                        <div class="respon-head">
                                            <span class="meta-small">
                                                <b><?= htmlspecialchars($resp['Username'] ?? 'Expert'); ?></b>
                                                <!-- Tampilkan lencana 'Anda' jika tanggapan milik sendiri -->
                                                <?= $milik_sendiri ? '<span class="badge-anda">Anda</span>' : ''; ?>
                                                &bull; <?= date('d M Y, H:i', strtotime($resp['Created_At'])); ?>
                                                <!-- Tampilkan keterangan waktu edit jika tanggapan pernah diperbarui -->
                                                <?php if ($sudah_diedit): ?>
                                                    <span class="edited-note">
                                                        (Diedit: <?= date('d M Y, H:i', strtotime($resp['Updated_At'])); ?>)
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                            <!-- Tampilkan tombol Edit & Hapus khusus untuk tanggapan milik sendiri dan tidak sedang diedit -->
                                            <?php if ($milik_sendiri && $edit_id !== $id_resp_cur): ?>
                                                <div class="flex-center">
                                                    <a href="diskusi.php?edit=<?= $id_resp_cur; ?>#topik-<?= $id_topik_cur; ?>" class="link-small">
                                                        Edit
                                                    </a>
                                                    <!-- Form hapus tanggapan menggunakan metode POST -->
                                                    <form method="POST" action="diskusi.php" class="form-inline">
                                                        <input type="hidden" name="id_respon" value="<?= $id_resp_cur; ?>">
                                                        <input type="hidden" name="id_topik" value="<?= $id_topik_cur; ?>">
                                                        <button type="submit" name="hapus_respon" class="btn-link-danger">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Jika tanggapan ini sedang dalam mode edit, tampilkan form edit -->
                                        <?php if ($milik_sendiri && $edit_id === $id_resp_cur): ?>
                                            <form method="POST" action="diskusi.php#topik-<?= $id_topik_cur; ?>" class="edit-respon-form">
                                                <input type="hidden" name="id_respon" value="<?= $id_resp_cur; ?>">
                                                <input type="hidden" name="id_topik" value="<?= $id_topik_cur; ?>">
                                                <!-- Tampilkan pesan error jika validasi edit gagal -->
                                                <?php if ($error_edit_respon !== "" && $error_edit_id === $id_resp_cur): ?>
                                                    <div class="alert-error-sm">
                                                        <?= htmlspecialchars($error_edit_respon); ?>
                                                    </div>
                                                <?php endif; ?>
                                                <textarea name="isi_respon" rows="3" class="textarea-edit"><?= $error_edit_id === $id_resp_cur ? '' : htmlspecialchars($resp['Isi_Respon']); ?></textarea>
                                                <div class="row-gap-8">
                                                    <button type="submit" name="simpan_edit_respon" class="btn btn-small">Simpan Perubahan</button>
                                                    <a href="diskusi.php#topik-<?= $id_topik_cur; ?>" class="btn btn-outline-cancel btn-small no-underline">Batal</a>
                                                </div>
                                            </form>
                                        <!-- Jika tidak sedang diedit, tampilkan teks tanggapan seperti biasa -->
                                        <?php else: ?>
                                            <p class="respon-text">
                                                <?= nl2br(htmlspecialchars($resp['Isi_Respon'])); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                        <!-- FORM TAMBAH TANGGAPAN BARU -->
                        <form method="POST" action="diskusi.php#topik-<?= $id_topik_cur; ?>" class="form-tanggapan">
                            <input type="hidden" name="id_topik" value="<?= $id_topik_cur; ?>">
                            <!-- Tampilkan pesan error jika pengiriman tanggapan gagal -->
                            <?php if ($error_respon !== "" && $error_topik_id === $id_topik_cur): ?>
                                <div class="alert-error-md">
                                    <?= htmlspecialchars($error_respon); ?>
                                </div>
                            <?php endif; ?>
                            <div class="field-group">
                                <label class="field-label-lg">Tambah Tanggapan:</label>
                                <textarea name="isi_respon" rows="3" class="textarea-new" placeholder="Tulis tanggapan atau masukan Anda untuk topik ini..."></textarea>
                            </div>
                            <div class="row-end">
                                <button type="submit" name="kirim_respon" class="btn">Kirim Tanggapan</button>
                            </div>
                        </form>
                    </div>
                <?php endwhile; ?>
            <!-- Jika belum ada laporan masuk sama sekali -->
            <?php else: ?>
                <div class="form-container empty-card-lg">
                    <p class="text-muted">Belum ada topik diskusi atau laporan yang masuk.</p>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>