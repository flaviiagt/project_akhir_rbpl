<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

$query_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM Transaksi");
$total_transaksi = mysqli_fetch_assoc($query_transaksi)['total'];

$query_sparepart = mysqli_query($conn, "SELECT SUM(stok) as total FROM Sparepart");
$total_stok = mysqli_fetch_assoc($query_sparepart)['total'] ?? 0;

$query_masuk = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM Barang_masuk");
$total_masuk = mysqli_fetch_assoc($query_masuk)['total'] ?? 0;

$query_keluar = mysqli_query($conn, "SELECT SUM(jumlah) as total FROM Barang_keluar");
$total_keluar = mysqli_fetch_assoc($query_keluar)['total'] ?? 0;

// ✅ FIX: hitung laporan pending dari status_proses
$query_pending = mysqli_query($conn, "
    SELECT COUNT(*) as total FROM penggunaan_sparepart 
    WHERE (CASE WHEN status_proses = '' THEN 'pending' ELSE status_proses END) = 'pending'
      AND (status IS NULL OR status <> 'rejected')
");
$total_pending = mysqli_fetch_assoc($query_pending)['total'] ?? 0;

// ✅ FIX: laporan terbaru dengan status yang benar
$query_penggunaan_terbaru = mysqli_query($conn, "
    SELECT ps.*, s.nama_sparepart, u.username as nama_mekanik
    FROM penggunaan_sparepart ps
    JOIN Sparepart s ON ps.id_sparepart = s.id_sparepart
    JOIN User u ON ps.id_mekanik = u.id_user
    ORDER BY ps.tanggal DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Intibaline</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex antialiased">

<?php include 'sidebar.php'; ?>

    <main class="flex-1 ml-64 p-8">

        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Sistem Informasi Bengkel Intibaline</h1>
                <p class="text-gray-500 text-sm">Selamat datang kembali, mari kelola bengkel hari ini.</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-medium text-gray-800"><?php echo date('l, d F Y'); ?></p>
                <p class="text-xs text-gray-500">Status: <span class="text-green-500 font-bold uppercase">Online</span></p>
            </div>
        </header>

        <!-- CARDS: sekarang 5 kolom, ada card Laporan Pending -->
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-5 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-600">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Jumlah Transaksi</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-gray-800"><?= $total_transaksi ?></h3>
                    <span class="text-blue-600 bg-blue-50 px-2 py-1 rounded text-xs">Total</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Stok Sparepart</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-gray-800"><?= $total_stok ?></h3>
                    <span class="text-green-600 bg-green-50 px-2 py-1 rounded text-xs">Unit</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-orange-400">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Barang Masuk</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-gray-800"><?= $total_masuk ?></h3>
                    <span class="text-orange-600 bg-orange-50 px-2 py-1 rounded text-xs">Item</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-red-400">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Barang Keluar</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-gray-800"><?= $total_keluar ?></h3>
                    <span class="text-red-600 bg-red-50 px-2 py-1 rounded text-xs">Item</span>
                </div>
            </div>
            <!-- ✅ Card baru: laporan pending -->
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-yellow-400">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Laporan Pending</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-3xl font-bold text-yellow-500"><?= $total_pending ?></h3>
                    <a href="laporan_penggunaan.php" class="text-yellow-600 bg-yellow-50 px-2 py-1 rounded text-xs hover:underline">Cek</a>
                </div>
            </div>
        </div>

        <!-- TABEL: Laporan Penggunaan Terbaru -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Laporan Penggunaan Sparepart Terbaru</h3>
                <a href="laporan_penggunaan.php" class="text-blue-600 text-sm font-semibold hover:underline">Lihat Semua</a>
            </div>
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Mekanik</th>
                        <th class="px-6 py-4">Sparepart</th>
                        <th class="px-6 py-4 text-center">Jumlah</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php while ($p = mysqli_fetch_assoc($query_penggunaan_terbaru)):
                        $st = strtolower(trim($p['status_proses'] ?? $p['status'] ?? 'menunggu'));
                        $isApproved = in_array($st, ['diproses', 'approved', 'disetujui']);
                        $isRejected = in_array($st, ['ditolak', 'rejected']);
                    ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 text-gray-600"><?= date('d M Y', strtotime($p['tanggal'])) ?></td>
                        <td class="px-6 py-4 font-semibold text-gray-800"><?= htmlspecialchars($p['nama_mekanik']) ?></td>
                        <td class="px-6 py-4 text-gray-800"><?= htmlspecialchars($p['nama_sparepart']) ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded-md font-bold"><?= $p['jumlah'] ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <?php if ($isApproved): ?>
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-green-100 text-green-600">Disetujui</span>
                            <?php elseif ($isRejected): ?>
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-red-100 text-red-600">Ditolak</span>
                            <?php else: ?>
                                <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-yellow-100 text-yellow-600">Menunggu</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- TABEL: Transaksi Terakhir -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Aktivitas Transaksi Terakhir</h3>
            </div>
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">ID Transaksi</th>
                        <th class="px-6 py-4">Jenis</th>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Total</th>
                        <th class="px-6 py-4">Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php
                    $res_trans = mysqli_query($conn, "SELECT * FROM Transaksi ORDER BY created_at DESC LIMIT 5");
                    while ($row = mysqli_fetch_assoc($res_trans)):
                    ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4 font-medium text-gray-800">#<?= $row['id_transaksi'] ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase <?= $row['jenis_transaksi'] == 'Servis' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600' ?>">
                                <?= $row['jenis_transaksi'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $row['tanggal_transaksi'] ?></td>
                        <td class="px-6 py-4 text-sm font-semibold text-gray-800">Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $row['id_admin'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </main>

</body>
</html>