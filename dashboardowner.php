<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] != "Owner") {
    header("location:loginuser.php");
    exit;
}

// ==========================
// FILTER PERIODE
// ==========================
$tgl_mulai = isset($_GET['tgl_mulai']) && $_GET['tgl_mulai'] !== '' 
    ? mysqli_real_escape_string($conn, $_GET['tgl_mulai']) 
    : null;
$tgl_akhir = isset($_GET['tgl_akhir']) && $_GET['tgl_akhir'] !== '' 
    ? mysqli_real_escape_string($conn, $_GET['tgl_akhir']) 
    : null;

// Bangun WHERE clause
$where = "WHERE 1=1";
if ($tgl_mulai) $where .= " AND t.tanggal_transaksi >= '$tgl_mulai'";
if ($tgl_akhir) $where .= " AND t.tanggal_transaksi <= '$tgl_akhir'";

$where_plain = "WHERE 1=1";
if ($tgl_mulai) $where_plain .= " AND tanggal_transaksi >= '$tgl_mulai'";
if ($tgl_akhir) $where_plain .= " AND tanggal_transaksi <= '$tgl_akhir'";

// ==========================
// STATISTIK UTAMA
// ==========================

// Total pendapatan
$q_pendapatan = mysqli_query($conn, "SELECT SUM(total) as total FROM Transaksi $where_plain");
$total_pendapatan = mysqli_fetch_assoc($q_pendapatan)['total'] ?? 0;

// Total transaksi
$q_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM Transaksi $where_plain");
$total_transaksi = mysqli_fetch_assoc($q_transaksi)['total'] ?? 0;

// Rata-rata transaksi
$rata_rata = $total_transaksi > 0 ? $total_pendapatan / $total_transaksi : 0;

// Nilai stok
$q_stok = mysqli_query($conn, "SELECT SUM(stok * harga) as total FROM Sparepart");
$nilai_stok = mysqli_fetch_assoc($q_stok)['total'] ?? 0;

// Transaksi Penjualan
$q_penjualan = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(total) as omzet FROM Transaksi $where_plain AND jenis_transaksi = 'Penjualan'");
$data_penjualan = mysqli_fetch_assoc($q_penjualan);

// Transaksi Servis
$q_servis = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(total) as omzet FROM Transaksi $where_plain AND jenis_transaksi = 'Servis'");
$data_servis = mysqli_fetch_assoc($q_servis);

// ==========================
// TOP 5 SPAREPART TERLARIS
// ==========================
$top_where = "WHERE 1=1";
if ($tgl_mulai) $top_where .= " AND t.tanggal_transaksi >= '$tgl_mulai'";
if ($tgl_akhir) $top_where .= " AND t.tanggal_transaksi <= '$tgl_akhir'";

