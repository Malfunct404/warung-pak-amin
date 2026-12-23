<?php
session_start();
require_once "../config/koneksi.php";

/* =========================
   CEK LOGIN MEMBER
========================= */
if (!isset($_SESSION["login"])) {
    header("Location: ../login.php");
    exit;
}

if (($_SESSION["role"] ?? "") !== "member") {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) ($_SESSION["id_user"] ?? $_SESSION["id"] ?? 0);

/* =========================
   FUNGSI
========================= */
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function rupiah($value)
{
    return "Rp " . number_format((float) $value, 0, ",", ".");
}

function urlGambarProduk($gambar)
{
    $gambar = trim((string) $gambar);

    if ($gambar === "") {
        return "../assets/img/no-image.png";
    }

    $namaFile = basename($gambar);
    $lokasiFile = __DIR__ . "/../assets/uploads/produk/" . $namaFile;

    if (is_file($lokasiFile)) {
        return "../assets/uploads/produk/" . rawurlencode($namaFile);
    }

    return "../assets/img/no-image.png";
}

/* =========================
   JUMLAH KERANJANG
========================= */
$total_keranjang = 0;

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COALESCE(SUM(jumlah), 0) AS total
     FROM keranjang
     WHERE id_user = ?"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $data_keranjang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $total_keranjang = (int) ($data_keranjang["total"] ?? 0);
    mysqli_stmt_close($stmt);
}

/* =========================
   JUMLAH WISHLIST
========================= */
$total_wishlist = 0;

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM wishlist
     WHERE id_user = ?"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $data_wishlist = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $total_wishlist = (int) ($data_wishlist["total"] ?? 0);
    mysqli_stmt_close($stmt);
}

/* =========================
   JUMLAH NOTIFIKASI
========================= */
$total_notifikasi = 0;

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM notifikasi
     WHERE id_user = ?
       AND status = 'belum_dibaca'"
);

if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);
    $data_notifikasi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $total_notifikasi = (int) ($data_notifikasi["total"] ?? 0);
    mysqli_stmt_close($stmt);
}

/* =========================
   PRODUK TERBARU
========================= */
$query_produk = mysqli_query(
    $koneksi,
    "SELECT
        p.id_produk,
        p.nama_produk,
        p.harga_jual,
        p.stok,
        p.satuan,
        p.gambar,
        p.deskripsi,
        k.nama_kategori
     FROM produk p
     LEFT JOIN kategori k
        ON k.id_kategori = p.id_kategori
     WHERE p.status = 'aktif'
     ORDER BY p.id_produk DESC
     LIMIT 12"
);

if (!$query_produk) {
    die("Gagal mengambil produk: " . mysqli_error($koneksi));
}

$produk_list = [];

while ($row = mysqli_fetch_assoc($query_produk)) {
    $produk_list[] = $row;
}

/* =========================
   KATEGORI
========================= */
$query_kategori = mysqli_query(
    $koneksi,
    "SELECT id_kategori, nama_kategori
     FROM kategori
     ORDER BY nama_kategori ASC"
);

$kategori_list = [];

if ($query_kategori) {
    while ($row = mysqli_fetch_assoc($query_kategori)) {
        $kategori_list[] = $row;
    }
}

/* =========================
   IKON BERDASARKAN NAMA KATEGORI
========================= */
function ikonKategori($nama)
{
    $nama = strtolower(trim($nama));

    if (strpos($nama, "sembako") !== false) {
        return "🍚";
    }

    if (strpos($nama, "makanan") !== false) {
        return "🍱";
    }

    if (strpos($nama, "minuman") !== false) {
        return "🥤";
    }

    if (
        strpos($nama, "perawatan diri") !== false ||
        strpos($nama, "perawatan") !== false
    ) {
        return "🧴";
    }

    if (
        strpos($nama, "rumah tangga") !== false ||
        strpos($nama, "kebutuhan rumah") !== false
    ) {
        return "🏠";
    }

    return "🛍️";
}

