<?php
session_start();
require_once "../config/koneksi.php";
require_once "../config/notifikasi.php";

if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");

$status_valid = [
    "Menunggu Pembayaran",
    "Diproses",
    "Dikirim",
    "Selesai",
    "Dibatalkan"
];

$urutan = [
    "Menunggu Pembayaran" => 1,
    "Diproses" => 2,
    "Dikirim" => 3,
    "Selesai" => 4
];

$pesan_sukses = "";
$pesan_error = "";

function h($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function rupiah($nilai)
{
    return "Rp " . number_format((float) $nilai, 0, ",", ".");
}

function badgeStatusPesananAdmin($status)
{
    switch ($status) {
        case "Menunggu Pembayaran": return "warning text-dark";
        case "Diproses": return "primary";
        case "Dikirim": return "info text-dark";
        case "Selesai": return "success";
        case "Dibatalkan": return "danger";
        default: return "secondary";
    }
}

function badgeStatusPembayaranAdmin($status)
{
    switch ($status) {
        case "Lunas": return "success";
        case "Menunggu Konfirmasi": return "warning text-dark";
        case "Ditolak": return "danger";
        case "Pending": return "secondary";
        default: return "secondary";
    }
}

/* =========================
   PROSES UBAH STATUS
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id_pesanan = (int) ($_POST["id_pesanan"] ?? 0);
    $status_baru = $_POST["status_pesanan"] ?? "";

    if ($aksi !== "ubah_status" || $id_pesanan <= 0) {
        $pesan_error = "Permintaan tidak valid.";
    } elseif (!in_array($status_baru, $status_valid, true)) {
        $pesan_error = "Status pesanan tidak valid.";
    } else {
        mysqli_begin_transaction($koneksi);

        try {
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT
                    p.id_pesanan,
                    p.id_user,
                    p.kode_pesanan,
                    p.status_pesanan,
                    p.metode_pembayaran,
                    py.status_pembayaran
                 FROM pesanan p
                 LEFT JOIN pembayaran py
                    ON py.id_pembayaran = (
                        SELECT MAX(py2.id_pembayaran)
                        FROM pembayaran py2
                        WHERE py2.id_pesanan = p.id_pesanan
                    )
                 WHERE p.id_pesanan = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception("Gagal memeriksa pesanan.");
            }

            mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
            mysqli_stmt_execute($stmt);
            $pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$pesanan) {
                throw new Exception("Pesanan tidak ditemukan.");
            }

            $status_lama = $pesanan["status_pesanan"];
            $status_bayar = $pesanan["status_pembayaran"] ?? "";
            $metode = strtoupper(trim($pesanan["metode_pembayaran"] ?? ""));
            $id_user = (int) $pesanan["id_user"];
            $kode = $pesanan["kode_pesanan"];

            if ($status_lama === "Selesai") {
                throw new Exception("Pesanan yang sudah selesai tidak dapat diubah.");
            }

            if ($status_lama === "Dibatalkan") {
                throw new Exception("Pesanan yang sudah dibatalkan tidak dapat diproses kembali.");
            }

            if ($status_baru === $status_lama) {
                throw new Exception("Status pesanan tidak berubah.");
            }

            if ($status_baru === "Menunggu Pembayaran") {
                throw new Exception("Status pesanan tidak dapat dikembalikan ke Menunggu Pembayaran.");
            }

            if (
                $status_baru !== "Dibatalkan" &&
                isset($urutan[$status_lama], $urutan[$status_baru]) &&
                $urutan[$status_baru] < $urutan[$status_lama]
            ) {
                throw new Exception("Status pesanan tidak dapat dimundurkan.");
            }

            $is_cod = ($metode === "COD");

            if ($status_baru === "Diproses") {
                if (!$is_cod && $status_bayar !== "Lunas") {
                    throw new Exception("Pembayaran transfer/e-wallet harus Lunas sebelum pesanan diproses.");
                }

                if ($is_cod && !in_array($status_bayar, ["Pending", "Lunas"], true)) {
                    throw new Exception("Status pembayaran COD tidak valid untuk diproses.");
                }
            }

            if ($status_baru === "Dikirim") {
                if ($status_lama !== "Diproses") {
                    throw new Exception("Pesanan harus berstatus Diproses sebelum dikirim.");
                }

                if (!$is_cod && $status_bayar !== "Lunas") {
                    throw new Exception("Pembayaran harus Lunas sebelum pesanan dikirim.");
                }
            }

            if ($status_baru === "Selesai" && $status_bayar !== "Lunas") {
                throw new Exception(
                    "Pesanan belum dapat diselesaikan karena pembayaran masih " .
                    ($status_bayar ?: "belum tercatat") .
                    ". Catat pelunasan terlebih dahulu."
                );
            }

            if ($status_baru === "Dikirim" && !$is_cod && $status_bayar !== "Lunas") {
                throw new Exception("Pembayaran belum Lunas.");
            }

            $stmt_update = mysqli_prepare(
                $koneksi,
                "UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?"
            );

            if (!$stmt_update) {
                throw new Exception("Gagal menyiapkan perubahan status.");
            }

            mysqli_stmt_bind_param($stmt_update, "si", $status_baru, $id_pesanan);

            if (!mysqli_stmt_execute($stmt_update)) {
                mysqli_stmt_close($stmt_update);
                throw new Exception("Gagal mengubah status pesanan.");
            }

            mysqli_stmt_close($stmt_update);

            switch ($status_baru) {
                case "Diproses":
                    $judul = "Pesanan Sedang Diproses";
                    $isi = "Pesanan " . $kode . " sedang diproses oleh Warung Pak Amin.";
                    break;

                case "Dikirim":
                    $judul = "Pesanan Sedang Dikirim";
                    $isi = "Pesanan " . $kode . " sedang dikirim. Mohon menunggu pesanan kamu tiba.";
                    break;

                case "Selesai":
                    $judul = "Pesanan Selesai";
                    $isi = "Pesanan " . $kode . " telah selesai. Terima kasih telah berbelanja di Warung Pak Amin.";
                    break;

                case "Dibatalkan":
                    $judul = "Pesanan Dibatalkan";
                    $isi = "Pesanan " . $kode . " telah dibatalkan. Hubungi admin jika memerlukan informasi lebih lanjut.";
                    break;

                default:
                    $judul = "";
                    $isi = "";
            }

            if ($judul !== "") {
                $stmt_notif = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO notifikasi (id_user, judul, pesan, status)
                     VALUES (?, ?, ?, 'belum_dibaca')"
                );

                if (!$stmt_notif) {
                    throw new Exception("Gagal menyiapkan notifikasi.");
                }

                mysqli_stmt_bind_param($stmt_notif, "iss", $id_user, $judul, $isi);

                if (!mysqli_stmt_execute($stmt_notif)) {
                    mysqli_stmt_close($stmt_notif);
                    throw new Exception("Gagal menyimpan notifikasi.");
                }

                mysqli_stmt_close($stmt_notif);
            }

            mysqli_commit($koneksi);
            $pesan_sukses = "Status pesanan " . $kode . " berhasil diubah menjadi " . $status_baru . ". Notifikasi telah dikirim.";

        } catch (Throwable $e) {
            mysqli_rollback($koneksi);
            $pesan_error = $e->getMessage();
        }
    }
}

/* =========================
   PENCARIAN DAN FILTER
========================= */
$cari = trim($_GET["cari"] ?? "");
$filter_status = trim($_GET["status"] ?? "");

$sql = "
    SELECT
        p.id_pesanan,
        p.kode_pesanan,
        p.tanggal_pesanan,
        p.total_harga,
        p.metode_pembayaran,
        p.status_pesanan,
        u.nama,
        u.username,
        u.no_hp,
        py.status_pembayaran,
        (
            SELECT COUNT(*)
            FROM detail_pesanan dp
            WHERE dp.id_pesanan = p.id_pesanan
        ) AS jumlah_item
    FROM pesanan p
    INNER JOIN users u ON u.id_user = p.id_user
    LEFT JOIN pembayaran py ON py.id_pembayaran = (
        SELECT MAX(py2.id_pembayaran)
        FROM pembayaran py2
        WHERE py2.id_pesanan = p.id_pesanan
    )
    WHERE 1 = 1
";

$params = [];
$types = "";

if ($cari !== "") {
    $sql .= " AND (
        p.kode_pesanan LIKE ?
        OR u.nama LIKE ?
        OR u.username LIKE ?
        OR u.no_hp LIKE ?
    )";

    $keyword = "%" . $cari . "%";
    array_push($params, $keyword, $keyword, $keyword, $keyword);
    $types .= "ssss";
}

