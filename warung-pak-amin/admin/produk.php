<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

/* =========================================================
   FUNGSI
========================================================= */
function rupiah($angka)
{
    return "Rp " . number_format((float) $angka, 0, ",", ".");
}

function badgeStok($stok, $minimum)
{
    if ((int) $stok <= 0) {
        return '<span class="badge bg-danger">Habis</span>';
    }

    if ((int) $stok <= (int) $minimum) {
        return '<span class="badge bg-warning text-dark">Stok Rendah</span>';
    }

    return '<span class="badge bg-success">Aman</span>';
}

function h($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

$pesan_sukses = "";
$pesan_error = "";

$mode = $_GET["mode"] ?? "";
$id_edit = (int) ($_GET["id"] ?? 0);

/* =========================================================
   HAPUS / NONAKTIFKAN PRODUK
========================================================= */
if (isset($_GET["hapus"])) {
    $id_hapus = (int) $_GET["hapus"];

    if ($id_hapus > 0) {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT gambar FROM produk WHERE id_produk = ? LIMIT 1"
        );

        if (!$stmt) {
            $pesan_error = "Gagal menyiapkan pencarian produk.";
            $produk_hapus = null;
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id_hapus);
            mysqli_stmt_execute($stmt);
            $produk_hapus = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
        }

        if ($produk_hapus) {
            $sudah_digunakan = false;
            $tabel_referensi = ["detail_pesanan", "keranjang", "wishlist", "stok"];

            foreach ($tabel_referensi as $nama_tabel) {
                $sql_cek = "SELECT COUNT(*) AS total FROM `" .
                    $nama_tabel . "` WHERE id_produk = ?";

                $stmt = mysqli_prepare($koneksi, $sql_cek);

                if (!$stmt) {
                    $pesan_error = "Gagal memeriksa penggunaan produk.";
                    $sudah_digunakan = true;
                    break;
                }

                mysqli_stmt_bind_param($stmt, "i", $id_hapus);
                mysqli_stmt_execute($stmt);
                $cek = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
                mysqli_stmt_close($stmt);

                if ((int) ($cek["total"] ?? 0) > 0) {
                    $sudah_digunakan = true;
                    break;
                }
            }

            if ($pesan_error === "" && $sudah_digunakan) {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "UPDATE produk SET status = 'nonaktif' WHERE id_produk = ?"
                );

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $id_hapus);

                    if (mysqli_stmt_execute($stmt)) {
                        $pesan_sukses =
                            "Produk sudah digunakan, sehingga dinonaktifkan agar riwayat tetap aman.";
                    } else {
                        $pesan_error = "Produk gagal dinonaktifkan.";
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $pesan_error = "Gagal menyiapkan proses penonaktifan.";
                }
            } elseif ($pesan_error === "") {
                $stmt = mysqli_prepare(
                    $koneksi,
                    "DELETE FROM produk WHERE id_produk = ?"
                );

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "i", $id_hapus);

                    if (mysqli_stmt_execute($stmt)) {
                        $gambar = $produk_hapus["gambar"] ?? "";
                        $file_gambar = "../assets/uploads/produk/" . basename($gambar);

                        if ($gambar !== "" && is_file($file_gambar)) {
                            unlink($file_gambar);
                        }

                        $pesan_sukses = "Produk berhasil dihapus.";
                    } else {
                        $pesan_error =
                            "Produk gagal dihapus. Produk mungkin masih digunakan tabel lain.";
                    }

                    mysqli_stmt_close($stmt);
                } else {
                    $pesan_error = "Gagal menyiapkan proses penghapusan.";
                }
            }
        } elseif ($pesan_error === "") {
            $pesan_error = "Produk tidak ditemukan.";
        }
    }
}

