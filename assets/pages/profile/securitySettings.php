<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/assets/pages/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error_message = '';
$success_message = '';

// Fetch user data for the profile card
$sql = "SELECT u.Name, u.Email, r.RoleName, u.CreatedAt FROM USER u JOIN ROLE r ON u.RoleID = r.RoleID WHERE u.UserID = ?";
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
} else {
    die("Error preparing user fetch statement: " . $conn->error);
}

// Handle password update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Fetch current password hash
    $sql_pass = "SELECT PasswordHash FROM USER WHERE UserID = ?";
    $stmt_pass = $conn->prepare($sql_pass);
    if ($stmt_pass) {
        $stmt_pass->bind_param("i", $user_id);
        $stmt_pass->execute();
        $result_pass = $stmt_pass->get_result();
        $user_data = $result_pass->fetch_assoc();
        $stmt_pass->close();

        if ($user_data && password_verify($current_password, $user_data['PasswordHash'])) {
            if (strlen($new_password) < 8) { // Example: Basic password length validation
                 $error_message = "New password must be at least 8 characters long.";
            } elseif ($new_password == $confirm_password) {
                $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_sql = "UPDATE USER SET PasswordHash = ? WHERE UserID = ?";
                $update_stmt = $conn->prepare($update_sql);
                 if ($update_stmt) {
                    $update_stmt->bind_param("si", $new_password_hash, $user_id);
                    if ($update_stmt->execute()) {
                        $success_message = "Password updated successfully.";
                    } else {
                        $error_message = "Error updating password: " . $update_stmt->error;
                    }
                    $update_stmt->close();
                } else {
                     $error_message = "Error preparing password update statement: " . $conn->error;
                }
            } else {
                $error_message = "New passwords do not match.";
            }
        } else {
            $error_message = "Incorrect current password.";
        }
    } else {
         $error_message = "Error fetching current password: " . $conn->error;
    }
}

// $conn->close(); // <<< REMOVE THIS LINE
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Security Settings</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="tailwind-responsive.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            fontFamily: { 'sans': ['Inter', 'sans-serif'] },
            colors: {
              'poultrix-green': '#10B981',
              'poultrix-sidebar': '#F0FDF4',
              'poultrix-content-bg': '#F9FAFB',
            }
          }
        }
      }
    </script>
</head>

<body class="bg-poultrix-content-bg text-gray-800 font-sans flex antialiased dark:bg-gray-800 dark:text-gray-200">

    <?php require_once __DIR__ . '/../../components_main/sidebar.php'; ?>
    
    <div id="main-content" class="flex-1 flex flex-col h-screen ml-64 transition-all duration-300 ease-in-out">
        <?php require_once __DIR__ . '/../../components_main/navbar.php'; ?>
        
        <main class="flex-1 p-6 overflow-y-auto">
            <h1 class="text-3xl font-bold text-gray-900 mb-1 dark:text-white">My Profile</h1>
            <p class="text-gray-500 text-sm mb-6 dark:text-gray-400">Manage your personal information and settings</p>

             <?php if ($success_message): ?>
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($error_message): ?>
                 <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="bg-white border border-gray-200 rounded-xl p-6 text-center lg:sticky lg:top-6 dark:bg-gray-900 dark:border-gray-700">
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-full bg-gray-100 flex items-center justify-center mb-4 dark:bg-gray-700">
                            <span class="text-3xl text-gray-500 dark:text-gray-400">👤</span>
                        </div>
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100"><?php echo htmlspecialchars($user['Name']); ?></h2>
                        <p class="text-sm text-gray-500 mb-2 dark:text-gray-400">Member since <?php echo date('M d, Y', strtotime($user['CreatedAt'])); ?></p>
                        <p class="text-sm text-gray-600 mb-1 dark:text-gray-300">Email: <span class="font-medium dark:text-gray-100"><?php echo htmlspecialchars($user['Email']); ?></span></p>
                        <p class="text-sm text-gray-600 dark:text-gray-300">Role: <span class="text-poultrix-green font-medium"><?php echo htmlspecialchars($user['RoleName']); ?></span></p>
                    </div>
                </div>

                <div class="lg:col-span-2 flex flex-col gap-6">
                    
                    <div class="bg-gray-100 p-1 rounded-lg w-full max-w-md dark:bg-gray-700">
                        <nav class="flex gap-1">
                            <a href="myProfile.php" class="w-full text-center py-2 px-4 rounded-md text-sm text-gray-500 hover:text-gray-700 transition-colors dark:text-gray-400 dark:hover:text-gray-200">Personal Info</a>
                            <a href="securitySettings.php" class="w-full text-center py-2 px-4 bg-white shadow rounded-md text-sm font-semibold text-gray-800 dark:bg-gray-600 dark:text-gray-100">Security</a>
                            <a href="notifSettings.php" class="w-full text-center py-2 px-4 rounded-md text-sm text-gray-500 hover:text-gray-700 transition-colors dark:text-gray-400 dark:hover:text-gray-200">Notifications</a>
                        </nav>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl p-6 dark:bg-gray-900 dark:border-gray-700">
                        <h3 class="text-lg font-semibold mb-4 dark:text-gray-100">Change Password</h3>
                        <form method="POST" action="securitySettings.php" class="space-y-4">
                            <input type="hidden" name="update_password" value="1">
                            <div><label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Current Password</label><input type="password" name="current_password" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required /></div>
                            <div><label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">New Password</label><input type="password" name="new_password" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required /></div>
                            <div><label class="block text-sm text-gray-600 mb-1 dark:text-gray-400">Confirm New Password</label><input type="password" name="confirm_password" class="w-full border border-gray-300 rounded-lg px-3 py-2 bg-gray-50 focus:outline-none focus:ring-1 focus:ring-poultrix-green dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200" required /></div>
                            <div class="pt-2"><button type="submit" class="bg-poultrix-green hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold transition-colors">Update Password</button></div>
                        </form>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl p-6 dark:bg-gray-900 dark:border-gray-700">
                        <h3 class="text-lg font-semibold mb-4 dark:text-gray-100">Security Settings</h3>
                        <div class="space-y-4">
                            <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700"><div><p class="font-medium text-gray-700 dark:text-gray-200">Two-Factor Authentication</p><p class="text-sm text-gray-500 dark:text-gray-400">Add an extra layer of security</p></div><input type="checkbox" onclick="console.log('Action: Toggle 2FA')" class="accent-poultrix-green w-5 h-5 cursor-pointer" /></div>
                            <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700"><div><p class="font-medium text-gray-700 dark:text-gray-200">Login Notifications</p><p class="text-sm text-gray-500 dark:text-gray-400">Get notified on login</p></div><input type="checkbox" checked onclick="console.log('Action: Toggle Login Notifs')" class="accent-poultrix-green w-5 h-5 cursor-pointer" /></div>
                            <div class="flex items-center justify-between"><div><p class="font-medium text-gray-700 dark:border-gray-200">Session Timeout</p><p class="text-sm text-gray-500 dark:text-gray-400">Auto log out after 30 mins inactivity</p></div><input type="checkbox" checked onclick="console.log('Action: Toggle Session Timeout')" class="accent-poultrix-green w-5 h-5 cursor-pointer" /></div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php $conn->close(); // <<< MOVE THE CLOSE CALL HERE ?>
    
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>