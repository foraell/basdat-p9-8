<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid   = trim($_SESSION['pengguna_id']);
$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_ke_playlist'])) {
    $ply_id = trim($_POST['playlist_id'] ?? '');
    $sng_id = trim($_POST['lagu_id'] ?? '');

    if ($ply_id === '' || $sng_id === '') {
        $error = "Silakan pilih playlist tujuan terlebih dahulu.";
    } else {
        $cek_milik = pg_query_params(
            $conn,
            "SELECT Nama_playlist FROM Playlist WHERE UPPER(TRIM(Playlist_ID)) = UPPER($1) AND UPPER(TRIM(Pengguna_ID)) = UPPER($2)",
            [$ply_id, $uid]
        );
        $ply_row = pg_fetch_assoc($cek_milik);

        if (!$ply_row) {
            $error = "Playlist tidak valid.";
        } else {
            $cek_ada = pg_query_params(
                $conn,
                "SELECT 1 FROM Playlist_Lagu WHERE UPPER(TRIM(Playlist_ID)) = UPPER($1) AND UPPER(TRIM(Lagu_ID)) = UPPER($2)",
                [$ply_id, $sng_id]
            );

            if (pg_num_rows($cek_ada) > 0) {
                $error = "Lagu tersebut sudah ada di dalam playlist '" . $ply_row['nama_playlist'] . "'.";
            } else {
                $ins = pg_query_params(
                    $conn,
                    "INSERT INTO Playlist_Lagu (Playlist_ID, Lagu_ID) VALUES ($1, $2)",
                    [$ply_id, $sng_id]
                );
                if ($ins) {
                    $pesan = "Lagu berhasil ditambahkan ke playlist '" . $ply_row['nama_playlist'] . "'!";
                } else {
                    $error = "Gagal menambahkan lagu: " . pg_last_error($conn);
                }
            }
        }
    }
}

$genre_list = pg_query($conn, "SELECT TRIM(Genre_ID) AS genre_id, Nama_Genre FROM Genre ORDER BY Nama_Genre ASC");

$my_playlists_res = pg_query_params(
    $conn,
    "SELECT TRIM(Playlist_ID) AS playlist_id, Nama_playlist FROM Playlist WHERE UPPER(TRIM(Pengguna_ID)) = UPPER($1) ORDER BY Nama_playlist ASC",
    [$uid]
);
$my_playlists = [];
while ($p = pg_fetch_assoc($my_playlists_res)) {
    $my_playlists[] = $p;
}

$keyword      = trim($_GET['q'] ?? '');
$genre_filter = trim($_GET['genre'] ?? '');

