<?php

session_start();

require_once "../config/koneksi.php";


// =====================================================
// PROTEKSI MEMBER
// =====================================================

if (
    !isset($_SESSION["login"]) ||
    $_SESSION["role"] !== "member"
) {
    header("Location: ../login.php");
    exit;
}


// =====================================================
// FILTER
// =====================================================

$keyword = trim(
    $_GET["keyword"] ?? ""
);

$id_kategori = intval(
    $_GET["kategori"] ?? 0
);


// =====================================================
// ID USER
// =====================================================

$id_user = intval(
    $_SESSION["id_user"]
);


// =====================================================
// AMBIL KATEGORI
// =====================================================

$query_kategori = mysqli_query(
    $koneksi,
    "SELECT
        id_kategori,
        nama_kategori
     FROM kategori
     ORDER BY nama_kategori ASC"
);


// =====================================================
// QUERY PRODUK
// =====================================================

$sql = "

    SELECT
        p.id_produk,
        p.id_kategori,
        p.nama_produk,
        p.deskripsi,
        p.harga_modal,
        p.harga_jual,
        p.stok,
        p.stok_minimum,
        p.satuan,
        p.gambar,
        p.status,

        k.nama_kategori

    FROM produk p

    LEFT JOIN kategori k
        ON p.id_kategori = k.id_kategori

    WHERE p.status = 'aktif'

";


$params = [];
$types = "";


// =====================================================
// SEARCH
// =====================================================

if ($keyword !== "") {

    $sql .= "

        AND (
            p.nama_produk LIKE ?
            OR p.deskripsi LIKE ?
            OR k.nama_kategori LIKE ?
        )

    ";

    $like =
        "%" .
        $keyword .
        "%";

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    $types .= "sss";
}


// =====================================================
// FILTER KATEGORI
// =====================================================

if ($id_kategori > 0) {

    $sql .= "
        AND p.id_kategori = ?
    ";

    $params[] =
        $id_kategori;

    $types .= "i";
}


$sql .= "

    ORDER BY
        p.id_produk DESC

";


$query_produk =
    mysqli_prepare(
        $koneksi,
        $sql
    );


if (
    count($params) > 0
) {

    mysqli_stmt_bind_param(
        $query_produk,
        $types,
        ...$params
    );
}


mysqli_stmt_execute(
    $query_produk
);


$result_produk =
    mysqli_stmt_get_result(
        $query_produk
    );


// =====================================================
// JUMLAH KERANJANG
// =====================================================

$query_cart =
    mysqli_prepare(
        $koneksi,

        "SELECT
            COALESCE(
                SUM(jumlah),
                0
            ) AS total

         FROM keranjang

         WHERE id_user = ?"
    );


mysqli_stmt_bind_param(
    $query_cart,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $query_cart
);


$result_cart =
    mysqli_stmt_get_result(
        $query_cart
    );


$data_cart =
    mysqli_fetch_assoc(
        $result_cart
    );


$total_cart =
    intval(
        $data_cart["total"]
    );


mysqli_stmt_close(
    $query_cart
);


// =====================================================
// WISHLIST USER
// =====================================================

// Ambil semua produk yang sudah masuk wishlist
$wishlist_ids = [];

$query_wishlist =
    mysqli_prepare(
        $koneksi,

        "SELECT id_produk
         FROM wishlist
         WHERE id_user = ?"
    );


mysqli_stmt_bind_param(
    $query_wishlist,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $query_wishlist
);


$result_wishlist =
    mysqli_stmt_get_result(
        $query_wishlist
    );


while (
    $wishlist =
    mysqli_fetch_assoc(
        $result_wishlist
    )
) {

    $wishlist_ids[] =
        intval(
            $wishlist["id_produk"]
        );
}


mysqli_stmt_close(
    $query_wishlist
);


// =====================================================
// JUMLAH WISHLIST
// =====================================================

$query_wishlist_count =
    mysqli_prepare(
        $koneksi,

        "SELECT COUNT(*) AS total
         FROM wishlist
         WHERE id_user = ?"
    );


mysqli_stmt_bind_param(
    $query_wishlist_count,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $query_wishlist_count
);


$result_wishlist_count =
    mysqli_stmt_get_result(
        $query_wishlist_count
    );


$data_wishlist_count =
    mysqli_fetch_assoc(
        $result_wishlist_count
    );


$total_wishlist =
    intval(
        $data_wishlist_count["total"]
    );