/* =========================
   NAMA MEMBER
========================= */
$nama_member = $_SESSION["nama"] ?? $_SESSION["nama_user"] ?? "Member";
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Home - Warung Pak Amin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>

        :root {
            --hijau: #198754;
            --hijau-tua: #14532d;
            --hijau-muda: #e8f5ec;
            --teks: #202b24;
            --abu: #667085;
            --latar: #f6f8f6;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: var(--latar);
            color: var(--teks);
            margin: 0;
        }

        /* NAVBAR */

        .navbar {
            background: #fff;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .05);
        }

        .navbar-brand {
            font-weight: 800;
            color: var(--hijau-tua) !important;
        }

        .navbar .nav-link {
            font-weight: 500;
            color: #344054;
        }

        .navbar .nav-link:hover {
            color: var(--hijau);
        }

        /* HERO */

        .hero {
            background: linear-gradient(120deg, #198754, #65c878);
            color: #fff;
            padding: 55px 0;
            border-radius: 0 0 30px 30px;
        }

        .hero h1 {
            font-size: clamp(28px, 4vw, 44px);
            font-weight: 800;
            line-height: 1.25;
        }

        .hero p {
            color: rgba(255,255,255,.9);
            max-width: 600px;
        }

        .hero-btn {
            background: #fff;
            color: var(--hijau-tua);
            font-weight: 600;
            border-radius: 10px;
            padding: 12px 22px;
        }

        .hero-btn:hover {
            background: #edf8ef;
            color: var(--hijau-tua);
        }

        /* LOGO HERO */

        .hero-logo {
            width: 100%;
            max-width: 360px;
            height: auto;
            object-fit: contain;
            mix-blend-mode: screen;
        }

        /* JUDUL SECTION */

        .section-title {
            font-weight: 800;
            margin-bottom: 4px;
        }

        .section-subtitle {
            color: var(--abu);
            margin-bottom: 0;
        }

        /* PRODUK */

        .product-card {
            background: #fff;
            border: 0;
            border-radius: 18px;
            overflow: hidden;
            height: 100%;
            box-shadow: 0 5px 20px rgba(0,0,0,.055);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0,0,0,.09);
        }

        .product-image-wrapper {
            width: 100%;
            height: 200px;
            padding: 12px;
            background: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }

        .product-image {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
        }

        .product-image-placeholder {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            color: #98a2b3;
            background: #f2f4f7;
            font-size: 48px;
            border-radius: 12px;
        }

        .product-card .card-body {
            padding: 16px;
        }

        .category-name {
            font-size: 13px;
            color: var(--abu);
            margin-bottom: 5px;
        }

        .product-name {
            font-weight: 600;
            font-size: 16px;
            color: #101828;
            margin-bottom: 8px;
        }

        .product-price {
            color: var(--hijau);
            font-weight: 800;
            font-size: 17px;
            margin-bottom: 8px;
        }

        .product-stock {
            color: var(--abu);
            font-size: 13px;
            margin-bottom: 15px;
        }

        .btn-product {
            width: 100%;
            background: var(--hijau);
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            padding: 9px 12px;
        }

        .btn-product:hover {
            background: var(--hijau-tua);
            color: #fff;
        }

        /* KATEGORI */

        .category-card {
            display: block;
            height: 100%;
            background: #fff;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            color: var(--teks);
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,.04);
            transition: .2s;
        }

        .category-card:hover {
            color: var(--hijau);
            transform: translateY(-3px);
        }

        .category-icon {
            font-size: 32px;
            margin-bottom: 10px;
        }

        /* EMPTY STATE */

        .empty-state {
            background: #fff;
            padding: 45px 20px;
            border-radius: 18px;
            text-align: center;
            color: var(--abu);
        }

        /* FOOTER */

        footer {
            margin-top: 60px;
            padding: 30px 0;
            background: var(--hijau-tua);
            color: #fff;
        }

        footer p {
            margin-bottom: 0;
            color: rgba(255,255,255,.8);
        }

        /* RESPONSIVE */

        @media (max-width: 575px) {

            .hero {
                padding: 38px 0;
            }

            .hero-logo {
                max-width: 260px;
            }

            .product-image-wrapper {
                height: 165px;
            }

            .product-card .card-body {
                padding: 12px;
            }

            .product-name {
                font-size: 14px;
            }

            .product-price {
                font-size: 15px;
            }

        }

    </style>

</head>

<body>

<!-- =========================
     NAVBAR
========================= -->

<nav class="navbar navbar-expand-lg sticky-top">

    <div class="container">

        <a class="navbar-brand" href="home.php">
             Warung Pak Amin
        </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMember"
            aria-controls="navbarMember"
            aria-expanded="false"
            aria-label="Buka menu"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMember">

            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">

                <li class="nav-item">
                    <a class="nav-link active" href="home.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="produk.php">Produk</a>
                </li>

                <li class="nav-item">

                    <a class="nav-link" href="keranjang.php">

                        Keranjang

                        <?php if ($total_keranjang > 0): ?>
                            <span class="badge bg-success">
                                <?= $total_keranjang ?>
                            </span>
                        <?php endif; ?>

                    </a>

                </li>

                <li class="nav-item">

                    <a class="nav-link" href="wishlist.php">

                        Wishlist

                        <?php if ($total_wishlist > 0): ?>
                            <span class="badge bg-danger">
                                <?= $total_wishlist ?>
                            </span>
                        <?php endif; ?>

                    </a>

                </li>

                <li class="nav-item">
                    <a class="nav-link" href="pesanan.php">Pesanan</a>
                </li>

                <li class="nav-item">

                    <a class="nav-link" href="notifikasi.php">

                        Notifikasi

                        <?php if ($total_notifikasi > 0): ?>
                            <span class="badge bg-danger">
                                <?= $total_notifikasi ?>
                            </span>
                        <?php endif; ?>

                    </a>

                </li>

                <li class="nav-item">
                    <a class="nav-link" href="profil.php">Profil</a>
                </li>

                <li class="nav-item">
                    <a
                        class="btn btn-outline-danger btn-sm ms-lg-2"
                        href="../logout.php"
                    >
                        Logout
                    </a>
                </li>

            </ul>

        </div>

    </div>