$query = "
    SELECT 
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
        ) AS Kreator_Json,
        COALESCE(
            JSON_AGG(DISTINCT JSONB_BUILD_OBJECT('id', TRIM(g.Genre_ID), 'nama', g.Nama_Genre)) 
            FILTER (WHERE g.Genre_ID IS NOT NULL), 
            '[]'
        ) AS Genre_Json
    FROM Lagu l
    LEFT JOIN Album a ON UPPER(TRIM(l.Album_ID)) = UPPER(TRIM(a.Album_ID))
    LEFT JOIN Track_Credit tc ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(tc.Lagu_ID))
    LEFT JOIN Kreator k ON UPPER(TRIM(tc.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
    LEFT JOIN Genre_Lagu gl ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(gl.Lagu_ID))
    LEFT JOIN Genre g ON UPPER(TRIM(gl.Genre_ID)) = UPPER(TRIM(g.Genre_ID))
    WHERE (l.Judul_Lagu ILIKE $1 OR k.Nama_Kreator ILIKE $1 OR a.Judul_Album ILIKE $1 OR g.Nama_Genre ILIKE $1)
      AND ($2 = '' OR EXISTS (
          SELECT 1 FROM Genre_Lagu gl2 
          WHERE UPPER(TRIM(gl2.Lagu_ID)) = UPPER(TRIM(l.Lagu_ID)) 
            AND UPPER(TRIM(gl2.Genre_ID)) = UPPER($2)
      ))
    GROUP BY l.Lagu_ID, l.Judul_Lagu, l.Durasi, l.Tahun_Rilis, l.File_URL, a.Album_ID, a.Judul_Album
    ORDER BY l.Judul_Lagu ASC
";

$result = pg_query_params($conn, $query, ['%' . $keyword . '%', $genre_filter]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jelajahi Katalog Lagu</title>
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
            max-width: 1260px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.96);
            padding: 32px 36px;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 16px;
            margin-bottom: 22px;
        }
        h2 { margin: 0; color: #1e293b; font-size: 26px; }
        .search-form { display: flex; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; }
        .search-form input {
            flex: 2;
            min-width: 240px;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }
        .search-form select {
            flex: 1;
            min-width: 180px;
            padding: 11px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
            background: #fff;
        }
        .btn {
            display: inline-block;
            padding: 11px 18px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }
        .btn-back { background: #64748b; color: #fff; }
        .btn-search { background: #2563eb; color: #fff; }
        .btn-reset { background: #e2e8f0; color: #1e293b; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 11px 15px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .alert-err { background: #fee2e2; color: #b91c1c; padding: 11px 15px; border-radius: 6px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 11px 12px; text-align: left; }
        th { background: #1e293b; color: #fff; }
        tr:nth-child(even) { background: #f8fafc; }
        a.item-link { color: #1e293b; text-decoration: underline; font-weight: 600; }
        a.item-link:hover { color: #2563eb; }
        .quick-add-form { display: flex; gap: 5px; align-items: center; }
        .quick-add-form select { padding: 5px 7px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; max-width: 125px; }
        .btn-add-ply { background: #16a34a; color: #fff; border: none; padding: 6px 9px; border-radius: 4px; font-size: 12px; font-weight: 600; cursor: pointer; white-space: nowrap; }
        .btn-add-ply:hover { background: #15803d; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h2>Jelajahi Katalog Lagu</h2>
            <div>
                <a href="../playlist/read.php" class="btn btn-search" style="margin-right:6px;">Playlist Saya</a>
                <a href="../index.php" class="btn btn-back">&larr; Beranda</a>
            </div>
        </div>

        <?php if ($pesan): ?><div class="alert-ok"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <form method="GET" class="search-form">
            <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari judul lagu, nama artis, album, atau genre...">
            <select name="genre">
                <option value="">-- Semua Genre --</option>
                <?php while ($g = pg_fetch_assoc($genre_list)): ?>
                    <option value="<?= htmlspecialchars($g['genre_id']) ?>" <?= ($genre_filter === $g['genre_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nama_genre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
            <button type="submit" class="btn btn-search">Filter / Cari</button>
            <?php if ($keyword !== '' || $genre_filter !== ''): ?>
                <a href="katalog.php" class="btn btn-reset">Reset</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Judul Lagu</th>
                    <th>Kreator / Artis</th>
                    <th>Album</th>
                    <th>Genre</th>
                    <th>Tahun</th>
                    <th>Durasi</th>
                    <th>Tautan</th>
                    <th>Simpan ke Playlist</th>
                </tr>
            </thead>
            <tbody>
                <?php if (pg_num_rows($result) > 0): ?>
                    <?php while ($row = pg_fetch_assoc($result)): ?>
                        <?php 
                        $kreators = json_decode($row['kreator_json'], true); 
                        $genres   = json_decode($row['genre_json'], true);
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['judul_lagu']) ?></strong></td>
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
                                <?php if (!empty($row['album_id']) && $row['nama_album'] !== 'Single'): ?>
                                    <a href="album.php?id=<?= urlencode($row['album_id']) ?>" class="item-link">
                                        <?= htmlspecialchars($row['nama_album']) ?>
                                    </a>
                                <?php else: ?>
                                    Single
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
                            <td><?= htmlspecialchars($row['tahun_rilis']) ?></td>
                            <td><?= gmdate("i:s", (int)$row['durasi']) ?></td>
                            <td><a href="<?= htmlspecialchars($row['file_url']) ?>" target="_blank" rel="noopener noreferrer">Dengarkan</a></td>
                            <td>
                                <?php if (!empty($my_playlists)): ?>
                                    <form method="POST" class="quick-add-form">
                                        <input type="hidden" name="lagu_id" value="<?= htmlspecialchars($row['lagu_id']) ?>">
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
                    <tr><td colspan="8" style="text-align:center; padding:20px;">Lagu tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
