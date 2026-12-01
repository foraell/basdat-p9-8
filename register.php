<?php
session_start();
require_once 'config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['nama_pengguna']);
    $password = $_POST['password'];

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        // 1. Cek apakah username sudah terdaftar (case-insensitive)
        $cek = pg_query_params(
            $conn,
            "SELECT Pengguna_ID FROM Pengguna WHERE LOWER(Nama_Pengguna) = LOWER($1)",
            [$username]
        );

        if (pg_num_rows($cek) > 0) {
            $error = "Username '$username' sudah digunakan. Silakan pilih username lain.";
        } else {
            // 2. Buat ID & hash password menggunakan Bcrypt standar PHP
            $uid  = 'USR' . str_pad(mt_rand(10, 9999999), 7, '0', STR_PAD_LEFT);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $default_email = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $username)) . '_' . mt_rand(100, 999) . '@katalogmusik.local';

            $ins = pg_query_params(
                $conn,
                "INSERT INTO Pengguna (Pengguna_ID, Nama_Pengguna, Email, Password_Hash) VALUES ($1, $2, $3, $4)",
                [$uid, $username, $default_email, $hash]
            );

            if ($ins) {
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Pendaftaran gagal: " . pg_last_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun - Katalog Musik</title>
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

        .box { width: 100%; max-width: 400px; background: #fff; padding: 30px; border-radius: 8px; border: 1px solid #cbd5e1; }
        h2 { margin-top: 0; text-align: center; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
        .btn { width: 100%; padding: 11px; background: #16a34a; color: #fff; border: none; border-radius: 5px; font-weight: 600; cursor: pointer; }
        .alert { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; }
        .link-bottom { text-align: center; margin-top: 15px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Daftar Akun Baru</h2>
        <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="nama_pengguna" placeholder="Buat username unik" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
            </div>
            <button type="submit" class="btn">Buat Akun</button>
        </form>
        <div class="link-bottom">
            Sudah punya akun? <a href="login.php">Masuk</a>
        </div>
    </div>
</body>
</html>
