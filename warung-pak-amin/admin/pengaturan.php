<?php

session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$pesan_sukses = "";
$pesan_error = "";

/* =========================================================
   AMBIL PENGATURAN
========================================================= */

$query = mysqli_query(
    $koneksi,
    "SELECT * FROM pengaturan
     ORDER BY id_pengaturan ASC
     LIMIT 1"
);

$pengaturan = mysqli_fetch_assoc($query);

/*
|--------------------------------------------------------------------------
| Jika belum ada data
|--------------------------------------------------------------------------
*/

if (!$pengaturan) {

    mysqli_query(
        $koneksi,
        "INSERT INTO pengaturan
        (
            nama_toko,
            nama_pemilik,
            no_hp,
            email
        )
        VALUES
        (
            'Warung Pak Amin',
            'Pak Amin',
            '',
            ''
        )"
    );

    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM pengaturan
         ORDER BY id_pengaturan ASC
         LIMIT 1"
    );

    $pengaturan = mysqli_fetch_assoc($query);
}

/* =========================================================
   SIMPAN PENGATURAN
========================================================= */

if (isset($_POST["simpan"])) {

    $id_pengaturan = (int) $_POST["id_pengaturan"];

    $nama_toko = trim($_POST["nama_toko"]);
    $nama_pemilik = trim($_POST["nama_pemilik"]);
    $no_hp = trim($_POST["no_hp"]);
    $email = trim($_POST["email"]);
    $alamat = trim($_POST["alamat"]);
    $deskripsi = trim($_POST["deskripsi"]);
    $bank = trim($_POST["bank"]);
    $no_rekening = trim($_POST["no_rekening"]);
    $nama_rekening = trim($_POST["nama_rekening"]);
    $ewallet = trim($_POST["ewallet"]);
    $no_ewallet = trim($_POST["no_ewallet"]);

    /* -------------------------
       VALIDASI
    ------------------------- */

    if ($nama_toko === "") {

        $pesan_error = "Nama toko wajib diisi.";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan_error = "Format email tidak valid.";
    }

    /* -------------------------
       UPDATE
    ------------------------- */

    if ($pesan_error === "") {

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE pengaturan SET
                nama_toko = ?,
                nama_pemilik = ?,
                no_hp = ?,
                email = ?,
                alamat = ?,
                deskripsi = ?,
                bank = ?,
                no_rekening = ?,
                nama_rekening = ?,
                ewallet = ?,
                no_ewallet = ?
             WHERE id_pengaturan = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssssssssssi",
            $nama_toko,
            $nama_pemilik,
            $no_hp,
            $email,
            $alamat,
            $deskripsi,
            $bank,
            $no_rekening,
            $nama_rekening,
            $ewallet,
            $no_ewallet,
            $id_pengaturan
        );

        if (mysqli_stmt_execute($stmt)) {

            $pesan_sukses =
                "Pengaturan berhasil disimpan.";

            // Refresh data
            $query = mysqli_query(
                $koneksi,
                "SELECT * FROM pengaturan
                 WHERE id_pengaturan = $id_pengaturan
                 LIMIT 1"
            );

            $pengaturan =
                mysqli_fetch_assoc($query);

        } else {

            $pesan_error =
                "Pengaturan gagal disimpan: " .
                mysqli_error($koneksi);
        }

        mysqli_stmt_close($stmt);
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

    <title>
        Pengaturan | Admin Warung Pak Amin
    </title>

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

        .brand {
            color: white;
            font-size: 21px;
            font-weight: 700;
            padding: 22px 18px;
            border-bottom: 1px solid rgba(255,255,255,.2);
        }

        .sidebar a {
            color: rgba(255,255,255,.9);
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
            padding: 25px;
        }

        .card {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.06);
        }

        .section-title {
            font-weight: 700;
            font-size: 18px;
        }

    </style>

</head>

<body>