/* =========================================================
   TAMBAH / EDIT PRODUK DAN UPLOAD GAMBAR
========================================================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan_produk"])) {
    $id_produk = (int) ($_POST["id_produk"] ?? 0);
    $nama_produk = trim($_POST["nama_produk"] ?? "");
    $id_kategori = (int) ($_POST["id_kategori"] ?? 0);
    $harga = (float) ($_POST["harga"] ?? 0);
    $stok = (int) ($_POST["stok"] ?? 0);
    $stok_minimum = (int) ($_POST["stok_minimum"] ?? 5);
    $satuan = trim($_POST["satuan"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $status = $_POST["status"] ?? "aktif";

    if ($nama_produk === "") {
        $pesan_error = "Nama produk wajib diisi.";
    } elseif ($id_kategori <= 0) {
        $pesan_error = "Kategori wajib dipilih.";
    } elseif ($harga < 0) {
        $pesan_error = "Harga tidak boleh negatif.";
    } elseif ($stok < 0) {
        $pesan_error = "Stok tidak boleh negatif.";
    } elseif ($stok_minimum < 0) {
        $pesan_error = "Stok minimum tidak boleh negatif.";
    } elseif ($satuan === "") {
        $pesan_error = "Satuan wajib diisi.";
    } elseif (!in_array($status, ["aktif", "nonaktif"], true)) {
        $pesan_error = "Status produk tidak valid.";
    }

    if ($pesan_error === "") {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_kategori FROM kategori WHERE id_kategori = ? LIMIT 1"
        );

        if (!$stmt) {
            $pesan_error = "Gagal memeriksa kategori.";
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id_kategori);
            mysqli_stmt_execute($stmt);
            $kategori_valid = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$kategori_valid) {
                $pesan_error = "Kategori tidak ditemukan.";
            }
        }
    }

    $gambar_lama = "";

    if ($id_produk > 0 && $pesan_error === "") {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT gambar FROM produk WHERE id_produk = ? LIMIT 1"
        );

        if (!$stmt) {
            $pesan_error = "Gagal mengambil data produk.";
        } else {
            mysqli_stmt_bind_param($stmt, "i", $id_produk);
            mysqli_stmt_execute($stmt);
            $data_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$data_lama) {
                $pesan_error = "Produk yang akan diedit tidak ditemukan.";
            } else {
                $gambar_lama = $data_lama["gambar"] ?? "";
            }
        }
    }

    $nama_gambar = $gambar_lama;
    $gambar_baru_diunggah = false;
    $folder_upload = "../assets/uploads/produk/";

    if (
        $pesan_error === "" &&
        isset($_FILES["gambar"]) &&
        $_FILES["gambar"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["gambar"]["error"] !== UPLOAD_ERR_OK) {
            $pesan_error = "Gambar gagal diunggah.";
        } elseif ($_FILES["gambar"]["size"] > 2 * 1024 * 1024) {
            $pesan_error = "Ukuran gambar maksimal 2 MB.";
        } else {
            $tmp_file = $_FILES["gambar"]["tmp_name"];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $tmp_file);
            finfo_close($finfo);

            $format_diizinkan = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($format_diizinkan[$mime])) {
                $pesan_error = "Format gambar harus JPG, PNG, atau WebP.";
            } else {
                if (!is_dir($folder_upload) &&
                    !mkdir($folder_upload, 0755, true)) {
                    $pesan_error = "Folder upload gambar tidak dapat dibuat.";
                }

                if ($pesan_error === "") {
                    $nama_gambar = "produk_" . time() . "_" .
                        bin2hex(random_bytes(5)) . "." .
                        $format_diizinkan[$mime];

                    if (move_uploaded_file(
                        $tmp_file,
                        $folder_upload . $nama_gambar
                    )) {
                        $gambar_baru_diunggah = true;
                    } else {
                        $pesan_error = "Gambar gagal disimpan.";
                    }
                }
            }
        }
    }

    if ($pesan_error === "") {
        if ($id_produk > 0) {
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE produk SET
                    nama_produk = ?,
                    id_kategori = ?,
                    harga_jual = ?,
                    stok_minimum = ?,
                    satuan = ?,
                    deskripsi = ?,
                    gambar = ?,
                    status = ?
                 WHERE id_produk = ?"
            );

            if (!$stmt) {
                $pesan_error = "Gagal menyiapkan update produk.";
            } else {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sidissssi",
                    $nama_produk,
                    $id_kategori,
                    $harga,
                    $stok_minimum,
                    $satuan,
                    $deskripsi,
                    $nama_gambar,
                    $status,
                    $id_produk
                );

                if (mysqli_stmt_execute($stmt)) {
                    $pesan_sukses = "Produk berhasil diperbarui.";

                    if ($gambar_baru_diunggah && $gambar_lama !== "") {
                        $file_lama = $folder_upload . basename($gambar_lama);

                        if (is_file($file_lama)) {
                            unlink($file_lama);
                        }
                    }
                } else {
                    $pesan_error = "Produk gagal diperbarui: " .
                        mysqli_stmt_error($stmt);
                }

                mysqli_stmt_close($stmt);
            }
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO produk
                    (nama_produk, id_kategori, harga_jual, stok,
                     stok_minimum, satuan, deskripsi, gambar, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                $pesan_error = "Gagal menyiapkan penyimpanan produk.";
            } else {
                mysqli_stmt_bind_param(
                    $stmt,
                    "sidiissss",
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
                    $pesan_sukses = "Produk berhasil ditambahkan.";
                    mysqli_stmt_close($stmt);

                    if ($stok > 0) {
                        $keterangan = "Stok awal produk";
                        $stmt_stok = mysqli_prepare(
                            $koneksi,
                            "INSERT INTO stok (id_produk, jenis, jumlah, keterangan)
                             VALUES (?, 'masuk', ?, ?)"
                        );

                        if ($stmt_stok) {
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
                    }
                } else {
                    $pesan_error = "Produk gagal ditambahkan: " .
                        mysqli_stmt_error($stmt);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }

    if ($pesan_error !== "" && $gambar_baru_diunggah) {
        $file_baru = $folder_upload . basename($nama_gambar);

        if (is_file($file_baru)) {
            unlink($file_baru);
        }
    }
}

/* =========================================================
   DATA PRODUK UNTUK EDIT
========================================================= */
$produk_edit = null;

