
<?php
session_start();
require_once "../config/koneksi.php";
require_once "../config/notifikasi.php";

if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_set_charset($koneksi, "utf8mb4");

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function rupiah($value)
{
    return "Rp " . number_format((float) $value, 0, ",", ".");
}

function buatNotifikasiPembayaran($koneksi, $id_user, $judul, $pesan)
{
    if (function_exists("buat_notifikasi")) {
        return buat_notifikasi($koneksi, $id_user, $judul, $pesan);
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO notifikasi (id_user, judul, pesan, status)
         VALUES (?, ?, ?, 'belum_dibaca')"
    );

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "iss", $id_user, $judul, $pesan);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}

function hitungPembayaran($koneksi, $status)
{
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total FROM pembayaran WHERE status_pembayaran = ?"
    );

    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "s", $status);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return (int) ($data["total"] ?? 0);
}

function statusBadgePembayaran($status)
{
    switch ($status) {
        case "Lunas":
            return "success";
        case "Menunggu Konfirmasi":
            return "warning text-dark";
        case "Ditolak":
            return "danger";
        default:
            return "secondary";
    }
}

$pesan_sukses = "";
$pesan_error = "";

/*
 * AKSI PEMBAYARAN
 * setujui    = pembayaran transfer/e-wallet
 * tolak      = menolak pembayaran
 * lunasi_cod = pelunasan COD dan pengurangan stok
 */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["aksi_pembayaran"])) {

    $aksi = $_POST["aksi_pembayaran"];
    $id_pembayaran = (int) ($_POST["id_pembayaran"] ?? 0);

    if (
        $id_pembayaran <= 0 ||
        !in_array($aksi, ["setujui", "tolak", "lunasi_cod"], true)
    ) {
        $pesan_error = "Permintaan tidak valid.";

    } else {

        mysqli_begin_transaction($koneksi);

        try {

            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT
                    pb.id_pembayaran,
                    pb.id_pesanan,
                    pb.status_pembayaran,
                    pb.jumlah_bayar,
                    pb.metode_pembayaran,
                    ps.id_user,
                    ps.kode_pesanan,
                    ps.total_harga,
                    ps.status_pesanan,
                    ps.metode_pembayaran AS metode_pesanan
                 FROM pembayaran pb
                 INNER JOIN pesanan ps ON ps.id_pesanan = pb.id_pesanan
                 WHERE pb.id_pembayaran = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception("Gagal mengambil data pembayaran.");
            }

            mysqli_stmt_bind_param($stmt, "i", $id_pembayaran);
            mysqli_stmt_execute($stmt);

            $p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            mysqli_stmt_close($stmt);

            if (!$p) {
                throw new Exception("Data pembayaran tidak ditemukan.");
            }

            $id_pesanan = (int) $p["id_pesanan"];
            $id_user = (int) $p["id_user"];
            $kode = $p["kode_pesanan"];
            $status_bayar = $p["status_pembayaran"];
            $status_pesanan = $p["status_pesanan"];
            $total = (float) $p["total_harga"];
            $jumlah_bayar = (float) $p["jumlah_bayar"];

            $metode = strtoupper(trim(
                $p["metode_pesanan"] ?: $p["metode_pembayaran"]
            ));

            $is_cod = ($metode === "COD");

            /*
             * SETUJUI TRANSFER / E-WALLET
             */

            if ($aksi === "setujui") {

                if ($is_cod) {
                    throw new Exception(
                        "Pembayaran COD harus dilunasi menggunakan tombol Pelunasan COD."
                    );
                }

                if ($status_bayar === "Lunas") {
                    throw new Exception("Pembayaran ini sudah Lunas.");
                }

                if ($status_pesanan !== "Menunggu Pembayaran") {
                    throw new Exception(
                        "Pesanan berstatus " . $status_pesanan .
                        " sehingga tidak dapat diproses ulang."
                    );
                }

                if (!in_array(
                    $status_bayar,
                    ["Pending", "Menunggu Konfirmasi"],
                    true
                )) {
                    throw new Exception("Status pembayaran tidak dapat disetujui.");
                }

                if ($jumlah_bayar < $total) {
                    throw new Exception("Jumlah pembayaran kurang dari total pesanan.");
                }

                $stmt_detail = mysqli_prepare(
                    $koneksi,
                    "SELECT
                        dp.id_produk,
                        dp.jumlah,
                        pr.nama_produk,
                        pr.stok
                     FROM detail_pesanan dp
                     INNER JOIN produk pr ON pr.id_produk = dp.id_produk
                     WHERE dp.id_pesanan = ?
                     FOR UPDATE"
                );

                if (!$stmt_detail) {
                    throw new Exception("Gagal mengambil detail produk.");
                }

                mysqli_stmt_bind_param($stmt_detail, "i", $id_pesanan);
                mysqli_stmt_execute($stmt_detail);

                $rs_detail = mysqli_stmt_get_result($stmt_detail);

                $detail = [];

                while ($item = mysqli_fetch_assoc($rs_detail)) {
                    $detail[] = $item;
                }

                mysqli_stmt_close($stmt_detail);

                if (!$detail) {
                    throw new Exception("Detail produk pesanan tidak ditemukan.");
                }

                foreach ($detail as $item) {
                    if ((int) $item["stok"] < (int) $item["jumlah"]) {
                        throw new Exception(
                            "Stok " . $item["nama_produk"] . " tidak mencukupi."
                        );
                    }
                }

                foreach ($detail as $item) {

                    $id_produk = (int) $item["id_produk"];
                    $jumlah = (int) $item["jumlah"];
                    $keterangan = "Penjualan " . $kode;

                    $stmt_stok = mysqli_prepare(
                        $koneksi,
                        "UPDATE produk
                         SET stok = stok - ?
                         WHERE id_produk = ? AND stok >= ?"
                    );

                    if (!$stmt_stok) {
                        throw new Exception("Gagal menyiapkan perubahan stok.");
                    }

                    mysqli_stmt_bind_param(
                        $stmt_stok,
                        "iii",
                        $jumlah,
                        $id_produk,
                        $jumlah
                    );

                    if (
                        !mysqli_stmt_execute($stmt_stok) ||
                        mysqli_stmt_affected_rows($stmt_stok) !== 1
                    ) {
                        mysqli_stmt_close($stmt_stok);
                        throw new Exception("Gagal memperbarui stok.");
                    }

                    mysqli_stmt_close($stmt_stok);

                    $stmt_riwayat = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO stok
                         (id_produk, jenis, jumlah, keterangan)
                         VALUES (?, 'keluar', ?, ?)"
                    );

                    if (!$stmt_riwayat) {
                        throw new Exception("Gagal menyiapkan riwayat stok.");
                    }

                    mysqli_stmt_bind_param(
                        $stmt_riwayat,
                        "iis",
                        $id_produk,
                        $jumlah,
                        $keterangan
                    );

                    if (!mysqli_stmt_execute($stmt_riwayat)) {
                        mysqli_stmt_close($stmt_riwayat);
                        throw new Exception("Gagal mencatat riwayat stok.");
                    }

                    mysqli_stmt_close($stmt_riwayat);
                }

                $stmt_update_bayar = mysqli_prepare(
                    $koneksi,
                    "UPDATE pembayaran
                     SET status_pembayaran = 'Lunas',
                         tanggal_bayar = NOW()
                     WHERE id_pembayaran = ?"
                );

                if (!$stmt_update_bayar) {
                    throw new Exception("Gagal menyiapkan status pembayaran.");
                }

                mysqli_stmt_bind_param(
                    $stmt_update_bayar,
                    "i",
                    $id_pembayaran
                );

                if (!mysqli_stmt_execute($stmt_update_bayar)) {
                    mysqli_stmt_close($stmt_update_bayar);
                    throw new Exception("Gagal memperbarui pembayaran.");
                }

                mysqli_stmt_close($stmt_update_bayar);

                $stmt_update_pesanan = mysqli_prepare(
                    $koneksi,
                    "UPDATE pesanan
                     SET status_pesanan = 'Diproses'
                     WHERE id_pesanan = ?"
                );

                if (!$stmt_update_pesanan) {
                    throw new Exception("Gagal menyiapkan status pesanan.");
                }

                mysqli_stmt_bind_param(
                    $stmt_update_pesanan,
                    "i",
                    $id_pesanan
                );

                if (!mysqli_stmt_execute($stmt_update_pesanan)) {
                    mysqli_stmt_close($stmt_update_pesanan);
                    throw new Exception("Gagal memperbarui status pesanan.");
                }

                mysqli_stmt_close($stmt_update_pesanan);

                $stmt_cek = mysqli_prepare(
                    $koneksi,
                    "SELECT id_keuangan
                     FROM keuangan
                     WHERE id_pesanan = ?
                     AND jenis = 'pemasukan'
                     LIMIT 1 FOR UPDATE"
                );

                if (!$stmt_cek) {
                    throw new Exception("Gagal memeriksa catatan keuangan.");
                }

                mysqli_stmt_bind_param($stmt_cek, "i", $id_pesanan);
                mysqli_stmt_execute($stmt_cek);

                $keuangan_ada = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt_cek)
                );

                mysqli_stmt_close($stmt_cek);

                if (!$keuangan_ada) {

                    $keterangan = "Pembayaran pesanan " . $kode;

                    $stmt_keuangan = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO keuangan
                         (id_pesanan, jenis, jumlah, keterangan, tanggal)
                         VALUES (?, 'pemasukan', ?, ?, NOW())"
                    );

                    if (!$stmt_keuangan) {
                        throw new Exception("Gagal menyiapkan catatan pemasukan.");
                    }

                    mysqli_stmt_bind_param(
                        $stmt_keuangan,
                        "ids",
                        $id_pesanan,
                        $total,
                        $keterangan
                    );

                    if (!mysqli_stmt_execute($stmt_keuangan)) {
                        mysqli_stmt_close($stmt_keuangan);
                        throw new Exception("Gagal mencatat pemasukan.");
                    }

                    mysqli_stmt_close($stmt_keuangan);
                }

                if (!buatNotifikasiPembayaran(
                    $koneksi,
                    $id_user,
                    "Pembayaran Berhasil",
                    "Pembayaran untuk pesanan " . $kode .
                    " telah disetujui. Pesanan kamu sedang diproses."
                )) {
                    throw new Exception("Gagal membuat notifikasi.");
                }

                mysqli_commit($koneksi);

                $pesan_sukses =
                    "Pembayaran berhasil disetujui. Stok dan pemasukan sudah diperbarui.";
            }

            /*
             * TOLAK PEMBAYARAN
             */

            elseif ($aksi === "tolak") {

                if ($status_bayar === "Lunas") {
                    throw new Exception("Pembayaran yang sudah Lunas tidak dapat ditolak.");
                }

                if ($is_cod) {
                    throw new Exception(
                        "Pembayaran COD tidak menggunakan proses penolakan bukti transfer."
                    );
                }

                if ($status_pesanan !== "Menunggu Pembayaran") {
                    throw new Exception(
                        "Pesanan berstatus " . $status_pesanan .
                        " sehingga pembayaran tidak dapat ditolak dari halaman ini."
                    );
                }

                if (!in_array(
                    $status_bayar,
                    ["Pending", "Menunggu Konfirmasi"],
                    true
                )) {
                    throw new Exception("Status pembayaran tidak dapat ditolak.");
                }

                $stmt_tolak = mysqli_prepare(
                    $koneksi,
                    "UPDATE pembayaran
                     SET status_pembayaran = 'Ditolak'
                     WHERE id_pembayaran = ?"
                );

                if (!$stmt_tolak) {
                    throw new Exception("Gagal menyiapkan penolakan pembayaran.");
                }

                mysqli_stmt_bind_param(
                    $stmt_tolak,
                    "i",
                    $id_pembayaran
                );

                if (!mysqli_stmt_execute($stmt_tolak)) {
                    mysqli_stmt_close($stmt_tolak);
                    throw new Exception("Gagal menolak pembayaran.");
                }

                mysqli_stmt_close($stmt_tolak);

                if (!buatNotifikasiPembayaran(
                    $koneksi,
                    $id_user,
                    "Pembayaran Ditolak",
                    "Pembayaran untuk pesanan " . $kode .
                    " belum dapat disetujui. Silakan periksa bukti dan unggah ulang."
                )) {
                    throw new Exception("Gagal membuat notifikasi penolakan.");
                }

                mysqli_commit($koneksi);

                $pesan_sukses =
                    "Pembayaran ditolak dan notifikasi dikirim ke member.";
            }

            /*
             * PELUNASAN COD
             */

            elseif ($aksi === "lunasi_cod") {

                if (!$is_cod) {
                    throw new Exception(
                        "Aksi pelunasan COD hanya untuk pesanan COD."
                    );
                }

                if ($status_bayar === "Lunas") {
                    throw new Exception(
                        "Pembayaran COD ini sudah Lunas."
                    );
                }

                if ($status_bayar !== "Pending") {
                    throw new Exception(
                        "Status pembayaran COD harus Pending untuk dicatat lunas."
                    );
                }

                if ($jumlah_bayar < $total) {
                    throw new Exception(
                        "Jumlah bayar COD kurang dari total pesanan."
                    );
                }

                $stmt_detail = mysqli_prepare(
                    $koneksi,
                    "SELECT
                        dp.id_produk,
                        dp.jumlah,
                        pr.nama_produk,
                        pr.stok
                     FROM detail_pesanan dp
                     INNER JOIN produk pr ON pr.id_produk = dp.id_produk
                     WHERE dp.id_pesanan = ?
                     FOR UPDATE"
                );

                if (!$stmt_detail) {
                    throw new Exception(
                        "Gagal mengambil detail produk COD."
                    );
                }

                mysqli_stmt_bind_param(
                    $stmt_detail,
                    "i",
                    $id_pesanan
                );

                mysqli_stmt_execute($stmt_detail);

                $rs_detail = mysqli_stmt_get_result($stmt_detail);

                $detail_cod = [];

                while ($item = mysqli_fetch_assoc($rs_detail)) {
                    $detail_cod[] = $item;
                }

                mysqli_stmt_close($stmt_detail);

                if (empty($detail_cod)) {
                    throw new Exception(
                        "Detail produk pesanan COD tidak ditemukan."
                    );
                }

                foreach ($detail_cod as $item) {

                    if ((int) $item["jumlah"] <= 0) {
                        throw new Exception(
                            "Jumlah produk pada pesanan tidak valid."
                        );
                    }

                    if ((int) $item["stok"] < (int) $item["jumlah"]) {
                        throw new Exception(
                            "Stok " . $item["nama_produk"] .
                            " tidak mencukupi. Stok tersedia: " .
                            (int) $item["stok"] .
                            ", dibutuhkan: " .
                            (int) $item["jumlah"] . "."
                        );
                    }
                }

                foreach ($detail_cod as $item) {

                    $id_produk = (int) $item["id_produk"];
                    $jumlah = (int) $item["jumlah"];

                    $keterangan_stok =
                        "Penjualan COD " . $kode;

                    $stmt_potong = mysqli_prepare(
                        $koneksi,
                        "UPDATE produk
                         SET stok = stok - ?
                         WHERE id_produk = ?
                         AND stok >= ?"
                    );

                    if (!$stmt_potong) {
                        throw new Exception(
                            "Gagal menyiapkan pengurangan stok COD."
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmt_potong,
                        "iii",
                        $jumlah,
                        $id_produk,
                        $jumlah
                    );

                    $ok_potong = mysqli_stmt_execute($stmt_potong);

                    $affected = mysqli_stmt_affected_rows(
                        $stmt_potong
                    );

                    mysqli_stmt_close($stmt_potong);

                    if (!$ok_potong || $affected !== 1) {
                        throw new Exception(
                            "Gagal mengurangi stok produk COD."
                        );
                    }

                    $stmt_riwayat = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO stok
                         (id_produk, jenis, jumlah, keterangan)
                         VALUES (?, 'keluar', ?, ?)"
                    );

                    if (!$stmt_riwayat) {
                        throw new Exception(
                            "Gagal menyiapkan riwayat stok COD."
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmt_riwayat,
                        "iis",
                        $id_produk,
                        $jumlah,
                        $keterangan_stok
                    );

                    if (!mysqli_stmt_execute($stmt_riwayat)) {
                        mysqli_stmt_close($stmt_riwayat);
                        throw new Exception(
                            "Gagal mencatat riwayat stok COD."
                        );
                    }

                    mysqli_stmt_close($stmt_riwayat);
                }

                $stmt_lunas = mysqli_prepare(
                    $koneksi,
                    "UPDATE pembayaran
                     SET status_pembayaran = 'Lunas',
                         tanggal_bayar = NOW()
                     WHERE id_pembayaran = ?
                     AND status_pembayaran = 'Pending'"
                );

                if (!$stmt_lunas) {
                    throw new Exception(
                        "Gagal menyiapkan pelunasan COD."
                    );
                }

                mysqli_stmt_bind_param(
                    $stmt_lunas,
                    "i",
                    $id_pembayaran
                );

                $ok_lunas = mysqli_stmt_execute($stmt_lunas);

                $affected_lunas = mysqli_stmt_affected_rows(
                    $stmt_lunas
                );

                mysqli_stmt_close($stmt_lunas);

                if (!$ok_lunas || $affected_lunas !== 1) {
                    throw new Exception(
                        "Pelunasan COD gagal atau sudah diproses."
                    );
                }

                $stmt_cek_keuangan = mysqli_prepare(
                    $koneksi,
                    "SELECT id_keuangan
                     FROM keuangan
                     WHERE id_pesanan = ?
                     AND jenis = 'pemasukan'
                     LIMIT 1 FOR UPDATE"
                );

                if (!$stmt_cek_keuangan) {
                    throw new Exception(
                        "Gagal memeriksa catatan keuangan."
                    );
                }

                mysqli_stmt_bind_param(
                    $stmt_cek_keuangan,
                    "i",
                    $id_pesanan
                );

                mysqli_stmt_execute($stmt_cek_keuangan);

                $keuangan_ada = mysqli_fetch_assoc(
                    mysqli_stmt_get_result($stmt_cek_keuangan)
                );

                mysqli_stmt_close($stmt_cek_keuangan);

                if (!$keuangan_ada) {

                    $keterangan_keuangan =
                        "Pelunasan COD pesanan " . $kode;

                    $stmt_keuangan = mysqli_prepare(
                        $koneksi,
                        "INSERT INTO keuangan
                         (id_pesanan, jenis, jumlah, keterangan, tanggal)
                         VALUES (?, 'pemasukan', ?, ?, NOW())"
                    );

                    if (!$stmt_keuangan) {
                        throw new Exception(
                            "Gagal menyiapkan catatan pemasukan COD."
                        );
                    }

                    mysqli_stmt_bind_param(
                        $stmt_keuangan,
                        "ids",
                        $id_pesanan,
                        $total,
                        $keterangan_keuangan
                    );

                    if (!mysqli_stmt_execute($stmt_keuangan)) {
                        mysqli_stmt_close($stmt_keuangan);
                        throw new Exception(
                            "Gagal mencatat pemasukan COD."
                        );
                    }

                    mysqli_stmt_close($stmt_keuangan);
                }

                if (!buatNotifikasiPembayaran(
                    $koneksi,
                    $id_user,
                    "Pembayaran COD Diterima",
                    "Pembayaran COD untuk pesanan " . $kode .
                    " telah diterima. Stok produk telah diperbarui. Terima kasih telah berbelanja di Warung Pak Amin."
                )) {
                    throw new Exception(
                        "Gagal membuat notifikasi pelunasan COD."
                    );
                }

                mysqli_commit($koneksi);

                $pesan_sukses =
                    "Pelunasan COD berhasil. Stok produk dan riwayat stok sudah diperbarui, serta pemasukan dicatat satu kali.";
            }
        } catch (Throwable $e) {

            mysqli_rollback($koneksi);

            $pesan_error = $e->getMessage();
        }
    }
}

