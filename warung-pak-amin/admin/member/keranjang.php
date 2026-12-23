<?php

session_start();
require_once "navbar.php";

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


$id_user = intval(
    $_SESSION["id_user"]
);


$pesan = "";
$tipe_pesan = "";


// =====================================================
// UPDATE JUMLAH
// =====================================================

if (
    isset($_POST["update_jumlah"])
) {

    $id_keranjang =
        intval(
            $_POST["id_keranjang"] ?? 0
        );

    $jumlah =
        intval(
            $_POST["jumlah"] ?? 0
        );


    if (
        $id_keranjang <= 0 ||
        $jumlah <= 0
    ) {

        $pesan =
            "Jumlah produk tidak valid.";

        $tipe_pesan =
            "danger";

    } else {

        // Pastikan keranjang milik user
        $query =
            mysqli_prepare(
                $koneksi,

                "SELECT
                    k.id_keranjang,
                    p.stok

                 FROM keranjang k

                 JOIN produk p
                    ON k.id_produk =
                       p.id_produk

                 WHERE k.id_keranjang = ?
                 AND k.id_user = ?

                 LIMIT 1"
            );


        mysqli_stmt_bind_param(
            $query,
            "ii",
            $id_keranjang,
            $id_user
        );


        mysqli_stmt_execute(
            $query
        );


        $result =
            mysqli_stmt_get_result(
                $query
            );


        $data =
            mysqli_fetch_assoc(
                $result
            );


        mysqli_stmt_close(
            $query
        );


        if (!$data) {

            $pesan =
                "Data keranjang tidak ditemukan.";

            $tipe_pesan =
                "danger";

        } elseif (
            $jumlah >
            intval(
                $data["stok"]
            )
        ) {

            $pesan =
                "Jumlah melebihi stok produk.";

            $tipe_pesan =
                "danger";

        } else {

            $update =
                mysqli_prepare(
                    $koneksi,

                    "UPDATE keranjang

                     SET jumlah = ?

                     WHERE id_keranjang = ?
                     AND id_user = ?"
                );


            mysqli_stmt_bind_param(
                $update,
                "iii",
                $jumlah,
                $id_keranjang,
                $id_user
            );


            mysqli_stmt_execute(
                $update
            );


            mysqli_stmt_close(
                $update
            );


            $pesan =
                "Jumlah produk berhasil diperbarui.";

            $tipe_pesan =
                "success";
        }
    }
}


// =====================================================
// HAPUS PRODUK
// =====================================================

if (
    isset($_POST["hapus"])
) {

    $id_keranjang =
        intval(
            $_POST[
                "id_keranjang"
            ] ?? 0
        );


    if (
        $id_keranjang > 0
    ) {

        $delete =
            mysqli_prepare(
                $koneksi,

                "DELETE FROM keranjang

                 WHERE id_keranjang = ?
                 AND id_user = ?"
            );


        mysqli_stmt_bind_param(
            $delete,
            "ii",
            $id_keranjang,
            $id_user
        );


        mysqli_stmt_execute(
            $delete
        );


        mysqli_stmt_close(
            $delete
        );


        $pesan =
            "Produk berhasil dihapus dari keranjang.";

        $tipe_pesan =
            "success";
    }
}


// =====================================================
// AMBIL DATA KERANJANG
// =====================================================

