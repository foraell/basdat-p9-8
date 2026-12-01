<?php
session_start();
if (!isset($_SESSION['pengguna_id'])) { header("Location: ../login.php"); exit; }
require_once '../config/db.php';

$uid    = $_SESSION['pengguna_id'];
$ply_id = $_GET['id'] ?? '';

pg_query($conn, "BEGIN");
$d1 = pg_query_params($conn, "DELETE FROM Playlist_Lagu WHERE Playlist_ID = $1", [$ply_id]);
$d2 = pg_query_params($conn, "DELETE FROM Playlist WHERE Playlist_ID = $1 AND Pengguna_ID = $2", [$ply_id, $uid]);

if ($d1 && $d2) {
    pg_query($conn, "COMMIT");
    header("Location: read.php");
    exit;
} else {
    pg_query($conn, "ROLLBACK");
    die("Gagal menghapus playlist: " . pg_last_error($conn));
}
?>
