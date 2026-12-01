<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid      = trim($_SESSION['pengguna_id']);
$album_id = trim($_GET['id'] ?? '');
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

$res_alb = pg_query_params(
    $conn,
    "SELECT a.*, k.Nama_Kreator 
     FROM Album a 
     LEFT JOIN Kreator k ON UPPER(TRIM(a.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
     WHERE UPPER(TRIM(a.Album_ID)) = UPPER($1)",
    [$album_id]
);
$album = pg_fetch_assoc($res_alb);

if (!$album) {
    die("Data album tidak ditemukan.");
}

$q_lagu = pg_query_params(
    $conn,
    "SELECT 
        TRIM(l.Lagu_ID) AS lagu_id,
        l.Judul_Lagu,
        l.Durasi,
        l.Tahun_Rilis,
        l.File_URL,
        COALESCE(
            JSON_AGG(DISTINCT JSONB_BUILD_OBJECT('id', TRIM(k.Kreator_ID), 'nama', k.Nama_Kreator)) 
            FILTER (WHERE k.Kreator_ID IS NOT NULL), 
            '[]'
        ) AS Kreator_Json,
        COALESCE(
            JSON_AGG(DISTINCT JSONB_BUILD_OBJECT('id', TRIM(g.Genre_ID), 'nama', g.Nama_Genre)) 
            FILTER (WHERE g.Genre_ID IS NOT NULL), 
            '[]'
        ) AS Genre_Json
    FROM Lagu l
    LEFT JOIN Track_Credit tc ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(tc.Lagu_ID))
    LEFT JOIN Kreator k ON UPPER(TRIM(tc.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
    LEFT JOIN Genre_Lagu gl ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(gl.Lagu_ID))
    LEFT JOIN Genre g ON UPPER(TRIM(gl.Genre_ID)) = UPPER(TRIM(g.Genre_ID))
    WHERE UPPER(TRIM(l.Album_ID)) = UPPER($1)
    GROUP BY l.Lagu_ID, l.Judul_Lagu, l.Durasi, l.Tahun_Rilis, l.File_URL
    ORDER BY l.Lagu_ID ASC",
    [$album_id]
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
    <title>Album - <?= htmlspecialchars($album['judul_album']) ?></title>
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
            padding-bottom: 20px;
            margin-bottom: 24px;
            gap: 20px;
        }
        .album-identity { display: flex; gap: 20px; align-items: flex-start; }
        .album-cover {
            width: 225px;
            height: 225px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #cbd5e1;
            flex-shrink: 0;
            background: #e2e8f0;
        }
        .badge-album {
            background: #e0f2fe;
            color: #0369a1;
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
            border-top: 4px solid #0284c7;
            border-radius: 8px;
            padding: 16px 18px;
        }
        .detail-label { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 600; margin-bottom: 5px; }
        .detail-val { font-size: 17px; font-weight: 700; color: #0f172a; word-break: break-word; }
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
            <div class="album-identity">
                <?php if (!empty($album['cover_url'])): ?>
                    <img src="<?= htmlspecialchars($album['cover_url']) ?>" alt="Cover <?= htmlspecialchars($album['judul_album']) ?>" class="album-cover">
                <?php endif; ?>
                <div>
                    <span class="badge-album">ALBUM</span>
                    <h2><?= htmlspecialchars($album['judul_album']) ?></h2>
                    <p style="margin:0; color:#475569; font-size:15px; line-height:1.6;">
                        <?php if (!empty($album['nama_kreator'])): ?>
                            Oleh: <a href="kreator.php?id=<?= urlencode(trim($album['kreator_id'])) ?>" class="item-link"><?= htmlspecialchars($album['nama_kreator']) ?></a> &bull; 
                        <?php endif; ?>
                        ID Album: <strong><?= htmlspecialchars(trim($album['album_id'])) ?></strong> &bull; 
                        Total Lagu: <strong><?= $jumlah_lagu ?> lagu</strong>
                    </p>
                </div>
            </div>
            <a href="katalog.php" class="btn-back">&larr; Kembali ke Katalog</a>
        </div>

        <?php if ($pesan): ?><div class="alert-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="detail-grid">
            <?php foreach ($album as $kolom => $nilai): ?>
                <?php if (!in_array($kolom, ['album_id', 'judul_album', 'cover_url', 'kreator_id', 'nama_kreator']) && $nilai !== null && $nilai !== ''): ?>
                    <div class="detail-card">
                        <div class="detail-label"><?= htmlspecialchars(formatLabel($kolom)) ?></div>
                        <div class="detail-val"><?= htmlspecialchars($nilai) ?></div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>

        <h3>Daftar Lagu dalam Album Ini</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 55px;">No</th>
                    <th>Judul Lagu</th>
                    <th>Kreator / Artis</th>
                    <th>Genre</th>
                    <th>Durasi</th>
                    <th>Tautan</th>
                    <th>Simpan ke Playlist</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($jumlah_lagu > 0): ?>
                    <?php $no = 1; while ($lg = pg_fetch_assoc($q_lagu)): ?>
                        <?php 
                        $kreators = json_decode($lg['kreator_json'], true); 
                        $genres   = json_decode($lg['genre_json'], true);
                        ?>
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
                                <?php if (!empty($genres)): ?>
                                    <?php 
                                    $g_links = [];
                                    foreach ($genres as $gn) {
                                        $g_links[] = '<a href="genre.php?id=' . urlencode($gn['id']) . '" class="item-link">' . htmlspecialchars($gn['nama']) . '</a>';
                                    }
                                    echo implode(', ', $g_links);
                                    ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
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
                    <tr><td colspan="7" style="text-align:center; padding:20px;">Belum ada lagu yang terhubung ke album ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
