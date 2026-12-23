<?php
session_start();

require_once "../config/koneksi.php";

// Proteksi halaman admin
if (!isset($_SESSION["login"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$tipe_pesan = "";

/* =====================================================
   TAMBAH KATEGORI
===================================================== */

if (isset($_POST["tambah_kategori"])) {

    $nama_kategori = trim($_POST["nama_kategori"]);
    $deskripsi = trim($_POST["deskripsi"]);

    if (empty($nama_kategori)) {

        $pesan = "Nama kategori wajib diisi.";
        $tipe_pesan = "danger";

    } else {

        // Cek kategori yang sama
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_kategori
             FROM kategori
             WHERE nama_kategori = ?"
        );

        mysqli_stmt_bind_param(
            $cek,
            "s",
            $nama_kategori
        );

        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {

            $pesan = "Kategori tersebut sudah ada.";
            $tipe_pesan = "danger";

        } else {

            $query = mysqli_prepare(
                $koneksi,
                "INSERT INTO kategori
                (nama_kategori, deskripsi)
                VALUES (?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "ss",
                $nama_kategori,
                $deskripsi
            );

            if (mysqli_stmt_execute($query)) {

                $pesan = "Kategori berhasil ditambahkan.";
                $tipe_pesan = "success";

            } else {

                $pesan = "Kategori gagal ditambahkan.";
                $tipe_pesan = "danger";
            }

            mysqli_stmt_close($query);
        }

        mysqli_stmt_close($cek);
    }
}


/* =====================================================
   EDIT KATEGORI
===================================================== */

if (isset($_POST["edit_kategori"])) {

    $id_kategori = intval($_POST["id_kategori"]);
    $nama_kategori = trim($_POST["nama_kategori"]);
    $deskripsi = trim($_POST["deskripsi"]);

    if (empty($nama_kategori)) {

        $pesan = "Nama kategori wajib diisi.";
        $tipe_pesan = "danger";

    } else {

        $query = mysqli_prepare(
            $koneksi,
            "UPDATE kategori
             SET nama_kategori = ?, deskripsi = ?
             WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param(
            $query,
            "ssi",
            $nama_kategori,
            $deskripsi,
            $id_kategori
        );

        if (mysqli_stmt_execute($query)) {

            $pesan = "Kategori berhasil diperbarui.";
            $tipe_pesan = "success";

        } else {

            $pesan = "Kategori gagal diperbarui.";
            $tipe_pesan = "danger";
        }

        mysqli_stmt_close($query);
    }
}


/* =====================================================
   HAPUS KATEGORI
===================================================== */

if (isset($_GET["hapus"])) {

    $id_kategori = intval($_GET["hapus"]);

    // Cek apakah kategori masih digunakan produk
    $cek_produk = mysqli_prepare(
        $koneksi,
        "SELECT COUNT(*) AS total
         FROM produk
         WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param(
        $cek_produk,
        "i",
        $id_kategori
    );

    mysqli_stmt_execute($cek_produk);

    $hasil_produk = mysqli_stmt_get_result($cek_produk);

    $data_produk = mysqli_fetch_assoc($hasil_produk);

    mysqli_stmt_close($cek_produk);

    if ($data_produk["total"] > 0) {

        $pesan = "Kategori tidak dapat dihapus karena masih digunakan oleh produk.";
        $tipe_pesan = "danger";

    } else {

        $hapus = mysqli_prepare(
            $koneksi,
            "DELETE FROM kategori
             WHERE id_kategori = ?"
        );

        mysqli_stmt_bind_param(
            $hapus,
            "i",
            $id_kategori
        );

        if (mysqli_stmt_execute($hapus)) {

            $pesan = "Kategori berhasil dihapus.";
            $tipe_pesan = "success";

        } else {

            $pesan = "Kategori gagal dihapus.";
            $tipe_pesan = "danger";
        }

        mysqli_stmt_close($hapus);
    }
}


/* =====================================================
   PENCARIAN
===================================================== */

$keyword = trim($_GET["keyword"] ?? "");

if ($keyword !== "") {

    $search = "%" . $keyword . "%";

    $query_kategori = mysqli_prepare(
        $koneksi,
        "SELECT
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi,
            k.created_at,
            COUNT(p.id_produk) AS jumlah_produk
         FROM kategori k
         LEFT JOIN produk p
            ON k.id_kategori = p.id_kategori
         WHERE k.nama_kategori LIKE ?
         GROUP BY
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi,
            k.created_at
         ORDER BY k.id_kategori DESC"
    );

    mysqli_stmt_bind_param(
        $query_kategori,
        "s",
        $search
    );

    mysqli_stmt_execute($query_kategori);

    $result_kategori = mysqli_stmt_get_result($query_kategori);

} else {

    $result_kategori = mysqli_query(
        $koneksi,
        "SELECT
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi,
            k.created_at,
            COUNT(p.id_produk) AS jumlah_produk
         FROM kategori k
         LEFT JOIN produk p
            ON k.id_kategori = p.id_kategori
         GROUP BY
            k.id_kategori,
            k.nama_kategori,
            k.deskripsi,
            k.created_at
         ORDER BY k.id_kategori DESC"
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

    <title>Kategori - Warung Pak Amin</title>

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
            background: #f5f7f9;
        }

        .sidebar {

            position: fixed;

            width: 250px;

            height: 100vh;

            background: #198754;

            color: white;

            padding: 25px 15px;

        }

        .brand {

            font-size: 20px;

            font-weight: 700;

            padding: 0 10px 30px;

        }

        .menu-title {

            font-size: 11px;

            opacity: 0.7;

            padding: 10px;

            text-transform: uppercase;

        }

        .sidebar a {

            display: block;

            color: white;

            text-decoration: none;

            padding: 11px 12px;

            border-radius: 8px;

            margin-bottom: 4px;

            font-size: 14px;

        }

        .sidebar a:hover,
        .sidebar a.active {

            background: rgba(255,255,255,0.15);

        }

        .main {

            margin-left: 250px;

            padding: 30px;

        }

        .topbar {

            background: white;

            padding: 15px 20px;

            border-radius: 12px;

            margin-bottom: 25px;

            display: flex;

            justify-content: space-between;

            align-items: center;

        }

        .content-card {

            background: white;

            border-radius: 14px;

            padding: 20px;

            box-shadow:
                0 3px 15px rgba(0,0,0,0.05);

        }

        .table {

            font-size: 13px;

        }

        .btn-success {

            background: #198754;

            border-color: #198754;

        }

        .btn-success:hover {

            background: #157347;

            border-color: #157347;

        }

        .search-box {

            max-width: 350px;

        }

        @media (max-width: 768px) {

            .sidebar {

                position: relative;

                width: 100%;

                height: auto;

            }

            .main {

                margin-left: 0;

                padding: 15px;

            }

        }

    </style>

</head>

<body>


<!-- =====================================================
     SIDEBAR
===================================================== -->

<div class="sidebar">

    <div class="brand">
         Warung Pak Amin
    </div>

    <div class="menu-title">
        Menu Utama
    </div>

    <a href="dashboard.php">
        🏠 Dashboard
    </a>

    <a href="produk.php">
        📦 Produk
    </a>

    <a href="kategori.php" class="active">
        🗂️ Kategori
    </a>

    <a href="stok.php">
        📊 Stok Barang
    </a>

    <a href="pesanan.php">
        🛒 Pesanan
    </a>

    <a href="pembayaran.php">
        💳 Pembayaran
    </a>

    <div class="menu-title">
        Manajemen
    </div>

    <a href="pelanggan.php">
        👥 Pelanggan
    </a>

    <a href="keuangan.php">
        💰 Keuangan
    </a>

    <a href="laporan.php">
        📄 Laporan
    </a>

    <a href="pengaturan.php">
        ⚙️ Pengaturan
    </a>

    <div class="mt-4">

        <a
            href="../logout.php"
            onclick="return confirm('Yakin ingin logout?')"
        >
            🚪 Logout
        </a>

    </div>

</div>


<!-- =====================================================
     MAIN
===================================================== -->

<div class="main">

    <!-- TOPBAR -->

    <div class="topbar">

        <div>

            <h5 class="mb-1 fw-bold">
                Kategori Produk
            </h5>

            <small class="text-muted">
                Kelola kategori barang Warung Pak Amin
            </small>

        </div>

        <div>

            👤
            <strong>
                <?php echo htmlspecialchars($_SESSION["nama"]); ?>
            </strong>

        </div>

    </div>


    <!-- ALERT -->

    <?php if (!empty($pesan)): ?>

        <div class="alert alert-<?php echo $tipe_pesan; ?> alert-dismissible fade show">

            <?php echo htmlspecialchars($pesan); ?>

            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="alert"
            ></button>

        </div>

    <?php endif; ?>


    <div class="row g-4">


        <!-- FORM TAMBAH -->

        <div class="col-lg-4">

            <div class="content-card">

                <h6 class="fw-bold mb-3">
                    ➕ Tambah Kategori
                </h6>

                <form method="POST">

                    <div class="mb-3">

                        <label class="form-label">
                            Nama Kategori
                        </label>

                        <input
                            type="text"
                            name="nama_kategori"
                            class="form-control"
                            placeholder="Contoh: Sembako"
                            required
                        >

                    </div>


                    <div class="mb-3">

                        <label class="form-label">
                            Deskripsi
                        </label>

                        <textarea
                            name="deskripsi"
                            class="form-control"
                            rows="4"
                            placeholder="Deskripsi kategori"
                        ></textarea>

                    </div>


                    <button
                        type="submit"
                        name="tambah_kategori"
                        class="btn btn-success w-100"
                    >
                        Tambah Kategori
                    </button>

                </form>

            </div>

        </div>


        <!-- DAFTAR KATEGORI -->

        <div class="col-lg-8">

            <div class="content-card">

                <div class="d-flex justify-content-between align-items-center mb-3">

                    <h6 class="fw-bold mb-0">
                        Daftar Kategori
                    </h6>

                    <span class="badge text-bg-success">

                        <?php echo mysqli_num_rows($result_kategori); ?>

                        Kategori

                    </span>

                </div>


                <!-- SEARCH -->

                <form
                    method="GET"
                    class="mb-3"
                >

                    <div class="input-group search-box">

                        <input
                            type="text"
                            name="keyword"
                            class="form-control"
                            placeholder="Cari kategori..."
                            value="<?php echo htmlspecialchars($keyword); ?>"
                        >

                        <button
                            class="btn btn-success"
                            type="submit"
                        >
                            Cari
                        </button>

                        <?php if ($keyword !== ""): ?>

                            <a
                                href="kategori.php"
                                class="btn btn-outline-secondary"
                            >
                                Reset
                            </a>

                        <?php endif; ?>

                    </div>

                </form>


                <!-- TABLE -->

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead>

                            <tr>

                                <th>No</th>

                                <th>Kategori</th>

                                <th>Deskripsi</th>

                                <th>Produk</th>

                                <th>Aksi</th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php if (mysqli_num_rows($result_kategori) > 0): ?>

                            <?php
                            $no = 1;
                            ?>

                            <?php while ($kategori = mysqli_fetch_assoc($result_kategori)): ?>

                                <tr>

                                    <td>
                                        <?php echo $no++; ?>
                                    </td>

                                    <td>

                                        <strong>
                                            <?php echo htmlspecialchars($kategori["nama_kategori"]); ?>
                                        </strong>

                                    </td>

                                    <td>

                                        <small class="text-muted">

                                            <?php

                                            if (!empty($kategori["deskripsi"])) {

                                                echo htmlspecialchars(
                                                    strlen($kategori["deskripsi"]) > 50
                                                    ? substr($kategori["deskripsi"], 0, 50) . "..."
                                                    : $kategori["deskripsi"]
                                                );

                                            } else {

                                                echo "-";

                                            }

                                            ?>

                                        </small>

                                    </td>

                                    <td>

                                        <span class="badge text-bg-primary">

                                            <?php echo $kategori["jumlah_produk"]; ?>

                                            Produk

                                        </span>

                                    </td>

                                    <td>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-warning"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal<?php echo $kategori["id_kategori"]; ?>"
                                        >
                                            ✏️
                                        </button>


                                        <a
                                            href="kategori.php?hapus=<?php echo $kategori["id_kategori"]; ?>"
                                            class="btn btn-sm btn-danger"
                                            onclick="return confirm('Yakin ingin menghapus kategori ini?')"
                                        >
                                            🗑️
                                        </a>

                                    </td>

                                </tr>


                                <!-- MODAL EDIT -->

                                <div
                                    class="modal fade"
                                    id="editModal<?php echo $kategori["id_kategori"]; ?>"
                                    tabindex="-1"
                                >

                                    <div class="modal-dialog">

                                        <div class="modal-content">

                                            <form method="POST">

                                                <div class="modal-header">

                                                    <h5 class="modal-title">
                                                        Edit Kategori
                                                    </h5>

                                                    <button
                                                        type="button"
                                                        class="btn-close"
                                                        data-bs-dismiss="modal"
                                                    ></button>

                                                </div>


                                                <div class="modal-body">

                                                    <input
                                                        type="hidden"
                                                        name="id_kategori"
                                                        value="<?php echo $kategori["id_kategori"]; ?>"
                                                    >


                                                    <div class="mb-3">

                                                        <label class="form-label">
                                                            Nama Kategori
                                                        </label>

                                                        <input
                                                            type="text"
                                                            name="nama_kategori"
                                                            class="form-control"
                                                            value="<?php echo htmlspecialchars($kategori["nama_kategori"]); ?>"
                                                            required
                                                        >

                                                    </div>


                                                    <div class="mb-3">

                                                        <label class="form-label">
                                                            Deskripsi
                                                        </label>

                                                        <textarea
                                                            name="deskripsi"
                                                            class="form-control"
                                                            rows="4"
                                                        ><?php echo htmlspecialchars($kategori["deskripsi"]); ?></textarea>

                                                    </div>

                                                </div>


                                                <div class="modal-footer">

                                                    <button
                                                        type="button"
                                                        class="btn btn-secondary"
                                                        data-bs-dismiss="modal"
                                                    >
                                                        Batal
                                                    </button>

                                                    <button
                                                        type="submit"
                                                        name="edit_kategori"
                                                        class="btn btn-success"
                                                    >
                                                        Simpan Perubahan
                                                    </button>

                                                </div>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td
                                    colspan="5"
                                    class="text-center text-muted py-4"
                                >
                                    Belum ada kategori.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
></script>

</body>

</html>