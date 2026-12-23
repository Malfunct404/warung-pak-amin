<?php

session_start();

require_once "../config/koneksi.php";
require_once "../config/notifikasi.php";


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
// AMBIL DATA USER
// =====================================================

$stmt_user = mysqli_prepare(
    $koneksi,

    "SELECT
        id_user,
        nama,
        username,
        email,
        no_hp,
        alamat

     FROM users

     WHERE id_user = ?

     LIMIT 1"
);


mysqli_stmt_bind_param(
    $stmt_user,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $stmt_user
);


$result_user =
    mysqli_stmt_get_result(
        $stmt_user
    );


$user =
    mysqli_fetch_assoc(
        $result_user
    );


mysqli_stmt_close(
    $stmt_user
);


if (!$user) {

    session_destroy();

    header(
        "Location: ../login.php"
    );

    exit;
}


// =====================================================
// PESAN
// =====================================================

$pesan = "";
$tipe_pesan = "";


// =====================================================
// PROSES CHECKOUT
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["checkout"])
) {

    $alamat_pengiriman =
        trim(
            $_POST["alamat_pengiriman"] ?? ""
        );


    $metode_pembayaran =
        trim(
            $_POST["metode_pembayaran"] ?? ""
        );


    // =================================================
    // VALIDASI ALAMAT
    // =================================================

    if (
        $alamat_pengiriman === ""
    ) {

        $pesan =
            "Alamat pengiriman wajib diisi.";

        $tipe_pesan =
            "danger";

    } elseif (
        !in_array(
            $metode_pembayaran,
            [
                "COD",
                "Transfer Bank",
                "E-Wallet"
            ],
            true
        )
    ) {

        $pesan =
            "Metode pembayaran tidak valid.";

        $tipe_pesan =
            "danger";

    } else {


        // =============================================
        // MULAI TRANSAKSI
        // =============================================

        mysqli_begin_transaction(
            $koneksi
        );


        try {


            // =========================================
            // AMBIL ISI KERANJANG
            // =========================================

            $stmt_cart =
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
                        p.status

                     FROM keranjang k

                     INNER JOIN produk p
                        ON k.id_produk =
                           p.id_produk

                     WHERE k.id_user = ?

                     FOR UPDATE"
                );


            if (!$stmt_cart) {

                throw new Exception(
                    "Gagal mengambil data keranjang."
                );
            }


            mysqli_stmt_bind_param(
                $stmt_cart,
                "i",
                $id_user
            );


            mysqli_stmt_execute(
                $stmt_cart
            );


            $result_cart =
                mysqli_stmt_get_result(
                    $stmt_cart
                );


            $items = [];


            while (
                $item =
                mysqli_fetch_assoc(
                    $result_cart
                )
            ) {

                $items[] = $item;
            }


            mysqli_stmt_close(
                $stmt_cart
            );


            // =========================================
            // CEK KERANJANG KOSONG
            // =========================================

            if (
                count($items) === 0
            ) {

                throw new Exception(
                    "Keranjang masih kosong."
                );
            }


            // =========================================
            // HITUNG TOTAL DARI DATABASE
            // =========================================

            $total_harga = 0;


            foreach (
                $items as $item
            ) {

                $jumlah =
                    intval(
                        $item["jumlah"]
                    );


                $harga =
                    floatval(
                        $item["harga_jual"]
                    );


                $stok =
                    intval(
                        $item["stok"]
                    );


                // Cek status produk
                if (
                    $item["status"] !== "aktif"
                ) {

                    throw new Exception(
                        "Produk " .
                        $item["nama_produk"] .
                        " sudah tidak tersedia."
                    );
                }


                // Cek jumlah
                if (
                    $jumlah <= 0
                ) {

                    throw new Exception(
                        "Jumlah produk " .
                        $item["nama_produk"] .
                        " tidak valid."
                    );
                }


                // Cek stok
                if (
                    $jumlah > $stok
                ) {

                    throw new Exception(
                        "Stok produk " .
                        $item["nama_produk"] .
                        " tidak mencukupi. Stok tersedia: " .
                        $stok .
                        " " .
                        $item["satuan"]
                    );
                }


                $subtotal =
                    $jumlah *
                    $harga;


                $total_harga +=
                    $subtotal;
            }


            // =========================================
            // BUAT KODE PESANAN
            // =========================================

            $kode_pesanan =
                "ORD-" .
                date("YmdHis") .
                "-" .
                $id_user;


            // =========================================
            // INSERT PESANAN
            // =========================================

            $stmt_order =
                mysqli_prepare(
                    $koneksi,

                    "INSERT INTO pesanan
                    (
                        kode_pesanan,
                        id_user,
                        tanggal_pesanan,
                        total_harga,
                        metode_pembayaran,
                        alamat_pengiriman,
                        status_pesanan
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        NOW(),
                        ?,
                        ?,
                        ?,
                        'Menunggu Pembayaran'
                    )"
                );


            if (!$stmt_order) {

                throw new Exception(
                    "Gagal membuat pesanan."
                );
            }


            mysqli_stmt_bind_param(
                $stmt_order,
                "sidss",
                $kode_pesanan,
                $id_user,
                $total_harga,
                $metode_pembayaran,
                $alamat_pengiriman
            );


            if (
                !mysqli_stmt_execute(
                    $stmt_order
                )
            ) {

                throw new Exception(
                    "Gagal menyimpan pesanan."
                );
            }


            $id_pesanan =
                mysqli_insert_id(
                    $koneksi
                );


            mysqli_stmt_close(
                $stmt_order
            );


            // =========================================
            // INSERT DETAIL PESANAN
            // =========================================

            foreach (
                $items as $item
            ) {

                $jumlah =
                    intval(
                        $item["jumlah"]
                    );


                $harga =
                    floatval(
                        $item["harga_jual"]
                    );


                $subtotal =
                    $jumlah *
                    $harga;


                $stmt_detail =
                    mysqli_prepare(
                        $koneksi,

                        "INSERT INTO detail_pesanan
                        (
                            id_pesanan,
                            id_produk,
                            jumlah,
                            harga,
                            subtotal
                        )

                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            ?,
                            ?
                        )"
                    );


                if (!$stmt_detail) {

                    throw new Exception(
                        "Gagal membuat detail pesanan."
                    );
                }


                mysqli_stmt_bind_param(
                    $stmt_detail,
                    "iiidd",
                    $id_pesanan,
                    $item["id_produk"],
                    $jumlah,
                    $harga,
                    $subtotal
                );


                if (
                    !mysqli_stmt_execute(
                        $stmt_detail
                    )
                ) {

                    throw new Exception(
                        "Gagal menyimpan detail pesanan."
                    );
                }


                mysqli_stmt_close(
                    $stmt_detail
                );
            }


            // =========================================
            // HAPUS KERANJANG
            // =========================================

            $stmt_delete_cart =
                mysqli_prepare(
                    $koneksi,

                    "DELETE FROM keranjang

                     WHERE id_user = ?"
                );


            if (!$stmt_delete_cart) {

                throw new Exception(
                    "Gagal membersihkan keranjang."
                );
            }


            mysqli_stmt_bind_param(
                $stmt_delete_cart,
                "i",
                $id_user
            );


            if (
                !mysqli_stmt_execute(
                    $stmt_delete_cart
                )
            ) {

                throw new Exception(
                    "Gagal membersihkan keranjang."
                );
            }


            mysqli_stmt_close(
                $stmt_delete_cart
            );


            // =========================================
            // COMMIT PESANAN
            // =========================================

            mysqli_commit(
                $koneksi
            );


            // =========================================
            // BUAT NOTIFIKASI
            // =========================================

            buat_notifikasi(
                $koneksi,
                $id_user,
                "Pesanan Berhasil Dibuat",
                "Pesanan " .
                $kode_pesanan .
                " berhasil dibuat. Total pesanan Rp " .
                number_format(
                    $total_harga,
                    0,
                    ",",
                    "."
                ) .
                ". Silakan lakukan pembayaran untuk melanjutkan proses pesanan."
            );


            // =========================================
            // REDIRECT KE PEMBAYARAN
            // =========================================

            header(
                "Location: pembayaran.php?id=" .
                $id_pesanan
            );

            exit;


        } catch (
            Exception $e
        ) {

            // =========================================
            // ROLLBACK
            // =========================================

            mysqli_rollback(
                $koneksi
            );


            $pesan =
                $e->getMessage();

            $tipe_pesan =
                "danger";
        }
    }
}