if ($mode === "edit" && $id_edit > 0) {
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk WHERE id_produk = ? LIMIT 1"
    );

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $id_edit);
        mysqli_stmt_execute($stmt);
        $produk_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
    }

    if (!$produk_edit) {
        $mode = "";
        $pesan_error = "Produk tidak ditemukan.";
    }
}

/* =========================================================
   DATA KATEGORI
========================================================= */
$query_kategori = mysqli_query(
    $koneksi,
    "SELECT id_kategori, nama_kategori
     FROM kategori
     ORDER BY nama_kategori ASC"
);

$daftar_kategori = [];

if ($query_kategori) {
    while ($kategori = mysqli_fetch_assoc($query_kategori)) {
        $daftar_kategori[] = $kategori;
    }
}

/* =========================================================
   FILTER PRODUK
========================================================= */
$keyword = trim($_GET["keyword"] ?? "");
$id_kategori_filter = (int) ($_GET["id_kategori"] ?? 0);
$status_filter = $_GET["status"] ?? "";

$sql = "SELECT p.*, k.nama_kategori
        FROM produk p
        LEFT JOIN kategori k ON p.id_kategori = k.id_kategori
        WHERE 1=1";

$params = [];
$types = "";

if ($keyword !== "") {
    $sql .= " AND (p.nama_produk LIKE ? OR p.deskripsi LIKE ?)";
    $keyword_sql = "%" . $keyword . "%";
    $params[] = $keyword_sql;
    $params[] = $keyword_sql;
    $types .= "ss";
}

if ($id_kategori_filter > 0) {
    $sql .= " AND p.id_kategori = ?";
    $params[] = $id_kategori_filter;
    $types .= "i";
}

