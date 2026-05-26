<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

$query = "
    SELECT ps.*, s.nama_sparepart, u.username as nama_mekanik
    FROM penggunaan_sparepart ps
    JOIN Sparepart s ON ps.id_sparepart = s.id_sparepart
    JOIN User u ON ps.id_mekanik = u.id_user
    ORDER BY ps.tanggal DESC
";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penggunaan Sparepart - Intibaline</title>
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
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Laporan Penggunaan Sparepart</h1>
                <p class="text-gray-500 text-sm">Daftar pemakaian sparepart oleh mekanik untuk keperluan servis.</p>
            </div>
            <button onclick="window.print()" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-black transition flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Cetak Laporan
            </button>
        </header>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Mekanik</th>
                        <th class="px-6 py-4">Sparepart</th>
                        <th class="px-6 py-4 text-center">Jumlah</th>
                        <th class="px-6 py-4">Keterangan</th>
                        <th class="px-6 py-4">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)):
                            $st = strtolower(trim($row['status_proses'] ?? $row['status'] ?? 'menunggu'));
                            $isApproved = in_array($st, ['diproses', 'approved', 'disetujui']);
                            $isRejected = in_array($st, ['ditolak', 'rejected']);
                        ?>
                            <tr class="hover:bg-gray-50 transition text-sm">
                                <td class="px-6 py-4 text-gray-600"><?= date('d M Y', strtotime($row['tanggal'])) ?></td>
                                <td class="px-6 py-4 font-semibold text-gray-800"><?= htmlspecialchars($row['nama_mekanik']) ?></td>
                                <td class="px-6 py-4 text-gray-800"><?= htmlspecialchars($row['nama_sparepart']) ?></td>
                                <td class="px-6 py-4 text-center">
                                    <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded-md font-bold"><?= $row['jumlah'] ?></span>
                                </td>
                                <td class="px-6 py-4 text-gray-500 italic"><?= htmlspecialchars($row['keterangan'] ?: '—') ?></td>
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
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-gray-500">Belum ada laporan penggunaan dari mekanik.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</html>