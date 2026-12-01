<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'config/db.php';

$uid =$_SESSION['pengguna_id'];

$total_lagu    = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM Lagu"))['total'];
$total_kreator = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM Kreator"))['total'];
$total_album   = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) AS total FROM Album"))['total'];
$res_my_ply    = pg_query_params($conn, "SELECT COUNT(*) AS total FROM Playlist WHERE Pengguna_ID = $1", [$uid]);
$total_my_ply  = pg_fetch_assoc($res_my_ply)['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Beranda - Katalog Musik</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body {
            /* Lapisan gelap transparan 45% + gambar background */
            background-image: linear-gradient(rgba(15, 23, 42, 0.45), rgba(15, 23, 42, 0.45)), url('assets/649p6s4vcqyoa7f.jpeg');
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

        .container { width: 100%; max-width: 900px; background: #fff; padding: 35px; border-radius: 8px; border: 1px solid #cbd5e1; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 15px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 24px; color: #1e293b; }
        .user-badge { font-size: 14px; color: #475569; }
        p.desc { text-align: justify; line-height: 1.6; color: #475569; margin-bottom: 25px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 28px; }
        .stat-box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 18px; text-align: center; }
        .stat-box .num { font-size: 26px; font-weight: bold; color: #0f172a; }
        .stat-box .label { font-size: 12px; color: #64748b; margin-top: 5px; text-transform: uppercase; }
        .menu-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .btn { display: block; padding: 13px; text-decoration: none; border-radius: 5px; font-weight: 600; font-size: 14px; text-align: center; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-outline { background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; }
        .btn-red { background: #dc2626; color: #fff; }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-bar">
            <h1>Sistem Informasi Katalog Musik</h1>
            <div class="user-badge">Halo, <strong><?= htmlspecialchars($_SESSION['nama_pengguna']) ?></strong></div>
        </div>

        <p class="desc">
            Selamat datang di portal pendengar Katalog Musik. Anda dapat menjelajahi koleksi lagu dari berbagai kreator dan genre, menyusun serta mengelola daftar putar (playlist) pribadi Anda, dan memperbarui informasi profil akun.
        </p>

        <div class="stats-grid">
            <div class="stat-box">
                <div class="num"><?= htmlspecialchars($total_my_ply) ?></div>
                <div class="label">Playlist Saya</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= htmlspecialchars($total_lagu) ?></div>
                <div class="label">Lagu Tersedia</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= htmlspecialchars($total_kreator) ?></div>
                <div class="label">Kreator</div>
            </div>
            <div class="stat-box">
                <div class="num"><?= htmlspecialchars($total_album) ?></div>
                <div class="label">Album</div>
            </div>
        </div>

        <div class="menu-grid">
            <a href="playlist/read.php" class="btn btn-primary">Playlist</a>
            <a href="katalog/katalog.php" class="btn btn-green">Katalog</a>
            <a href="pengguna/profil.php" class="btn btn-outline">Profil</a>
            <a href="logout.php" class="btn btn-red">Logout</a>
        </div>
    </div>
</body>
</html>
