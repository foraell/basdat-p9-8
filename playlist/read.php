<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid = trim($_SESSION['pengguna_id']);

// Menggunakan SELECT * agar tidak error meskipun nama kolom cover berbeda
$q_ply = pg_query_params(
    $conn,
    "SELECT * 
     FROM Playlist 
     WHERE UPPER(TRIM(Pengguna_ID)) = UPPER($1) 
     ORDER BY Playlist_ID ASC",
    [$uid]
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Playlist Saya - Katalog Musik</title>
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
            max-width: 1220px;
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
        .btn {
            display: inline-block;
            padding: 10px 16px;
            text-decoration: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
        }
        .btn-back { background: #64748b; color: #fff; }
        .btn-add { background: #16a34a; color: #fff; }
        .btn-edit { background: #f59e0b; color: #fff; padding: 7px 12px; font-size: 13px; }
        .btn-del { background: #dc2626; color: #fff; padding: 7px 12px; font-size: 13px; }
        .btn-play { background: #dc2626; color: #fff; padding: 5px 11px; font-size: 12px; border-radius: 5px; text-decoration: none; font-weight: 600; white-space: nowrap; }
        .btn-play:hover { background: #b91c1c; }

        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 12px 14px; text-align: left; vertical-align: top; }
        th { background: #1e293b; color: #fff; }
        tr:nth-child(even) { background: #f8fafc; }

        .playlist-cover {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            display: block;
            background: #e2e8f0;
        }
        .cover-placeholder {
            width: 72px;
            height: 72px;
            border-radius: 8px;
            border: 1px dashed #94a3b8;
            background: #f1f5f9;
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 4px;
        }

        details { border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; padding: 8px 12px; }
        summary { font-weight: 600; color: #2563eb; cursor: pointer; user-select: none; }
        summary:hover { text-decoration: underline; }
        .song-dropdown-list {
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            max-height: 190px;
            overflow-y: auto;
        }
        .song-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 4px;
            border-bottom: 1px dashed #e2e8f0;
            gap: 10px;
        }
        .song-row:last-child { border-bottom: none; }
        .song-meta { font-size: 14px; color: #1e293b; }
        .song-meta span { color: #64748b; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <h2>Playlist Milik <?= htmlspecialchars($_SESSION['nama_pengguna']) ?></h2>
            <div>
                <a href="../index.php" class="btn btn-back">&larr; Beranda</a>
                <a href="create.php" class="btn btn-add">+ Buat Playlist Baru</a>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 96px; text-align:center;">Cover</th>
                    <th style="width: 110px;">ID</th>
                    <th style="width: 185px;">Nama Playlist</th>
                    <th style="width: 200px;">Deskripsi</th>
                    <th>Daftar Lagu &amp; Putar YouTube</th>
                    <th style="width: 185px; text-align:center;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($q_ply && pg_num_rows($q_ply) > 0): ?>
                    <?php while ($ply = pg_fetch_assoc($q_ply)): ?>
                        <?php
                        $pid = trim($ply['playlist_id'] ?? '');
                        $nama_ply = $ply['nama_playlist'] ?? '';
                        $desk_ply = $ply['deskripsi'] ?? '';

                        // Deteksi otomatis kolom gambar apa pun namanya di tabel Playlist
                        $cover = '';
                        foreach ($ply as $col => $val) {
                            if (preg_match('/(cover|gambar|foto|image|url)/i', $col) && !empty(trim((string)$val))) {
                                $cover = trim((string)$val);
                                break;
                            }
                        }

                        $q_songs = pg_query_params(
                            $conn,
                            "SELECT 
                                TRIM(l.Lagu_ID) AS lagu_id,
                                l.Judul_Lagu,
                                l.Durasi,
                                l.File_URL,
                                COALESCE(STRING_AGG(DISTINCT k.Nama_Kreator, ', '), '-') AS Artis
                            FROM Playlist_Lagu pl
                            JOIN Lagu l ON UPPER(TRIM(pl.Lagu_ID)) = UPPER(TRIM(l.Lagu_ID))
                            LEFT JOIN Track_Credit tc ON UPPER(TRIM(l.Lagu_ID)) = UPPER(TRIM(tc.Lagu_ID))
                            LEFT JOIN Kreator k ON UPPER(TRIM(tc.Kreator_ID)) = UPPER(TRIM(k.Kreator_ID))
                            WHERE UPPER(TRIM(pl.Playlist_ID)) = UPPER($1)
                            GROUP BY l.Lagu_ID, l.Judul_Lagu, l.Durasi, l.File_URL
                            ORDER BY l.Judul_Lagu ASC",
                            [$pid]
                        );
                        $jumlah_lagu = $q_songs ? pg_num_rows($q_songs) : 0;
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <?php if ($cover !== ''): ?>
                                    <img src="<?= htmlspecialchars($cover) ?>" alt="Cover <?= htmlspecialchars($nama_ply) ?>" class="playlist-cover">
                                <?php else: ?>
                                    <div class="cover-placeholder">No Cover</div>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($pid) ?></td>
                            <td><strong><?= htmlspecialchars($nama_ply) ?></strong></td>
                            <td><?= htmlspecialchars($desk_ply) ?></td>
                            <td>
                                <?php if ($jumlah_lagu > 0): ?>
                                    <details>
                                        <summary>Lihat <?= $jumlah_lagu ?> Lagu (Klik untuk buka)</summary>
                                        <div class="song-dropdown-list">
                                            <?php while ($sng = pg_fetch_assoc($q_songs)): ?>
                                                <div class="song-row">
                                                    <div class="song-meta">
                                                        <strong><?= htmlspecialchars($sng['judul_lagu']) ?></strong><br>
                                                        <span><?= htmlspecialchars($sng['artis']) ?> &bull; <?= gmdate("i:s", (int)$sng['durasi']) ?></span>
                                                    </div>
                                                    <a href="<?= htmlspecialchars($sng['file_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn-play">&#9654; YouTube</a>
                                                </div>
                                            <?php endwhile; ?>
                                        </div>
                                    </details>
                                <?php else: ?>
                                    <span style="color:#64748b; font-style:italic;">Belum ada lagu. Klik "Edit / Isi Lagu".</span>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap; text-align:center;">
                                <a href="edit.php?id=<?= urlencode($pid) ?>" class="btn btn-edit">Edit / Isi Lagu</a>
                                <a href="delete.php?id=<?= urlencode($pid) ?>" class="btn btn-del" onclick="return confirm('Yakin ingin menghapus playlist <?= htmlspecialchars($nama_ply, ENT_QUOTES) ?>?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center; padding:22px;">Belum ada playlist untuk akun <strong><?= htmlspecialchars($_SESSION['nama_pengguna']) ?></strong>. Klik <strong>+ Buat Playlist Baru</strong> di kanan atas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
