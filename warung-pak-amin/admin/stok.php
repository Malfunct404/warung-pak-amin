
<?php
session_start();

require_once "../config/koneksi.php";

// CEK LOGIN ADMIN
if (
    !isset($_SESSION["login"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = "";
$pesan_error = "";

// =====================================================
// PROSES STOK MASUK / KELUAR
// =====================================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $aksi = $_POST["aksi"] ?? "";
    $id_produk = (int) ($_POST["id_produk"] ?? 0);
    $jumlah = (int) ($_POST["jumlah"] ?? 0);
    $keterangan = trim($_POST["keterangan"] ?? "");

    if ($id_produk <= 0) {
        $pesan_error = "Produk tidak valid.";

    } elseif ($jumlah <= 0) {
        $pesan_error = "Jumlah stok harus lebih dari 0.";

    } elseif (!in_array($aksi, ["stok_masuk", "stok_keluar"], true)) {
        $pesan_error = "Jenis perubahan stok tidak valid.";

    } else {

        $transaksi_dimulai = false;

        try {

            mysqli_begin_transaction($koneksi);
            $transaksi_dimulai = true;

            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT id_produk, nama_produk, stok, stok_minimum, status
                 FROM produk
                 WHERE id_produk = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception("Gagal mengambil data produk.");
            }

            mysqli_stmt_bind_param($stmt, "i", $id_produk);
            mysqli_stmt_execute($stmt);

            $hasil = mysqli_stmt_get_result($stmt);
            $produk = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($stmt);

            if (!$produk) {
                throw new Exception("Produk tidak ditemukan.");
            }

            if (strtolower($produk["status"]) !== "aktif") {
                throw new Exception("Produk tidak aktif.");
            }

            $stok_lama = (int) $produk["stok"];

            if ($aksi === "stok_masuk") {

                if ($stok_lama > PHP_INT_MAX - $jumlah) {
                    throw new Exception("Jumlah stok terlalu besar.");
                }

                $stok_baru = $stok_lama + $jumlah;
                $jenis = "masuk";

                if ($keterangan === "") {
                    $keterangan = "Penambahan stok manual";
                }

            } else {

                if ($jumlah > $stok_lama) {
                    throw new Exception(
                        "Stok tidak mencukupi. Stok saat ini: " . $stok_lama
                    );
                }

                $stok_baru = $stok_lama - $jumlah;
                $jenis = "keluar";

                if ($keterangan === "") {
                    $keterangan = "Pengurangan stok manual";
                }
            }

            // UPDATE STOK PRODUK
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE produk SET stok = ? WHERE id_produk = ?"
            );

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan update stok.");
            }

            mysqli_stmt_bind_param($stmt, "ii", $stok_baru, $id_produk);

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new Exception("Gagal memperbarui stok.");
            }

            mysqli_stmt_close($stmt);

            // CATAT RIWAYAT STOK
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO stok (id_produk, jenis, jumlah, keterangan)
                 VALUES (?, ?, ?, ?)"
            );

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan riwayat stok.");
            }

            mysqli_stmt_bind_param(
                $stmt,
                "isis",
                $id_produk,
                $jenis,
                $jumlah,
                $keterangan
            );

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new Exception("Gagal mencatat riwayat stok.");
            }

            mysqli_stmt_close($stmt);

            mysqli_commit($koneksi);
            $transaksi_dimulai = false;

            $pesan_sukses =
                'Stok "' . $produk["nama_produk"] .
                '" berhasil diperbarui. Stok sekarang: ' . $stok_baru;

        } catch (Throwable $e) {

            if ($transaksi_dimulai) {
                mysqli_rollback($koneksi);
            }

            $pesan_error = $e->getMessage();
        }
    }
}

// =====================================================
// DAFTAR PRODUK DAN PENCARIAN
// =====================================================

$cari = trim($_GET["cari"] ?? "");

$sql = "
    SELECT
        p.id_produk,
        p.nama_produk,
        p.harga_jual AS harga,
        p.stok,
        p.stok_minimum,
        p.satuan,
        p.status,
        k.nama_kategori
    FROM produk p
    LEFT JOIN kategori k ON k.id_kategori = p.id_kategori
    WHERE 1 = 1
";

$params = [];
$types = "";

if ($cari !== "") {

    $sql .= " AND (p.nama_produk LIKE ? OR k.nama_kategori LIKE ?)";

    $keyword = "%" . $cari . "%";

    $params[] = $keyword;
    $params[] = $keyword;

    $types .= "ss";
}

$sql .= "
    ORDER BY
        CASE
            WHEN p.stok = 0 THEN 1
            WHEN p.stok <= p.stok_minimum THEN 2
            ELSE 3
        END,
        p.nama_produk ASC