$query_cart =
    mysqli_prepare(
        $koneksi,

        "SELECT

            k.id_keranjang,
            k.id_produk,
            k.jumlah,

            p.nama_produk,
            p.harga_jual,
            p.stok,
            p.satuan,
            p.gambar,

            kat.nama_kategori

         FROM keranjang k

         JOIN produk p
            ON k.id_produk =
               p.id_produk

         LEFT JOIN kategori kat
            ON p.id_kategori =
               kat.id_kategori

         WHERE k.id_user = ?

         ORDER BY
            k.id_keranjang DESC"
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


// =====================================================
// TOTAL
// =====================================================

$total_belanja = 0;

$jumlah_item = 0;


// Kita simpan data ke array supaya bisa digunakan
// beberapa kali pada halaman.

$data_keranjang = [];


while (
    $item =
    mysqli_fetch_assoc(
        $result_cart
    )
) {

    $subtotal =
        floatval(
            $item["harga_jual"]
        ) *
        intval(
            $item["jumlah"]
        );


    $item["subtotal"] =
        $subtotal;


    $data_keranjang[] =
        $item;


    $total_belanja +=
        $subtotal;


    $jumlah_item +=
        intval(
            $item["jumlah"]
        );
}


mysqli_stmt_close(
    $query_cart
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
        Keranjang - Warung Pak Amin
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

        .page-title {
            font-weight: 700;
        }

        .cart-card {
            background: white;
            border-radius: 16px;
            box-shadow:
                0 4px 18px
                rgba(0,0,0,.05);
            overflow: hidden;
        }

        .cart-item {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .cart-item:last-child {
            border-bottom: 0;
        }

        .product-image {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 12px;
            background: #e9ecef;
        }

        .product-placeholder {
            width: 90px;
            height: 90px;
            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #e9f7ef;

            font-size: 35px;
            color: #198754;
        }

        .product-name {
            font-weight: 600;
        }

        .price {
            color: #198754;
            font-weight: 700;
        }

        .summary-card {
            background: white;
            border-radius: 16px;
            padding: 24px;

            box-shadow:
                0 4px 18px
                rgba(0,0,0,.05);

            position: sticky;
            top: 20px;
        }

        .total {
            font-size: 25px;
            color: #198754;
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

        @media (max-width: 768px) {

            .cart-item {
                padding: 15px;
            }

            .product-image,
            .product-placeholder {
                width: 70px;
                height: 70px;
            }

        }

    </style>

</head>


<body>




<!-- =====================================================
     CONTENT
===================================================== -->

<div class="container py-5">


    <div class="mb-4">

        <h3 class="page-title">
            🛒 Keranjang Belanja
        </h3>

        <p class="text-muted mb-0">
            Periksa produk sebelum melanjutkan checkout.
        </p>

    </div>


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


    <?php if (
        count($data_keranjang) > 0
    ): ?>


        <div class="row g-4">


            <!-- =================================================
                 DAFTAR PRODUK
            ================================================== -->

            <div class="col-lg-8">


                <div class="cart-card">


                    <div class="p-3 border-bottom">

                        <strong>

                            <?php
                            echo $jumlah_item;
                            ?>

                            item dalam keranjang

                        </strong>

                    </div>


                    <?php
                    foreach (
                        $data_keranjang
                        as $item
                    ):
                    ?>


                        <div class="cart-item">


                            <div class="row align-items-center g-3">


                                <!-- GAMBAR -->

                                <div class="col-auto">


                                    <?php if (
                                        !empty(
                                            $item[
                                                "gambar"
                                            ]
                                        )
                                    ): ?>

                                        <img
                                            src="../assets/uploads/produk/<?php
                                            echo htmlspecialchars(
                                                $item[
                                                    "gambar"
                                                ]
                                            );
                                            ?>"
                                            class="product-image"
                                            alt="<?php
                                            echo htmlspecialchars(
                                                $item[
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


                                <!-- PRODUK -->

                                <div class="col">


                                    <div class="product-name">

                                        <?php
                                        echo htmlspecialchars(
                                            $item[
                                                "nama_produk"
                                            ]
                                        );
                                        ?>

                                    </div>


                                    <small class="text-muted">

                                        <?php
                                        echo htmlspecialchars(
                                            $item[
                                                "nama_kategori"
                                            ] ??
                                            "Umum"
                                        );
                                        ?>

                                    </small>


                                    <div class="price mt-1">

                                        Rp
                                        <?php
                                        echo number_format(
                                            $item[
                                                "harga_jual"
                                            ],
                                            0,
                                            ",",
                                            "."
                                        );
                                        ?>

                                        /
                                        <?php
                                        echo htmlspecialchars(
                                            $item[
                                                "satuan"
                                            ]
                                        );
                                        ?>

                                    </div>


                                    <small class="text-muted">

                                        Stok tersedia:
                                        <?php
                                        echo $item[
                                            "stok"
                                        ];
                                        ?>

                                    </small>


                                </div>


                                <!-- JUMLAH -->

                                <div class="col-md-3">


                                    <form
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_keranjang"
                                            value="<?php
                                            echo $item[
                                                "id_keranjang"
                                            ];
                                            ?>"
                                        >


                                        <label
                                            class="form-label small"
                                        >
                                            Jumlah
                                        </label>


                                        <div class="input-group">


                                            <input
                                                type="number"
                                                name="jumlah"
                                                class="form-control"
                                                value="<?php
                                                echo $item[
                                                    "jumlah"
                                                ];
                                                ?>"
                                                min="1"
                                                max="<?php
                                                echo $item[
                                                    "stok"
                                                ];
                                                ?>"
                                                required
                                            >


                                            <button
                                                type="submit"
                                                name="update_jumlah"
                                                class="btn btn-outline-success"
                                            >
                                                ↻
                                            </button>


                                        </div>


                                    </form>


                                </div>


                                <!-- SUBTOTAL -->

                                <div class="col-md-2 text-md-end">


                                    <small class="text-muted">
                                        Subtotal
                                    </small>


                                    <div class="fw-bold">

                                        Rp
                                        <?php
                                        echo number_format(
                                            $item[
                                                "subtotal"
                                            ],
                                            0,
                                            ",",
                                            "."
                                        );
                                        ?>

                                    </div>


                                    <form
                                        method="POST"
                                        class="mt-2"
                                        onsubmit="return confirm('Hapus produk ini dari keranjang?')"
                                    >

                                        <input
                                            type="hidden"
                                            name="id_keranjang"
                                            value="<?php
                                            echo $item[
                                                "id_keranjang"
                                            ];
                                            ?>"
                                        >


                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="btn btn-sm btn-outline-danger"
                                        >
                                            🗑️ Hapus
                                        </button>

                                    </form>


                                </div>


                            </div>

                        </div>


                    <?php endforeach; ?>


                </div>


                <div class="mt-3">

                    <a
                        href="produk.php"
                        class="btn btn-outline-success"
                    >
                        ← Lanjut Belanja
                    </a>

                </div>


            </div>


            <!-- =================================================
                 RINGKASAN
            ================================================== -->

            <div class="col-lg-4">


                <div class="summary-card">


                    <h5 class="fw-bold mb-4">
                        Ringkasan Belanja
                    </h5>


                    <div class="d-flex justify-content-between mb-2">

                        <span class="text-muted">
                            Jumlah Item
                        </span>

                        <strong>
                            <?php
                            echo $jumlah_item;
                            ?>
                        </strong>

                    </div>


                    <div class="d-flex justify-content-between mb-3">

                        <span class="text-muted">
                            Subtotal
                        </span>

                        <strong>

                            Rp
                            <?php
                            echo number_format(
                                $total_belanja,
                                0,
                                ",",
                                "."
                            );
                            ?>

                        </strong>

                    </div>


                    <hr>


                    <div class="d-flex justify-content-between align-items-center mb-4">

                        <span class="fw-bold">
                            Total
                        </span>


                        <span class="total">

                            Rp
                            <?php
                            echo number_format(
                                $total_belanja,
                                0,
                                ",",
                                "."
                            );
                            ?>

                        </span>

                    </div>


                    <a
                        href="checkout.php"
                        class="btn btn-success btn-lg w-100"
                    >

                        Lanjut Checkout →

                    </a>


                    <div class="text-center mt-3">

                        <small class="text-muted">

                            🔒 Data pesanan kamu aman.

                        </small>

                    </div>


                </div>

            </div>


        </div>


    <?php else: ?>


        <!-- =================================================
             KERANJANG KOSONG
        ================================================== -->

        <div class="empty-box">


            <div
                style="font-size: 70px;"
            >
                🛒
            </div>


            <h4 class="fw-bold mt-3">
                Keranjang masih kosong
            </h4>


            <p class="text-muted">
                Yuk pilih produk yang kamu butuhkan.
            </p>


            <a
                href="produk.php"
                class="btn btn-success"
            >
                Mulai Belanja
            </a>


        </div>


    <?php endif; ?>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>