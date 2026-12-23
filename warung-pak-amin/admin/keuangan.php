
<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");

function h($nilai)
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES, "UTF-8");
}

function rupiah($nilai)
{
    return "Rp " . number_format((float)$nilai, 0, ",", ".");
}

$pesan_sukses = "";
$pesan_error = "";

/* =========================
   PROSES FORM
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    if ($aksi === "tambah") {
        $jenis = $_POST["jenis"] ?? "";
        $jumlah = isset($_POST["jumlah"]) ? (float)$_POST["jumlah"] : 0;
        $keterangan = trim($_POST["keterangan"] ?? "");
        $tanggal = trim($_POST["tanggal"] ?? "");

        $tanggal_obj = DateTime::createFromFormat("!Y-m-d", $tanggal);
        $tanggal_valid = $tanggal_obj && $tanggal_obj->format("Y-m-d") === $tanggal;

        if (!in_array($jenis, ["pemasukan", "pengeluaran"], true)) {
            $pesan_error = "Jenis transaksi tidak valid.";
        } elseif ($jumlah <= 0) {
            $pesan_error = "Jumlah transaksi harus lebih dari 0.";
        } elseif ($keterangan === "") {
            $pesan_error = "Keterangan wajib diisi.";
        } elseif (!$tanggal_valid) {
            $pesan_error = "Tanggal tidak valid.";
        } else {
            /*
             * Transaksi manual disimpan tanpa id_pesanan.
             * Pemasukan dari pembayaran pesanan tetap dikelola
             * oleh proses pembayaran agar tidak tercatat dua kali.
             */
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO keuangan (jenis, jumlah, keterangan, tanggal)
                 VALUES (?, ?, ?, ?)"
            );

            if (!$stmt) {
                $pesan_error = "Gagal menyiapkan transaksi: " . mysqli_error($koneksi);
            } else {
                mysqli_stmt_bind_param($stmt, "sdss", $jenis, $jumlah, $keterangan, $tanggal);

                if (mysqli_stmt_execute($stmt)) {
                    $pesan_sukses = "Transaksi berhasil ditambahkan.";
                } else {
                    $pesan_error = "Gagal menambahkan transaksi: " . mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);
            }
        }
    } elseif ($aksi === "hapus") {
        $id_keuangan = (int)($_POST["id_keuangan"] ?? 0);

        if ($id_keuangan <= 0) {
            $pesan_error = "ID transaksi tidak valid.";
        } else {
            /*
             * Transaksi yang terkait pesanan tidak dapat dihapus dari
             * halaman ini agar catatan pembayaran tidak menjadi tidak sinkron.
             */
            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM keuangan
                 WHERE id_keuangan = ?
                   AND id_pesanan IS NULL
                 LIMIT 1"
            );

            if (!$stmt) {
                $pesan_error = "Gagal menyiapkan penghapusan: " . mysqli_error($koneksi);
            } else {
                mysqli_stmt_bind_param($stmt, "i", $id_keuangan);

                if (mysqli_stmt_execute($stmt)) {
                    if (mysqli_stmt_affected_rows($stmt) > 0) {
                        $pesan_sukses = "Transaksi manual berhasil dihapus.";
                    } else {
                        $pesan_error = "Transaksi tidak ditemukan atau terkait dengan pesanan.";
                    }
                } else {
                    $pesan_error = "Gagal menghapus transaksi: " . mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}

/* =========================
   FILTER
========================= */
$jenis_filter = trim($_GET["jenis"] ?? "");
$tanggal_mulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggal_akhir = trim($_GET["tanggal_akhir"] ?? "");
$cari = trim($_GET["cari"] ?? "");

if (!in_array($jenis_filter, ["", "pemasukan", "pengeluaran"], true)) {
    $jenis_filter = "";
}

function tanggalFilterValid($tanggal)
{
    if ($tanggal === "") {
        return true;
    }

    $obj = DateTime::createFromFormat("!Y-m-d", $tanggal);
    return $obj && $obj->format("Y-m-d") === $tanggal;
}

if (!tanggalFilterValid($tanggal_mulai)) {
    $tanggal_mulai = "";
    $pesan_error = "Filter tanggal mulai tidak valid.";
}

if (!tanggalFilterValid($tanggal_akhir)) {
    $tanggal_akhir = "";
    $pesan_error = "Filter tanggal akhir tidak valid.";
}

if ($tanggal_mulai !== "" && $tanggal_akhir !== "" && $tanggal_mulai > $tanggal_akhir) {
    $pesan_error = "Tanggal mulai tidak boleh melewati tanggal akhir.";
    $tanggal_mulai = "";
    $tanggal_akhir = "";
}

/* =========================
   BANGUN KONDISI FILTER
========================= */
$where = [];
$params = [];
$types = "";

if ($jenis_filter !== "") {
    $where[] = "jenis = ?";
    $params[] = $jenis_filter;
    $types .= "s";
}

if ($tanggal_mulai !== "") {
    $where[] = "tanggal >= ?";
    $params[] = $tanggal_mulai . " 00:00:00";
    $types .= "s";
}

if ($tanggal_akhir !== "") {
    $where[] = "tanggal < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $tanggal_akhir;
    $types .= "s";
}

if ($cari !== "") {
    $where[] = "keterangan LIKE ?";
    $params[] = "%" . $cari . "%";
    $types .= "s";
}

$where_sql = count($where) ? " WHERE " . implode(" AND ", $where) : "";

/* =========================
   AMBIL TRANSAKSI
========================= */
$sql = "SELECT id_keuangan, id_pesanan, jenis, jumlah, keterangan, tanggal
        FROM keuangan
        $where_sql
        ORDER BY tanggal DESC, id_keuangan DESC";

$stmt = mysqli_prepare($koneksi, $sql);
$transaksi_list = [];

if (!$stmt) {
    $pesan_error = "Gagal menyiapkan daftar transaksi: " . mysqli_error($koneksi);
} else {
    if ($params) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $transaksi_list[] = $row;
        }
    } else {
        $pesan_error = "Gagal mengambil transaksi: " . mysqli_stmt_error($stmt);
    }

    mysqli_stmt_close($stmt);
}

