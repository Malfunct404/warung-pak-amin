<?php
session_start();

require_once "../config/koneksi.php";

/* =========================
   CEK LOGIN MEMBER
========================= */
if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "member") {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION["id_user"];

$id_pesanan = isset($_GET["id"])
    ? (int) $_GET["id"]
    : 0;

if ($id_pesanan <= 0) {
    header("Location: pesanan.php");
    exit;
}


/* =========================
   AMBIL PESANAN
========================= */
$stmt = mysqli_prepare($koneksi, "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.metode_pembayaran,
        p.alamat_pengiriman,
        p.status_pesanan,

        u.nama,
        u.no_hp,

        py.id_pembayaran,
        py.jumlah_bayar,
        py.bukti_pembayaran,
        py.tanggal_bayar,
        py.status_pembayaran

    FROM pesanan p

    INNER JOIN users u
        ON u.id_user = p.id_user

    LEFT JOIN pembayaran py
        ON py.id_pembayaran = (
            SELECT MAX(py2.id_pembayaran)
            FROM pembayaran py2
            WHERE py2.id_pesanan = p.id_pesanan
        )

    WHERE p.id_pesanan = ?
      AND p.id_user = ?

    LIMIT 1
");

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $id_pesanan,
    $id_user
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$pesanan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}


/* =========================
   DETAIL PRODUK
========================= */
$stmt = mysqli_prepare($koneksi, "
    SELECT
        dp.id_detail,
        dp.id_produk,
        dp.jumlah,
        dp.harga,
        dp.subtotal,
        pr.nama_produk,
        pr.gambar
    FROM detail_pesanan dp

    INNER JOIN produk pr
        ON pr.id_produk = dp.id_produk

    WHERE dp.id_pesanan = ?

    ORDER BY dp.id_detail ASC
");

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_pesanan
);

mysqli_stmt_execute($stmt);

$result_detail = mysqli_stmt_get_result($stmt);

$detail_pesanan = [];

while ($row = mysqli_fetch_assoc($result_detail)) {
    $detail_pesanan[] = $row;
}

mysqli_stmt_close($stmt);


/* =========================
   CART COUNT
========================= */
$stmt = mysqli_prepare($koneksi, "
    SELECT COALESCE(SUM(jumlah), 0) AS total
    FROM keranjang
    WHERE id_user = ?
");

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_user
);

mysqli_stmt_execute($stmt);

$result_cart = mysqli_stmt_get_result($stmt);

$data_cart = mysqli_fetch_assoc($result_cart);

$total_keranjang = (int) $data_cart["total"];

mysqli_stmt_close($stmt);


/* =========================
   STATUS PESANAN
========================= */
$status_pesanan =
    $pesanan["status_pesanan"];

$status_pembayaran =
    $pesanan["status_pembayaran"];


/* =========================
   BADGE STATUS
========================= */
function badgePesanan($status)
{
    switch ($status) {

        case "Menunggu Pembayaran":
            return "warning";

        case "Diproses":
            return "primary";

        case "Dikirim":
            return "info";

        case "Selesai":
            return "success";

        case "Dibatalkan":
            return "danger";

        default:
            return "secondary";
    }
}


function badgePembayaran($status)
{
    switch ($status) {

        case "Lunas":
            return "success";

        case "Menunggu Konfirmasi":
            return "warning";

        case "Ditolak":
            return "danger";

        case "Pending":
            return "secondary";

        default:
            return "secondary";
    }
}


/* =========================
   STATUS TIMELINE
========================= */
$tahapan = [
    "Menunggu Pembayaran",
    "Diproses",
    "Dikirim",
    "Selesai"
];

$index_status = array_search(
    $status_pesanan,
    $tahapan,
    true
);

if ($index_status === false) {
    $index_status = -1;
}

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Detail Pesanan - Warung Pak Amin
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f5f7f5;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .card {
            border: none;
            border-radius: 16px;
        }

        .product-img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 10px;
        }

        .timeline {
            position: relative;
        }

        .timeline-item {
            position: relative;
            padding-left: 42px;
            padding-bottom: 28px;
        }

        .timeline-item:last-child {
            padding-bottom: 0;
        }

        .timeline-item::before {
            content: "";
            position: absolute;
            left: 13px;
            top: 27px;
            width: 2px;
            height: calc(100% - 5px);
            background: #dee2e6;
        }

        .timeline-item:last-child::before {
            display: none;
        }

        .timeline-dot {
            position: absolute;
            left: 4px;
            top: 3px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #dee2e6;
            border: 4px solid #fff;
            box-shadow: 0 0 0 1px #dee2e6;
        }

        .timeline-item.active .timeline-dot {
            background: #198754;
            box-shadow: 0 0 0 1px #198754;
        }

        .timeline-item.active::before {
            background: #198754;
        }

        .timeline-title {
            font-weight: 600;
        }

    </style>

</head>

<body>


