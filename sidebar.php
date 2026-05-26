<?php
// Mendapatkan nama file yang sedang diakses (misal: dashboard_admin.php)
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="w-64 bg-white min-h-screen shadow-xl flex flex-col fixed">
    <div class="p-6 flex flex-col items-center border-b">
        <div class="w-20 h-20 bg-gray-200 rounded-full mb-3 flex items-center justify-center">
            <span class="text-gray-400 text-xl font-bold">&nbsp;</span>
        </div>
        <h2 class="font-bold text-gray-800 text-lg"><?php echo $_SESSION['username']; ?></h2>
        <p class="text-blue-600 text-xs font-semibold tracking-wider uppercase"><?php echo $_SESSION['role']; ?></p>
    </div>

    <nav class="flex-1 p-4 space-y-2 mt-4">
        
        <a href="dashboard_admin.php" class="flex items-center gap-3 p-3 rounded-lg transition <?php echo ($current_page == 'dashboard_admin.php') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-sm font-medium">Dashboard</span>
        </a>

        <a href="input_transaksi.php" class="flex items-center gap-3 p-3 rounded-lg transition <?php echo ($current_page == 'input_transaksi.php') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
            <span class="text-sm font-medium">Input Transaksi</span>
        </a>

        <a href="stok_sparepart.php" class="flex items-center gap-3 p-3 rounded-lg transition <?php echo ($current_page == 'stok_sparepart.php') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span class="text-sm font-medium">Cek Stok Sparepart</span>
        </a>

        <a href="input_barang_masuk.php" class="flex items-center gap-3 p-3 rounded-lg transition <?php echo ($current_page == 'input_barang_masuk.php') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
            </svg>
            <span class="text-sm font-medium">Barang Masuk</span>
        </a>

         <a href="input_barang_keluar.php" class="flex items-center gap-3 p-3 rounded-lg transition <?php echo ($current_page == 'input_barang_keluar.php') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100'; ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span class="text-sm font-medium">Barang Keluar</span>
        </a>

        <div class="pt-4 border-t mt-4">
            <a href="logout.php" class="flex items-center gap-3 p-3 text-red-600 hover:bg-red-50 rounded-lg transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                <span class="text-sm font-medium">Logout</span>
            </a>
        </div>
    </nav>
</aside>