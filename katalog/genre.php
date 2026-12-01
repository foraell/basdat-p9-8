<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid      = trim($_SESSION['pengguna_id']);
$genre_id = trim($_GET['id'] ?? '');
$pesan    = '';
$error    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_ke_playlist'])) {
    $ply_id = trim($_POST['playlist_id'] ?? '');
    $sng_id = trim($_POST['lagu_id'] ?? '');

    $cek_milik = pg_query_params(
        $conn,
        "SELECT Nama_playlist FROM Playlist WHERE UPPER(TRIM(Playlist_ID)) = UPPER($1) AND UPPER(TRIM(Pengguna_ID)) = UPPER($2)",
        [$ply_id, $uid]
    );
    $ply_row = pg_fetch_assoc($cek_milik);

    if ($ply_row && $sng_id !== '') {
        $cek_ada = pg_query_params(
            $conn,
            "SELECT 1 FROM Playlist_Lagu WHERE UPPER(TRIM(Playlist_ID)) = UPPER($1) AND UPPER(TRIM(Lagu_ID)) = UPPER($2)",
            [$ply_id, $sng_id]
        );
        if (pg_num_rows($cek_ada) > 0) {
            $error = "Lagu tersebut sudah ada di dalam playlist '" . $ply_row['nama_playlist'] . "'.";
        } else {
            if (pg_query_params($conn, "INSERT INTO Playlist_Lagu (Playlist_ID, Lagu_ID) VALUES ($1, $2)", [$ply_id, $sng_id])) {
                $pesan = "Lagu berhasil ditambahkan ke playlist '" . $ply_row['nama_playlist'] . "'!";
            }
        }
    }
}

$my_playlists_res = pg_query_params(
    $conn,
    "SELECT TRIM(Playlist_ID) AS playlist_id, Nama_playlist FROM Playlist WHERE UPPER(TRIM(Pengguna_ID)) = UPPER($1) ORDER BY Nama_playlist ASC",
    [$uid]
);
$my_playlists = [];
while ($p = pg_fetch_assoc($my_playlists_res)) {
    $my_playlists[] = $p;
}

$res_gnr = pg_query_params($conn, "SELECT * FROM Genre WHERE UPPER(TRIM(Genre_ID)) = UPPER($1)", [$genre_id]);
$genre   = pg_fetch_assoc($res_gnr);

if (!$genre) {
    die("Data genre tidak ditemukan.");
}