if (in_array($status_filter, ["aktif", "nonaktif"], true)) {
    $sql .= " AND p.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY p.id_produk DESC";

$stmt_produk = mysqli_prepare($koneksi, $sql);
$result_produk = false;

if ($stmt_produk) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt_produk, $types, ...$params);
    }

    if (mysqli_stmt_execute($stmt_produk)) {
        $result_produk = mysqli_stmt_get_result($stmt_produk);
    } else {
        $pesan_error = "Gagal mengambil daftar produk.";
    }
} else {
    $pesan_error = "Query produk gagal disiapkan.";
}

/* =========================================================
   STATISTIK
========================================================= */
function totalQuery($koneksi, $sql)
{
    $result = mysqli_query($koneksi, $sql);

    if (!$result) {
        return 0;
    }

    $data = mysqli_fetch_assoc($result);
    return (int) ($data["total"] ?? 0);
}

$total_produk = totalQuery(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk"
);

$total_aktif = totalQuery(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk WHERE status = 'aktif'"
);

$total_nonaktif = totalQuery(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk WHERE status = 'nonaktif'"
);

$total_stok_rendah = totalQuery(
    $koneksi,
    "SELECT COUNT(*) AS total FROM produk WHERE stok <= stok_minimum"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produk | Admin Warung Pak Amin</title>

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

        .stat-card {
            border-left: 4px solid #198754;
        }

        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 10px;
            background: #f0f0f0;
        }

        .preview-img {
            width: 130px;
            height: 130px;
            object-fit: cover;
            border-radius: 12px;
        }

        @media (max-width: 767px) {
            .sidebar {
                min-height: auto;
            }

            .main-content {
                padding: 15px;
            }
        }
    </style>
</head>

