<?php
////session_start();
require_once __DIR__ . '/../../../includes/auth_check.php';
require_once __DIR__ . '/../../../includes/audit_service.php';
check_permission([1]);
require_once __DIR__ . '/../../../config.php';

// --- FORM SUBMISSION HANDLING ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Handle ADDING a new user
    if (isset($_POST['add_user'])) {
        // Validation... (kept brief for example)
        if (!empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['password']) && !empty($_POST['role_id'])) {
            $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO USER (Name, Email, PasswordHash, RoleID) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $_POST['name'], $_POST['email'], $password_hash, $_POST['role_id']);
            if ($stmt->execute()) { 
                log_audit($_SESSION['user_id'], "Added a new user: {$_POST['name']} with email {$_POST['email']} and role ID {$_POST['role_id']}");
                header("Location: userManagement.php?success=add"); 
                exit(); 
            }
            else { $add_error = "Error: " . $stmt->error; }
            $stmt->close();
        } else { $add_error = "All fields are required."; }
    }

    // Handle EDITING a user
    if (isset($_POST['edit_user'])) {
         if (!empty($_POST['name']) && !empty($_POST['email']) && !empty($_POST['role_id']) && !empty($_POST['user_id'])) {
            $sql = "UPDATE USER SET Name = ?, Email = ?, RoleID = ?"; $params = [$_POST['name'], $_POST['email'], $_POST['role_id']]; $types = "ssi";
            if (!empty($_POST['password'])) { $sql .= ", PasswordHash = ?"; $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT); $types .= "s"; }
            $sql .= " WHERE UserID = ?"; $params[] = $_POST['user_id']; $types .= "i";
            $stmt = $conn->prepare($sql); $stmt->bind_param($types, ...$params);
            if ($stmt->execute()) { 
                log_audit($_SESSION['user_id'], "Edited user ID {$_POST['user_id']}: name to {$_POST['name']}, email to {$_POST['email']}, role ID to {$_POST['role_id']}");
                header("Location: userManagement.php?success=edit"); 
                exit(); 
            }
            else { $edit_error = "Error: " . $stmt->error; }
            $stmt->close();
        } else { $edit_error = "Required fields missing."; }
    }

    // Handle TOGGLING user status (Activate/Deactivate)
    if (isset($_POST['toggle_user_status'])) {
        $user_id_to_toggle = $_POST['user_id'];
        // Get current status
        $status_stmt = $conn->prepare("SELECT IsDeleted FROM USER WHERE UserID = ?");
        $status_stmt->bind_param("i", $user_id_to_toggle);
        $status_stmt->execute();
        $current_status = $status_stmt->get_result()->fetch_assoc()['IsDeleted'];
        $status_stmt->close();

        // Flip the status (0 becomes 1, 1 becomes 0)
        $new_status = !$current_status;

        $stmt = $conn->prepare("UPDATE USER SET IsDeleted = ? WHERE UserID = ?");
        $stmt->bind_param("ii", $new_status, $user_id_to_toggle);
        if($stmt->execute()){
            log_audit($_SESSION['user_id'], "Toggled status for user ID {$user_id_to_toggle} to {$new_status}");
        }
        $stmt->close();
        header("Location: userManagement.php?success=status_change");
        exit();
    }
}

// --- DATA FETCHING ---
$roles = [];
if ($roles_result = $conn->query("SELECT RoleID, RoleName FROM ROLE ORDER BY RoleName")) { while($row = $roles_result->fetch_assoc()) { $roles[] = $row; } }

$users = [];
// Fetch ALL users now, including inactive ones, to calculate stats correctly
$sql = "SELECT u.UserID, u.Name, u.Email, u.IsDeleted, r.RoleID, r.RoleName, u.CreatedAt FROM USER u JOIN ROLE r ON u.RoleID = r.RoleID ORDER BY u.Name";
if ($result = $conn->query($sql)) { while($row = $result->fetch_assoc()) { $users[] = $row; } }