$q_lagu = pg_query_params(
    $conn,
    "SELECT 
        TRIM(l.Lagu_ID) AS lagu_id,
        l.Judul_Lagu,
        l.Durasi,
        l.Tahun_Rilis,
        l.File_URL,
        TRIM(a.Album_ID) AS album_id,
        COALESCE(a.Judul_Album, 'Single') AS Nama_Album,
        COALESCE(
            JSON_AGG(DISTINCT JSONB_BUILD_OBJECT('id', TRIM(k.Kreator_ID), 'nama', k.Nama_Kreator)) 
            FILTER (WHERE k.Kreator_ID IS NOT NULL), 
            '[]'
        ) AS Kreator_Json
    FROM Genre_Lagu gl
    JOIN Lagu l ON UPPER(TRIM(gl.Lagu_ID)) = UPPER(TRIM(l.Lagu_ID))
    LEFT JOIN Album a ON UPPER(TRIM(l.Album_ID)) = UPPER(TRIM(a.Album_ID))
    LEFT JOIN Track_Credit tc ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(tc.Lagu_ID))
    LEFT JOIN Kreator k ON UPPER(TRIM(tc.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
    WHERE UPPER(TRIM(gl.Genre_ID)) = UPPER($1)
    GROUP BY l.Lagu_ID, l.Judul_Lagu, l.Durasi, l.Tahun_Rilis, l.File_URL, a.Album_ID, a.Judul_Album
    ORDER BY l.Judul_Lagu ASC",
    [$genre_id]
);

$jumlah_lagu = pg_num_rows($q_lagu);

function formatLabel($col) {
    return ucwords(str_replace('_', ' ', $col));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Genre - <?= htmlspecialchars($genre['nama_genre']) ?></title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.45)), url('/katalog_musik/assets/649p6s4vcqyoa7f.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #333;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 1180px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.96);
            padding: 32px 36px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 18px;
            margin-bottom: 24px;
            gap: 20px;
        }
        .badge-genre {
            background: #dcfce7;
            color: #166534;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            display: inline-block;
        }
        h2 { margin: 6px 0 8px 0; color: #1e293b; font-size: 28px; }
        h3 { margin: 0 0 14px 0; color: #1e293b; font-size: 18px; }
        .btn-back {
            display: inline-block;
            padding: 10px 16px;
            background: #64748b;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
        }
        .alert-ok { background: #dcfce7; color: #166534; padding: 11px 15px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .alert-err { background: #fee2e2; color: #b91c1c; padding: 11px 15px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
            margin-bottom: 28px;
        }
        .detail-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-top: 4px solid #16a34a;
            border-radius: 8px;
            padding: 16px 18px;
        }
        .detail-label { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 600; margin-bottom: 5px; }
        .detail-val { font-size: 16px; font-weight: 600; color: #0f172a; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 11px 12px; text-align: left; }
        th { background: #1e293b; color: #fff; }
        tr:nth-child(even) { background: #f8fafc; }
        a.item-link { color: #1e293b; text-decoration: underline; font-weight: 600; }
        a.item-link:hover { color: #2563eb; }
        .quick-add-form { display: flex; gap: 5px; align-items: center; }
        .quick-add-form select { padding: 5px 7px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; max-width: 125px; }
        .btn-add-ply { background: #16a34a; color: #fff; border: none; padding: 6px 9px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <div>
                <span class="badge-genre">GENRE MUSIK</span>
                <h2><?= htmlspecialchars($genre['nama_genre']) ?></h2>
                <p style="margin:0; color:#475569; font-size:15px;">
                    ID Genre: <strong><?= htmlspecialchars(trim($genre['genre_id'])) ?></strong> &bull; 
                    Total Lagu: <strong><?= $jumlah_lagu ?> lagu</strong>
                </p>
            </div>
            <a href="katalog.php" class="btn-back">&larr; Kembali ke Katalog</a>
        </div>

        <?php if ($pesan): ?><div class="alert-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <?php 
        $has_extra = false;
        foreach ($genre as $k => $v) {
            if (!in_array($k, ['genre_id', 'nama_genre']) && $v !== null && $v !== '') { $has_extra = true; break; }
        }
        ?>
        <?php if ($has_extra): ?>
            <div class="detail-grid">
                <?php foreach ($genre as $kolom => $nilai): ?>
                    <?php if (!in_array($kolom, ['genre_id', 'nama_genre']) && $nilai !== null && $nilai !== ''): ?>
                        <div class="detail-card">
                            <div class="detail-label"><?= htmlspecialchars(formatLabel($kolom)) ?></div>
                            <div class="detail-val"><?= htmlspecialchars($nilai) ?></div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3>Daftar Lagu Bergendre <?= htmlspecialchars($genre['nama_genre']) ?></h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 55px;">No</th>
                    <th>Judul Lagu</th>
                    <th>Kreator / Artis</th>
                    <th>Album</th>
                    <th>Tahun</th>
                    <th>Durasi</th>
                    <th>Tautan</th>
                    <th>Simpan ke Playlist</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($jumlah_lagu > 0): ?>
                    <?php $no = 1; while ($lg = pg_fetch_assoc($q_lagu)): ?>
                        <?php $kreators = json_decode($lg['kreator_json'], true); ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($lg['judul_lagu']) ?></strong></td>
                            <td>
                                <?php if (!empty($kreators)): ?>
                                    <?php 
                                    $links = [];
                                    foreach ($kreators as $kr) {
                                        $links[] = '<a href="kreator.php?id=' . urlencode($kr['id']) . '" class="item-link">' . htmlspecialchars($kr['nama']) . '</a>';
                                    }
                                    echo implode(', ', $links);
                                    ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($lg['album_id']) && $lg['nama_album'] !== 'Single'): ?>
                                    <a href="album.php?id=<?= urlencode($lg['album_id']) ?>" class="item-link">
                                        <?= htmlspecialchars($lg['nama_album']) ?>
                                    </a>
                                <?php else: ?>
                                    Single
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($lg['tahun_rilis']) ?></td>
                            <td><?= gmdate("i:s", (int)$lg['durasi']) ?></td>
                            <td><a href="<?= htmlspecialchars($lg['file_url']) ?>" target="_blank" rel="noopener noreferrer">Dengarkan</a></td>
                            <td>
                                <?php if (!empty($my_playlists)): ?>
                                    <form method="POST" class="quick-add-form">
                                        <input type="hidden" name="lagu_id" value="<?= htmlspecialchars($lg['lagu_id']) ?>">
                                        <select name="playlist_id" required>
                                            <?php foreach ($my_playlists as $mp): ?>
                                                <option value="<?= htmlspecialchars($mp['playlist_id']) ?>">
                                                    <?= htmlspecialchars($mp['nama_playlist']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="tambah_ke_playlist" class="btn-add-ply">+ Tambah</button>
                                    </form>
                                <?php else: ?>
                                    <a href="../playlist/create.php" style="font-size:12px; color:#2563eb;">+ Buat Playlist</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center; padding:20px;">Belum ada lagu yang terhubung ke genre ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
