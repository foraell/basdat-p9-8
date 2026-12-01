<?php
session_start();
require_once 'config/db.php';

if (isset($_SESSION['pengguna_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['nama_pengguna']);
    $password = $_POST['password'];

    if ($username === '' || $password === '') {
        $error = "Username dan password wajib diisi.";
    } else {
        $res = pg_query_params(
            $conn,
            "SELECT Pengguna_ID, Nama_Pengguna, Email, Password_Hash FROM Pengguna WHERE Nama_Pengguna = $1",
            [$username]
        );
        $user = pg_fetch_assoc($res);

        if ($user && !empty($user['password_hash'])) {
            $stored_hash  = trim($user['password_hash']);
            $sha256_input = hash('sha256', $password);

            // Verifikasi Bcrypt (akun register baru) ATAU SHA-256 (data dummy Fase 3)
            $is_bcrypt = password_verify($password, $stored_hash);
            $is_sha256 = (strlen($stored_hash) === 64) && hash_equals(strtolower($stored_hash), $sha256_input);

            if ($is_bcrypt || $is_sha256) {
                session_regenerate_id(true);
                $_SESSION['pengguna_id']   = $user['pengguna_id'];
                $_SESSION['nama_pengguna'] = $user['nama_pengguna'];
                $_SESSION['email']         = $user['email'];
                header("Location: index.php");
                exit;
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Username tidak ditemukan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Masuk - Katalog Musik</title>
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

        .box { width: 100%; max-width: 650px; background: #fff; padding: 60px; border-radius: 8px; border: 1px solid #cbd5e1; }
        h2 { margin-top: 0; text-align: center; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 14px; }
        input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 14px; }
        .btn { width: 100%; padding: 11px; background: #2563eb; color: #fff; border: none; border-radius: 5px; font-weight: 600; cursor: pointer; }
        .alert-err { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; text-align: center; }
        .alert-ok { background: #dcfce7; color: #166534; padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 13px; text-align: center; }
        .link-bottom { text-align: center; margin-top: 15px; font-size: 13px; }
    </style>
</head>
<body>
    <div class="box">
        <h2>Masuk ke Katalog Musik</h2>
        <?php if (isset($_GET['registered'])): ?>
            <div class="alert-ok">Pendaftaran berhasil! Silakan masuk dengan akun Anda.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="nama_pengguna" placeholder="Masukkan username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn">Masuk</button>
        </form>
        <div class="link-bottom">
            Belum punya akun? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</body>
</html>