// Calculate summary stats
$total_users = count($users);
$active_users = count(array_filter($users, fn($user) => $user['IsDeleted'] == 0));
$inactive_users = $total_users - $active_users;
$admin_count = count(array_filter($users, fn($user) => $user['RoleName'] == 'Admin' && $user['IsDeleted'] == 0)); // Count only active admins
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" /><meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - User Management</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
      tailwind.config = { darkMode: 'class', theme: { extend: { fontFamily: { 'sans': ['Inter', 'sans-serif'] }, colors: { 'poultrix-green': '#10B981', 'poultrix-sidebar': '#F0FDF4', 'poultrix-content-bg': '#F9FAFB', 'poultrix-red': '#EF4444' } } } }
    </script>
</head>
<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">
    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>
    
    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">
            <div class="flex justify-between items-start mb-6">
                <div><h1 class="text-3xl font-bold text-gray-900 dark:text-white">User Management</h1><p class="text-gray-500 mt-1 dark:text-gray-400">Manage farm staff and access permissions</p></div>
                <button id="addUserBtn" class="text-sm font-semibold text-white bg-poultrix-green px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">+ Add New User</button>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700"><div class="p-3 bg-green-100 rounded-full text-xl text-green-700 dark:bg-green-900/50 dark:text-green-300">👥</div><div><p class="text-sm text-gray-500 font-medium dark:text-gray-400">Total Users</p><p class="text-2xl font-bold text-gray-900 dark:text-gray-100"><?php echo $total_users; ?></p></div></div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700"><div class="p-3 bg-blue-100 rounded-full text-xl text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">✓</div><div><p class="text-sm text-gray-500 font-medium dark:text-gray-400">Active Users</p><p class="text-2xl font-bold text-blue-600"><?php echo $active_users; ?></p></div></div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700"><div class="p-3 bg-red-100 rounded-full text-xl text-red-700 dark:bg-red-900/50 dark:text-red-300">✗</div><div><p class="text-sm text-gray-500 font-medium dark:text-gray-400">Inactive Users</p><p class="text-2xl font-bold text-red-600"><?php echo $inactive_users; ?></p></div></div>
                <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex items-center gap-4 dark:bg-gray-900 dark:border-gray-700"><div class="p-3 bg-yellow-100 rounded-full text-xl text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">👑</div><div><p class="text-sm text-gray-500 font-medium dark:text-gray-400">Administrators</p><p class="text-2xl font-bold text-yellow-600"><?php echo $admin_count; ?></p></div></div>
            </div>

            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm mb-8 dark:bg-gray-900 dark:border-gray-700">
                <div class="flex justify-between items-center mb-4 border-b border-gray-100 pb-4 dark:border-gray-800"><h3 class="text-xl font-semibold text-gray-800 dark:text-gray-100">All Users</h3></div>
                <?php foreach ($users as $user): ?>
                <div class="flex justify-between items-center p-4 border-b border-gray-100 hover:bg-gray-50 transition-colors dark:border-gray-800 dark:hover:bg-gray-800">
                    <div class="flex items-center gap-4 flex-1">
                        <div class="w-10 h-10 rounded-full bg-<?php echo $user['IsDeleted'] == 0 ? 'green' : 'red'; ?>-50 flex items-center justify-center text-lg text-<?php echo $user['IsDeleted'] == 0 ? 'green' : 'red'; ?>-700 dark:bg-<?php echo $user['IsDeleted'] == 0 ? 'green' : 'red'; ?>-900/50 dark:text-<?php echo $user['IsDeleted'] == 0 ? 'green' : 'red'; ?>-300">👤</div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-gray-900 truncate dark:text-gray-100"><?php echo htmlspecialchars($user['Name']); ?></span>
                                <?php if($user['RoleName'] == 'Admin'): ?><span class="text-lg text-yellow-600 dark:text-yellow-400" title="Admin">👑</span><?php endif; ?>
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full <?php echo $user['IsDeleted'] == 0 ? 'bg-green-100 text-green-700 dark:bg-green-200 dark:text-green-900' : 'bg-red-100 text-red-700 dark:bg-red-200 dark:text-red-900'; ?>"><?php echo $user['IsDeleted'] == 0 ? 'Active' : 'Inactive'; ?></span>
                            </div>
                            <p class="text-xs text-gray-500 truncate dark:text-gray-400"><?php echo htmlspecialchars($user['Email']); ?></p>
                            <p class="text-xs text-gray-400 mt-1 dark:text-gray-500"><?php echo htmlspecialchars($user['RoleName']); ?> • Joined <?php echo date('m-d-y', strtotime($user['CreatedAt'])); ?></p>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <button class="edit-btn w-8 h-8 flex items-center justify-center rounded-full text-sm text-gray-500 hover:bg-gray-200 dark:text-gray-400 dark:hover:bg-gray-700" title="Edit" data-id="<?php echo $user['UserID']; ?>" data-name="<?php echo htmlspecialchars($user['Name']); ?>" data-email="<?php echo htmlspecialchars($user['Email']); ?>" data-role-id="<?php echo $user['RoleID']; ?>">✏️</button>
                        <button class="toggle-status-btn w-8 h-8 flex items-center justify-center rounded-full text-sm <?php echo $user['IsDeleted'] == 0 ? 'text-red-500 hover:bg-red-100 dark:text-red-400 dark:hover:bg-red-900/50' : 'text-green-500 hover:bg-green-100 dark:text-green-400 dark:hover:bg-green-900/50'; ?>" title="<?php echo $user['IsDeleted'] == 0 ? 'Deactivate' : 'Activate'; ?>" data-id="<?php echo $user['UserID']; ?>" data-name="<?php echo htmlspecialchars($user['Name']); ?>" data-current-status="<?php echo $user['IsDeleted']; ?>">
                            <?php echo $user['IsDeleted'] == 0 ? '🚫' : '✓'; ?> </button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($users)): ?><p class="text-center text-gray-500 py-4 dark:text-gray-400">No users found.</p><?php endif; ?>
            </div>
            
            <div class="mt-8"> <h3 class="text-xl font-semibold text-gray-800 mb-4 dark:text-gray-100">Role Permissions</h3><div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm dark:bg-gray-900 dark:border-gray-700"><div class="flex items-center gap-3 mb-2"><span class="text-2xl text-yellow-600 dark:text-yellow-400">👑</span><h4 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Admin</h4></div><p class="text-sm text-gray-500 mb-3 dark:text-gray-400">Full system access</p><ul class="text-sm text-gray-700 space-y-1 dark:text-gray-300"><li>• All modules</li><li>• User management</li><li>• Financials</li><li>• Settings</li></ul></div>
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm dark:bg-gray-900 dark:border-gray-700"><div class="flex items-center gap-3 mb-2"><span class="text-2xl text-blue-600 dark:text-blue-400">👨‍💼</span><h4 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Farm Manager</h4></div><p class="text-sm text-gray-500 mb-3 dark:text-gray-400">Daily operations</p><ul class="text-sm text-gray-700 space-y-1 dark:text-gray-300"><li>• Flock management</li><li>• Inventory control</li><li>• Production reports</li><li>• Staff coordination</li></ul></div>
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm dark:bg-gray-900 dark:border-gray-700"><div class="flex items-center gap-3 mb-2"><span class="text-2xl text-gray-600 dark:text-gray-400">👷</span><h4 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Worker</h4></div><p class="text-sm text-gray-500 mb-3 dark:text-gray-400">Basic tasks</p><ul class="text-sm text-gray-700 space-y-1 dark:text-gray-300"><li>• Daily log entries</li><li>• Basic reporting</li><li>• View assignments</li><li>• Limited access</li></ul></div>
                <div class="bg-white border border-gray-200 rounded-xl p-5 shadow-sm dark:bg-gray-900 dark:border-gray-700"><div class="flex items-center gap-3 mb-2"><span class="text-2xl text-purple-600 dark:text-purple-400">👁️</span><h4 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Viewer</h4></div><p class="text-sm text-gray-500 mb-3 dark:text-gray-400">Read-only</p><ul class="text-sm text-gray-700 space-y-1 dark:text-gray-300"><li>• View dashboards</li><li>• View reports</li><li>• Cannot edit data</li></ul></div>
        </div></div>

    <div id="addUserModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="addUserModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-bold text-gray-900 text-gray-900 dark:text-gray-100">Add New User</h2>
                <button class="close-modal-btn text-gray-400 hover:text-gray-600 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
                </div>
                <?php if (isset($add_error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert"><strong class="font-bold">Error!</strong><span class="block sm:inline"><?php echo $add_error; ?></span></div>
                <?php endif; ?>
                    <form action="userManagement.php" method="POST" class="space-y-4 mt-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Full Name</label>
                        <input type="text" name="name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Email Address</label>
                        <input type="email" name="email" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Password</label>
                        <input type="password" name="password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Role</label>
                        <select name="role_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                            <option value="">Select a role</option>
                            <?php foreach($roles as $role) { echo "<option value='{$role['RoleID']}'>".htmlspecialchars($role['RoleName'])."</option>"; } ?>
                            </select>
                        </div>
                        <div class="flex justify-end gap-3 pt-4">
                            <button type="button" class="cancel-modal-btn px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                            <button type="submit" name="add_user" class="px-4 py-2 bg-poultrix-green text-white rounded-lg hover:bg-green-700">Add User</button>
                        </div>
                    </form>
                </div>
            </div>
            
        <div id="editUserModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
            <div id="editUserModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800 dark:border-gray-700">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Edit User</h2>
                    <button class="close-modal-btn text-gray-400 hover:text-gray-600 text-3xl leading-none dark:text-gray-500 dark:hover:text-gray-300">&times;</button>
                </div>
                <?php if (isset($edit_error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert"><strong class="font-bold">Error!</strong><span class="block sm:inline"><?php echo $edit_error; ?></span></div>
                <?php endif; ?>
                <form action="userManagement.php" method="POST" class="space-y-4 mt-6">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Full Name</label>
                        <input type="text" name="name" id="edit_name" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Email Address</label>
                        <input type="email" name="email" id="edit_email" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">New Password (optional)</label>
                        <input type="password" name="password" placeholder="Leave blank to keep current password" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200 dark:placeholder-gray-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1 dark:text-gray-300">Role</label>
                        <select name="role_id" id="edit_role_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200">
                            <option value="">Select a role</option>
                            <?php foreach($roles as $role) { echo "<option value='{$role['RoleID']}'>".htmlspecialchars($role['RoleName'])."</option>"; } ?>
                        </select>
                    </div>
                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" class="cancel-modal-btn px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500">Cancel</button>
                        <button type="submit" name="edit_user" class="px-4 py-2 bg-poultrix-green text-white rounded-lg hover:bg-green-700">Update User</button>
                    </div>
                </form>
            </div>
        </div>

    <div id="toggleStatusModal" class="fixed inset-0 bg-gray-800 bg-opacity-75 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300 ease-in-out">
        <div id="toggleStatusModalPanel" class="bg-white p-8 rounded-2xl shadow-md w-full max-w-lg mx-auto m-4 opacity-0 scale-95 transform transition-all duration-300 ease-in-out dark:bg-gray-800 dark:border-gray-700">
            <div class="text-center">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100" id="toggleStatusTitle">Confirm Action</h2>
                <p class="text-gray-500 mt-2 dark:text-gray-400" id="toggleStatusMessage">Are you sure?</p>
                <p id="userToToggle" class="font-semibold text-gray-800 mt-1 dark:text-gray-200"></p>
                <form action="userManagement.php" method="POST" class="mt-6">
                    <input type="hidden" name="user_id" id="user_id_to_toggle">
                    <div class="flex justify-center gap-4">
                        <button type="button" class="cancel-modal-btn px-6 py-2 rounded-lg border border-gray-300 text-gray-700 font-medium hover:bg-gray-50 dark:bg-gray-600 dark:text-gray-200 dark:hover:bg-gray-500 dark:border-gray-600">Cancel</button>
                        <button type="submit" name="toggle_user_status" id="toggleStatusConfirmBtn" class="px-6 py-2 rounded-lg text-white font-semibold">Yes</button> 
                        </div>
                </form>
            </div>
        </div>
    </div>

    <?php $conn->close(); ?>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const handleModal = (modalId, openTriggers) => {
            const modal = document.getElementById(modalId);
            if (!modal) return;
            const modalPanel = modal.querySelector('div[id$="Panel"]');
            const closeBtns = modal.querySelectorAll('.close-modal-btn, .cancel-modal-btn');

            const open = () => { modal.classList.remove('hidden'); requestAnimationFrame(() => { modal.classList.remove('opacity-0'); modalPanel?.classList.remove('opacity-0', 'scale-95'); }); };
            const close = () => { modal?.classList.add('opacity-0'); modalPanel?.classList.add('opacity-0', 'scale-95'); setTimeout(() => modal?.classList.add('hidden'), 300); };
            
            if (openTriggers) {
                document.querySelectorAll(openTriggers).forEach(btn => btn.addEventListener('click', (e) => {
                    if(btn.tagName === 'BUTTON') e.preventDefault();
                    
                    if (btn.matches('.toggle-status-btn')) {
                        const currentStatus = btn.dataset.currentStatus; // 0 for active, 1 for inactive
                        const action = currentStatus == 0 ? 'Deactivate' : 'Activate';
                        document.getElementById('user_id_to_toggle').value = btn.dataset.id;
                        document.getElementById('userToToggle').textContent = `"${btn.dataset.name}"`;
                        document.getElementById('toggleStatusTitle').textContent = `Confirm ${action}`;
                        document.getElementById('toggleStatusMessage').textContent = `Are you sure you want to ${action.toLowerCase()} this user?`;
                        const confirmBtn = document.getElementById('toggleStatusConfirmBtn');
                        confirmBtn.textContent = `Yes, ${action}`;
                        confirmBtn.className = `px-6 py-2 rounded-lg text-white font-semibold ${currentStatus == 0 ? 'bg-red-500 hover:bg-red-600' : 'bg-green-500 hover:bg-green-600'}`;
                    }
                    if (btn.matches('.edit-btn')) {
                        document.getElementById('edit_user_id').value = btn.dataset.id;
                        document.getElementById('edit_name').value = btn.dataset.name;
                        document.getElementById('edit_email').value = btn.dataset.email;
                        document.getElementById('edit_role_id').value = btn.dataset.roleId;
                    }
                    open();
                }));
            }
            closeBtns.forEach(btn => btn.addEventListener('click', close));
            modal.addEventListener('click', e => { if (e.target === modal) close(); });

             // Re-open modal if there was a server-side validation error
             if (modalId === 'addUserModal' && <?php echo isset($add_error) ? 'true' : 'false'; ?>) { open(); }
             if (modalId === 'editUserModal' && <?php echo isset($edit_error) ? 'true' : 'false'; ?>) { open(); }
        };
        
        handleModal('addUserModal', '#addUserBtn');
        handleModal('editUserModal', '.edit-btn');
        handleModal('toggleStatusModal', '.toggle-status-btn'); // Changed from deleteUserModal
    });
    </script>
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>