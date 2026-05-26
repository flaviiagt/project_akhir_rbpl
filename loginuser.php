<?php
include 'koneksi.php';
// Pastikan cookie session bertahan saat refresh (1 hari)
ini_set('session.cookie_lifetime', 86400);
session_start();

$error = "";

if (isset($_POST['submit'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password']; // Disarankan gunakan password_hash di produksi

    $query = "
    SELECT * 
    FROM User 
    WHERE username='$username' 
    AND password='$password'
    LIMIT 1
";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);

        // Simpan data ke session
        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role'] = $data['role'];
        $_SESSION['status'] = "login";

        // Redirect berdasarkan role sesuai dokumen RKPL
        if ($data['role'] == "Admin") {
            header("location:dashboard_admin.php");
            exit;
        } elseif ($data['role'] == "Mekanik") {
            header("location:dashboard_mekanik.php");
            exit;
        } elseif ($data['role'] == "Owner") {
            header("location:dashboard_owner.php");
            exit;
        } else {
            $error = "Role tidak dikenali!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Login Sistem Bengkel</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-blue-50 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-xl shadow-lg w-full max-w-md">
        <div class="flex flex-col items-center mb-8">
            <div class="bg-blue-600 p-3 rounded-full mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                </svg>
            </div>
            <h1 class="text-xl font-semibold text-gray-800">
                Login Sistem Bengkel
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Admin, Mekanik, dan Owner
            </p>

            <?php if ($error != ""): ?>
                <div class="bg-red-100 text-red-600 px-4 py-2 rounded-lg mt-4 text-sm w-full text-center">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
        </div>

        <form action="" method="POST">
            <div class="mb-5">
                <label class="block text-gray-700 text-sm font-medium mb-2">Username</label>
                <input type="text" name="username" required placeholder="Masukkan username"
                    class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
            </div>

            <div class="mb-8">
                <label class="block text-gray-700 text-sm font-medium mb-2">Password</label>
                <input type="password" name="password" required placeholder="Masukkan password"
                    class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
            </div>

            <div>
                <button type="submit" name="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-3 rounded-lg text-sm">
                    Masuk
                </button>
            </div>
        </form>
    </div>
</body>

</html>