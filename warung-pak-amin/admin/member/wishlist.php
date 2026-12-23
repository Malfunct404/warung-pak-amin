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
// PESAN
// =====================================================

$pesan = "";
$tipe_pesan = "";


// =====================================================
// TOGGLE WISHLIST
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["toggle_wishlist"])
) {

    $id_produk = intval(
        $_POST["id_produk"] ?? 0
    );


    if ($id_produk > 0) {

        // Cek apakah produk ada
        $cek_produk =
            mysqli_prepare(
                $koneksi,

                "SELECT
                    id_produk

                 FROM produk

                 WHERE id_produk = ?

                 LIMIT 1"
            );


        mysqli_stmt_bind_param(
            $cek_produk,
            "i",
            $id_produk
        );


        mysqli_stmt_execute(
            $cek_produk
        );


        $result_produk =
            mysqli_stmt_get_result(
                $cek_produk
            );


        $produk_ada =
            mysqli_fetch_assoc(
                $result_produk
            );


        mysqli_stmt_close(
            $cek_produk
        );


        if ($produk_ada) {

            // Cek wishlist
            $cek_wishlist =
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
                $cek_wishlist,
                "ii",
                $id_user,
                $id_produk
            );


            mysqli_stmt_execute(
                $cek_wishlist
            );


            $result_cek_wishlist =
                mysqli_stmt_get_result(
                    $cek_wishlist
                );


            $data_wishlist =
                mysqli_fetch_assoc(
                    $result_cek_wishlist
                );


            mysqli_stmt_close(
                $cek_wishlist
            );


            if ($data_wishlist) {

                // =========================
                // HAPUS DARI WISHLIST
                // =========================

                $id_wishlist =
                    intval(
                        $data_wishlist[
                            "id_wishlist"
                        ]
                    );


                $hapus =
                    mysqli_prepare(
                        $koneksi,

                        "DELETE FROM wishlist

                         WHERE id_wishlist = ?
                         AND id_user = ?"
                    );


                mysqli_stmt_bind_param(
                    $hapus,
                    "ii",
                    $id_wishlist,
                    $id_user
                );


                mysqli_stmt_execute(
                    $hapus
                );


                mysqli_stmt_close(
                    $hapus
                );


                $pesan =
                    "Produk berhasil dihapus dari wishlist.";

                $tipe_pesan =
                    "success";


            } else {

                // =========================
                // TAMBAH KE WISHLIST
                // =========================

                $tambah =
                    mysqli_prepare(
                        $koneksi,

                        "INSERT INTO wishlist
                        (
                            id_user,
                            id_produk
                        )

                        VALUES
                        (
                            ?,
                            ?
                        )"
                    );


                mysqli_stmt_bind_param(
                    $tambah,
                    "ii",
                    $id_user,
                    $id_produk
                );


                if (
                    mysqli_stmt_execute(
                        $tambah
                    )
                ) {

                    $pesan =
                        "Produk berhasil ditambahkan ke wishlist.";

                    $tipe_pesan =
                        "success";

                } else {

                    $pesan =
                        "Gagal menambahkan produk ke wishlist.";

                    $tipe_pesan =
                        "danger";
                }


                mysqli_stmt_close(
                    $tambah
                );
            }

        } else {

            $pesan =
                "Produk tidak ditemukan.";

            $tipe_pesan =
                "danger";
        }

    } else {

        $pesan =
            "Produk tidak valid.";

        $tipe_pesan =
            "danger";
    }
}


// =====================================================
// HAPUS WISHLIST
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["hapus_wishlist"])
) {

    $id_wishlist =
        intval(
            $_POST["id_wishlist"] ?? 0
        );


    if ($id_wishlist > 0) {

        $hapus =
            mysqli_prepare(
                $koneksi,

                "DELETE FROM wishlist

                 WHERE id_wishlist = ?
                 AND id_user = ?"
            );


        mysqli_stmt_bind_param(
            $hapus,
            "ii",
            $id_wishlist,
            $id_user
        );


        mysqli_stmt_execute(
            $hapus
        );


        mysqli_stmt_close(
            $hapus
        );


        $pesan =
            "Produk berhasil dihapus dari wishlist.";

        $tipe_pesan =
            "success";
    }
}