// =====================================================
// AMBIL KERANJANG UNTUK TAMPILAN
// =====================================================

$stmt_cart_view =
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

            ktr.nama_kategori

         FROM keranjang k

         INNER JOIN produk p
            ON k.id_produk =
               p.id_produk

         LEFT JOIN kategori ktr
            ON p.id_kategori =
               ktr.id_kategori

         WHERE k.id_user = ?

         ORDER BY
            k.id_keranjang DESC"
    );


mysqli_stmt_bind_param(
    $stmt_cart_view,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $stmt_cart_view
);


$result_cart_view =
    mysqli_stmt_get_result(
        $stmt_cart_view
    );


$items_view = [];

$total_checkout = 0;


while (
    $item =
    mysqli_fetch_assoc(
        $result_cart_view
    )
) {

    $item["jumlah"] =
        intval(
            $item["jumlah"]
        );


    $item["harga_jual"] =
        floatval(
            $item["harga_jual"]
        );


    $item["subtotal"] =
        $item["jumlah"] *
        $item["harga_jual"];


    $total_checkout +=
        $item["subtotal"];


    $items_view[] =
        $item;
}


mysqli_stmt_close(
    $stmt_cart_view
);


// =====================================================
// JUMLAH WISHLIST
// =====================================================

$stmt_wishlist =
    mysqli_prepare(
        $koneksi,

        "SELECT
            COUNT(*) AS total

         FROM wishlist

         WHERE id_user = ?"
    );