/* =========================
   REKAP SESUAI FILTER
========================= */
$rekap_sql = "
    SELECT
        COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN jumlah ELSE 0 END), 0) AS pemasukan,
        COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN jumlah ELSE 0 END), 0) AS pengeluaran
    FROM keuangan
    $where_sql
";

$stmt_rekap = mysqli_prepare($koneksi, $rekap_sql);
$rekap = ["pemasukan" => 0, "pengeluaran" => 0];

if ($stmt_rekap) {
    if ($params) {
        mysqli_stmt_bind_param($stmt_rekap, $types, ...$params);
    }

    if (mysqli_stmt_execute($stmt_rekap)) {
        $result_rekap = mysqli_stmt_get_result($stmt_rekap);
        $data_rekap = mysqli_fetch_assoc($result_rekap);

        if ($data_rekap) {
            $rekap = $data_rekap;
        }
    }

    mysqli_stmt_close($stmt_rekap);
}

$total_pemasukan = (float)$rekap["pemasukan"];
$total_pengeluaran = (float)$rekap["pengeluaran"];
$saldo = $total_pemasukan - $total_pengeluaran;
$total_transaksi = count($transaksi_list);
$tanggal_default = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keuangan - Admin Warung Pak Amin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f4f7f5; }
        .sidebar { min-height:100vh; background:#198754; }
        .brand { color:white; font-size:20px; font-weight:700; padding:22px 18px; display:block; text-decoration:none; }
        .menu { display:block; color:rgba(255,255,255,.9); padding:11px 18px; text-decoration:none; }
        .menu:hover,.menu.active { color:white; background:rgba(255,255,255,.17); }
        .main { min-height:100vh; }
        .card { border:0; border-radius:16px; }
        .stat-card { border-left:4px solid #198754; }
        .saldo-card { background:#146c43; color:white; }
        .table th,.table td { vertical-align:middle; }
        @media(max-width:991px) { .sidebar { min-height:auto; } }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 px-0 sidebar">
            <a href="dashboard.php" class="brand"> Warung Pak Amin</a>
            <a href="dashboard.php" class="menu">📊 Dashboard</a>
            <a href="produk.php" class="menu">📦 Produk</a>
            <a href="kategori.php" class="menu">🗂️ Kategori</a>
            <a href="stok.php" class="menu">📋 Stok</a>
            <a href="pesanan.php" class="menu">🛍️ Pesanan</a>
            <a href="pembayaran.php" class="menu">💳 Pembayaran</a>
            <a href="pelanggan.php" class="menu">👥 Pelanggan</a>
            <a href="keuangan.php" class="menu active">💰 Keuangan</a>
            <a href="laporan.php" class="menu">📈 Laporan</a>
            <a href="pengaturan.php" class="menu">⚙️ Pengaturan</a>
            <hr class="border-light opacity-25">
            <a href="../logout.php" class="menu text-warning">🚪 Logout</a>
        </aside>

        <main class="col-lg-10 main p-3 p-lg-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
                <div>
                    <h3 class="fw-bold mb-1">Keuangan</h3>
                    <p class="text-muted mb-0">Kelola pemasukan dan pengeluaran Warung Pak Amin.</p>
                </div>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahModal">
                    + Tambah Transaksi
                </button>
            </div>

            <?php if ($pesan_sukses !== ""): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= h($pesan_sukses) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($pesan_error !== ""): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= h($pesan_error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card shadow-sm stat-card p-4">
                        <div class="text-muted">Total Pemasukan</div>
                        <div class="fs-3 fw-bold text-success"><?= rupiah($total_pemasukan) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm stat-card p-4">
                        <div class="text-muted">Total Pengeluaran</div>
                        <div class="fs-3 fw-bold text-danger"><?= rupiah($total_pengeluaran) ?></div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm saldo-card p-4">
                        <div class="small opacity-75">Saldo Bersih</div>
                        <div class="fs-3 fw-bold"><?= rupiah($saldo) ?></div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm p-3 mb-4">
                <form method="get" class="row g-2">
                    <div class="col-lg-3">
                        <input type="text" name="cari" class="form-control" placeholder="Cari keterangan..." value="<?= h($cari) ?>">
                    </div>
                    <div class="col-lg-2">
                        <select name="jenis" class="form-select">
                            <option value="">Semua Jenis</option>
                            <option value="pemasukan" <?= $jenis_filter === "pemasukan" ? "selected" : "" ?>>Pemasukan</option>
                            <option value="pengeluaran" <?= $jenis_filter === "pengeluaran" ? "selected" : "" ?>>Pengeluaran</option>
                        </select>
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label small mb-1">Dari tanggal</label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= h($tanggal_mulai) ?>">
                    </div>
                    <div class="col-lg-2">
                        <label class="form-label small mb-1">Sampai tanggal</label>
                        <input type="date" name="tanggal_akhir" class="form-control" value="<?= h($tanggal_akhir) ?>">
                    </div>
                    <div class="col-lg-3 d-flex gap-2 align-items-end">
                        <button type="submit" class="btn btn-success flex-fill">🔍 Filter</button>
                        <a href="keuangan.php" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Riwayat Transaksi</h5>
                    <span class="text-muted small"><?= $total_transaksi ?> transaksi</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                            <tr>
                                <th class="px-3">Tanggal</th>
                                <th>Jenis</th>
                                <th>Keterangan</th>
                                <th>Jumlah</th>
                                <th>Sumber</th>
                                <th class="text-end px-3">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (!$transaksi_list): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="fs-1">💰</div>
                                        <div class="fw-semibold">Belum ada transaksi</div>
                                        <div class="small text-muted">Coba ubah filter atau tambahkan transaksi.</div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transaksi_list as $transaksi): ?>
                                    <?php $transaksi_otomatis = !empty($transaksi["id_pesanan"]); ?>
                                    <tr>
                                        <td class="px-3"><?= h(date("d/m/Y", strtotime($transaksi["tanggal"]))) ?></td>
                                        <td>
                                            <?php if ($transaksi["jenis"] === "pemasukan"): ?>
                                                <span class="badge bg-success">+ Pemasukan</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">- Pengeluaran</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= h($transaksi["keterangan"]) ?></td>
                                        <td class="fw-bold <?= $transaksi["jenis"] === "pemasukan" ? "text-success" : "text-danger" ?>">
                                            <?= $transaksi["jenis"] === "pemasukan" ? "+" : "-" ?><?= rupiah($transaksi["jumlah"]) ?>
                                        </td>
                                        <td>
                                            <?php if ($transaksi_otomatis): ?>
                                                <span class="badge bg-primary">Pesanan #<?= (int)$transaksi["id_pesanan"] ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Manual</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end px-3">
                                            <?php if (!$transaksi_otomatis): ?>
                                                <form method="post" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus transaksi manual ini?')">
                                                    <input type="hidden" name="aksi" value="hapus">
                                                    <input type="hidden" name="id_keuangan" value="<?= (int)$transaksi["id_keuangan"] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="small text-muted">Otomatis</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0">
                <strong>Catatan:</strong> pemasukan dari pesanan dicatat oleh proses pembayaran. Transaksi yang terhubung dengan pesanan ditandai <strong>Otomatis</strong> dan tidak bisa dihapus dari halaman ini untuk menjaga konsistensi laporan.
            </div>
        </main>
    </div>
</div>

<div class="modal fade" id="tambahModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Transaksi Keuangan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi" value="tambah">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jenis Transaksi</label>
                        <select name="jenis" class="form-select" required>
                            <option value="">-- Pilih Jenis --</option>
                            <option value="pemasukan">Pemasukan</option>
                            <option value="pengeluaran">Pengeluaran</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Jumlah</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" name="jumlah" class="form-control" min="1" step="0.01" placeholder="Contoh: 50000" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= h($tanggal_default) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Contoh: Pembelian alat kebersihan atau biaya listrik" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan Transaksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
