
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");

/* =========================================================
   FUNGSI
========================================================= */
function h($nilai)
{
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

function rupiah($angka)
{
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function tanggalValid($tanggal)
{
    $obj = DateTime::createFromFormat("!Y-m-d", $tanggal);
    return $obj && $obj->format("Y-m-d") === $tanggal;
}

function badgeStatus($status)
{
    $warna = [
        "Selesai" => "success",
        "Dikirim" => "primary",
        "Diproses" => "warning text-dark",
        "Menunggu Pembayaran" => "secondary",
        "Dibatalkan" => "danger"
    ];

    $kelas = $warna[$status] ?? "secondary";
    return '<span class="badge bg-' . $kelas . '">' . h($status) . '</span>';
}

function ambilSatuAngka($koneksi, $sql, $tanggal_awal, $tanggal_akhir)
{
    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan laporan: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal menghitung laporan: " . $error);
    }

    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return (float)($row["total"] ?? 0);
}

/* =========================================================
   FILTER TANGGAL
========================================================= */
$tanggal_awal = trim($_GET["tanggal_awal"] ?? date("Y-m-01"));
$tanggal_akhir = trim($_GET["tanggal_akhir"] ?? date("Y-m-d"));
$error = "";

if (!tanggalValid($tanggal_awal)) {
    $tanggal_awal = date("Y-m-01");
    $error = "Tanggal awal tidak valid.";
}

if (!tanggalValid($tanggal_akhir)) {
    $tanggal_akhir = date("Y-m-d");
    $error = "Tanggal akhir tidak valid.";
}

if ($tanggal_awal > $tanggal_akhir) {
    $tanggal_awal = date("Y-m-01");
    $tanggal_akhir = date("Y-m-d");
    $error = "Tanggal awal tidak boleh melewati tanggal akhir.";
}

/*
 * Gunakan rentang datetime [awal, hari setelah akhir).
 * Ini mencakup semua transaksi pada tanggal akhir, termasuk jam malam.
 */
$batas_awal = $tanggal_awal . " 00:00:00";
$batas_akhir = date(
    "Y-m-d H:i:s",
    strtotime($tanggal_akhir . " +1 day")
);

$total_pesanan = 0;
$total_lunas = 0;
$omzet = 0;
$total_pemasukan = 0;
$total_pengeluaran = 0;
$laba_bersih = 0;
$produk_list = [];
$penjualan_harian = [];
$pesanan_list = [];

try {
    /* =====================================================
       TOTAL PESANAN
    ===================================================== */
    $total_pesanan = ambilSatuAngka(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM pesanan
         WHERE tanggal_pesanan >= ? AND tanggal_pesanan < ?",
        $batas_awal,
        $batas_akhir
    );

    /* =====================================================
       TOTAL PESANAN LUNAS
       EXISTS mencegah pesanan terhitung ganda jika memiliki
       lebih dari satu catatan pembayaran.
    ===================================================== */
    $total_lunas = ambilSatuAngka(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM pesanan p
         WHERE p.tanggal_pesanan >= ? AND p.tanggal_pesanan < ?
           AND EXISTS (
               SELECT 1
               FROM pembayaran pb
               WHERE pb.id_pesanan = p.id_pesanan
                 AND pb.status_pembayaran = 'Lunas'
           )",
        $batas_awal,
        $batas_akhir
    );

    /* =====================================================
       OMZET PESANAN LUNAS
       Menggunakan total_harga per pesanan agar satu pesanan
       hanya dihitung sekali.
    ===================================================== */
    $omzet = ambilSatuAngka(
        $koneksi,
        "SELECT COALESCE(SUM(p.total_harga), 0) AS total
         FROM pesanan p
         WHERE p.tanggal_pesanan >= ? AND p.tanggal_pesanan < ?
           AND EXISTS (
               SELECT 1
               FROM pembayaran pb
               WHERE pb.id_pesanan = p.id_pesanan
                 AND pb.status_pembayaran = 'Lunas'
           )",
        $batas_awal,
        $batas_akhir
    );

    /* =====================================================
       PEMASUKAN KEUANGAN
    ===================================================== */
    $total_pemasukan = ambilSatuAngka(
        $koneksi,
        "SELECT COALESCE(SUM(jumlah), 0) AS total
         FROM keuangan
         WHERE jenis = 'pemasukan'
           AND tanggal >= ? AND tanggal < ?",
        $batas_awal,
        $batas_akhir
    );

    /* =====================================================
       PENGELUARAN KEUANGAN
    ===================================================== */
    $total_pengeluaran = ambilSatuAngka(
        $koneksi,
        "SELECT COALESCE(SUM(jumlah), 0) AS total
         FROM keuangan
         WHERE jenis = 'pengeluaran'
           AND tanggal >= ? AND tanggal < ?",
        $batas_awal,
        $batas_akhir
    );

    $laba_bersih = $total_pemasukan - $total_pengeluaran;

    /* =====================================================
       PRODUK TERLARIS
       EXISTS mencegah detail pesanan terduplikasi oleh JOIN
       pembayaran.
    ===================================================== */
    $sql_produk = "
        SELECT
            pr.id_produk,
            pr.nama_produk,
            pr.satuan,
            SUM(dp.jumlah) AS total_terjual,
            SUM(dp.subtotal) AS total_nilai
        FROM detail_pesanan dp
        INNER JOIN pesanan p
            ON p.id_pesanan = dp.id_pesanan
        INNER JOIN produk pr
            ON pr.id_produk = dp.id_produk
        WHERE p.tanggal_pesanan >= ?
          AND p.tanggal_pesanan < ?
          AND EXISTS (
              SELECT 1
              FROM pembayaran pb
              WHERE pb.id_pesanan = p.id_pesanan
                AND pb.status_pembayaran = 'Lunas'
          )
        GROUP BY pr.id_produk, pr.nama_produk, pr.satuan
        ORDER BY total_terjual DESC
        LIMIT 10
    ";

    $stmt = mysqli_prepare($koneksi, $sql_produk);

    if (!$stmt) {
        throw new Exception("Gagal mengambil produk terlaris: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "ss", $batas_awal, $batas_akhir);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $produk_list[] = $row;
    }

    mysqli_stmt_close($stmt);

    /* =====================================================
       PENJUALAN HARIAN
       Satu baris per tanggal, berdasarkan pesanan yang lunas.
    ===================================================== */
    $sql_harian = "
        SELECT
            DATE(p.tanggal_pesanan) AS tanggal,
            COUNT(*) AS jumlah_pesanan,
            SUM(p.total_harga) AS total
        FROM pesanan p
        WHERE p.tanggal_pesanan >= ?
          AND p.tanggal_pesanan < ?
          AND EXISTS (
              SELECT 1
              FROM pembayaran pb
              WHERE pb.id_pesanan = p.id_pesanan
                AND pb.status_pembayaran = 'Lunas'
          )
        GROUP BY DATE(p.tanggal_pesanan)
        ORDER BY tanggal ASC
    ";

    $stmt = mysqli_prepare($koneksi, $sql_harian);

    if (!$stmt) {
        throw new Exception("Gagal mengambil penjualan harian: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "ss", $batas_awal, $batas_akhir);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $penjualan_harian[] = $row;
    }

    mysqli_stmt_close($stmt);

    /* =====================================================
       DAFTAR PESANAN
       Jika terdapat beberapa pembayaran per pesanan, tampilkan
       status Lunas bila salah satunya sudah berstatus Lunas.
    ===================================================== */
    $sql_pesanan = "
        SELECT
            p.id_pesanan,
            p.kode_pesanan,
            p.tanggal_pesanan,
            p.total_harga,
            p.metode_pembayaran,
            p.status_pesanan,
            u.nama,
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM pembayaran pb
                    WHERE pb.id_pesanan = p.id_pesanan
                      AND pb.status_pembayaran = 'Lunas'
                ) THEN 'Lunas'
                ELSE (
                    SELECT pb2.status_pembayaran
                    FROM pembayaran pb2
                    WHERE pb2.id_pesanan = p.id_pesanan
                    ORDER BY pb2.id_pembayaran DESC
                    LIMIT 1
                )
            END AS status_pembayaran
        FROM pesanan p
        INNER JOIN users u ON u.id_user = p.id_user
        WHERE p.tanggal_pesanan >= ?
          AND p.tanggal_pesanan < ?
        ORDER BY p.tanggal_pesanan DESC
        LIMIT 100
    ";

    $stmt = mysqli_prepare($koneksi, $sql_pesanan);

    if (!$stmt) {
        throw new Exception("Gagal mengambil daftar pesanan: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "ss", $batas_awal, $batas_akhir);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $pesanan_list[] = $row;
    }

    mysqli_stmt_close($stmt);

} catch (Throwable $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan - Admin Warung Pak Amin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7f5;
        }

        .sidebar {
            min-height: 100vh;
            background: #198754;
        }

        .brand {
            color: white;
            font-size: 20px;
            font-weight: 700;
            padding: 22px 18px;
            border-bottom: 1px solid rgba(255,255,255,.2);
        }

        .sidebar a {
            color: rgba(255,255,255,.92);
            text-decoration: none;
            display: block;
            padding: 11px 18px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: rgba(255,255,255,.16);
            color: white;
        }

        .main-content {
            padding: 26px;
        }

        .card {
            border: 0;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,.055);
        }

        .stat-card {
            border-left: 4px solid #198754;
            min-height: 120px;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 16px;
            }
        }

        @media print {
            .sidebar,
            .filter-card,
            .no-print {
                display: none !important;
            }

            .main-content {
                width: 100% !important;
                padding: 0 !important;
            }

            body {
                background: white;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">

        <aside class="col-lg-2 col-md-3 p-0 sidebar no-print">
            <div class="brand"> Warung Pak Amin</div>
            <nav class="py-3">
                <a href="dashboard.php">🏠 Dashboard</a>
                <a href="produk.php">📦 Produk</a>
                <a href="kategori.php">🗂️ Kategori</a>
                <a href="stok.php">📊 Stok</a>
                <a href="pesanan.php">🧾 Pesanan</a>
                <a href="pembayaran.php">💳 Pembayaran</a>
                <a href="pelanggan.php">👥 Pelanggan</a>
                <a href="keuangan.php">💰 Keuangan</a>
                <a href="laporan.php" class="active">📈 Laporan</a>
                <a href="pengaturan.php">⚙️ Pengaturan</a>
                <hr class="text-white opacity-25">
                <a href="../logout.php">🚪 Logout</a>
            </nav>
        </aside>

        <main class="col-lg-10 col-md-9 main-content">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Laporan Penjualan & Keuangan</h3>
                    <p class="text-muted mb-0">Ringkasan transaksi Warung Pak Amin sesuai periode.</p>
                </div>

                <button type="button" onclick="window.print()" class="btn btn-outline-success no-print">
                    🖨️ Cetak Laporan
                </button>
            </div>

            <?php if ($error !== ""): ?>
                <div class="alert alert-danger">
                    <strong>Laporan:</strong> <?= h($error) ?>
                </div>
            <?php endif; ?>

            <div class="card filter-card mb-4 no-print">
                <div class="card-body">
                    <form method="get" class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="tanggal_awal" class="form-label">Tanggal Awal</label>
                            <input
                                type="date"
                                id="tanggal_awal"
                                name="tanggal_awal"
                                class="form-control"
                                value="<?= h($tanggal_awal) ?>"
                                required
                            >
                        </div>

                        <div class="col-md-4">
                            <label for="tanggal_akhir" class="form-label">Tanggal Akhir</label>
                            <input
                                type="date"
                                id="tanggal_akhir"
                                name="tanggal_akhir"
                                class="form-control"
                                value="<?= h($tanggal_akhir) ?>"
                                min="<?= h($tanggal_awal) ?>"
                                required
                            >
                        </div>

                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-success flex-fill">
                                🔍 Tampilkan
                            </button>
                            <a href="laporan.php" class="btn btn-outline-secondary">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="alert alert-success">
                <strong>Periode laporan:</strong>
                <?= h(date("d-m-Y", strtotime($tanggal_awal))) ?>
                sampai
                <?= h(date("d-m-Y", strtotime($tanggal_akhir))) ?>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <div class="text-muted small">Total Pesanan</div>
                        <div class="fs-3 fw-bold"><?= number_format($total_pesanan, 0, ",", ".") ?></div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <div class="text-muted small">Pesanan Lunas</div>
                        <div class="fs-3 fw-bold text-success"><?= number_format($total_lunas, 0, ",", ".") ?></div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <div class="text-muted small">Omzet Pesanan Lunas</div>
                        <div class="fs-5 fw-bold text-success"><?= rupiah($omzet) ?></div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <div class="text-muted small">Saldo Keuangan</div>
                        <div class="fs-5 fw-bold <?= $laba_bersih >= 0 ? "text-success" : "text-danger" ?>">
                            <?= rupiah($laba_bersih) ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="text-muted">Total Pemasukan</div>
                        <h4 class="fw-bold text-success mb-0"><?= rupiah($total_pemasukan) ?></h4>
                        <small class="text-muted">Berdasarkan tabel keuangan</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="text-muted">Total Pengeluaran</div>
                        <h4 class="fw-bold text-danger mb-0"><?= rupiah($total_pengeluaran) ?></h4>
                        <small class="text-muted">Berdasarkan tabel keuangan</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card p-4">
                        <div class="text-muted">Saldo Bersih</div>
                        <h4 class="fw-bold <?= $laba_bersih >= 0 ? "text-success" : "text-danger" ?> mb-0">
                            <?= rupiah($laba_bersih) ?>
                        </h4>
                        <small class="text-muted">Pemasukan dikurangi pengeluaran</small>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">📅 Penjualan Harian</h5>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jumlah Pesanan Lunas</th>
                                    <th>Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$penjualan_harian): ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada penjualan lunas pada periode ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($penjualan_harian as $harian): ?>
                                    <tr>
                                        <td><?= h(date("d-m-Y", strtotime($harian["tanggal"]))) ?></td>
                                        <td><?= number_format((int)$harian["jumlah_pesanan"], 0, ",", ".") ?> pesanan</td>
                                        <td class="fw-semibold text-success"><?= rupiah($harian["total"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-3">🏆 Produk Terlaris</h5>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Produk</th>
                                    <th>Jumlah Terjual</th>
                                    <th>Nilai Penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$produk_list): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">
                                        Belum ada produk terjual pada pesanan lunas.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($produk_list as $i => $produk): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td class="fw-semibold"><?= h($produk["nama_produk"]) ?></td>
                                        <td>
                                            <?= number_format((int)$produk["total_terjual"], 0, ",", ".") ?>
                                            <?= h($produk["satuan"]) ?>
                                        </td>
                                        <td class="text-success fw-semibold"><?= rupiah($produk["total_nilai"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0">🧾 Daftar Pesanan</h5>
                        <span class="text-muted small">Maksimal 100 pesanan</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Kode Pesanan</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Total</th>
                                    <th>Metode</th>
                                    <th>Pembayaran</th>
                                    <th>Status Pesanan</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (!$pesanan_list): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-5">
                                        Belum ada pesanan pada periode ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($pesanan_list as $pesanan): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= h($pesanan["kode_pesanan"]) ?></td>
                                        <td><?= h(date("d-m-Y H:i", strtotime($pesanan["tanggal_pesanan"]))) ?></td>
                                        <td><?= h($pesanan["nama"]) ?></td>
                                        <td><?= rupiah($pesanan["total_harga"]) ?></td>
                                        <td><?= h($pesanan["metode_pembayaran"]) ?></td>
                                        <td>
                                            <?php
                                            $status_bayar = $pesanan["status_pembayaran"] ?? "Belum Bayar";

                                            if ($status_bayar === "Lunas") {
                                                echo '<span class="badge bg-success">Lunas</span>';
                                            } elseif ($status_bayar === "Ditolak") {
                                                echo '<span class="badge bg-danger">Ditolak</span>';
                                            } elseif ($status_bayar === "Menunggu Konfirmasi") {
                                                echo '<span class="badge bg-warning text-dark">Menunggu Konfirmasi</span>';
                                            } elseif ($status_bayar === "Pending") {
                                                echo '<span class="badge bg-secondary">Pending</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">' . h($status_bayar) . '</span>';
                                            }
                                            ?>
                                        </td>
                                        <td><?= badgeStatus($pesanan["status_pesanan"]) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4">
                <strong>Catatan:</strong> omzet dihitung dari total pesanan yang sudah lunas.
                Total pemasukan dan pengeluaran diambil dari tabel keuangan. Kedua angka ini
                memiliki sumber berbeda, jadi omzet tidak dijumlahkan lagi ke pemasukan.
                Saldo bersih dihitung dari pemasukan dikurangi pengeluaran.
            </div>

        </main>
    </div>
</div>

</body>
</html>