mysqli_stmt_bind_param(
    $stmt_wishlist,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $stmt_wishlist
);


$result_wishlist =
    mysqli_stmt_get_result(
        $stmt_wishlist
    );


$data_wishlist =
    mysqli_fetch_assoc(
        $result_wishlist
    );


$total_wishlist =
    intval(
        $data_wishlist["total"]
    );


mysqli_stmt_close(
    $stmt_wishlist
);


// =====================================================
// JUMLAH NOTIFIKASI
// =====================================================

$stmt_notif =
    mysqli_prepare(
        $koneksi,

        "SELECT
            COUNT(*) AS total

         FROM notifikasi

         WHERE id_user = ?
         AND status = 'belum_dibaca'"
    );


mysqli_stmt_bind_param(
    $stmt_notif,
    "i",
    $id_user
);


mysqli_stmt_execute(
    $stmt_notif
);


$result_notif =
    mysqli_stmt_get_result(
        $stmt_notif
    );


$data_notif =
    mysqli_fetch_assoc(
        $result_notif
    );


$total_notifikasi =
    intval(
        $data_notif["total"]
    );


mysqli_stmt_close(
    $stmt_notif
);


// =====================================================
// JUMLAH ITEM KERANJANG
// =====================================================

$total_cart = 0;


foreach (
    $items_view as $item
) {

    $total_cart +=
        intval(
            $item["jumlah"]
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
        Checkout - Warung Pak Amin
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

        .checkout-card {
            background: white;
            border-radius: 18px;
            border: 0;

            box-shadow:
                0 4px 20px
                rgba(0,0,0,.06);
        }

        .product-row {
            border-bottom:
                1px solid #eee;

            padding-bottom: 15px;
            margin-bottom: 15px;
        }

        .product-row:last-child {
            border-bottom: 0;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .product-image {
            width: 75px;
            height: 75px;

            object-fit: cover;

            border-radius: 10px;

            background: #f1f3f5;
        }

        .product-placeholder {
            width: 75px;
            height: 75px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 10px;

            background: #e9f7ef;

            color: #198754;

            font-size: 28px;
        }

        .total-box {
            background: #e9f7ef;
            border-radius: 14px;
            padding: 20px;
        }

        .total-price {
            color: #198754;
            font-size: 25px;
            font-weight: 700;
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
                                <?= $total_cart; ?>
                            </span>

                        <?php endif; ?>

                    </a>

                </li>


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
                                <?= $total_wishlist; ?>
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
                                <?= $total_notifikasi; ?>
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


    <div class="mb-4">

        <a
            href="keranjang.php"
            class="btn btn-outline-secondary"
        >
            ← Kembali ke Keranjang
        </a>

    </div>


    <h2 class="fw-bold mb-4">
        Checkout
    </h2>


    <!-- =================================================
         ALERT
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


    <?php if (
        count($items_view) === 0
    ): ?>


        <div
            class="checkout-card card p-5 text-center"
        >

            <div
                style="font-size:60px;"
            >
                🛒
            </div>


            <h4 class="fw-bold mt-3">
                Keranjang masih kosong
            </h4>


            <p class="text-muted">
                Tambahkan produk terlebih dahulu sebelum checkout.
            </p>


            <a
                href="produk.php"
                class="btn btn-success"
            >
                🛍️ Belanja Produk
            </a>

        </div>


    <?php else: ?>


        <form
            method="POST"
        >

            <div class="row g-4">


                <!-- =================================================
                     DATA PENGIRIMAN
                ================================================== -->

                <div class="col-lg-7">


                    <div
                        class="checkout-card card p-4 mb-4"
                    >

                        <h5 class="fw-bold mb-4">
                            📍 Data Pengiriman
                        </h5>


                        <div class="mb-3">

                            <label
                                class="form-label fw-semibold"
                            >
                                Nama Penerima
                            </label>


                            <input
                                type="text"
                                class="form-control"
                                value="<?php
                                echo htmlspecialchars(
                                    $user[
                                        "nama"
                                    ]
                                );
                                ?>"
                                readonly
                            >

                        </div>


                        <div class="mb-3">

                            <label
                                class="form-label fw-semibold"
                            >
                                Nomor HP
                            </label>


                            <input
                                type="text"
                                class="form-control"
                                value="<?php
                                echo htmlspecialchars(
                                    $user[
                                        "no_hp"
                                    ] ?? ""
                                );
                                ?>"
                                readonly
                            >

                        </div>


                        <div class="mb-3">

                            <label
                                class="form-label fw-semibold"
                            >
                                Alamat Pengiriman
                                <span class="text-danger">
                                    *
                                </span>
                            </label>


                            <textarea
                                name="alamat_pengiriman"
                                class="form-control"
                                rows="4"
                                placeholder="Masukkan alamat lengkap pengiriman..."
                                required
                            ><?php
                            echo htmlspecialchars(
                                $user[
                                    "alamat"
                                ] ?? ""
                            );
                            ?></textarea>


                            <small
                                class="text-muted"
                            >
                                Pastikan alamat sudah benar dan lengkap.
                            </small>

                        </div>


                    </div>


                    <!-- =================================================
                         METODE PEMBAYARAN
                    ================================================== -->

                    <div
                        class="checkout-card card p-4"
                    >

                        <h5 class="fw-bold mb-4">
                            💳 Metode Pembayaran
                        </h5>


                        <div class="mb-3">


                            <div class="form-check border rounded p-3 mb-2">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="metode_pembayaran"
                                    id="cod"
                                    value="COD"
                                    required
                                >


                                <label
                                    class="form-check-label ms-2"
                                    for="cod"
                                >

                                    <strong>
                                        💵 COD
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        Bayar saat pesanan diterima.
                                    </small>

                                </label>

                            </div>


                            <div class="form-check border rounded p-3 mb-2">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="metode_pembayaran"
                                    id="transfer"
                                    value="Transfer Bank"
                                >


                                <label
                                    class="form-check-label ms-2"
                                    for="transfer"
                                >

                                    <strong>
                                        🏦 Transfer Bank
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        Transfer melalui rekening bank.
                                    </small>

                                </label>

                            </div>


                            <div class="form-check border rounded p-3">

                                <input
                                    class="form-check-input"
                                    type="radio"
                                    name="metode_pembayaran"
                                    id="ewallet"
                                    value="E-Wallet"
                                >


                                <label
                                    class="form-check-label ms-2"
                                    for="ewallet"
                                >

                                    <strong>
                                        📱 E-Wallet
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        DANA, OVO, atau GoPay.
                                    </small>

                                </label>

                            </div>


                        </div>


                    </div>


                </div>


                <!-- =================================================
                     RINGKASAN PESANAN
                ================================================== -->

                <div class="col-lg-5">


                    <div
                        class="checkout-card card p-4"
                    >

                        <h5 class="fw-bold mb-4">
                            🧾 Ringkasan Pesanan
                        </h5>


                        <?php foreach (
                            $items_view
                            as $item
                        ): ?>


                            <div
                                class="product-row"
                            >

                                <div
                                    class="d-flex gap-3"
                                >


                                    <!-- GAMBAR -->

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

                                        <div
                                            class="product-placeholder"
                                        >
                                            🛍️
                                        </div>

                                    <?php endif; ?>


                                    <!-- DETAIL -->

                                    <div
                                        class="flex-grow-1"
                                    >

                                        <div
                                            class="fw-semibold"
                                        >

                                            <?php
                                            echo htmlspecialchars(
                                                $item[
                                                    "nama_produk"
                                                ]
                                            );
                                            ?>

                                        </div>


                                        <small
                                            class="text-muted"
                                        >

                                            <?php
                                            echo $item[
                                                "jumlah"
                                            ];
                                            ?>

                                            × Rp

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

                                        </small>


                                        <div
                                            class="fw-bold text-success mt-1"
                                        >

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

                                    </div>


                                </div>

                            </div>


                        <?php endforeach; ?>


                        <!-- TOTAL -->

                        <div
                            class="total-box mt-3"
                        >

                            <div
                                class="d-flex justify-content-between align-items-center"
                            >

                                <span
                                    class="fw-semibold"
                                >
                                    Total Pembayaran
                                </span>


                                <span
                                    class="total-price"
                                >

                                    Rp

                                    <?php
                                    echo number_format(
                                        $total_checkout,
                                        0,
                                        ",",
                                        "."
                                    );
                                    ?>

                                </span>

                            </div>

                        </div>


                        <!-- BUTTON -->

                        <button
                            type="submit"
                            name="checkout"
                            class="btn btn-success btn-lg w-100 mt-4"
                        >

                            🛒 Buat Pesanan

                        </button>


                        <small
                            class="text-muted d-block text-center mt-3"
                        >

                            Dengan membuat pesanan, pastikan data
                            pengiriman dan metode pembayaran sudah benar.

                        </small>


                    </div>


                </div>


            </div>

        </form>


    <?php endif; ?>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>


</body>

</html>