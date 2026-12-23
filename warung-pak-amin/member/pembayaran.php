
<?php
session_start();

require_once "../config/koneksi.php";
require_once "../config/notifikasi.php";

/* =========================
   FUNGSI NOTIFIKASI AMAN
========================= */
function kirimNotifikasiPembayaran($koneksi, $id_user, $judul, $pesan)
{
    if (function_exists("buat_notifikasi")) {
        return buat_notifikasi($koneksi, $id_user, $judul, $pesan);
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO notifikasi (id_user, judul, pesan, status)
         VALUES (?, ?, ?, 'belum_dibaca')"
    );

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "iss", $id_user, $judul, $pesan);
    $hasil = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $hasil;
}

/* =========================
   CEK LOGIN MEMBER
========================= */
if (!isset($_SESSION["login"]) || ($_SESSION["role"] ?? "") !== "member") {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION["id_user"];

/* =========================
   AMBIL ID PESANAN
========================= */
$id_pesanan = (int) ($_GET["id"] ?? 0);

if ($id_pesanan <= 0) {
    header("Location: pesanan.php");
    exit;
}

/* =========================
   AMBIL PESANAN MILIK MEMBER
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        id_pesanan,
        kode_pesanan,
        tanggal_pesanan,
        total_harga,
        metode_pembayaran,
        alamat_pengiriman,
        status_pesanan
     FROM pesanan
     WHERE id_pesanan = ? AND id_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "ii", $id_pesanan, $id_user);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$pesanan) {
    header("Location: pesanan.php");
    exit;
}

/* =========================
   AMBIL DETAIL PESANAN
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT dp.jumlah, dp.harga, dp.subtotal, pr.nama_produk
     FROM detail_pesanan dp
     INNER JOIN produk pr ON pr.id_produk = dp.id_produk
     WHERE dp.id_pesanan = ?
     ORDER BY dp.id_detail ASC"
);

mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$result_detail = mysqli_stmt_get_result($stmt);

$detail_pesanan = [];
while ($row = mysqli_fetch_assoc($result_detail)) {
    $detail_pesanan[] = $row;
}
mysqli_stmt_close($stmt);

/* =========================
   AMBIL PEMBAYARAN TERAKHIR
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT
        id_pembayaran,
        metode_pembayaran,
        jumlah_bayar,
        bukti_pembayaran,
        tanggal_bayar,
        status_pembayaran
     FROM pembayaran
     WHERE id_pesanan = ?
     ORDER BY id_pembayaran DESC
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_pesanan);
mysqli_stmt_execute($stmt);
$pembayaran = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$pesan_error = "";

/* =========================
   PROSES PEMBAYARAN
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $metode = $pesanan["metode_pembayaran"];
    $total_harga = (float) $pesanan["total_harga"];

    /* Jangan proses ulang pesanan yang sudah tidak menunggu pembayaran */
    if (
        $pesanan["status_pesanan"] !== "Menunggu Pembayaran" ||
        ($pembayaran && $pembayaran["status_pembayaran"] === "Lunas")
    ) {
        $pesan_error = "Pesanan ini tidak dapat melakukan pembayaran lagi.";
    } elseif ($metode === "COD") {
        /* =========================
           PEMBAYARAN COD
        ========================= */
        if ($pembayaran) {
            $stmt = mysqli_prepare(
                $koneksi,
                "UPDATE pembayaran
                 SET metode_pembayaran = ?,
                     jumlah_bayar = ?,
                     bukti_pembayaran = NULL,
                     tanggal_bayar = NULL,
                     status_pembayaran = 'Pending'
                 WHERE id_pembayaran = ?"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sdi",
                $metode,
                $total_harga,
                $pembayaran["id_pembayaran"]
            );
        } else {
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO pembayaran
                    (id_pesanan, metode_pembayaran, jumlah_bayar,
                     bukti_pembayaran, tanggal_bayar, status_pembayaran)
                 VALUES (?, ?, ?, NULL, NULL, 'Pending')"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "isd",
                $id_pesanan,
                $metode,
                $total_harga
            );
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);

            kirimNotifikasiPembayaran(
                $koneksi,
                $id_user,
                "Pesanan COD Dibuat",
                "Pesanan " . $pesanan["kode_pesanan"] .
                " menggunakan metode COD. Pembayaran dilakukan saat pesanan diterima."
            );

            header("Location: detail_pesanan.php?id=" . $id_pesanan . "&pesan=cod");
            exit;
        }

        $pesan_error = "Gagal menyimpan pembayaran COD.";
        mysqli_stmt_close($stmt);
    } else {
        /* =========================
           TRANSFER / E-WALLET
        ========================= */
        $jumlah_bayar = (float) ($_POST["jumlah_bayar"] ?? 0);

        if ($jumlah_bayar < $total_harga) {
            $pesan_error = "Jumlah pembayaran tidak boleh kurang dari total pesanan.";
        } elseif (
            !isset($_FILES["bukti_pembayaran"]) ||
            $_FILES["bukti_pembayaran"]["error"] !== UPLOAD_ERR_OK
        ) {
            $pesan_error = "Silakan upload bukti pembayaran.";
        } else {
            $file = $_FILES["bukti_pembayaran"];
            $tmp_file = $file["tmp_name"];
            $ukuran_file = (int) $file["size"];
            $maksimal = 2 * 1024 * 1024;

            if ($ukuran_file > $maksimal) {
                $pesan_error = "Ukuran bukti pembayaran maksimal 2 MB.";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $tmp_file);
                finfo_close($finfo);

                $mime_diizinkan = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($mime_diizinkan[$mime])) {
                    $pesan_error = "Format file harus JPG, PNG, atau WebP.";
                } else {
                    $folder_upload = "../assets/uploads/pembayaran/";

                    if (!is_dir($folder_upload) &&
                        !mkdir($folder_upload, 0777, true) &&
                        !is_dir($folder_upload)
                    ) {
                        $pesan_error = "Folder upload bukti pembayaran tidak dapat dibuat.";
                    } else {
                        $nama_baru = "bukti_" . $id_pesanan . "_" .
                            time() . "_" . bin2hex(random_bytes(4)) . "." .
                            $mime_diizinkan[$mime];

                        $tujuan = $folder_upload . $nama_baru;

                        if (!move_uploaded_file($tmp_file, $tujuan)) {
                            $pesan_error = "Gagal menyimpan file bukti pembayaran.";
                        } else {
                            $berhasil = false;

                            if ($pembayaran) {
                                $stmt = mysqli_prepare(
                                    $koneksi,
                                    "UPDATE pembayaran
                                     SET metode_pembayaran = ?,
                                         jumlah_bayar = ?,
                                         bukti_pembayaran = ?,
                                         tanggal_bayar = NOW(),
                                         status_pembayaran = 'Menunggu Konfirmasi'
                                     WHERE id_pembayaran = ?"
                                );

                                mysqli_stmt_bind_param(
                                    $stmt,
                                    "sdsi",
                                    $metode,
                                    $jumlah_bayar,
                                    $nama_baru,
                                    $pembayaran["id_pembayaran"]
                                );
                            } else {
                                $stmt = mysqli_prepare(
                                    $koneksi,
                                    "INSERT INTO pembayaran
                                        (id_pesanan, metode_pembayaran, jumlah_bayar,
                                         bukti_pembayaran, tanggal_bayar, status_pembayaran)
                                     VALUES (?, ?, ?, ?, NOW(), 'Menunggu Konfirmasi')"
                                );

                                mysqli_stmt_bind_param(
                                    $stmt,
                                    "isds",
                                    $id_pesanan,
                                    $metode,
                                    $jumlah_bayar,
                                    $nama_baru
                                );
                            }

                            $berhasil = mysqli_stmt_execute($stmt);
                            $error_db = mysqli_stmt_error($stmt);
                            mysqli_stmt_close($stmt);

                            if ($berhasil) {
                                /* Hapus bukti lama hanya setelah bukti baru tersimpan */
                                if (
                                    $pembayaran &&
                                    !empty($pembayaran["bukti_pembayaran"])
                                ) {
                                    $file_lama = $folder_upload .
                                        basename($pembayaran["bukti_pembayaran"]);

                                    if (is_file($file_lama)) {
                                        unlink($file_lama);
                                    }
                                }

                                kirimNotifikasiPembayaran(
                                    $koneksi,
                                    $id_user,
                                    "Bukti Pembayaran Diterima",
                                    "Bukti pembayaran untuk pesanan " .
                                    $pesanan["kode_pesanan"] .
                                    " berhasil dikirim dan sedang menunggu konfirmasi admin."
                                );

                                header(
                                    "Location: detail_pesanan.php?id=" .
                                    $id_pesanan . "&pesan=terkirim"
                                );
                                exit;
                            }

                            if (is_file($tujuan)) {
                                unlink($tujuan);
                            }

                            $pesan_error = "Gagal menyimpan data pembayaran.";
                        }
                    }
                }
            }
        }
    }
}

