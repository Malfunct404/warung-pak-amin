<?php

session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$id_produk = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_produk <= 0) {
    header("Location: produk.php");
    exit;
}

// Ambil data produk
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE id_produk = ? LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_produk
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$produk) {
    header("Location: produk.php");
    exit;
}

/*
|--------------------------------------------------------------------------
| Cek apakah produk sudah digunakan transaksi
|--------------------------------------------------------------------------
*/

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM detail_pesanan
     WHERE id_produk = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_produk
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if ((int)$data["total"] > 0) {

    /*
    Produk yang sudah pernah masuk pesanan
    jangan benar-benar dihapus agar histori transaksi tetap aman.
    Kita ubah menjadi nonaktif.
    */

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE produk
         SET status = 'nonaktif'
         WHERE id_produk = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id_produk
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: produk.php?success=nonaktif");
    exit;
}

/*
|--------------------------------------------------------------------------
| Hapus produk
|--------------------------------------------------------------------------
*/

$gambar = $produk["gambar"];

$stmt = mysqli_prepare(
    $koneksi,
    "DELETE FROM produk WHERE id_produk = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_produk
);

if (mysqli_stmt_execute($stmt)) {

    mysqli_stmt_close($stmt);

    // Hapus file gambar jika ada
    if (!empty($gambar)) {

        $file_gambar =
            "../assets/uploads/produk/" .
            $gambar;

        if (file_exists($file_gambar)) {
            unlink($file_gambar);
        }
    }

    header("Location: produk.php?success=hapus");
    exit;

} else {

    mysqli_stmt_close($stmt);

    header("Location: produk.php?error=hapus");
    exit;
}