if (in_array($filter_status, $status_valid, true)) {
    $sql .= " AND p.status_pesanan = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$sql .= " ORDER BY p.id_pesanan DESC";

$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Gagal menyiapkan daftar pesanan: " . h(mysqli_error($koneksi)));
}

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$pesanan_list = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pesanan_list[] = $row;
}
mysqli_stmt_close($stmt);

/* Statistik */
$query_stat = mysqli_query($koneksi, "
    SELECT
        COUNT(*) AS total_pesanan,
        SUM(status_pesanan = 'Menunggu Pembayaran') AS menunggu,
        SUM(status_pesanan = 'Diproses') AS diproses,
        SUM(status_pesanan = 'Dikirim') AS dikirim,
        SUM(status_pesanan = 'Selesai') AS selesai
    FROM pesanan
");

$stat = $query_stat ? mysqli_fetch_assoc($query_stat) : [];

$total_pesanan = (int) ($stat["total_pesanan"] ?? 0);
$total_menunggu = (int) ($stat["menunggu"] ?? 0);
$total_diproses = (int) ($stat["diproses"] ?? 0);
$total_dikirim = (int) ($stat["dikirim"] ?? 0);
$total_selesai = (int) ($stat["selesai"] ?? 0);
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Pesanan - Admin Warung Pak Amin</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<style>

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

.card {
    border: 0;
    border-radius: 16px;
}

.stat-card {
    border-left: 4px solid #198754;
}

.table > :not(caption) > * > * {
    vertical-align: middle;
}

.btn-success {
    background: #198754;
    border-color: #198754;
}

.btn-success:hover {
    background: #157347;
    border-color: #157347;
}

@media(max-width:991px) {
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

    <a href="stok.php" class="menu">
        📋 Stok
    </a>

    <a href="pesanan.php" class="menu active">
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

<main class="col-lg-10 p-4">

    <div class="mb-4">

        <h3 class="fw-bold mb-1">
            Pesanan
        </h3>

        <p class="text-muted mb-0">
            Kelola status pesanan dan pantau pembayaran pelanggan.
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

        <?php
        $stat_cards = [
            ["Semua Pesanan", $total_pesanan, "dark"],
            ["Menunggu Pembayaran", $total_menunggu, "warning"],
            ["Diproses", $total_diproses, "primary"],
            ["Dikirim", $total_dikirim, "info"],
            ["Selesai", $total_selesai, "success"]
        ];

        foreach ($stat_cards as $sc):
        ?>

            <div class="col-md-6 col-xl">

                <div class="card shadow-sm stat-card p-3">

                    <div class="small text-muted">
                        <?= h($sc[0]) ?>
                    </div>

                    <div class="fs-3 fw-bold text-<?= h($sc[2]) ?>">
                        <?= (int) $sc[1] ?>
                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    </div>


    <!-- PENCARIAN DAN FILTER -->

    <div class="card shadow-sm p-3 mb-4">

        <form method="get" class="row g-2">

            <div class="col-lg-5">

                <input
                    type="text"
                    name="cari"
                    class="form-control"
                    placeholder="Cari kode pesanan, nama, username, no HP..."
                    value="<?= h($cari) ?>"
                >

            </div>

            <div class="col-lg-4">

                <select name="status" class="form-select">

                    <option value="">
                        Semua Status
                    </option>

                    <?php foreach ($status_valid as $st): ?>

                        <option
                            value="<?= h($st) ?>"
                            <?= $filter_status === $st ? "selected" : "" ?>
                        >
                            <?= h($st) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="col-lg-3 d-flex gap-2">

                <button class="btn btn-success flex-fill">
                    🔍 Cari
                </button>

                <a href="pesanan.php" class="btn btn-outline-secondary">
                    Reset
                </a>

            </div>

        </form>

    </div>


    <!-- TABEL PESANAN -->

    <div class="card shadow-sm">

        <div class="table-responsive">

            <table class="table table-hover mb-0">

                <thead class="table-light">

                    <tr>
                        <th class="px-3">Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status Pesanan</th>
                        <th>Tanggal</th>
                        <th class="text-end px-3">Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if (!$pesanan_list): ?>

                        <tr>
                            <td colspan="7" class="text-center py-5">
                                Belum ada pesanan.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($pesanan_list as $p): ?>

                            <?php
                            $id = (int) $p["id_pesanan"];
                            $st_pesanan = $p["status_pesanan"];
                            $st_bayar = $p["status_pembayaran"] ?? "";
                            $metode = strtoupper(trim($p["metode_pembayaran"] ?? ""));
                            $is_cod = ($metode === "COD");
                            ?>

                            <tr>

                                <td class="px-3">

                                    <strong>
                                        <?= h($p["kode_pesanan"]) ?>
                                    </strong>

                                    <div class="small text-muted">
                                        <?= (int) $p["jumlah_item"] ?> jenis produk
                                    </div>

                                </td>

                                <td>

                                    <div class="fw-semibold">
                                        <?= h($p["nama"]) ?>
                                    </div>

                                    <div class="small text-muted">
                                        @<?= h($p["username"]) ?>
                                    </div>

                                    <div class="small text-muted">
                                        <?= h($p["no_hp"]) ?>
                                    </div>

                                </td>

                                <td>

                                    <strong class="text-success">
                                        <?= rupiah($p["total_harga"]) ?>
                                    </strong>

                                    <div class="small text-muted">
                                        <?= h($p["metode_pembayaran"]) ?>
                                    </div>

                                </td>

                                <td>

                                    <span class="badge bg-<?= h(badgeStatusPembayaranAdmin($st_bayar)) ?>">
                                        <?= h($st_bayar ?: "Belum Ada") ?>
                                    </span>

                                </td>

                                <td>

                                    <span class="badge bg-<?= h(badgeStatusPesananAdmin($st_pesanan)) ?>">
                                        <?= h($st_pesanan) ?>
                                    </span>

                                </td>

                                <td>

                                    <div>
                                        <?= !empty($p["tanggal_pesanan"]) ? date("d/m/Y", strtotime($p["tanggal_pesanan"])) : "-" ?>
                                    </div>

                                    <div class="small text-muted">
                                        <?= !empty($p["tanggal_pesanan"]) ? date("H:i", strtotime($p["tanggal_pesanan"])) : "" ?>
                                    </div>

                                </td>

                                <td class="text-end px-3">

                                    <?php if (!in_array($st_pesanan, ["Selesai", "Dibatalkan"], true)): ?>

                                        <button
                                            class="btn btn-sm btn-success"
                                            data-bs-toggle="modal"
                                            data-bs-target="#status<?= $id ?>"
                                        >
                                            Ubah Status
                                        </button>

                                    <?php else: ?>

                                        <span class="text-muted small">
                                            Status final
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>


                            <!-- MODAL UBAH STATUS -->

                            <?php if (!in_array($st_pesanan, ["Selesai", "Dibatalkan"], true)): ?>

                                <div
                                    class="modal fade"
                                    id="status<?= $id ?>"
                                    tabindex="-1"
                                >

                                    <div class="modal-dialog modal-dialog-centered">

                                        <div class="modal-content">

                                            <form method="post">

                                                <div class="modal-header">

                                                    <h5 class="modal-title">
                                                        Ubah Status Pesanan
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
                                                        name="aksi"
                                                        value="ubah_status"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="id_pesanan"
                                                        value="<?= $id ?>"
                                                    >

                                                    <p>
                                                        <strong>
                                                            <?= h($p["kode_pesanan"]) ?>
                                                        </strong>
                                                    </p>

                                                    <p>
                                                        Status sekarang:

                                                        <span class="badge bg-<?= h(badgeStatusPesananAdmin($st_pesanan)) ?>">
                                                            <?= h($st_pesanan) ?>
                                                        </span>
                                                    </p>

                                                    <label class="form-label">
                                                        Status baru
                                                    </label>

                                                    <select
                                                        name="status_pesanan"
                                                        class="form-select"
                                                        required
                                                    >

                                                        <?php foreach ($status_valid as $st): ?>

                                                            <?php
                                                            $boleh = true;

                                                            if ($st === "Menunggu Pembayaran") {
                                                                $boleh = false;
                                                            }

                                                            if (
                                                                isset($urutan[$st_pesanan], $urutan[$st]) &&
                                                                $urutan[$st] < $urutan[$st_pesanan]
                                                            ) {
                                                                $boleh = false;
                                                            }

                                                            if (
                                                                $st === "Diproses" &&
                                                                !$is_cod &&
                                                                $st_bayar !== "Lunas"
                                                            ) {
                                                                $boleh = false;
                                                            }

                                                            if (
                                                                $st === "Dikirim" &&
                                                                $st_pesanan !== "Diproses"
                                                            ) {
                                                                $boleh = false;
                                                            }

                                                            if (
                                                                $st === "Selesai" &&
                                                                $st_bayar !== "Lunas"
                                                            ) {
                                                                $boleh = false;
                                                            }

                                                            if ($st === "Dibatalkan") {
                                                                $boleh = true;
                                                            }
                                                            ?>

                                                            <?php if ($boleh): ?>

                                                                <option
                                                                    value="<?= h($st) ?>"
                                                                    <?= $st === $st_pesanan ? "selected" : "" ?>
                                                                >
                                                                    <?= h($st) ?>
                                                                </option>

                                                            <?php endif; ?>

                                                        <?php endforeach; ?>

                                                    </select>


                                                    <?php if ($is_cod && $st_bayar !== "Lunas"): ?>

                                                        <div class="alert alert-warning mt-3 mb-0 small">

                                                            Pesanan COD dapat diproses dan dikirim saat pembayaran masih Pending, tetapi tidak dapat ditandai Selesai sampai pelunasannya dicatat.

                                                        </div>

                                                    <?php elseif (!$is_cod && $st_bayar !== "Lunas"): ?>

                                                        <div class="alert alert-warning mt-3 mb-0 small">

                                                            Pembayaran belum Lunas. Pesanan belum dapat diproses atau diselesaikan.

                                                        </div>

                                                    <?php endif; ?>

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
                                                        Simpan Status
                                                    </button>

                                                </div>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>


    <!-- CATATAN -->

    <div class="alert alert-info mt-4">

        <strong>Catatan:</strong>

        COD dapat diproses dan dikirim sebelum pembayaran dicatat lunas.
        Namun, status Selesai hanya bisa dipilih setelah pembayaran
        berstatus Lunas. Perubahan status akan membuat notifikasi untuk member.

    </div>

</main>

</div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>