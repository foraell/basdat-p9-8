<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid   = $_SESSION['pengguna_id'];
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_baru = trim($_POST['nama_pengguna']);
    $email_input   = trim($_POST['email']);

    // Cek apakah username baru dipakai akun lain
    $cek_user = pg_query_params(
        $conn,
        "SELECT Pengguna_ID FROM Pengguna WHERE LOWER(Nama_Pengguna) = LOWER($1) AND Pengguna_ID <> $2",
        [$username_baru, $uid]
    );

    if (pg_num_rows($cek_user) > 0) {
        $error = "Username sudah dipakai akun lain.";
    } else {
        $email_simpan = ($email_input !== '')
            ? $email_input
            : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $username_baru)) . '_' . substr($uid, -3) . '@katalogmusik.local';

        $upd = pg_query_params(
            $conn,
            "UPDATE Pengguna SET Nama_Pengguna = $1, Email = $2 WHERE Pengguna_ID = $3",
            [$username_baru, $email_simpan, $uid]
        );

        if ($upd) {
            $_SESSION['nama_pengguna'] = $username_baru;
            $_SESSION['email']         = $email_simpan;
            $pesan = "Profil berhasil diperbarui.";
        } else {
            $error = "Gagal memperbarui profil: " . pg_last_error($conn);
        }
    }

    // Proses Hapus Akun (Melengkapi CRUD Pengguna)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_akun'])) {
    pg_query($conn, "BEGIN");
    // Hapus data turunan milik pengguna terlebih dahulu agar tidak melanggar Foreign Key
    $del_pl_lagu = pg_query_params($conn, "DELETE FROM Playlist_Lagu WHERE Playlist_ID IN (SELECT Playlist_ID FROM Playlist WHERE Pengguna_ID = $1)", [$uid]);
    $del_pl      = pg_query_params($conn, "DELETE FROM Playlist WHERE Pengguna_ID = $1", [$uid]);
    $del_usr     = pg_query_params($conn, "DELETE FROM Pengguna WHERE Pengguna_ID = $1", [$uid]);

    if ($del_pl_lagu && $del_pl && $del_usr) {
        pg_query($conn, "COMMIT");
        session_destroy();
        header("Location: ../login.php");
        exit;
    } else {
        pg_query($conn, "ROLLBACK");
        $error = "Gagal menghapus akun: " . pg_last_error($conn);
    }
}

}

$profil = pg_fetch_assoc(pg_query_params($conn, "SELECT * FROM Pengguna WHERE Pengguna_ID = $1", [$uid]));
$email_tampil = (str_ends_with($profil['email'], '@katalogmusik.local')) ? '' : $profil['email'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Akun Saya</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            /* Lapisan gelap transparan 45% + gambar background */
            background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.45)), url('/katalog_musik/assets/649p6s4vcqyoa7f.jpeg');
            background-size: cover;         /* Menutupi seluruh layar tanpa gepeng */
            background-position: center;    /* Posisi gambar tepat di tengah */
            background-repeat: no-repeat;   /* Gambar tidak berulang-ulang */
            background-attachment: fixed;   /* Gambar diam saat halaman di-scroll */
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .container { width: 100%; max-width: 550px; margin: 0 auto; background: #fff; padding: 25px 30px; border-radius: 8px; border: 1px solid #cbd5e1; }
        .header-bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; margin-bottom: 20px; }
        h2 { margin: 0; color: #1e293b; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        input { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
        input[readonly] { background: #e2e8f0; color: #475569; }
        .btn { display: inline-block; padding: 9px 16px; border-radius: 5px; text-decoration: none; font-weight: 600; font-size: 13px; border: none; cursor: pointer; }
        .btn-save { background: #2563eb; color: #fff; }
        .btn-back { background: #64748b; color: #fff; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 14px; }
        .alert-err { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h2>Profil Akun Saya</h2>
            <a href="../index.php" class="btn btn-back">&larr; Beranda</a>
        </div>
        <?php if ($pesan): ?><div class="alert-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>ID Pengguna</label>
                <input type="text" value="<?= htmlspecialchars($profil['pengguna_id']) ?>" readonly>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="nama_pengguna" value="<?= htmlspecialchars($profil['nama_pengguna']) ?>" required>
            </div>
            <div class="form-group">
                <label>Email <span style="font-weight:normal; color:#64748b;">(Opsional)</span></label>
                <input type="email" name="email" value="<?= htmlspecialchars($email_tampil) ?>" placeholder="Kosongkan jika belum ingin menambahkan email">
            </div>
            <button type="submit" class="btn btn-save">Simpan Perubahan</button>
        </form>
        <hr style="margin: 24px 0; border: 0; border-top: 1px solid #e2e8f0;">
        <form method="POST" onsubmit="return confirm('Yakin ingin menghapus akun ini secara permanen beserta seluruh playlist Anda?');">
            <button type="submit" name="hapus_akun" class="btn" style="background: #dc2626; color: #fff; width: 100%;">
                Hapus Akun
            </button>
        </form>
    </div>
</body>
</html>