<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg bg-white shadow-sm sticky-top">

    <div class="container">

        <a
            class="navbar-brand text-success"
            href="home.php"
        >
            🛒 Warung Pak Amin
        </a>


        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
        >

            <span class="navbar-toggler-icon"></span>

        </button>


        <div
            class="collapse navbar-collapse"
            id="navbarMenu"
        >

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="home.php"
                    >
                        Home
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="produk.php"
                    >
                        Produk
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="keranjang.php"
                    >
                        Keranjang

                        <?php if ($total_keranjang > 0): ?>

                            <span class="badge bg-success">
                                <?= $total_keranjang ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link active fw-semibold"
                        href="pesanan.php"
                    >
                        Pesanan
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="profil.php"
                    >
                        Profil
                    </a>

                </li>


                <li class="nav-item ms-lg-2">

                    <a
                        class="btn btn-outline-danger btn-sm"
                        href="../logout.php"
                    >
                        Logout
                    </a>

                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- CONTENT -->
<div class="container py-4">


    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">

        <div>

            <a
                href="pesanan.php"
                class="text-decoration-none text-success"
            >
                ← Kembali ke Pesanan
            </a>

            <h3 class="fw-bold mt-2 mb-1">
                Detail Pesanan
            </h3>

            <div class="text-muted">

                <?= htmlspecialchars(
                    $pesanan["kode_pesanan"]
                ) ?>

            </div>

        </div>


        <div class="mt-3 mt-md-0">

            <span
                class="badge bg-<?=
                    badgePesanan($status_pesanan)
                ?> fs-6"
            >
                <?= htmlspecialchars($status_pesanan) ?>
            </span>

        </div>

    </div>


    <div class="row g-4">


        <!-- KOLOM KIRI -->
        <div class="col-lg-8">


            <!-- PRODUK -->
            <div class="card shadow-sm p-4 mb-4">

                <h5 class="fw-bold mb-3">
                    Produk Pesanan
                </h5>


                <?php foreach ($detail_pesanan as $detail): ?>

                    <div
                        class="d-flex align-items-center gap-3
                        border-bottom py-3"
                    >


                        <?php if (
                            !empty($detail["gambar"])
                        ): ?>

                            <img
                                src="../assets/uploads/produk/<?= htmlspecialchars(
                                    $detail["gambar"]
                                ) ?>"
                                class="product-img"
                                alt="<?= htmlspecialchars(
                                    $detail["nama_produk"]
                                ) ?>"
                            >

                        <?php else: ?>

                            <div
                                class="product-img
                                bg-light
                                d-flex
                                align-items-center
                                justify-content-center"
                            >
                                🛍️
                            </div>

                        <?php endif; ?>


                        <div class="flex-grow-1">

                            <div class="fw-semibold">

                                <?= htmlspecialchars(
                                    $detail["nama_produk"]
                                ) ?>

                            </div>

                            <div class="text-muted small">

                                <?= (int) $detail["jumlah"] ?>
                                ×
                                Rp
                                <?= number_format(
                                    $detail["harga"],
                                    0,
                                    ",",
                                    "."
                                ) ?>

                            </div>

                        </div>


                        <div class="fw-bold">

                            Rp
                            <?= number_format(
                                $detail["subtotal"],
                                0,
                                ",",
                                "."
                            ) ?>

                        </div>

                    </div>

                <?php endforeach; ?>


                <div class="d-flex justify-content-between pt-4">

                    <span class="fw-semibold">
                        Total Pesanan
                    </span>

                    <span class="fs-5 fw-bold text-success">

                        Rp
                        <?= number_format(
                            $pesanan["total_harga"],
                            0,
                            ",",
                            "."
                        ) ?>

                    </span>

                </div>

            </div>


            <!-- TIMELINE -->
            <div class="card shadow-sm p-4 mb-4">

                <h5 class="fw-bold mb-4">
                    Status Pesanan
                </h5>


                <div class="timeline">

                    <?php foreach (
                        $tahapan as $index => $tahap
                    ): ?>

                        <div
                            class="timeline-item
                            <?= $index <= $index_status
                                ? "active"
                                : "" ?>"
                        >

                            <div class="timeline-dot"></div>


                            <div class="timeline-title">

                                <?= htmlspecialchars($tahap) ?>

                            </div>


                            <div class="small text-muted">

                                <?php if (
                                    $tahap ===
                                    "Menunggu Pembayaran"
                                ): ?>

                                    Pesanan berhasil dibuat.

                                <?php elseif (
                                    $tahap === "Diproses"
                                ): ?>

                                    Pembayaran telah dikonfirmasi
                                    dan pesanan sedang diproses.

                                <?php elseif (
                                    $tahap === "Dikirim"
                                ): ?>

                                    Pesanan sedang dikirim
                                    kepada Anda.

                                <?php elseif (
                                    $tahap === "Selesai"
                                ): ?>

                                    Pesanan telah selesai.

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php endforeach; ?>


                    <?php if (
                        $status_pesanan === "Dibatalkan"
                    ): ?>

                        <div class="alert alert-danger mt-3 mb-0">

                            <strong>Pesanan dibatalkan.</strong>

                            Silakan hubungi admin jika membutuhkan
                            informasi lebih lanjut.

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- ALAMAT -->
            <div class="card shadow-sm p-4">

                <h5 class="fw-bold mb-3">
                    Alamat Pengiriman
                </h5>

                <div class="fw-semibold mb-1">

                    <?= htmlspecialchars(
                        $pesanan["nama"]
                    ) ?>

                </div>

                <div class="text-muted mb-2">

                    <?= htmlspecialchars(
                        $pesanan["no_hp"]
                    ) ?>

                </div>

                <div>

                    <?= nl2br(
                        htmlspecialchars(
                            $pesanan["alamat_pengiriman"]
                        )
                    ) ?>

                </div>

            </div>

        </div>


        <!-- KOLOM KANAN -->
        <div class="col-lg-4">


            <!-- RINGKASAN -->
            <div class="card shadow-sm p-4 mb-4">

                <h5 class="fw-bold mb-3">
                    Ringkasan
                </h5>


                <div class="mb-3">

                    <div class="small text-muted">
                        Nomor Pesanan
                    </div>

                    <div class="fw-semibold">
                        <?= htmlspecialchars(
                            $pesanan["kode_pesanan"]
                        ) ?>
                    </div>

                </div>


                <div class="mb-3">

                    <div class="small text-muted">
                        Tanggal Pesanan
                    </div>

                    <div>
                        <?= date(
                            "d M Y H:i",
                            strtotime(
                                $pesanan["tanggal_pesanan"]
                            )
                        ) ?>
                    </div>

                </div>


                <div class="mb-3">

                    <div class="small text-muted">
                        Metode Pembayaran
                    </div>

                    <div class="fw-semibold">

                        <?= htmlspecialchars(
                            $pesanan["metode_pembayaran"]
                        ) ?>

                    </div>

                </div>


                <hr>


                <div class="d-flex justify-content-between">

                    <span class="fw-semibold">
                        Total
                    </span>

                    <span class="fw-bold text-success">

                        Rp
                        <?= number_format(
                            $pesanan["total_harga"],
                            0,
                            ",",
                            "."
                        ) ?>

                    </span>

                </div>

            </div>


            <!-- PEMBAYARAN -->
            <div class="card shadow-sm p-4 mb-4">

                <h5 class="fw-bold mb-3">
                    Status Pembayaran
                </h5>


                <?php if (
                    $status_pembayaran
                ): ?>

                    <div class="mb-3">

                        <span
                            class="badge bg-<?=
                                badgePembayaran(
                                    $status_pembayaran
                                )
                            ?> fs-6"
                        >

                            <?= htmlspecialchars(
                                $status_pembayaran
                            ) ?>

                        </span>

                    </div>


                    <?php if (
                        $pesanan["jumlah_bayar"] !== null
                    ): ?>

                        <div class="small text-muted">
                            Jumlah pembayaran
                        </div>

                        <div class="fw-bold mb-3">

                            Rp
                            <?= number_format(
                                $pesanan["jumlah_bayar"],
                                0,
                                ",",
                                "."
                            ) ?>

                        </div>

                    <?php endif; ?>


                    <?php if (
                        !empty(
                            $pesanan["bukti_pembayaran"]
                        )
                    ): ?>

                        <div class="small text-muted mb-2">
                            Bukti pembayaran
                        </div>

                        <img
                            src="../assets/uploads/pembayaran/<?= htmlspecialchars(
                                $pesanan[
                                    "bukti_pembayaran"
                                ]
                            ) ?>"
                            class="img-fluid rounded border mb-3"
                            alt="Bukti pembayaran"
                        >

                    <?php endif; ?>


                    <?php if (
                        $status_pembayaran === "Ditolak"
                    ): ?>

                        <a
                            href="pembayaran.php?id=<?=
                                (int) $pesanan["id_pesanan"]
                            ?>"
                            class="btn btn-danger w-100"
                        >
                            Upload Ulang Pembayaran
                        </a>

                    <?php endif; ?>


                <?php else: ?>

                    <div class="alert alert-warning">

                        Belum ada pembayaran yang dikirim.

                    </div>


                    <?php if (
                        $status_pesanan ===
                        "Menunggu Pembayaran"
                    ): ?>

                        <a
                            href="pembayaran.php?id=<?=
                                (int) $pesanan["id_pesanan"]
                            ?>"
                            class="btn btn-success w-100"
                        >
                            Bayar Sekarang
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

            </div>


            <!-- TOMBOL -->
            <div class="card shadow-sm p-4">

                <a
                    href="pesanan.php"
                    class="btn btn-outline-success w-100 mb-2"
                >
                    ← Semua Pesanan
                </a>


                <?php if (
                    $status_pesanan ===
                    "Menunggu Pembayaran"
                    &&
                    (
                        !$status_pembayaran
                        ||
                        $status_pembayaran === "Ditolak"
                    )
                ): ?>

                    <a
                        href="pembayaran.php?id=<?=
                            (int) $pesanan["id_pesanan"]
                        ?>"
                        class="btn btn-success w-100"
                    >
                        💳 Lakukan Pembayaran
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>