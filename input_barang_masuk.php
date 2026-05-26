<?php
include 'koneksi.php';
session_start();

$id_barang_masuk = '';
$id_sparepart = '';
$jumlah = '';
$keterangan = '';
$error = '';
$success = '';
$edit_mode = false;

function safe_input($conn, $value)
{
    return mysqli_real_escape_string($conn, trim($value ?? ''));
}

function get_admin_id($conn)
{
    if (!isset($_SESSION['username'])) {
        return '';
    }
    $username = safe_input($conn, $_SESSION['username']);
    $result = mysqli_query($conn, "SELECT id_user FROM User WHERE username = '$username' LIMIT 1");
    return ($result && mysqli_num_rows($result) > 0) ? mysqli_fetch_assoc($result)['id_user'] : '';
}

if (isset($_GET['hapus'])) {
    $hapus_id = safe_input($conn, $_GET['hapus']);
    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT bm.*, sp.stok FROM barang_masuk bm LEFT JOIN sparepart sp ON bm.id_sparepart = sp.id_sparepart WHERE bm.id_barang_masuk = '$hapus_id' LIMIT 1"));

    if ($old) {
        $stok_sekarang = intval($old['stok']);
        $jumlah_hapus = intval($old['jumlah']);
        
        // Validasi: stok tidak boleh negatif
        if ($stok_sekarang < $jumlah_hapus) {
            $error = "Gagal menghapus! Stok sparepart (" . $stok_sekarang . " unit) lebih kecil dari jumlah yang dihapus (" . $jumlah_hapus . " unit). Kemungkinan ada kesalahan data.";
        } else {
            // Hapus data barang_masuk terlebih dahulu
            mysqli_query($conn, "DELETE FROM barang_masuk WHERE id_barang_masuk = '$hapus_id'");
            
            // Baru kurangi stok
            mysqli_query($conn, "UPDATE sparepart SET stok = stok - $jumlah_hapus WHERE id_sparepart = '" . safe_input($conn, $old['id_sparepart']) . "'");
            
            $success = "Data berhasil dihapus dan stok dikembalikan!";
            header('Location: input_barang_masuk.php?hapus_sukses=1');
            exit;
        }
    } else {
        $error = "Data tidak ditemukan!";
    }
}

if (isset($_GET['edit'])) {
    $edit_id = safe_input($conn, $_GET['edit']);
    $data_edit = mysqli_query($conn, "SELECT b.*, s.nama_sparepart FROM barang_masuk b LEFT JOIN Sparepart s ON b.id_sparepart = s.id_sparepart WHERE b.id_barang_masuk = '$edit_id' LIMIT 1");

    if ($data_edit && mysqli_num_rows($data_edit) > 0) {
        $edit_mode = true;
        $row = mysqli_fetch_assoc($data_edit);
        $id_barang_masuk = $row['id_barang_masuk'];
        $id_sparepart = $row['id_sparepart'];
        $jumlah = $row['jumlah'];
        $keterangan = $row['keterangan'];
    }
}

if (isset($_POST['simpan'])) {
    $id_sparepart = safe_input($conn, $_POST['id_sparepart'] ?? '');
    $jumlah = intval($_POST['jumlah'] ?? 0);
    $keterangan = safe_input($conn, $_POST['keterangan'] ?? '');
    $id_barang_masuk = 'BM' . time();
    $id_admin = get_admin_id($conn);

    $sparepart_exists = mysqli_query($conn, "SELECT 1 FROM Sparepart WHERE id_sparepart = '$id_sparepart' LIMIT 1");

    if (empty($id_sparepart) || !$sparepart_exists || mysqli_num_rows($sparepart_exists) === 0) {
        $error = 'Sparepart tidak valid. Pilih sparepart yang tersedia.';
    } elseif ($jumlah <= 0) {
        $error = 'Jumlah harus lebih besar dari 0.';
    } elseif (empty($id_admin)) {
        $error = 'Admin tidak ditemukan. Silakan login ulang.';
    } else {
        mysqli_query($conn, "INSERT INTO barang_masuk (id_barang_masuk, id_sparepart, jumlah, keterangan, tanggal_masuk, id_admin) VALUES ('$id_barang_masuk', '$id_sparepart', $jumlah, '$keterangan', NOW(), '$id_admin')");
        mysqli_query($conn, "UPDATE sparepart SET stok = stok + $jumlah WHERE id_sparepart = '$id_sparepart'");

        header('Location: input_barang_masuk.php');
        exit;
    }
}

if (isset($_POST['update'])) {
    $id_barang_masuk = safe_input($conn, $_POST['id_barang_masuk'] ?? '');
    $id_sparepart = safe_input($conn, $_POST['id_sparepart'] ?? '');
    $jumlah = intval($_POST['jumlah'] ?? 0);
    $keterangan = safe_input($conn, $_POST['keterangan'] ?? '');

    $sparepart_exists = mysqli_query($conn, "SELECT 1 FROM Sparepart WHERE id_sparepart = '$id_sparepart' LIMIT 1");

    if (empty($id_sparepart) || !$sparepart_exists || mysqli_num_rows($sparepart_exists) === 0) {
        $error = 'Sparepart tidak valid saat update. Pilih sparepart yang tersedia.';
    } elseif ($jumlah <= 0) {
        $error = 'Jumlah harus lebih besar dari 0.';
    } else {
        $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM barang_masuk WHERE id_barang_masuk = '$id_barang_masuk' LIMIT 1"));

        if ($old) {
            $old_jumlah = intval($old['jumlah']);
            $old_sparepart = safe_input($conn, $old['id_sparepart']);

            if ($old_sparepart === $id_sparepart) {
                $diff = $jumlah - $old_jumlah;
                mysqli_query($conn, "UPDATE sparepart SET stok = stok + $diff WHERE id_sparepart = '$id_sparepart'");
            } else {
                mysqli_query($conn, "UPDATE sparepart SET stok = stok - $old_jumlah WHERE id_sparepart = '$old_sparepart'");
                mysqli_query($conn, "UPDATE sparepart SET stok = stok + $jumlah WHERE id_sparepart = '$id_sparepart'");
            }

            mysqli_query($conn, "UPDATE barang_masuk SET id_sparepart = '$id_sparepart', jumlah = $jumlah, keterangan = '$keterangan' WHERE id_barang_masuk = '$id_barang_masuk'");
        }

        header('Location: input_barang_masuk.php');
        exit;
    }
}

