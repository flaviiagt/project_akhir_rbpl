<?php
include 'koneksi.php';
session_start();

// Hanya Admin yang boleh mengakses
if (!isset($_SESSION['status']) || $_SESSION['role'] != "Admin") {
    header("location:loginuser.php");
    exit;
}

// Terima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: input_barang_keluar.php');
    exit;
}

$id = mysqli_real_escape_string($conn, $_POST['id_penggunaan'] ?? '');
$action = mysqli_real_escape_string($conn, $_POST['action'] ?? '');

if (empty($id) || !in_array($action, ['approve', 'reject'])) {
    echo "<script>alert('Permintaan tidak valid'); window.location='input_barang_keluar.php';</script>";
    exit;
}

// Pastikan record ada
$q = mysqli_query($conn, "SELECT * FROM penggunaan_sparepart WHERE id_penggunaan = '$id' LIMIT 1");
if (!$q || mysqli_num_rows($q) == 0) {
    echo "<script>alert('Data laporan tidak ditemukan'); window.location='input_barang_keluar.php';</script>";
    exit;
}
$row = mysqli_fetch_assoc($q);
$jumlah = (int)$row['jumlah'];
$id_sparepart = $row['id_sparepart'];

// Pastikan kolom status_proses ada, jika tidak tambahkan
$colCheck = mysqli_query($conn, "SHOW COLUMNS FROM penggunaan_sparepart LIKE 'status_proses'");
if (mysqli_num_rows($colCheck) == 0) {
    mysqli_query($conn, "ALTER TABLE penggunaan_sparepart ADD COLUMN status_proses VARCHAR(20) DEFAULT 'pending'");
}
mysqli_query($conn, "UPDATE penggunaan_sparepart SET status_proses = 'pending' WHERE status_proses = '' OR status_proses IS NULL");

if ($action === 'approve') {
    // cek stok
    $s = mysqli_query($conn, "SELECT stok FROM Sparepart WHERE id_sparepart = '" . mysqli_real_escape_string($conn, $id_sparepart) . "' LIMIT 1");
    if (!$s || mysqli_num_rows($s) == 0) {
        echo "<script>alert('Sparepart tidak ditemukan.'); window.location='input_barang_keluar.php';</script>";
        exit;
    }
    $stok = (int)mysqli_fetch_assoc($s)['stok'];
    if ($stok < $jumlah) {
        echo "<script>alert('Stok tidak mencukupi (tersisa: $stok).'); window.location='input_barang_keluar.php';</script>";
        exit;
    }

    // lakukan transaksi: kurangi stok, masukkan barang_keluar, update status
    mysqli_begin_transaction($conn);
    try {
        $newstok = $stok - $jumlah;
        $update_stok = mysqli_query($conn, "UPDATE Sparepart SET stok = $newstok WHERE id_sparepart = '" . mysqli_real_escape_string($conn, $id_sparepart) . "'");
        if (!$update_stok) {
            throw new Exception(mysqli_error($conn));
        }

        $id_bk = 'BK' . time();
        $keterangan = mysqli_real_escape_string($conn, $row['keterangan'] ?? 'Penggunaan oleh mekanik');
        $id_admin = $_SESSION['id_user'];

        $insert_bk = mysqli_query($conn, "INSERT INTO Barang_keluar (id_barang_keluar, id_sparepart, jumlah, tanggal_keluar, keterangan, id_admin, id_laporan, status_proses) VALUES ('$id_bk', '$id_sparepart', $jumlah, CURDATE(), '$keterangan', '$id_admin', '$id', 'diproses')");
        if (!$insert_bk) {
            throw new Exception(mysqli_error($conn));
        }

        $update_penggunaan = mysqli_query($conn, "UPDATE penggunaan_sparepart SET status_proses = 'diproses', status = 'approved' WHERE id_penggunaan = '$id'");
        if (!$update_penggunaan) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_commit($conn);

        echo "<script>alert('Laporan disetujui dan stok dikurangi.'); window.location='input_barang_keluar.php';</script>";
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $err = mysqli_error($conn);
        echo "<script>alert('Gagal memproses: " . addslashes($err) . "'); window.location='input_barang_keluar.php';</script>";
        exit;
    }
} else {
    // reject
    mysqli_query($conn, "UPDATE penggunaan_sparepart SET status = 'rejected' WHERE id_penggunaan = '$id'");
    echo "<script>alert('Laporan ditolak.'); window.location='input_barang_keluar.php';</script>";
    exit;
}

?>