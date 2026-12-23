<?php
require_once "config/koneksi.php";

$pesan = "";
$tipe_pesan = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nama = trim($_POST["nama"]);
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $no_hp = trim($_POST["no_hp"]);
    $alamat = trim($_POST["alamat"]);
    $password = $_POST["password"];
    $konfirmasi_password = $_POST["konfirmasi_password"];

    // Validasi field kosong
    if (
        empty($nama) ||
        empty($username) ||
        empty($email) ||
        empty($password) ||
        empty($konfirmasi_password)
    ) {
        $pesan = "Semua field wajib diisi.";
        $tipe_pesan = "danger";
    }

    // Validasi email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $tipe_pesan = "danger";
    }

    // Validasi password
    elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter.";
        $tipe_pesan = "danger";
    }

    // Validasi konfirmasi password
    elseif ($password !== $konfirmasi_password) {
        $pesan = "Konfirmasi password tidak sesuai.";
        $tipe_pesan = "danger";
    }

    else {

        // Cek username atau email sudah digunakan
        $cek = mysqli_prepare(
            $koneksi,
            "SELECT id_user FROM users WHERE username = ? OR email = ?"
        );

        mysqli_stmt_bind_param(
            $cek,
            "ss",
            $username,
            $email
        );

        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {

            $pesan = "Username atau email sudah digunakan.";
            $tipe_pesan = "danger";

        } else {

            // Hash password
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Role otomatis member
            $role = "member";
            $status = "aktif";

            $query = mysqli_prepare(
                $koneksi,
                "INSERT INTO users
                (nama, username, email, password, no_hp, alamat, role, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "ssssssss",
                $nama,
                $username,
                $email,
                $password_hash,
                $no_hp,
                $alamat,
                $role,
                $status
            );

            if (mysqli_stmt_execute($query)) {

                $pesan = "Registrasi berhasil! Silakan login.";
                $tipe_pesan = "success";

                // Kosongkan form
                $nama = "";
                $username = "";
                $email = "";
                $no_hp = "";
                $alamat = "";

            } else {

                $pesan = "Registrasi gagal. Silakan coba lagi.";
                $tipe_pesan = "danger";
            }

            mysqli_stmt_close($query);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Register - Warung Pak Amin</title>

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <!-- Google Font -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(
                135deg,
                #198754,
                #63c174
            );

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 30px 15px;
        }

        .register-card {
            width: 100%;
            max-width: 650px;

            background: white;

            border-radius: 20px;

            padding: 35px;

            box-shadow:
                0 15px 40px rgba(0,0,0,0.15);
        }

        .logo {
            width: 70px;
            height: 70px;

            background: #198754;

            color: white;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 30px;

            margin: auto;
        }

        .judul {
            font-weight: 700;
            color: #198754;
        }

        .form-label {
            font-weight: 500;
        }

        .btn-register {
            background: #198754;
            border: none;

            padding: 12px;

            font-weight: 600;

            border-radius: 10px;
        }

        .btn-register:hover {
            background: #157347;
        }

        .login-link {
            color: #198754;
            font-weight: 600;
            text-decoration: none;
        }

        .login-link:hover {
            text-decoration: underline;
        }

    </style>

</head>

<body>

<div class="register-card">

    <!-- Logo -->
    <div class="text-center mb-3">

        <div class="logo">
            🛒
        </div>

    </div>

    <!-- Judul -->
    <div class="text-center mb-4">

        <h2 class="judul">
            Warung Pak Amin
        </h2>

        <p class="text-muted mb-0">
            Buat akun untuk mulai berbelanja
        </p>

    </div>


    <!-- Pesan -->
    <?php if (!empty($pesan)) : ?>

        <div class="alert alert-<?php echo $tipe_pesan; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>

    <?php endif; ?>


    <!-- Form -->
    <form method="POST" action="">

        <div class="row">

            <!-- Nama -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Nama Lengkap
                </label>

                <input
                    type="text"
                    name="nama"
                    class="form-control"
                    placeholder="Masukkan nama lengkap"
                    value="<?php echo htmlspecialchars($nama ?? ''); ?>"
                    required
                >

            </div>


            <!-- Username -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    class="form-control"
                    placeholder="Masukkan username"
                    value="<?php echo htmlspecialchars($username ?? ''); ?>"
                    required
                >

            </div>


            <!-- Email -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control"
                    placeholder="contoh@email.com"
                    value="<?php echo htmlspecialchars($email ?? ''); ?>"
                    required
                >

            </div>


            <!-- Nomor HP -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Nomor HP
                </label>

                <input
                    type="text"
                    name="no_hp"
                    class="form-control"
                    placeholder="08xxxxxxxxxx"
                    value="<?php echo htmlspecialchars($no_hp ?? ''); ?>"
                >

            </div>


            <!-- Alamat -->
            <div class="col-12 mb-3">

                <label class="form-label">
                    Alamat
                </label>

                <textarea
                    name="alamat"
                    class="form-control"
                    rows="3"
                    placeholder="Masukkan alamat lengkap"
                ><?php echo htmlspecialchars($alamat ?? ''); ?></textarea>

            </div>


            <!-- Password -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Minimal 6 karakter"
                    required
                >

            </div>


            <!-- Konfirmasi Password -->
            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Konfirmasi Password
                </label>

                <input
                    type="password"
                    name="konfirmasi_password"
                    class="form-control"
                    placeholder="Ulangi password"
                    required
                >

            </div>

        </div>


        <!-- Button -->
        <button
            type="submit"
            class="btn btn-success btn-register w-100"
        >
            Daftar Sekarang
        </button>


        <!-- Login -->
        <div class="text-center mt-4">

            <span class="text-muted">
                Sudah punya akun?
            </span>

            <a
                href="login.php"
                class="login-link"
            >
                Login di sini
            </a>

        </div>


        <!-- Home -->
        <div class="text-center mt-2">

            <a
                href="index.php"
                class="text-muted text-decoration-none"
            >
                ← Kembali ke Home
            </a>

        </div>

    </form>

</div>

</body>

</html>