<div class="container-fluid">

    <div class="row">

        <!-- SIDEBAR -->

        <div class="col-lg-2 col-md-3 p-0 sidebar">

            <div class="brand">
                 Warung Pak Amin
            </div>

            <div class="py-3">

                <a href="dashboard.php">
                    🏠 Dashboard
                </a>

                <a href="produk.php">
                    📦 Produk
                </a>

                <a href="kategori.php">
                    🗂️ Kategori
                </a>

                <a href="stok.php">
                    📊 Stok
                </a>

                <a href="pesanan.php">
                    🧾 Pesanan
                </a>

                <a href="pembayaran.php">
                    💳 Pembayaran
                </a>

                <a href="pelanggan.php">
                    👥 Pelanggan
                </a>

                <a href="keuangan.php">
                    💰 Keuangan
                </a>

                <a href="laporan.php">
                    📈 Laporan
                </a>

                <a
                    href="pengaturan.php"
                    class="active"
                >
                    ⚙️ Pengaturan
                </a>

                <hr class="text-white opacity-25">

                <a href="../logout.php">
                    🚪 Logout
                </a>

            </div>

        </div>


        <!-- CONTENT -->

        <div class="col-lg-10 col-md-9 main-content">

            <div class="mb-4">

                <h3 class="fw-bold mb-1">
                    Pengaturan Toko
                </h3>

                <p class="text-muted mb-0">
                    Atur informasi Warung Pak Amin.
                </p>

            </div>


            <!-- PESAN SUKSES -->

            <?php if ($pesan_sukses !== ""): ?>

                <div class="alert alert-success alert-dismissible fade show">

                    <?= htmlspecialchars($pesan_sukses); ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php endif; ?>


            <!-- PESAN ERROR -->

            <?php if ($pesan_error !== ""): ?>

                <div class="alert alert-danger alert-dismissible fade show">

                    <?= htmlspecialchars($pesan_error); ?>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"
                    ></button>

                </div>

            <?php endif; ?>


            <form method="POST">

                <input
                    type="hidden"
                    name="id_pengaturan"
                    value="<?= $pengaturan["id_pengaturan"]; ?>"
                >


                <!-- INFORMASI TOKO -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="section-title mb-4">
                            🏪 Informasi Toko
                        </div>

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label class="form-label">
                                    Nama Toko *
                                </label>

                                <input
                                    type="text"
                                    name="nama_toko"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["nama_toko"]); ?>"
                                    required
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Nama Pemilik
                                </label>

                                <input
                                    type="text"
                                    name="nama_pemilik"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["nama_pemilik"] ?? ""); ?>"
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Nomor HP
                                </label>

                                <input
                                    type="text"
                                    name="no_hp"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["no_hp"] ?? ""); ?>"
                                    placeholder="081234567890"
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    name="email"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["email"] ?? ""); ?>"
                                    placeholder="email@contoh.com"
                                >

                            </div>


                            <div class="col-12">

                                <label class="form-label">
                                    Alamat Toko
                                </label>

                                <textarea
                                    name="alamat"
                                    class="form-control"
                                    rows="3"
                                    placeholder="Alamat lengkap toko..."
                                ><?= htmlspecialchars($pengaturan["alamat"] ?? ""); ?></textarea>

                            </div>


                            <div class="col-12">

                                <label class="form-label">
                                    Deskripsi Toko
                                </label>

                                <textarea
                                    name="deskripsi"
                                    class="form-control"
                                    rows="4"
                                    placeholder="Deskripsi singkat toko..."
                                ><?= htmlspecialchars($pengaturan["deskripsi"] ?? ""); ?></textarea>

                            </div>

                        </div>

                    </div>

                </div>


                <!-- PEMBAYARAN -->

                <div class="card mb-4">

                    <div class="card-body p-4">

                        <div class="section-title mb-4">
                            💳 Informasi Pembayaran
                        </div>

                        <div class="row g-3">

                            <div class="col-md-4">

                                <label class="form-label">
                                    Bank
                                </label>

                                <input
                                    type="text"
                                    name="bank"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["bank"] ?? ""); ?>"
                                    placeholder="Contoh: BCA"
                                >

                            </div>


                            <div class="col-md-4">

                                <label class="form-label">
                                    Nomor Rekening
                                </label>

                                <input
                                    type="text"
                                    name="no_rekening"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["no_rekening"] ?? ""); ?>"
                                    placeholder="1234567890"
                                >

                            </div>


                            <div class="col-md-4">

                                <label class="form-label">
                                    Nama Rekening
                                </label>

                                <input
                                    type="text"
                                    name="nama_rekening"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["nama_rekening"] ?? ""); ?>"
                                    placeholder="Warung Pak Amin"
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    E-Wallet
                                </label>

                                <input
                                    type="text"
                                    name="ewallet"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["ewallet"] ?? ""); ?>"
                                    placeholder="DANA / OVO / GoPay"
                                >

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Nomor E-Wallet
                                </label>

                                <input
                                    type="text"
                                    name="no_ewallet"
                                    class="form-control"
                                    value="<?= htmlspecialchars($pengaturan["no_ewallet"] ?? ""); ?>"
                                    placeholder="081234567890"
                                >

                            </div>

                        </div>

                    </div>

                </div>


                <!-- TOMBOL -->

                <div class="card">

                    <div class="card-body p-4">

                        <div class="d-flex justify-content-end">

                            <button
                                type="submit"
                                name="simpan"
                                class="btn btn-success px-4"
                            >
                                💾 Simpan Pengaturan
                            </button>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>

</div>

</body>

</html>