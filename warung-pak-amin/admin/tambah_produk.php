<?php

session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$pesan_error = "";

$query_kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

if (isset($_POST["simpan"])) {

    $kode_produk = trim($_POST["kode_produk"]);
    $nama_produk = trim($_POST["nama_produk"]);
    $id_kategori = (int) $_POST["id_kategori"];
    $harga = (float) $_POST["harga"];
    $stok = (int) $_POST["stok"];
    $stok_minimum = (int) $_POST["stok_minimum"];
    $satuan = trim($_POST["satuan"]);
    $deskripsi = trim($_POST["deskripsi"]);
    $status = $_POST["status"];

    if ($kode_produk === "" || $nama_produk === "") {
        $pesan_error = "Kode produk dan nama produk wajib diisi.";
    } elseif ($id_kategori <= 0) {
        $pesan_error = "Silakan pilih kategori.";
    } elseif ($harga < 0) {
        $pesan_error = "Harga tidak valid.";
    } elseif ($stok < 0) {
        $pesan_error = "Stok tidak boleh negatif.";
    } elseif ($stok_minimum < 0) {
        $pesan_error = "Stok minimum tidak boleh negatif.";
    } elseif ($satuan === "") {
        $pesan_error = "Satuan wajib diisi.";
    } elseif (!in_array($status, ["aktif", "nonaktif"])) {
        $pesan_error = "Status tidak valid.";
    }

    // Cek kode produk
    if ($pesan_error === "") {

        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_produk FROM produk WHERE kode_produk = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "s", $kode_produk);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            $pesan_error = "Kode produk sudah digunakan.";
        }

        mysqli_stmt_close($stmt);
    }

    // Upload gambar
    $nama_gambar = "";

    if ($pesan_error === "" && isset($_FILES["gambar"]) && $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE) {

        if ($_FILES["gambar"]["error"] !== UPLOAD_ERR_OK) {

            $pesan_error = "Gagal mengupload gambar.";

        } else {

            $ukuran = $_FILES["gambar"]["size"];

            if ($ukuran > 2 * 1024 * 1024) {

                $pesan_error = "Ukuran gambar maksimal 2 MB.";

            } else {

                $tmp = $_FILES["gambar"]["tmp_name"];

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp);
                finfo_close($finfo);

                $allowed = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($allowed[$mime])) {

                    $pesan_error = "Format gambar harus JPG, PNG, atau WebP.";

                } else {

                    $nama_gambar = "produk_" . time() . "_" . bin2hex(random_bytes(5)) . "." . $allowed[$mime];

                    $folder_upload = "../assets/uploads/produk/";

                    if (!is_dir($folder_upload)) {
                        mkdir($folder_upload, 0777, true);
                    }

                    if (!move_uploaded_file($tmp, $folder_upload . $nama_gambar)) {
                        $pesan_error = "Gambar gagal disimpan.";
                    }
                }
            }
        }
    }

    // Simpan produk
    if ($pesan_error === "") {

        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO produk
            (
                kode_produk,
                nama_produk,
                id_kategori,
                harga,
                stok,
                stok_minimum,
                satuan,
                deskripsi,
                gambar,
                status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssidiiisss",
            $kode_produk,
            $nama_produk,
            $id_kategori,
            $harga,
            $stok,
            $stok_minimum,
            $satuan,
            $deskripsi,
            $nama_gambar,
            $status
        );

        if (mysqli_stmt_execute($stmt)) {

            $id_produk_baru = mysqli_insert_id($koneksi);

            // Catat stok awal
            if ($stok > 0) {

                $keterangan = "Stok awal produk";

                $stmt_stok = mysqli_prepare(
                    $koneksi,
                    "INSERT INTO stok
                    (id_produk, jenis, jumlah, keterangan)
                    VALUES (?, 'masuk', ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt_stok,
                    "iis",
                    $id_produk_baru,
                    $stok,
                    $keterangan
                );

                mysqli_stmt_execute($stmt_stok);
                mysqli_stmt_close($stmt_stok);
            }

            mysqli_stmt_close($stmt);

            header("Location: produk.php?success=tambah");
            exit;

        } else {

            if ($nama_gambar !== "") {
                $file_gambar = "../assets/uploads/produk/" . $nama_gambar;

                if (file_exists($file_gambar)) {
                    unlink($file_gambar);
                }
            }

            $pesan_error = "Produk gagal disimpan: " . mysqli_error($koneksi);

            mysqli_stmt_close($stmt);
        }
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

    <title>Tambah Produk | Warung Pak Amin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <style>

        body {
            background: #f4f7f5;
        }

        .card {
            border: 0;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(0,0,0,.06);
        }

        .page-title {
            font-weight: 700;
        }

    </style>

</head>

<body>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h3 class="page-title mb-1">
                Tambah Produk
            </h3>

            <div class="text-muted">
                Tambahkan produk baru ke katalog.
            </div>

        </div>

        <a href="produk.php" class="btn btn-outline-secondary">
            ← Kembali
        </a>

    </div>

    <?php if ($pesan_error !== ""): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan_error); ?>
        </div>

    <?php endif; ?>

    <div class="card">

        <div class="card-body p-4">

            <form
                method="POST"
                enctype="multipart/form-data"
            >

                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">
                            Kode Produk *
                        </label>

                        <input
                            type="text"
                            name="kode_produk"
                            class="form-control"
                            value="<?= htmlspecialchars($_POST["kode_produk"] ?? ""); ?>"
                            placeholder="Contoh: PRD001"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Nama Produk *
                        </label>

                        <input
                            type="text"
                            name="nama_produk"
                            class="form-control"
                            value="<?= htmlspecialchars($_POST["nama_produk"] ?? ""); ?>"
                            placeholder="Contoh: Indomie Goreng"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Kategori *
                        </label>

                        <select
                            name="id_kategori"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Kategori --
                            </option>

                            <?php while ($kategori = mysqli_fetch_assoc($query_kategori)): ?>

                                <option
                                    value="<?= $kategori["id_kategori"]; ?>"
                                    <?= isset($_POST["id_kategori"]) && $_POST["id_kategori"] == $kategori["id_kategori"] ? "selected" : ""; ?>
                                >
                                    <?= htmlspecialchars($kategori["nama_kategori"]); ?>
                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Satuan *
                        </label>

                        <select
                            name="satuan"
                            class="form-select"
                            required
                        >

                            <option value="">
                                -- Pilih Satuan --
                            </option>

                            <?php
                            $satuan_terpilih = $_POST["satuan"] ?? "";
                            ?>

                            <option value="pcs" <?= $satuan_terpilih === "pcs" ? "selected" : ""; ?>>
                                pcs
                            </option>

                            <option value="bungkus" <?= $satuan_terpilih === "bungkus" ? "selected" : ""; ?>>
                                bungkus
                            </option>

                            <option value="botol" <?= $satuan_terpilih === "botol" ? "selected" : ""; ?>>
                                botol
                            </option>

                            <option value="kaleng" <?= $satuan_terpilih === "kaleng" ? "selected" : ""; ?>>
                                kaleng
                            </option>

                            <option value="pack" <?= $satuan_terpilih === "pack" ? "selected" : ""; ?>>
                                pack
                            </option>

                            <option value="kg" <?= $satuan_terpilih === "kg" ? "selected" : ""; ?>>
                                kg
                            </option>

                            <option value="liter" <?= $satuan_terpilih === "liter" ? "selected" : ""; ?>>
                                liter
                            </option>

                        </select>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Harga *
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                Rp
                            </span>

                            <input
                                type="number"
                                name="harga"
                                class="form-control"
                                min="0"
                                value="<?= htmlspecialchars($_POST["harga"] ?? ""); ?>"
                                required
                            >

                        </div>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Stok Awal *
                        </label>

                        <input
                            type="number"
                            name="stok"
                            class="form-control"
                            min="0"
                            value="<?= htmlspecialchars($_POST["stok"] ?? "0"); ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Stok Minimum *
                        </label>

                        <input
                            type="number"
                            name="stok_minimum"
                            class="form-control"
                            min="0"
                            value="<?= htmlspecialchars($_POST["stok_minimum"] ?? "5"); ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Status
                        </label>

                        <select name="status" class="form-select">

                            <option
                                value="aktif"
                                <?= ($_POST["status"] ?? "aktif") === "aktif" ? "selected" : ""; ?>
                            >
                                Aktif
                            </option>

                            <option
                                value="nonaktif"
                                <?= ($_POST["status"] ?? "") === "nonaktif" ? "selected" : ""; ?>
                            >
                                Nonaktif
                            </option>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Gambar Produk
                        </label>

                        <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small class="text-muted">
                            JPG, PNG, WebP. Maksimal 2 MB.
                        </small>

                    </div>

                    <div class="col-12">

                        <label class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            name="deskripsi"
                            class="form-control"
                            rows="5"
                            placeholder="Deskripsi produk..."
                        ><?= htmlspecialchars($_POST["deskripsi"] ?? ""); ?></textarea>

                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a
                        href="produk.php"
                        class="btn btn-light"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        name="simpan"
                        class="btn btn-success"
                    >
                        💾 Simpan Produk
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

</body>
</html>