$q_top = mysqli_query($conn, "
    SELECT 
        s.nama_sparepart,
        SUM(dt.jumlah) AS total_terjual,
        SUM(dt.subtotal) AS total_nilai
    FROM detail_transaksi dt
    JOIN Sparepart s ON dt.id_sparepart = s.id_sparepart
    JOIN Transaksi t ON dt.id_transaksi = t.id_transaksi
    $top_where
    GROUP BY dt.id_sparepart, s.nama_sparepart
    ORDER BY total_terjual DESC
    LIMIT 5
");

// ==========================
// DETAIL TRANSAKSI
// ==========================
$q_detail = mysqli_query($conn, "
    SELECT 
        t.id_transaksi,
        t.jenis_transaksi,
        t.tanggal_transaksi,
        t.total,
        u.username AS nama_admin,
        COUNT(dt.id_detail) AS jumlah_item
    FROM Transaksi t
    JOIN User u ON t.id_admin = u.id_user
    LEFT JOIN detail_transaksi dt ON t.id_transaksi = dt.id_transaksi
    $where
    GROUP BY t.id_transaksi, t.jenis_transaksi, t.tanggal_transaksi, t.total, u.username
    ORDER BY t.tanggal_transaksi DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Owner - Intibaline</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex antialiased">

<?php include 'sidebarowner.php'; ?>

    <main class="flex-1 ml-64 p-8">

        <!-- HEADER -->
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Dashboard Owner</h1>
                <p class="text-gray-500 text-sm">Laporan kinerja dan transaksi bengkel Intibaline.</p>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <p class="text-sm font-medium text-gray-800"><?php echo date('l, d F Y'); ?></p>
                    <p class="text-xs text-gray-500">Status: <span class="text-green-500 font-bold uppercase">Online</span></p>
                </div>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-medium transition">
                    Logout
                </a>
            </div>
        </header>

        <!-- FILTER PERIODE -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b">
                <h3 class="font-bold text-gray-800">Filter Periode Laporan</h3>
            </div>
            <form method="GET" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Tanggal Mulai</label>
                        <input type="date" name="tgl_mulai" value="<?= htmlspecialchars($_GET['tgl_mulai'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Tanggal Akhir</label>
                        <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($_GET['tgl_akhir'] ?? '') ?>"
                            class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div class="flex gap-2">
                        <button type="submit"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-3 rounded-lg text-sm font-semibold transition">
                            Terapkan Filter
                        </button>
                        <a href="dashboard_owner.php"
                            class="flex-1 text-center bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-3 rounded-lg text-sm font-semibold transition">
                            Reset
                        </a>
                    </div>
                </div>
                <?php if ($tgl_mulai || $tgl_akhir): ?>
                <p class="text-xs text-blue-600 mt-3">
                    Menampilkan data: 
                    <?= $tgl_mulai ? date('d M Y', strtotime($tgl_mulai)) : 'awal' ?>
                    &nbsp;→&nbsp;
                    <?= $tgl_akhir ? date('d M Y', strtotime($tgl_akhir)) : 'sekarang' ?>
                </p>
                <?php endif; ?>
            </form>
        </div>

        <!-- CARDS STATISTIK -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-600">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Total Pendapatan</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-2xl font-bold text-gray-800">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h3>
                    <span class="text-blue-600 bg-blue-50 px-2 py-1 rounded text-xs">IDR</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-green-500">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Total Transaksi</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-2xl font-bold text-gray-800"><?= $total_transaksi ?></h3>
                    <span class="text-green-600 bg-green-50 px-2 py-1 rounded text-xs">Total</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-purple-500">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Rata-rata Transaksi</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-2xl font-bold text-gray-800">Rp <?= number_format($rata_rata, 0, ',', '.') ?></h3>
                    <span class="text-purple-600 bg-purple-50 px-2 py-1 rounded text-xs">Avg</span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-orange-400">
                <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-2">Nilai Stok</p>
                <div class="flex justify-between items-end">
                    <h3 class="text-2xl font-bold text-gray-800">Rp <?= number_format($nilai_stok, 0, ',', '.') ?></h3>
                    <span class="text-orange-600 bg-orange-50 px-2 py-1 rounded text-xs">Aset</span>
                </div>
            </div>
        </div>

        <!-- BREAKDOWN PENJUALAN VS SERVIS -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-blue-400">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-1">Penjualan</p>
                        <h3 class="text-2xl font-bold text-gray-800">Rp <?= number_format($data_penjualan['omzet'] ?? 0, 0, ',', '.') ?></h3>
                    </div>
                    <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-blue-100 text-blue-600">
                        <?= $data_penjualan['total'] ?? 0 ?> Transaksi
                    </span>
                </div>
                <?php
                $pct_penjualan = $total_pendapatan > 0 ? (($data_penjualan['omzet'] ?? 0) / $total_pendapatan * 100) : 0;
                ?>
                <div class="w-full bg-gray-100 rounded-full h-2">
                    <div class="bg-blue-500 h-2 rounded-full" style="width: <?= min(100, round($pct_penjualan)) ?>%"></div>
                </div>
                <p class="text-xs text-gray-400 mt-1"><?= round($pct_penjualan, 1) ?>% dari total pendapatan</p>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm border-l-4 border-purple-400">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <p class="text-gray-500 text-xs font-bold uppercase tracking-wider mb-1">Servis</p>
                        <h3 class="text-2xl font-bold text-gray-800">Rp <?= number_format($data_servis['omzet'] ?? 0, 0, ',', '.') ?></h3>
                    </div>
                    <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase bg-purple-100 text-purple-600">
                        <?= $data_servis['total'] ?? 0 ?> Transaksi
                    </span>
                </div>
                <?php
                $pct_servis = $total_pendapatan > 0 ? (($data_servis['omzet'] ?? 0) / $total_pendapatan * 100) : 0;
                ?>
                <div class="w-full bg-gray-100 rounded-full h-2">
                    <div class="bg-purple-500 h-2 rounded-full" style="width: <?= min(100, round($pct_servis)) ?>%"></div>
                </div>
                <p class="text-xs text-gray-400 mt-1"><?= round($pct_servis, 1) ?>% dari total pendapatan</p>
            </div>
        </div>

        <!-- TOP 5 SPAREPART TERLARIS -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b">
                <h3 class="font-bold text-gray-800">Top 5 Sparepart Terlaris</h3>
                <p class="text-gray-500 text-xs mt-1">Berdasarkan jumlah unit terjual dalam periode yang dipilih.</p>
            </div>
            <div class="p-6">
                <?php
                $rank = 1;
                $has_top = false;
                $colors = ['bg-blue-600', 'bg-purple-500', 'bg-green-500', 'bg-orange-400', 'bg-red-400'];
                while ($top = mysqli_fetch_assoc($q_top)):
                    $has_top = true;
                    $color = $colors[$rank - 1] ?? 'bg-gray-400';
                ?>
                <div class="flex items-center justify-between py-3 <?= $rank < 5 ? 'border-b border-gray-50' : '' ?>">
                    <div class="flex items-center gap-4">
                        <span class="w-8 h-8 rounded-full <?= $color ?> text-white text-sm font-bold flex items-center justify-center flex-shrink-0">
                            <?= $rank ?>
                        </span>
                        <div>
                            <p class="font-semibold text-gray-800 text-sm"><?= htmlspecialchars($top['nama_sparepart']) ?></p>
                            <p class="text-xs text-gray-400"><?= $top['total_terjual'] ?> unit terjual</p>
                        </div>
                    </div>
                    <span class="font-bold text-green-600 text-sm">
                        Rp <?= number_format($top['total_nilai'], 0, ',', '.') ?>
                    </span>
                </div>
                <?php $rank++; endwhile; ?>
                <?php if (!$has_top): ?>
                <p class="text-center text-gray-400 text-sm py-6">Tidak ada data sparepart terjual pada periode ini.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- DETAIL TRANSAKSI -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Detail Transaksi</h3>
                <span class="text-xs text-gray-400"><?= mysqli_num_rows($q_detail) ?> transaksi ditemukan</span>
            </div>
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">No. Transaksi</th>
                        <th class="px-6 py-4">Jenis</th>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Admin</th>
                        <th class="px-6 py-4 text-center">Items</th>
                        <th class="px-6 py-4 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (mysqli_num_rows($q_detail) > 0):
                        while ($row = mysqli_fetch_assoc($q_detail)): ?>
                    <tr class="hover:bg-gray-50 transition text-sm">
                        <td class="px-6 py-4 font-medium text-gray-800"><?= htmlspecialchars($row['id_transaksi']) ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase
                                <?= $row['jenis_transaksi'] === 'Servis' ? 'bg-purple-100 text-purple-600' : 'bg-blue-100 text-blue-600' ?>">
                                <?= $row['jenis_transaksi'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600"><?= date('d M Y', strtotime($row['tanggal_transaksi'])) ?></td>
                        <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['nama_admin']) ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="bg-gray-100 text-gray-600 px-2 py-1 rounded-md font-semibold text-xs">
                                <?= $row['jumlah_item'] ?> item
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-green-600">
                            Rp <?= number_format($row['total'], 0, ',', '.') ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-10 text-center text-gray-400">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
                <?php if (mysqli_num_rows($q_detail) > 0): ?>
                <tfoot class="bg-gray-50 border-t-2 border-gray-200">
                    <tr>
                        <td colspan="5" class="px-6 py-4 text-sm font-bold text-gray-700 text-right">Total Keseluruhan:</td>
                        <td class="px-6 py-4 text-right font-bold text-green-700 text-base">
                            Rp <?= number_format($total_pendapatan, 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>

    </main>

</body>
</html>