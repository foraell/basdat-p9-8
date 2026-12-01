<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid   = $_SESSION['pengguna_id'];
$error = '';

$lagu_list = pg_query($conn, "
    SELECT 
        l.Lagu_ID, 
        l.Judul_Lagu, 
        COALESCE(STRING_AGG(DISTINCT k.Nama_Kreator, ', '), '-') AS Artis
    FROM Lagu l
    LEFT JOIN Track_Credit tc ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(tc.Lagu_ID))
    LEFT JOIN Kreator k ON UPPER(TRIM(tc.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
    GROUP BY l.Lagu_ID, l.Judul_Lagu
    ORDER BY l.Judul_Lagu ASC
");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_playlist  = trim($_POST['nama_playlist']);
    $deskripsi      = trim($_POST['deskripsi']);
    $cover_playlist = trim($_POST['cover_playlist']);
    $selected_songs = $_POST['lagu_ids'] ?? [];

    if ($nama_playlist === '' || $cover_playlist === '') {
        $error = "Nama playlist dan URL cover wajib diisi.";
    } else {
        $ply_id = 'PLY' . str_pad(mt_rand(10, 9999999), 7, '0', STR_PAD_LEFT);

        pg_query($conn, "BEGIN");
        $q1 = pg_query_params(
            $conn,
            "INSERT INTO Playlist (Playlist_ID, Nama_playlist, Cover_playlist, Deskripsi, Pengguna_ID) VALUES ($1, $2, $3, $4, $5)",
            [$ply_id, $nama_playlist, $cover_playlist, $deskripsi, $uid]
        );

        $ok_songs = true;
        foreach ($selected_songs as $sng_id) {
            $q2 = pg_query_params($conn, "INSERT INTO Playlist_Lagu (Playlist_ID, Lagu_ID) VALUES ($1, $2)", [$ply_id, $sng_id]);
            if (!$q2) { $ok_songs = false; break; }
        }

        if ($q1 && $ok_songs) {
            pg_query($conn, "COMMIT");
            header("Location: read.php");
            exit;
        } else {
            $error = "Gagal membuat playlist: " . pg_last_error($conn);
            pg_query($conn, "ROLLBACK");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buat Playlist Baru</title>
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
        .container { width: 100%; max-width: 650px; margin: 0 auto; background: #fff; padding: 25px 30px; border-radius: 8px; border: 1px solid #cbd5e1; }
        h2 { margin-top: 0; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; color: #1e293b; }
        .form-group { margin-bottom: 15px; }
        label.field-label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        input[type="text"], input[type="url"], textarea { width: 100%; padding: 9px 11px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
        .song-box { border: 1px solid #cbd5e1; border-radius: 5px; padding: 12px; max-height: 220px; overflow-y: auto; background: #f8fafc; }
        .song-item { display: block; margin-bottom: 8px; font-size: 14px; cursor: pointer; }
        .btn { padding: 10px 18px; border: none; border-radius: 5px; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-save { background: #16a34a; color: #fff; }
        .btn-cancel { background: #64748b; color: #fff; }
        .alert { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 5px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Buat Playlist Baru</h2>
        <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="field-label">Nama Playlist</label>
                <input type="text" name="nama_playlist" placeholder="Misal: Lagu Fokus Belajar" required>
            </div>
            <div class="form-group">
                <label class="field-label">Deskripsi</label>
                <textarea name="deskripsi" rows="2" placeholder="Deskripsi singkat playlist..."></textarea>
            </div>
            <div class="form-group">
                <label class="field-label">URL Cover Playlist</label>
                <input type="url" name="cover_playlist" value="https://cdn.katalogmusik.com/playlist/default.jpg" required>
            </div>
            <div class="form-group">
                <label class="field-label">Pilih Lagu ke Dalam Playlist</label>
                <div class="song-box">
                    <?php while ($s = pg_fetch_assoc($lagu_list)): ?>
                        <label class="song-item">
                            <input type="checkbox" name="lagu_ids[]" value="<?= htmlspecialchars($s['lagu_id']) ?>">
                            <strong><?= htmlspecialchars($s['judul_lagu']) ?></strong> &mdash; <?= htmlspecialchars($s['artis']) ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-save">Simpan Playlist</button>
            <a href="read.php" class="btn btn-cancel">Batal</a>
        </form>
    </div>
</body>
</html>
