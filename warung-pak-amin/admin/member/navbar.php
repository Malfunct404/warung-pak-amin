
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($koneksi)) {
    require_once "../config/koneksi.php";
}

$id_user = (int)($_SESSION["id_user"] ?? $_SESSION["user_id"] ?? 0);

function hitungMenuMember($koneksi, $sql, $id_user)
{
    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_user);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return (int)($data["total"] ?? 0);
}

$jumlah_keranjang = hitungMenuMember(
    $koneksi,
    "SELECT COALESCE(SUM(jumlah), 0) AS total
     FROM keranjang WHERE id_user = ?",
    $id_user
);

$jumlah_wishlist = hitungMenuMember(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM wishlist WHERE id_user = ?",
    $id_user
);

$jumlah_notifikasi = hitungMenuMember(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM notifikasi
     WHERE id_user = ? AND status = 'belum_dibaca'",
    $id_user
);
?>

<style>
.navbar-warung {
    background: #198754;
}
.navbar-warung .navbar-brand,
.navbar-warung .nav-link {
    color: #fff;
}
.navbar-warung .nav-link:hover {
    color: #d1f7df;
}
.navbar-warung .nav-link.active {
    font-weight: 700;
}
.badge-menu {
    font-size: 11px;
    vertical-align: middle;
    margin-left: 3px;
}
</style>

<nav class="navbar navbar-expand-lg navbar-warung shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="home.php">
            🛒 Warung Pak Amin
        </a>

        <button class="navbar-toggler bg-light" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMember"
                aria-controls="navbarMember" aria-expanded="false"
                aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMember">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "home.php" ? "active" : "" ?>"
                       href="home.php">Home</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "produk.php" ? "active" : "" ?>"
                       href="produk.php">Produk</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "keranjang.php" ? "active" : "" ?>"
                       href="keranjang.php">
                        🛒 Keranjang
                        <?php if ($jumlah_keranjang > 0): ?>
                            <span class="badge bg-warning text-dark badge-menu">
                                <?= $jumlah_keranjang ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "wishlist.php" ? "active" : "" ?>"
                       href="wishlist.php">
                        💗 Wishlist
                        <?php if ($jumlah_wishlist > 0): ?>
                            <span class="badge bg-danger badge-menu">
                                <?= $jumlah_wishlist ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= in_array(basename($_SERVER["PHP_SELF"]), ["pesanan.php", "detail_pesanan.php"], true) ? "active" : "" ?>"
                       href="pesanan.php">Pesanan</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "notifikasi.php" ? "active" : "" ?>"
                       href="notifikasi.php">
                        🔔 Notifikasi
                        <?php if ($jumlah_notifikasi > 0): ?>
                            <span class="badge bg-danger badge-menu">
                                <?= $jumlah_notifikasi ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER["PHP_SELF"]) === "profil.php" ? "active" : "" ?>"
                       href="profil.php">Profil</a>
                </li>

                <li class="nav-item ms-lg-2">
                    <a class="btn btn-light btn-sm" href="../logout.php">Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
