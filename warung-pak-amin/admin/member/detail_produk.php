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
// ID USER
// =====================================================

$id_user = intval(
    $_SESSION["id_user"]
);


// =====================================================
// ID PRODUK
// =====================================================

$id_produk = intval(
    $_GET["id"] ?? 0
);


if ($id_produk <= 0) {

    header(
        "Location: produk.php"
    );

    exit;
}


// =====================================================
// AMBIL PRODUK
// =====================================================

$query =
    mysqli_prepare(
        $koneksi,

        "SELECT
            p.id_produk,
            p.id_kategori,
            p.nama_produk,
            p.deskripsi,
            p.harga_jual,
            p.stok,
            p.satuan,
            p.gambar,
            p.status,

            k.nama_kategori

         FROM produk p

         LEFT JOIN kategori k
            ON p.id_kategori =
               k.id_kategori

         WHERE p.id_produk = ?
         AND p.status = 'aktif'

         LIMIT 1"
    );


mysqli_stmt_bind_param(
    $query,
    "i",
    $id_produk
);


mysqli_stmt_execute(
    $query
);


$result =
    mysqli_stmt_get_result(
        $query
    );


$produk =
    mysqli_fetch_assoc(
        $result
    );


mysqli_stmt_close(
    $query
);


if (!$produk) {

    header(
        "Location: produk.php"
    );

    exit;
}


// =====================================================
// PROSES TAMBAH KERANJANG
// =====================================================

$pesan = "";
$tipe_pesan = "";


if (
    isset(
        $_POST["tambah_keranjang"]
    )
) {

    $jumlah =
        intval(
            $_POST["jumlah"] ?? 0
        );


    if ($jumlah <= 0) {

        $pesan =
            "Jumlah produk harus lebih dari 0.";

        $tipe_pesan =
            "danger";

    } elseif (
        $jumlah >
        intval(
            $produk["stok"]
        )
    ) {

        $pesan =
            "Jumlah melebihi stok yang tersedia.";

        $tipe_pesan =
            "danger";

    } else {

        // Cek apakah sudah ada di keranjang
        $cek =
            mysqli_prepare(
                $koneksi,

                "SELECT
                    id_keranjang,
                    jumlah

                 FROM keranjang

                 WHERE id_user = ?
                 AND id_produk = ?

                 LIMIT 1"
            );


        mysqli_stmt_bind_param(
            $cek,
            "ii",
            $id_user,
            $id_produk
        );


        mysqli_stmt_execute(
            $cek
        );


        $hasil_cek =
            mysqli_stmt_get_result(
                $cek
            );


        $keranjang =
            mysqli_fetch_assoc(
                $hasil_cek
            );


        mysqli_stmt_close(
            $cek
        );


        if ($keranjang) {

            $jumlah_baru =
                intval(
                    $keranjang[
                        "jumlah"
                    ]
                ) +
                $jumlah;


            // Jangan sampai melebihi stok
            if (
                $jumlah_baru >
                intval(
                    $produk[
                        "stok"
                    ]
                )
            ) {

                $pesan =
                    "Jumlah di keranjang akan melebihi stok tersedia.";

                $tipe_pesan =
                    "danger";

            } else {

                $update =
                    mysqli_prepare(
                        $koneksi,

                        "UPDATE keranjang

                         SET jumlah = ?

                         WHERE id_keranjang = ?"
                    );


                mysqli_stmt_bind_param(
                    $update,
                    "ii",
                    $jumlah_baru,
                    $keranjang[
                        "id_keranjang"
                    ]
                );


                mysqli_stmt_execute(
                    $update
                );


                mysqli_stmt_close(
                    $update
                );


                $pesan =
                    "Produk berhasil ditambahkan ke keranjang.";

                $tipe_pesan =
                    "success";
            }


        } else {

            // Produk belum ada di keranjang
            $insert =
                mysqli_prepare(
                    $koneksi,

                    "INSERT INTO keranjang
                    (
                        id_user,
                        id_produk,
                        jumlah
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?
                    )"
                );


            mysqli_stmt_bind_param(
                $insert,
                "iii",
                $id_user,
                $id_produk,
                $jumlah
            );


            if (
                mysqli_stmt_execute(
                    $insert
                )
            ) {

                $pesan =
                    "Produk berhasil ditambahkan ke keranjang.";

                $tipe_pesan =
                    "success";

            } else {

                $pesan =
                    "Gagal menambahkan produk ke keranjang.";

                $tipe_pesan =
                    "danger";
            }


            mysqli_stmt_close(
                $insert
            );
        }
    }
}