<body>
<div class="container-fluid">
    <div class="row">

        <aside class="col-lg-2 col-md-3 p-0 sidebar">
            <div class="brand"> Warung Pak Amin</div>

            <div class="py-3">
                <a href="dashboard.php">🏠 Dashboard</a>
                <a href="produk.php" class="active">📦 Produk</a>
                <a href="kategori.php">🗂️ Kategori</a>
                <a href="stok.php">📊 Stok</a>
                <a href="pesanan.php">🧾 Pesanan</a>
                <a href="pembayaran.php">💳 Pembayaran</a>
                <a href="pelanggan.php">👥 Pelanggan</a>
                <a href="keuangan.php">💰 Keuangan</a>
                <a href="laporan.php">📈 Laporan</a>
                <a href="pengaturan.php">⚙️ Pengaturan</a>
                <hr class="text-white opacity-25">
                <a href="../logout.php">🚪 Logout</a>
            </div>
        </aside>

        <main class="col-lg-10 col-md-9 main-content">

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div>
                    <h3 class="fw-bold mb-1">Produk</h3>
                    <p class="text-muted mb-0">Kelola semua produk Warung Pak Amin</p>
                </div>

                <button
                    class="btn btn-success"
                    data-bs-toggle="modal"
                    data-bs-target="#modalProduk"
                    onclick="tambahProduk()"
                >
                    + Tambah Produk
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
                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <small class="text-muted">Total Produk</small>
                        <h3 class="fw-bold mb-0"><?= $total_produk ?></h3>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <small class="text-muted">Produk Aktif</small>
                        <h3 class="fw-bold text-success mb-0"><?= $total_aktif ?></h3>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <small class="text-muted">Produk Nonaktif</small>
                        <h3 class="fw-bold text-secondary mb-0"><?= $total_nonaktif ?></h3>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card stat-card p-3">
                        <small class="text-muted">Stok Rendah / Habis</small>
                        <h3 class="fw-bold text-danger mb-0"><?= $total_stok_rendah ?></h3>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET">
                        <div class="row g-2">
                            <div class="col-lg-5">
                                <input
                                    type="text"
                                    name="keyword"
                                    class="form-control"
                                    placeholder="Cari nama atau deskripsi..."
                                    value="<?= h($keyword) ?>"
                                >
                            </div>

                            <div class="col-lg-3">
                                <select name="id_kategori" class="form-select">
                                    <option value="0">Semua Kategori</option>
                                    <?php foreach ($daftar_kategori as $kategori): ?>
                                        <option
                                            value="<?= (int) $kategori["id_kategori"] ?>"
                                            <?= $id_kategori_filter === (int) $kategori["id_kategori"] ? "selected" : "" ?>
                                        >
                                            <?= h($kategori["nama_kategori"]) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-lg-2">
                                <select name="status" class="form-select">
                                    <option value="">Semua Status</option>
                                    <option value="aktif" <?= $status_filter === "aktif" ? "selected" : "" ?>>Aktif</option>
                                    <option value="nonaktif" <?= $status_filter === "nonaktif" ? "selected" : "" ?>>Nonaktif</option>
                                </select>
                            </div>

                            <div class="col-lg-2 d-grid">
                                <button class="btn btn-success">🔍 Filter</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                            <tr>
                                <th>#</th>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Stok</th>
                                <th>Status</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                            </thead>

                            <tbody>
                            <?php if ($result_produk && mysqli_num_rows($result_produk) > 0): ?>
                                <?php $no = 1; ?>

                                <?php while ($produk = mysqli_fetch_assoc($result_produk)): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>

                                        <td>
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($produk["gambar"])): ?>
                                                    <img
                                                        src="../assets/uploads/produk/<?= h(basename($produk["gambar"])) ?>"
                                                        class="product-img"
                                                        alt="<?= h($produk["nama_produk"]) ?>"
                                                    >
                                                <?php else: ?>
                                                    <div class="product-img d-flex align-items-center justify-content-center">
                                                        📦
                                                    </div>
                                                <?php endif; ?>

                                                <div>
                                                    <div class="fw-bold"><?= h($produk["nama_produk"]) ?></div>
                                                    <small class="text-muted">ID: <?= (int) $produk["id_produk"] ?></small>
                                                </div>
                                            </div>
                                        </td>

                                        <td><?= h($produk["nama_kategori"] ?? "-") ?></td>
                                        <td class="fw-semibold"><?= rupiah($produk["harga_jual"] ?? 0) ?></td>

                                        <td>
                                            <div>
                                                <?= (int) $produk["stok"] ?>
                                                <?= h($produk["satuan"] ?? "") ?>
                                            </div>
                                            <?= badgeStok($produk["stok"], $produk["stok_minimum"]) ?>
                                        </td>

                                        <td>
                                            <?php if (($produk["status"] ?? "") === "aktif"): ?>
                                                <span class="badge bg-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="text-center">
                                            <div class="btn-group">
                                                <a
                                                    href="produk.php?mode=edit&id=<?= (int) $produk["id_produk"] ?>"
                                                    class="btn btn-sm btn-outline-warning"
                                                >
                                                    Edit
                                                </a>

                                                <a
                                                    href="produk.php?hapus=<?= (int) $produk["id_produk"] ?>"
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Yakin ingin menghapus produk ini? Produk yang masih digunakan akan dinonaktifkan.');"
                                                >
                                                    Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="fs-1">📦</div>
                                        <div class="fw-semibold">Produk tidak ditemukan</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT PRODUK -->
