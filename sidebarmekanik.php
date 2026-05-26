<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="w-64 bg-white min-h-screen shadow-xl flex flex-col fixed">

    <!-- PROFILE -->
    <div class="p-6 flex flex-col items-center border-b">
        <div class="w-20 h-20 bg-blue-100 rounded-full mb-3 flex items-center justify-center overflow-hidden">
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['username'] ?? 'Mekanik') ?>&background=16a34a&color=fff" alt="Profile">
        </div>
        <h2 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($_SESSION['username'] ?? 'Mekanik') ?></h2>
        <p class="text-green-600 text-xs font-semibold tracking-wider uppercase"><?= htmlspecialchars($_SESSION['role'] ?? 'Mekanik') ?></p>
    </div>

    <!-- NAV -->
    <nav class="flex-1 p-4 space-y-2 mt-4">

        <a href="dashboard_mekanik.php"
            class="flex items-center gap-3 p-3 rounded-lg transition <?= $current_page == 'dashboard_mekanik.php' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span class="text-sm font-medium">Dashboard</span>
        </a>

        <a href="cek_stok.php"
            class="flex items-center gap-3 p-3 rounded-lg transition <?= $current_page == 'cek_stok.php' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            <span class="text-sm font-medium">Cek Stok</span>
        </a>

        <a href="lapor_penggunaan.php"
            class="flex items-center gap-3 p-3 rounded-lg transition <?= $current_page == 'lapor_penggunaan.php' ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' ?>">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span class="text-sm font-medium">Lapor Penggunaan</span>
        </a>

        <!-- LOGOUT -->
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