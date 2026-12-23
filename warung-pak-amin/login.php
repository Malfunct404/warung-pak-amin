
<?php
session_start();

require_once "config/koneksi.php";

$pesan = "";
$tipe_pesan = "";
$login_berhasil_member = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $login = trim($_POST["login"] ?? "");
    $password = $_POST["password"] ?? "";

    // Validasi input
    if (empty($login) || empty($password)) {

        $pesan = "Username/email dan password wajib diisi.";
        $tipe_pesan = "danger";

    } else {

        // Cari user berdasarkan username atau email
        $query = mysqli_prepare(
            $koneksi,
            "SELECT id_user, nama, username, email, password, no_hp, alamat, role, status
             FROM users
             WHERE username = ? OR email = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param(
            $query,
            "ss",
            $login,
            $login
        );

        mysqli_stmt_execute($query);

        $hasil = mysqli_stmt_get_result($query);

        if (mysqli_num_rows($hasil) == 1) {

            $user = mysqli_fetch_assoc($hasil);

            // Cek status akun
            if ($user["status"] !== "aktif") {

                $pesan = "Akun Anda sedang tidak aktif.";
                $tipe_pesan = "danger";

            }

            // Verifikasi password
            elseif (password_verify($password, $user["password"])) {

                // Regenerasi session ID untuk keamanan
                session_regenerate_id(true);

                // Simpan data user ke session
                $_SESSION["login"] = true;
                $_SESSION["id_user"] = $user["id_user"];
                $_SESSION["nama"] = $user["nama"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["no_hp"] = $user["no_hp"];
                $_SESSION["alamat"] = $user["alamat"];
                $_SESSION["role"] = $user["role"];

                // Redirect berdasarkan role
                if ($user["role"] === "admin") {

                    header("Location: admin/dashboard.php");
                    exit;

                } elseif ($user["role"] === "member") {

                    // Tampilkan loading screen untuk member
                    $login_berhasil_member = true;

                } else {

                    session_unset();
                    session_destroy();

                    $pesan = "Role akun tidak valid.";
                    $tipe_pesan = "danger";
                }

            } else {

                $pesan = "Username/email atau password salah.";
                $tipe_pesan = "danger";
            }

        } else {

            $pesan = "Username/email atau password salah.";
            $tipe_pesan = "danger";
        }

        mysqli_stmt_close($query);
    }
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

    <title>Login - Warung Pak Amin</title>

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Google Font -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <style>

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            margin: 0;

            background: linear-gradient(
                135deg,
                #198754,
                #63c174
            );

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 20px;
        }

        /* =========================
           LOGIN CARD
        ========================= */

        .login-card {
            width: 100%;
            max-width: 430px;

            background: #ffffff;

            border-radius: 20px;

            padding: 40px 35px;

            box-shadow:
                0 15px 40px rgba(0, 0, 0, 0.15);
        }

        /* LOGO LOGIN */

        .logo {
            width: 100px;
            height: 100px;

            background: #ffffff;

            border-radius: 50%;

            display: flex;
            align-items: center;
            justify-content: center;

            margin: 0 auto 20px;

            overflow: hidden;

            box-shadow:
                0 5px 20px rgba(25, 135, 84, .12);
        }

        .login-logo {
            width: 90px;
            height: 90px;

            object-fit: contain;
        }

        .judul {
            color: #198754;
            font-weight: 700;
        }

        .subjudul {
            color: #777;
            font-size: 14px;
        }

        .form-label {
            font-weight: 500;
        }

        .form-control {
            padding: 12px 14px;
            border-radius: 10px;
        }

        .form-control:focus {
            border-color: #198754;

            box-shadow:
                0 0 0 0.2rem rgba(25, 135, 84, 0.15);
        }

        .btn-login {
            background: #198754;
            border: none;
            border-radius: 10px;

            padding: 12px;

            font-weight: 600;
            color: white;
        }

        .btn-login:hover {
            background: #157347;
            color: white;
        }

        .register-link {
            color: #198754;
            text-decoration: none;
            font-weight: 600;
        }

        .register-link:hover {
            text-decoration: underline;
        }

        .home-link {
            color: #777;
            text-decoration: none;
            font-size: 14px;
        }

        .home-link:hover {
            color: #198754;
        }

        /* =========================
           LOADING SCREEN MEMBER
        ========================= */

        .loading-screen {
            position: fixed;
            inset: 0;

            z-index: 9999;

            width: 100%;
            min-height: 100vh;

            background: linear-gradient(
                135deg,
                #198754,
                #157347,
                #0f6840
            );

            display: flex;
            align-items: center;
            justify-content: center;

            overflow: hidden;
            color: #ffffff;
        }

        .loading-content {
            text-align: center;
            padding: 25px;

            animation: contentMasuk .8s ease both;
        }

        .loading-logo-wrapper {
            width: 190px;
            height: 190px;

            margin: 0 auto 25px;

            background: #ffffff;

            border-radius: 35px;

            display: flex;
            align-items: center;
            justify-content: center;

            box-shadow:
                0 15px 45px rgba(0, 0, 0, 0.2);

            animation:
                logoMasuk 1.2s ease-in-out infinite alternate;
        }

        .loading-logo {
            width: 155px;
            height: 155px;

            object-fit: contain;

            animation: logoPutarMasuk 1s ease both;
        }

        .loading-title {
            font-size: 30px;
            font-weight: 800;

            letter-spacing: 1px;

            margin-bottom: 8px;

            animation: teksMasuk 1s ease both;
        }

        .loading-subtitle {
            font-size: 14px;
            color: rgba(255,255,255,.85);

            margin-bottom: 30px;
        }

        .loading-text {
            font-size: 13px;
            color: rgba(255,255,255,.9);

            margin-bottom: 15px;
        }

        .loading-dots {
            display: flex;
            justify-content: center;
            gap: 8px;
        }

        .loading-dots span {
            width: 10px;
            height: 10px;

            background: #ffffff;

            border-radius: 50%;

            animation: titikLoading .8s infinite alternate;
        }

        .loading-dots span:nth-child(2) {
            animation-delay: .2s;
        }

        .loading-dots span:nth-child(3) {
            animation-delay: .4s;
        }

        /* DEKORASI BACKGROUND */

        .loading-circle {
            position: absolute;

            border: 1px solid rgba(255,255,255,.12);

            border-radius: 50%;

            pointer-events: none;
        }

        .circle-1 {
            width: 350px;
            height: 350px;

            top: -150px;
            left: -120px;
        }

        .circle-2 {
            width: 450px;
            height: 450px;

            bottom: -250px;
            right: -150px;
        }

        /* ANIMASI */

        @keyframes logoMasuk {
            from {
                transform: scale(.92);
            }

            to {
                transform: scale(1.04);
            }
        }

        @keyframes logoPutarMasuk {
            from {
                opacity: 0;
                transform: scale(.5) rotate(-12deg);
            }

            to {
                opacity: 1;
                transform: scale(1) rotate(0);
            }
        }

        @keyframes contentMasuk {
            from {
                opacity: 0;
                transform: translateY(25px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes teksMasuk {
            from {
                opacity: 0;
                letter-spacing: 8px;
            }

            to {
                opacity: 1;
                letter-spacing: 1px;
            }
        }

        @keyframes titikLoading {
            from {
                opacity: .35;
                transform: translateY(0);
            }

            to {
                opacity: 1;
                transform: translateY(-7px);
            }
        }

        /* RESPONSIVE */

        @media (max-width: 576px) {

            .login-card {
                padding: 35px 25px;
            }

            .loading-logo-wrapper {
                width: 155px;
                height: 155px;

                border-radius: 28px;
            }

            .loading-logo {
                width: 125px;
                height: 125px;
            }

            .loading-title {
                font-size: 23px;
            }

        }

        /* AKSESIBILITAS */

        @media (prefers-reduced-motion: reduce) {

            .loading-content,
            .loading-logo-wrapper,
            .loading-logo,
            .loading-title,
            .loading-dots span {
                animation: none;
            }

        }

    </style>

</head>

<body>

<?php if ($login_berhasil_member): ?>

    <!-- =========================
         LOADING SCREEN MEMBER
    ========================= -->

    <div class="loading-screen">

        <div class="loading-circle circle-1"></div>
        <div class="loading-circle circle-2"></div>

        <div class="loading-content">

            <!-- LOGO ASLI WARUNG PAK AMIN -->
            <div class="loading-logo-wrapper">

                <img
                    src="assets/logo-warung-pak-amin.png"
                    alt="Logo Warung Pak Amin"
                    class="loading-logo"
                >

            </div>

            <h1 class="loading-title">
                WARUNG PAK AMIN
            </h1>

            <p class="loading-subtitle">
                Selamat datang,
                <?= htmlspecialchars($_SESSION["nama"]) ?>!
            </p>

            <p class="loading-text">
                Sedang menyiapkan halaman untuk kamu
            </p>

            <div class="loading-dots">
                <span></span>
                <span></span>
                <span></span>
            </div>

        </div>

    </div>

    <script>

        // Setelah animasi selesai,
        // masuk ke halaman member.
        setTimeout(function () {

            window.location.replace("member/home.php");

        }, 2800);

    </script>

<?php else: ?>

    <!-- =========================
         HALAMAN LOGIN
    ========================= -->

    <div class="login-card">

        <!-- LOGO ASLI -->
        <div class="logo">

            <img
                src="assets/logo-warung-pak-amin.png"
                alt="Logo Warung Pak Amin"
                class="login-logo"
            >

        </div>

        <!-- JUDUL -->
        <div class="text-center mb-4">

            <h2 class="judul mb-1">
                Warung Pak Amin
            </h2>

            <p class="subjudul mb-0">
                Silakan login untuk melanjutkan
            </p>

        </div>

        <!-- PESAN -->
        <?php if (!empty($pesan)): ?>

            <div
                class="alert alert-<?= htmlspecialchars($tipe_pesan) ?>"
                role="alert"
            >
                <?= htmlspecialchars($pesan) ?>
            </div>

        <?php endif; ?>

        <!-- FORM LOGIN -->
        <form method="POST" action="">

            <!-- USERNAME / EMAIL -->
            <div class="mb-3">

                <label class="form-label">
                    Username atau Email
                </label>

                <input
                    type="text"
                    name="login"
                    class="form-control"
                    placeholder="Masukkan username atau email"
                    value="<?= htmlspecialchars($_POST["login"] ?? "") ?>"
                    autocomplete="username"
                    required
                >

            </div>

            <!-- PASSWORD -->
            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

            </div>

            <!-- BUTTON LOGIN -->
            <button
                type="submit"
                class="btn btn-login w-100"
            >
                Login
            </button>

        </form>

        <!-- REGISTER -->
        <div class="text-center mt-4">

            <span class="text-muted">
                Belum punya akun?
            </span>

            <a
                href="register.php"
                class="register-link"
            >
                Daftar Sekarang
            </a>

        </div>

        <!-- HOME -->
        <div class="text-center mt-3">

            <a
                href="index.php"
                class="home-link"
            >
                ← Kembali ke Home
            </a>

        </div>

    </div>

<?php endif; ?>

</body>
</html>
