<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] != "Mekanik") {
    header("location:loginuser.php");
    exit;
}

$username  = $_SESSION['username'];
$id_user   = $_SESSION['id_user'];

$q_sparepart = mysqli_query($conn, "SELECT COUNT(*) as total FROM sparepart");
$total_sparepart = mysqli_fetch_assoc($q_sparepart)['total'];

$q_pending = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM penggunaan_sparepart
    WHERE id_mekanik = '$id_user' AND status = 'pending'
");
$total_pending = mysqli_fetch_assoc($q_pending)['total'];

$q_approved = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM penggunaan_sparepart
    WHERE id_mekanik = '$id_user' AND status = 'approved'
");
$total_approved = mysqli_fetch_assoc($q_approved)['total'];

$sparepart = mysqli_query($conn, "SELECT * FROM sparepart ORDER BY nama_sparepart ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mekanik - Intibaline</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex antialiased">

<?php include 'sidebarmekanik.php'; ?>

    <main class="flex-1 ml-64 p-8">

        <!-- HEADER -->
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Dashboard Mekanik</h1>
                <p class="text-gray-500 text-sm">Selamat datang kembali, kelola laporan sparepart hari ini.</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-800"><?php echo date('l, d F Y'); ?></p>
                    <p class="text-xs text-gray-500">Status: <span class="text-green-500 font-bold uppercase">Online</span></p>
                </div>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-medium">
                    Logout
                </a>
            </div>
        </header>

        <!-- CARDS -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-600">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Item Tersedia</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-gray-800"><?php echo $total_sparepart; ?></h3>
                    <span class="text-blue-600 bg-blue-50 px-2 py-1 rounded text-xs">Total</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-yellow-400">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Laporan Pending</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-yellow-500"><?php echo $total_pending; ?></h3>
                    <span class="text-yellow-600 bg-yellow-50 px-2 py-1 rounded text-xs">Pending</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Laporan Disetujui</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-green-500"><?php echo $total_approved; ?></h3>
                    <span class="text-green-600 bg-green-50 px-2 py-1 rounded text-xs">Approved</span>
                </div>
            </div>
        </div>

        <!-- TABEL STOK -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Stok Sparepart Tersedia</h3>
            </div>
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">ID Sparepart</th>
                        <th class="px-6 py-4">Nama Sparepart</th>
                        <th class="px-6 py-4">Stok</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php while($sp = mysqli_fetch_assoc($sparepart)) { ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($sp['id_sparepart']); ?></td>
                        <td class="px-6 py-4 font-medium text-gray-800"><?php echo htmlspecialchars($sp['nama_sparepart']); ?></td>
                        <td class="px-6 py-4 text-sm text-gray-800"><?php echo $sp['stok']; ?> unit</td>
                        <td class="px-6 py-4">
                            <?php if ($sp['stok'] <= 5): ?>
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-600">Stok Rendah</span>
                            <?php else: ?>
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-green-100 text-green-600">Aman</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

    </main>

</body>
</html>