$sparepart_list = mysqli_query($conn, "SELECT * FROM Sparepart ORDER BY nama_sparepart ASC");

// Cek status hapus sukses
if (isset($_GET['hapus_sukses'])) {
    $success = "Data berhasil dihapus dan stok dikembalikan!";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Barang Masuk</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100">
    <?php include 'sidebar.php'; ?>

    <div class="p-8 ml-64">

        <h1 class="text-xl font-bold mb-6">Input Data Barang Masuk</h1>

        <!-- FORM -->
        <div class="bg-white p-6 rounded-xl shadow mb-6">
            <form method="POST">
                <?php if ($edit_mode): ?>
                    <input type="hidden" name="id_barang_masuk" value="<?= htmlspecialchars($id_barang_masuk) ?>">
                <?php endif; ?>

                <?php if (!empty($error)): ?>
                    <div class="mb-4 p-4 rounded-lg bg-red-50 text-red-700 border border-red-100">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="mb-4 p-4 rounded-lg bg-green-50 text-green-700 border border-green-100">
                        ✓ <?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Sparepart</label>
                        <select name="id_sparepart" class="w-full p-3 border rounded" required>
                            <option value="">Pilih sparepart</option>
                            <?php while ($sp = mysqli_fetch_assoc($sparepart_list)): ?>
                                <option value="<?= htmlspecialchars($sp['id_sparepart']) ?>" <?= $sp['id_sparepart'] === $id_sparepart ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sp['id_sparepart'] . ' - ' . $sp['nama_sparepart']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <input type="number" name="jumlah" placeholder="Jumlah" class="p-3 border rounded" required value="<?= htmlspecialchars($jumlah) ?>">
                    <textarea name="keterangan" placeholder="Keterangan (opsional)" class="p-3 border rounded col-span-2" rows="3"><?= htmlspecialchars($keterangan) ?></textarea>
                </div>

                <div class="mt-4 flex gap-2">
                    <?php if ($edit_mode): ?>
                        <button type="submit" name="update" class="bg-green-600 text-white px-4 py-2 rounded">Update Data</button>
                        <a href="input_barang_masuk.php" class="inline-flex items-center justify-center bg-gray-200 text-gray-800 px-4 py-2 rounded">Batal</a>
                    <?php else: ?>
                        <button type="submit" name="simpan" class="bg-blue-600 text-white px-4 py-2 rounded">+ Simpan Data</button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- TABEL -->
        <div class="bg-white p-6 rounded-xl shadow">
            <h2 class="font-bold mb-4">Riwayat Barang Masuk</h2>

            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b bg-gray-50">
                        <th class="p-2 text-left">ID Masuk</th>
                        <th class="p-2 text-left">Tanggal</th>
                        <th class="p-2 text-left">Kode</th>
                        <th class="p-2 text-left">Nama</th>
                        <th class="p-2 text-left">Jumlah Masuk</th>
                        <th class="p-2 text-center">Stok Saat Ini</th>
                        <th class="p-2 text-left">Keterangan</th>
                        <th class="p-2 text-left">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php 
                    // Re-query data dengan stok saat ini
                    $data = mysqli_query($conn, "SELECT b.*, s.nama_sparepart, s.stok FROM barang_masuk b LEFT JOIN Sparepart s ON b.id_sparepart = s.id_sparepart ORDER BY b.tanggal_masuk DESC");
                    while ($d = mysqli_fetch_assoc($data)): ?>
                        <tr class="border-b hover:bg-gray-50 transition">
                            <td class="p-2 font-mono text-xs"><?= htmlspecialchars($d['id_barang_masuk'] ?? '') ?></td>
                            <td class="p-2"><?= htmlspecialchars($d['tanggal_masuk']) ?></td>
                            <td class="p-2"><?= htmlspecialchars($d['id_sparepart']) ?></td>
                            <td class="p-2"><?= htmlspecialchars($d['nama_sparepart']) ?></td>
                            <td class="p-2 font-bold"><?= htmlspecialchars($d['jumlah']) ?> unit</td>
                            <td class="p-2 text-center">
                                <span class="px-2 py-1 rounded-full text-sm font-bold <?= $d['stok'] <= 0 ? 'bg-red-100 text-red-700' : ($d['stok'] <= 5 ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700') ?>">
                                    <?= htmlspecialchars($d['stok'] ?? 0) ?> unit
                                </span>
                            </td>
                            <td class="p-2 text-xs"><?= htmlspecialchars($d['keterangan']) ?></td>
                            <td class="p-2 space-x-2">
                                <a href="?edit=<?= urlencode($d['id_barang_masuk'] ?? '') ?>" class="text-blue-600 hover:underline">Edit</a>
                                <a href="?hapus=<?= urlencode($d['id_barang_masuk'] ?? '') ?>" onclick="return confirm('Hapus data ini?')" class="text-red-600 hover:underline">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

</body>

</html>
