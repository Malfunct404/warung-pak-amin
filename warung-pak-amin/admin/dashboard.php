<?php
session_start();

require_once "../config/koneksi.php";

// Proteksi halaman admin
if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

// Statistik
$query_produk = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk"
);
$total_produk = mysqli_fetch_assoc($query_produk)["total"];

$query_member = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'member'"
);
$total_member = mysqli_fetch_assoc($query_member)["total"];

$query_pesanan = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total FROM pesanan"
);
$total_pesanan = mysqli_fetch_assoc($query_pesanan)["total"];

$query_pendapatan = mysqli_query(
    $koneksi,
    "SELECT COALESCE(SUM(total_harga), 0) AS total
     FROM pesanan
     WHERE status_pesanan != 'Dibatalkan'"
);
$total_pendapatan = mysqli_fetch_assoc($query_pendapatan)["total"];

$query_stok = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM produk
     WHERE stok <= stok_minimum"
);
$stok_menipis = mysqli_fetch_assoc($query_stok)["total"];

// Pesanan terbaru
$query_pesanan_terbaru = mysqli_query(
    $koneksi,
    "SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.total_harga,
        p.status_pesanan,
        p.tanggal_pesanan,
        u.nama
     FROM pesanan p
     JOIN users u ON p.id_user = u.id_user
     ORDER BY p.id_pesanan DESC
     LIMIT 5"
);

