<?php
require_once __DIR__ . '/../../../includes/session.php';
require_once __DIR__ . '/../../../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/assets/pages/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = ''; // Initialize success message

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


// Handle notification settings update - Placeholder
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_notifications'])) {
    // In a real app, retrieve current settings from DB first
    // Then process $_POST data like below:
    $email_alerts = isset($_POST['email_alerts']) ? 1 : 0;
    $sms_alerts = isset($_POST['sms_alerts']) ? 1 : 0;
    $stock_warnings = isset($_POST['stock_warnings']) ? 1 : 0;
    $health_alerts = isset($_POST['health_alerts']) ? 1 : 0;
    $financial_reports = isset($_POST['financial_reports']) ? 1 : 0;
    $system_updates = isset($_POST['system_updates']) ? 1 : 0;

    // Example: UPDATE user_notification_preferences SET email_alerts = ?, sms_alerts = ? ... WHERE user_id = ?
    // Execute the update query here.

    // Simulate success
    $success_message = "Notification settings updated successfully.";
}

// $conn->close(); // <<< REMOVE THIS LINE FROM HERE
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Poultrix - Notification Settings</title>
    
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
                            <a href="securitySettings.php" class="w-full text-center py-2 px-4 rounded-md text-sm text-gray-500 hover:text-gray-700 transition-colors dark:text-gray-400 dark:hover:text-gray-200">Security</a>
                            <a href="notifSettings.php" class="w-full text-center py-2 px-4 bg-white shadow rounded-md text-sm font-semibold text-gray-800 dark:bg-gray-600 dark:text-gray-100">Notifications</a>
                        </nav>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-xl p-6 dark:bg-gray-900 dark:border-gray-700">
                        <h3 class="text-lg font-semibold mb-4 dark:text-gray-100">Notification Preferences</h3>

                        <form method="POST" action="notifSettings.php">
                            <input type="hidden" name="update_notifications" value="1">
                            <div class="space-y-4">
                                <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">Email Alerts</p><p class="text-sm text-gray-500 dark:text-gray-400">Receive important notifications via email</p></div>
                                    <input type="checkbox" name="email_alerts" checked class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                                <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">SMS Alerts</p><p class="text-sm text-gray-500 dark:text-gray-400">Receive urgent notifications via SMS</p></div>
                                    <input type="checkbox" name="sms_alerts" class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                                <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">Stock Warnings</p><p class="text-sm text-gray-500 dark:text-gray-400">Get notified when inventory is running low</p></div>
                                    <input type="checkbox" name="stock_warnings" checked class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                                <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">Health Alerts</p><p class="text-sm text-gray-500 dark:text-gray-400">Receive notifications about flock health issues</p></div>
                                    <input type="checkbox" name="health_alerts" checked class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                                <div class="flex items-center justify-between border-b pb-4 dark:border-gray-700">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">Financial Reports</p><p class="text-sm text-gray-500 dark:text-gray-400">Get notified when new reports are ready</p></div>
                                    <input type="checkbox" name="financial_reports" checked class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                                <div class="flex items-center justify-between">
                                    <div><p class="font-medium text-gray-700 dark:text-gray-200">System Updates</p><p class="text-sm text-gray-500 dark:text-gray-400">Receive notifications about system maintenance</p></div>
                                    <input type="checkbox" name="system_updates" class="accent-poultrix-green w-5 h-5 cursor-pointer" />
                                </div>
                            </div>
                            <div class="text-right pt-6">
                                <button type="submit" class="bg-poultrix-green hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold transition-colors">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <?php $conn->close(); // <<< MOVE THE CLOSE CALL HERE ?>
    
    <script src="<?php echo BASE_URL; ?>/assets/main_js/app.js"></script>
</body>
</html>