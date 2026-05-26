<?php
include 'koneksi.php';

// Cari sparepart filter udara
$result = mysqli_query($conn, "SELECT * FROM sparepart WHERE nama_sparepart LIKE '%filter%udara%' OR nama_sparepart LIKE '%udara%'");

if ($result && mysqli_num_rows($result) > 0) {
    while($row = mysqli_fetch_assoc($result)) {
        echo '<h2>Sparepart: ' . $row['nama_sparepart'] . ' (' . $row['id_sparepart'] . ')</h2>';
        echo '<p><strong>Stok di Tabel Sparepart:</strong> ' . $row['stok'] . ' unit</p>';
        
        // Hitung stok dari awal
        $id = $row['id_sparepart'];
        
        // Barang masuk
        $masuk_result = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah), 0) as total_masuk FROM barang_masuk WHERE id_sparepart = '$id'");
        $masuk = mysqli_fetch_assoc($masuk_result)['total_masuk'];
        echo '<p><strong>Total Barang Masuk:</strong> ' . $masuk . ' unit</p>';
        
        // Barang keluar
        $keluar_result = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah), 0) as total_keluar FROM barang_keluar WHERE id_sparepart = '$id'");
        $keluar = mysqli_fetch_assoc($keluar_result)['total_keluar'];
        echo '<p><strong>Total Barang Keluar:</strong> ' . $keluar . ' unit</p>';
        
        // Penggunaan (pending)
        $pending_result = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah), 0) as total_pending FROM penggunaan_sparepart WHERE id_sparepart = '$id' AND status_proses = 'pending'");
        $pending = mysqli_fetch_assoc($pending_result)['total_pending'];
        echo '<p><strong>Penggunaan Pending:</strong> ' . $pending . ' unit</p>';
        
        // Kalkulasi yang seharusnya
        $seharusnya = $masuk - $keluar - $pending;
        echo '<p><strong>Stok Seharusnya:</strong> ' . $seharusnya . ' unit</p>';
        
        if ($row['stok'] != $seharusnya) {
            echo '<p style="color: red;"><strong>⚠ PERBEDAAN:</strong> ' . ($row['stok'] - $seharusnya) . ' unit</p>';
        } else {
            echo '<p style="color: green;"><strong>✓ Stok Sudah Cocok</strong></p>';
        }
        
        echo '<hr>';
    }
} else {
    echo '<p>Sparepart filter udara tidak ditemukan</p>';
}
?>