mysqli_stmt_close(
    $query_wishlist_count
);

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
        Produk - Warung Pak Amin
    </title>


    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >


    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet"
    >


    <style>

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f6f8f7;
        }

        .navbar {
            background: #198754;
        }

        .navbar-brand {
            font-weight: 700;
        }

        .hero {
            background:
                linear-gradient(
                    135deg,
                    #198754,
                    #20a36a
                );

            color: white;

            padding:
                45px 0;

            margin-bottom: 30px;
        }

        .product-card {
            border: 0;
            border-radius: 16px;
            overflow: hidden;

            height: 100%;

            box-shadow:
                0 4px 18px
                rgba(0,0,0,.06);

            transition:
                .25s;

            position: relative;
        }

        .product-card:hover {
            transform:
                translateY(-5px);

            box-shadow:
                0 8px 25px
                rgba(0,0,0,.10);
        }

        .product-image {
            width: 100%;
            height: 210px;
            object-fit: cover;
            background: #e9ecef;
        }

        .product-placeholder {
            height: 210px;

            display: flex;
            align-items: center;
            justify-content: center;

            background:
                linear-gradient(
                    135deg,
                    #e9f7ef,
                    #dff3e8
                );

            color: #198754;

            font-size: 55px;
        }

        .price {
            color: #198754;
            font-size: 19px;
            font-weight: 700;
        }

        .category {
            font-size: 12px;
        }

        .navbar .nav-link {
            color: rgba(
                255,
                255,
                255,
                .9
            );
        }

        .navbar .nav-link:hover {
            color: white;
        }

        .cart-badge {
            font-size: 10px;
        }

        .wishlist-badge {
            font-size: 10px;
        }

        .wishlist-button {
            position: absolute;
            top: 10px;
            right: 10px;

            width: 40px;
            height: 40px;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            border: 0;

            background: white;

            box-shadow:
                0 3px 10px
                rgba(0,0,0,.15);

            font-size: 20px;

            z-index: 5;

            transition: .2s;
        }

        .wishlist-button:hover {
            transform: scale(1.1);
        }

        .wishlist-active {
            background: #dc3545;
            color: white;
        }

        .empty-box {
            background: white;
            border-radius: 16px;
            padding: 60px 20px;
            text-align: center;
        }

    </style>

</head>


<body>


<!-- =====================================================
     NAVBAR
===================================================== -->

<nav class="navbar navbar-expand-lg navbar-dark">

    <div class="container">

        <a
            class="navbar-brand"
            href="home.php"
        >
            🛒 Warung Pak Amin
        </a>


        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarMenu"
        >

            <span class="navbar-toggler-icon"></span>

        </button>


        <div
            class="collapse navbar-collapse"
            id="navbarMenu"
        >

            <ul class="navbar-nav ms-auto align-items-lg-center">


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="home.php"
                    >
                        Home
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link active"
                        href="produk.php"
                    >
                        Produk
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="keranjang.php"
                    >

                        🛒 Keranjang

                        <?php if ($total_cart > 0): ?>

                            <span
                                class="badge rounded-pill bg-warning text-dark cart-badge"
                            >
                                <?php
                                echo $total_cart;
                                ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


                <!-- WISHLIST -->

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="wishlist.php"
                    >

                        ❤️ Wishlist

                        <?php if ($total_wishlist > 0): ?>

                            <span
                                class="badge rounded-pill bg-danger wishlist-badge"
                            >
                                <?php
                                echo $total_wishlist;
                                ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="pesanan.php"
                    >
                        Pesanan
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="notifikasi.php"
                    >
                        🔔 Notifikasi
                    </a>

                </li>


                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="profil.php"
                    >
                        Profil
                    </a>

                </li>


                <li class="nav-item ms-lg-2">

                    <a
                        class="btn btn-light btn-sm"
                        href="../logout.php"
                        onclick="return confirm('Yakin ingin logout?')"
                    >
                        Logout
                    </a>

                </li>


            </ul>

        </div>

    </div>

</nav>


<!-- =====================================================
     HERO
===================================================== -->

<section class="hero">

    <div class="container">

        <h2 class="fw-bold">
            Produk Warung Pak Amin 🛍️
        </h2>

        <p class="mb-0">
            Pilih kebutuhan sehari-hari kamu dengan mudah.
        </p>

    </div>

</section>


<!-- =====================================================
     CONTENT
===================================================== -->