/* =========================
   STATUS PEMBAYARAN
========================= */
$status_bayar = $pembayaran["status_pembayaran"] ?? null;

if ($status_bayar === "Lunas") {
    $badge_status = "success";
} elseif ($status_bayar === "Menunggu Konfirmasi") {
    $badge_status = "warning";
} elseif ($status_bayar === "Ditolak") {
    $badge_status = "danger";
} else {
    $badge_status = "secondary";
}

/* =========================
   JUMLAH KERANJANG
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COALESCE(SUM(jumlah), 0) AS total
     FROM keranjang WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$data_cart = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$total_keranjang = (int) ($data_cart["total"] ?? 0);
mysqli_stmt_close($stmt);

/* =========================
   JUMLAH WISHLIST
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total FROM wishlist WHERE id_user = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$data_wishlist = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$total_wishlist = (int) ($data_wishlist["total"] ?? 0);
mysqli_stmt_close($stmt);

/* =========================
   JUMLAH NOTIFIKASI BELUM DIBACA
========================= */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT COUNT(*) AS total
     FROM notifikasi
     WHERE id_user = ? AND status = 'belum_dibaca'"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$data_notifikasi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
$total_notifikasi = (int) ($data_notifikasi["total"] ?? 0);
mysqli_stmt_close($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Warung Pak Amin</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background: #f5f7f5; }
        .navbar-brand { font-weight: 700; }
        .card { border: none; border-radius: 16px; }
        .payment-box { border: 1px solid #e5e5e5; border-radius: 14px; padding: 18px; background: #fff; }
        .total-box { background: #f0f8f2; border-radius: 14px; padding: 20px; }
        .instruction { background: #fffbea; border: 1px solid #ffe69c; border-radius: 14px; padding: 18px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand text-success" href="home.php">🛒 Warung Pak Amin</a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="home.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="produk.php">Produk</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="keranjang.php">
                        🛒 Keranjang
                        <?php if ($total_keranjang > 0): ?>
                            <span class="badge bg-success"><?= $total_keranjang ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="wishlist.php">
                        ❤️ Wishlist
                        <?php if ($total_wishlist > 0): ?>
                            <span class="badge bg-danger"><?= $total_wishlist ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="pesanan.php">Pesanan</a></li>
                <li class="nav-item">
                    <a class="nav-link" href="notifikasi.php">
                        🔔 Notifikasi
                        <?php if ($total_notifikasi > 0): ?>
                            <span class="badge bg-danger"><?= $total_notifikasi ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item"><a class="nav-link" href="profil.php">Profil</a></li>
                <li class="nav-item ms-lg-2"><a class="btn btn-outline-danger btn-sm" href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="mb-4">
        <h3 class="fw-bold mb-1">Pembayaran Pesanan</h3>
        <p class="text-muted mb-0">
            Pesanan <strong><?= htmlspecialchars($pesanan["kode_pesanan"]) ?></strong>
        </p>
    </div>

    <?php if ($pesan_error !== ""): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($pesan_error) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3">Informasi Pesanan</h5>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted"><?= htmlspecialchars($pesanan["kode_pesanan"]) ?></span>
                    <span class="badge bg-warning text-dark"><?= htmlspecialchars($pesanan["status_pesanan"]) ?></span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Produk</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($detail_pesanan as $detail): ?>
                                <tr>
                                    <td><?= htmlspecialchars($detail["nama_produk"]) ?></td>
                                    <td class="text-center"><?= (int)$detail["jumlah"] ?></td>
                                    <td class="text-end">Rp <?= number_format((float)$detail["subtotal"], 0, ",", ".") ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card shadow-sm p-4">
                <h5 class="fw-bold mb-3">Pembayaran</h5>

                <div class="payment-box mb-4">
                    <div class="text-muted small">Metode pembayaran</div>
                    <div class="fs-5 fw-bold text-success"><?= htmlspecialchars($pesanan["metode_pembayaran"]) ?></div>
                </div>

                <?php if ($pembayaran): ?>
                    <div class="alert alert-<?= $badge_status ?>">
                        <strong>Status pembayaran:</strong>
                        <?= htmlspecialchars($pembayaran["status_pembayaran"]) ?>
                    </div>
                <?php endif; ?>

                <?php if ($pesanan["metode_pembayaran"] === "COD"): ?>
                    <div class="instruction">
                        <h6 class="fw-bold">💵 Pembayaran COD</h6>
                        <p class="mb-0">Pembayaran dilakukan saat pesanan diterima. Tidak perlu upload bukti transfer.</p>
                    </div>

                    <?php if (!$pembayaran || $pembayaran["status_pembayaran"] === "Ditolak"): ?>
                        <form method="post" class="mt-4">
                            <button type="submit" class="btn btn-success w-100">✓ Konfirmasi Pesanan COD</button>
                        </form>
                    <?php endif; ?>

                <?php else: ?>
                    <div class="instruction mb-4">
                        <h6 class="fw-bold">📢 Instruksi Pembayaran</h6>

                        <?php if ($pesanan["metode_pembayaran"] === "Transfer Bank"): ?>
                            <p class="mb-2">Silakan transfer ke rekening:</p>
                            <div class="fw-bold">Bank BCA</div>
                            <div>1234567890</div>
                            <div>a.n. Warung Pak Amin</div>
                        <?php else: ?>
                            <p class="mb-2">Silakan transfer melalui E-Wallet:</p>
                            <div class="fw-bold">DANA / OVO / GoPay</div>
                            <div>0812-3456-7890</div>
                            <div>a.n. Warung Pak Amin</div>
                        <?php endif; ?>

                        <hr>
                        <div class="small text-muted">Setelah membayar, upload bukti pembayaran pada formulir di bawah.</div>
                    </div>

                    <?php if (!$pembayaran || $pembayaran["status_pembayaran"] === "Ditolak"): ?>
                        <form method="post" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Jumlah Pembayaran</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" name="jumlah_bayar" class="form-control"
                                           min="<?= (int)$pesanan["total_harga"] ?>"
                                           value="<?= (int)$pesanan["total_harga"] ?>" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-semibold">Bukti Pembayaran</label>
                                <input type="file" name="bukti_pembayaran" class="form-control"
                                       accept=".jpg,.jpeg,.png,.webp" required>
                                <small class="text-muted">JPG, PNG, WebP. Maksimal 2 MB.</small>
                            </div>

                            <button type="submit" class="btn btn-success w-100">📤 Kirim Bukti Pembayaran</button>
                        </form>
                    <?php else: ?>
                        <?php if (!empty($pembayaran["bukti_pembayaran"])): ?>
                            <div class="mb-3">
                                <div class="fw-semibold mb-2">Bukti pembayaran:</div>
                                <img
                                    src="../assets/uploads/pembayaran/<?= htmlspecialchars(basename($pembayaran["bukti_pembayaran"])) ?>"
                                    class="img-fluid rounded border"
                                    style="max-height:400px"
                                    alt="Bukti pembayaran">
                            </div>
                        <?php endif; ?>
                        <div class="alert alert-info mb-0">
                            Bukti pembayaran sudah dikirim. Silakan tunggu konfirmasi admin.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm p-4 mb-4">
                <h5 class="fw-bold mb-3">Ringkasan Pembayaran</h5>
                <div class="total-box">
                    <div class="text-muted mb-1">Total yang harus dibayar</div>
                    <div class="display-6 fw-bold text-success">
                        Rp <?= number_format((float)$pesanan["total_harga"], 0, ",", ".") ?>
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <div class="text-muted small">Nomor Pesanan</div>
                    <div class="fw-semibold"><?= htmlspecialchars($pesanan["kode_pesanan"]) ?></div>
                </div>

                <div class="mb-3">
                    <div class="text-muted small">Metode Pembayaran</div>
                    <div class="fw-semibold"><?= htmlspecialchars($pesanan["metode_pembayaran"]) ?></div>
                </div>

                <div>
                    <div class="text-muted small">Alamat Pengiriman</div>
                    <div><?= nl2br(htmlspecialchars($pesanan["alamat_pengiriman"])) ?></div>
                </div>
            </div>

            <div class="card shadow-sm p-4">
                <h6 class="fw-bold">💡 Informasi</h6>
                <ul class="small text-muted mb-0 ps-3">
                    <li class="mb-2">Pastikan jumlah pembayaran sesuai total pesanan.</li>
                    <li class="mb-2">Bukti pembayaran harus terlihat jelas.</li>
                    <li class="mb-2">Admin akan memeriksa pembayaran sebelum pesanan diproses.</li>
                    <li>Jika pembayaran ditolak, kamu dapat mengirim ulang bukti.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
