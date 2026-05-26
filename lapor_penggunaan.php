<?php
include 'koneksi.php';
session_start();

// ==========================
// CEK LOGIN MEKANIK
// ==========================
if (!isset($_SESSION['status']) || $_SESSION['role'] != "Mekanik") {
    header("location:loginuser.php");
    exit;
}

// ==========================
// AMBIL DATA SPAREPART
// ==========================
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM penggunaan_sparepart LIKE 'status_proses'");
if ($colCheck && mysqli_num_rows($colCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE penggunaan_sparepart ADD COLUMN status_proses VARCHAR(20) DEFAULT 'pending'");
}
// Perbaiki nilai kosong / legacy ke pending agar dapat muncul di daftar admin
mysqli_query($conn, "UPDATE penggunaan_sparepart SET status_proses = 'pending' WHERE status_proses = '' OR status_proses IS NULL");

$sparepart = mysqli_query($conn, "
    SELECT * FROM sparepart 
    ORDER BY nama_sparepart ASC
");

// ==========================
// PROSES KIRIM LAPORAN
// ==========================
if (isset($_POST['kirim'])) {

    $id_penggunaan = 'PG' . time();

    $id_sparepart = mysqli_real_escape_string(
        $conn,
        $_POST['id_sparepart']
    );

    $jumlah = intval($_POST['jumlah']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $id_mekanik = $_SESSION['id_user'];

    // VALIDASI
    if ($jumlah <= 0) {

        echo "
        <script>
            alert('Jumlah tidak valid!');
        </script>
        ";
    } else {

        $insert = mysqli_query($conn, "
            INSERT INTO penggunaan_sparepart
            (
                id_penggunaan,
                id_sparepart,
                jumlah,
                tanggal,
                id_mekanik,
                keterangan,
                status_proses
            )
            VALUES
            (
                '$id_penggunaan',
                '$id_sparepart',
                '$jumlah',
                CURDATE(),
                '$id_mekanik',
                '$keterangan',
                'pending'
            )
        ");

        if (!$insert) {
            $err = mysqli_error($conn);
            echo "<script>alert('Gagal menyimpan laporan: " . addslashes($err) . "');</script>";
        } else {
            echo "<script>alert('Laporan berhasil dikirim!'); window.location='lapor_penggunaan.php';</script>";
        }
    }
}

// ==========================
// PROSES HAPUS LAPORAN
// ==========================
if (isset($_POST['hapus_laporan'])) {
    $id_penggunaan = mysqli_real_escape_string($conn, $_POST['id_penggunaan'] ?? '');
    $hapus_check = mysqli_query($conn, "SELECT status_proses FROM penggunaan_sparepart WHERE id_penggunaan = '$id_penggunaan' AND id_mekanik = '" . mysqli_real_escape_string($conn, $_SESSION['id_user']) . "' LIMIT 1");
    if ($hapus_check && mysqli_num_rows($hapus_check) > 0) {
        $status = strtolower(trim(mysqli_fetch_assoc($hapus_check)['status_proses'] ?? ''));
        if ($status === '' || in_array($status, ['menunggu', 'pending'])) {
            mysqli_query($conn, "DELETE FROM penggunaan_sparepart WHERE id_penggunaan = '$id_penggunaan' AND id_mekanik = '" . mysqli_real_escape_string($conn, $_SESSION['id_user']) . "'");
            echo "<script>alert('Laporan berhasil dihapus.'); window.location='lapor_penggunaan.php';</script>";
            exit;
        }
        echo "<script>alert('Laporan sudah diproses dan tidak bisa dihapus.'); window.location='lapor_penggunaan.php';</script>";
        exit;
    }
    echo "<script>alert('Laporan tidak ditemukan.'); window.location='lapor_penggunaan.php';</script>";
    exit;
}

// ==========================
// RIWAYAT LAPORAN
// ==========================
$riwayat = mysqli_query($conn, "
    SELECT 
        ps.*,
        s.nama_sparepart

    FROM penggunaan_sparepart ps

    JOIN sparepart s
    ON ps.id_sparepart = s.id_sparepart

    WHERE ps.id_mekanik = '" . $_SESSION['id_user'] . "'

    ORDER BY ps.tanggal DESC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Lapor Penggunaan Sparepart</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-100 min-h-screen">
    <div class="flex min-h-screen w-full">

        <?php include 'sidebarmekanik.php'; ?>
        <!-- CONTENT -->
        <main class="flex-1 min-w-0 p-8 ml-64 w-full max-w-full">

            <!-- TOPBAR -->
            <div class="flex justify-between items-center mb-8">

                <div>
                    <h2 class="text-3xl font-bold text-gray-800">
                        Lapor Penggunaan Sparepart
                    </h2>

                    <p class="text-gray-500 text-sm mt-1">
                        Form pengajuan sparepart mekanik
                    </p>
                </div>

            </div>

            <!-- FORM -->
            <div class="bg-white p-6 rounded-xl shadow-sm border mt-6 w-full max-w-full">

                <h3 class="block text-sm font-medium text-gray-700 mb-2">
                    Form Laporan Penggunaan
                </h3>

                <form method="POST">

                    <!-- SPAREPART -->
                    <div class="mb-5">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Pilih Sparepart *
                        </label>

                        <select
                            name="id_sparepart"
                            required
                            class="w-full border rounded-lg p-3 outline-none focus:ring-2 focus:ring-green-400">

                            <option value="">
                                -- Pilih Sparepart --
                            </option>

                            <?php while ($sp = mysqli_fetch_assoc($sparepart)) { ?>

                                <option value="<?= $sp['id_sparepart']; ?>">

                                    <?= $sp['nama_sparepart']; ?>
                                    (Stok: <?= $sp['stok']; ?>)

                                </option>

                            <?php } ?>

                        </select>

                    </div>

                    <!-- JUMLAH -->
                    <div class="mb-6">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Jumlah yang Digunakan *
                        </label>

                        <input
                            type="number"
                            name="jumlah"
                            required
                            min="1"
                            placeholder="Masukkan jumlah"
                            class="w-full border rounded-lg p-3 outline-none focus:ring-2 focus:ring-green-400">

                    </div>

                    <div class="mb-5">

                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Keterangan
                        </label>

                        <textarea
                            name="keterangan"
                            rows="3"
                            placeholder="Contoh: Servis ganti kampas rem"
                            class="w-full border rounded-lg p-3 outline-none focus:ring-2 focus:ring-green-400"></textarea>

                    </div>

                    <!-- BUTTON -->
                    <button
                        type="submit"
                        name="kirim"
                        class="w-full bg-green-500 hover:bg-green-600 text-white px-6 py-3 rounded-lg font-medium transition">

                        <i class="fa-solid fa-paper-plane"></i>
                        Kirim Laporan

                    </button>

                </form>

            </div>

            <!-- INFORMASI -->
            <div class="bg-blue-50 border border-blue-100 rounded-2xl p-6 mb-8">

                <h4 class="text-blue-700 font-bold mb-3">
                    Informasi
                </h4>

                <ul class="text-sm text-blue-600 space-y-2">

                    <li>
                        • Pastikan stok sparepart tersedia sebelum servis
                    </li>

                    <li>
                        • Laporan akan diverifikasi admin
                    </li>

                    <li>
                        • Stok otomatis berkurang setelah diproses admin
                    </li>

                    <li>
                        • Gunakan sparepart sesuai kebutuhan servis
                    </li>

                </ul>

            </div>

            <!-- RIWAYAT -->
            <div id="riwayat" class="bg-white p-6 rounded-xl shadow-sm border mt-6">

                <h3 class="text-lg font-bold text-gray-800 mb-6">
                    Riwayat Laporan Saya
                </h3>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead>

                            <tr class="bg-gray-50 border-b">

                                <th class="p-3 text-left">
                                    Tanggal
                                </th>

                                <th class="p-3 text-left">
                                    Kode
                                </th>

                                <th class="p-3 text-left">
                                    Nama Sparepart
                                </th>

                                <th class="p-3 text-left">
                                    Jumlah
                                </th>

                                <th class="p-3 text-left">
                                    Status
                                </th>

                                <th class="p-3 text-left">
                                    Aksi
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                            <?php while ($r = mysqli_fetch_assoc($riwayat)) { ?>

                                <tr class="border-b hover:bg-gray-50 transition">

                                    <td class="p-3">

                                        <?= date('d-m-Y', strtotime($r['tanggal'])) ?>

                                    </td>

                                    <td class="p-3 font-medium">

                                        <?= htmlspecialchars($r['id_penggunaan']); ?>

                                    </td>

                                    <td class="p-3">

                                        <?= $r['nama_sparepart']; ?>

                                    </td>

                                    <td class="p-3">

                                        <?= $r['jumlah']; ?> unit

                                    </td>

                                    <td class="p-3">

                                        <?php
                                        $statusLabel = 'Menunggu';
                                        $statusValue = strtolower(trim($r['status_proses'] ?? $r['status'] ?? ''));
                                        $isPending = in_array($statusValue, ['','menunggu','pending']);
                                        if (in_array($statusValue, ['approved', 'disetujui', 'diproses', 'processed'])) {
                                            $statusLabel = 'Disetujui';
                                        } elseif (in_array($statusValue, ['ditolak', 'rejected'])) {
                                            $statusLabel = 'Ditolak';
                                        }
                                        ?>

                                        <span class="<?= $statusLabel === 'Menunggu' ? 'bg-yellow-100 text-yellow-700' : ($statusLabel === 'Ditolak' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700') ?> text-xs px-3 py-1 rounded-full">

                                            <?= $statusLabel ?>

                                        </span>

                                    </td>

                                    <td class="p-3">
                                        <?php if ($isPending): ?>
                                            <form method="POST" onsubmit="return confirm('Hapus laporan ini?');">
                                                <input type="hidden" name="id_penggunaan" value="<?= htmlspecialchars($r['id_penggunaan']) ?>">
                                                <button type="submit" name="hapus_laporan" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-lg text-xs font-medium transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-xs text-gray-500">Tidak bisa</span>
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>

    </div>

</body>

</html>