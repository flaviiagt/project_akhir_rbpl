<?php
include 'koneksi.php';
session_start();

if (isset($_POST['id_laporan'])) {

    $id_penggunaan = mysqli_real_escape_string($conn, $_POST['id_laporan']);

    // mulai transaksi
    mysqli_begin_transaction($conn);

    try {

        // cek session admin
        if (empty($_SESSION['id_user'])) {
            if (!empty($_SESSION['username'])) {
                $username_safe = mysqli_real_escape_string($conn, $_SESSION['username']);
                $user_query = mysqli_query($conn, "SELECT id_user FROM User WHERE username = '$username_safe' LIMIT 1");
                if ($user_query && mysqli_num_rows($user_query) > 0) {
                    $user_row = mysqli_fetch_assoc($user_query);
                    $_SESSION['id_user'] = $user_row['id_user'];
                }
            }
        }

        if (empty($_SESSION['id_user'])) {
            throw new Exception("Admin tidak ditemukan. Silakan login ulang.");
        }

        // ambil data penggunaan
        $q = mysqli_query($conn, "
            SELECT ps.*, sp.stok 
            FROM penggunaan_sparepart ps
            JOIN sparepart sp ON ps.id_sparepart = sp.id_sparepart
            WHERE ps.id_penggunaan = '$id_penggunaan'
        ");

        $data = mysqli_fetch_assoc($q);

        if (!$data) {
            throw new Exception("Data tidak ditemukan");
        }

        $id_sp = $data['id_sparepart'];
        $qty   = $data['jumlah'];
        $stok  = $data['stok'];
        $status_proses = $data['status_proses'];
        $keterangan = mysqli_real_escape_string($conn, $data['keterangan'] ?? '');

        $id_user = $_SESSION['id_user'];
        $id_barang_keluar = 'BK' . time();

        // ======================
        // VALIDASI
        // ======================

        if ($status_proses == 'diproses') {
            throw new Exception("Data sudah pernah diproses");
        }

        if ($qty <= 0) {
            throw new Exception("Jumlah tidak valid");
        }

        if ($stok < $qty) {
            throw new Exception("Stok tidak cukup");
        }

        // ======================
        // INSERT barang_keluar
        // ======================
        $insert_keluarr = mysqli_query($conn, "
            INSERT INTO barang_keluar (id_barang_keluar, id_sparepart, jumlah, tanggal_keluar, keterangan, id_admin, id_laporan, status_proses) 
            VALUES ('$id_barang_keluar', '$id_sp', $qty, NOW(), '$keterangan', '$id_user', '$id_penggunaan', 'diproses')
        ");
        if (!$insert_keluarr) {
            throw new Exception(mysqli_error($conn));
        }

        // ======================
        // UPDATE stok
        // ======================
        $update_stok = mysqli_query($conn, "
            UPDATE sparepart 
            SET stok = stok - $qty 
            WHERE id_sparepart = '$id_sp'
        ");
        if (!$update_stok) {
            throw new Exception(mysqli_error($conn));
        }

        // ======================
        // UPDATE status penggunaan
        // ======================
        $update_penggunaan = mysqli_query($conn, "
            UPDATE penggunaan_sparepart 
            SET status_proses = 'diproses', status = 'approved'
            WHERE id_penggunaan = '$id_penggunaan'
        ");
        if (!$update_penggunaan) {
            throw new Exception(mysqli_error($conn));
        }

        // commit kalau semua berhasil
        mysqli_commit($conn);

        echo "<script>
                alert('Barang keluar berhasil diproses!');
                window.location='input_barang_keluar.php';
              </script>";

    } catch (Exception $e) {

        // rollback kalau ada error
        mysqli_rollback($conn);

        echo "<script>
                alert('Gagal: " . $e->getMessage() . "');
                window.location='input_barang_keluar.php';
              </script>";
    }
}
?>