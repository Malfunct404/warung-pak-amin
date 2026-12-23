<?php

session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$id_produk = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_produk <= 0) {
    header("Location: produk.php");
    exit;
}

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM produk WHERE id_produk = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_produk);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$produk) {
    header("Location: produk.php");
    exit;
}

$query_kategori = mysqli_query(
    $koneksi,
    "SELECT * FROM kategori ORDER BY nama_kategori ASC"
);

$pesan_error = "";

if (isset($_POST["simpan"])) {

    $kode_produk = trim($_POST["kode_produk"]);
    $nama_produk = trim($_POST["nama_produk"]);
    $id_kategori = (int) $_POST["id_kategori"];
    $harga = (float) $_POST["harga"];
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
            "SELECT id_produk
             FROM produk
             WHERE kode_produk = ?
             AND id_produk != ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "si",
            $kode_produk,
            $id_produk
        );

        mysqli_stmt_execute($stmt);

        $result_cek = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result_cek) > 0) {
            $pesan_error = "Kode produk sudah digunakan oleh produk lain.";
        }

        mysqli_stmt_close($stmt);
    }

    $nama_gambar_baru = $produk["gambar"];

    // Upload gambar baru
    if (
        $pesan_error === "" &&
        isset($_FILES["gambar"]) &&
        $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["gambar"]["error"] !== UPLOAD_ERR_OK) {

            $pesan_error = "Gagal mengupload gambar.";

        } else {

            if ($_FILES["gambar"]["size"] > 2 * 1024 * 1024) {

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

                    $nama_gambar_baru =
                        "produk_" .
                        time() .
                        "_" .
                        bin2hex(random_bytes(5)) .
                        "." .
                        $allowed[$mime];

                    $folder_upload = "../assets/uploads/produk/";

                    if (!is_dir($folder_upload)) {
                        mkdir($folder_upload, 0777, true);
                    }

                    if (!move_uploaded_file(
                        $tmp,
                        $folder_upload . $nama_gambar_baru
                    )) {

                        $pesan_error = "Gambar gagal disimpan.";
                    }
                }
            }
        }
    }

    if ($pesan_error === "") {

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE produk SET
                kode_produk = ?,
                nama_produk = ?,
                id_kategori = ?,
                harga = ?,
                stok_minimum = ?,
                satuan = ?,
                deskripsi = ?,
                gambar = ?,
                status = ?
             WHERE id_produk = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ssidissssi",
            $kode_produk,
            $nama_produk,
            $id_kategori,
            $harga,
            $stok_minimum,
            $satuan,
            $deskripsi,
            $nama_gambar_baru,
            $status,
            $id_produk
        );

        if (mysqli_stmt_execute($stmt)) {

            mysqli_stmt_close($stmt);

            // Hapus gambar lama jika diganti
            if (
                $nama_gambar_baru !== $produk["gambar"] &&
                !empty($produk["gambar"])
            ) {

                $gambar_lama =
                    "../assets/uploads/produk/" .
                    $produk["gambar"];

                if (file_exists($gambar_lama)) {
                    unlink($gambar_lama);
                }
            }

            header("Location: produk.php?success=edit");
            exit;

        } else {

            if ($nama_gambar_baru !== $produk["gambar"]) {

                $gambar_baru =
                    "../assets/uploads/produk/" .
                    $nama_gambar_baru;

                if (file_exists($gambar_baru)) {
                    unlink($gambar_baru);
                }
            }

            $pesan_error =
                "Produk gagal diperbarui: " .
                mysqli_error($koneksi);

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

    <title>Edit Produk | Warung Pak Amin</title>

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

        .preview-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 12px;
        }

    </style>

</head>

<body>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h3 class="fw-bold mb-1">
                Edit Produk
            </h3>

            <div class="text-muted">
                Perbarui informasi produk.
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
                            value="<?= htmlspecialchars($_POST["kode_produk"] ?? $produk["kode_produk"]); ?>"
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
                            value="<?= htmlspecialchars($_POST["nama_produk"] ?? $produk["nama_produk"]); ?>"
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
                                    <?= (int)($_POST["id_kategori"] ?? $produk["id_kategori"]) === (int)$kategori["id_kategori"] ? "selected" : ""; ?>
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

                        <?php
                        $satuan_terpilih =
                            $_POST["satuan"] ??
                            $produk["satuan"];
                        ?>

                        <select
                            name="satuan"
                            class="form-select"
                            required
                        >

                            <?php
                            $daftar_satuan = [
                                "pcs",
                                "bungkus",
                                "botol",
                                "kaleng",
                                "pack",
                                "kg",
                                "liter"
                            ];
                            ?>

                            <?php foreach ($daftar_satuan as $satuan): ?>

                                <option
                                    value="<?= $satuan; ?>"
                                    <?= $satuan_terpilih === $satuan ? "selected" : ""; ?>
                                >
                                    <?= $satuan; ?>
                                </option>

                            <?php endforeach; ?>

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
                                value="<?= htmlspecialchars($_POST["harga"] ?? $produk["harga"]); ?>"
                                required
                            >

                        </div>

                    </div>

                    <div class="col-md-4">

                        <label class="form-label">
                            Stok Saat Ini
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            value="<?= htmlspecialchars($produk["stok"] . " " . $produk["satuan"]); ?>"
                            readonly
                        >

                        <small class="text-muted">
                            Untuk mengubah stok gunakan menu Stok.
                        </small>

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
                            value="<?= htmlspecialchars($_POST["stok_minimum"] ?? $produk["stok_minimum"]); ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Status
                        </label>

                        <?php
                        $status_terpilih =
                            $_POST["status"] ??
                            $produk["status"];
                        ?>

                        <select name="status" class="form-select">

                            <option
                                value="aktif"
                                <?= $status_terpilih === "aktif" ? "selected" : ""; ?>
                            >
                                Aktif
                            </option>

                            <option
                                value="nonaktif"
                                <?= $status_terpilih === "nonaktif" ? "selected" : ""; ?>
                            >
                                Nonaktif
                            </option>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label">
                            Ganti Gambar
                        </label>

                        <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small class="text-muted">
                            Kosongkan jika tidak ingin mengganti gambar.
                        </small>

                    </div>

                    <div class="col-12">

                        <label class="form-label">
                            Gambar Saat Ini
                        </label>

                        <div>

                            <?php if (!empty($produk["gambar"])): ?>

                                <img
                                    src="../assets/uploads/produk/<?= htmlspecialchars($produk["gambar"]); ?>"
                                    class="preview-img"
                                    alt="Gambar produk"
                                >

                            <?php else: ?>

                                <div
                                    class="border rounded p-5 text-muted text-center"
                                    style="width:150px;"
                                >
                                    📦
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="col-12">

                        <label class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            name="deskripsi"
                            class="form-control"
                            rows="5"
                        ><?= htmlspecialchars($_POST["deskripsi"] ?? $produk["deskripsi"]); ?></textarea>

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
                        💾 Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

</body>
</html>