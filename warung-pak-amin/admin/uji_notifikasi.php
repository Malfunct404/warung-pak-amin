
<?php
session_start();

require_once "../config/koneksi.php";
require_once "../config/notifikasi.php";

/* Proteksi admin */
if (
    !isset($_SESSION["login"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

/* Token keamanan form */
if (empty($_SESSION["csrf_uji_notifikasi"])) {
    $_SESSION["csrf_uji_notifikasi"] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenis_pesan = "success";
$id_member_terpilih = 0;

/* Proses kirim notifikasi uji */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $id_member_terpilih = (int) ($_POST["id_user"] ?? 0);

    if (
        !is_string($token) ||
        !hash_equals($_SESSION["csrf_uji_notifikasi"], $token)
    ) {
        $pesan = "Token keamanan tidak valid. Muat ulang halaman.";
        $jenis_pesan = "danger";
    } elseif ($id_member_terpilih <= 0) {
        $pesan = "Pilih akun member terlebih dahulu.";
        $jenis_pesan = "danger";
    } else {
        /* Pastikan akun tujuan benar-benar member */
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_user, nama, username
             FROM users
             WHERE id_user = ? AND role = 'member'
             LIMIT 1"
        );

        if (!$stmt) {
            $pesan = "Gagal menyiapkan pemeriksaan akun member.";
            $jenis_pesan = "danger";
        } else {
            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $id_member_terpilih
            );

            mysqli_stmt_execute($stmt);
            $hasil_member = mysqli_stmt_get_result($stmt);
            $member = mysqli_fetch_assoc($hasil_member);
            mysqli_stmt_close($stmt);

            if (!$member) {
                $pesan = "Akun member tidak ditemukan.";
                $jenis_pesan = "danger";
            } else {
                $judul = "Notifikasi Uji Sistem";
                $isi =
                    "Ini adalah notifikasi uji dari admin Warung Pak Amin. " .
                    "Jika pesan ini muncul di halaman notifikasi akun kamu, " .
                    "penyimpanan notifikasi berhasil.";

                if (
                    buat_notifikasi(
                        $koneksi,
                        $id_member_terpilih,
                        $judul,
                        $isi
                    )
                ) {
                    $pesan =
                        "Berhasil mengirim notifikasi uji ke akun " .
                        $member["nama"] .
                        " (@" . $member["username"] . "). " .
                        "Silakan login sebagai member untuk memeriksanya.";
                    $jenis_pesan = "success";
                } else {
                    $pesan =
                        "Notifikasi gagal disimpan. Periksa tabel notifikasi " .
                        "dan file config/notifikasi.php.";
                    $jenis_pesan = "danger";
                }
            }
        }
    }
}

/* Ambil daftar member */
$daftar_member = mysqli_query(
    $koneksi,
    "SELECT id_user, nama, username
     FROM users
     WHERE role = 'member'
     ORDER BY nama ASC"
);

if (!$daftar_member) {
    die("Gagal mengambil daftar member. Periksa struktur tabel users.");
}

/* Ambil notifikasi terbaru */
$daftar_notifikasi = mysqli_query(
    $koneksi,
    "SELECT
        n.id_notifikasi,
        n.id_user,
        n.judul,
        n.pesan,
        n.status,
        n.created_at,
        u.nama,
        u.username
     FROM notifikasi n
     LEFT JOIN users u ON u.id_user = n.id_user
     ORDER BY n.id_notifikasi DESC
     LIMIT 20"
);

if (!$daftar_notifikasi) {
    die("Gagal mengambil data notifikasi.");
}

/* Statistik */
$statistik = mysqli_query(
    $koneksi,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'belum_dibaca') AS belum_dibaca,
        SUM(status = 'sudah_dibaca') AS sudah_dibaca
     FROM notifikasi"
);

