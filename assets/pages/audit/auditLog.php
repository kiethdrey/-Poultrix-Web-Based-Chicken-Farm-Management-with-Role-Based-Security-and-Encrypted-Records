<?php
session_start();
require_once __DIR__ . '/../../../config.php';

// --- Get filter parameters ---
$search_term = isset($_GET['search']) ? trim($_GET['search']) : ''; // Search term reinstated
$filter_role_id = isset($_GET['role']) ? (int)$_GET['role'] : 0; // Filter by Role ID

// --- Pagination ---
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// --- Fetch data for filters ---
// Fetch all roles
$roles = [];
$roles_sql = "SELECT RoleID, RoleName FROM ROLE ORDER BY RoleName";
if($roles_result = $conn->query($roles_sql)) {
    while($row = $roles_result->fetch_assoc()) {
        $roles[] = $row;
    }
}

// --- Build SQL query with filters ---
$sql_base = "SELECT a.Action, a.Timestamp, u.Name as UserName, r.RoleName
             FROM AUDIT_LOG a
             JOIN USER u ON a.UserID = u.UserID
             JOIN ROLE r ON u.RoleID = r.RoleID";
$count_sql_base = "SELECT COUNT(*) as total
                   FROM AUDIT_LOG a
                   JOIN USER u ON a.UserID = u.UserID
                   JOIN ROLE r ON u.RoleID = r.RoleID"; // Join role here for search

$where_clauses = [];
$params = [];
$types = "";

// Add search condition
if (!empty($search_term)) {
    $where_clauses[] = "(a.Action LIKE ? OR u.Name LIKE ? OR r.RoleName LIKE ?)";
    $like_search = "%" . $search_term . "%";
    $params[] = $like_search;
    $params[] = $like_search;
    $params[] = $like_search;
    $types .= "sss";
}

// Add role filter condition
if ($filter_role_id > 0) {
    $where_clauses[] = "u.RoleID = ?";
    $params[] = $filter_role_id;
    $types .= "i";
}

$sql = $sql_base;
$count_sql = $count_sql_base;
if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
    $count_sql .= " WHERE " . implode(" AND ", $where_clauses);
}

// --- Fetch total count for pagination ---
$stmt_count = $conn->prepare($count_sql);
if (!empty($params)) {
    $stmt_count->bind_param($types, ...$params);
}
$stmt_count->execute();
$total_result = $stmt_count->get_result();
$total_row = $total_result->fetch_assoc();
$total_activities = $total_row['total'] ?? 0;
$total_pages = ceil($total_activities / $limit);
$stmt_count->close();

// --- Fetch paginated audit log data ---
$sql .= " ORDER BY a.Timestamp DESC LIMIT ? OFFSET ?";
// Add LIMIT and OFFSET params AFTER filter params
$current_param_count = count($params);
$params[$current_param_count] = $limit;
$params[$current_param_count + 1] = $offset;
$types .= "ii";

$stmt = $conn->prepare($sql);
// Check if params exist before binding
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$logs = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
}
$stmt->close();

// --- Fetch Summary Data (Unaffected by filters) ---
$today_activities_sql = "SELECT COUNT(*) as total FROM AUDIT_LOG WHERE DATE(Timestamp) = CURDATE()";
$today_result = $conn->query($today_activities_sql);
$today_row = $today_result->fetch_assoc();
$today_activities = $today_row['total'] ?? 0;

$failed_logins = 0; // Placeholder
$system_alerts = 0; // Placeholder
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Audit Log</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="tailwind-responsive.css" rel="stylesheet">
    <script>
      tailwind.config = { darkMode: 'class', theme: { extend: { fontFamily: { 'sans': ['Inter', 'sans-serif'] }, colors: { 'poultrix-green': '#10B981', 'poultrix-sidebar': '#F0FDF4', 'poultrix-content-bg': '#F9FAFB' } } } }
    </script>
