<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$kreator_id = trim($_GET['id'] ?? '');

$res_k = pg_query_params($conn, "SELECT * FROM Kreator WHERE UPPER(TRIM(Kreator_ID)) = UPPER($1)", [$kreator_id]);
$kreator = pg_fetch_assoc($res_k);

if (!$kreator) {
    die("Data kreator tidak ditemukan.");
}

$res_solo  = pg_query_params($conn, "SELECT * FROM Musisi_Solo WHERE UPPER(TRIM(Kreator_ID)) = UPPER($1)", [$kreator_id]);
$data_solo = pg_fetch_assoc($res_solo);

$res_band  = pg_query_params($conn, "SELECT * FROM Grup_Band WHERE UPPER(TRIM(Kreator_ID)) = UPPER($1)", [$kreator_id]);
$data_band = pg_fetch_assoc($res_band);

$q_lagu = pg_query_params(
    $conn,
    "SELECT 
        TRIM(l.Lagu_ID) AS lagu_id,
        l.Judul_Lagu,
        l.Tahun_Rilis,
        l.Durasi,
        l.File_URL,
        STRING_AGG(DISTINCT tc.Peran, ', ' ORDER BY tc.Peran) AS Peran_Gabungan,
        TRIM(a.Album_ID) AS album_id,
        COALESCE(a.Judul_Album, 'Single') AS Nama_Album
    FROM Track_Credit tc
    JOIN Lagu l ON UPPER(TRIM(tc.Lagu_ID)) = UPPER(TRIM(l.Lagu_ID))
    LEFT JOIN Album a ON UPPER(TRIM(l.Album_ID)) = UPPER(TRIM(a.Album_ID))
    WHERE UPPER(TRIM(tc.Kreator_ID)) = UPPER($1)
    GROUP BY l.Lagu_ID, l.Judul_Lagu, l.Tahun_Rilis, l.Durasi, l.File_URL, a.Album_ID, a.Judul_Album
    ORDER BY l.Tahun_Rilis DESC, l.Judul_Lagu ASC",
    [$kreator_id]
);

function formatLabel($col) {
    return ucwords(str_replace('_', ' ', $col));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Kreator - <?= htmlspecialchars($kreator['nama_kreator']) ?></title>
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
            max-width: 1120px;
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
        .profile-identity { display: flex; gap: 20px; align-items: flex-start; }
        .creator-photo {
            width: 225px;
            height: 225px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #cbd5e1;
            flex-shrink: 0;
        }
        h2 { margin: 4px 0 8px 0; color: #1e293b; font-size: 28px; }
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
        .badge-solo { background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }
        .badge-band { background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }
        .meta-info { color: #475569; font-size: 14px; margin: 0; line-height: 1.6; }
        .detail-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; margin-bottom: 28px; }
        .detail-card { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 16px 18px; }
        .detail-card.solo { border-top: 4px solid #2563eb; }
        .detail-card.band { border-top: 4px solid #d97706; }
        .detail-label { font-size: 12px; text-transform: uppercase; color: #64748b; font-weight: 600; margin-bottom: 5px; }
        .detail-val { font-size: 17px; font-weight: 700; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 12px 14px; text-align: left; }
        th { background: #1e293b; color: #fff; }
        tr:nth-child(even) { background: #f8fafc; }
        a.item-link { color: #1e293b; text-decoration: underline; font-weight: 600; }
        a.item-link:hover { color: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-bar">
            <div class="profile-identity">
                <?php if (!empty($kreator['foto_url'])): ?>
                    <img src="<?= htmlspecialchars($kreator['foto_url']) ?>" alt="<?= htmlspecialchars($kreator['nama_kreator']) ?>" class="creator-photo">
                <?php endif; ?>
                <div>
                    <?php if ($data_solo): ?>
                        <span class="badge-solo">MUSISI SOLO</span>
                    <?php elseif ($data_band): ?>
                        <span class="badge-band">GRUP BAND</span>
                    <?php endif; ?>

                    <h2><?= htmlspecialchars($kreator['nama_kreator']) ?></h2>

                    <p class="meta-info">
                        <?php
                        foreach ($kreator as $kolom => $nilai) {
                            if (!in_array($kolom, ['kreator_id', 'nama_kreator', 'foto_url']) && $nilai !== null && $nilai !== '') {
                                echo '<strong>' . htmlspecialchars(formatLabel($kolom)) . ':</strong> ' . htmlspecialchars($nilai) . '<br>';
                            }
                        }
                        ?>
                    </p>
                </div>
            </div>
            <a href="katalog.php" class="btn-back">&larr; Kembali ke Katalog</a>
        </div>

        <?php if ($data_solo): ?>
            <h3>Profil Musisi Solo</h3>
            <div class="detail-grid">
                <?php foreach ($data_solo as $kolom => $nilai): ?>
                    <?php if ($kolom !== 'kreator_id'): ?>
                        <div class="detail-card solo">
                            <div class="detail-label"><?= htmlspecialchars(formatLabel($kolom)) ?></div>
                            <div class="detail-val"><?= htmlspecialchars($nilai ?? '-') ?></div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php elseif ($data_band): ?>
            <h3>Profil Grup Band</h3>
            <div class="detail-grid">
                <?php foreach ($data_band as $kolom => $nilai): ?>
                    <?php if ($kolom !== 'kreator_id'): ?>
                        <div class="detail-card band">
                            <div class="detail-label"><?= htmlspecialchars(formatLabel($kolom)) ?></div>
                            <div class="detail-val"><?= htmlspecialchars($nilai ?? '-') ?></div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3>Daftar Karya Lagu</h3>
        <table>
            <thead>
                <tr>
                    <th>Judul Lagu</th>
                    <th>Album</th>
                    <th>Peran</th>
                    <th>Tahun</th>
                    <th>Durasi</th>
                    <th>Tautan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (pg_num_rows($q_lagu) > 0): ?>
                    <?php while ($lg = pg_fetch_assoc($q_lagu)): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($lg['judul_lagu']) ?></strong></td>
                            <td>
                                <?php if (!empty($lg['album_id']) && $lg['nama_album'] !== 'Single'): ?>
                                    <a href="album.php?id=<?= urlencode($lg['album_id']) ?>" class="item-link">
                                        <?= htmlspecialchars($lg['nama_album']) ?>
                                    </a>
                                <?php else: ?>
                                    Single
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($lg['peran_gabungan']) ?></td>
                            <td><?= htmlspecialchars($lg['tahun_rilis']) ?></td>
                            <td><?= gmdate("i:s", (int)$lg['durasi']) ?></td>
                            <td><a href="<?= htmlspecialchars($lg['file_url']) ?>" target="_blank" rel="noopener noreferrer">Dengarkan</a></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">Belum ada lagu yang tercatat.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