// =====================================================
// AMBIL DATA WISHLIST
// =====================================================

$query_wishlist =
    mysqli_prepare(
        $koneksi,

        "SELECT
            w.id_wishlist,
            w.id_produk,
            w.created_at,

            p.nama_produk,
            p.deskripsi,
            p.harga_jual,
            p.stok,
            p.satuan,
            p.gambar,
            p.status,

            k.nama_kategori

         FROM wishlist w

         INNER JOIN produk p
            ON w.id_produk = p.id_produk

         LEFT JOIN kategori k
            ON p.id_kategori = k.id_kategori

         WHERE w.id_user = ?

         ORDER BY w.id_wishlist DESC"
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
// JUMLAH NOTIFIKASI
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
        Wishlist - Warung Pak Amin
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

        .wishlist-card {
            border: 0;
            border-radius: 16px;
            overflow: hidden;

            height: 100%;

            box-shadow:
                0 4px 18px
                rgba(0,0,0,.06);

            transition: .25s;
        }

        .wishlist-card:hover {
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

        .empty-box {
            background: white;
            border-radius: 16px;
            padding: 70px 20px;
            text-align: center;

            box-shadow:
                0 4px 18px
                rgba(0,0,0,.05);
        }

        .heart {
            font-size: 65px;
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


                <li class="nav-item">

                    <a
                        class="nav-link active"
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
     CONTENT
===================================================== -->

<div class="container py-5">


    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                ❤️ Wishlist Saya
            </h2>

            <p class="text-muted mb-0">
                Produk favorit yang kamu simpan.
            </p>

        </div>


        <a
            href="produk.php"
            class="btn btn-success"
        >
            🛍️ Belanja Produk
        </a>

    </div>


    <!-- =================================================
         PESAN
    ================================================== -->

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


    <!-- =================================================
         WISHLIST KOSONG
    ================================================== -->

    <?php if (
        mysqli_num_rows(
            $result_wishlist
        ) === 0
    ): ?>


        <div class="empty-box">

            <div class="heart">
                ❤️
            </div>


            <h4 class="fw-bold mt-3">
                Wishlist masih kosong
            </h4>


            <p class="text-muted">
                Belum ada produk yang kamu simpan.
            </p>


            <a
                href="produk.php"
                class="btn btn-success"
            >
                🛍️ Mulai Belanja
            </a>

        </div>


    <?php else: ?>


        <!-- =================================================
             DAFTAR WISHLIST
        ================================================== -->

        <div class="row g-4">


            <?php

            while (
                $produk =
                mysqli_fetch_assoc(
                    $result_wishlist
                )
            ):

                $id_produk =
                    intval(
                        $produk[
                            "id_produk"
                        ]
                    );

            ?>


                <div
                    class="col-6 col-md-4 col-lg-3"
                >


                    <div
                        class="card wishlist-card"
                    >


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

                        <div
                            class="card-body d-flex flex-column"
                        >


                            <span
                                class="badge text-bg-success align-self-start mb-2"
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


                            <small
                                class="text-muted mb-3"
                            >

                                Stok:

                                <?php
                                echo intval(
                                    $produk[
                                        "stok"
                                    ]
                                );
                                ?>

                                <?php
                                echo htmlspecialchars(
                                    $produk[
                                        "satuan"
                                    ]
                                );
                                ?>

                            </small>


                            <!-- LIHAT PRODUK -->

                            <a
                                href="detail_produk.php?id=<?php
                                echo $id_produk;
                                ?>"
                                class="btn btn-success w-100 mb-2"
                            >

                                👁️ Lihat Produk

                            </a>


                            <!-- HAPUS -->

                            <form
                                method="POST"
                            >

                                <input
                                    type="hidden"
                                    name="id_wishlist"
                                    value="<?php
                                    echo intval(
                                        $produk[
                                            "id_wishlist"
                                        ]
                                    );
                                    ?>"
                                >


                                <button
                                    type="submit"
                                    name="hapus_wishlist"
                                    class="btn btn-outline-danger w-100"
                                    onclick="return confirm('Hapus produk ini dari wishlist?')"
                                >

                                    🗑️ Hapus Wishlist

                                </button>

                            </form>


                        </div>

                    </div>

                </div>


            <?php endwhile; ?>


        </div>


    <?php endif; ?>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>