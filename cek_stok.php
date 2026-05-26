<?php
include 'koneksi.php';
session_start();

// ======================
// CEK LOGIN
// ======================
if (!isset($_SESSION['status']) || $_SESSION['role'] != "Mekanik") {
    header("location:loginuser.php");
    exit;
}

// ======================
// DATA USER
// ======================
$username = $_SESSION['username'];

// ======================
// RINGKASAN STOK
// ======================

// total item sparepart
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM sparepart");
$total_item = mysqli_fetch_assoc($q_total)['total'];

// stok menipis (1-5)
$q_tipis = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM sparepart
    WHERE stok > 0 AND stok <= 5
");
$stok_tipis = mysqli_fetch_assoc($q_tipis)['total'];

// stok habis
$q_habis = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM sparepart
    WHERE stok <= 0
");
$stok_habis = mysqli_fetch_assoc($q_habis)['total'];

// data sparepart
$sparepart = mysqli_query($conn, "
    SELECT * FROM sparepart
    ORDER BY id_sparepart ASC
");

// warning stok habis
$warning = mysqli_query($conn, "
    SELECT * FROM sparepart
    WHERE stok <= 0
");
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cek Stok Sparepart</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-100">

<div class="flex min-h-screen">

   <?php include 'sidebarmekanik.php'; ?>

    <!-- MAIN -->
     <main class="flex-1 p-8 ml-64">

        <!-- HEADER -->
        <div class="flex justify-between items-center mb-8">

            <h1 class="text-2xl font-bold text-gray-800">
                Stok Sparepart
            </h1>

            <a href="logout.php"
                class="bg-red-500 hover:bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-medium">
                Logout
            </a>

        </div>

        <!-- CARD -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">

            <!-- total -->
            <div class="bg-white rounded-xl shadow-sm p-6">

                <p class="text-sm text-gray-500 mb-2">
                    Stok Tersedia
                </p>

                <h3 class="text-3xl font-bold text-green-500">
                    <?= $total_item ?> item
                </h3>

            </div>

            <!-- tipis -->
            <div class="bg-white rounded-xl shadow-sm p-6">

                <p class="text-sm text-gray-500 mb-2">
                    Stok Menipis
                </p>

                <h3 class="text-3xl font-bold text-yellow-500">
                    <?= $stok_tipis ?> item
                </h3>

            </div>

            <!-- habis -->
            <div class="bg-white rounded-xl shadow-sm p-6">

                <p class="text-sm text-gray-500 mb-2">
                    Stok Habis
                </p>

                <h3 class="text-3xl font-bold text-red-500">
                    <?= $stok_habis ?> item
                </h3>

            </div>

        </div>

        <!-- TABEL -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">

            <table class="w-full text-sm">

                <thead class="bg-gray-50 border-b">

                    <tr>
                        <th class="p-4 text-left">Kode</th>
                        <th class="p-4 text-left">Nama Sparepart</th>
                        <th class="p-4 text-left">Stok</th>
                        <th class="p-4 text-left">Harga Satuan</th>
                        <th class="p-4 text-left">Status</th>
                    </tr>

                </thead>

                <tbody>

                    <?php while($sp = mysqli_fetch_assoc($sparepart)) { ?>

                    <tr class="border-b hover:bg-gray-50">

                        <td class="p-4">
                            <?= htmlspecialchars($sp['id_sparepart']) ?>
                        </td>

                        <td class="p-4 font-medium">
                            <?= htmlspecialchars($sp['nama_sparepart']) ?>
                        </td>

                        <td class="p-4">

                            <?php if($sp['stok'] <= 0) { ?>

                                <span class="text-red-500 font-bold">
                                    <?= $sp['stok'] ?> unit
                                </span>

                            <?php } else { ?>

                                <span class="text-green-500 font-bold">
                                    <?= $sp['stok'] ?> unit
                                </span>

                            <?php } ?>

                        </td>

                        <td class="p-4">
                            Rp <?= number_format($sp['harga'], 0, ',', '.') ?>
                        </td>


                        <td class="p-4">

                            <?php if($sp['stok'] <= 0) { ?>

                                <span class="bg-red-100 text-red-600 px-3 py-1 rounded-full text-xs font-medium">
                                    Stok Habis
                                </span>

                            <?php } elseif($sp['stok'] <= 5) { ?>

                                <span class="bg-yellow-100 text-yellow-600 px-3 py-1 rounded-full text-xs font-medium">
                                    Menipis
                                </span>

                            <?php } else { ?>

                                <span class="bg-green-100 text-green-600 px-3 py-1 rounded-full text-xs font-medium">
                                    Tersedia
                                </span>

                            <?php } ?>

                        </td>

                    </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- WARNING -->
        <?php if(mysqli_num_rows($warning) > 0) { ?>

        <div class="bg-red-50 border border-red-200 rounded-xl p-6 mt-6">

            <h3 class="font-bold text-red-600 mb-3">
                ⚠ Peringatan Stok Habis
            </h3>

            <ul class="text-sm text-red-500 space-y-1">

                <?php while($w = mysqli_fetch_assoc($warning)) { ?>

                    <li>
                        • <?= htmlspecialchars($w['nama_sparepart']) ?>
                        (<?= htmlspecialchars($w['id_sparepart']) ?>)
                    </li>

                <?php } ?>

            </ul>

        </div>

        <?php } ?>

    </main>

</div>

</body>
</html>