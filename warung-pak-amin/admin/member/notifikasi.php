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

$id_user = intval($_SESSION["id_user"]);


// =====================================================
// TANDAI SATU NOTIFIKASI SUDAH DIBACA
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["baca_notifikasi"])
) {

    $id_notifikasi = intval(
        $_POST["id_notifikasi"] ?? 0
    );

    if ($id_notifikasi > 0) {

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE notifikasi
             SET status = 'sudah_dibaca'
             WHERE id_notifikasi = ?
             AND id_user = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $id_notifikasi,
            $id_user
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

    header("Location: notifikasi.php");
    exit;
}


// =====================================================
// TANDAI SEMUA SUDAH DIBACA
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["baca_semua"])
) {

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE notifikasi
         SET status = 'sudah_dibaca'
         WHERE id_user = ?
         AND status = 'belum_dibaca'"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id_user
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: notifikasi.php");
    exit;
}


// =====================================================
// HAPUS SATU NOTIFIKASI
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["hapus_notifikasi"])
) {

    $id_notifikasi = intval(
        $_POST["id_notifikasi"] ?? 0
    );

    if ($id_notifikasi > 0) {

        $stmt = mysqli_prepare(
            $koneksi,
            "DELETE FROM notifikasi
             WHERE id_notifikasi = ?
             AND id_user = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $id_notifikasi,
            $id_user
        );

        mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

    header("Location: notifikasi.php");
    exit;
}


// =====================================================
// HAPUS SEMUA NOTIFIKASI
// =====================================================

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST["hapus_semua"])
) {

    $stmt = mysqli_prepare(
        $koneksi,
        "DELETE FROM notifikasi
         WHERE id_user = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $id_user
    );

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: notifikasi.php");
    exit;
}


// =====================================================
// JUMLAH KERANJANG
// =====================================================

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COALESCE(SUM(jumlah), 0) AS total
     FROM keranjang
     WHERE id_user = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_user
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

$total_cart = intval($data["total"]);

mysqli_stmt_close($stmt);


// =====================================================
// JUMLAH WISHLIST
// =====================================================

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM wishlist
     WHERE id_user = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_user
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

$total_wishlist = intval($data["total"]);

mysqli_stmt_close($stmt);


// =====================================================
// JUMLAH NOTIFIKASI BELUM DIBACA
// =====================================================

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM notifikasi
     WHERE id_user = ?
     AND status = 'belum_dibaca'"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_user
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data = mysqli_fetch_assoc($result);

$total_unread = intval($data["total"]);

mysqli_stmt_close($stmt);


// =====================================================
// AMBIL NOTIFIKASI
// =====================================================

$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        id_notifikasi,
        id_user,
        judul,
        pesan,
        status,
        created_at
     FROM notifikasi
     WHERE id_user = ?
     ORDER BY created_at DESC,
              id_notifikasi DESC"
);

mysqli_stmt_bind_param(
    $stmt,
    "i",
    $id_user
);

mysqli_stmt_execute($stmt);

