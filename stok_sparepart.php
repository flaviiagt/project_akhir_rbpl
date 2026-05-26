<?php
include 'koneksi.php';
session_start();

// Proteksi Login
if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

// Logika Pencarian jika ada
$search = "";
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $query = "SELECT * FROM Sparepart WHERE nama_sparepart LIKE '%$search%' OR id_sparepart LIKE '%$search%'";
} else {
    $query = "SELECT * FROM Sparepart ORDER BY nama_sparepart ASC";
}

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Sparepart - Intibaline</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        html { overflow-y: scroll; } 
    </style>
</head>
<body class="bg-gray-50 flex antialiased">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8">
        
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Cek Stok Sparepart</h1>
                <p class="text-gray-500 text-sm">Pantau ketersediaan suku cadang secara real-time.</p>
            </div>
            
            <form action="" method="GET" class="flex gap-2">
                <input type="text" name="search" placeholder="Cari sparepart..." value="<?php echo $search; ?>"
                    class="px-4 py-2 border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none text-sm w-64">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700 transition">
                    Cari
                </button>
            </form>
        </header>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4 text-center">ID</th>
                        <th class="px-6 py-4">Nama Sparepart</th>
                        <th class="px-6 py-4">Harga Satuan</th>
                        <th class="px-6 py-4 text-center">Stok</th>
                        <th class="px-6 py-4 text-center">Satuan</th>
                        <th class="px-6 py-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php 
                    if (mysqli_num_rows($result) > 0) {
                        while($row = mysqli_fetch_assoc($result)) { 
                            // Logika Status Stok
                            $stok = $row['stok'];
                            if ($stok <= 0) {
                                $status_bg = "bg-red-100 text-red-600";
                                $status_text = "Habis";
                            } elseif ($stok <= 5) {
                                $status_bg = "bg-orange-100 text-orange-600";
                                $status_text = "Hampir Habis";
                            } else {
                                $status_bg = "bg-green-100 text-green-600";
                                $status_text = "Tersedia";
                            }
                    ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-center font-mono text-sm text-gray-500"><?php echo $row['id_sparepart']; ?></td>
                        <td class="px-6 py-4 font-bold text-gray-800"><?php echo $row['nama_sparepart']; ?></td>
                        <td class="px-6 py-4 text-sm">Rp <?php echo number_format($row['harga'], 0, ',', '.'); ?></td>
                        <td class="px-6 py-4 text-center font-semibold <?php echo ($stok <= 5) ? 'text-red-600' : 'text-gray-800'; ?>">
                            <?php echo $stok; ?>
                        </td>
                        <td class="px-6 py-4 text-center text-sm text-gray-600"><?php echo $row['satuan']; ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase <?php echo $status_bg; ?>">
                                <?php echo $status_text; ?>
                            </span>
                        </td>
                    </tr>
                    <?php 
                        } 
                    } else {
                        echo "<tr><td colspan='6' class='px-6 py-10 text-center text-gray-500'>Data tidak ditemukan.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>