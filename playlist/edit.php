<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid    = $_SESSION['pengguna_id'];
$ply_id = $_GET['id'] ?? '';

$res_ply  = pg_query_params($conn, "SELECT * FROM Playlist WHERE Playlist_ID = $1 AND Pengguna_ID = $2", [$ply_id, $uid]);
$playlist = pg_fetch_assoc($res_ply);
if (!$playlist) { die("Playlist tidak ditemukan atau Anda tidak memiliki akses."); }

$res_existing = pg_query_params($conn, "SELECT Lagu_ID FROM Playlist_Lagu WHERE Playlist_ID = $1", [$ply_id]);
$existing_ids = [];
while ($r = pg_fetch_assoc($res_existing)) { $existing_ids[] = $r['lagu_id']; }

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

    pg_query($conn, "BEGIN");
    $q1 = pg_query_params(
        $conn,
        "UPDATE Playlist SET Nama_playlist = $1, Deskripsi = $2, Cover_playlist = $3 WHERE Playlist_ID = $4 AND Pengguna_ID = $5",
        [$nama_playlist, $deskripsi, $cover_playlist, $ply_id, $uid]
    );

    $q_del = pg_query_params($conn, "DELETE FROM Playlist_Lagu WHERE Playlist_ID = $1", [$ply_id]);
    $ok_songs = true;
    foreach ($selected_songs as $sng_id) {
        $q_ins = pg_query_params($conn, "INSERT INTO Playlist_Lagu (Playlist_ID, Lagu_ID) VALUES ($1, $2)", [$ply_id, $sng_id]);
        if (!$q_ins) { $ok_songs = false; break; }
    }

    if ($q1 && $q_del && $ok_songs) {
        pg_query($conn, "COMMIT");
        header("Location: read.php");
        exit;
    } else {
        pg_query($conn, "ROLLBACK");
        die("Gagal memperbarui playlist: " . pg_last_error($conn));
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Playlist</title>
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
        .btn-save { background: #f59e0b; color: #fff; }
        .btn-cancel { background: #64748b; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Playlist &amp; Daftar Lagu</h2>
        <form method="POST">
            <div class="form-group">
                <label class="field-label">Nama Playlist</label>
                <input type="text" name="nama_playlist" value="<?= htmlspecialchars($playlist['nama_playlist']) ?>" required>
            </div>
            <div class="form-group">
                <label class="field-label">Deskripsi</label>
                <textarea name="deskripsi" rows="2"><?= htmlspecialchars($playlist['deskripsi']) ?></textarea>
            </div>
            <div class="form-group">
                <label class="field-label">URL Cover Playlist</label>
                <input type="url" name="cover_playlist" value="<?= htmlspecialchars($playlist['cover_playlist']) ?>" required>
            </div>
            <div class="form-group">
                <label class="field-label">Daftar Lagu dalam Playlist</label>
                <div class="song-box">
                    <?php while ($s = pg_fetch_assoc($lagu_list)): ?>
                        <label class="song-item">
                            <input type="checkbox" name="lagu_ids[]" value="<?= htmlspecialchars($s['lagu_id']) ?>" <?= in_array($s['lagu_id'], $existing_ids) ? 'checked' : '' ?>>
                            <strong><?= htmlspecialchars($s['judul_lagu']) ?></strong> &mdash; <?= htmlspecialchars($s['artis']) ?>
                        </label>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-save">Simpan Perubahan</button>
            <a href="read.php" class="btn btn-cancel">Batal</a>
        </form>
    </div>
</body>
</html>