/* HITUNG STATISTIK PEMBAYARAN */

$total_menunggu = hitungPembayaran(
    $koneksi,
    "Menunggu Konfirmasi"
);

$total_pending = hitungPembayaran(
    $koneksi,
    "Pending"
);

$total_lunas = hitungPembayaran(
    $koneksi,
    "Lunas"
);

/* AMBIL DAFTAR PEMBAYARAN */

$sql = "
    SELECT
        pb.id_pembayaran,
        pb.id_pesanan,
        pb.metode_pembayaran,
        pb.jumlah_bayar,
        pb.bukti_pembayaran,
        pb.tanggal_bayar,
        pb.status_pembayaran,
        ps.kode_pesanan,
        ps.total_harga,
        ps.status_pesanan,
        ps.metode_pembayaran AS metode_pesanan,
        u.nama AS nama_member,
        u.email
    FROM pembayaran pb
    INNER JOIN pesanan ps
        ON ps.id_pesanan = pb.id_pesanan
    INNER JOIN users u
        ON u.id_user = ps.id_user
    ORDER BY
        CASE
            WHEN pb.status_pembayaran = 'Menunggu Konfirmasi' THEN 1
            WHEN pb.status_pembayaran = 'Pending' THEN 2
            WHEN pb.status_pembayaran = 'Ditolak' THEN 3
            ELSE 4
        END,
        pb.id_pembayaran DESC
