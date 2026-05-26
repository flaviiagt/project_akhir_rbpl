<?php
include 'koneksi.php';
session_start();

if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

// Pastikan kolom status_proses ada di penggunaan_sparepart
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM penggunaan_sparepart LIKE 'status_proses'");
if ($colCheck && mysqli_num_rows($colCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE penggunaan_sparepart ADD COLUMN status_proses VARCHAR(20) DEFAULT 'pending'");
}
mysqli_query($conn, "UPDATE penggunaan_sparepart SET status_proses = 'pending' WHERE status_proses = '' OR status_proses IS NULL");

$admin_query_error = '';

// Handle Delete riwayat
if (isset($_GET['hapus'])) {
    $id_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $data_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM barang_keluar WHERE id_barang_keluar = '$id_hapus' LIMIT 1"));
    if ($data_lama) {
        mysqli_query($conn, "UPDATE sparepart SET stok = stok + " . intval($data_lama['jumlah']) . " WHERE id_sparepart = '" . mysqli_real_escape_string($conn, $data_lama['id_sparepart']) . "'");
        mysqli_query($conn, "DELETE FROM barang_keluar WHERE id_barang_keluar = '$id_hapus'");
    }
    header('Location: input_barang_keluar.php');
    exit;
}

// Handle Edit
$edit_mode = false;
$edit_data = [];
if (isset($_GET['edit'])) {
    $id_edit = mysqli_real_escape_string($conn, $_GET['edit']);
    $result_edit = mysqli_query($conn, "SELECT * FROM barang_keluar WHERE id_barang_keluar = '$id_edit' LIMIT 1");
    if ($result_edit && mysqli_num_rows($result_edit) > 0) {
        $edit_mode = true;
        $edit_data = mysqli_fetch_assoc($result_edit);
    }
}

// Handle Update
if (isset($_POST['update'])) {
    $id_barang_keluar = mysqli_real_escape_string($conn, $_POST['id_barang_keluar']);
    $jumlah_baru      = intval($_POST['jumlah']);
    $keterangan       = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $data_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM barang_keluar WHERE id_barang_keluar = '$id_barang_keluar' LIMIT 1"));
    if ($data_lama) {
        $diff = $jumlah_baru - intval($data_lama['jumlah']);
        mysqli_query($conn, "UPDATE sparepart SET stok = stok - $diff WHERE id_sparepart = '" . mysqli_real_escape_string($conn, $data_lama['id_sparepart']) . "'");
        mysqli_query($conn, "UPDATE barang_keluar SET jumlah = $jumlah_baru, keterangan = '$keterangan' WHERE id_barang_keluar = '$id_barang_keluar'");
    }
    header('Location: input_barang_keluar.php');
    exit;
}

// Laporan pending dari mekanik
$laporan_pending = mysqli_query($conn, "
    SELECT ps.*, sp.nama_sparepart, sp.stok AS stok_sekarang, u.username AS nama_mekanik
    FROM penggunaan_sparepart ps
    JOIN sparepart sp ON ps.id_sparepart = sp.id_sparepart
    JOIN User u ON ps.id_mekanik = u.id_user
    WHERE (CASE WHEN ps.status_proses = '' THEN 'pending' ELSE ps.status_proses END) = 'pending'
      AND (ps.status IS NULL OR ps.status <> 'rejected')
    ORDER BY ps.tanggal DESC
");
if (!$laporan_pending) {
    $admin_query_error = mysqli_error($conn);
    $total_pending = 0;
} else {
    $total_pending = mysqli_num_rows($laporan_pending);
}

// Dropdown untuk proses barang keluar (sama query, ambil ulang)
$laporan_siap = mysqli_query($conn, "
    SELECT ps.*, sp.nama_sparepart
    FROM penggunaan_sparepart ps
    JOIN sparepart sp ON ps.id_sparepart = sp.id_sparepart
    WHERE (CASE WHEN ps.status_proses = '' THEN 'pending' ELSE ps.status_proses END) = 'pending'
      AND (ps.status IS NULL OR ps.status <> 'rejected')
    ORDER BY ps.tanggal DESC
");
if (!$laporan_siap) {
    $admin_query_error = mysqli_error($conn);
}

// Riwayat barang keluar
$riwayat = mysqli_query($conn, "
    SELECT bk.*, sp.nama_sparepart, u.username AS admin
    FROM barang_keluar bk
    JOIN sparepart sp ON bk.id_sparepart = sp.id_sparepart
    JOIN user u ON bk.id_admin = u.id_user
    ORDER BY bk.tanggal_keluar DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar - Intibaline</title>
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

        <!-- HEADER -->
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-xl shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Barang Keluar</h1>
                <p class="text-gray-500 text-sm">Verifikasi laporan mekanik dan proses pengeluaran sparepart.</p>
            </div>
            <div class="text-right">
                <p class="text-sm font-medium text-gray-800"><?php echo date('l, d F Y'); ?></p>
                <p class="text-xs text-gray-500">Status: <span class="text-green-500 font-bold uppercase">Online</span></p>
            </div>
        </header>

        <?php if (!empty($admin_query_error)): ?>
            <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-red-700">
                <strong>Error query:</strong> <?= htmlspecialchars($admin_query_error) ?>
            </div>
        <?php endif; ?>

        <!-- FORM EDIT -->
        <?php if ($edit_mode): ?>
            <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                <div class="p-6 border-b">
                    <h3 class="font-bold text-gray-800">Edit Data Barang Keluar</h3>
                </div>
                <div class="p-6">
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="id_barang_keluar" value="<?= htmlspecialchars($edit_data['id_barang_keluar']) ?>">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Sparepart</label>
                            <input type="text" readonly value="<?= htmlspecialchars($edit_data['id_sparepart']) ?>"
                                class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm bg-gray-50 text-gray-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Jumlah</label>
                            <input type="number" name="jumlah" value="<?= intval($edit_data['jumlah']) ?>" required min="1"
                                class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Keterangan</label>
                            <textarea name="keterangan" rows="3"
                                class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-400 resize-none"><?= htmlspecialchars($edit_data['keterangan']) ?></textarea>
                        </div>
                        <div class="flex gap-3">
                            <button type="submit" name="update"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg text-sm font-semibold transition">Simpan Perubahan</button>
                            <a href="input_barang_keluar.php"
                                class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-6 py-2 rounded-lg text-sm font-semibold transition">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- TABEL: LAPORAN PENDING DARI MEKANIK -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b flex justify-between items-center">
                <h3 class="font-bold text-gray-800">Laporan Menunggu Verifikasi</h3>
                <?php if ($total_pending > 0): ?>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-yellow-100 text-yellow-600">
                        <?= $total_pending ?> Pending
                    </span>
                <?php else: ?>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-green-100 text-green-600">Semua Selesai</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- PROSES BARANG KELUAR -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-6 border-b">
                <h3 class="font-bold text-gray-800">Proses Barang Keluar</h3>
                <p class="text-gray-500 text-sm mt-1">Pilih laporan yang sudah di-approve untuk diproses ke barang keluar.</p>
            </div>
            <div class="p-6">
                <div class="mb-4">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-2">Pilih Laporan</label>
                    <select id="pilih_laporan" class="w-full border border-gray-200 rounded-lg px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-400 bg-white">
                        <option value="">-- Pilih Laporan Mekanik --</option>
                        <?php while ($lap = mysqli_fetch_assoc($laporan_siap)): ?>
                            <option value="<?= $lap['id_penggunaan'] ?>">
                                <?= $lap['id_penggunaan'] ?> — <?= htmlspecialchars($lap['nama_sparepart']) ?> (<?= $lap['id_mekanik'] ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <p class="text-xs text-gray-400 mt-1"><?= $total_pending ?> laporan tersedia untuk diproses.</p>
                </div>

                <div id="section_validasi" class="hidden">

                    <!-- CHECKLIST -->
                    <div class="space-y-2 mb-4" id="val_stok"></div>

                    <!-- DETAIL CARD -->
                    <div class="p-6 bg-gray-50 rounded-xl border border-gray-100 grid grid-cols-3 gap-y-4 gap-x-6 mb-4">
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Kode Sparepart</p>
                            <p id="text_kode_sparepart" class="font-semibold text-gray-800">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Nama Sparepart</p>
                            <p id="text_nama_sparepart" class="font-semibold text-gray-800">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Jumlah Keluar</p>
                            <p id="text_jumlah" class="font-semibold text-gray-800">0 unit</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Stok Tersedia</p>
                            <p id="text_stok_sekarang" class="font-semibold text-green-600">0 unit</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Tanggal Laporan</p>
                            <p id="text_tanggal" class="font-semibold text-gray-800">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Mekanik</p>
                            <p id="text_mekanik" class="font-semibold text-gray-800">—</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Harga Satuan</p>
                            <p id="text_harga" class="font-semibold text-gray-800">Rp 0</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Total Harga</p>
                            <p id="text_total_nilai" class="font-semibold text-gray-800">Rp 0</p>
                        </div>
                        <div class="col-span-3">
                            <p class="text-xs text-gray-400 font-bold uppercase mb-1">Keterangan</p>
                            <p id="text_keterangan" class="font-semibold text-gray-800">—</p>
                        </div>
                    </div>

                    <form action="proses_simpan_keluar.php" method="POST">
                        <input type="hidden" name="id_laporan" id="form_id_penggunaan" value="">
                        <button type="submit" id="btn_proses"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg text-sm font-semibold transition">
                            Proses Barang Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- RIWAYAT BARANG KELUAR -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="p-6 border-b">
                <h3 class="font-bold text-gray-800">Riwayat Barang Keluar</h3>
            </div>
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-500 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-4">ID</th>
                        <th class="px-6 py-4">Sparepart</th>
                        <th class="px-6 py-4 text-center">Jumlah</th>
                        <th class="px-6 py-4">Tanggal</th>
                        <th class="px-6 py-4">Admin</th>
                        <th class="px-6 py-4">Keterangan</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php while ($row = mysqli_fetch_assoc($riwayat)): ?>
                        <tr class="hover:bg-gray-50 transition text-sm">
                            <td class="px-6 py-4 font-mono text-xs text-gray-500"><?= htmlspecialchars($row['id_barang_keluar']) ?></td>
                            <td class="px-6 py-4 font-medium text-gray-800"><?= htmlspecialchars($row['nama_sparepart']) ?></td>
                            <td class="px-6 py-4 text-center">
                                <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded-md font-bold"><?= $row['jumlah'] ?></span>
                            </td>
                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['tanggal_keluar']) ?></td>
                            <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($row['admin']) ?></td>
                            <td class="px-6 py-4 text-gray-500 italic text-xs"><?= htmlspecialchars($row['keterangan'] ?: '—') ?></td>
                            <td class="px-6 py-4 text-center space-x-2">
                                <a href="?edit=<?= urlencode($row['id_barang_keluar']) ?>"
                                    class="text-blue-600 hover:underline text-xs font-semibold">Edit</a>
                                <a href="?hapus=<?= urlencode($row['id_barang_keluar']) ?>"
                                    onclick="return confirm('Hapus data ini? Stok akan dikembalikan.')"
                                    class="text-red-600 hover:underline text-xs font-semibold">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#pilih_laporan').change(function() {
                var id_penggunaan = $(this).val();
                if (id_penggunaan !== "") {
                    $.ajax({
                        url: 'get_detail_laporan.php',
                        type: 'GET',
                        data: {
                            id: id_penggunaan
                        },
                        dataType: 'json',
                        success: function(data) {
                            $('#section_validasi').removeClass('hidden');

                            $('#text_kode_sparepart').text(data.id_sparepart);
                            $('#text_nama_sparepart').text(data.nama_sparepart);
                            $('#text_mekanik').text(data.nama_mekanik);
                            $('#text_jumlah').text(data.jumlah + ' unit');
                            $('#text_stok_sekarang').text(data.stok_sekarang + ' unit');
                            $('#text_tanggal').text(data.tanggal);
                            $('#text_keterangan').text(data.keterangan || '—');
                            $('#text_harga').text('Rp ' + new Intl.NumberFormat('id-ID').format(data.harga));

                            let jumlah = parseInt(data.jumlah) || 0;
                            let harga = parseInt(data.harga) || 0;
                            let stok = parseInt(data.stok_sekarang) || 0;
                            let total = jumlah * harga;
                            let stokCukup = stok >= jumlah;

                            $('#text_total_nilai').text('Rp ' + new Intl.NumberFormat('id-ID').format(total));

                            function validItem(ok, title, desc) {
                                let color = ok ? 'green' : 'red';
                                let icon = ok ?
                                    `<svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"/></svg>` :
                                    `<span class="text-xs font-bold">✖</span>`;
                                return `<div class="p-3 bg-${color}-50 text-${color}-700 rounded-lg text-xs flex items-center gap-3 border border-${color}-100">
                                    <span class="bg-${color}-500 text-white rounded-full p-0.5">${icon}</span>
                                    <div><strong>${title}:</strong> ${desc}</div>
                                </div>`;
                            }

                            let html = '';
                            html += validItem(data.id_penggunaan != null, 'Laporan dipilih', data.id_penggunaan ? 'Sudah dipilih' : 'Belum dipilih');
                            html += validItem(data.id_sparepart != null, 'Sparepart', data.id_sparepart ? 'Data ditemukan' : 'Tidak ditemukan');
                            html += validItem(jumlah > 0, 'Jumlah', jumlah > 0 ? 'Valid' : 'Harus lebih dari 0');
                            html += validItem(stok > 0, 'Stok tersedia', stok > 0 ? 'Tersedia' : 'Kosong');
                            html += validItem(stokCukup, 'Stok cukup', stokCukup ? `${stok} ≥ ${jumlah}` : `${stok} < ${jumlah}`);
                            $('#val_stok').html(html);

                            $('#form_id_penggunaan').val(data.id_penggunaan);
                            document.getElementById('btn_proses').disabled = !stokCukup;
                        }
                    });
                } else {
                    $('#section_validasi').addClass('hidden');
                }
            });
        });
    </script>

</body>

</html>