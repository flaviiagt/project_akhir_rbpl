<?php
include 'koneksi.php';
session_start();

// Cek Login
if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

// Handle Delete
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM Transaksi WHERE id_transaksi = '$id_hapus'");
    header('Location: input_transaksi.php');
    exit;
}

// Handle Edit
$edit_mode = false;
$edit_data = array();
if (isset($_GET['edit'])) {
    $id_edit = mysqli_real_escape_string($conn, $_GET['edit']);
    $result_edit = mysqli_query($conn, "SELECT * FROM Transaksi WHERE id_transaksi = '$id_edit' LIMIT 1");
    if ($result_edit && mysqli_num_rows($result_edit) > 0) {
        $edit_mode = true;
        $edit_data = mysqli_fetch_assoc($result_edit);
    }
}

// Proses Simpan Transaksi (Insert)
if (isset($_POST['simpan'])) {
    $id_transaksi = mysqli_real_escape_string($conn, $_POST['id_transaksi']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis_transaksi']);
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal_transaksi']);
    $id_admin = mysqli_real_escape_string($conn, $_POST['id_admin']);
    $total = mysqli_real_escape_string($conn, $_POST['total']);

    $query = "INSERT INTO Transaksi (id_transaksi, jenis_transaksi, tanggal_transaksi, total, id_admin) 
              VALUES ('$id_transaksi', '$jenis', '$tanggal', '$total', '$id_admin')";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Data Transaksi Berhasil Disimpan!');</script>";
        header('Location: input_transaksi.php');
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// Proses Update Transaksi
if (isset($_POST['update'])) {
    $id_transaksi = mysqli_real_escape_string($conn, $_POST['id_transaksi']);
    $jenis = mysqli_real_escape_string($conn, $_POST['jenis_transaksi']);
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal_transaksi']);

    $query = "UPDATE Transaksi SET jenis_transaksi = '$jenis', tanggal_transaksi = '$tanggal' WHERE id_transaksi = '$id_transaksi'";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Data Transaksi Berhasil Diupdate!');</script>";
        header('Location: input_transaksi.php');
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// Ambil data user untuk edit
$id_user_display = '';
if ($edit_mode) {
    $user_result = mysqli_query($conn, "SELECT username FROM User WHERE id_user = '" . $edit_data['id_admin'] . "' LIMIT 1");
    if ($user_result && mysqli_num_rows($user_result) > 0) {
        $user_row = mysqli_fetch_assoc($user_result);
        $id_user_display = $user_row['username'];
    }
} else {
    if (isset($_SESSION['username'])) {
        $id_user_display = $_SESSION['username'];
    }
}

// Ambil list transaksi
$transaksi_list = mysqli_query($conn, "SELECT t.*, u.username FROM Transaksi t LEFT JOIN User u ON t.id_admin = u.id_user ORDER BY t.tanggal_transaksi DESC");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Input Transaksi - Intibaline</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-50 flex antialiased">
    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8">
        <div class="max-w-4xl mx-auto">
            <!-- Judul -->
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Manajemen Transaksi</h1>

            <!-- Form Input/Edit -->
            <div class="bg-white p-8 rounded-xl shadow-sm mb-8">
                <h2 class="text-xl font-bold text-gray-800 mb-6">
                    <?= $edit_mode ? 'Edit Transaksi' : 'Form Transaksi Baru' ?>
                </h2>

                <form action="" method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">ID Transaksi</label>
                        <input type="text" name="id_transaksi"
                            value="<?= $edit_mode ? htmlspecialchars($edit_data['id_transaksi']) : 'TRX-' . date('YmdHis') ?>"
                            readonly
                            class="w-full mt-1 p-3 bg-gray-100 border rounded-lg outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Jenis Transaksi</label>
                        <select name="jenis_transaksi" class="w-full mt-1 p-3 border rounded-lg outline-none text-sm">
                            <option value="Penjualan" <?= ($edit_mode && $edit_data['jenis_transaksi'] == 'Penjualan') ? 'selected' : '' ?>>Penjualan Sparepart</option>
                            <option value="Servis" <?= ($edit_mode && $edit_data['jenis_transaksi'] == 'Servis') ? 'selected' : '' ?>>Servis Kendaraan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tanggal</label>
                        <input type="date" name="tanggal_transaksi"
                            value="<?= $edit_mode ? htmlspecialchars($edit_data['tanggal_transaksi']) : date('Y-m-d') ?>"
                            required
                            class="w-full mt-1 p-3 border rounded-lg outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            Total Pembayaran
                        </label>

                        <input
                            type="number"
                            name="total"
                            required

                            value="<?= $edit_mode ? htmlspecialchars($edit_data['total']) : '' ?>"

                            class="w-full mt-1 p-3 border rounded-lg outline-none text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Admin</label>
                        <input type="text" value="<?= htmlspecialchars($id_user_display) ?>" readonly class="w-full mt-1 p-3 bg-gray-100 border rounded-lg outline-none text-sm">
                        <input type="hidden" name="id_admin" value="<?= $edit_mode ? htmlspecialchars($edit_data['id_admin']) : ($SESSION['id_user'] ?? 'U001') ?>">
                    </div>

                    <div class="flex gap-3 pt-4">
                        <button type="submit" name="<?= $edit_mode ? 'update' : 'simpan' ?>" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-bold hover:bg-blue-700 transition">
                            <?= $edit_mode ? 'Update Transaksi' : 'Simpan Transaksi' ?>
                        </button>
                        <?php if ($edit_mode): ?>
                            <a href="input_transaksi.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-center font-medium">
                                Batal Edit
                            </a>
                        <?php endif; ?>
                        <a href="dashboard_admin.php" class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-center font-medium">
                            Kembali
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tabel List Transaksi -->
            <div class="bg-white p-8 rounded-xl shadow-sm">
                <h2 class="text-xl font-bold text-gray-800 mb-6">Daftar Transaksi</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100 border-b-2 border-gray-300">
                            <tr>
                                <th class="p-3 text-left">ID Transaksi</th>
                                <th class="p-3 text-left">Jenis</th>
                                <th class="p-3 text-left">Tanggal</th>
                                <th class="p-3 text-left">Total</th>
                                <th class="p-3 text-left">Admin</th>
                                <th class="p-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($transaksi_list && mysqli_num_rows($transaksi_list) > 0) {
                                while ($row = mysqli_fetch_assoc($transaksi_list)) {
                            ?>
                                    <tr class="border-b hover:bg-gray-50 transition">
                                        <td class="p-3 font-mono text-xs text-gray-600"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded text-white text-xs font-medium <?= $row['jenis_transaksi'] == 'Penjualan' ? 'bg-blue-500' : 'bg-green-500' ?>">
                                                <?= htmlspecialchars($row['jenis_transaksi']) ?>
                                            </span>
                                        </td>
                                        <td class="p-3"><?= htmlspecialchars($row['tanggal_transaksi']) ?></td>
                                        <td class="p-3 font-bold text-gray-800">Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                                        <td class="p-3"><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                                        <td class="p-3 text-center space-x-2">
                                            <a href="?edit=<?= urlencode($row['id_transaksi']) ?>" class="text-blue-600 hover:underline font-medium text-xs">Edit</a>
                                            <a href="?hapus=<?= urlencode($row['id_transaksi']) ?>" onclick="return confirm('Hapus transaksi ini?')" class="text-red-600 hover:underline font-medium text-xs">Hapus</a>
                                            <a href="nota_transaksi.php?id=<?= $row['id_transaksi'] ?>"
                                                target="_blank"
                                                class="text-green-600 hover:underline font-medium text-xs">
                                                Cetak Nota
                                            </a>
                                        </td>
                                    </tr>
                            <?php
                                }
                            } else {
                                echo '<tr><td colspan="6" class="p-3 text-center text-gray-500">Belum ada data transaksi.</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

</body>

</html>