// =====================================================
// CEK WISHLIST
// =====================================================

$query_wishlist =
    mysqli_prepare(
        $koneksi,

        "SELECT
            id_wishlist

         FROM wishlist

         WHERE id_user = ?
         AND id_produk = ?

         LIMIT 1"
    );


mysqli_stmt_bind_param(
    $query_wishlist,
    "ii",
    $id_user,
    $id_produk
);


mysqli_stmt_execute(
    $query_wishlist
);


$result_wishlist =
    mysqli_stmt_get_result(
        $query_wishlist
);


$data_wishlist =
    mysqli_fetch_assoc(
        $result_wishlist
    );


$sudah_wishlist =
    $data_wishlist ? true : false;


mysqli_stmt_close(
    $query_wishlist
);


// =====================================================
// JUMLAH WISHLIST
// =====================================================

$query_wishlist_count =
    mysqli_prepare(
        $koneksi,

        "SELECT
            COUNT(*) AS total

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
        $data_wishlist_count[
            "total"
        ]
    );


mysqli_stmt_close(
    $query_wishlist_count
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
// JUMLAH NOTIFIKASI BELUM DIBACA
// =====================================================

$total_notifikasi = 0;


$query_notifikasi =
    mysqli_prepare(
        $koneksi,

        "SELECT
            COUNT(*) AS total

         FROM notifikasi

         WHERE id_user = ?
         AND status = 'belum dibaca'"
    );


if ($query_notifikasi) {

    mysqli_stmt_bind_param(
        $query_notifikasi,
        "i",
        $id_user
    );


    mysqli_stmt_execute(
        $query_notifikasi
    );


    $result_notifikasi =
        mysqli_stmt_get_result(
            $query_notifikasi
        );


    if ($result_notifikasi) {

        $data_notifikasi =
            mysqli_fetch_assoc(
                $result_notifikasi
            );


        if ($data_notifikasi) {

            $total_notifikasi =
                intval(
                    $data_notifikasi[
                        "total"
                    ]
                );
        }
    }


    mysqli_stmt_close(
        $query_notifikasi
    );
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

        <?php
        echo htmlspecialchars(
            $produk[
                "nama_produk"
            ]
        );
        ?>

        - Warung Pak Amin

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

        .product-detail {
            background: white;
            border-radius: 20px;
            padding: 30px;

            box-shadow:
                0 4px 20px
                rgba(0,0,0,.06);
        }

        .product-image {
            width: 100%;
            max-height: 500px;
            object-fit: contain;
            border-radius: 16px;
            background: #f1f3f5;
        }

        .product-placeholder {
            height: 450px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 16px;

            background:
                linear-gradient(
                    135deg,
                    #e9f7ef,
                    #dff3e8
                );

            color: #198754;

            font-size: 100px;
        }

        .price {
            font-size: 30px;
            font-weight: 700;
            color: #198754;
        }

        .description {
            white-space: pre-line;
            color: #666;
            line-height: 1.8;
        }

        .stock-box {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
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

        .wishlist-button {
            min-width: 55px;
            font-size: 20px;
        }

        .wishlist-active {
            background: #dc3545;
            border-color: #dc3545;
            color: white;
        }

        .wishlist-active:hover {
            background: #bb2d3b;
            border-color: #b02a37;
            color: white;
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
                        class="nav-link"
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

                        <?php if (
                            $total_cart > 0
                        ): ?>

                            <span
                                class="badge rounded-pill bg-warning text-dark"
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

                        <?php if (
                            $total_wishlist > 0
                        ): ?>

                            <span
                                class="badge rounded-pill bg-danger"
                            >
                                <?php
                                echo $total_wishlist;
                                ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


                <!-- PESANAN -->

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="pesanan.php"
                    >
                        Pesanan
                    </a>

                </li>


                <!-- NOTIFIKASI -->

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="notifikasi.php"
                    >

                        🔔 Notifikasi

                        <?php if (
                            $total_notifikasi > 0
                        ): ?>

                            <span
                                class="badge rounded-pill bg-danger"
                            >
                                <?php
                                echo $total_notifikasi;
                                ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


                <!-- PROFIL -->

                <li class="nav-item">

                    <a
                        class="nav-link"
                        href="profil.php"
                    >
                        Profil
                    </a>

                </li>


                <!-- LOGOUT -->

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
     CONTENT
===================================================== -->

<div class="container py-5">


    <a
        href="produk.php"
        class="btn btn-outline-secondary mb-4"
    >
        ← Kembali ke Produk
    </a>


    <!-- ALERT -->

    <?php if (
        !empty($pesan)
    ): ?>

        <div
            class="alert alert-<?php echo $tipe_pesan; ?> alert-dismissible fade show"
        >

            <?php
            echo htmlspecialchars(
                $pesan
            );
            ?>


            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <div class="product-detail">


        <div class="row g-5 align-items-center">


            <!-- =================================================
                 GAMBAR
            ================================================== -->

            <div class="col-lg-6">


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


            </div>


            <!-- =================================================
                 INFORMASI
            ================================================== -->

            <div class="col-lg-6">


                <span class="badge text-bg-success mb-3">

                    <?php
                    echo htmlspecialchars(
                        $produk[
                            "nama_kategori"
                        ] ??
                        "Umum"
                    );
                    ?>

                </span>


                <h1 class="fw-bold mb-3">

                    <?php
                    echo htmlspecialchars(
                        $produk[
                            "nama_produk"
                        ]
                    );
                    ?>

                </h1>


                <div class="price mb-3">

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

                    <small class="fs-6 text-muted">

                        /

                        <?php
                        echo htmlspecialchars(
                            $produk[
                                "satuan"
                            ]
                        );
                        ?>

                    </small>

                </div>


                <!-- STOK -->

                <div class="stock-box mb-4">

                    <div class="d-flex justify-content-between">

                        <span>
                            Stok tersedia
                        </span>

                        <strong
                            class="<?php
                            echo intval(
                                $produk[
                                    "stok"
                                ]
                            ) > 0
                                ? "text-success"
                                : "text-danger";
                            ?>"
                        >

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

                        </strong>

                    </div>

                </div>


                <!-- DESKRIPSI -->

                <h6 class="fw-bold">
                    Deskripsi
                </h6>


                <div class="description mb-4">

                    <?php

                    if (
                        !empty(
                            $produk[
                                "deskripsi"
                            ]
                        )
                    ) {

                        echo htmlspecialchars(
                            $produk[
                                "deskripsi"
                            ]
                        );

                    } else {

                        echo "Belum ada deskripsi produk.";

                    }

                    ?>

                </div>


                <!-- =================================================
                     WISHLIST
                ================================================== -->

                <div class="mb-4">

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
                                "detail_produk.php?id=" .
                                $id_produk
                            );
                            ?>"
                        >

                        <button
                            type="submit"
                            class="btn
                            <?php
                            echo $sudah_wishlist
                                ? 'wishlist-active'
                                : 'btn-outline-danger';
                            ?>
                            wishlist-button"
                        >

                            <?php
                            echo $sudah_wishlist
                                ? '❤️'
                                : '🤍';
                            ?>

                            <?php
                            echo $sudah_wishlist
                                ? ' Hapus dari Wishlist'
                                : ' Tambah ke Wishlist';
                            ?>

                        </button>

                    </form>

                </div>


                <!-- =================================================
                     TAMBAH KERANJANG
                ================================================== -->

                <?php if (
                    intval(
                        $produk[
                            "stok"
                        ]
                    ) > 0
                ): ?>


                    <form
                        method="POST"
                        class="row g-2"
                    >


                        <div class="col-sm-4">

                            <label
                                class="form-label"
                            >
                                Jumlah
                            </label>


                            <input
                                type="number"
                                name="jumlah"
                                class="form-control"
                                value="1"
                                min="1"
                                max="<?php
                                echo intval(
                                    $produk[
                                        "stok"
                                    ]
                                );
                                ?>"
                                required
                            >

                        </div>


                        <div class="col-sm-8 d-flex align-items-end">

                            <button
                                type="submit"
                                name="tambah_keranjang"
                                class="btn btn-success btn-lg w-100"
                            >

                                🛒 Tambah ke Keranjang

                            </button>

                        </div>


                    </form>


                <?php else: ?>


                    <button
                        type="button"
                        class="btn btn-secondary btn-lg w-100"
                        disabled
                    >

                        Stok Habis

                    </button>


                <?php endif; ?>


            </div>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>