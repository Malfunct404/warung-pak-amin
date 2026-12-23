
<?php
session_start();
require_once "../config/koneksi.php";

if (
    !isset($_SESSION["login"]) ||
    ($_SESSION["role"] ?? "") !== "member"
) {
    header("Location: ../login.php");
    exit;
}

$id_user = (int) $_SESSION["id_user"];
$pesan_sukses = "";
$pesan_error = "";

/* AMBIL DATA MEMBER */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM users WHERE id_user = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

/* SIMPAN PROFIL */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan_profil"])) {
    $nama = trim($_POST["nama"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");

    if ($nama === "") {
        $pesan_error = "Nama wajib diisi.";
    } elseif ($email === "") {
        $pesan_error = "Email wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = "Format email tidak valid.";
    }

    if ($pesan_error === "") {
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM users
             WHERE email = ? AND id_user != ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "si", $email, $id_user);
        mysqli_stmt_execute($stmt);
        $cek_email = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($cek_email) > 0) {
            $pesan_error = "Email sudah digunakan akun lain.";
        }
        mysqli_stmt_close($stmt);
    }

    if ($pesan_error === "") {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE users
             SET nama = ?, email = ?, no_hp = ?, alamat = ?
             WHERE id_user = ?"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "ssssi",
            $nama,
            $email,
            $no_hp,
            $alamat,
            $id_user
        );

        if (mysqli_stmt_execute($stmt)) {
            $pesan_sukses = "Profil berhasil diperbarui.";
            $_SESSION["nama"] = $nama;
            $_SESSION["email"] = $email;
        } else {
            $pesan_error = "Profil gagal diperbarui.";
        }

        mysqli_stmt_close($stmt);
    }
}

/* UBAH PASSWORD */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ubah_password"])) {
    $password_lama = $_POST["password_lama"] ?? "";
    $password_baru = $_POST["password_baru"] ?? "";
    $konfirmasi_password = $_POST["konfirmasi_password"] ?? "";

    if ($password_lama === "") {
        $pesan_error = "Password lama wajib diisi.";
    } elseif ($password_baru === "") {
        $pesan_error = "Password baru wajib diisi.";
    } elseif (strlen($password_baru) < 6) {
        $pesan_error = "Password baru minimal 6 karakter.";
    } elseif ($password_baru !== $konfirmasi_password) {
        $pesan_error = "Konfirmasi password tidak sama.";
    } elseif (!password_verify($password_lama, $user["password"])) {
        $pesan_error = "Password lama salah.";
    }

    if ($pesan_error === "") {
        $password_hash = password_hash($password_baru, PASSWORD_DEFAULT);

        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE users SET password = ? WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($stmt, "si", $password_hash, $id_user);

        if (mysqli_stmt_execute($stmt)) {
            $pesan_sukses = "Password berhasil diubah.";
        } else {
            $pesan_error = "Password gagal diubah.";
        }

        mysqli_stmt_close($stmt);
    }
}

/* AMBIL ULANG DATA TERBARU */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT * FROM users WHERE id_user = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

/* FUNGSI ESCAPE HTML */
function e($nilai) {
    return htmlspecialchars((string) ($nilai ?? ""), ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Warung Pak Amin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f7f5;
        }

        .profile-card {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .06);
        }

        .profile-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #198754;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            margin: auto;
        }

        .section-title {
            font-weight: 700;
        }
    </style>
</head>
<body>

<?php require_once "navbar.php"; ?>

<main class="container py-5">
    <div class="row justify-content-center">
        <div class="col-xl-10">

            <div class="mb-4">
                <h3 class="fw-bold">Profil Saya</h3>
                <p class="text-muted">Kelola informasi akun dan password Anda.</p>
            </div>

            <?php if ($pesan_sukses !== ""): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= e($pesan_sukses) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <?php if ($pesan_error !== ""): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= e($pesan_error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card profile-card">
                        <div class="card-body text-center p-4">
                            <div class="profile-icon mb-3">👤</div>
                            <h5 class="fw-bold"><?= e($user["nama"]) ?></h5>
                            <div class="text-muted mb-3">
                                @<?= e($user["username"]) ?>
                            </div>
                            <span class="badge bg-success">Member</span>
                            <hr>

                            <div class="text-start">
                                <small class="text-muted">Email</small>
                                <div class="mb-3"><?= e($user["email"]) ?></div>

                                <small class="text-muted">Nomor HP</small>
                                <div class="mb-3"><?= e($user["no_hp"] ?: "-") ?></div>

                                <small class="text-muted">Alamat</small>
                                <div class="mb-3"><?= nl2br(e($user["alamat"] ?: "-")) ?></div>

                                <small class="text-muted">Status</small>
                                <div>
                                    <?php if (($user["status"] ?? "") === "aktif"): ?>
                                        <span class="badge bg-success">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= e($user["status"] ?? "Tidak diketahui") ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card profile-card mb-4">
                        <div class="card-body p-4">
                            <h5 class="section-title mb-4">👤 Informasi Profil</h5>

                            <form method="POST" action="profil.php">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Nama Lengkap *</label>
                                        <input type="text" name="nama" class="form-control"
                                               value="<?= e($user["nama"]) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control"
                                               value="<?= e($user["username"]) ?>" readonly>
                                        <small class="text-muted">Username tidak dapat diubah.</small>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Email *</label>
                                        <input type="email" name="email" class="form-control"
                                               value="<?= e($user["email"]) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Nomor HP</label>
                                        <input type="text" name="no_hp" class="form-control"
                                               value="<?= e($user["no_hp"] ?? "") ?>"
                                               placeholder="08xxxxxxxxxx">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Alamat</label>
                                        <textarea name="alamat" class="form-control" rows="4"
                                                  placeholder="Alamat lengkap..."><?= e($user["alamat"] ?? "") ?></textarea>
                                    </div>

                                    <div class="col-12 text-end">
                                        <button type="submit" name="simpan_profil" class="btn btn-success">
                                            💾 Simpan Profil
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card profile-card">
                        <div class="card-body p-4">
                            <h5 class="section-title mb-1">🔐 Ubah Password</h5>
                            <p class="text-muted small mb-4">Gunakan minimal 6 karakter.</p>

                            <form method="POST" action="profil.php">
                                <div class="mb-3">
                                    <label class="form-label">Password Lama *</label>
                                    <input type="password" name="password_lama" class="form-control"
                                           autocomplete="current-password" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Password Baru *</label>
                                    <input type="password" name="password_baru" class="form-control"
                                           minlength="6" autocomplete="new-password" required>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Konfirmasi Password Baru *</label>
                                    <input type="password" name="konfirmasi_password" class="form-control"
                                           minlength="6" autocomplete="new-password" required>
                                </div>

                                <div class="text-end">
                                    <button type="submit" name="ubah_password" class="btn btn-success">
                                        🔐 Ubah Password
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