</head>
<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">
    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>
    
    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">
            <h1 class="text-3xl font-bold text-gray-900 mb-1 dark:text-white">Audit Log</h1>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Monitor user activities and system events</p>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-6">
                <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 text-center dark:bg-gray-900 dark:border-gray-700"><p class="text-sm text-gray-500 dark:text-gray-400">Total Activities</p><h2 class="text-poultrix-green text-2xl font-bold"><?php echo $total_activities; ?></h2></div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 text-center dark:bg-gray-900 dark:border-gray-700"><p class="text-sm text-gray-500 dark:text-gray-400">Today's Activities</p><h2 class="text-poultrix-green text-2xl font-bold"><?php echo $today_activities; ?></h2></div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 text-center dark:bg-gray-900 dark:border-gray-700"><p class="text-sm text-gray-500 dark:text-gray-400">Failed Logins</p><h2 class="text-red-600 text-2xl font-bold"><?php echo $failed_logins; ?></h2></div>
                <div class="bg-white rounded-xl p-4 shadow-sm border border-gray-200 text-center dark:bg-gray-900 dark:border-gray-700"><p class="text-sm text-gray-500 dark:text-gray-400">System Alerts</p><h2 class="text-amber-600 text-2xl font-bold"><?php echo $system_alerts; ?></h2></div>
            </div>

            <form method="GET" action="auditLog.php" id="filterForm" class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
                 <input type="search" name="search" placeholder="Search action, user, role..." value="<?php echo htmlspecialchars($search_term); ?>" class="border border-gray-300 rounded-lg px-4 py-2 w-full md:max-w-md focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400" />
                <div class="flex gap-3 w-full md:w-auto">
                    <label for="roleFilter" class="sr-only">Filter by Role</label>
                    <select name="role" id="roleFilter" class="filter-select border border-gray-300 rounded-lg px-3 py-2 text-sm bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green w-full md:w-auto dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                        <option value="0">All Roles</option>
                        <?php foreach($roles as $role): ?>
                            <option value="<?php echo $role['RoleID']; ?>" <?php if($filter_role_id == $role['RoleID']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($role['RoleName']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                     <button type="submit" class="hidden md:inline-block px-4 py-2 bg-poultrix-green text-white text-sm rounded-lg hover:bg-green-700">Search</button>
                </div>
            </form>

            <div class="space-y-3" id="audit-log-container">
                <?php foreach ($logs as $log): ?>
                <div class="bg-white border border-gray-200 rounded-xl p-4 flex justify-between items-start hover:shadow-md transition-shadow dark:bg-gray-900 dark:border-gray-700 dark:hover:bg-gray-800">
                    <div class="flex gap-4">
                        <span class="text-2xl text-blue-600 dark:text-blue-400"><?php if (stripos($log['Action'], 'login') !== false) echo '🔑'; elseif (stripos($log['Action'], 'create') !== false || stripos($log['Action'], 'add') !== false) echo '➕'; elseif (stripos($log['Action'], 'update') !== false || stripos($log['Action'], 'edit') !== false) echo '✏️'; elseif (stripos($log['Action'], 'delete') !== false || stripos($log['Action'], 'deactivate') !== false) echo '🚫'; elseif (stripos($log['Action'], 'activate') !== false) echo '✓'; else echo 'ℹ️'; ?></span>
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($log['Action']); ?></p>
                            <p class="text-xs text-gray-400 mt-1 dark:text-gray-500"><?php echo htmlspecialchars($log['UserName']); ?> (<?php echo htmlspecialchars($log['RoleName']); ?>) • <?php echo date('M d, Y h:i:s A', strtotime($log['Timestamp'])); ?></p>
                        </div>
                     </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                    <p class="text-center text-gray-500 py-6 dark:text-gray-400">No audit log entries found matching your criteria.</p>
                <?php endif; ?>
            </div>

            <div class="flex justify-between items-center text-sm text-gray-500 mt-6 dark:text-gray-400">
                <p>Showing <?php echo min($offset + 1, $total_activities); ?>–<?php echo min($offset + $limit, $total_activities); ?> of <?php echo $total_activities; ?> activities</p>
                <div class="flex gap-1 flex-wrap justify-end">
                    <?php 
                        $query_params = $_GET; unset($query_params['page']);
                        $base_query_string = http_build_query($query_params);
                        if (!empty($base_query_string)) $base_query_string .= '&';
                    ?>
                    <?php if ($page > 1): ?><a href="?<?php echo $base_query_string; ?>page=<?php echo $page - 1; ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700 dark:text-gray-300">&laquo; Prev</a><?php endif; ?>
                    <?php 
                        $start_page = max(1, $page - 2); $end_page = min($total_pages, $page + 2);
                        if ($start_page > 1) { echo '<a href="?'.$base_query_string.'page=1" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700 dark:text-gray-300">1</a>'; if($start_page > 2) echo '<span class="px-3 py-1 dark:text-gray-500">...</span>'; }
                        for ($i = $start_page; $i <= $end_page; $i++): ?><a href="?<?php echo $base_query_string; ?>page=<?php echo $i; ?>" class="px-3 py-1 rounded border <?php echo $i == $page ? 'bg-poultrix-green text-white border-poultrix-green font-semibold dark:bg-poultrix-green dark:text-white' : 'border-gray-300 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700 dark:text-gray-300'; ?>"><?php echo $i; ?></a><?php endfor; 
                        if ($end_page < $total_pages) { if($end_page < $total_pages - 1) echo '<span class="px-3 py-1 dark:text-gray-500">...</span>'; echo '<a href="?'.$base_query_string.'page='.$total_pages.'" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700 dark:text-gray-300">'.$total_pages.'</a>'; }
                    ?>
                     <?php if ($page < $total_pages): ?><a href="?<?php echo $base_query_string; ?>page=<?php echo $page + 1; ?>" class="px-3 py-1 rounded border border-gray-300 hover:bg-gray-100 dark:border-gray-600 dark:hover:bg-gray-700 dark:text-gray-300">Next &raquo;</a><?php endif; ?>
                </div>
            </div>
        </main>
    </div>
    
    <?php $conn->close(); ?>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-submit form on filter change
            const filterForm = document.getElementById('filterForm');
            const filterSelect = filterForm.querySelector('.filter-select'); 
            if (filterSelect) {
                filterSelect.addEventListener('change', () => {
                    // Reset page to 1 when filter changes
                    const pageInput = filterForm.querySelector('input[name="page"]');
                    if(pageInput) pageInput.value = '1'; 
                    filterForm.submit();
                });
            }
             // Optional: Handle Enter key press in search input
             const searchInput = filterForm.querySelector('input[name="search"]');
             if (searchInput) {
                 searchInput.addEventListener('keypress', function(event) {
                     if (event.key === 'Enter') {
                         event.preventDefault(); // Prevent default form submission if needed elsewhere
                         filterForm.submit();
                     }
                 });
             }
        });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>