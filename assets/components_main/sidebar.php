<?php
// Corrected the path to go up two directories instead of three.
require_once __DIR__ . '/../../config.php'; 

// Fetch quick status data for the sidebar widget
// Layer Feed
$layer_feed_result = $conn->query("SELECT Quantity FROM INVENTORY WHERE ItemName LIKE '%Layer Feed%' LIMIT 1");
$layer_feed_kg = ($layer_feed_result && $layer_feed_result->num_rows > 0) ? $layer_feed_result->fetch_assoc()['Quantity'] : 0;

// Medicine Supplies
$medicine_result = $conn->query("SELECT SUM(Quantity) as total_medicine FROM INVENTORY WHERE Category = 'Medication'");
$medicine_units = ($medicine_result && $medicine_result->num_rows > 0) ? $medicine_result->fetch_assoc()['total_medicine'] : 0;
?>

<div id="sidebar" class="w-64 bg-white border-r border-gray-200 flex flex-col fixed h-full shadow-sm transition-transform duration-300 ease-in-out dark:bg-gray-800 dark:border-gray-700">    
    <div class="flex items-center gap-3 h-16 px-6 border-b border-gray-100 dark:border-gray-800">
        <div class="p-2 bg-green-50 rounded-lg dark:bg-green-900">
            <span class="text-2xl" role="img" aria-label="chicken emoji">🐔</span> 
        </div>
        <div>
            <p class="text-lg font-bold text-gray-900 leading-tight dark:text-gray-100">Poultrix</p>
            <p class="text-xs text-gray-500 leading-tight dark:text-gray-400">Farm Operations Suite</p>
        </div>
    </div>
    
    <nav class="flex-1 px-4 py-4 space-y-1">
        <a href="<?php echo BASE_URL; ?>/assets/pages/dashboard/ownerDashboard.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">📊</span> Dashboard</a>
        
        <?php if (in_array($_SESSION['role_id'], [1, 2, 3])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/flock/flockDetails.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">🐣</span> Flock Management</a>
        <?php endif; ?>
        
        <?php if (in_array($_SESSION['role_id'], [1, 2])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/inventory/stockOverview.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">📦</span> Inventory</a>
        <?php endif; ?>
        
        <?php if (in_array($_SESSION['role_id'], [1, 2])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/financial/financialOverview.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">💳</span> Financial</a>
        <?php endif; ?>

        <?php if (in_array($_SESSION['role_id'], [1, 2])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/reports/reportsOverview.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">📑</span> Reports</a>
        <?php endif; ?>
        
        <?php if (in_array($_SESSION['role_id'], [1])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/users/userManagement.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">👥</span> User Management</a>
        <?php endif; ?>
        
        <?php if (in_array($_SESSION['role_id'], [1, 2])): ?>
        <a href="<?php echo BASE_URL; ?>/assets/pages/audit/auditLog.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">🧾</span> Audit Log</a>
        <?php endif; ?>
        
        <a href="<?php echo BASE_URL; ?>/assets/pages/profile/myProfile.php" class="flex items-center gap-3 px-4 py-2 text-sm font-medium text-gray-600 rounded-lg hover:bg-green-100 transition-colors dark:text-gray-300 dark:hover:bg-gray-800"><span class="text-base">⚙️</span> My Profile</a>
    </nav>
    
    <div class="px-4 py-4 border-t border-gray-200 dark:border-gray-700">
       <div class="p-3 bg-gray-50 rounded-lg border border-gray-200 space-y-3 dark:bg-gray-800 dark:border-gray-700">
            <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Quick Status</p>
            <div class="flex justify-between items-center text-sm dark:text-gray-300">
                <span>Layer Feed</span>
                <span class="font-bold text-yellow-600 bg-yellow-100 px-2 py-0.5 rounded-md dark:bg-yellow-200 dark:text-yellow-900"><?php echo number_format($layer_feed_kg, 0); ?> kg</span>
            </div>
            <div class="flex justify-between items-center text-sm dark:text-gray-300">
                <span>Med Supplies</span>
                <span class="font-bold text-blue-600 bg-blue-100 px-2 py-0.5 rounded-md dark:bg-blue-200 dark:text-blue-900"><?php echo number_format($medicine_units, 0); ?> u</span>
            </div>
        </div>
        <a href="<?php echo BASE_URL; ?>/assets/pages/auth/logout.php" 
        id="logout-btn-sidebar" 
        class="w-full mt-4 flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-red-600 bg-red-50 rounded-lg hover:bg-red-100 transition-colors dark:text-red-400 dark:bg-gray-800 dark:hover:bg-gray-700">
        <span class="text-base">[➜</span> Logout
        </a>
    </div>
</div>
<script src="<?php echo BASE_URL; ?>/assets/js/components/sessionTimeout.js"></script>