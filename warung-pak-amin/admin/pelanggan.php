<?php
session_start();
require_once "../config/koneksi.php";

/* CEK ADMIN */
if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = "";
$pesan_error = "";

$status_valid = ["aktif", "nonaktif"];

/* PROSES UBAH STATUS MEMBER */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";
    $id_user = isset($_POST["id_user"]) ? (int) $_POST["id_user"] : 0;

    if ($aksi === "ubah_status" && $id_user > 0) {
        $status_baru = $_POST["status"] ?? "";

        if (!in_array($status_baru, $status_valid, true)) {
            $pesan_error = "Status akun tidak valid.";
        } else {
            $stmt = mysqli_prepare($koneksi, "
                SELECT id_user, nama, username, role, status
                FROM users
                WHERE id_user = ?
                LIMIT 1
            ");

            mysqli_stmt_bind_param($stmt, "i", $id_user);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $member = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$member) {
                $pesan_error = "Pelanggan tidak ditemukan.";
            } elseif ($member["role"] !== "member") {
                $pesan_error = "Akun tersebut bukan akun member.";
            } else {
                $stmt = mysqli_prepare($koneksi, "
                    UPDATE users
                    SET status = ?
                    WHERE id_user = ?
                    AND role = 'member'
                ");

                mysqli_stmt_bind_param($stmt, "si", $status_baru, $id_user);

                if (mysqli_stmt_execute($stmt)) {
                    if ($status_baru === "aktif") {
                        $pesan_sukses = "Akun " . $member["nama"] . " berhasil diaktifkan.";
                    } else {
                        $pesan_sukses = "Akun " . $member["nama"] . " berhasil dinonaktifkan.";
                    }
                } else {
                    $pesan_error = "Gagal mengubah status akun.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}

/* SEARCH & FILTER */
$cari = isset($_GET["cari"]) ? trim($_GET["cari"]) : "";
$filter_status = isset($_GET["status"]) ? trim($_GET["status"]) : "";

/* QUERY MEMBER */
$sql = "
    SELECT
        u.id_user,
        u.nama,
        u.username,
        u.email,
        u.no_hp,
        u.alamat,
        u.status,
        u.created_at,
        COUNT(DISTINCT p.id_pesanan) AS jumlah_pesanan,
        COALESCE(
            SUM(
                CASE
                    WHEN p.status_pesanan <> 'Dibatalkan'
                    THEN p.total_harga
                    ELSE 0
                END
            ),
            0
        ) AS total_belanja
    FROM users u
    LEFT JOIN pesanan p ON p.id_user = u.id_user
    WHERE u.role = 'member'
";

$params = [];
$types = "";

if ($cari !== "") {
    $sql .= "
        AND (
            u.nama LIKE ?
            OR u.username LIKE ?
            OR u.email LIKE ?
            OR u.no_hp LIKE ?
        )
    ";

    $keyword = "%" . $cari . "%";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ssss";
}

if (in_array($filter_status, $status_valid, true)) {
    $sql .= " AND u.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$sql .= "
    GROUP BY
        u.id_user,
        u.nama,
        u.username,
        u.email,
        u.no_hp,
        u.alamat,
        u.status,
        u.created_at
    ORDER BY u.id_user DESC
";

$stmt = mysqli_prepare($koneksi, $sql);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$pelanggan_list = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pelanggan_list[] = $row;
}

mysqli_stmt_close($stmt);

/* STATISTIK MEMBER */
$query_stat = mysqli_query($koneksi, "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'aktif') AS aktif,
        SUM(status = 'nonaktif') AS nonaktif
    FROM users
    WHERE role = 'member'
");

$stat = mysqli_fetch_assoc($query_stat);
$total_member = (int) $stat["total"];
$total_aktif = (int) $stat["aktif"];
$total_nonaktif = (int) $stat["nonaktif"];

/* BADGE STATUS */
function badgeStatusMember($status)
{
    return $status === "aktif" ? "success" : "danger";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pelanggan - Admin Warung Pak Amin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7f5;
        }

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
            color: rgba(255,255,255,.8);
            padding: 11px 20px;
            text-decoration: none;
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

        .btn-success {
            background-color: #198754;
            border-color: #198754;
        }

        .btn-success:hover,
        .btn-success:focus {
            background-color: #157347;
            border-color: #157347;
        }

        .btn-outline-success {
            color: #198754;
            border-color: #198754;
        }

        .btn-outline-success:hover,
        .btn-outline-success:focus {
            color: #fff;
            background-color: #198754;
            border-color: #198754;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #198754;
            box-shadow: 0 0 0 .2rem rgba(25, 135, 84, .15);
        }

        .customer-avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #d1e7dd;
            color: #198754;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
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

            <a href="dashboard.php" class="menu">📊 Dashboard</a>
            <a href="produk.php" class="menu">📦 Produk</a>
            <a href="kategori.php" class="menu">🗂️ Kategori</a>
            <a href="stok.php" class="menu">📋 Stok</a>
            <a href="pesanan.php" class="menu">🛍️ Pesanan</a>
            <a href="pembayaran.php" class="menu">💳 Pembayaran</a>
            <a href="pelanggan.php" class="menu active">👥 Pelanggan</a>
            <a href="keuangan.php" class="menu">💰 Keuangan</a>
            <a href="laporan.php" class="menu">📈 Laporan</a>
            <a href="pengaturan.php" class="menu">⚙️ Pengaturan</a>

            <hr class="border-light opacity-25">

            <a href="../logout.php" class="menu text-warning">
                🚪 Logout
            </a>
        </aside>

        <!-- MAIN -->
        <main class="col-lg-10 main p-4">

            <!-- HEADER -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <h3 class="fw-bold mb-1">Pelanggan</h3>
                    <p class="text-muted mb-0">
                        Kelola data pelanggan/member Warung Pak Amin.
                    </p>
                </div>
            </div>

            <!-- ALERT -->
            <?php if ($pesan_sukses): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($pesan_sukses) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($pesan_error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($pesan_error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- STATISTIK -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm stat-card p-3">
                        <div class="small text-muted">Total Member</div>
                        <div class="fs-3 fw-bold"><?= $total_member ?></div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm stat-card p-3">
                        <div class="small text-muted">Member Aktif</div>
                        <div class="fs-3 fw-bold text-success"><?= $total_aktif ?></div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card shadow-sm stat-card p-3">
                        <div class="small text-muted">Member Nonaktif</div>
                        <div class="fs-3 fw-bold text-danger"><?= $total_nonaktif ?></div>
                    </div>
                </div>
            </div>

            <!-- SEARCH -->
            <div class="card shadow-sm p-3 mb-4">
                <form method="get" class="row g-2">
                    <div class="col-lg-6">
                        <input
                            type="text"
                            name="cari"
                            class="form-control"
                            placeholder="Cari nama, username, email, nomor HP..."
                            value="<?= htmlspecialchars($cari) ?>"
                        >
                    </div>

                    <div class="col-lg-3">
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>

                            <?php foreach ($status_valid as $status): ?>
                                <option
                                    value="<?= htmlspecialchars($status) ?>"
                                    <?= $filter_status === $status ? "selected" : "" ?>
                                >
                                    <?= ucfirst($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-success flex-fill">
                            🔍 Cari
                        </button>

                        <a href="pelanggan.php" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- TABLE -->
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Daftar Pelanggan</h5>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="px-3">Pelanggan</th>
                                    <th>Kontak</th>
                                    <th>Pesanan</th>
                                    <th>Total Belanja</th>
                                    <th>Status</th>
                                    <th>Terdaftar</th>
                                    <th class="text-end px-3">Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php if (empty($pelanggan_list)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5">
                                            <div class="fs-1">👥</div>
                                            <div class="fw-semibold">
                                                Pelanggan tidak ditemukan
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>

                                    <?php foreach ($pelanggan_list as $pelanggan): ?>
                                        <?php
                                        $nama = trim($pelanggan["nama"]);
                                        $inisial = strtoupper(substr($nama, 0, 1));
                                        ?>

                                        <tr>
                                            <!-- PELANGGAN -->
                                            <td class="px-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="customer-avatar">
                                                        <?= htmlspecialchars($inisial) ?>
                                                    </div>

                                                    <div>
                                                        <div class="fw-semibold">
                                                            <?= htmlspecialchars($pelanggan["nama"]) ?>
                                                        </div>

                                                        <div class="small text-muted">
                                                            @<?= htmlspecialchars($pelanggan["username"]) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <!-- KONTAK -->
                                            <td>
                                                <div>
                                                    <?= htmlspecialchars($pelanggan["email"]) ?>
                                                </div>

                                                <div class="small text-muted">
                                                    <?= htmlspecialchars($pelanggan["no_hp"] ?? "-") ?>
                                                </div>
                                            </td>

                                            <!-- PESANAN -->
                                            <td>
                                                <span class="fw-bold">
                                                    <?= (int) $pelanggan["jumlah_pesanan"] ?>
                                                </span>
                                                <span class="text-muted">pesanan</span>
                                            </td>

                                            <!-- TOTAL -->
                                            <td>
                                                <span class="fw-bold text-success">
                                                    Rp <?= number_format($pelanggan["total_belanja"], 0, ",", ".") ?>
                                                </span>
                                            </td>

                                            <!-- STATUS -->
                                            <td>
                                                <span class="badge bg-<?= badgeStatusMember($pelanggan["status"]) ?>">
                                                    <?= htmlspecialchars(ucfirst($pelanggan["status"])) ?>
                                                </span>
                                            </td>

                                            <!-- TANGGAL -->
                                            <td>
                                                <?= date("d/m/Y", strtotime($pelanggan["created_at"])) ?>
                                            </td>

                                            <!-- AKSI -->
                                            <td class="text-end px-3">
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#detailModal<?= (int) $pelanggan["id_user"] ?>"
                                                >
                                                    Detail
                                                </button>

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-success"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#statusModal<?= (int) $pelanggan["id_user"] ?>"
                                                >
                                                    Status
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- MODAL DETAIL -->
                                        <div
                                            class="modal fade"
                                            id="detailModal<?= (int) $pelanggan["id_user"] ?>"
                                            tabindex="-1"
                                        >
                                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                                <div class="modal-content">

                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Detail Pelanggan</h5>
                                                        <button
                                                            type="button"
                                                            class="btn-close"
                                                            data-bs-dismiss="modal"
                                                        ></button>
                                                    </div>

                                                    <div class="modal-body">
                                                        <div class="d-flex align-items-center gap-3 mb-4">
                                                            <div
                                                                class="customer-avatar"
                                                                style="width:60px;height:60px;font-size:22px;"
                                                            >
                                                                <?= htmlspecialchars($inisial) ?>
                                                            </div>

                                                            <div>
                                                                <h5 class="mb-1 fw-bold">
                                                                    <?= htmlspecialchars($pelanggan["nama"]) ?>
                                                                </h5>

                                                                <div class="text-muted">
                                                                    @<?= htmlspecialchars($pelanggan["username"]) ?>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="row g-3">
                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Email</div>
                                                                <div class="fw-semibold">
                                                                    <?= htmlspecialchars($pelanggan["email"]) ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Nomor HP</div>
                                                                <div class="fw-semibold">
                                                                    <?= htmlspecialchars($pelanggan["no_hp"] ?? "-") ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Jumlah Pesanan</div>
                                                                <div class="fw-semibold">
                                                                    <?= (int) $pelanggan["jumlah_pesanan"] ?> pesanan
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Total Belanja</div>
                                                                <div class="fw-bold text-success">
                                                                    Rp <?= number_format($pelanggan["total_belanja"], 0, ",", ".") ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-12">
                                                                <div class="small text-muted">Alamat</div>
                                                                <div>
                                                                    <?= nl2br(htmlspecialchars($pelanggan["alamat"] ?? "-")) ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Terdaftar</div>
                                                                <div>
                                                                    <?= date("d F Y H:i", strtotime($pelanggan["created_at"])) ?>
                                                                </div>
                                                            </div>

                                                            <div class="col-md-6">
                                                                <div class="small text-muted">Status Akun</div>
                                                                <div>
                                                                    <span class="badge bg-<?= badgeStatusMember($pelanggan["status"]) ?>">
                                                                        <?= htmlspecialchars(ucfirst($pelanggan["status"])) ?>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer">
                                                        <button
                                                            type="button"
                                                            class="btn btn-secondary"
                                                            data-bs-dismiss="modal"
                                                        >
                                                            Tutup
                                                        </button>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>

                                        <!-- MODAL STATUS -->
                                        <div
                                            class="modal fade"
                                            id="statusModal<?= (int) $pelanggan["id_user"] ?>"
                                            tabindex="-1"
                                        >
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content">

                                                    <form method="post">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Ubah Status Akun</h5>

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
                                                                name="id_user"
                                                                value="<?= (int) $pelanggan["id_user"] ?>"
                                                            >

                                                            <p>
                                                                Ubah status akun:
                                                                <strong>
                                                                    <?= htmlspecialchars($pelanggan["nama"]) ?>
                                                                </strong>
                                                            </p>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-semibold">
                                                                    Status Akun
                                                                </label>

                                                                <select
                                                                    name="status"
                                                                    class="form-select"
                                                                    required
                                                                >
                                                                    <option
                                                                        value="aktif"
                                                                        <?= $pelanggan["status"] === "aktif" ? "selected" : "" ?>
                                                                    >
                                                                        Aktif
                                                                    </option>

                                                                    <option
                                                                        value="nonaktif"
                                                                        <?= $pelanggan["status"] === "nonaktif" ? "selected" : "" ?>
                                                                    >
                                                                        Nonaktif
                                                                    </option>
                                                                </select>
                                                            </div>

                                                            <div class="alert alert-warning small mb-0">
                                                                Member yang dinonaktifkan tidak dapat login selama status akunnya
                                                                <strong>nonaktif</strong>.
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

                                                            <button type="submit" class="btn btn-success">
                                                                Simpan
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

        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>