$data_statistik = mysqli_fetch_assoc($statistik);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Uji Notifikasi - Warung Pak Amin</title>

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

        .panel {
            border: none;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0, 0, 0, .05);
        }

        .angka {
            font-size: 1.7rem;
            font-weight: 700;
        }

        .table td,
        .table th {
            vertical-align: middle;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            Warung Pak Amin
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navAdmin"
            aria-controls="navAdmin"
            aria-expanded="false"
            aria-label="Buka navigasi"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navAdmin">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pesanan.php">Pesanan</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="pembayaran.php">Pembayaran</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="uji_notifikasi.php">
                        Uji Notifikasi
                    </a>
                </li>
            </ul>

            <a href="../logout.php" class="btn btn-outline-light btn-sm">
                Logout
            </a>
        </div>
    </div>
</nav>

<div class="container-fluid py-4 px-3 px-lg-4">
    <div class="mb-4">
        <h2 class="fw-bold">Uji Notifikasi</h2>
        <p class="text-muted mb-0">
            Uji penyimpanan notifikasi dan periksa notifikasi terbaru.
        </p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-<?= htmlspecialchars($jenis_pesan) ?> alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Tutup"
            ></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card panel">
                <div class="card-body">
                    <div class="text-muted">Total Notifikasi</div>
                    <div class="angka">
                        <?= (int) ($data_statistik["total"] ?? 0) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card panel">
                <div class="card-body">
                    <div class="text-muted">Belum Dibaca</div>
                    <div class="angka text-warning">
                        <?= (int) ($data_statistik["belum_dibaca"] ?? 0) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card panel">
                <div class="card-body">
                    <div class="text-muted">Sudah Dibaca</div>
                    <div class="angka text-success">
                        <?= (int) ($data_statistik["sudah_dibaca"] ?? 0) ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card panel mb-4">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3">Kirim Notifikasi Uji</h5>

            <p class="text-muted">
                Pilih akun member untuk menerima satu notifikasi percobaan.
                Notifikasi ini tidak mengubah data pesanan.
            </p>

            <form method="post">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_uji_notifikasi"]) ?>"
                >

                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="id_user" class="form-label">
                            Akun Member
                        </label>

                        <select
                            name="id_user"
                            id="id_user"
                            class="form-select"
                            required
                        >
                            <option value="">-- Pilih member --</option>

                            <?php while ($member = mysqli_fetch_assoc($daftar_member)): ?>
                                <option
                                    value="<?= (int) $member["id_user"] ?>"
                                    <?= $id_member_terpilih === (int) $member["id_user"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($member["nama"]) ?>
                                    (@<?= htmlspecialchars($member["username"]) ?>)
                                    — ID <?= (int) $member["id_user"] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <button type="submit" class="btn btn-success w-100">
                            Kirim Notifikasi Uji
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card panel">
        <div class="card-body">
            <h5 class="fw-bold mb-3">20 Notifikasi Terbaru</h5>

            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead class="table-success">
                    <tr>
                        <th>ID</th>
                        <th>Member</th>
                        <th>Judul dan Pesan</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                    </thead>

                    <tbody>
                    <?php if (mysqli_num_rows($daftar_notifikasi) === 0): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                Belum ada notifikasi.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php while ($n = mysqli_fetch_assoc($daftar_notifikasi)): ?>
                            <tr>
                                <td><?= (int) $n["id_notifikasi"] ?></td>

                                <td>
                                    <?= htmlspecialchars($n["nama"] ?? "Akun tidak ditemukan") ?>
                                    <?php if (!empty($n["username"])): ?>
                                        <div class="small text-muted">
                                            @<?= htmlspecialchars($n["username"]) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="small text-muted">
                                        ID: <?= (int) $n["id_user"] ?>
                                    </div>
                                </td>

                                <td>
                                    <strong><?= htmlspecialchars($n["judul"]) ?></strong>
                                    <div class="small text-muted">
                                        <?= nl2br(htmlspecialchars($n["pesan"])) ?>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($n["status"] === "belum_dibaca"): ?>
                                        <span class="badge bg-warning text-dark">
                                            Belum Dibaca
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success">
                                            Sudah Dibaca
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-nowrap">
                                    <?= htmlspecialchars($n["created_at"]) ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="alert alert-info mt-4">
        <strong>Catatan:</strong> Halaman ini menguji penyimpanan notifikasi.
        Untuk menguji seluruh alur, tetap lakukan checkout, kirim bukti pembayaran,
        lalu proses pembayaran dan status pesanan melalui halaman masing-masing.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