";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Gagal menyiapkan daftar produk: " . mysqli_error($koneksi));
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Gagal mengambil daftar produk.");
}

$result = mysqli_stmt_get_result($stmt);
$produk_list = [];

while ($row = mysqli_fetch_assoc($result)) {
    $produk_list[] = $row;
}

mysqli_stmt_close($stmt);

// =====================================================
// STATISTIK STOK
// =====================================================

$query_stat = mysqli_query(
    $koneksi,
    "SELECT
        COUNT(*) AS total_produk,
        COALESCE(SUM(stok = 0), 0) AS stok_habis,
        COALESCE(SUM(stok > 0 AND stok <= stok_minimum), 0) AS stok_menipis,
        COALESCE(SUM(stok > stok_minimum), 0) AS stok_aman
     FROM produk
     WHERE status = 'aktif'"
);

if (!$query_stat) {
    die("Gagal mengambil statistik stok: " . mysqli_error($koneksi));
}

$stat = mysqli_fetch_assoc($query_stat);

$total_produk = (int) $stat["total_produk"];
$stok_habis = (int) $stat["stok_habis"];
$stok_menipis = (int) $stat["stok_menipis"];
$stok_aman = (int) $stat["stok_aman"];

// =====================================================
// RIWAYAT STOK
// =====================================================

$query_riwayat = mysqli_query(
    $koneksi,
    "SELECT
        s.id_stok,
        s.jenis,
        s.jumlah,
        s.keterangan,
        s.tanggal,
        p.nama_produk
     FROM stok s
     INNER JOIN produk p ON p.id_produk = s.id_produk
     ORDER BY s.id_stok DESC
     LIMIT 20"
);

if (!$query_riwayat) {
    die("Gagal mengambil riwayat stok: " . mysqli_error($koneksi));
}

$riwayat = [];

while ($row = mysqli_fetch_assoc($query_riwayat)) {
    $riwayat[] = $row;
}

// =====================================================
// STATUS STOK
// =====================================================