<div class="modal fade" id="modalProduk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="judulModal">Tambah Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input
                        type="hidden"
                        name="id_produk"
                        id="id_produk"
                        value="<?= (int) ($produk_edit["id_produk"] ?? 0) ?>"
                    >

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Produk *</label>
                            <input
                                type="text"
                                name="nama_produk"
                                id="nama_produk"
                                class="form-control"
                                value="<?= h($produk_edit["nama_produk"] ?? "") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Kategori *</label>
                            <select name="id_kategori" id="id_kategori" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>

                                <?php foreach ($daftar_kategori as $kategori): ?>
                                    <option
                                        value="<?= (int) $kategori["id_kategori"] ?>"
                                        <?= isset($produk_edit["id_kategori"]) &&
                                            (int) $produk_edit["id_kategori"] === (int) $kategori["id_kategori"]
                                            ? "selected" : "" ?>
                                    >
                                        <?= h($kategori["nama_kategori"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Harga *</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input
                                    type="number"
                                    name="harga"
                                    id="harga"
                                    class="form-control"
                                    min="0"
                                    value="<?= h($produk_edit["harga_jual"] ?? "") ?>"
                                    required
                                >
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Stok</label>
                            <input
                                type="number"
                                name="stok"
                                id="stok"
                                class="form-control"
                                min="0"
                                value="<?= h($produk_edit["stok"] ?? "0") ?>"
                                <?= $produk_edit ? "readonly" : "" ?>
                            >

                            <?php if ($produk_edit): ?>
                                <small class="text-muted">Ubah stok melalui menu Stok.</small>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Stok Minimum *</label>
                            <input
                                type="number"
                                name="stok_minimum"
                                id="stok_minimum"
                                class="form-control"
                                min="0"
                                value="<?= h($produk_edit["stok_minimum"] ?? "5") ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Satuan *</label>
                            <?php
                            $daftar_satuan = [
                                "pcs", "bungkus", "botol", "kaleng",
                                "pack", "kg", "liter"
                            ];
                            $satuan_edit = $produk_edit["satuan"] ?? "pcs";
                            ?>

                            <select name="satuan" id="satuan" class="form-select" required>
                                <?php foreach ($daftar_satuan as $satuan_item): ?>
                                    <option
                                        value="<?= h($satuan_item) ?>"
                                        <?= $satuan_edit === $satuan_item ? "selected" : "" ?>
                                    >
                                        <?= h($satuan_item) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" id="status" class="form-select">
                                <option value="aktif" <?= ($produk_edit["status"] ?? "aktif") === "aktif" ? "selected" : "" ?>>
                                    Aktif
                                </option>
                                <option value="nonaktif" <?= ($produk_edit["status"] ?? "") === "nonaktif" ? "selected" : "" ?>>
                                    Nonaktif
                                </option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Gambar Produk</label>
                            <input
                                type="file"
                                name="gambar"
                                id="gambar"
                                class="form-control"
                                accept="image/jpeg,image/png,image/webp"
                            >
                            <small class="text-muted">JPG, PNG, WebP. Maksimal 2 MB.</small>
                        </div>

                        <?php if (!empty($produk_edit["gambar"])): ?>
                            <div class="col-12">
                                <label class="form-label">Gambar Saat Ini</label>
                                <br>
                                <img
                                    src="../assets/uploads/produk/<?= h(basename($produk_edit["gambar"])) ?>"
                                    class="preview-img"
                                    alt="Gambar produk"
                                >
                                <p class="small text-muted mt-2">
                                    Pilih file baru jika ingin mengganti gambar.
                                </p>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label class="form-label">Deskripsi</label>
                            <textarea
                                name="deskripsi"
                                id="deskripsi"
                                class="form-control"
                                rows="4"
                            ><?= h($produk_edit["deskripsi"] ?? "") ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" name="simpan_produk" class="btn btn-success">
                        💾 Simpan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
function tambahProduk() {
    document.getElementById("judulModal").innerText = "Tambah Produk";
    document.getElementById("id_produk").value = "0";
    document.getElementById("nama_produk").value = "";
    document.getElementById("id_kategori").value = "";
    document.getElementById("harga").value = "";
    document.getElementById("stok").value = "0";
    document.getElementById("stok_minimum").value = "5";
    document.getElementById("satuan").value = "pcs";
    document.getElementById("status").value = "aktif";
    document.getElementById("deskripsi").value = "";
    document.getElementById("gambar").value = "";
}

<?php if ($mode === "edit" && $produk_edit): ?>
document.addEventListener("DOMContentLoaded", function () {
    document.getElementById("judulModal").innerText = "Edit Produk";

    const modal = new bootstrap.Modal(
        document.getElementById("modalProduk")
    );

    modal.show();
});
<?php endif; ?>
</script>

</body>
</html>