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
<header class="flex items-center justify-between h-16 px-6 bg-white border-b border-gray-200 shadow-sm">
     <div class="flex items-center gap-4">
        <!-- The style of this button is controlled by app.js -->
        <button id="toggle-menu-btn" class="flex items-center gap-2 p-2 rounded-md transition-colors">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <span class="text-sm font-medium">Hide menu</span>
        </button>
        <h2 id="page-title" class="font-semibold text-gray-900"></h2>
    </div>
    <div class="flex items-center gap-3">
       <div id="user-role" class="px-3 py-1.5 text-sm font-semibold text-green-800 bg-green-100 rounded-md"><?php echo htmlspecialchars($user_name); ?> | Role: <?php echo htmlspecialchars($role_name); ?></div>
       <a href="/Poultrix/assets/pages/auth/logout.php" id="logout-btn-navbar" class="px-4 py-2 text-sm font-semibold text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors">
           <span class="text-base mr-1">[➜</span> Logout
       </a>
</header>