";

$result_pembayaran = mysqli_query($koneksi, $sql);

if (!$result_pembayaran && $pesan_error === "") {
    $pesan_error =
        "Gagal mengambil daftar pembayaran: " . mysqli_error($koneksi);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kelola Pembayaran - Warung Pak Amin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>
        body {
            background: #f4f7f5;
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
            padding: 24px;
        }

        .card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(0,0,0,.05);
        }

        .table th {
            background: #d1e7dd;
            white-space: nowrap;
        }

        .bukti-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fff;
        }

        .status-badge {
            white-space: nowrap;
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

        .form-control:focus,
        .form-select:focus {
            border-color: #198754;
            box-shadow: 0 0 0 .2rem rgba(25,135,84,.15);
        }

        @media (max-width: 991px) {
            .sidebar {
                min-height: auto;
            }

            .main {
                padding: 16px;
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

            <a href="pesanan.php" class="menu">
                🛍️ Pesanan
            </a>

            <a href="pembayaran.php" class="menu active">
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
        <main class="col-lg-10 main">

            <div class="container-fluid px-0 py-2">

                <div class="mb-4">
                    <h2 class="fw-bold">Kelola Pembayaran</h2>

                    <p class="text-muted mb-0">
                        Periksa bukti pembayaran, setujui pembayaran, atau catat pelunasan COD.
                    </p>
                </div>

                <!-- ALERT SUKSES -->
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

                <!-- ALERT ERROR -->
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

                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="text-muted">
                                Menunggu Konfirmasi
                            </div>

                            <h3 class="fw-bold text-warning mb-0">
                                <?= $total_menunggu ?>
                            </h3>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="text-muted">
                                Pembayaran Pending (termasuk COD)
                            </div>

                            <h3 class="fw-bold text-secondary mb-0">
                                <?= $total_pending ?>
                            </h3>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card p-3">
                            <div class="text-muted">
                                Pembayaran Lunas
                            </div>

                            <h3 class="fw-bold text-success mb-0">
                                <?= $total_lunas ?>
                            </h3>
                        </div>
                    </div>

                </div>

                <!-- DAFTAR PEMBAYARAN -->
                <div class="card p-3">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <h5 class="fw-bold mb-0">
                            Daftar Pembayaran
                        </h5>

                        <span class="text-muted small">
                            <?= $result_pembayaran ? mysqli_num_rows($result_pembayaran) : 0 ?>
                            data
                        </span>

                    </div>

                    <div class="table-responsive">

                        <table class="table table-bordered table-striped align-middle">

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Pesanan</th>
                                    <th>Member</th>
                                    <th>Metode</th>
                                    <th>Total Pesanan</th>
                                    <th>Jumlah Bayar</th>
                                    <th>Bukti</th>
                                    <th>Tanggal Bayar</th>
                                    <th>Status Pembayaran</th>
                                    <th>Status Pesanan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>

                            <?php if ($result_pembayaran && mysqli_num_rows($result_pembayaran) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($row = mysqli_fetch_assoc($result_pembayaran)): ?>

                                    <?php

                                    $status = $row["status_pembayaran"];

                                    $status_pesanan = $row["status_pesanan"];

                                    $metode = strtoupper(trim(
                                        $row["metode_pesanan"] ?: $row["metode_pembayaran"]
                                    ));

                                    $is_cod = ($metode === "COD");

                                    $boleh_proses = (
                                        !$is_cod &&
                                        $status_pesanan === "Menunggu Pembayaran" &&
                                        in_array(
                                            $status,
                                            ["Pending", "Menunggu Konfirmasi"],
                                            true
                                        )
                                    );

                                    $boleh_lunasi_cod = (
                                        $is_cod &&
                                        $status === "Pending"
                                    );

                                    $file_bukti = basename(
                                        (string) ($row["bukti_pembayaran"] ?? "")
                                    );

                                    $url_bukti =
                                        "../assets/uploads/pembayaran/" .
                                        rawurlencode($file_bukti);

                                    ?>

                                    <tr>

                                        <td>
                                            <?= $no++ ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= h($row["kode_pesanan"]) ?>
                                            </strong>

                                            <br>

                                            <small class="text-muted">
                                                ID: <?= (int) $row["id_pesanan"] ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= h($row["nama_member"]) ?>

                                            <br>

                                            <small class="text-muted">
                                                <?= h($row["email"]) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <?= h($metode) ?>
                                        </td>

                                        <td>
                                            <?= rupiah($row["total_harga"]) ?>
                                        </td>

                                        <td>
                                            <?= rupiah($row["jumlah_bayar"]) ?>
                                        </td>

                                        <td>

                                            <?php if ($file_bukti !== ""): ?>

                                                <a
                                                    href="<?= h($url_bukti) ?>"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <img
                                                        src="<?= h($url_bukti) ?>"
                                                        alt="Bukti pembayaran"
                                                        class="bukti-img"
                                                    >
                                                </a>

                                            <?php else: ?>

                                                <span class="text-muted small">
                                                    Tidak ada bukti
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?= !empty($row["tanggal_bayar"])
                                                ? h($row["tanggal_bayar"])
                                                : "-" ?>
                                        </td>

                                        <td>
                                            <span class="badge bg-<?= h(
                                                statusBadgePembayaran($status)
                                            ) ?> status-badge">
                                                <?= h($status) ?>
                                            </span>
                                        </td>

                                        <td>
                                            <?= h($status_pesanan) ?>
                                        </td>

                                        <td style="min-width:150px">

                                            <?php if ($boleh_proses): ?>

                                                <div class="d-grid gap-2">

                                                    <form
                                                        method="post"
                                                        onsubmit="return confirm('Setujui pembayaran ini? Stok akan dikurangi dan pemasukan dicatat.');"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="id_pembayaran"
                                                            value="<?= (int) $row["id_pembayaran"] ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="aksi_pembayaran"
                                                            value="setujui"
                                                            class="btn btn-success btn-sm w-100"
                                                        >
                                                            Setujui
                                                        </button>

                                                    </form>

                                                    <form
                                                        method="post"
                                                        onsubmit="return confirm('Tolak pembayaran ini?');"
                                                    >

                                                        <input
                                                            type="hidden"
                                                            name="id_pembayaran"
                                                            value="<?= (int) $row["id_pembayaran"] ?>"
                                                        >

                                                        <button
                                                            type="submit"
                                                            name="aksi_pembayaran"
                                                            value="tolak"
                                                            class="btn btn-outline-danger btn-sm w-100"
                                                        >
                                                            Tolak
                                                        </button>

                                                    </form>

                                                </div>

                                            <?php elseif ($boleh_lunasi_cod): ?>

                                                <form
                                                    method="post"
                                                    onsubmit="return confirm('Pastikan uang COD benar-benar sudah diterima. Pelunasan ini akan mengurangi stok produk. Lanjutkan?');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="id_pembayaran"
                                                        value="<?= (int) $row["id_pembayaran"] ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="aksi_pembayaran"
                                                        value="lunasi_cod"
                                                        class="btn btn-primary btn-sm w-100"
                                                    >
                                                        Tandai COD Lunas
                                                    </button>

                                                </form>

                                            <?php elseif ($status === "Lunas"): ?>

                                                <span class="text-success small">
                                                    Sudah lunas
                                                </span>

                                            <?php elseif ($is_cod && $status === "Pending"): ?>

                                                <span class="text-warning small">
                                                    Periksa pelunasan COD
                                                </span>

                                            <?php elseif ($status_pesanan !== "Menunggu Pembayaran"): ?>

                                                <span class="text-muted small">
                                                    Tidak ada aksi untuk status ini
                                                </span>

                                            <?php else: ?>

                                                <span class="text-muted small">
                                                    Tidak ada aksi
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="11" class="text-center py-4">
                                        Belum ada data pembayaran.
                                    </td>
                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>
                </div>

                <!-- CATATAN -->
                <div class="alert alert-info mt-4">

                    <strong>Catatan:</strong>

                    Tombol <strong>Tandai COD Lunas</strong> hanya digunakan setelah uang COD
                    benar-benar diterima.

                    Sistem akan mengurangi stok, mencatat riwayat stok keluar, dan mencatat
                    pemasukan satu kali untuk pesanan tersebut.

                </div>

            </div>

        </main>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