// Produk stok menipis
$query_produk_menipis = mysqli_query(
    $koneksi,
    "SELECT nama_produk, stok, stok_minimum
     FROM produk
     WHERE stok <= stok_minimum
     ORDER BY stok ASC
     LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Dashboard Admin - Warung Pak Amin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <style>

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f5f7f9;
        }

        .sidebar {
            position: fixed;
            width: 250px;
            height: 100vh;
            background: #198754;
            color: white;
            padding: 25px 15px;
        }

        .brand {
            font-size: 20px;
            font-weight: 700;
            padding: 0 10px 30px;
        }

        .menu-title {
            font-size: 11px;
            opacity: 0.7;
            padding: 10px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 11px 12px;
            border-radius: 8px;
            margin-bottom: 4px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,0.15);
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            background: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            border: none;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 10px;
            background: #e8f5ee;
            color: #198754;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .stat-title {
            font-size: 13px;
            color: #777;
        }

        .stat-number {
            font-size: 24px;
            font-weight: 700;
        }

        .content-card {
            background: white;
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .table {
            font-size: 13px;
        }

        .badge {
            font-weight: 500;
        }

        @media (max-width: 768px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <div class="brand">
         Warung Pak Amin
    </div>

    <div class="menu-title">
        Menu Utama
    </div>

    <a href="dashboard.php" class="active">
        🏠 Dashboard
    </a>

    <a href="produk.php">
        📦 Produk
    </a>

    <a href="kategori.php">
        🗂️ Kategori
    </a>

    <a href="stok.php">
        📊 Stok Barang
    </a>

    <a href="pesanan.php">
        🛒 Pesanan
    </a>

    <a href="pembayaran.php">
        💳 Pembayaran
    </a>

    <div class="menu-title">
        Manajemen
    </div>

    <a href="pelanggan.php">
        👥 Pelanggan
    </a>

    <a href="keuangan.php">
        💰 Keuangan
    </a>

    <a href="laporan.php">
        📄 Laporan
    </a>

    <a href="pengaturan.php">
        ⚙️ Pengaturan
    </a>

    <div class="mt-4">

        <a
            href="../logout.php"
            onclick="return confirm('Yakin ingin logout?')"
        >
            🚪 Logout
        </a>

    </div>

</div>


<!-- MAIN -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <h5 class="mb-1 fw-bold">
                Dashboard
            </h5>

            <small class="text-muted">
                Selamat datang kembali di Warung Pak Amin
            </small>

        </div>

        <div>

            <span class="me-2">
                👤
            </span>

            <strong>
                <?php echo htmlspecialchars($_SESSION["nama"]); ?>
            </strong>

        </div>

    </div>


    <!-- STATISTIK -->

    <div class="row g-3 mb-4">

        <div class="col-md-3">

            <div class="stat-card">

                <div class="d-flex justify-content-between">

                    <div>

                        <div class="stat-title">
                            Total Produk
                        </div>

                        <div class="stat-number">
                            <?php echo $total_produk; ?>
                        </div>

                    </div>

                    <div class="stat-icon">
                        📦
                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="d-flex justify-content-between">

                    <div>

                        <div class="stat-title">
                            Total Member
                        </div>

                        <div class="stat-number">
                            <?php echo $total_member; ?>
                        </div>

                    </div>

                    <div class="stat-icon">
                        👥
                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="d-flex justify-content-between">

                    <div>

                        <div class="stat-title">
                            Total Pesanan
                        </div>

                        <div class="stat-number">
                            <?php echo $total_pesanan; ?>
                        </div>

                    </div>

                    <div class="stat-icon">
                        🛒
                    </div>

                </div>

            </div>

        </div>


        <div class="col-md-3">

            <div class="stat-card">

                <div class="d-flex justify-content-between">

                    <div>

                        <div class="stat-title">
                            Pendapatan
                        </div>

                        <div class="stat-number" style="font-size:20px;">
                            Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?>
                        </div>

                    </div>

                    <div class="stat-icon">
                        💰
                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- ALERT STOK -->

    <?php if ($stok_menipis > 0): ?>

        <div class="alert alert-warning">

            ⚠️ Ada
            <strong><?php echo $stok_menipis; ?></strong>
            produk yang stoknya menipis.

            <a href="stok.php" class="alert-link">
                Lihat stok
            </a>

        </div>

    <?php endif; ?>


    <div class="row g-4">

        <!-- PESANAN TERBARU -->

        <div class="col-lg-8">

            <div class="content-card">

                <div class="d-flex justify-content-between mb-3">

                    <h6 class="fw-bold mb-0">
                        Pesanan Terbaru
                    </h6>

                    <a
                        href="pesanan.php"
                        class="text-success text-decoration-none"
                    >
                        Lihat Semua
                    </a>

                </div>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>

                            <tr>

                                <th>Kode</th>

                                <th>Pelanggan</th>

                                <th>Total</th>

                                <th>Status</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($query_pesanan_terbaru) > 0): ?>

                            <?php while ($pesanan = mysqli_fetch_assoc($query_pesanan_terbaru)): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars($pesanan["kode_pesanan"]); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($pesanan["nama"]); ?>
                                    </td>

                                    <td>
                                        Rp <?php echo number_format($pesanan["total_harga"], 0, ',', '.'); ?>
                                    </td>

                                    <td>

                                        <span class="badge text-bg-success">
                                            <?php echo htmlspecialchars($pesanan["status_pesanan"]); ?>
                                        </span>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="4"
                                    class="text-center text-muted py-4"
                                >
                                    Belum ada pesanan.
                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>


        <!-- STOK MENIPIS -->

        <div class="col-lg-4">

            <div class="content-card">

                <h6 class="fw-bold mb-3">
                    ⚠️ Stok Menipis
                </h6>

                <?php if (mysqli_num_rows($query_produk_menipis) > 0): ?>

                    <?php while ($produk = mysqli_fetch_assoc($query_produk_menipis)): ?>

                        <div class="d-flex justify-content-between border-bottom py-2">

                            <div>

                                <div class="fw-semibold">
                                    <?php echo htmlspecialchars($produk["nama_produk"]); ?>
                                </div>

                                <small class="text-muted">
                                    Minimum:
                                    <?php echo $produk["stok_minimum"]; ?>
                                </small>

                            </div>

                            <span class="badge text-bg-warning align-self-center">
                                <?php echo $produk["stok"]; ?>
                            </span>

                        </div>

                    <?php endwhile; ?>

                <?php else: ?>

                    <p class="text-muted mb-0">
                        Semua stok masih aman.
                    </p>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>

</body>
</html>