</nav>


<!-- =========================
     HERO / BANNER
========================= -->

<section class="hero">

    <div class="container">

        <div class="row align-items-center g-4">

            <div class="col-lg-8">

                <p class="mb-2">
                    Selamat datang, <?= h($nama_member) ?>!
                </p>

                <h1>
                    Belanja Kebutuhan Harian Jadi Lebih Mudah
                </h1>

                <p class="mt-3 mb-4">
                    Temukan sembako, makanan, minuman, dan kebutuhan rumah tangga
                    dengan mudah di Warung Pak Amin.
                </p>

                <a href="produk.php" class="btn hero-btn">
                    Mulai Belanja →
                </a>

            </div>

            <div class="col-lg-4 text-center">

                <img
                    src="../assets/logo-warung-pak-amin.png"
                    alt="Logo Warung Pak Amin"
                    class="hero-logo"
                >

            </div>

        </div>

    </div>

</section>


<!-- =========================
     KATEGORI PRODUK
========================= -->

<section class="container mt-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="section-title">
                Kategori Produk
            </h2>

            <p class="section-subtitle">
                Pilih kategori kebutuhan kamu
            </p>
        </div>

        <a href="produk.php" class="btn btn-outline-success">
            Lihat Semua
        </a>

    </div>

    <div class="row g-3">

        <?php if (empty($kategori_list)): ?>

            <div class="col-12">
                <div class="empty-state">
                    Belum ada kategori produk.
                </div>
            </div>

        <?php else: ?>

            <?php foreach ($kategori_list as $kategori): ?>

                <div class="col-6 col-md-4 col-lg-2">

                    <a
                        href="produk.php?kategori=<?= (int) $kategori["id_kategori"] ?>"
                        class="category-card"
                    >

                        <div class="category-icon">
                            <?= ikonKategori($kategori["nama_kategori"]) ?>
                        </div>

                        <div class="fw-semibold">
                            <?= h($kategori["nama_kategori"]) ?>
                        </div>

                    </a>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>


<!-- =========================
     PRODUK TERBARU
========================= -->

<section class="container mt-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h2 class="section-title">
                Produk Terbaru
            </h2>

            <p class="section-subtitle">
                Pilihan produk untuk kebutuhan sehari-hari
            </p>
        </div>

        <a href="produk.php" class="btn btn-outline-success">
            Lihat Semua
        </a>

    </div>

    <div class="row g-4">

        <?php if (empty($produk_list)): ?>

            <div class="col-12">

                <div class="empty-state">

                    <div style="font-size: 50px;">
                        📦
                    </div>

                    <h5 class="mt-3">
                        Belum Ada Produk
                    </h5>

                    <p>
                        Produk yang aktif akan tampil di halaman ini.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <?php foreach ($produk_list as $produk): ?>

                <?php
                $url_gambar = urlGambarProduk($produk["gambar"] ?? "");
                $stok_produk = (int) $produk["stok"];

                $nama_file_gambar = trim(
                    (string) ($produk["gambar"] ?? "")
                );

                $file_gambar_ada = (
                    $nama_file_gambar !== "" &&
                    is_file(
                        __DIR__ . "/../assets/uploads/produk/" .
                        basename($nama_file_gambar)
                    )
                );
                ?>

                <div class="col-6 col-md-4 col-lg-3">

                    <div class="card product-card">

                        <div class="product-image-wrapper">

                            <?php if ($file_gambar_ada): ?>

                                <img
                                    src="<?= h($url_gambar) ?>"
                                    alt="<?= h($produk["nama_produk"]) ?>"
                                    class="product-image"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div
                                    class="product-image-placeholder"
                                    title="Gambar belum tersedia"
                                >
                                    📦
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="card-body">

                            <div class="category-name">
                                <?= h($produk["nama_kategori"] ?? "Umum") ?>
                            </div>

                            <h3 class="product-name">
                                <?= h($produk["nama_produk"]) ?>
                            </h3>

                            <div class="product-price">
                                <?= rupiah($produk["harga_jual"]) ?>
                            </div>

                            <div class="product-stock">

                                <?php if ($stok_produk > 0): ?>

                                    Stok: <?= $stok_produk ?>
                                    <?= h($produk["satuan"] ?? "pcs") ?>

                                <?php else: ?>

                                    <span class="text-danger fw-semibold">
                                        Stok habis
                                    </span>

                                <?php endif; ?>

                            </div>

                            <a
                                href="detail_produk.php?id=<?= (int) $produk["id_produk"] ?>"
                                class="btn btn-product"
                            >
                                Lihat Produk
                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>


<!-- =========================
     FOOTER
========================= -->

<footer>

    <div class="container text-center">

        <h5 class="fw-bold">
            Warung Pak Amin
        </h5>

        <p>
            Belanja kebutuhan harian dengan mudah dan nyaman.
        </p>

        <p class="small mt-3">
            &copy; <?= date("Y") ?> Warung Pak Amin
        </p>

    </div>

</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>