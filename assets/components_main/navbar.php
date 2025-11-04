<?php
// session_start(); // Session is already started in ownerDashboard.php
// require_once __DIR__ . '/../../config.php'; // Config is already included in ownerDashboard.php

$user_name = 'Guest';
$role_name = 'Unknown';

if (isset($_SESSION['user_id'])) {
    $user_name = $_SESSION['user_name'];
    $role_id = $_SESSION['role_id'];

    // Assuming $conn is available from the including file (ownerDashboard.php)
    $sql = "SELECT RoleName FROM ROLE WHERE RoleID = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $role = $result->fetch_assoc();
        $role_name = $role['RoleName'];
    }
    $stmt->close();
}
?>

<header class="flex flex-col sm:flex-row items-center justify-between px-4 sm:px-6 py-3 bg-white border-b border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700">
    <div class="flex items-center w-full sm:w-auto justify-between sm:justify-start gap-4">
        <button id="toggle-menu-btn" class="flex items-center gap-2 p-2 rounded-md transition-colors text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <span class="text-sm font-medium hidden sm:inline">Hide menu</span>
        </button>
        <h2 id="page-title" class="font-semibold text-gray-900 dark:text-gray-100 text-base sm:text-lg"></h2>
    </div>

    <div class="flex items-center mt-3 sm:mt-0 gap-3 w-full sm:w-auto justify-end sm:justify-start">
        <button id="theme-toggle-btn" class="p-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800">
            <svg id="theme-toggle-dark-icon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
            <svg id="theme-toggle-light-icon" class="h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
        </button>

        <div id="user-role" class="px-3 py-1.5 text-xs sm:text-sm font-semibold text-green-800 bg-green-100 rounded-md dark:bg-green-200 dark:text-green-900">
            <?php echo htmlspecialchars($user_name); ?> | Role: <?php echo htmlspecialchars($role_name); ?>
        </div>

        <a href="/assets/pages/auth/logout.php" id="logout-btn-navbar" class="px-2 sm:px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors flex items-center gap-1">
            <span class="hidden sm:inline">Logout</span>
            <span class="text-base sm:mr-1">[➜</span>
        </a>
    </div>
</header>