$result_notifikasi = mysqli_stmt_get_result($stmt);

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
        Notifikasi - Warung Pak Amin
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
            color: rgba(255,255,255,.9);
        }

        .navbar .nav-link:hover {
            color: white;
        }

        .notification-card {
            background: white;
            border: 0;
            border-radius: 16px;
            margin-bottom: 15px;

            box-shadow:
                0 4px 18px rgba(0,0,0,.06);

            transition: .2s;
        }

        .notification-card:hover {
            transform: translateY(-2px);

            box-shadow:
                0 8px 25px rgba(0,0,0,.09);
        }

        .notification-unread {
            border-left: 5px solid #198754;
            background: #f0fff7;
        }

        .notification-read {
            border-left: 5px solid #dee2e6;
        }

        .notification-icon {
            width: 50px;
            height: 50px;
            min-width: 50px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50%;
            background: #d1e7dd;

            font-size: 22px;
        }

        .notification-title {
            font-weight: 700;
        }

        .notification-message {
            color: #666;
            line-height: 1.7;
            white-space: pre-line;
        }

        .notification-time {
            font-size: 12px;
            color: #888;
        }

        .empty-box {
            background: white;
            border-radius: 16px;
            padding: 70px 20px;
            text-align: center;

            box-shadow:
                0 4px 18px rgba(0,0,0,.05);
        }

        .empty-icon {
            font-size: 70px;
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

                        <?php if ($total_cart > 0): ?>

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

                        <?php if ($total_wishlist > 0): ?>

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
                        class="nav-link active"
                        href="notifikasi.php"
                    >

                        🔔 Notifikasi

                        <?php if ($total_unread > 0): ?>

                            <span
                                class="badge rounded-pill bg-danger"
                            >
                                <?= $total_unread; ?>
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


    <!-- HEADER -->

    <div
        class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3"
    >

        <div>

            <h2 class="fw-bold mb-1">
                🔔 Notifikasi
            </h2>

            <p class="text-muted mb-0">
                Informasi terbaru mengenai pesanan dan akun kamu.
            </p>

        </div>


        <?php if (
            mysqli_num_rows($result_notifikasi) > 0
        ): ?>

            <div class="d-flex gap-2">

                <?php if ($total_unread > 0): ?>

                    <form method="POST">

                        <button
                            type="submit"
                            name="baca_semua"
                            class="btn btn-outline-success"
                        >
                            ✓ Tandai Semua Dibaca
                        </button>

                    </form>

                <?php endif; ?>


                <form method="POST">

                    <button
                        type="submit"
                        name="hapus_semua"
                        class="btn btn-outline-danger"
                        onclick="return confirm('Hapus semua notifikasi?')"
                    >
                        🗑️ Hapus Semua
                    </button>

                </form>

            </div>

        <?php endif; ?>

    </div>


    <!-- =================================================
         JIKA KOSONG
    ================================================== -->

    <?php if (
        mysqli_num_rows($result_notifikasi) === 0
    ): ?>

        <div class="empty-box">

            <div class="empty-icon">
                🔔
            </div>

            <h4 class="fw-bold mt-3">
                Belum Ada Notifikasi
            </h4>

            <p class="text-muted">
                Notifikasi pesanan dan pembayaran kamu akan muncul di sini.
            </p>

            <a
                href="produk.php"
                class="btn btn-success"
            >
                🛍️ Belanja Sekarang
            </a>

        </div>

    <?php else: ?>


        <!-- =================================================
             DAFTAR NOTIFIKASI
        ================================================== -->

        <?php while (
            $notif =
            mysqli_fetch_assoc(
                $result_notifikasi
            )
        ): ?>


            <?php

            $belum_dibaca =
                $notif["status"] === "belum_dibaca";

            $judul =
                $notif["judul"];

            $pesan =
                $notif["pesan"];

            $icon = "🔔";


            if (
                stripos(
                    $judul,
                    "pembayaran"
                ) !== false
            ) {

                $icon = "💳";

            } elseif (
                stripos(
                    $judul,
                    "dikirim"
                ) !== false
            ) {

                $icon = "🚚";

            } elseif (
                stripos(
                    $judul,
                    "selesai"
                ) !== false
            ) {

                $icon = "✅";

            } elseif (
                stripos(
                    $judul,
                    "pesanan"
                ) !== false
            ) {

                $icon = "📦";

            }

            ?>


            <div
                class="card notification-card
                <?= $belum_dibaca
                    ? 'notification-unread'
                    : 'notification-read'; ?>"
            >

                <div class="card-body">

                    <div
                        class="d-flex gap-3 align-items-start"
                    >

                        <!-- ICON -->

                        <div class="notification-icon">
                            <?= $icon; ?>
                        </div>


                        <!-- ISI -->

                        <div class="flex-grow-1">

                            <div
                                class="d-flex justify-content-between align-items-start gap-3"
                            >

                                <div>

                                    <div class="notification-title">

                                        <?= htmlspecialchars(
                                            $judul
                                        ); ?>


                                        <?php if (
                                            $belum_dibaca
                                        ): ?>

                                            <span
                                                class="badge bg-success ms-1"
                                            >
                                                Baru
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>


                                <div class="notification-time">

                                    <?= date(
                                        "d/m/Y H:i",
                                        strtotime(
                                            $notif["created_at"]
                                        )
                                    ); ?>

                                </div>

                            </div>


                            <div
                                class="notification-message mt-2 mb-3"
                            >

                                <?= nl2br(
                                    htmlspecialchars(
                                        $pesan
                                    )
                                ); ?>

                            </div>


                            <div
                                class="d-flex gap-2 flex-wrap"
                            >


                                <?php if (
                                    $belum_dibaca
                                ): ?>

                                    <form method="POST">

                                        <input
                                            type="hidden"
                                            name="id_notifikasi"
                                            value="<?= $notif["id_notifikasi"]; ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="baca_notifikasi"
                                            class="btn btn-sm btn-outline-success"
                                        >
                                            ✓ Tandai Dibaca
                                        </button>

                                    </form>

                                <?php endif; ?>


                                <form method="POST">

                                    <input
                                        type="hidden"
                                        name="id_notifikasi"
                                        value="<?= $notif["id_notifikasi"]; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="hapus_notifikasi"
                                        class="btn btn-sm btn-outline-danger"
                                        onclick="return confirm('Hapus notifikasi ini?')"
                                    >
                                        🗑️ Hapus
                                    </button>

                                </form>


                            </div>

                        </div>

                    </div>

                </div>

            </div>


        <?php endwhile; ?>


    <?php endif; ?>


</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>