function statusStok($stok, $minimum)
{
    if ($stok <= 0) {
        return ["text" => "Habis", "class" => "danger"];
    }

    if ($stok <= $minimum) {
        return ["text" => "Menipis", "class" => "warning text-dark"];
    }

    return ["text" => "Aman", "class" => "success"];
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Stok - Warung Pak Amin</title>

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
            background: #f5f7f5;
        }

        /* SIDEBAR HIJAU TERANG */

        .sidebar {
            min-height: 100vh;
            background: #198754;
        }

        .sidebar .brand {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            padding: 22px 20px;
            display: block;
            text-decoration: none;
        }

        .sidebar a.menu {
            display: block;
            color: rgba(255,255,255,.9);
            padding: 11px 20px;
            text-decoration: none;
            transition: .2s;
        }

        .sidebar a.menu:hover,
        .sidebar a.menu.active {
            color: #fff;
            background: rgba(255,255,255,.15);
        }

        .main {
            min-height: 100vh;
        }

        .card {
            border: none;
            border-radius: 16px;
        }

        .stat-card {
            border-left: 4px solid #198754;
        }

        .table > :not(caption) > * > * {
            vertical-align: middle;
        }

        /* TOMBOL HIJAU TERANG */

        .btn-success {
            background: #198754;
            border-color: #198754;
        }

        .btn-success:hover {
            background: #157347;
            border-color: #157347;
        }

        .btn-outline-success {
            color: #198754;
            border-color: #198754;
        }

        .btn-outline-success:hover {
            background: #198754;
            border-color: #198754;
            color: #fff;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #198754;
            box-shadow: 0 0 0 .2rem rgba(25,135,84,.15);
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
            }
        }

    </style>

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- SIDEBAR -->

        <aside class="col-lg-2 px-0 sidebar">

            <a href="dashboard.php" class="brand">
                 Warung Pak Amin
            </a>

            <a href="dashboard.php" class="menu">
                📊 Dashboard
            </a>

            <a href="produk.php" class="menu">
                📦 Produk
            </a>

            <a href="kategori.php" class="menu">
                🗂️ Kategori
            </a>

            <a href="stok.php" class="menu active">
                📋 Stok
            </a>

            <a href="pesanan.php" class="menu">
                🛍️ Pesanan
            </a>

            <a href="pembayaran.php" class="menu">
                💳 Pembayaran
            </a>

            <a href="pelanggan.php" class="menu">
                👥 Pelanggan
            </a>

            <a href="keuangan.php" class="menu">
                💰 Keuangan
            </a>

            <a href="laporan.php" class="menu">
                📈 Laporan
            </a>

            <a href="pengaturan.php" class="menu">
                ⚙️ Pengaturan
            </a>

            <hr class="border-light opacity-25">

            <a href="../logout.php" class="menu text-warning">
                🚪 Logout
            </a>

        </aside>


        <!-- KONTEN UTAMA -->

        <main class="col-lg-10 main p-4">

            <div class="mb-4">

                <h3 class="fw-bold mb-1">
                    Manajemen Stok
                </h3>

                <p class="text-muted mb-0">
                    Kelola stok produk dan riwayat perubahannya.
                </p>

            </div>


            <!-- ALERT -->

            <?php if ($pesan_sukses !== ""): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    <?= h($pesan_sukses) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php endif; ?>


            <?php if ($pesan_error !== ""): ?>

                <div class="alert alert-danger alert-dismissible fade show">

                    <?= h($pesan_error) ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php endif; ?>


            <!-- STATISTIK -->

            <div class="row g-3 mb-4">

                <div class="col-md-6 col-xl-3">

                    <div class="card shadow-sm stat-card p-3">

                        <div class="small text-muted">
                            Total Produk
                        </div>

                        <div class="fs-3 fw-bold">
                            <?= $total_produk ?>
                        </div>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="card shadow-sm stat-card p-3">

                        <div class="small text-muted">
                            Stok Aman
                        </div>

                        <div class="fs-3 fw-bold text-success">
                            <?= $stok_aman ?>
                        </div>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="card shadow-sm stat-card p-3">

                        <div class="small text-muted">
                            Stok Menipis
                        </div>

                        <div class="fs-3 fw-bold text-warning">
                            <?= $stok_menipis ?>
                        </div>

                    </div>

                </div>


                <div class="col-md-6 col-xl-3">

                    <div class="card shadow-sm stat-card p-3">

                        <div class="small text-muted">
                            Stok Habis
                        </div>

                        <div class="fs-3 fw-bold text-danger">
                            <?= $stok_habis ?>
                        </div>

                    </div>

                </div>

            </div>


            <!-- PENCARIAN -->

            <div class="card shadow-sm p-3 mb-4">

                <form method="get" class="row g-2">

                    <div class="col-md-9">

                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Cari nama produk atau kategori..."
                            value="<?= h($cari) ?>"
                        >

                    </div>

                    <div class="col-md-3 d-flex gap-2">

                        <button
                            type="submit"
                            class="btn btn-success flex-fill"
                        >
                            🔍 Cari
                        </button>

                        <a
                            href="stok.php"
                            class="btn btn-outline-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </form>

            </div>


            <!-- DAFTAR STOK -->

            <div class="card shadow-sm mb-4">

                <div class="card-header bg-white py-3">

                    <h5 class="mb-0 fw-bold">
                        Daftar Stok Produk
                    </h5>

                </div>

                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table table-hover mb-0">

                            <thead class="table-light">

                                <tr>
                                    <th class="px-3">Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Minimum</th>
                                    <th>Status</th>
                                    <th class="text-end px-3">Aksi</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php if (empty($produk_list)): ?>

                                <tr>

                                    <td colspan="7" class="text-center py-5">

                                        <div class="fs-1">📦</div>

                                        <div class="fw-semibold">
                                            Produk tidak ditemukan
                                        </div>

                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($produk_list as $produk): ?>

                                    <?php
                                    $status_stok = statusStok(
                                        (int) $produk["stok"],
                                        (int) $produk["stok_minimum"]
                                    );

                                    $id_produk_tampil = (int) $produk["id_produk"];
                                    ?>

                                    <tr>

                                        <td class="px-3">

                                            <div class="fw-semibold">
                                                <?= h($produk["nama_produk"]) ?>
                                            </div>

                                            <div class="small text-muted">
                                                <?= h($produk["satuan"] ?? "pcs") ?>
                                            </div>

                                        </td>

                                        <td>
                                            <?= h($produk["nama_kategori"] ?? "-") ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format((float) $produk["harga"], 0, ",", ".") ?>
                                        </td>

                                        <td>

                                            <span class="fw-bold fs-5">
                                                <?= (int) $produk["stok"] ?>
                                            </span>

                                            <span class="text-muted">
                                                <?= h($produk["satuan"] ?? "pcs") ?>
                                            </span>

                                        </td>

                                        <td>
                                            <?= (int) $produk["stok_minimum"] ?>
                                        </td>

                                        <td>

                                            <span class="badge bg-<?= h($status_stok["class"]) ?>">
                                                <?= h($status_stok["text"]) ?>
                                            </span>

                                        </td>

                                        <td class="text-end px-3">

                                            <button
                                                type="button"
                                                class="btn btn-sm btn-success"
                                                data-bs-toggle="modal"
                                                data-bs-target="#stokModal<?= $id_produk_tampil ?>"
                                            >
                                                Kelola Stok
                                            </button>

                                        </td>

                                    </tr>


                                    <!-- MODAL KELOLA STOK -->

                                    <div
                                        class="modal fade"
                                        id="stokModal<?= $id_produk_tampil ?>"
                                        tabindex="-1"
                                        aria-hidden="true"
                                    >

                                        <div class="modal-dialog modal-dialog-centered">

                                            <div class="modal-content">

                                                <form method="post">

                                                    <div class="modal-header">

                                                        <h5 class="modal-title">
                                                            Kelola Stok
                                                        </h5>

                                                        <button
                                                            type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal"
                                                        ></button>

                                                    </div>


                                                    <div class="modal-body">

                                                        <input
                                                            type="hidden"
                                                            name="id_produk"
                                                            value="<?= $id_produk_tampil ?>"
                                                        >


                                                        <div class="mb-3">

                                                            <label class="form-label">
                                                                Produk
                                                            </label>

                                                            <input
                                                                type="text"
                                                                class="form-control"
                                                                value="<?= h($produk["nama_produk"]) ?>"
                                                                readonly
                                                            >

                                                        </div>


                                                        <div class="row g-3 mb-3">

                                                            <div class="col-6">

                                                                <label class="form-label">
                                                                    Stok Sekarang
                                                                </label>

                                                                <input
                                                                    type="text"
                                                                    class="form-control"
                                                                    value="<?= (int) $produk["stok"] ?>"
                                                                    readonly
                                                                >

                                                            </div>

                                                            <div class="col-6">

                                                                <label class="form-label">
                                                                    Stok Minimum
                                                                </label>

                                                                <input
                                                                    type="text"
                                                                    class="form-control"
                                                                    value="<?= (int) $produk["stok_minimum"] ?>"
                                                                    readonly
                                                                >

                                                            </div>

                                                        </div>


                                                        <div class="mb-3">

                                                            <label class="form-label fw-semibold">
                                                                Jenis Perubahan
                                                            </label>

                                                            <select
                                                                name="aksi"
                                                                class="form-select"
                                                                required
                                                            >

                                                                <option value="stok_masuk">
                                                                    ➕ Stok Masuk
                                                                </option>

                                                                <option value="stok_keluar">
                                                                    ➖ Stok Keluar
                                                                </option>

                                                            </select>

                                                        </div>


                                                        <div class="mb-3">

                                                            <label class="form-label fw-semibold">
                                                                Jumlah
                                                            </label>

                                                            <input
                                                                type="number"
                                                                name="jumlah"
                                                                class="form-control"
                                                                min="1"
                                                                required
                                                            >

                                                        </div>


                                                        <div class="mb-3">

                                                            <label class="form-label">
                                                                Keterangan
                                                            </label>

                                                            <textarea
                                                                name="keterangan"
                                                                class="form-control"
                                                                rows="3"
                                                                maxlength="255"
                                                                placeholder="Contoh: Restock supplier, barang rusak, stok opname..."
                                                            ></textarea>

                                                        </div>

                                                    </div>


                                                    <div class="modal-footer">

                                                        <button
                                                            type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal"
                                                        >
                                                            Batal
                                                        </button>

                                                        <button
                                                            type="submit"
                                                            class="btn btn-success"
                                                        >
                                                            Simpan Perubahan
                                                        </button>

                                                    </div>

                                                </form>

                                            </div>

                                        </div>

                                    </div>

                                <?php endforeach; ?>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>


            <!-- RIWAYAT STOK -->

            <div class="card shadow-sm">

                <div class="card-header bg-white py-3">

                    <h5 class="mb-0 fw-bold">
                        Riwayat Stok Terakhir
                    </h5>

                </div>

                <div class="card-body p-0">

                    <div class="table-responsive">

                        <table class="table table-hover mb-0">

                            <thead class="table-light">

                                <tr>
                                    <th class="px-3">Tanggal</th>
                                    <th>Produk</th>
                                    <th>Jenis</th>
                                    <th>Jumlah</th>
                                    <th>Keterangan</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php if (empty($riwayat)): ?>

                                <tr>

                                    <td colspan="5" class="text-center text-muted py-4">
                                        Belum ada riwayat stok.
                                    </td>

                                </tr>

                            <?php else: ?>

                                <?php foreach ($riwayat as $row): ?>

                                    <tr>

                                        <td class="px-3">

                                            <?= !empty($row["tanggal"])
                                                ? date("d/m/Y H:i", strtotime($row["tanggal"]))
                                                : "-" ?>

                                        </td>

                                        <td>
                                            <?= h($row["nama_produk"]) ?>
                                        </td>

                                        <td>

                                            <?php if ($row["jenis"] === "masuk"): ?>

                                                <span class="badge bg-success">
                                                    + Masuk
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-danger">
                                                    - Keluar
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <strong><?= (int) $row["jumlah"] ?></strong>
                                        </td>

                                        <td>
                                            <?= h($row["keterangan"] ?? "-") ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </main>

    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
```