<div class="container pb-5">


    <!-- SEARCH -->

    <div class="bg-white rounded-4 p-3 mb-4 shadow-sm">

        <form
            method="GET"
            class="row g-2"
        >

            <div class="col-md-6">

                <input
                    type="text"
                    name="keyword"
                    class="form-control"
                    placeholder="Cari produk..."
                    value="<?php
                    echo htmlspecialchars(
                        $keyword
                    );
                    ?>"
                >

            </div>


            <div class="col-md-4">

                <select
                    name="kategori"
                    class="form-select"
                >

                    <option value="0">
                        Semua Kategori
                    </option>


                    <?php

                    while (
                        $kategori =
                        mysqli_fetch_assoc(
                            $query_kategori
                        )
                    ):

                    ?>

                        <option
                            value="<?php
                            echo $kategori[
                                "id_kategori"
                            ];
                            ?>"
                            <?php
                            echo $id_kategori ===
                                intval(
                                    $kategori[
                                        "id_kategori"
                                    ]
                                )
                                ? "selected"
                                : "";
                            ?>
                        >

                            <?php
                            echo htmlspecialchars(
                                $kategori[
                                    "nama_kategori"
                                ]
                            );
                            ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>


            <div class="col-md-2">

                <button
                    type="submit"
                    class="btn btn-success w-100"
                >
                    🔍 Cari
                </button>

            </div>

        </form>

    </div>


    <!-- JUMLAH HASIL -->

    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>

            <h5 class="fw-bold mb-1">
                Semua Produk
            </h5>

            <small class="text-muted">

                Menampilkan

                <?php
                echo mysqli_num_rows(
                    $result_produk
                );
                ?>

                produk

            </small>

        </div>


        <?php if (
            $keyword !== "" ||
            $id_kategori > 0
        ): ?>

            <a
                href="produk.php"
                class="btn btn-outline-secondary btn-sm"
            >
                Reset Filter
            </a>

        <?php endif; ?>

    </div>


    <!-- =================================================
         PRODUK
    ================================================== -->

    <?php if (
        mysqli_num_rows(
            $result_produk
        ) > 0
    ): ?>


        <div class="row g-4">


            <?php

            while (
                $produk =
                mysqli_fetch_assoc(
                    $result_produk
                )
            ):

                $id_produk =
                    intval(
                        $produk["id_produk"]
                    );

                $sudah_wishlist =
                    in_array(
                        $id_produk,
                        $wishlist_ids
                    );

            ?>


                <div class="col-6 col-md-4 col-lg-3">


                    <div class="card product-card">


                        <!-- TOMBOL WISHLIST -->

                        <form
                            method="POST"
                            action="wishlist.php"
                        >

                            <input
                                type="hidden"
                                name="id_produk"
                                value="<?php
                                echo $id_produk;
                                ?>"
                            >

                            <input
                                type="hidden"
                                name="toggle_wishlist"
                                value="1"
                            >

                            <input
                                type="hidden"
                                name="redirect"
                                value="<?php
                                echo htmlspecialchars(
                                    $_SERVER["REQUEST_URI"]
                                );
                                ?>"
                            >

                            <button
                                type="submit"
                                class="wishlist-button
                                <?php
                                echo $sudah_wishlist
                                    ? 'wishlist-active'
                                    : '';
                                ?>"
                                title="<?php
                                echo $sudah_wishlist
                                    ? 'Hapus dari wishlist'
                                    : 'Tambah ke wishlist';
                                ?>"
                            >

                                <?php
                                echo $sudah_wishlist
                                    ? '❤️'
                                    : '🤍';
                                ?>

                            </button>

                        </form>


                        <!-- GAMBAR -->

                        <?php if (
                            !empty(
                                $produk[
                                    "gambar"
                                ]
                            )
                        ): ?>

                            <img
                                src="../assets/uploads/produk/<?php
                                echo htmlspecialchars(
                                    $produk[
                                        "gambar"
                                    ]
                                );
                                ?>"
                                class="product-image"
                                alt="<?php
                                echo htmlspecialchars(
                                    $produk[
                                        "nama_produk"
                                    ]
                                );
                                ?>"
                            >

                        <?php else: ?>

                            <div class="product-placeholder">

                                🛍️

                            </div>

                        <?php endif; ?>


                        <!-- BODY -->

                        <div class="card-body d-flex flex-column">


                            <span
                                class="badge text-bg-success category align-self-start mb-2"
                            >

                                <?php
                                echo htmlspecialchars(
                                    $produk[
                                        "nama_kategori"
                                    ] ??
                                    "Umum"
                                );
                                ?>

                            </span>


                            <h6 class="fw-bold">

                                <?php
                                echo htmlspecialchars(
                                    $produk[
                                        "nama_produk"
                                    ]
                                );
                                ?>

                            </h6>


                            <div class="price mb-1">

                                Rp

                                <?php
                                echo number_format(
                                    $produk[
                                        "harga_jual"
                                    ],
                                    0,
                                    ",",
                                    "."
                                );
                                ?>

                            </div>


                            <small class="text-muted mb-3">

                                Stok:

                                <?php
                                echo $produk[
                                    "stok"
                                ];
                                ?>

                                <?php
                                echo htmlspecialchars(
                                    $produk[
                                        "satuan"
                                    ]
                                );
                                ?>

                            </small>


                            <a
                                href="detail_produk.php?id=<?php
                                echo $id_produk;
                                ?>"
                                class="btn btn-success mt-auto"
                            >
                                Lihat Produk
                            </a>


                        </div>

                    </div>

                </div>


            <?php endwhile; ?>


        </div>


    <?php else: ?>


        <div class="empty-box">

            <div
                style="font-size: 60px;"
            >
                🔍
            </div>

            <h5 class="fw-bold mt-3">
                Produk tidak ditemukan
            </h5>

            <p class="text-muted">
                Coba gunakan kata kunci atau kategori lain.
            </p>

            <a
                href="produk.php"
                class="btn btn-success"
            >
                Lihat Semua Produk
            </a>

        </div>


    <?php endif; ?>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>