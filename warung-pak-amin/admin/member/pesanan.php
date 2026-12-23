<?php
session_start();
require_once "navbar.php";
require_once "../config/koneksi.php";

/* =========================
   CEK LOGIN MEMBER
========================= */
if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "member") {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION["id_user"];

/* =========================
   FILTER STATUS
========================= */
$filter = isset($_GET["status"]) ? trim($_GET["status"]) : "";

$status_valid = [
    "Menunggu Pembayaran",
    "Diproses",
    "Dikirim",
    "Selesai",
    "Dibatalkan"
];

/* =========================
   QUERY PESANAN
========================= */
$sql = "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.metode_pembayaran,
        p.status_pesanan,

        py.status_pembayaran,

        (
            SELECT COUNT(*)
            FROM detail_pesanan dp
            WHERE dp.id_pesanan = p.id_pesanan
        ) AS jumlah_item

    FROM pesanan p

    LEFT JOIN pembayaran py
        ON py.id_pembayaran = (
            SELECT MAX(py2.id_pembayaran)
            FROM pembayaran py2
            WHERE py2.id_pesanan = p.id_pesanan
        )

    WHERE p.id_user = ?
";

if (in_array($filter, $status_valid, true)) {
    $sql .= " AND p.status_pesanan = ? ";
}

$sql .= " ORDER BY p.id_pesanan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (in_array($filter, $status_valid, true)) {
    mysqli_stmt_bind_param(
        $stmt,
        "is",
        $id_user,
        $filter
    );
} else {
    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id_user
    );
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$pesanan_list = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pesanan_list[] = $row;
}

mysqli_stmt_close($stmt);

/* =========================
   JUMLAH KERANJANG
========================= */
$stmt = mysqli_prepare($koneksi, "
    SELECT COALESCE(SUM(jumlah), 0) AS total
    FROM keranjang
    WHERE id_user = ?
");

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result_cart = mysqli_stmt_get_result($stmt);
$data_cart = mysqli_fetch_assoc($result_cart);

$total_keranjang = (int) $data_cart["total"];

mysqli_stmt_close($stmt);


/* =========================
   FUNGSI BADGE STATUS
========================= */
function badgeStatusPesanan($status)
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


function badgeStatusPembayaran($status)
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

?>
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Pesanan Saya - Warung Pak Amin</title>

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

        .order-card {
            transition: 0.2s;
        }

        .order-card:hover {
            transform: translateY(-2px);
        }

        .filter-btn {
            border-radius: 50px;
        }

        .order-code {
            font-weight: 700;
        }

    </style>

</head>

<body>




<!-- CONTENT -->
<div class="container py-4">


    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            Pesanan Saya
        </h3>

        <p class="text-muted mb-0">
            Lihat dan pantau semua pesanan Anda.
        </p>

    </div>


    <!-- FILTER -->
    <div class="card shadow-sm p-3 mb-4">

        <div class="d-flex flex-wrap gap-2">

            <a
                href="pesanan.php"
                class="btn
                <?= $filter === ""
                    ? "btn-success"
                    : "btn-outline-success" ?>
                filter-btn"
            >
                Semua
            </a>


            <?php foreach ($status_valid as $status): ?>

                <a
                    href="pesanan.php?status=<?= urlencode($status) ?>"
                    class="btn
                    <?= $filter === $status
                        ? "btn-success"
                        : "btn-outline-success" ?>
                    filter-btn"
                >
                    <?= htmlspecialchars($status) ?>
                </a>

            <?php endforeach; ?>

        </div>

    </div>


    <?php if (empty($pesanan_list)): ?>

        <div class="card shadow-sm p-5 text-center">

            <div
                class="display-3 mb-3"
            >
                📦
            </div>

            <h5 class="fw-bold">
                Belum ada pesanan
            </h5>

            <p class="text-muted">
                Anda belum memiliki pesanan dengan status tersebut.
            </p>

            <a
                href="produk.php"
                class="btn btn-success"
            >
                Belanja Sekarang
            </a>

        </div>

    <?php else: ?>


        <?php foreach ($pesanan_list as $pesanan): ?>

            <div class="card shadow-sm order-card mb-3">

                <div class="card-body">

                    <div class="row align-items-center g-3">


                        <!-- INFO PESANAN -->
                        <div class="col-lg-4">

                            <div class="order-code">

                                <?= htmlspecialchars(
                                    $pesanan["kode_pesanan"]
                                ) ?>

                            </div>

                            <div class="small text-muted">

                                <?= date(
                                    "d M Y H:i",
                                    strtotime(
                                        $pesanan["tanggal_pesanan"]
                                    )
                                ) ?>

                            </div>

                            <div class="small mt-2">

                                <?= (int) $pesanan["jumlah_item"] ?>
                                jenis produk

                            </div>

                        </div>


                        <!-- TOTAL -->
                        <div class="col-lg-2">

                            <div class="small text-muted">
                                Total
                            </div>

                            <div class="fw-bold text-success">

                                Rp
                                <?= number_format(
                                    $pesanan["total_harga"],
                                    0,
                                    ",",
                                    "."
                                ) ?>

                            </div>

                        </div>


                        <!-- METODE -->
                        <div class="col-lg-2">

                            <div class="small text-muted">
                                Pembayaran
                            </div>

                            <div class="fw-semibold">

                                <?= htmlspecialchars(
                                    $pesanan["metode_pembayaran"]
                                ) ?>

                            </div>

                        </div>


                        <!-- STATUS -->
                        <div class="col-lg-2">

                            <div class="mb-1">

                                <span
                                    class="badge bg-<?=
                                        badgeStatusPesanan(
                                            $pesanan["status_pesanan"]
                                        )
                                    ?>"
                                >
                                    <?= htmlspecialchars(
                                        $pesanan["status_pesanan"]
                                    ) ?>
                                </span>

                            </div>


                            <?php if (
                                !empty(
                                    $pesanan["status_pembayaran"]
                                )
                            ): ?>

                                <span
                                    class="badge bg-<?=
                                        badgeStatusPembayaran(
                                            $pesanan[
                                                "status_pembayaran"
                                            ]
                                        )
                                    ?>"
                                >
                                    <?= htmlspecialchars(
                                        $pesanan[
                                            "status_pembayaran"
                                        ]
                                    ) ?>
                                </span>

                            <?php endif; ?>

                        </div>


                        <!-- ACTION -->
                        <div class="col-lg-2 text-lg-end">

                            <a
                                href="detail_pesanan.php?id=<?=
                                    (int) $pesanan["id_pesanan"]
                                ?>"
                                class="btn btn-outline-success btn-sm mb-1"
                            >
                                Detail
                            </a>


                            <?php if (
                                $pesanan["status_pesanan"]
                                === "Menunggu Pembayaran"
                            ): ?>

                                <a
                                    href="pembayaran.php?id=<?=
                                        (int) $pesanan["id_pesanan"]
                                    ?>"
                                    class="btn btn-success btn-sm mb-1"
                                >
                                    Bayar
                                </a>

                            <?php endif; ?>

                        </div>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>


    <?php endif; ?>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>